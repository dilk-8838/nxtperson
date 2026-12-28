<?php

namespace App\Http\Controllers;

use App\Models\BuyerOrganization;
use App\Models\CorporateEnquiry;
use App\Models\Dispute;
use App\Models\LogisticsOrganization;
use App\Models\OrganizationOwnerRecoveryRequest;
use App\Models\OutboxEvent;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\OutboxService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminEnterpriseController extends Controller
{
    public function index(): View
    {
        $enquiries = CorporateEnquiry::orderByDesc('id')->paginate(15, ['*'], 'enquiries_page');
        $recoveryRequests = OrganizationOwnerRecoveryRequest::orderByDesc('id')->take(20)->get();
        $buyerOrgs = BuyerOrganization::orderByDesc('id')->take(20)->get();
        $logisticsOrgs = LogisticsOrganization::orderByDesc('id')->take(20)->get();
        $warehouses = Warehouse::with(['ownerBuyerOrganization', 'ownerLogisticsOrganization', 'operatorBuyerOrganization', 'operatorLogisticsOrganization'])->orderByDesc('id')->take(20)->get();
        $disputes = Dispute::orderByDesc('id')->take(20)->get();
        $outboxFailures = OutboxEvent::whereIn('status', [OutboxEvent::STATUS_FAILED, OutboxEvent::STATUS_PERMANENTLY_FAILED])
            ->orderByDesc('id')
            ->take(25)
            ->get();

        return view('pages.admin-enterprise', compact('enquiries', 'recoveryRequests', 'buyerOrgs', 'logisticsOrgs', 'warehouses', 'disputes', 'outboxFailures'));
    }

    public function reviewBuyerOrg(Request $request, BuyerOrganization $organization): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:active,suspended,deactivated'],
            'verification_status' => ['required', 'in:pending,verified,rejected'],
            'rejection_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $organization->update([
            'status' => $validated['status'],
            'verification_status' => $validated['verification_status'],
            'rejection_reason' => $validated['rejection_reason'] ?? null,
            'verified_at' => $validated['verification_status'] === 'verified' ? now() : null,
            'verified_by' => $validated['verification_status'] === 'verified' ? Auth::id() : null,
        ]);

        return redirect()->route('admin.enterprise.index')->with('success', "Buyer Organization '{$organization->name}' updated.");
    }

    public function reviewLogisticsOrg(Request $request, LogisticsOrganization $organization): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:active,suspended,deactivated'],
            'verification_status' => ['required', 'in:pending,verified,rejected'],
            'rejection_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $organization->update([
            'status' => $validated['status'],
            'verification_status' => $validated['verification_status'],
            'rejection_reason' => $validated['rejection_reason'] ?? null,
            'verified_at' => $validated['verification_status'] === 'verified' ? now() : null,
            'verified_by' => $validated['verification_status'] === 'verified' ? Auth::id() : null,
        ]);

        return redirect()->route('admin.enterprise.index')->with('success', "Logistics Organization '{$organization->name}' updated.");
    }

    public function replaceWarehouseOperator(Request $request, Warehouse $warehouse): RedirectResponse
    {
        $validated = $request->validate([
            'operator_type' => ['required', 'in:buyer,logistics'],
            'operator_id' => ['required', 'integer'],
        ]);

        $targetTable = $validated['operator_type'] === 'buyer' ? 'buyer_organizations' : 'logistics_organizations';
        $request->validate([
            'operator_id' => ["exists:{$targetTable},id"],
        ]);

        $operatorModel = $validated['operator_type'] === 'buyer'
            ? \App\Models\BuyerOrganization::findOrFail($validated['operator_id'])
            : \App\Models\LogisticsOrganization::findOrFail($validated['operator_id']);
        if (($operatorModel->status ?? null) !== 'active') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'operator_id' => ['Selected operator organization must be active.'],
            ]);
        }

        $warehouse->update([
            'operator_buyer_org_id' => $validated['operator_type'] === 'buyer' ? $validated['operator_id'] : null,
            'operator_logistics_org_id' => $validated['operator_type'] === 'logistics' ? $validated['operator_id'] : null,
        ]);

        return redirect()->route('admin.enterprise.index')->with('success', "Operator reassigned for Warehouse '{$warehouse->name}' without cancelling existing stock or POs.");
    }

    public function reviewRecovery(Request $request, OrganizationOwnerRecoveryRequest $recovery): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'target_user_email' => ['nullable', 'required_if:decision,approve', 'email', 'exists:users,email'],
            'resolution_notes' => ['required', 'string', 'max:1000'],
        ]);

        if ($validated['decision'] === 'approve') {
            $targetUser = User::where('email', $validated['target_user_email'])->firstOrFail();
            PasswordResetController::grantRecoveredOwnerAccess($recovery, $targetUser);
            $recovery->update([
                'status' => OrganizationOwnerRecoveryRequest::STATUS_APPROVED,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
                'resolution_notes' => $validated['resolution_notes'],
            ]);
        } else {
            $recovery->update([
                'status' => OrganizationOwnerRecoveryRequest::STATUS_REJECTED,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
                'resolution_notes' => $validated['resolution_notes'],
            ]);
        }

        return redirect()->route('admin.enterprise.index')->with('success', "Recovery request #{$recovery->request_number} processed.");
    }

    public function updateEnquiryStatus(Request $request, CorporateEnquiry $enquiry): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:new,in_review,responded,closed'],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $enquiry->update([
            'status' => $validated['status'],
            'admin_notes' => $validated['admin_notes'] ?? $enquiry->admin_notes,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        return redirect()->route('admin.enterprise.index')->with('success', "Enquiry #{$enquiry->enquiry_number} updated.");
    }

    public function retryOutboxEvent(OutboxEvent $event, OutboxService $outbox): RedirectResponse
    {
        $outbox->retryEvent($event);

        return redirect()->route('admin.enterprise.index')->with('success', "Outbox event #{$event->id} ({$event->event_type}) queued for retry.");
    }
}
