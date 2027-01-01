<?php

namespace App\Services\Dashboard;

use App\Models\PurchaseOrder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The parts of the buyer and supplier operations centres that are the same on both sides of an order.
 */
trait FiltersOrderDashboard
{
    /**
     * @return list<array{label: string, count: int, color: string}>
     */
    private function orderStatusDistribution(Builder $poScope): array
    {
        $palette = [
            PurchaseOrder::STATUS_PENDING_CONFIRMATION => ['Pending', '#d97706'],
            PurchaseOrder::STATUS_CONFIRMED => ['Confirmed', '#0284c7'],
            PurchaseOrder::STATUS_PROCESSING => ['Processing', '#0c365b'],
            PurchaseOrder::STATUS_READY_FOR_DISPATCH => ['Ready', '#6366f1'],
            PurchaseOrder::STATUS_DISPATCHED => ['Dispatched', '#0ea5e9'],
            PurchaseOrder::STATUS_DELIVERED => ['Delivered', '#059669'],
            PurchaseOrder::STATUS_CANCELLED => ['Cancelled', '#e11d48'],
        ];

        return (clone $poScope)
            ->selectRaw('status, COUNT(*) as row_count')
            ->groupBy('status')
            ->get()
            ->map(function ($r) use ($palette): array {
                [$label, $color] = $palette[$r->status] ?? [ucfirst(str_replace('_', ' ', (string) $r->status)), '#64748b'];

                return ['label' => $label, 'count' => (int) $r->row_count, 'color' => $color];
            })
            ->values()
            ->all();
    }

    private function paginatedOrders(Builder $poScope, string $search, string $statusFilter): LengthAwarePaginator
    {
        $ordQ = clone $poScope;
        if ($search !== '') {
            $ordQ->where(fn ($sub) => $sub->where('po_number', 'like', "%{$search}%")->orWhere('item_description', 'like', "%{$search}%"));
        }
        if ($statusFilter !== '') {
            $ordQ->where('status', $statusFilter);
        }

        return $ordQ->latest('id')->paginate(15, ['*'], 'orders_page')->withQueryString();
    }

    private function filteredMembers(Collection $members, string $search, string $statusFilter): Collection
    {
        if ($statusFilter !== '') {
            $members = $members->where('status', $statusFilter);
        }
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $members = $members->filter(fn ($m) => str_contains(mb_strtolower((string) $m->user?->name), $needle)
                || str_contains(mb_strtolower((string) $m->user?->email), $needle));
        }

        return $members->values();
    }
}
