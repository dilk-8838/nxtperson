@extends('layouts.dashboard')

@section('title', 'Issue Request for Quotation (RFQ) — NxtPerson Agritech')

@section('sidebar-context')
    <p class="text-[12px] font-semibold text-[#0c365b] truncate">Issue RFQ</p>
    <p class="text-[10.5px] text-slate-500 truncate">Tender Creation</p>
@endsection

@section('dashboard-content')
<div class="max-w-3xl space-y-5">
    <x-dashboard.page-header
        title="Issue Request for Quotation (RFQ)"
        context="Specify delivery dates, volume requirements, and invite certified sellers to submit commercial bids"
        :breadcrumbs="[
            ['label' => 'RFQs', 'url' => route('rfqs.index')],
            ['label' => 'Issue RFQ'],
        ]" />

    <div class="bg-white rounded-2xl p-5 sm:p-7 shadow-xs border border-[#e3e5e8]">

            <form action="{{ route('rfqs.store') }}" method="POST" class="space-y-6">
                @csrf

                @if($requirement)
                    <input type="hidden" name="procurement_requirement_id" value="{{ $requirement->id }}">
                    <div class="p-4 rounded-2xl bg-purple-50/70 border border-purple-200 text-xs">
                        <strong class="text-[#0c365b] block font-bold">Linked to Requirement: #{{ $requirement->requirement_number }}</strong>
                        <span class="text-stone-600">{{ $requirement->title }} ({{ $requirement->target_quantity }} {{ $requirement->unit }})</span>
                    </div>
                @endif

                @if($produceLot)
                    <input type="hidden" name="produce_lot_id" value="{{ $produceLot->id }}">
                    <div class="p-4 rounded-2xl bg-emerald-50/70 border border-emerald-200 text-xs">
                        <strong class="text-emerald-900 block font-bold">RFQ for Produce Lot: #{{ $produceLot->lot_number }}</strong>
                        <span class="text-stone-600">{{ $produceLot->variety }} ({{ $produceLot->crop->en_name ?? 'Produce' }}) • Available: {{ $produceLot->available_quantity_kg }} kg</span>
                    </div>
                @endif

                @if($product)
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <div class="p-4 rounded-2xl bg-blue-50/70 border border-blue-200 text-xs">
                        <strong class="text-[#0c365b] block font-bold">RFQ for Product: {{ $product->name }}</strong>
                        <span class="text-stone-600">Stock available: {{ $product->stock_quantity }} {{ $product->unit }}</span>
                    </div>
                @endif

                @if($collectiveListing)
                    <input type="hidden" name="fpo_collective_listing_id" value="{{ $collectiveListing->id }}">
                    <div class="p-4 rounded-2xl bg-amber-50/70 border border-amber-200 text-xs">
                        <strong class="text-amber-900 block font-bold">RFQ for FPO Bulk Lot: #{{ $collectiveListing->listing_number }}</strong>
                        <span class="text-stone-600">{{ $collectiveListing->title }} • Available: {{ $collectiveListing->available_quantity_kg }} kg</span>
                    </div>
                @endif

                <!-- Title & Item Type -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            RFQ Tender Title <span class="text-red-500">*</span>
                        </label>
                        <input aria-label="RFQ Tender Title" type="text" name="title" value="{{ old('title', $requirement?->title ?? $produceLot?->variety ?? $product?->name ?? '') }}" required placeholder="e.g. Procurement of 500 Quintal Organic Groundnut"
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Commodity Category <span class="text-red-500">*</span>
                        </label>
                        <select aria-label="Commodity Category" name="item_type" required class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">
                            <option value="produce" {{ old('item_type', $produceLot ? 'produce' : ($requirement && $requirement->type === 'produce' ? 'produce' : '')) === 'produce' ? 'selected' : '' }}>Farm Produce</option>
                            <option value="supplier_product" {{ old('item_type', $product ? 'supplier_product' : ($requirement && $requirement->type === 'input' ? 'supplier_product' : '')) === 'supplier_product' ? 'selected' : '' }}>Agricultural Input</option>
                            <option value="collective_produce" {{ old('item_type', $collectiveListing ? 'collective_produce' : '') === 'collective_produce' ? 'selected' : '' }}>FPO Collective Bulk</option>
                        </select>
                    </div>
                </div>

                <!-- Bidding Mode (Decision #4) -->
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                    <label for="bidding_mode" class="block text-xs font-bold text-stone-700 uppercase tracking-wider">
                        Bidding Mode <span class="text-red-500">*</span>
                    </label>
                    <select id="bidding_mode" name="bidding_mode" class="w-full px-4 py-2.5 rounded-xl border border-stone-300 bg-white text-sm focus:ring-1 focus:ring-emerald-600">
                        <option value="private" {{ old('bidding_mode', 'private') === 'private' ? 'selected' : '' }}>Private / Invitation-Only RFQ (only explicitly invited eligible sellers may respond)</option>
                        <option value="open" {{ old('bidding_mode') === 'open' ? 'selected' : '' }}>Open RFQ (all eligible, active, approved sellers matching this category may respond)</option>
                    </select>
                    <p class="text-[11px] text-slate-600">Private is selected by default to protect tender confidentiality. Only active, approved organizations may submit organization-based quotations.</p>
                </div>

                <!-- Quantity & Target Price -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Required Quantity <span class="text-red-500">*</span>
                        </label>
                        <input aria-label="Required Quantity" type="number" step="0.01" name="quantity" value="{{ old('quantity', $requirement?->target_quantity ?? $produceLot?->available_quantity_kg ?? $collectiveListing?->available_quantity_kg ?? 10) }}" required
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Unit <span class="text-red-500">*</span>
                        </label>
                        <input aria-label="Unit" type="text" name="unit" value="{{ old('unit', $requirement?->unit ?? $produceLot?->unit ?? $product?->unit ?? 'kg') }}" required
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Target Budget / Unit (₹)
                        </label>
                        <input aria-label="Target Budget / Unit (₹)" type="number" step="0.01" name="target_price_per_unit" value="{{ old('target_price_per_unit', $requirement?->target_price_per_unit ?? '') }}" placeholder="Optional"
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">
                    </div>
                </div>

                <!-- Delivery Details -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Destination District <span class="text-red-500">*</span>
                        </label>
                        <select aria-label="Destination District" name="delivery_district" required class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">
                            @foreach($districts as $d)
                                <option value="{{ $d }}" {{ old('delivery_district', $requirement?->delivery_district ?? $user->district) === $d ? 'selected' : '' }}>{{ $d }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                            Delivery Required By <span class="text-red-500">*</span>
                        </label>
                        <input aria-label="Delivery Required By" type="date" name="target_delivery_date" value="{{ old('target_delivery_date', $requirement?->desired_delivery_date?->format('Y-m-d') ?? now()->addDays(14)->format('Y-m-d')) }}" required
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                        Delivery Address / Warehouse Unloading Bay
                    </label>
                    <input aria-label="Delivery Address / Warehouse Unloading Bay" type="text" name="delivery_address" value="{{ old('delivery_address', $requirement?->delivery_address) }}" placeholder="e.g. Plot 42, GIDC Processing Zone, Anand"
                           class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">
                </div>

                <!-- Specifications & Quality Notes -->
                <div>
                    <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                        Quality / Commodity Specifications
                    </label>
                    <textarea aria-label="Quality / Commodity Specifications" name="specifications" rows="2" placeholder="Detail moisture limit, impurity tolerance, packaging requirements, or grading standards..."
                              class="w-full px-4 py-3 rounded-xl border border-stone-300 text-sm focus:ring-1 focus:ring-emerald-600">{{ old('specifications', $requirement?->quality_specifications) }}</textarea>
                </div>

                <!-- Invite Eligible Sellers (Multi-Select) -->
                <div>
                    <label class="block text-xs font-bold text-stone-700 uppercase tracking-wider mb-1.5">
                        Invite Selected Certified Sellers (Optional)
                    </label>
                    <p class="text-[11px] text-stone-500 mb-2">
                        Invited sellers receive automated notifications and immediate access to submit bids.
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-48 overflow-y-auto p-3 rounded-2xl border border-stone-200 bg-stone-50/50 text-xs">
                        @foreach($availableFpos as $fpo)
                            <label class="flex items-center gap-2 p-2 rounded-xl hover:bg-white cursor-pointer">
                                <input type="checkbox" name="invited_sellers[]" value="fpo:{{ $fpo->id }}" class="rounded text-[#0c365b] focus:ring-[#0c365b]">
                                <div>
                                    <strong class="text-stone-900 block font-bold"><x-icon name="handshake" class="w-4 h-4 inline-block" /> {{ $fpo->name }}</strong>
                                    <span class="text-[10px] text-stone-500">{{ $fpo->district }} • FPO Collective</span>
                                </div>
                            </label>
                        @endforeach

                        @foreach($availableSuppliers as $sup)
                            <label class="flex items-center gap-2 p-2 rounded-xl hover:bg-white cursor-pointer">
                                <input type="checkbox" name="invited_sellers[]" value="supplier:{{ $sup->id }}" class="rounded text-[#0c365b] focus:ring-[#0c365b]">
                                <div>
                                    <strong class="text-stone-900 block font-bold"><x-icon name="building" class="w-4 h-4 inline-block" /> {{ $sup->name }}</strong>
                                    <span class="text-[10px] text-stone-500">{{ $sup->district }} • Input Supplier</span>
                                </div>
                            </label>
                        @endforeach

                        @foreach($availableFarmers as $far)
                            <label class="flex items-center gap-2 p-2 rounded-xl hover:bg-white cursor-pointer">
                                <input type="checkbox" name="invited_sellers[]" value="farmer:{{ $far->id }}" class="rounded text-[#0c365b] focus:ring-[#0c365b]">
                                <div>
                                    <strong class="text-stone-900 block font-bold"><x-icon name="crop" class="w-4 h-4 inline-block" /> {{ $far->name }}</strong>
                                    <span class="text-[10px] text-stone-500">{{ $far->district }} • Certified Producer</span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex items-center justify-between pt-6 border-t border-stone-200">
                    <a href="{{ route('rfqs.index') }}" class="px-5 py-2.5 rounded-xl border border-stone-300 text-stone-700 font-bold text-xs hover:bg-stone-100">
                        Cancel
                    </a>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#00875a] hover:bg-[#00704a] text-white font-bold text-xs shadow-md transition-all">
                        Publish RFQ Tender & Dispatch Invitations
                    </button>
                </div>
            </form>
        </div>
</div>
@endsection
