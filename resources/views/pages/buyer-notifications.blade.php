@extends('layouts.dashboard')

@section('title', 'Buyer Notification Center — NxtPerson Private Limited')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate">Buyer Alerts</p>
    <p class="text-[10.5px] text-slate-500 truncate tabular-nums">{{ $unreadCount }} unread</p>
@endsection

@section('dashboard-content')
    <x-dashboard.page-header
        title="Buyer Notification Center"
        :status="$unreadCount > 0 ? $unreadCount . ' Unread' : 'All Read'"
        :status-tone="$unreadCount > 0 ? 'warning' : 'active'"
        context="Alerts when approved quality produce becomes available on the marketplace"
        :breadcrumbs="[
            ['label' => 'Buyer Dashboard', 'url' => route('buyer.dashboard')],
            ['label' => 'Notifications'],
        ]">
        <x-slot:actions>
            @if($unreadCount > 0)
                <form action="{{ route('buyer.notifications.mark-all-read') }}" method="POST">
                    @csrf
                    <button type="submit" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-[#0c365b] cursor-pointer">
                        Mark All as Read ({{ $unreadCount }})
                    </button>
                </form>
            @endif
        </x-slot:actions>
    </x-dashboard.page-header>

    <section class="bg-white rounded-2xl border border-[#e3e5e8] shadow-xs overflow-hidden divide-y divide-slate-100">
        @forelse($notifications as $notif)
            @php
                $rawImgUrl = is_string($notif->data['image_url'] ?? null) ? trim($notif->data['image_url']) : '';
                $safeImgUrl = ($rawImgUrl !== '' && (str_starts_with($rawImgUrl, 'https://') || str_starts_with($rawImgUrl, 'http://') || (str_starts_with($rawImgUrl, '/') && ! str_starts_with($rawImgUrl, '//') && ! str_contains($rawImgUrl, '\\')))) ? $rawImgUrl : null;
                $rawViewUrl = is_string($notif->data['view_url'] ?? null) ? trim($notif->data['view_url']) : '';
                $safeViewUrl = ($rawViewUrl !== '' && (str_starts_with($rawViewUrl, 'https://') || str_starts_with($rawViewUrl, 'http://') || (str_starts_with($rawViewUrl, '/') && ! str_starts_with($rawViewUrl, '//') && ! str_contains($rawViewUrl, '\\')))) ? $rawViewUrl : route('buyer.marketplace');
            @endphp
            <article class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 {{ $notif->read_at ? 'bg-white' : 'bg-emerald-50/30 border-l-4 border-l-[#00875a]' }}">
                <div class="flex items-start gap-3.5 min-w-0">
                    <div class="w-12 h-12 rounded-xl overflow-hidden bg-[#f8f9fb] border border-[#e3e5e8] shrink-0 flex items-center justify-center">
                        @if($safeImgUrl)
                            <img src="{{ $safeImgUrl }}" alt="Produce" class="w-full h-full object-cover">
                        @else
                            <x-icon name="crop" class="w-5 h-5 text-emerald-700" aria-hidden="true" />
                        @endif
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-[13.5px] font-semibold text-[#0c365b]">{{ $notif->data['title'] ?? 'New Produce Published' }}</h2>
                            @if(!$notif->read_at)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-700 text-white">Unread</span>
                            @endif
                            @if(!empty($notif->data['grade']))
                                <span class="text-[10.5px] px-2 py-0.5 rounded font-semibold {{ $notif->data['grade'] === 'Good' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                    Grade {{ $notif->data['grade'] }}
                                </span>
                            @endif
                        </div>
                        <p class="text-[12px] text-slate-600 mt-1 leading-relaxed">{{ $notif->data['message'] ?? '' }}</p>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-500 mt-1.5 tabular-nums">
                            <span>{{ $notif->data['district'] ?? 'Gujarat' }}</span>
                            @if(!empty($notif->data['available_quantity_kg']))
                                <span>Stock: <strong class="text-slate-700">{{ number_format((float) $notif->data['available_quantity_kg'], 1) }} kg</strong></span>
                            @endif
                            @if(!empty($notif->data['buyer_sale_price_per_kg']))
                                <span>Rate: <strong class="text-emerald-800">₹{{ number_format((float) $notif->data['buyer_sale_price_per_kg'], 2) }}/kg</strong></span>
                            @endif
                            <span class="font-mono text-slate-500">{{ $notif->created_at->diffForHumans() }}</span>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0 self-end sm:self-center">
                    @if(!$notif->read_at)
                        <form action="{{ route('buyer.notifications.read', $notif->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="h-8 px-3 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-slate-700 text-[11.5px] font-semibold cursor-pointer">
                                Mark as Read
                            </button>
                        </form>
                    @endif
                    <a href="{{ $safeViewUrl }}" class="h-8 inline-flex items-center px-3 rounded-lg bg-[#0c365b] hover:bg-[#092946] text-white text-[11.5px] font-semibold">
                        Inspect Produce
                    </a>
                </div>
            </article>
        @empty
            <div class="p-10">
                <x-dashboard.empty-state
                    title="No Notifications"
                    message="You have no alerts at this time. When administrators publish approved produce lots, alerts will appear here."
                    icon="bell" />
            </div>
        @endforelse
    </section>

    @if($notifications->hasPages())
        <div>{{ $notifications->links() }}</div>
    @endif
@endsection
