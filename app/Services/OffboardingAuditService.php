<?php

namespace App\Services;

use App\Models\Advisory;
use App\Models\BuyerMember;
use App\Models\Dispute;
use App\Models\FpoMember;
use App\Models\GoodsReceiptNote;
use App\Models\InvoiceAdjustment;
use App\Models\LogisticsMember;
use App\Models\MembershipOffboardingAuditLog;
use App\Models\ProduceReservation;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderReturn;
use App\Models\RefundRequest;
use App\Models\SoilTestRequest;
use App\Models\SupplierMember;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStaffMembership;
use Illuminate\Support\Facades\Schema;

class OffboardingAuditService
{
    /**
     * Record an immutable membership lifecycle transition audit entry.
     *
     * Implements Decision 19 (P00-042):
     * - Never overwrites historical actor attribution on transactional/financial records.
     * - Never auto-approves any pending request.
     * - Reassigns only assignable officer queues (Advisory, SoilTestRequest) when leaving
     *   active status and an active replacement organization administrator exists.
     * - Sets escalated_flag = true when pending items exist and no replacement admin exists.
     */
    public function recordMembershipTransition(
        ?User $actor,
        int $targetUserId,
        string $membershipType,
        int $membershipId,
        string $organizationType,
        int $organizationId,
        ?string $previousStatus,
        string $newStatus,
        ?string $previousRole,
        ?string $newRole,
        ?string $reason = null,
    ): MembershipOffboardingAuditLog {
        $action = $this->resolveAction($previousStatus, $newStatus, $previousRole, $newRole);
        $isLeavingActive = $previousStatus === 'active' && $newStatus !== 'active';

        $replacementAdminId = $isLeavingActive
            ? $this->findActiveReplacementAdminId($organizationType, $organizationId, $targetUserId)
            : null;
        $hasReplacementAdmin = $replacementAdminId !== null;

        $historical = $this->scanHistoricalPending($targetUserId, $isLeavingActive, $organizationType, $organizationId);
        $assignable = $this->scanAndReassignPending(
            $targetUserId,
            $isLeavingActive,
            $replacementAdminId,
            $organizationType,
            $organizationId,
        );

        $hasPendingHistorical = $historical['total_count'] > 0;
        $hasPendingAssignable = $assignable['total_count'] > 0;
        $escalated = $isLeavingActive && ($hasPendingHistorical || $hasPendingAssignable) && ! $hasReplacementAdmin;

        $summary = [
            'requires_reevaluation' => $isLeavingActive && $hasPendingHistorical,
            'has_replacement_admin' => $hasReplacementAdmin,
            'replacement_admin_user_id' => $replacementAdminId,
            'historical_pending' => $historical['items'],
            'historical_total_count' => $historical['total_count'],
            'assignable_pending' => $assignable['items'],
            'assignable_total_count' => $assignable['total_count'],
            'reassigned_total_count' => $assignable['reassigned_total_count'],
        ];

        return MembershipOffboardingAuditLog::create([
            'actor_user_id' => $actor?->id,
            'target_user_id' => $targetUserId,
            'membership_type' => $membershipType,
            'membership_id' => $membershipId,
            'organization_type' => $organizationType,
            'organization_id' => $organizationId,
            'action' => $action,
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
            'previous_role' => $previousRole,
            'new_role' => $newRole,
            'pending_items_summary' => $summary,
            'escalated_flag' => $escalated,
            'reason' => $reason,
        ]);
    }

    /**
     * Check whether another active administrator exists for the organization.
     */
    public function hasActiveReplacementAdmin(string $organizationType, int $organizationId, int $excludeUserId): bool
    {
        return $this->findActiveReplacementAdminId($organizationType, $organizationId, $excludeUserId) !== null;
    }

