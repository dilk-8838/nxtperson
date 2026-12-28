<?php

namespace App\Http\Controllers;

use App\Models\FpoGateEntry;
use App\Models\FpoMember;
use App\Models\FpoOperationalException;
use App\Models\FpoOperationAuditLog;
use App\Models\FpoOrganization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FpoExceptionController extends Controller
{
    /**
     * Resolve active FPO user and organization context.
     */
    protected function getFpoContext(): array
    {
        $user = Auth::user();
        if (! $user) {
            abort(401, 'Unauthenticated');
        }

        if ($user->isAdmin()) {
            $org = FpoOrganization::first();

            return [$user, $org];
        }

        if (! $user->isFpo()) {
            abort(403, 'Unauthorized');
        }

        $org = $user->primaryFpoOrganization();
        if (! $org) {
            abort(403, 'You are not assigned to an active FPO organization.');
        }

        return [$user, $org];
    }

    /**
     * Display operational exceptions register.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login');
        }

        [$currentUser, $organization] = $this->getFpoContext();

        $query = FpoOperationalException::with(['fpoOrganization', 'gateEntry', 'creator', 'resolver', 'assignee'])
            ->orderBy('id', 'desc');

        if (! $user->isAdmin() && $organization) {
            $query->where('fpo_organization_id', $organization->id);
        }

        if ($request->filled('severity')) {
            $query->where('severity', $request->input('severity'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('type')) {
            $query->where('exception_type', $request->input('type'));
        }

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('exception_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $exceptions = $query->paginate(12)->withQueryString();

        $stats = [
            'total' => (clone $query)->count(),
            'open' => (clone $query)->whereIn('status', [FpoOperationalException::STATUS_OPEN, FpoOperationalException::STATUS_UNDER_REVIEW])->count(),
            'critical' => (clone $query)->where('severity', FpoOperationalException::SEVERITY_CRITICAL)->where('status', 'open')->count(),
            'resolved' => (clone $query)->where('status', FpoOperationalException::STATUS_RESOLVED)->count(),
        ];

        return view('pages.fpo-exceptions-index', compact('exceptions', 'stats', 'organization', 'user'));
    }

    /**
     * Create manual operational exception.
     */
    public function store(Request $request, ?FpoGateEntry $entry = null)
    {
        $user = Auth::user();
        if (! $user) {
            abort(401, 'Unauthenticated');
        }

        [$currentUser, $organization] = $this->getFpoContext();

        if (! $user->isAdmin() && ! $user->fpoOrganizations()
            ->where('fpo_organizations.id', $organization->id)
            ->where('fpo_organizations.verification_status', '!=', \App\Models\FpoOrganization::STATUS_SUSPENDED)
            ->wherePivotIn('role_in_fpo', \App\Policies\FpoGateEntryPolicy::QA_ROLES)
            ->exists()) {
            abort(403, 'Unauthorized FPO role to log operational exceptions.');
        }

        $validated = $request->validate([
            'fpo_gate_entry_id' => 'nullable|exists:fpo_gate_entries,id',
            'exception_type' => 'required|string|in:weight_discrepancy,quality_failure,missing_sample,stock_mismatch,quantity_mismatch,unauthorized_exit',
            'severity' => 'required|string|in:low,medium,critical',
            'title' => 'required|string|max:150',
            'description' => 'required|string|max:1000',
        ]);

        $gateEntryId = $validated['fpo_gate_entry_id'] ?? $entry?->id;
        $targetOrgId = $organization->id;
        if ($gateEntryId !== null) {
            $targetEntry = FpoGateEntry::findOrFail($gateEntryId);
            if (! $user->isAdmin() && (int) $targetEntry->fpo_organization_id !== (int) $organization->id) {
                abort(403, 'Gate entry does not belong to your FPO organization.');
            }
            $targetOrgId = (int) $targetEntry->fpo_organization_id;
        }
        $exceptionNumber = 'EXC-'.date('Ymd').'-'.rand(1000, 9999);

        $exception = \App\Support\SqliteSerializedWrite::run(function () use ($targetOrgId, $gateEntryId, $validated, $exceptionNumber, $user) {
            $exception = FpoOperationalException::create([
                'exception_number' => $exceptionNumber,
                'fpo_organization_id' => $targetOrgId,
                'fpo_gate_entry_id' => $gateEntryId,
                'exception_type' => $validated['exception_type'],
                'severity' => $validated['severity'],
                'title' => $validated['title'],
                'description' => $validated['description'],
                'status' => FpoOperationalException::STATUS_OPEN,
                'created_by' => $user->id,
            ]);

            FpoOperationAuditLog::log(
                fpoOrgId: $targetOrgId,
                gateEntryId: $gateEntryId,
                entityType: 'exception',
                entityId: $exception->id,
                action: 'created',
                actor: $user,
                fromState: null,
                toState: FpoOperationalException::STATUS_OPEN,
                reason: "Operational exception raised: {$exception->title} ({$exception->severity})"
            );

            return $exception;
        });

        return redirect()->back()
            ->with('success', "Exception #{$exception->exception_number} has been logged.");
    }

    /**
     * Resolve exception with documented action taken, reason, and actor.
     */
    public function resolve(Request $request, FpoOperationalException $exception)
    {
        $user = Auth::user();
        if (! $user) {
            abort(401, 'Unauthenticated');
        }

        if ($user->isSuspended()) {
            abort(403, 'Your account is suspended.');
        }

        [$currentUser, $organization] = $this->getFpoContext();

        if (! $user->isAdmin()) {
            if ((int) $exception->fpo_organization_id !== (int) $organization?->id) {
                abort(403, 'Exception does not belong to your FPO organization.');
            }

            if (! $user->fpoOrganizations()
                ->where('fpo_organizations.id', $exception->fpo_organization_id)
                ->where('fpo_organizations.verification_status', '!=', \App\Models\FpoOrganization::STATUS_SUSPENDED)
                ->wherePivotIn('role_in_fpo', \App\Policies\FpoGateEntryPolicy::OPERATOR_ROLES)
                ->exists()) {
                abort(403, 'Unauthorized FPO role to resolve operational exceptions.');
            }
        }

        $validated = $request->validate([
            'resolution_action' => 'required|string|max:500',
            'resolution_reason' => 'required|string|max:500',
        ]);

        \App\Support\SqliteSerializedWrite::run(function () use ($exception, $validated, $user, $organization) {
            $lockedUser = \App\Models\User::whereKey($user->id)->firstOrFail();
            if (! $lockedUser->isActive()) {
                abort(403, 'Your account is not active.');
            }

            $lockedException = FpoOperationalException::where('id', $exception->id)->lockForUpdate()->firstOrFail();

            $orgApproved = \App\Models\FpoOrganization::where('id', $lockedException->fpo_organization_id)
                ->where('verification_status', \App\Models\FpoOrganization::STATUS_APPROVED)
                ->exists();
            if (! $orgApproved) {
                abort(403, 'FPO organization is not approved or is suspended.');
            }

            if (! $lockedUser->isAdmin()) {
                if ((int) $lockedException->fpo_organization_id !== (int) $organization?->id) {
                    abort(403, 'Exception does not belong to your FPO organization.');
                }

                $isActiveAuthorized = $lockedUser->fpoOrganizations()
                    ->where('fpo_organizations.id', $lockedException->fpo_organization_id)
                    ->where('fpo_organizations.verification_status', \App\Models\FpoOrganization::STATUS_APPROVED)
                    ->wherePivotIn('role_in_fpo', \App\Policies\FpoGateEntryPolicy::OPERATOR_ROLES)
                    ->exists();

                if (! $isActiveAuthorized) {
                    abort(403, 'Unauthorized or suspended FPO membership for exception resolution.');
                }
            }

            if (in_array($lockedException->status, [FpoOperationalException::STATUS_RESOLVED, FpoOperationalException::STATUS_CLOSED], true)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'status' => 'This operational exception has already been resolved or closed.',
                ]);
            }

            if ((int) $lockedException->created_by === (int) $lockedUser->id) {
                abort(403, 'Separation of duties: the exception creator cannot resolve their own operational exception.');
            }

            if ($lockedException->exception_type === FpoOperationalException::TYPE_WEIGHT_DISCREPANCY && $lockedException->fpo_gate_entry_id) {
                $linkedWeightments = \App\Models\FpoWeightment::where('fpo_gate_entry_id', $lockedException->fpo_gate_entry_id)
                    ->where('discrepancy_flag', true)
                    ->where('discrepancy_resolved', false)
                    ->lockForUpdate()
                    ->get();

                foreach ($linkedWeightments as $linkedWeightment) {
                    if ((int) $linkedWeightment->created_by === (int) $lockedUser->id) {
                        abort(403, 'Separation of duties: the weighment recorder cannot resolve their own weight discrepancy exception.');
                    }
                }

                foreach ($linkedWeightments as $linkedWeightment) {
                    $linkedWeightment->update([
                        'discrepancy_resolved' => true,
                        'discrepancy_resolved_by' => $lockedUser->id,
                        'discrepancy_resolution_notes' => $validated['resolution_reason'],
                    ]);

                    FpoOperationAuditLog::log(
                        fpoOrgId: $lockedException->fpo_organization_id,
                        gateEntryId: $lockedException->fpo_gate_entry_id,
                        entityType: 'weightment',
                        entityId: $linkedWeightment->id,
                        action: 'discrepancy_resolved',
                        actor: $lockedUser,
                        fromState: 'discrepancy_open',
                        toState: 'discrepancy_resolved',
                        reason: $validated['resolution_reason']
                    );
                }
            }

            $previousStatus = $lockedException->status;

            $lockedException->update([
                'status' => FpoOperationalException::STATUS_RESOLVED,
                'resolution_action' => $validated['resolution_action'],
                'resolution_reason' => $validated['resolution_reason'],
                'resolved_by' => $lockedUser->id,
                'resolved_at' => now(),
            ]);

            FpoOperationAuditLog::log(
                fpoOrgId: $lockedException->fpo_organization_id,
                gateEntryId: $lockedException->fpo_gate_entry_id,
                entityType: 'exception',
                entityId: $lockedException->id,
                action: 'resolved',
                actor: $lockedUser,
                fromState: $previousStatus,
                toState: FpoOperationalException::STATUS_RESOLVED,
                reason: "Exception resolved: Action: {$validated['resolution_action']}. Reason: {$validated['resolution_reason']}."
            );
        });

        return redirect()->back()
            ->with('success', "Exception #{$exception->exception_number} marked as resolved.");
    }
}
