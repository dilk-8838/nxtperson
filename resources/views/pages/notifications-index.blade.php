@extends('layouts.dashboard')

@php
    $roleTitle = match($user->role) {
        'admin' => 'Administrative Notification Center',
        'buyer' => 'Buyer Procurement Notification Center',
        'supplier' => 'Supplier Notification Center',
        'distributor' => 'Distributor Notification Center',
        'fpo', 'cooperative' => 'FPO & Cooperative Notification Center',
        default => 'Farmer Notification Center',
    };
    $roleDescription = match($user->role) {
        'admin' => 'Operational triage alerts, incoming harvest lot verifications, and trade monitoring.',
        'buyer' => 'Live updates on certified produce stock publications and order reservation confirmations.',
        'supplier' => 'Purchase orders, RFQ invitations, product listing updates, and commercial notices.',
        'distributor' => 'Agri-input logistics, regional order dispatches, and warehouse inventory notices.',
        'fpo', 'cooperative' => 'Member deliveries, gate entry operations, collective listings, and settlement updates.',
        default => 'Buyer purchase reservations, agronomist grading verifications, procurement approvals, and trade inquiries.',
    };
@endphp

@section('title', "{$roleTitle} — NxtPerson Agritech")

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate">Notifications</p>
    <p class="text-[10.5px] text-slate-500 truncate tabular-nums">{{ $unreadCount }} unread</p>
@endsection