    /**
     * Find the user ID of another active administrator for the organization, if any.
     */
    public function findActiveReplacementAdminId(string $organizationType, int $organizationId, int $excludeUserId): ?int
    {
        return match ($organizationType) {
            'buyer_organization', 'buyer' => BuyerMember::where('buyer_organization_id', $organizationId)
                ->whereIn('role_in_org', BuyerMember::ADMIN_ROLES)
                ->where('status', BuyerMember::STATUS_ACTIVE)
                ->where('user_id', '!=', $excludeUserId)
                ->whereHas('user', fn ($u) => $u->where('status', 'active'))
                ->orderBy('id')
                ->value('user_id'),
            'logistics_organization', 'logistics' => LogisticsMember::where('logistics_organization_id', $organizationId)
                ->whereIn('role_in_org', LogisticsMember::ADMIN_ROLES)
                ->where('status', LogisticsMember::STATUS_ACTIVE)
                ->where('user_id', '!=', $excludeUserId)
                ->whereHas('user', fn ($u) => $u->where('status', 'active'))
                ->orderBy('id')
                ->value('user_id'),
            'supplier_organization', 'supplier' => SupplierMember::where('supplier_organization_id', $organizationId)
                ->whereIn('role_in_org', SupplierMember::ADMIN_ROLES)
                ->where('status', SupplierMember::STATUS_ACTIVE)
                ->where('user_id', '!=', $excludeUserId)
                ->whereHas('user', fn ($u) => $u->where('status', 'active'))
                ->orderBy('id')
                ->value('user_id'),
            'fpo_organization', 'fpo' => FpoMember::where('fpo_organization_id', $organizationId)
                ->whereIn('role_in_fpo', FpoMember::ADMIN_ROLES)
                ->where('status', FpoMember::STATUS_ACTIVE)
                ->where('user_id', '!=', $excludeUserId)
                ->whereHas('user', fn ($u) => $u->where('status', 'active'))
                ->orderBy('id')
                ->value('user_id'),
            'warehouse' => $this->findActiveWarehouseReplacementAdminId($organizationId, $excludeUserId),
            default => null,
        };
    }

    /**
     * Resolve an active replacement admin for a warehouse (manager or operator org admin).
     */
    protected function findActiveWarehouseReplacementAdminId(int $warehouseId, int $excludeUserId): ?int
    {
        $managerUserId = WarehouseStaffMembership::where('warehouse_id', $warehouseId)
            ->where('role_in_facility', WarehouseStaffMembership::ROLE_WAREHOUSE_MANAGER)
            ->where('status', WarehouseStaffMembership::STATUS_ACTIVE)
            ->where('user_id', '!=', $excludeUserId)
            ->whereHas('user', fn ($u) => $u->where('status', 'active'))
            ->orderBy('id')
            ->value('user_id');

        if ($managerUserId !== null) {
            return (int) $managerUserId;
        }

        if (! Schema::hasTable('warehouses')) {
            return null;
        }

        $warehouse = Warehouse::find($warehouseId);
        if (! $warehouse) {
            return null;
        }

        if ($warehouse->operator_buyer_org_id !== null) {
            $buyerAdminId = BuyerMember::where('buyer_organization_id', $warehouse->operator_buyer_org_id)
                ->whereIn('role_in_org', BuyerMember::ADMIN_ROLES)
                ->where('status', BuyerMember::STATUS_ACTIVE)
                ->where('user_id', '!=', $excludeUserId)
                ->whereHas('user', fn ($u) => $u->where('status', 'active'))
                ->orderBy('id')
                ->value('user_id');

            if ($buyerAdminId !== null) {
                return (int) $buyerAdminId;
            }
        }

        if ($warehouse->operator_logistics_org_id !== null) {
            $logisticsAdminId = LogisticsMember::where('logistics_organization_id', $warehouse->operator_logistics_org_id)
                ->whereIn('role_in_org', LogisticsMember::ADMIN_ROLES)
                ->where('status', LogisticsMember::STATUS_ACTIVE)
                ->where('user_id', '!=', $excludeUserId)
                ->whereHas('user', fn ($u) => $u->where('status', 'active'))
                ->orderBy('id')
                ->value('user_id');

            if ($logisticsAdminId !== null) {
                return (int) $logisticsAdminId;
            }
        }

        return null;
    }

