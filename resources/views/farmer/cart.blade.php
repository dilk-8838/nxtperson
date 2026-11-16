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
                                <span class="text-[9px] font-bold text-emerald-800 uppercase tracking-wider bg-emerald-100 px-1.5 py-0.2 rounded">
                                    {{ $item->product->brand_name }}
                                </span>
                                <h3 class="text-xs sm:text-sm font-bold text-slate-900 mt-0.5 line-clamp-1">
                                    {{ $item->product->name }}
                                </h3>
                                <div class="text-xs text-stone-500 mt-0.5">
                                    ₹{{ number_format($item->product->unit_price) }} × {{ $item->quantity }}
                                </div>
                            </div>
                        </div>

                        <!-- Quantity & Subtotal -->
                        <div class="flex items-center gap-3 text-right">
                            <div>
                                <div class="text-xs sm:text-sm font-extrabold text-emerald-800">
                                    ₹{{ number_format($item->subtotal) }}
                                </div>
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
                    <div class="flex justify-between text-stone-600">
                        <span>Items Subtotal</span>
                        <span>₹{{ number_format($subtotal) }}</span>
                    </div>
                    <div class="flex justify-between text-stone-600">
                        <span>Estimated Agri GST (5%)</span>
                        <span>₹{{ number_format($subtotal * 0.05) }}</span>
                    </div>
                    <div class="flex justify-between text-stone-600">
                        <span>Dealer Pickup / Delivery</span>
                        <span class="text-emerald-700 font-bold">FREE</span>
                    </div>
                    <div class="pt-2 border-t border-stone-200 flex justify-between text-sm font-extrabold text-slate-900">
                        <span>Total Payable</span>
                        <span class="text-emerald-800">₹{{ number_format($subtotal * 1.05) }}</span>
                    </div>
                </div>

                <!-- Checkout Form -->
                <form action="{{ route('farmer.cart.checkout') }}" method="POST" class="pt-3 border-t border-stone-100 space-y-3">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-bold text-stone-700 mb-1">
                            Farm Delivery / Pickup Address
                        </label>
                        <textarea name="delivery_address" rows="2" required class="w-full px-3 py-2 bg-stone-50 border border-stone-200 rounded-xl text-xs font-medium focus:ring-2 focus:ring-emerald-500">{{ $user->farmerProfile->village ?? 'Gondal' }}, Taluka: {{ $user->farmerProfile->taluka ?? 'Gondal' }}, District: {{ $user->district ?? 'Rajkot' }} - {{ $user->farmerProfile->pincode ?? '360311' }}</textarea>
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

                    <button type="submit" class="w-full py-3 bg-emerald-700 hover:bg-emerald-800 active:scale-98 text-white font-extrabold text-xs sm:text-sm rounded-xl shadow-md transition-all">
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

