@extends('layouts.dashboard')

@section('title', 'Purchase Order #' . $order->po_number . ' — NxtPerson Agritech')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate font-mono">#{{ $order->po_number }}</p>
    <p class="text-[12px] text-slate-500 truncate">{{ $order->getStatusLabel() }}</p>
@endsection

@section('dashboard-content')
<div class="space-y-5">

    <x-dashboard.page-header
        :title="'Purchase Order #' . $order->po_number"
        :status="$order->getStatusLabel()"
        :status-tone="$order->status"
        :context="'Contracted ' . $order->created_at->format('d M Y, h:i A') . ' • Payment: ' . ucfirst(str_replace('_', ' ', $order->payment_status))"
        :breadcrumbs="[
            ['label' => 'Purchase Orders', 'url' => route('orders.index')],
            ['label' => '#' . $order->po_number],
        ]">
        <x-slot:actions>
            @php
                $isStructuredOrder = $order->warehouse_id !== null || $order->buyer_organization_id !== null || $order->items->isNotEmpty();
            @endphp
            @if($latestInvoice = $order->latestInvoice())
                <a href="{{ route('invoices.show', $latestInvoice->id) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-[12px] font-semibold">
                    View Tax Invoice #{{ $latestInvoice->invoice_number }}
                </a>
            @elseif((! $isStructuredOrder || ($order->status === 'delivered' && app(\App\Services\PurchaseOrderLifecycleService::class)->buyerConfirmsReceipt($order))) && ! in_array($order->status, ['cancelled', 'pending_confirmation', 'rejected', 'expired'], true))
                <form action="{{ route('orders.invoice.generate', $order->id) }}" method="POST">
                    @csrf
                    <button type="submit" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-[12px] font-semibold cursor-pointer">
                        Generate Tax Invoice
                    </button>
                </form>
            @endif
            <a href="{{ route('orders.index') }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-slate-700">
                &larr; All Orders
            </a>
            @if($order->rfq)
                <a href="{{ route('rfqs.show', $order->rfq_id) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg border border-[#d6d9de] bg-white hover:bg-[#f6f7f9] text-[12px] font-semibold text-slate-700">
                    View RFQ
                </a>
            @endif
        </x-slot:actions>
    </x-dashboard.page-header>

    {{-- Interactive Fulfilment Lifecycle Progress Bar --}}
    <div class="bg-white rounded-2xl border border-[#e3e5e8] shadow-xs p-5">
        <h2 class="text-[12px] font-bold uppercase tracking-wider text-slate-500 mb-5">Fulfilment Milestone Progress</h2>
            @php
                $stages = [
                    'pending_confirmation' => 'Order Placed',
                    'confirmed' => 'Confirmed',
                    'processing' => 'Processing',
                    'ready_for_dispatch' => 'Ready for Dispatch',
                    'dispatched' => 'Dispatched',
                    'delivered' => 'Delivered',
                ];
                $statusKeys = array_keys($stages);
                $currentIndex = array_search($order->status, $statusKeys);
                $isCancelled = $order->status === 'cancelled';
            @endphp

            @if($isCancelled)
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 flex items-center gap-3 text-rose-800 text-sm">
                    <span class="text-xl"><x-icon name="info" class="w-5 h-5 inline-block" /></span>
                    <div>
                        <strong>Order Cancelled:</strong> {{ $order->cancellation_reason ?: 'No specific reason recorded.' }}
                        <div class="text-xs text-rose-700 mt-0.5">Committed produce/stock has been returned safely to inventory.</div>
                    </div>
                </div>
            @else
                <div class="grid grid-cols-2 md:grid-cols-6 gap-3">
                    @foreach($stages as $stageKey => $stageLabel)
                        @php
                            $stageIndex = array_search($stageKey, $statusKeys);
                            $isPassed = $currentIndex !== false && $stageIndex <= $currentIndex;
                            $isCurrent = $order->status === $stageKey;
                        @endphp
                        <div class="p-3 rounded-xl border text-center transition {{ $isCurrent ? 'bg-emerald-50 border-emerald-500 text-emerald-900 font-bold shadow-xs' : ($isPassed ? 'bg-white border-emerald-300 text-slate-800' : 'bg-[#f8f9fb] border-[#e3e5e8] text-slate-500') }}">
                            <div class="w-6 h-6 mx-auto mb-1.5 rounded-full flex items-center justify-center text-xs font-bold {{ $isCurrent ? 'bg-emerald-700 text-white' : ($isPassed ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-500') }}">
                                @if($isPassed && !$isCurrent)
                                    <x-icon name="check-circle" class="w-4 h-4 inline-block" />
                                @else
                                    {{ $stageIndex + 1 }}
                                @endif
                            </div>
                            <span class="text-xs block">{{ $stageLabel }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Status Transition Action Bar (Authorized Seller / Admin Workflow) --}}
        @php
            $isSellerParty = ($user->id === $order->seller_user_id)
                || ($order->supplier_organization_id && $user->supplierOrganizations()->where('supplier_organizations.id', $order->supplier_organization_id)->exists())
                || ($order->fpo_organization_id && $user->fpoOrganizations()->where('fpo_organizations.id', $order->fpo_organization_id)->exists());
            $canUpdateStatus = $isSellerParty || $user->isAdmin();
        @endphp

        @if($order->status === 'pending_confirmation' && ($isSellerParty || $user->isAdmin()))
            <div class="bg-white rounded-2xl border border-amber-300 p-6 shadow-xs space-y-4">
                <h3 class="text-sm font-bold text-[#0c365b]">Seller Order Confirmation Required (SLA Expires: {{ $order->expires_at?->format('d M Y') ?? 'not set' }})</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <form action="{{ route('orders.accept', $order->id) }}" method="POST" class="space-y-2">
                        @csrf
                        <input aria-label="Acceptance confirmation note (optional)" type="text" name="notes" placeholder="Acceptance confirmation note (optional)" class="w-full rounded-xl bg-white border border-[#d6d9de] px-3 py-2 text-slate-900 text-xs">
                        <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-emerald-700 hover:bg-emerald-800 text-white">Accept Purchase Order</button>
                    </form>

                    <form action="{{ route('orders.reject', $order->id) }}" method="POST" class="space-y-2">
                        @csrf
                        <input aria-label="Reason for rejecting order (releases reserved stock)" type="text" name="rejection_reason" required placeholder="Reason for rejecting order (releases reserved stock)" class="w-full rounded-xl bg-white border border-[#d6d9de] px-3 py-2 text-slate-900 text-xs">
                        <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-rose-600 hover:bg-rose-500 text-white">Reject Purchase Order</button>
                    </form>
                </div>
            </div>
        @elseif($order->status === 'dispatched' && app(\App\Services\PurchaseOrderLifecycleService::class)->buyerConfirmsReceipt($order))
            @php $onTheWay = $order->shipments->whereNotIn('status', ['arrived_at_gate', 'delivered', 'cancelled'])->first(); @endphp
            <div class="bg-white rounded-2xl border border-emerald-300 p-6 shadow-xs space-y-3">
                <h3 class="text-sm font-bold text-[#0c365b]">Delivery confirmation</h3>
                @if(! auth()->user()?->can('confirmReceipt', $order))
                    <p class="text-xs text-slate-600">The goods are on the way. The buyer confirms delivery once they have been received.</p>
                @elseif($onTheWay)
                    <p class="text-xs text-slate-600">When the vehicle reaches you, mark it as arrived. You can then check the goods and confirm delivery here.</p>
                    <a href="{{ route('shipments.show', $onTheWay->id) }}" class="inline-flex px-5 py-2.5 rounded-xl text-xs font-bold bg-[#0c365b] hover:bg-[#092946] text-white">Open shipment #{{ $onTheWay->shipment_number }} &rarr;</a>
                @else
                    <p class="text-xs text-slate-600">Check the quantity and quality first. If anything is wrong, open a dispute below instead of confirming.</p>
                    <form action="{{ route('orders.status', $order->id) }}" method="POST">
                        @csrf
                        <input type="hidden" name="status" value="delivered">
                        <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-emerald-700 hover:bg-emerald-800 text-white">I received the goods &rarr;</button>
                    </form>
                @endif
            </div>
        @elseif($canUpdateStatus && !$isCancelled && !in_array($order->status, ['delivered', 'rejected', 'expired'], true))
            <div class="bg-white rounded-2xl border border-emerald-300 p-6 shadow-xs">
                <h3 class="text-sm font-bold text-[#0c365b] mb-2 flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                    Update Fulfilment Stage
                </h3>
                <p class="text-xs text-slate-500 mb-4">Advance the order through the verified operational pipeline.</p>

                <form action="{{ route('orders.status', $order->id) }}" method="POST" class="space-y-4">
                    @csrf

                    @php
                        $nextStatusMap = [
                            'confirmed' => ['status' => 'processing', 'label' => 'Start Processing & Packaging', 'color' => 'bg-indigo-600 hover:bg-indigo-500'],
                            'processing' => ['status' => 'ready_for_dispatch', 'label' => 'Mark Ready for Dispatch', 'color' => 'bg-teal-600 hover:bg-teal-500'],
                            'ready_for_dispatch' => ['status' => 'dispatched', 'label' => 'Mark as Dispatched / In Transit', 'color' => 'bg-cyan-600 hover:bg-cyan-500'],
                            'dispatched' => ['status' => 'delivered', 'label' => 'Confirm Final Delivery & Handover', 'color' => 'bg-emerald-600 hover:bg-emerald-500'],
                        ];
                        $nextStep = $nextStatusMap[$order->status] ?? null;
                    @endphp

                    @if($nextStep)
                        <input type="hidden" name="status" value="{{ $nextStep['status'] }}">
                        <div>
                            <label for="notes" class="block text-xs font-semibold text-slate-700 mb-1">
                                Status Update Notes / Vehicle &amp; Dispatch Number
                            </label>
                            <input type="text" name="notes" id="notes" placeholder="e.g. Dispatched via Truck GJ-03-AB-4412, driver contact: 9876543210"
                                class="w-full rounded-xl bg-white border border-[#d6d9de] px-4 py-2 text-slate-900 text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-2">
                            <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white shadow-xs transition {{ $nextStep['color'] }}">
                                {{ $nextStep['label'] }} &rarr;
                            </button>
                        </div>
                    @endif
                </form>
            </div>
        @endif

        {{-- Order Commercial Line Items & Calculation Card --}}
        <div class="bg-white rounded-2xl border border-[#e3e5e8] overflow-hidden shadow-xs">
            <div class="px-6 py-4 bg-[#f8f9fb] border-b border-[#e3e5e8] flex items-center justify-between">
                <div>
                    <h2 class="font-bold text-[#0c365b] text-base">Order Specifications &amp; Commercial Terms</h2>
                    <span class="text-xs text-slate-500">Formal agreed line item schedule</span>
                </div>
                <span class="text-xs text-slate-500 font-mono">PO Ref: {{ $order->po_number }}</span>
            </div>

            <div class="p-6 space-y-6">
                {{-- Parties Grid --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm border-b border-[#e3e5e8] pb-6">
                    <div class="bg-[#f8f9fb] p-4 rounded-xl border border-[#e3e5e8]">
                        <span class="text-xs text-slate-500 uppercase tracking-wider font-semibold block mb-2">Seller / Supplier</span>
                        <div class="font-bold text-[#0c365b] text-base">{{ $order->getSellerDisplayName() }}</div>
                        <div class="text-xs text-slate-600 capitalize mt-1">Role: {{ $order->seller_type }}</div>
                        @if($order->sellerUser)
                            <div class="text-xs text-slate-500 mt-1">Contact: {{ $order->sellerUser->phone ?? '—' }} &bull; {{ $order->sellerUser->district ?? '' }}</div>
                        @endif
                    </div>

                    <div class="bg-[#f8f9fb] p-4 rounded-xl border border-[#e3e5e8]">
                        <span class="text-xs text-slate-500 uppercase tracking-wider font-semibold block mb-2">Buyer / Consignee</span>
                        <div class="font-bold text-[#0c365b] text-base">{{ $order->buyer?->name ?? 'Direct Buyer' }}</div>
                        <div class="text-xs text-slate-600 mt-1">Destination: {{ $order->delivery_district }}</div>
                        <div class="text-xs text-slate-500 mt-1">Delivery Address: {{ $order->delivery_address ?: 'As per registered buyer facility' }}</div>
                    </div>
                </div>

                {{-- Line Items Table --}}
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-[#e3e5e8] text-xs uppercase tracking-wider text-slate-500">
                                <th class="py-3 px-2">Item Description &amp; Source</th>
                                <th class="py-3 px-4 text-center">Ordered Quantity</th>
                                <th class="py-3 px-4 text-right">Unit Price</th>
                                <th class="py-3 px-4 text-right">Line Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#eef0f3]">
                            <tr>
                                <td class="py-4 px-2">
                                    <div class="font-bold text-[#0c365b]">{{ $order->title ?? $order->item_description }}</div>
                                    <div class="text-xs text-slate-500 mt-0.5">
                                        @if($order->produceLot)
                                            Farm Produce Lot: 
                                            @php
                                                $lotRoute = $user->isAdmin()
                                                    ? route('admin.produce.show', $order->produceLot->id)
                                                    : ($user->id === $order->seller_user_id ? route('farmer.lots.show', $order->produceLot->id) : route('buyer.lot.show', $order->produceLot->id));
                                            @endphp
                                            <a href="{{ $lotRoute }}" class="text-emerald-700 font-semibold hover:underline">
                                                #{{ $order->produceLot->lot_number }} ({{ $order->produceLot->crop?->en_name }})
                                            </a>
                                        @elseif($order->product)
                                            Supplier Input: 
                                            <a href="{{ route('products.show', $order->product->slug ?? $order->product->id) }}" class="text-emerald-700 font-semibold hover:underline">
                                                {{ $order->product->name }} ({{ $order->product->brand_name }})
                                            </a>
                                        @elseif($order->collectiveListing)
                                            FPO Collective Lot: 
                                            <a href="{{ route('fpo.collective.show', $order->collectiveListing->id) }}" class="text-emerald-700 font-semibold hover:underline">
                                                #{{ $order->collectiveListing->listing_number }}
                                            </a>
                                        @else
                                            Agricultural Commodity Lot
                                        @endif
                                    </div>
                                </td>
                                <td class="py-4 px-4 text-center font-medium text-slate-700">
                                    {{ number_format((float)$order->quantity, 1) }} {{ $order->unit }}
                                </td>
                                <td class="py-4 px-4 text-right font-medium text-slate-800">
                                    ₹{{ number_format((float)$order->unit_price, 2) }}
                                </td>
                                <td class="py-4 px-4 text-right font-bold text-[#0c365b]">
                                    ₹{{ number_format((float)$order->subtotal, 2) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                {{-- Financial Totals Breakdown --}}
                <div class="flex justify-end pt-4 border-t border-[#e3e5e8]">
                    <div class="w-full md:w-80 space-y-2 text-sm">
                        <div class="flex justify-between text-slate-500">
                            <span>Subtotal:</span>
                            <span class="text-slate-900 font-medium">₹{{ number_format((float)$order->subtotal, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-slate-500">
                            <span>Freight &amp; Handling:</span>
                            <span class="text-slate-900 font-medium">₹{{ number_format((float)$order->additional_charges, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-slate-500">
                            <span>GST / Statutory Taxes:</span>
                            <span class="text-slate-900 font-medium">₹{{ number_format((float)$order->tax_amount, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-base font-extrabold text-emerald-700 pt-2 border-t border-[#e3e5e8]">
                            <span>Total Contract Amount:</span>
                            <span class="text-xl">₹{{ number_format((float)$order->total_amount, 2) }}</span>
                        </div>
                    </div>
                </div>

                {{-- Dates and Fulfilment Notes --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-6 border-t border-[#e3e5e8] text-sm">
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Delivery Schedule</h4>
                        <div class="space-y-1.5 text-slate-700">
                            <div><span class="text-slate-500">Target Delivery Date:</span> <strong class="text-[#0c365b]">{{ $order->target_delivery_date?->format('d M Y') ?? 'Flexible' }}</strong></div>
                            @if($order->actual_delivery_date)
                                <div><span class="text-slate-500">Actual Delivery Date:</span> <strong class="text-emerald-700">{{ $order->actual_delivery_date->format('d M Y') }}</strong></div>
                            @endif
                            <div><span class="text-slate-500">Payment Terms:</span> <strong class="text-[#0c365b]">{{ $order->payment_terms ?: 'Standard APMC Mandi settlement' }}</strong></div>
                        </div>
                    </div>

                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Order Notes</h4>
                        <p class="text-slate-600 italic text-xs">
                            {{ $order->notes ?: 'No special instructions recorded.' }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Verified Ratings & Transaction Feedback Section --}}
        <div class="bg-white rounded-2xl border border-[#e3e5e8] shadow-xs p-6 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-[#e3e5e8]">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <h3 class="text-base font-bold text-[#0c365b]">Verified Commercial Rating &amp; Feedback</h3>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Ratings linked to completed contracts building verified reputations across NxtPerson.
                    </p>
                </div>

                @if($order->isCompletedForRating())
                    @if(!empty($eligibleTargets))
                        <div class="flex flex-wrap items-center gap-2">
                            @foreach($eligibleTargets as $tgt)
                                @if(!$tgt['already_rated'])
                                    <a href="{{ route('ratings.create', ['transaction_type' => 'purchase_order', 'transaction_id' => $order->id, 'target_type' => $tgt['type'], 'target_id' => $tgt['id']]) }}"
                                       class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-emerald-700 hover:bg-emerald-800 shadow-xs transition">
                                        + Rate {{ $tgt['name'] }} &rarr;
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    @endif
                @else
                    <span class="text-xs text-slate-500 italic bg-[#f8f9fb] px-3 py-1.5 rounded-xl border border-[#e3e5e8]">
                        Ratings unlock upon contract delivery &amp; payment confirmation
                    </span>
                @endif
            </div>

            {{-- Existing Submitted Ratings on this Order --}}
            @if($order->ratings->isEmpty())
                <p class="text-xs text-slate-500 italic">No ratings submitted for this transaction yet.</p>
            @else
                <div class="space-y-5">
                    @foreach($order->ratings as $rating)
                        <div class="p-5 rounded-2xl bg-[#f8f9fb] border border-[#e3e5e8] space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-[#e3e5e8]">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-bold text-[#0c365b]">
                                            {{ $rating->reviewer?->name ?? 'Verified Counterparty' }} rated
                                            <span class="text-emerald-700">{{ $rating->getTargetDisplayName() }}</span>
                                        </span>
                                        <span class="px-2 py-0.5 rounded-full text-[12px] font-bold border {{ $rating->getStatusBadgeClass() }}">
                                            {{ ucfirst(str_replace('_', ' ', $rating->status)) }}
                                        </span>
                                    </div>
                                    <span class="text-[12px] text-slate-500">
                                        {{ $rating->created_at->format('d M Y, h:i A') }} &bull; Verified Transaction
                                    </span>
                                </div>

                                <div class="flex items-center gap-2">
                                    <div class="flex text-amber-700 text-sm gap-0.5">
                                        @for($s = 1; $s <= 5; $s++)
                                            @if($s <= $rating->overall_rating)
                                                <x-icon name="star" class="w-4 h-4 text-amber-700" />
                                            @else
                                                <x-icon name="star-outline" class="w-4 h-4 text-slate-300" />
                                            @endif
                                        @endfor
                                    </div>
                                    <span class="text-xs font-bold text-[#0c365b]">{{ $rating->overall_rating }}/5</span>
                                </div>
                            </div>

                            @if(!empty($rating->predefined_reasons))
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach($rating->predefined_reasons as $reason)
                                        <span class="px-2.5 py-0.5 rounded-lg text-[12px] font-medium bg-white text-slate-700 border border-[#d6d9de]">
                                            {{ $reason }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif

                            @if($rating->review_text)
                                <p class="text-xs text-slate-700 leading-relaxed italic">
                                    "{{ $rating->review_text }}"
                                </p>
                            @endif

                            {{-- Evidence Photos --}}
                            @if($rating->evidence->isNotEmpty())
                                <div>
                                    <span class="text-[12px] uppercase font-bold text-slate-500 tracking-wider block mb-2">
                                        Attached Evidence ({{ $rating->evidence->count() }}):
                                    </span>
                                    <div class="flex flex-wrap gap-2.5">
                                        @foreach($rating->evidence as $ev)
                                            <a href="{{ $ev->url }}" target="_blank" class="block w-16 h-16 rounded-xl overflow-hidden border border-[#d6d9de] hover:border-emerald-500 transition group relative">
                                                <img src="{{ $ev->url }}" alt="Review evidence" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                                                <span class="absolute bottom-0 inset-x-0 bg-slate-900/80 text-white text-[12px] text-center py-0.5">View</span>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            {{-- Official Response (Right of Reply) --}}
                            @if($rating->response)
                                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-xs space-y-1.5">
                                    <div class="flex items-center justify-between">
                                        <span class="font-bold text-emerald-800 flex items-center gap-1.5">
                                            <span><x-icon name="chat" class="w-4 h-4 inline-block" /></span> Official Response from {{ $rating->response->responder?->name ?? 'Rated Party' }}
                                        </span>
                                        <span class="text-[12px] text-slate-500 font-mono">
                                            {{ $rating->response->created_at->format('d M Y') }}
                                        </span>
                                    </div>
                                    <p class="text-slate-700 italic pl-3 border-l-2 border-emerald-500">
                                        "{{ $rating->response->response_text }}"
                                    </p>
                                </div>
                            @endif

                            {{-- Right of Reply / Dispute Action Forms for Rated Party --}}
                            @php
                                $canRespond = $rating->canBeRespondedBy($user);
                                $canDispute = $rating->canBeDisputedBy($user);
                            @endphp

                            @if($canRespond || $canDispute)
                                <div class="pt-3 border-t border-[#e3e5e8] flex flex-wrap items-center gap-3">
                                    @if($canRespond)
                                        <details class="w-full">
                                            <summary class="cursor-pointer text-xs font-bold text-emerald-700 hover:underline">
                                                <x-icon name="chat" class="w-4 h-4 inline-block" /> Submit Official Right of Reply Response
                                            </summary>
                                            <form action="{{ route('ratings.respond', $rating->id) }}" method="POST" class="mt-3 p-4 rounded-xl bg-white border border-[#d6d9de] space-y-3">
                                                @csrf
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Public Explanation</label>
                                                    <textarea aria-label="Public Explanation" name="response_text" rows="2" required placeholder="Write a courteous, factual explanation..."
                                                        class="w-full rounded-xl bg-white border border-[#d6d9de] px-3 py-2 text-slate-900 text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none"></textarea>
                                                </div>
                                                <div class="flex justify-end">
                                                    <button type="submit" class="px-4 py-1.5 rounded-xl text-xs font-bold bg-emerald-700 text-white hover:bg-emerald-800 transition">
                                                        Publish Official Response
                                                    </button>
                                                </div>
                                            </form>
                                        </details>
                                    @endif

                                    @if($canDispute)
                                        <details class="w-full">
                                            <summary class="cursor-pointer text-xs font-bold text-rose-700 hover:underline">
                                                <x-icon name="scale" class="w-4 h-4 inline-block" /> Formally Dispute this Rating (Request Administrator Investigation)
                                            </summary>
                                            <form action="{{ route('ratings.dispute', $rating->id) }}" method="POST" enctype="multipart/form-data" class="mt-3 p-4 rounded-xl bg-rose-50 border border-rose-200 space-y-3">
                                                @csrf
                                                <div>
                                                    <label class="block text-xs font-semibold text-rose-900 mb-1">Reason for Dispute <span class="text-rose-700">*</span></label>
                                                    <input aria-label="Reason for Dispute" type="text" name="reason" required placeholder="e.g. Photographs do not belong to our shipment / Weighbridge slip verified"
                                                        class="w-full rounded-xl bg-white border border-[#d6d9de] px-3 py-2 text-slate-900 text-xs focus:ring-2 focus:ring-rose-500 focus:outline-none">
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-rose-900 mb-1">Detailed Explanation &amp; Circumstances <span class="text-rose-700">*</span></label>
                                                    <textarea aria-label="Detailed Explanation &amp; Circumstances" name="description" rows="2" required placeholder="Explain why the review is factually inaccurate or misleading..."
                                                        class="w-full rounded-xl bg-white border border-[#d6d9de] px-3 py-2 text-slate-900 text-xs focus:ring-2 focus:ring-rose-500 focus:outline-none"></textarea>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-rose-900 mb-1">Counter Evidence (Optional dispatch photo or weighbridge slip)</label>
                                                    <input aria-label="Counter Evidence (Optional dispatch photo or weighbridge slip)" type="file" name="counter_evidence" class="text-xs text-slate-700">
                                                </div>
                                                <div class="flex justify-end">
                                                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-rose-600 text-white hover:bg-rose-500 transition">
                                                        Submit Formal Dispute
                                                    </button>
                                                </div>
                                            </form>
                                        </details>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Delivery & Handover Inspection Evidence Section --}}
        <div class="bg-white rounded-2xl border border-[#e3e5e8] shadow-xs p-6 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-[#e3e5e8]">
                <div>
                    <h3 class="text-base font-bold text-[#0c365b] flex items-center gap-2">
                        <span><x-icon name="box" class="w-4 h-4 inline-block" /></span> Delivery Handover &amp; Inspection Evidence
                    </h3>
                    <p class="text-xs text-slate-500">
                        Photographic verification of produce or input condition recorded upon physical handover.
                    </p>
                </div>
            </div>

            @if($order->deliveryEvidences->isNotEmpty())
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    @foreach($order->deliveryEvidences as $dev)
                        <div class="bg-[#f8f9fb] p-2 rounded-xl border border-[#e3e5e8] space-y-1">
                            <a href="{{ $dev->url }}" target="_blank" class="block aspect-square rounded-lg overflow-hidden bg-slate-900 group relative">
                                <img src="{{ $dev->url }}" alt="Delivery evidence" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                                <span class="absolute bottom-1 right-1 bg-black/70 text-white text-[12px] px-1 py-0.5 rounded font-mono">View</span>
                            </a>
                            <span class="text-[12px] text-slate-700 block font-semibold capitalize truncate">
                                {{ str_replace('_', ' ', $dev->evidence_category) }}
                            </span>
                            <span class="text-[12px] text-slate-500 block">
                                by {{ $dev->uploader?->name ?? 'Consignee' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-xs text-slate-500 italic">No delivery handover evidence uploaded yet.</p>
            @endif

            {{-- Upload Handover Evidence Form --}}
            @if($user->id === $order->buyer_id || $user->id === $order->seller_user_id || $user->isAdmin())
                <details class="pt-2">
                    <summary class="cursor-pointer text-xs font-bold text-emerald-700 hover:underline">
                        + Upload Delivery / Unloading Inspection Photographs
                    </summary>
                    <form action="{{ route('delivery-evidence.store') }}" method="POST" enctype="multipart/form-data" class="mt-3 p-4 rounded-xl bg-[#f8f9fb] border border-[#e3e5e8] space-y-3">
                        @csrf
                        <input type="hidden" name="transaction_type" value="purchase_order">
                        <input type="hidden" name="transaction_id" value="{{ $order->id }}">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Evidence Category <span class="text-emerald-700">*</span></label>
                                <select aria-label="Evidence Category" name="evidence_category" required class="w-full text-xs rounded-xl bg-white border border-[#d6d9de] px-3 py-2 text-slate-900">
                                    <option value="delivery_condition">Delivery Condition Upon Arrival</option>
                                    <option value="damaged_goods">Damaged Goods / Packaging Tearing</option>
                                    <option value="quantity_mismatch">Quantity Discrepancy / Weighbridge Slip</option>
                                    <option value="dispatch_condition">Dispatch Condition at Farm Gate</option>
                                    <option value="quality_inspection">Physical Quality Inspection</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Photographs / Document Slips <span class="text-emerald-700">*</span></label>
                                <input aria-label="Photographs / Document Slips" type="file" name="evidence_files[]" multiple required accept="image/*,.pdf" class="text-xs text-slate-700">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Inspection Notes (Optional)</label>
                            <input aria-label="Inspection Notes (Optional)" type="text" name="notes" placeholder="e.g. Net 49.2 MT weighed at APMC Gondal weighbridge slip #4128"
                                class="w-full text-xs rounded-xl bg-white border border-[#d6d9de] px-3 py-2 text-slate-900">
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-emerald-700 text-white hover:bg-emerald-800 transition">
                                Upload Handover Evidence
                            </button>
                        </div>
                    </form>
                </details>
            @endif
        </div>

        {{-- Enterprise Shipments, GRNs, Financial Reconciliation, Disputes & Returns --}}
        <div class="bg-white rounded-2xl border border-[#e3e5e8] shadow-xs p-6 space-y-6">
            @if(isset($reconciliationSummary))
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-[#f8f9fb] border border-[#e3e5e8]">
                        <div class="text-slate-500">Net Invoiced Due</div>
                        <div class="font-bold text-[#0c365b] text-sm">₹{{ number_format($reconciliationSummary['net_due_paise'] / 100, 2) }}</div>
                    </div>
                    <div class="p-3 rounded-xl bg-[#f8f9fb] border border-[#e3e5e8]">
                        <div class="text-slate-500">Credit Notes / Deductions</div>
                        <div class="font-bold text-amber-700 text-sm">₹{{ number_format($reconciliationSummary['credit_notes_paise'] / 100, 2) }}</div>
                    </div>
                    <div class="p-3 rounded-xl bg-[#f8f9fb] border border-[#e3e5e8]">
                        <div class="text-slate-500">Net Verified Paid</div>
                        <div class="font-bold text-emerald-700 text-sm">₹{{ number_format($reconciliationSummary['net_paid_paise'] / 100, 2) }}</div>
                    </div>
                    <div class="p-3 rounded-xl bg-[#f8f9fb] border border-[#e3e5e8]">
                        <div class="text-slate-500">Remaining Order Balance</div>
                        <div class="font-bold text-rose-700 text-sm">₹{{ number_format($reconciliationSummary['remaining_balance_paise'] / 100, 2) }}</div>
                    </div>
                </div>
            @endif

            @if($order->shipments->isNotEmpty() || $order->goodsReceiptNotes->isNotEmpty() || $order->returns->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                    <div class="p-4 rounded-xl bg-[#f8f9fb] border border-[#e3e5e8] space-y-1.5">
                        <h4 class="font-bold text-[#0c365b] uppercase">Shipments ({{ $order->shipments->count() }})</h4>
                        @foreach($order->shipments as $shp)
                            <a href="{{ route('shipments.show', $shp->id) }}" class="block text-emerald-700 font-semibold hover:underline">#{{ $shp->shipment_number }} ({{ ucfirst(str_replace('_', ' ', $shp->status)) }})</a>
                        @endforeach
                    </div>
                    <div class="p-4 rounded-xl bg-[#f8f9fb] border border-[#e3e5e8] space-y-1.5">
                        <h4 class="font-bold text-[#0c365b] uppercase">GRNs ({{ $order->goodsReceiptNotes->count() }})</h4>
                        @foreach($order->goodsReceiptNotes as $g)
                            <a href="{{ route('grns.show', $g->id) }}" class="block text-emerald-700 font-semibold hover:underline">#{{ $g->grn_number }} ({{ $g->status }} / {{ $g->commercial_status }})</a>
                        @endforeach
                    </div>
                    <div class="p-4 rounded-xl bg-[#f8f9fb] border border-[#e3e5e8] space-y-1.5">
                        <h4 class="font-bold text-[#0c365b] uppercase">Physical Returns ({{ $order->returns->count() }})</h4>
                        @foreach($order->returns as $ret)
                            <a href="{{ route('returns.show', $ret->id) }}" class="block text-amber-700 font-semibold hover:underline">#{{ $ret->return_number }} ({{ $ret->returned_quantity }} {{ $ret->unit }} — {{ $ret->status }})</a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                @can('create', [\App\Models\Shipment::class, $order])
                    @if(in_array($order->status, ['confirmed', 'processing', 'ready_for_dispatch', 'dispatched'], true) && (float) $order->dispatched_quantity + 0.001 < (float) $order->quantity)
                        <form action="{{ route('orders.shipments.store', $order->id) }}" method="POST" class="p-4 rounded-xl bg-[#f8f9fb] border border-[#e3e5e8] space-y-2 text-xs">
                            @csrf
                            <h4 class="font-bold text-[#0c365b]">Dispatch Physical Shipment</h4>
                            <input type="hidden" name="idempotency_key" value="shp-po-{{ $order->id }}-{{ \Illuminate\Support\Str::random(10) }}">
                            <div class="grid grid-cols-2 gap-2">
                                <input aria-label="Transporter Name" type="text" name="transporter_name" required placeholder="Transporter Name" class="rounded-lg bg-white border border-[#d6d9de] px-3 py-1.5 text-slate-900">
                                <input aria-label="Vehicle #" type="text" name="vehicle_number" required placeholder="Vehicle #" class="rounded-lg bg-white border border-[#d6d9de] px-3 py-1.5 text-slate-900">
                                <input aria-label="Driver Name" type="text" name="driver_name" required placeholder="Driver Name" class="rounded-lg bg-white border border-[#d6d9de] px-3 py-1.5 text-slate-900">
                                <input aria-label="Driver Phone" type="text" name="driver_phone" required placeholder="Driver Phone" class="rounded-lg bg-white border border-[#d6d9de] px-3 py-1.5 text-slate-900">
                            </div>
                            @if($order->warehouse && $order->warehouse->compartments->where('is_quarantine_zone', false)->isNotEmpty())
                                <select aria-label="Source compartment id" name="source_compartment_id" class="w-full rounded-lg bg-white border border-[#d6d9de] px-3 py-1.5 text-slate-900">
                                    <option value="">— Select Source Compartment (Required for Warehouse Stock) —</option>
                                    @foreach($order->warehouse->compartments->where('is_quarantine_zone', false) as $scomp)
                                        <option value="{{ $scomp->id }}">{{ $scomp->code }} — {{ $scomp->name }}</option>
                                    @endforeach
                                </select>
                            @endif
                            @if($order->items->count() > 1)
                                <select aria-label="Items" name="items[0][purchase_order_item_id]" required class="w-full rounded-lg bg-white border border-[#d6d9de] px-3 py-1.5 text-slate-900">
                                    @foreach($order->items as $poItemOpt)
                                        <option value="{{ $poItemOpt->id }}">{{ $poItemOpt->item_description }} (Remaining: {{ $poItemOpt->remainingDispatchableQuantity() }} {{ $poItemOpt->unit }})</option>
                                    @endforeach
                                </select>
                            @elseif($order->items->isNotEmpty())
                                <input type="hidden" name="items[0][purchase_order_item_id]" value="{{ $order->items->first()->id }}">
                            @endif
                            <input aria-label="Dispatch Quantity ({{ $order->unit }})" type="number" step="0.01" name="items[0][dispatched_quantity]" required placeholder="Dispatch Quantity ({{ $order->unit }})" class="w-full rounded-lg bg-white border border-[#d6d9de] px-3 py-1.5 text-slate-900">
                            <button type="submit" class="px-4 py-1.5 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white font-bold">Dispatch Shipment</button>
                        </form>
                    @endif
                @endcan

                <form action="{{ route('orders.disputes.store', $order->id) }}" method="POST" class="p-4 rounded-xl bg-[#f8f9fb] border border-[#e3e5e8] space-y-2 text-xs">
                    @csrf
                    <h4 class="font-bold text-[#0c365b]">Open Commercial / Quality Dispute (Level 1)</h4>
                    <select aria-label="Category" name="category" required class="w-full rounded-lg bg-white border border-[#d6d9de] px-3 py-1.5 text-slate-900">
                        <option value="quality">Quality Discrepancy</option>
                        <option value="quantity_shortage">Quantity Shortage</option>
                        <option value="weight_discrepancy">Weight Discrepancy</option>
                        <option value="damage">Damaged Goods</option>
                        <option value="payment">Billing / Payment Dispute</option>
                        <option value="delivery_delay">Delivery SLA Breach</option>
                    </select>
                    <input aria-label="Describe dispute facts & claim" type="text" name="notes" required placeholder="Describe dispute facts & claim" class="w-full rounded-lg bg-white border border-[#d6d9de] px-3 py-1.5 text-slate-900">
                    <button type="submit" class="px-4 py-1.5 rounded-lg bg-amber-700 hover:bg-amber-800 text-white font-bold">Open Dispute Ticket</button>
                </form>

                @if($order->goodsReceiptNotes->where('status', 'finalized')->isNotEmpty())
                    <form action="{{ route('orders.returns.store', $order->id) }}" method="POST" class="p-4 rounded-xl bg-[#f8f9fb] border border-[#e3e5e8] space-y-2 text-xs">
                        @csrf
                        <h4 class="font-bold text-[#0c365b]">Authorize Physical Goods Return</h4>
                        <input type="hidden" name="idempotency_key" value="po-ret-{{ $order->id }}-{{ \Illuminate\Support\Str::random(8) }}">
                        <select aria-label="Goods receipt note id" name="goods_receipt_note_id" required class="w-full rounded-lg bg-white border border-[#d6d9de] px-3 py-1.5 text-slate-900">
                            @foreach($order->goodsReceiptNotes->where('status', 'finalized') as $fgrn)
                                <option value="{{ $fgrn->id }}">GRN #{{ $fgrn->grn_number }}</option>
                            @endforeach
                        </select>
                        <select aria-label="Grn line item id" name="grn_line_item_id" class="w-full rounded-lg bg-white border border-[#d6d9de] px-3 py-1.5 text-slate-900">
                            <option value="">— Select GRN Line Item (Required for Multi-Line GRNs) —</option>
                            @foreach($order->goodsReceiptNotes->where('status', 'finalized') as $fgrn)
                                @foreach($fgrn->lineItems as $gline)
                                    <option value="{{ $gline->id }}">GRN #{{ $fgrn->grn_number }}: {{ $gline->item_description }} ({{ $gline->received_quantity }} {{ $gline->unit }})</option>
                                @endforeach
                            @endforeach
                        </select>
                        <div class="grid grid-cols-2 gap-2">
                            <input aria-label="Return Qty ({{ $order->unit }})" type="number" step="0.01" name="returned_quantity" required placeholder="Return Qty ({{ $order->unit }})" class="rounded-lg bg-white border border-[#d6d9de] px-3 py-1.5 text-slate-900">
                            <input aria-label="Physical Return Reason" type="text" name="return_reason" required placeholder="Physical Return Reason" class="rounded-lg bg-white border border-[#d6d9de] px-3 py-1.5 text-slate-900">
                        </div>
                        <button type="submit" class="px-4 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold">Authorize Physical Return</button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Order Status History & Audit Log --}}
        <div class="bg-white rounded-2xl border border-[#e3e5e8] shadow-xs p-6 space-y-4">
            <h3 class="text-base font-bold text-[#0c365b] flex items-center gap-2">
                <span><x-icon name="file-text" class="w-4 h-4 inline-block" /></span> Order Lifecycle Audit Trail
            </h3>
            <p class="text-xs text-slate-500">Immutable chronological status logs recorded with timestamps and acting parties.</p>

            @if($order->statusLogs->isEmpty())
                <p class="text-xs text-slate-500 italic">Order registered; no status changes logged yet.</p>
            @else
                <div class="relative pl-6 space-y-6 before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-[#e3e5e8]">
                    @foreach($order->statusLogs as $log)
                        <div class="relative text-xs">
                            <span class="absolute -left-6 top-1 w-3 h-3 rounded-full bg-emerald-500 border-2 border-white"></span>
                            <div class="flex items-center gap-2 font-semibold text-[#0c365b]">
                                <span class="capitalize">{{ str_replace('_', ' ', $log->to_status) }}</span>
                                <span class="text-slate-500 font-normal">&bull; {{ $log->created_at->format('d M Y, h:i A') }}</span>
                                @if($log->actor)
                                    <span class="text-slate-500 font-normal">by {{ $log->actor->name }}</span>
                                @endif
                            </div>
                            @if($log->notes)
                                <p class="text-slate-600 mt-1 italic">{{ $log->notes }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        @php $advances = $order->payments()->whereNull('invoice_id')->latest('id')->get(); @endphp
        @if($advances->isNotEmpty())
            <div class="bg-white rounded-2xl border border-[#e3e5e8] shadow-xs p-6 space-y-3">
                <h3 class="text-base font-bold text-[#0c365b]">Advance Payments</h3>
                @foreach($advances as $advance)
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#f0f1f3] pt-3 text-xs">
                        <div class="min-w-0">
                            <strong class="text-slate-900">₹{{ number_format((float) $advance->amount, 2) }}</strong>
                            <span class="text-slate-500">· {{ $advance->payment_date?->format('d M Y') }} · Ref {{ $advance->transaction_reference ?? '—' }}</span>
                            <span class="ml-1 inline-block px-2 py-0.5 rounded-full text-[12px] font-bold border {{ $advance->getStatusBadgeClass() }}">{{ $advance->getStatusLabel() }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            @if($advance->proof_document_path)
                                <a href="{{ route('payments.proof', $advance->id) }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#0c365b] hover:underline">View proof</a>
                            @endif
                            @can('verify', $advance)
                                <form action="{{ route('payments.verify', $advance->id) }}" method="POST" onsubmit="return confirm('Confirm this money is in your bank account?')">
                                    @csrf
                                    <input type="hidden" name="decision" value="verify">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-bold">Verify</button>
                                </form>
                                <form action="{{ route('payments.verify', $advance->id) }}" method="POST" onsubmit="return confirm('Reject this payment?')">
                                    @csrf
                                    <input type="hidden" name="decision" value="reject">
                                    <input type="hidden" name="rejection_reason" value="Payment reference could not be verified in bank records.">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-800 font-bold">Reject</button>
                                </form>
                            @endcan
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @can('submitAdvance', [\App\Models\CommercialPayment::class, $order])
            <div class="bg-white rounded-2xl border border-[#e3e5e8] shadow-xs p-6 space-y-4">
                <h3 class="text-base font-bold text-[#0c365b]">Record Advance Payment (Unlinked to Invoice)</h3>
                <p class="text-xs text-slate-500">Submit an advance payment against Purchase Order #{{ $order->po_number }}. Once verified, it can be allocated across invoices.</p>
                <form action="{{ route('orders.advance-payments.store', $order->id) }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs">
                    @csrf
                    <input aria-label="Amount (e.g. 5000.00)" type="text" name="amount" required placeholder="Amount (e.g. 5000.00)" class="rounded-lg bg-white border border-[#d6d9de] px-3 py-2 text-slate-900">
                    <select aria-label="Payment method" name="payment_method" required class="rounded-lg bg-white border border-[#d6d9de] px-3 py-2 text-slate-900">
                        <option value="bank_transfer_neft">NEFT</option>
                        <option value="bank_transfer_rtgs">RTGS</option>
                        <option value="upi">UPI</option>
                        <option value="escrow">Escrow</option>
                        <option value="cheque">Cheque</option>
                        <option value="cash">Cash</option>
                    </select>
                    <input aria-label="UTR / Reference (Required except Cash)" type="text" name="transaction_reference" placeholder="UTR / Reference (Required except Cash)" class="rounded-lg bg-white border border-[#d6d9de] px-3 py-2 text-slate-900">
                    <input aria-label="Payment date" type="date" name="payment_date" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required class="rounded-lg bg-white border border-[#d6d9de] px-3 py-2 text-slate-900">
                    <input aria-label="Proof document" type="file" name="proof_document" accept=".pdf,.jpg,.jpeg,.png" class="rounded-lg bg-white border border-[#d6d9de] px-3 py-1.5 text-slate-700">
                    <input aria-label="Advance payment notes (optional)" type="text" name="notes" placeholder="Advance payment notes (optional)" class="rounded-lg bg-white border border-[#d6d9de] px-3 py-2 text-slate-900">
                    <div class="sm:col-span-2 lg:col-span-3 flex justify-end">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold">Submit Advance Payment</button>
                    </div>
                </form>
            </div>
        @endcan

        {{-- Cancellation Section (Conditional) --}}
        @if($order->canBeCancelled() && ($user->id === $order->buyer_id || $user->id === $order->seller_user_id || $user->isAdmin()))
            <div class="bg-rose-50 border border-rose-200 rounded-2xl p-6">
                <details class="group">
                    <summary class="cursor-pointer text-sm font-bold text-rose-800 hover:text-rose-900 flex items-center justify-between">
                        <span>Cancel this Purchase Order</span>
                        <span class="text-xs text-rose-700 group-open:rotate-180 transition">&darr;</span>
                    </summary>
                    <div class="mt-4 pt-4 border-t border-rose-200 text-xs text-slate-700 space-y-3">
                        <p>
                            Orders in <strong>Pending Confirmation</strong> or <strong>Confirmed</strong> state can be cancelled. Cancelling automatically restores committed stock to available inventory.
                        </p>
                        <form action="{{ route('orders.cancel', $order->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to cancel this order? This cannot be undone.')">
                            @csrf
                            <div>
                                <label for="cancellation_reason" class="block font-semibold text-slate-700 mb-1">Reason for Cancellation <span class="text-rose-700">*</span></label>
                                <textarea name="cancellation_reason" id="cancellation_reason" rows="2" required placeholder="Specify why the order is being cancelled..."
                                    class="w-full rounded-xl bg-white border border-[#d6d9de] px-3 py-2 text-slate-900 text-xs focus:ring-2 focus:ring-rose-500 focus:outline-none"></textarea>
                            </div>
                            <div class="mt-3 flex justify-end">
                                <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-rose-600 text-white hover:bg-rose-500 transition">
                                    Confirm Cancellation &amp; Restore Stock
                                </button>
                            </div>
                        </form>
                    </div>
                </details>
            </div>
        @endif

</div>
@endsection
