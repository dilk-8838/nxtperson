<?php

namespace App\Http\Controllers;

use App\Models\Dispute;
use App\Models\DisputeEvidence;
use App\Models\PurchaseOrder;
use App\Services\DisputeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class DisputeController extends Controller
{
    public function index(): View
    {
        $user = Auth::user() ?? abort(401);
        $query = Dispute::with(['purchaseOrder', 'goodsReceiptNote'])->orderByDesc('id');

        if (! $user->isAdmin()) {
            $supplierOrgIds = $user->supplierOrganizations()->pluck('supplier_organizations.id')->all();
            $fpoOrgIds = $user->fpoOrganizations()->pluck('fpo_organizations.id')->all();
            $buyerOrgIds = $user->buyerOrganizations()->pluck('buyer_organizations.id')->all();

            $query->whereHas('purchaseOrder', function ($q) use ($user, $supplierOrgIds, $fpoOrgIds, $buyerOrgIds): void {
                $q->where('buyer_id', $user->id)
                    ->orWhere('seller_user_id', $user->id)
                    ->orWhereIn('supplier_organization_id', $supplierOrgIds)
                    ->orWhereIn('fpo_organization_id', $fpoOrgIds)
                    ->orWhereIn('buyer_organization_id', $buyerOrgIds);
            });
        }

        $disputes = $query->paginate(15);

        return view('pages.enterprise.disputes-index', compact('disputes'));
    }

    public function store(Request $request, PurchaseOrder $order, DisputeService $disputeService): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('participateInDispute', $order);

        $validated = $request->validate([
            'goods_receipt_note_id' => ['nullable', 'exists:goods_receipt_notes,id'],
            'category' => ['required', 'in:quality,quantity_shortage,weight_discrepancy,damage,payment,delivery_delay'],
            'claimed_amount_paise' => ['nullable', 'integer', 'min:0'],
            'notes' => ['required', 'string', 'max:2000'],
            'evidence' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $dispute = $disputeService->openDispute($order, $user, $validated);

        if ($request->hasFile('evidence')) {
            DisputeEvidence::create([
                'dispute_id' => $dispute->id,
                'uploaded_by' => $user->id,
                'file_path' => $request->file('evidence')->store('private/dispute_evidence'),
                'description' => 'Initial dispute evidence',
            ]);
        }

        return redirect()->route('disputes.show', $dispute->id)->with('success', "Dispute #{$dispute->dispute_number} opened.");
    }

    public function show(Dispute $dispute): View
    {
        $this->authorize('view', $dispute);
        $dispute->load(['purchaseOrder', 'goodsReceiptNote', 'evidences', 'logs', 'appliedAdjustment.invoice']);

        return view('pages.enterprise.dispute-show', compact('dispute'));
    }

    public function escalate(Request $request, Dispute $dispute, DisputeService $disputeService): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('escalate', $dispute);

        $validated = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        if ($user->isAdmin()) {
            Log::info('audit.platform_admin.dispute_escalate', [
                'actor_id' => $user->id,
                'entity_type' => Dispute::class,
                'entity_id' => $dispute->id,
                'reason' => $validated['reason'],
                'timestamp' => now()->toIso8601String(),
            ]);
        }
        $disputeService->escalate($dispute, $user, $validated['reason']);

        return redirect()->route('disputes.show', $dispute->id)->with('success', 'Dispute escalated to next level.');
    }

    public function propose(Request $request, Dispute $dispute, DisputeService $disputeService): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('proposeSettlement', $dispute);

        $this->rupeesToPaise($request, 'proposed_amount');

        $validated = $request->validate([
            'proposed_amount_paise' => ['required', 'integer', 'min:0'],
            'proposal_summary' => ['required', 'string', 'max:1000'],
        ]);

        if ($user->isAdmin()) {
            Log::info('audit.platform_admin.dispute_propose', [
                'actor_id' => $user->id,
                'entity_type' => Dispute::class,
                'entity_id' => $dispute->id,
                'reason' => $validated['proposal_summary'],
                'timestamp' => now()->toIso8601String(),
            ]);
        }

        $disputeService->proposeSettlement($dispute, $user, (int) $validated['proposed_amount_paise'], $validated['proposal_summary']);

        return redirect()->route('disputes.show', $dispute->id)->with('success', 'Settlement proposal recorded for counterparty consent.');
    }

    public function resolve(Request $request, Dispute $dispute, DisputeService $disputeService): RedirectResponse
    {
        $user = Auth::user() ?? abort(401);
        $this->authorize('resolve', $dispute);

        $this->rupeesToPaise($request, 'resolved_amount');

        $validated = $request->validate([
            'resolved_amount_paise' => ['nullable', 'integer', 'min:0'],
            'resolution_summary' => ['required', 'string', 'max:2000'],
            'financial_consequence' => ['nullable', 'string', 'max:1000'],
            'inventory_consequence' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($user->isAdmin()) {
            Log::info('audit.platform_admin.dispute_resolve', [
                'actor_id' => $user->id,
                'entity_type' => Dispute::class,
                'entity_id' => $dispute->id,
                'reason' => $validated['resolution_summary'],
                'timestamp' => now()->toIso8601String(),
            ]);
        }

        $resolved = $disputeService->resolve($dispute, $user, $validated);
        $message = $resolved->applied_adjustment_id
            ? 'Dispute resolved. The credit note needs independent approval before the invoice changes.'
            : 'Dispute resolved and logged.';

        return redirect()->route('disputes.show', $dispute->id)->with('success', $message);
    }

    /**
     * People type rupees on the form; the service and ledger work in paise.
     */
    private function rupeesToPaise(Request $request, string $field): void
    {
        if ($request->filled($field)) {
            $request->validate([$field => ['numeric', 'min:0', 'decimal:0,2']]);
            $request->merge(["{$field}_paise" => (int) round((float) $request->input($field) * 100)]);
        }
    }
}
