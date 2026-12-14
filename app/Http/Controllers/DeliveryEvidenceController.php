<?php

namespace App\Http\Controllers;

use App\Models\DeliveryEvidence;
use App\Models\ProduceReservation;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\ProduceReservationVerificationService;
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

        $isParty = $this->isAuthorizedForTransaction($user, $transaction);

        if (! $isParty) {
            abort(403, 'You are not authorized to upload delivery evidence for this transaction.');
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

        $isAuthorized = (int) $user->id === (int) $evidence->uploaded_by
            || $this->isAuthorizedForTransaction($user, $transaction);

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

    /**
     * Independently verify reservation delivery evidence and update verified accepted/rejected/quarantined quantities.
     */
    public function verifyReservation(
        Request $request,
        ProduceReservation $reservation,
        ProduceReservationVerificationService $verificationService
    ) {
        $user = $this->getActiveUser();

        $validated = $request->validate([
            'delivery_evidence_id' => ['required', 'integer', 'exists:delivery_evidences,id'],
            'accepted_quantity_kg' => ['required', 'numeric', 'min:0'],
            'rejected_quantity_kg' => ['nullable', 'numeric', 'min:0'],
            'quarantined_quantity_kg' => ['nullable', 'numeric', 'min:0'],
            'quarantine_compartment_id' => ['nullable', 'integer', 'exists:warehouse_compartments,id'],
            'idempotency_key' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! $this->isAuthorizedForTransaction($user, $reservation)) {
            abort(403, 'You are not authorized to verify delivery for this reservation.');
        }

        $evidence = DeliveryEvidence::findOrFail($validated['delivery_evidence_id']);
        $verificationService->verifyDelivery($reservation, $evidence, $user, $validated, $validated['idempotency_key']);

        return redirect()->back()->with('success', 'Reservation delivery verified and recorded.');
    }

    protected function isAuthorizedForTransaction(User $user, mixed $transaction): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($transaction instanceof PurchaseOrder) {
            return (int) $user->id === (int) $transaction->buyer_id
                || (int) $user->id === (int) $transaction->seller_user_id;
        }

        if ($transaction instanceof ProduceReservation) {
            $transaction->loadMissing('lot');

            return (int) $user->id === (int) $transaction->buyer_id
                || ($transaction->lot !== null && (int) $user->id === (int) $transaction->lot->farmer_id);
        }

        return false;
    }
}
