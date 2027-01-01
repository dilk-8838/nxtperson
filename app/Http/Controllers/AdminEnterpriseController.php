<?php

namespace App\Http\Controllers;

use App\Models\BuyerMember;
use App\Models\BuyerOrganization;
use App\Models\CorporateEnquiry;
use App\Models\Dispute;
use App\Models\FpoMember;
use App\Models\FpoOrganization;
use App\Models\LogisticsMember;
use App\Models\LogisticsOrganization;
use App\Models\OrganizationOwnerRecoveryAuditLog;
use App\Models\OrganizationOwnerRecoveryRequest;
use App\Models\OutboxEvent;
use App\Models\SupplierMember;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\OutboxService;
use App\Support\SqliteSerializedWrite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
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
            'recovery_mode' => ['nullable', 'in:additional_owner,compromised_owner'],
            'target_user_email' => ['nullable', 'required_if:decision,approve', 'email'],
            'compromised_owner_email' => ['nullable', 'email'],
            'resolution_notes' => ['required', 'string', 'max:1000'],
        ]);

        $reviewer = Auth::user();
        $reviewerEmail = strtolower(trim((string) $reviewer?->email));
        $requesterEmail = strtolower(trim((string) $recovery->requester_email));

        // Separation of duties (Decision #8): reviewer cannot self-approve a request they submitted.
        if (
            ($recovery->requester_user_id !== null && (int) $recovery->requester_user_id === (int) Auth::id())
            || ($requesterEmail !== '' && $reviewerEmail !== '' && $requesterEmail === $reviewerEmail)
        ) {
            return redirect()->route('admin.enterprise.index')
                ->withErrors(['recovery' => 'Separation of duties violation: you cannot review a recovery request you submitted.']);
        }

        $recoveryMode = $validated['recovery_mode']
            ?? $recovery->recovery_mode
            ?? OrganizationOwnerRecoveryRequest::MODE_ADDITIONAL_OWNER;

        $normalizedTargetEmail = isset($validated['target_user_email'])
            ? strtolower(trim($validated['target_user_email']))
            : null;
        $normalizedCompromisedEmail = isset($validated['compromised_owner_email'])
            ? strtolower(trim($validated['compromised_owner_email']))
            : ($recovery->compromised_owner_email ? strtolower(trim($recovery->compromised_owner_email)) : null);

        $newStatus = $validated['decision'] === 'approve'
            ? OrganizationOwnerRecoveryRequest::STATUS_APPROVED
            : OrganizationOwnerRecoveryRequest::STATUS_REJECTED;

        $result = SqliteSerializedWrite::run(function () use (
            $recovery,
            $validated,
            $newStatus,
            $recoveryMode,
            $normalizedTargetEmail,
            $normalizedCompromisedEmail
        ): array {
            $locked = OrganizationOwnerRecoveryRequest::where('id', $recovery->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== OrganizationOwnerRecoveryRequest::STATUS_PENDING) {
                return ['ok' => false, 'field' => 'recovery', 'message' => "Recovery request #{$locked->request_number} has already been processed ({$locked->status})."];
            }

            $activeOwnersBefore = $this->countActiveOwners($locked->organization_type, (int) $locked->organization_id);
            $targetUser = null;
            $compromisedUser = null;

            if ($validated['decision'] === 'approve') {
                $targetUser = User::whereRaw('LOWER(TRIM(email)) = ?', [$normalizedTargetEmail])->first();
                if (! $targetUser) {
                    return ['ok' => false, 'field' => 'target_user_email', 'message' => 'Target user account could not be found.'];
                }

                if ((int) $targetUser->id === (int) Auth::id()) {
                    return ['ok' => false, 'field' => 'target_user_email', 'message' => 'Separation of duties violation: you cannot grant recovered owner access to your own account.'];
                }

                if (! $targetUser->isActive()) {
                    return ['ok' => false, 'field' => 'target_user_email', 'message' => 'Target user account must be active before granting recovered owner access.'];
                }

                $orgIsEligible = match ($locked->organization_type) {
                    'buyer' => BuyerOrganization::where('id', $locked->organization_id)->where('status', 'active')->exists(),
                    'logistics' => LogisticsOrganization::where('id', $locked->organization_id)->where('status', 'active')->exists(),
                    'supplier' => SupplierOrganization::where('id', $locked->organization_id)
                        ->where('verification_status', '!=', SupplierOrganization::STATUS_SUSPENDED)
                        ->exists(),
                    'fpo' => FpoOrganization::where('id', $locked->organization_id)
                        ->where('verification_status', '!=', FpoOrganization::STATUS_SUSPENDED)
                        ->exists(),
                    default => false,
                };

                if (! $orgIsEligible) {
                    return ['ok' => false, 'field' => 'recovery', 'message' => 'Target organization does not exist or is not active/eligible for owner recovery.'];
                }

                if ($recoveryMode === OrganizationOwnerRecoveryRequest::MODE_COMPROMISED_OWNER) {
                    if ($normalizedCompromisedEmail === null || $normalizedCompromisedEmail === '') {
                        return ['ok' => false, 'field' => 'compromised_owner_email', 'message' => 'Compromised-owner recovery requires explicitly identifying the compromised owner email.'];
                    }

                    $compromisedUser = User::whereRaw('LOWER(TRIM(email)) = ?', [$normalizedCompromisedEmail])->first();
                    if (! $compromisedUser) {
                        return ['ok' => false, 'field' => 'compromised_owner_email', 'message' => 'Specified compromised owner account could not be found.'];
                    }

                    if ((int) $compromisedUser->id === (int) $targetUser->id) {
                        return ['ok' => false, 'field' => 'compromised_owner_email', 'message' => 'The compromised owner account cannot be the same as the target recovery account.'];
                    }

                    if (! $this->isActiveOwnerOfOrg($locked->organization_type, (int) $locked->organization_id, (int) $compromisedUser->id)) {
                        return ['ok' => false, 'field' => 'compromised_owner_email', 'message' => 'Specified user is not currently an active owner of this organization.'];
                    }
                }
            }

            $updated = OrganizationOwnerRecoveryRequest::where('id', $locked->id)
                ->where('status', OrganizationOwnerRecoveryRequest::STATUS_PENDING)
                ->update([
                    'status' => $newStatus,
                    'recovery_mode' => $recoveryMode,
                    'reviewed_by' => Auth::id(),
                    'granted_user_id' => $targetUser?->id,
                    'compromised_user_id' => $compromisedUser?->id,
                    'compromised_owner_email' => $compromisedUser ? strtolower(trim($compromisedUser->email)) : $normalizedCompromisedEmail,
                    'reviewed_at' => now(),
                    'resolution_notes' => $validated['resolution_notes'],
                ]);

            if ($updated !== 1) {
                return ['ok' => false, 'field' => 'recovery', 'message' => "Recovery request #{$locked->request_number} was already processed concurrently."];
            }

            if ($targetUser !== null) {
                // Grant recovered owner first so organization always retains >= 1 active owner.
                PasswordResetController::grantRecoveredOwnerAccess($locked, $targetUser);

                if ($recoveryMode === OrganizationOwnerRecoveryRequest::MODE_COMPROMISED_OWNER && $compromisedUser !== null) {
                    $this->revokeCompromisedOwner($locked->organization_type, (int) $locked->organization_id, $compromisedUser);
                }
            }

            $activeOwnersAfter = $this->countActiveOwners($locked->organization_type, (int) $locked->organization_id);

            OrganizationOwnerRecoveryAuditLog::create([
                'recovery_request_id' => $locked->id,
                'organization_type' => $locked->organization_type,
                'organization_id' => $locked->organization_id,
                'action' => $newStatus,
                'recovery_mode' => $recoveryMode,
                'previous_status' => OrganizationOwnerRecoveryRequest::STATUS_PENDING,
                'new_status' => $newStatus,
                'actor_user_id' => Auth::id(),
                'granted_user_id' => $targetUser?->id,
                'compromised_user_id' => $compromisedUser?->id,
                'compromised_owner_email' => $compromisedUser ? strtolower(trim($compromisedUser->email)) : $normalizedCompromisedEmail,
                'active_owner_count_before' => $activeOwnersBefore,
                'active_owner_count_after' => $activeOwnersAfter,
                'resolution_notes' => $validated['resolution_notes'],
                'metadata_json' => [
                    'request_number' => $locked->request_number,
                ],
            ]);

            return [
                'ok' => true,
                'request_number' => $locked->request_number,
                'target_user_id' => $targetUser?->id,
                'compromised_user_id' => $compromisedUser?->id,
            ];
        });

        if (! $result['ok']) {
            return redirect()->route('admin.enterprise.index')
                ->withErrors([$result['field'] => $result['message']]);
        }

        Log::info('org_recovery.reviewed', [
            'recovery_request_id' => $recovery->id,
            'request_number' => $result['request_number'],
            'organization_type' => $recovery->organization_type,
            'organization_id' => $recovery->organization_id,
            'recovery_mode' => $recoveryMode,
            'previous_status' => OrganizationOwnerRecoveryRequest::STATUS_PENDING,
            'new_status' => $newStatus,
            'reviewer_user_id' => Auth::id(),
            'target_user_id' => $result['target_user_id'],
            'compromised_user_id' => $result['compromised_user_id'],
        ]);

        return redirect()->route('admin.enterprise.index')->with('success', "Recovery request #{$result['request_number']} processed.");
    }

    private function countActiveOwners(string $orgType, int $orgId): int
    {
        return match ($orgType) {
            'buyer' => BuyerMember::where('buyer_organization_id', $orgId)
                ->where('role_in_org', BuyerMember::ROLE_OWNER)
                ->where('status', BuyerMember::STATUS_ACTIVE)
                ->count(),
            'logistics' => LogisticsMember::where('logistics_organization_id', $orgId)
                ->where('role_in_org', LogisticsMember::ROLE_OWNER)
                ->where('status', LogisticsMember::STATUS_ACTIVE)
                ->count(),
            'supplier' => SupplierMember::where('supplier_organization_id', $orgId)
                ->where('role_in_org', 'owner')
                ->where('status', SupplierMember::STATUS_ACTIVE)
                ->count(),
            'fpo' => FpoMember::where('fpo_organization_id', $orgId)
                ->where('role_in_fpo', 'admin')
                ->where('status', FpoMember::STATUS_ACTIVE)
                ->count(),
            default => 0,
        };
    }

    private function isActiveOwnerOfOrg(string $orgType, int $orgId, int $userId): bool
    {
        return match ($orgType) {
            'buyer' => BuyerMember::where('buyer_organization_id', $orgId)
                ->where('user_id', $userId)
                ->where('role_in_org', BuyerMember::ROLE_OWNER)
                ->where('status', BuyerMember::STATUS_ACTIVE)
                ->exists(),
            'logistics' => LogisticsMember::where('logistics_organization_id', $orgId)
                ->where('user_id', $userId)
                ->where('role_in_org', LogisticsMember::ROLE_OWNER)
                ->where('status', LogisticsMember::STATUS_ACTIVE)
                ->exists(),
            'supplier' => SupplierMember::where('supplier_organization_id', $orgId)
                ->where('user_id', $userId)
                ->where('role_in_org', 'owner')
                ->where('status', SupplierMember::STATUS_ACTIVE)
                ->exists(),
            'fpo' => FpoMember::where('fpo_organization_id', $orgId)
                ->where('user_id', $userId)
                ->where('role_in_fpo', 'admin')
                ->where('status', FpoMember::STATUS_ACTIVE)
                ->exists(),
            default => false,
        };
    }

    private function revokeCompromisedOwner(string $orgType, int $orgId, User $compromisedUser): void
    {
        $now = now();
        match ($orgType) {
            'buyer' => BuyerMember::where('buyer_organization_id', $orgId)
                ->where('user_id', $compromisedUser->id)
                ->update(['status' => BuyerMember::STATUS_SUSPENDED, 'deactivated_at' => $now]),
            'logistics' => LogisticsMember::where('logistics_organization_id', $orgId)
                ->where('user_id', $compromisedUser->id)
                ->update(['status' => LogisticsMember::STATUS_SUSPENDED, 'deactivated_at' => $now]),
            'supplier' => SupplierMember::where('supplier_organization_id', $orgId)
                ->where('user_id', $compromisedUser->id)
                ->update(['status' => SupplierMember::STATUS_SUSPENDED, 'deactivated_at' => $now, 'is_primary_contact' => false]),
            'fpo' => FpoMember::where('fpo_organization_id', $orgId)
                ->where('user_id', $compromisedUser->id)
                ->update(['status' => FpoMember::STATUS_SUSPENDED, 'deactivated_at' => $now, 'is_primary' => false]),
            default => null,
        };

        // Invalidate the compromised owner's sessions and remember token.
        $compromisedUser->forceFill(['remember_token' => null])->save();
        if (config('session.driver') === 'database') {
            DB::table('sessions')->where('user_id', $compromisedUser->id)->delete();
        }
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