    /**
     * Scan historical pending records where the target user appears in actor columns.
     * Never mutates any actor FK column or status.
     *
     * @return array{items: array<string, array{count: int, ids: array<int, int>, requires_reevaluation: bool}>, total_count: int}
     */
    protected function scanHistoricalPending(
        int $targetUserId,
        bool $isLeavingActive,
        ?string $organizationType = null,
        ?int $organizationId = null,
    ): array
    {
        $items = [];
        $totalCount = 0;

        $definitions = [
            'refund_requests' => [
                'model' => RefundRequest::class,
                'table' => 'refund_requests',
                'actor_columns' => ['initiated_by', 'approved_by', 'rejected_by', 'executed_by'],
                'filter' => fn ($q) => $q->whereIn('status', [
                    RefundRequest::STATUS_PENDING_APPROVAL,
                    RefundRequest::STATUS_APPROVED,
                ]),
            ],
            'invoice_adjustments' => [
                'model' => InvoiceAdjustment::class,
                'table' => 'invoice_adjustments',
                'actor_columns' => ['issued_by', 'approved_by', 'rejected_by'],
                'filter' => fn ($q) => $q->where('status', 'issued'),
            ],
            'disputes' => [
                'model' => Dispute::class,
                'table' => 'disputes',
                'actor_columns' => ['raised_by', 'proposed_by', 'buyer_consented_by', 'seller_consented_by', 'resolved_by'],
                'filter' => fn ($q) => $q->whereIn('status', [
                    Dispute::STATUS_OPEN,
                    Dispute::STATUS_UNDER_REVIEW,
                    Dispute::STATUS_ESCALATED,
                ]),
            ],
            'purchase_orders' => [
                'model' => PurchaseOrder::class,
                'table' => 'purchase_orders',
                'actor_columns' => ['buyer_id', 'seller_user_id'],
                'filter' => fn ($q) => $q->whereIn('status', [
                    PurchaseOrder::STATUS_PENDING_CONFIRMATION,
                    PurchaseOrder::STATUS_CONFIRMED,
                    PurchaseOrder::STATUS_PROCESSING,
                    PurchaseOrder::STATUS_READY_FOR_DISPATCH,
                    PurchaseOrder::STATUS_DISPATCHED,
                ]),
            ],
            'goods_receipt_notes' => [
                'model' => GoodsReceiptNote::class,
                'table' => 'goods_receipt_notes',
                'actor_columns' => ['created_by', 'finalized_by', 'commercial_accepted_by'],
                'filter' => fn ($q) => $q->where(function ($sub): void {
                    $sub->where('status', GoodsReceiptNote::STATUS_DRAFT)
                        ->orWhereIn('commercial_status', [
                            GoodsReceiptNote::COMMERCIAL_PENDING,
                            GoodsReceiptNote::COMMERCIAL_DISPUTED,
                        ]);
                }),
            ],
            'purchase_order_returns' => [
                'model' => PurchaseOrderReturn::class,
                'table' => 'purchase_order_returns',
                'actor_columns' => ['requested_by', 'authorized_by', 'received_by', 'inspected_by', 'released_by'],
                'filter' => fn ($q) => $q->whereIn('status', [
                    PurchaseOrderReturn::STATUS_AUTHORIZED,
                    PurchaseOrderReturn::STATUS_PHYSICALLY_RECEIVED,
                    PurchaseOrderReturn::STATUS_INSPECTED,
                ]),
            ],
            'produce_reservations' => [
                'model' => ProduceReservation::class,
                'table' => 'produce_reservations',
                'actor_columns' => ['buyer_id'],
                'filter' => fn ($q) => $q->whereIn('status', ['requested', 'confirmed']),
            ],
        ];

        foreach ($definitions as $key => $def) {
            if (! Schema::hasTable($def['table'])) {
                continue;
            }

            /** @var class-string<\Illuminate\Database\Eloquent\Model> $modelClass */
            $modelClass = $def['model'];
            $query = $modelClass::query();
            ($def['filter'])($query);
            $query->where(function ($actorQuery) use ($def, $targetUserId): void {
                foreach ($def['actor_columns'] as $idx => $col) {
                    if ($idx === 0) {
                        $actorQuery->where($col, $targetUserId);
                    } else {
                        $actorQuery->orWhere($col, $targetUserId);
                    }
                }
            });

            if ($organizationType !== null && $organizationId !== null) {
                $orgColumn = match ($organizationType) {
                    'buyer_organization', 'buyer' => 'buyer_organization_id',
                    'supplier_organization', 'supplier' => 'supplier_organization_id',
                    'fpo_organization', 'fpo' => 'fpo_organization_id',
                    default => null,
                };

                if ($organizationType === 'warehouse') {
                    match ($key) {
                        'goods_receipt_notes' => $query->where('warehouse_id', $organizationId),
                        'purchase_order_returns' => $query->where('warehouse_id', $organizationId),
                        default => $query->whereRaw('1 = 0'),
                    };
                } elseif ($orgColumn === null) {
                    $query->whereRaw('1 = 0');
                } else {
                    match ($key) {
                        'purchase_orders' => $query->where($orgColumn, $organizationId),
                        'disputes', 'goods_receipt_notes', 'purchase_order_returns' => $query->whereHas(
                            'purchaseOrder',
                            fn ($po) => $po->where($orgColumn, $organizationId)
                        ),
                        'invoice_adjustments' => $query->whereHas(
                            'invoice',
                            fn ($inv) => $orgColumn === 'buyer_organization_id'
                                ? $inv->whereHas('purchaseOrder', fn ($po) => $po->where('buyer_organization_id', $organizationId))
                                : $inv->where($orgColumn, $organizationId)
                        ),
                        'refund_requests' => $query->whereHas('commercialPayment', function ($cp) use ($orgColumn, $organizationId): void {
                            $cp->whereHas('purchaseOrder', fn ($po) => $po->where($orgColumn, $organizationId))
                                ->orWhereHas('invoice', fn ($inv) => $orgColumn === 'buyer_organization_id'
                                    ? $inv->whereHas('purchaseOrder', fn ($po) => $po->where('buyer_organization_id', $organizationId))
                                    : $inv->where($orgColumn, $organizationId));
                        }),
                        'produce_reservations' => $orgColumn === 'fpo_organization_id'
                            ? $query->whereHas('lot.memberAggregations', fn ($agg) => $agg->where('fpo_organization_id', $organizationId))
                            : $query->whereRaw('1 = 0'),
                        default => null,
                    };
                }
            }

            $ids = $query->orderBy('id')->pluck('id')->map(fn ($id): int => (int) $id)->all();
            $count = count($ids);

            if ($count > 0) {
                $items[$key] = [
                    'count' => $count,
                    'ids' => $ids,
                    'requires_reevaluation' => $isLeavingActive,
                ];
                $totalCount += $count;
            }
        }

        return [
            'items' => $items,
            'total_count' => $totalCount,
        ];
    }