@section('dashboard-content')
    <x-dashboard.page-header
        :title="$roleTitle"
        :status="$unreadCount > 0 ? $unreadCount . ' Unread' : 'All Read'"
        :status-tone="$unreadCount > 0 ? 'warning' : 'active'"
        :context="$roleDescription"
        :breadcrumbs="[
            ['label' => $user->operationalDashboardName(), 'url' => $user->authorizedDashboardUrl()],
            ['label' => 'Notifications'],
        ]">
        <x-slot:actions>
            @if($unreadCount > 0)
                <form action="{{ route('notifications.mark-all-read') }}" method="POST">
                    @csrf
                    <button type="submit" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-[#0c365b] cursor-pointer">
                        Mark All as Read ({{ $unreadCount }})
                    </button>
                </form>
            @endif
        </x-slot:actions>
    </x-dashboard.page-header>

    <nav aria-label="Notification Filters" class="flex items-center gap-1 border-b border-[#e3e5e8] pb-px">
        <a href="{{ route('notifications.index', ['filter' => 'all']) }}"
           @if($filter !== 'unread') aria-current="page" @endif
           @class([
               'px-3 py-2 text-[12px] border-b-2 transition-colors whitespace-nowrap tabular-nums',
               'border-[#0c365b] text-[#0c365b] font-semibold' => $filter !== 'unread',
               'border-transparent text-slate-500 font-medium hover:text-[#0c365b]' => $filter === 'unread',
           ])>
            All ({{ $totalCount }})
        </a>
        <a href="{{ route('notifications.index', ['filter' => 'unread']) }}"
           @if($filter === 'unread') aria-current="page" @endif
           @class([
               'px-3 py-2 text-[12px] border-b-2 transition-colors whitespace-nowrap tabular-nums',
               'border-[#0c365b] text-[#0c365b] font-semibold' => $filter === 'unread',
               'border-transparent text-slate-500 font-medium hover:text-[#0c365b]' => $filter !== 'unread',
           ])>
            Unread ({{ $unreadCount }})
        </a>
    </nav>

    <section class="bg-white rounded-2xl border border-[#e3e5e8] shadow-xs overflow-hidden divide-y divide-slate-100">
        @forelse($notifications as $notif)
            @php
                $data = $notif->data;
                $notifType = $data['type'] ?? 'notification';
                $iconName = match($notifType) {
                    'produce_stock_available' => 'crop',
                    'farmer_reservation_received' => 'shopping-cart',
                    'farmer_interest' => 'chat',
                    'farmer_lot_status_updated' => 'file-text',
                    'farmer_reservation_status' => 'box',
                    'buyer_reservation_status' => 'check-circle',
                    'admin_new_lot_submitted' => 'shield-check',
                    'admin_reservation_alert' => 'bolt',
                    default => 'bell',
                };
            @endphp
            <article class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 {{ $notif->read_at ? 'bg-white' : 'bg-emerald-50/30 border-l-4 border-l-[#00875a]' }}">
                <div class="flex items-start gap-3.5 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-[#f8f9fb] border border-[#e3e5e8] flex items-center justify-center shrink-0">
                        <x-icon :name="$iconName" class="w-4 h-4 text-emerald-700" aria-hidden="true" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-[13.5px] font-semibold text-[#0c365b]">
                                {{ $data['title'] ?? 'Agritech Notification' }}
                            </h2>
                            @if(!$notif->read_at)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-700 text-white">Unread</span>
                            @endif
                            @if(!empty($data['lot_number']))
                                <span class="text-[10.5px] font-mono text-slate-600 bg-slate-100 px-1.5 py-0.5 rounded">{{ $data['lot_number'] }}</span>
                            @endif
                            @if(!empty($data['status_label']))
                                <span class="text-[10.5px] font-semibold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">{{ $data['status_label'] }}</span>
                            @endif
                        </div>

                        <p class="text-[12px] text-slate-600 mt-1 leading-relaxed">{{ $data['message'] ?? '' }}</p>

                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-500 mt-1.5 tabular-nums">
                            @if(!empty($data['district']))
                                <span>{{ $data['district'] }}</span>
                            @endif
                            @if(!empty($data['available_quantity_kg']))
                                <span>Stock: <strong class="text-slate-700">{{ number_format((float) $data['available_quantity_kg'], 1) }} kg</strong></span>
                            @endif
                            @if(!empty($data['buyer_sale_price_per_kg']))
                                <span>Rate: <strong class="text-emerald-800">₹{{ number_format((float) $data['buyer_sale_price_per_kg'], 2) }}/kg</strong></span>
                            @endif
                            @if(!empty($data['total_price']))
                                <span>Total: <strong class="text-emerald-800">₹{{ number_format((float) $data['total_price'], 2) }}</strong></span>
                            @endif
                            <span class="font-mono text-slate-500">{{ $notif->created_at->diffForHumans() }} ({{ $notif->created_at->format('M d, H:i') }})</span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0 self-end sm:self-center">
                    @if(!$notif->read_at)
                        <form action="{{ route('notifications.read', $notif->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="h-8 px-3 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-slate-700 text-[11.5px] font-semibold cursor-pointer">
                                Mark as read
                            </button>
                        </form>
                    @endif
                    @php
                        $safeViewUrl = null;
                        if (!empty($data['view_url']) && is_string($data['view_url'])) {
                            $candidateUrl = trim($data['view_url']);
                            if (str_starts_with($candidateUrl, '/') || str_starts_with($candidateUrl, 'http://') || str_starts_with($candidateUrl, 'https://')) {
                                $safeViewUrl = $candidateUrl;
                            }
                        }
                    @endphp
                    @if($safeViewUrl)
                        <a href="{{ $safeViewUrl }}" class="h-8 inline-flex items-center px-3 rounded-lg bg-[#0c365b] hover:bg-[#092946] text-white text-[11.5px] font-semibold">
                            {{ $data['action_label'] ?? 'View' }}
                        </a>
                    @endif
                </div>
            </article>
        @empty
            <div class="p-10">
                <x-dashboard.empty-state
                    :title="$filter === 'unread' ? 'No unread notifications' : 'No notifications yet'"
                    :message="$filter === 'unread' ? 'You have read all your notifications. Switch to All to view past events.' : 'As market transactions, quality audits, and orders occur, your alerts will appear here.'"
                    icon="bell" />
                @if($filter === 'unread')
                    <div class="text-center mt-4">
                        <a href="{{ route('notifications.index', ['filter' => 'all']) }}" class="inline-flex px-4 py-2 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-[#0c365b]">
                            View All Notifications
                        </a>
                    </div>
                @endif
            </div>
        @endforelse
    </section>

    @if($notifications->hasPages())
        <div>{{ $notifications->links() }}</div>
    @endif
@endsection
