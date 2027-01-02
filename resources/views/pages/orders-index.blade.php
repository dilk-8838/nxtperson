@extends('layouts.dashboard')

@section('title', 'Purchase Orders — NxtPerson Agritech')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate">Purchase Orders</p>
    <p class="text-[10.5px] text-slate-500 truncate tabular-nums">{{ number_format($stats['total']) }} total</p>
@endsection

@section('dashboard-content')
    <x-dashboard.page-header
        title="Purchase Orders"
        :context="$user->isBuyer() ? 'Track your procurement contracts, shipments, and dispatch milestones' : 'Manage confirmed purchase orders, fulfilment progress, and delivery logs'"
        :breadcrumbs="[
            ['label' => $user->operationalDashboardName(), 'url' => $user->authorizedDashboardUrl()],
            ['label' => 'Purchase Orders'],
        ]">
        <x-slot:actions>
            @if($user->isBuyer())
                <a href="{{ route('rfqs.index') }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-slate-700">
                    View RFQs
                </a>
                <a href="{{ route('buyer.marketplace') }}" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-[#0c365b] hover:bg-[#092946] text-[12px] font-semibold text-white">
                    Browse Marketplace
                </a>
            @else
                <a href="{{ route('rfqs.seller') }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-slate-700">
                    RFQ Inbox
                </a>
            @endif
        </x-slot:actions>
    </x-dashboard.page-header>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
        <x-dashboard.kpi-card label="Total Orders" :value="number_format($stats['total'])" subtitle="All registered contracts" icon="file-text" tone="default" />
        <x-dashboard.kpi-card label="Active Fulfilment" :value="number_format($stats['active'])" subtitle="In processing or in transit" icon="package" tone="emerald" />
        <x-dashboard.kpi-card label="Completed / Delivered" :value="number_format($stats['delivered'])" subtitle="Successfully verified" icon="check-circle" tone="blue" />
        <x-dashboard.kpi-card label="Total Trade Volume" :value="'₹' . number_format((float) $stats['total_volume_rupees'], 2)" subtitle="Contracted order value" icon="coins" tone="amber" />
    </div>

    @php $currentStatus = request('status'); @endphp
    <nav aria-label="Filter purchase orders by status" class="flex items-center gap-1 border-b border-[#e3e5e8] overflow-x-auto pb-px">
        @foreach([
            '' => 'All (' . $stats['total'] . ')',
            'pending_confirmation' => 'Pending Confirmation',
            'confirmed' => 'Confirmed',
            'processing' => 'Processing',
            'dispatched' => 'Dispatched',
            'delivered' => 'Delivered',
            'cancelled' => 'Cancelled',
        ] as $stKey => $stLabel)
            @php $isAct = ($stKey === '' && !$currentStatus) || $currentStatus === $stKey; @endphp
            <a href="{{ $stKey === '' ? route('orders.index') : route('orders.index', ['status' => $stKey]) }}"
               @if($isAct) aria-current="page" @endif
               @class([
                   'px-3 py-2 text-[12px] whitespace-nowrap border-b-2 transition-colors shrink-0',
                   'border-[#0c365b] text-[#0c365b] font-semibold' => $isAct,
                   'border-transparent text-slate-500 font-medium hover:text-[#0c365b]' => ! $isAct,
               ])>
                {{ $stLabel }}
            </a>
        @endforeach
    </nav>

    <x-dashboard.data-table
        title="Orders Register"
        subtitle="Commercial purchase orders accessible to your account."
        :headers="['PO Number & Item', 'Counterparty', 'Quantity', 'Total Value', 'Order Status', 'Payment Status', 'Target Delivery', 'Action']"
        empty-title="No Purchase Orders Found"
        :empty-message="$user->isBuyer() ? 'Accept quotations from your RFQs or reserve produce from the marketplace to generate purchase orders.' : 'Once buyers accept your quotations or make reservations, orders will appear here.'"
        empty-icon="box">
        @foreach($orders as $order)
            <tr class="hover:bg-[#f6f7f9] transition-colors">
                <td class="px-4 py-2.5">
                    <a href="{{ route('orders.show', $order->id) }}" class="font-mono text-[11.5px] font-semibold text-[#0c365b] hover:underline block">
                        #{{ $order->order_number }}
                    </a>
                    <div class="text-[11.5px] text-slate-700 font-medium truncate max-w-xs">{{ $order->title }}</div>
                    <span class="text-[10.5px] text-slate-500 tabular-nums">Ordered: {{ $order->created_at->format('d M Y') }}</span>
                </td>
                <td class="px-4 py-2.5 text-[11.5px]">
                    @if($user->isBuyer() || (int) $order->buyer_id === (int) $user->id)
                        <span class="font-medium text-slate-900 block">{{ $order->getSellerDisplayName() }}</span>
                        <span class="text-[10.5px] text-slate-500 capitalize">Seller ({{ $order->seller_type }})</span>
                    @else
                        <span class="font-medium text-slate-900 block">{{ $order->buyer?->name ?? 'Buyer' }}</span>
                        <span class="text-[10.5px] text-slate-500">{{ $order->buyer?->district ?? 'Client' }}</span>
                    @endif
                </td>
                <td class="px-4 py-2.5 font-mono tabular-nums text-slate-700 whitespace-nowrap">
                    {{ number_format((float) $order->quantity, 1) }} {{ $order->unit }}
                </td>
                <td class="px-4 py-2.5 font-mono font-semibold tabular-nums text-[#0c365b] whitespace-nowrap">
                    ₹{{ number_format((float) $order->total_amount, 2) }}
                </td>
                <td class="px-4 py-2.5 whitespace-nowrap">
                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10.5px] font-semibold border {{ $order->getStatusBadgeClass() }}">
                        {{ $order->getStatusLabel() }}
                    </span>
                </td>
                <td class="px-4 py-2.5 whitespace-nowrap">
                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10.5px] font-semibold border {{ $order->getPaymentStatusBadgeClass() }}">
                        {{ ucfirst(str_replace('_', ' ', $order->payment_status)) }}
                    </span>
                </td>
                <td class="px-4 py-2.5 text-[11.5px] text-slate-600 whitespace-nowrap tabular-nums">
                    {{ $order->target_delivery_date?->format('d M Y') ?? '—' }}
                </td>
                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                    <a href="{{ route('orders.show', $order->id) }}" class="text-[12px] font-semibold text-[#0c365b] hover:underline">
                        Details &rarr;
                    </a>
                </td>
            </tr>
        @endforeach

        @if($orders->hasPages())
            <x-slot:footer>
                <span>Showing {{ $orders->firstItem() }}–{{ $orders->lastItem() }} of {{ $orders->total() }}</span>
                <div>{{ $orders->links() }}</div>
            </x-slot:footer>
        @endif
    </x-dashboard.data-table>
@endsection
