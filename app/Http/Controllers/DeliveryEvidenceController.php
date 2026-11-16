<?php

namespace App\Http\Controllers;

use App\Models\DeliveryEvidence;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\Rating\TransactionVerificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class DeliveryEvidenceController extends Controller
{
    public function __construct(
        protected TransactionVerificationService $verificationService
    ) {}

    protected function getActiveUser(): User
    {
        $user = Auth::user();
        if ($user) {
            return $user;
        }

        abort(401, 'Authentication required to access delivery evidence workflows.');
    }

    /**
     * Store delivery confirmation evidence for a transaction.
     */
    public function store(Request $request)
    {
        $user = $this->getActiveUser();

        $validated = $request->validate([
            'transaction_type' => 'required|string',
            'transaction_id' => 'required|integer',
            'evidence_category' => 'required|string|in:delivery_condition,damaged_goods,quantity_mismatch,dispatch_condition,quality_inspection',
            'notes' => 'nullable|string|max:1000',
            'evidence_files' => 'required|array|min:1|max:5',
            'evidence_files.*' => 'required|file|mimes:jpeg,jpg,png,webp,pdf|max:10240', // 10MB
        ]);

        $transaction = $this->verificationService->resolveTransaction(
            $validated['transaction_type'],
            $validated['transaction_id']
        );

        // Ensure user is party to transaction
        $isParty = false;
        if ($transaction instanceof PurchaseOrder) {
            $isParty = (int) $user->id === (int) $transaction->buyer_id
                || (int) $user->id === (int) $transaction->seller_user_id
                || $user->isAdmin();
        }

        if (! $isParty) {
            return redirect()->back()->with('error', 'You are not authorized to upload delivery evidence for this transaction.');
        }

        foreach ($request->file('evidence_files') as $file) {
            $storedPath = $file->store('delivery_evidence/'.$transaction->id, 'local');

            DeliveryEvidence::create([
                'transaction_type' => get_class($transaction),
                'transaction_id' => $transaction->id,
                'uploaded_by' => $user->id,
                'evidence_category' => $validated['evidence_category'],
                'storage_disk' => 'local',
                'storage_path' => $storedPath,
                'original_filename' => substr($file->getClientOriginalName(), 0, 190),
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize() ?: 1024,
                'notes' => $validated['notes'] ?? null,
            ]);
        }

        return redirect()->back()->with('success', 'Delivery handover evidence uploaded successfully.');
    }

    /**
     * Securely stream delivery evidence to authorized parties.
     */
    public function streamEvidence(Request $request, DeliveryEvidence $evidence)
    {
        $user = $this->getActiveUser();
        $transaction = $evidence->transaction;

        $isAuthorized = $user->isAdmin() || (int) $user->id === (int) $evidence->uploaded_by;
        if (! $isAuthorized && $transaction instanceof PurchaseOrder) {
            $isAuthorized = (int) $user->id === (int) $transaction->buyer_id
                || (int) $user->id === (int) $transaction->seller_user_id;
        }

        if (! $isAuthorized) {
            abort(403, 'You are not authorized to access this delivery evidence.');
        }

        $filePath = str_replace('storage/', '', $evidence->storage_path);
        $disk = Storage::disk('local')->exists($filePath) ? 'local' : (Storage::disk('public')->exists($filePath) ? 'public' : null);

        if (! $disk) {
            abort(404, 'Delivery evidence file not found.');
        }

        return Storage::disk($disk)->response($filePath, $evidence->original_filename ?: null, [
            'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
        ]);
    }
}
