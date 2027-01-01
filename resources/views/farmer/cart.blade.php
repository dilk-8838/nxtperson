@extends('layouts.farmer-app')

@section('title', __('messages.farmer_app.cart') . ' — NxtPerson')

@section('content')
<div class="max-w-3xl mx-auto py-2 sm:py-4 space-y-5">

    <!-- Header -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
            <span class="text-2xl"><x-icon name="shopping-cart" class="w-6 h-6 inline-block" /></span>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight">
                {{ __('messages.farmer_app.cart') }}
            </h1>
        </div>
        <a href="{{ route('farmer.shop') }}" class="text-xs font-bold text-emerald-700 hover:text-emerald-800">
            ← Continue Shopping
        </a>
    </div>

    @if($cartItems->isNotEmpty())
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            
            <!-- Items List (2 cols) -->
            <div class="md:col-span-2 space-y-3">
                @foreach($cartItems as $item)
                    <div class="bg-white rounded-2xl p-4 border border-stone-200/90 shadow-xs flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-2xl flex-shrink-0">
                                <x-icon name="leaf" class="w-4 h-4 inline-block" />
                            </div>
                            <div>
                                @if($item->product)
                                    @if($item->product->brand_name)
                                    <span class="text-[9px] font-bold text-emerald-800 uppercase tracking-wider bg-emerald-100 px-1.5 py-0.2 rounded">
                                        {{ $item->product->brand_name }}
                                    </span>
                                    @endif
                                    <h3 class="text-xs sm:text-sm font-bold text-slate-900 mt-0.5 line-clamp-1">
                                        {{ $item->product->name }}
                                    </h3>
                                @else
                                    <h3 class="text-xs sm:text-sm font-bold text-red-800 mt-0.5">
                                        {{ __('messages.farmer_app.missing_product_cart') }}
                                    </h3>
                                @endif
                                <div class="text-xs text-stone-500 mt-0.5">
                                    @php $priceStatus = $item->priceChangeStatus(); @endphp
                                    @if($item->product && $item->product->hasAuthoritativePrice())
                                        ₹{{ number_format((float) $item->product->unit_price, 2) }} × {{ $item->quantity }}
                                        @if($line = $lineTotals[$item->id] ?? null)
                                            <span class="text-[11px] text-stone-500">· HSN {{ $line['hsn'] }} · GST {{ $line['rate_bps'] / 100 }}%</span>
                                        @else
                                            <div class="text-[11px] font-bold text-amber-800 mt-0.5">{{ __('messages.farmer_app.gst_unclassified', ['product' => $item->product->name]) }}</div>
                                        @endif
                                        @if(in_array($priceStatus, ['increased', 'decreased'], true) && $item->unit_price_snapshot_paise !== null)
                                            <div class="text-[11px] font-bold {{ $priceStatus === 'increased' ? 'text-amber-800' : 'text-emerald-800' }} mt-0.5">
                                                {{ __($priceStatus === 'increased' ? 'messages.farmer_app.price_increased_notice' : 'messages.farmer_app.price_decreased_notice') }}
                                                ({{ __('messages.farmer_app.previous_price_label') }}: ₹{{ number_format($item->unit_price_snapshot_paise / 100, 2) }} → {{ __('messages.farmer_app.current_price_label') }}: ₹{{ number_format((float) $item->product->unit_price, 2) }})
                                            </div>
                                        @elseif($priceStatus === 'missing_snapshot')
                                            <div class="text-[11px] font-bold text-amber-800 mt-0.5">
                                                {{ __('messages.farmer_app.price_snapshot_missing_notice') }}
                                            </div>
                                        @endif
                                    @elseif($item->product)
                                        <span class="font-bold text-amber-800">{{ __('messages.farmer_app.price_on_request') }}</span> × {{ $item->quantity }}
                                    @else
                                        <span class="font-bold text-red-700">× {{ $item->quantity }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Quantity & Subtotal -->
                        <div class="flex items-center gap-3 text-right">
                            <div>
                                <div class="text-xs sm:text-sm font-extrabold {{ $item->subtotal !== null ? 'text-emerald-800' : 'text-amber-800' }}">
                                    @if($item->subtotal !== null)
                                        ₹{{ number_format($item->subtotal, 2) }}
                                    @elseif($item->product)
                                        {{ __('messages.farmer_app.price_on_request') }}
                                    @else
                                        <span class="text-red-700">—</span>
                                    @endif
                                </div>
                                @if($item->product)
                                    <form action="{{ route('farmer.cart.update', $item) }}" method="POST" class="mt-1 flex items-center justify-end gap-1.5">
                                        @csrf
                                        @method('PUT')
                                        <input type="number" name="quantity" value="{{ $item->quantity }}" min="{{ $item->product->minimumOrderUnits() }}" step="1" required aria-label="Quantity" class="w-16 rounded-lg border border-stone-300 px-2 py-1 text-xs text-center">
                                        <button type="submit" class="text-[11px] font-semibold text-emerald-800 hover:underline">Update</button>
                                    </form>
                                @endif
                                <form action="{{ route('farmer.cart.remove', $item) }}" method="POST" class="mt-1">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[11px] text-red-500 hover:text-red-700 font-medium">
                                        Remove
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Checkout Box (1 col) -->
            <div class="bg-white rounded-3xl p-5 border border-stone-200/90 shadow-sm space-y-4 h-fit">
                <h2 class="text-sm font-extrabold text-slate-900 border-b border-stone-100 pb-2">
                    Order Summary
                </h2>

                <div class="space-y-2 text-xs">
                    @if($hasUnpricedItems ?? false)
                        <div class="rounded-xl border border-amber-300 bg-amber-50 p-3 text-amber-900 font-semibold" role="alert">
                            {{ __('messages.farmer_app.checkout_blocked_notice') }}
                        </div>
                    @else
                        <div class="flex justify-between text-stone-600">
                            <span>Items Subtotal</span>
                            <span>₹{{ number_format($subtotalPaise / 100, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-stone-600">
                            <span>{{ __('messages.farmer_app.gst_total_label') }}</span>
                            <span>₹{{ number_format($taxPaise / 100, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-stone-600">
                            <span>Dealer Pickup / Delivery</span>
                            <span class="text-emerald-700 font-bold">FREE</span>
                        </div>
                        <div class="pt-2 border-t border-stone-200 flex justify-between text-sm font-extrabold text-slate-900">
                            <span>Total Payable</span>
                            <span class="text-emerald-800">₹{{ number_format(($subtotalPaise + $taxPaise) / 100, 2) }}</span>
                        </div>
                    @endif
                </div>

                <!-- Checkout Form -->
                <form action="{{ route('farmer.cart.checkout') }}" method="POST" class="pt-3 border-t border-stone-100 space-y-3">
                    @csrf
                    <input type="hidden" name="cart_confirmation_token" value="{{ $confirmationToken ?? '' }}">
                    @if(($requiresReconfirmation ?? false) && ! ($hasUnpricedItems ?? false))
                        <label class="flex items-start gap-2 p-2.5 rounded-xl border border-amber-300 bg-amber-50 text-[11px] font-semibold text-amber-900 cursor-pointer">
                            <input type="checkbox" name="price_reconfirmation_accepted" value="1" required class="mt-0.5 rounded border-amber-400 text-emerald-700 focus:ring-emerald-600">
                            <span>{{ __('messages.farmer_app.confirm_price_changes_label') }} ({{ __('messages.farmer_app.revised_total_label') }}: ₹{{ number_format(($subtotalPaise + $taxPaise) / 100, 2) }})</span>
                        </label>
                    @endif
                    <div>
                        <label class="block text-[11px] font-bold text-stone-700 mb-1">
                            Farm Delivery / Pickup Address
                        </label>
                        <textarea aria-label="Farm Delivery / Pickup Address" name="delivery_address" rows="2" required class="w-full px-3 py-2 bg-stone-50 border border-stone-200 rounded-xl text-xs font-medium focus:ring-2 focus:ring-emerald-500">{{ $user->farmerProfile->village ?? 'Gondal' }}, Taluka: {{ $user->farmerProfile->taluka ?? 'Gondal' }}, District: {{ $user->district ?? 'Rajkot' }} - {{ $user->farmerProfile->pincode ?? '360311' }}</textarea>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-stone-700 mb-1">Payment Method</label>
                        <div class="space-y-1.5">
                            <label class="flex items-center gap-2 p-2 border border-stone-200 rounded-xl text-xs font-semibold cursor-pointer has-checked:bg-emerald-50 has-checked:border-emerald-500">
                                <input type="radio" name="payment_method" value="cash_on_delivery" checked>
                                <span>Cash on Farm Delivery (COD)</span>
                            </label>
                            <label class="flex items-center gap-2 p-2 border border-stone-200 rounded-xl text-xs font-semibold cursor-pointer has-checked:bg-emerald-50 has-checked:border-emerald-500">
                                <input type="radio" name="payment_method" value="dealer_pickup">
                                <span>Pay at Dealer Store on Pickup</span>
                            </label>
                        </div>
                    </div>

                    <button type="submit" @if($hasUnpricedItems ?? false) disabled aria-disabled="true" @endif class="w-full py-3 {{ ($hasUnpricedItems ?? false) ? 'bg-stone-300 text-stone-600 cursor-not-allowed' : 'bg-emerald-700 hover:bg-emerald-800 active:scale-98 text-white shadow-md' }} font-extrabold text-xs sm:text-sm rounded-xl transition-all">
                        {{ __('messages.farmer_app.checkout') }}
                    </button>
                </form>

            </div>

        </div>
    @else
        <div class="bg-white rounded-3xl p-10 border border-stone-200/90 shadow-sm text-center space-y-3">
            <div class="text-5xl"><x-icon name="store" class="w-4 h-4 inline-block" /></div>
            <h2 class="text-base sm:text-lg font-extrabold text-slate-900">
                Your Agri Cart is Empty
            </h2>
            <p class="text-xs text-stone-500 max-w-sm mx-auto">
                {{ __('messages.farmer_app.empty_cart') }}
            </p>
            <div class="pt-2">
                <a href="{{ route('farmer.shop') }}" class="inline-flex items-center gap-2 px-6 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs rounded-xl shadow-xs transition-colors">
                    <span><x-icon name="leaf" class="w-4 h-4 inline-block" /></span> Browse Agri Products
                </a>
            </div>
        </div>
    @endif

</div>
@endsection