    /**
     * Scan assignable officer records and reassign ONLY when leaving active status
     * and an active replacement organization administrator exists.
     *
     * @return array{items: array<string, array{count: int, ids: array<int, int>, reassigned_to: ?int, reassigned: bool}>, total_count: int, reassigned_total_count: int}
     */
    protected function scanAndReassignPending(
        int $targetUserId,
        bool $isLeavingActive,
        ?int $replacementAdminId,
        ?string $organizationType = null,
        ?int $organizationId = null,
    ): array {
        $items = [];
        $totalCount = 0;
        $reassignedTotalCount = 0;

        $definitions = [
            'advisories' => [
                'model' => Advisory::class,
                'table' => 'advisories',
                'statuses' => ['ai_analyzed', 'analyzed', 'escalated'],
            ],
            'soil_test_requests' => [
                'model' => SoilTestRequest::class,
                'table' => 'soil_test_requests',
                'statuses' => [
                    SoilTestRequest::STATUS_SUBMITTED,
                    SoilTestRequest::STATUS_UNDER_REVIEW,
                    SoilTestRequest::STATUS_SCHEDULED,
                    SoilTestRequest::STATUS_SAMPLE_COLLECTION,
                    SoilTestRequest::STATUS_TESTING_IN_PROGRESS,
                    SoilTestRequest::STATUS_REPORT_AVAILABLE,
                ],
            ],
        ];

        foreach ($definitions as $key => $def) {
            if (! Schema::hasTable($def['table']) || ! Schema::hasColumn($def['table'], 'assigned_officer_id')) {
                continue;
            }

            /** @var class-string<\Illuminate\Database\Eloquent\Model> $modelClass */
            $modelClass = $def['model'];
            $query = $modelClass::query()
                ->where('assigned_officer_id', $targetUserId)
                ->whereIn('status', $def['statuses']);

            if ($organizationType !== null && $organizationId !== null && Schema::hasColumn($def['table'], 'organization_type') && Schema::hasColumn($def['table'], 'organization_id')) {
                $allowedTypes = match ($organizationType) {
                    'fpo_organization' => ['fpo_organization', 'fpo'],
                    'buyer_organization' => ['buyer_organization', 'buyer'],
                    'supplier_organization' => ['supplier_organization', 'supplier'],
                    'logistics_organization' => ['logistics_organization', 'logistics'],
                    default => [$organizationType],
                };
                $query->whereIn('organization_type', $allowedTypes)
                    ->where('organization_id', $organizationId);
            }

            $ids = $query
                ->orderBy('id')
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $count = count($ids);
            if ($count === 0) {
                continue;
            }

            $reassigned = false;
            if ($isLeavingActive && $replacementAdminId !== null) {
                $modelClass::query()
                    ->whereIn('id', $ids)
                    ->where('assigned_officer_id', $targetUserId)
                    ->update(['assigned_officer_id' => $replacementAdminId]);
                $reassigned = true;
                $reassignedTotalCount += $count;
            }

            $items[$key] = [
                'count' => $count,
                'ids' => $ids,
                'reassigned_to' => $reassigned ? $replacementAdminId : null,
                'reassigned' => $reassigned,
            ];
            $totalCount += $count;
        }

        return [
            'items' => $items,
            'total_count' => $totalCount,
            'reassigned_total_count' => $reassignedTotalCount,
        ];
    }

    /**
     * Resolve audit action label for a membership transition.
     */
    protected function resolveAction(?string $previousStatus, string $newStatus, ?string $previousRole, ?string $newRole): string
    {
        if ($previousStatus !== $newStatus) {
            return match ($newStatus) {
                'active' => 'reactivated',
                'suspended' => 'suspended',
                default => 'deactivated',
            };
        }

        if ($previousRole !== $newRole) {
            return 'role_changed';
        }

        return 'updated';
    }
}
