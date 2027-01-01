@extends('layouts.app')

@section('title', 'Agricultural Marketplace — Farm Produce, Inputs & FPO Collective Exchange')

@section('content')
<div class="bg-[#fafcf7] min-h-screen py-8 sm:py-10">
    <div class="agri-container space-y-6">

        {{-- COMPACT AGRI HERO HEADER --}}
        <section class="rounded-2xl bg-[#14532d] pattern-agri-contours text-white p-6 sm:p-8 border border-[#0d3b20]">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-end">
                <div class="lg:col-span-7 space-y-3">
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-[#86efac]">
                        B2B Agricultural Trading Exchange
                    </p>
                    <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight">
                        NxtPerson Agricultural Marketplace
                    </h1>
                    <p class="text-emerald-100/90 text-sm sm:text-base leading-relaxed max-w-2xl">
                        Explore graded harvest lots, agricultural inputs, and FPO collective bulk pools across Gujarat.
                    </p>
                </div>

                <dl class="lg:col-span-5 grid grid-cols-3 gap-3 text-center">
                    <div class="p-3 rounded-lg bg-[#0d3b20] border border-white/15">
                        <dd class="text-xl sm:text-2xl font-extrabold tabular-nums">{{ $stats['available_lots_count'] }}</dd>
                        <dt class="text-[11px] text-emerald-200 mt-0.5">Farm Lots</dt>
                    </div>
                    <div class="p-3 rounded-lg bg-[#0d3b20] border border-white/15">
                        <dd class="text-xl sm:text-2xl font-extrabold tabular-nums">{{ $stats['supplier_products_count'] }}</dd>
                        <dt class="text-[11px] text-emerald-200 mt-0.5">Input Products</dt>
                    </div>
                    <div class="p-3 rounded-lg bg-[#0d3b20] border border-white/15">
                        <dd class="text-xl sm:text-2xl font-extrabold tabular-nums">{{ $stats['fpo_bulk_lots_count'] }}</dd>
                        <dt class="text-[11px] text-emerald-200 mt-0.5">FPO Pools</dt>
                    </div>
                </dl>
            </div>

            @auth
            <div class="flex flex-wrap items-center gap-2.5 mt-6 pt-5 border-t border-white/15">
                <a href="{{ route('buyer.requirements.create') }}" class="min-h-[44px] inline-flex items-center px-4 py-2 bg-[#22c55e] hover:bg-[#16a34a] text-[#052e16] font-extrabold rounded-lg text-xs transition-colors">
                    + Post Bulk Requirement
                </a>
                <a href="{{ route('rfqs.create') }}" class="min-h-[44px] inline-flex items-center px-4 py-2 bg-white/15 hover:bg-white/25 text-white font-bold rounded-lg text-xs transition-colors">
                    Create RFQ
                </a>
                <a href="{{ route('rfqs.index') }}" class="min-h-[44px] inline-flex items-center px-4 py-2 bg-white/10 hover:bg-white/20 text-emerald-100 font-semibold rounded-lg text-xs transition-colors">
                    My RFQs
                </a>
                <a href="{{ route('orders.index') }}" class="min-h-[44px] inline-flex items-center px-4 py-2 bg-white/10 hover:bg-white/20 text-emerald-100 font-semibold rounded-lg text-xs transition-colors">
                    Purchase Orders
                </a>
            </div>
            @endauth
        </section>

        {{-- MARKETPLACE SECTION TABS --}}
        <nav aria-label="Marketplace sections" class="flex items-center gap-2 border-b border-[#d4e4d0] pb-3 overflow-x-auto">
            <a href="{{ route('buyer.marketplace', ['tab' => 'produce']) }}"
               @if($currentTab === 'produce') aria-current="page" @endif
               class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs sm:text-sm font-bold whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-[#15803d] {{ $currentTab === 'produce' ? 'bg-[#14532d] text-white' : 'bg-white text-slate-700 hover:bg-[#eaf4e8] border border-[#d4e4d0]' }}">
                <x-icon name="crop" class="w-4 h-4" />
                <span>Farm Produce Lots</span>
                <span class="px-2 py-0.5 rounded text-xs tabular-nums {{ $currentTab === 'produce' ? 'bg-white/20 text-white' : 'bg-[#fafcf7] text-slate-600' }}">{{ $stats['available_lots_count'] }}</span>
            </a>

            <a href="{{ route('buyer.marketplace', ['tab' => 'inputs']) }}"
               @if($currentTab === 'inputs') aria-current="page" @endif
               class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs sm:text-sm font-bold whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-[#15803d] {{ $currentTab === 'inputs' ? 'bg-[#14532d] text-white' : 'bg-white text-slate-700 hover:bg-[#eaf4e8] border border-[#d4e4d0]' }}">
                <x-icon name="flask" class="w-4 h-4" />
                <span>Agricultural Inputs</span>
                <span class="px-2 py-0.5 rounded text-xs tabular-nums {{ $currentTab === 'inputs' ? 'bg-white/20 text-white' : 'bg-[#fafcf7] text-slate-600' }}">{{ $stats['supplier_products_count'] }}</span>
            </a>

            <a href="{{ route('buyer.marketplace', ['tab' => 'fpo']) }}"
               @if($currentTab === 'fpo') aria-current="page" @endif
               class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs sm:text-sm font-bold whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-[#15803d] {{ $currentTab === 'fpo' ? 'bg-[#14532d] text-white' : 'bg-white text-slate-700 hover:bg-[#eaf4e8] border border-[#d4e4d0]' }}">
                <x-icon name="building" class="w-4 h-4" />
                <span>FPO Collective Pools</span>
                <span class="px-2 py-0.5 rounded text-xs tabular-nums {{ $currentTab === 'fpo' ? 'bg-white/20 text-white' : 'bg-[#fafcf7] text-slate-600' }}">{{ $stats['fpo_bulk_lots_count'] }}</span>
            </a>
        </nav>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">

            {{-- SIDEBAR FILTERS (COLLAPSIBLE ON MOBILE) --}}
            <aside class="lg:col-span-3 space-y-5">
                <details class="bg-white rounded-xl border border-[#d4e4d0] overflow-hidden" open>
                    <summary class="px-5 py-3.5 cursor-pointer flex items-center justify-between text-xs font-extrabold uppercase tracking-wider text-[#14532d] bg-[#fafcf7] border-b border-[#d4e4d0]">
                        <span class="inline-flex items-center gap-1.5">
                            <x-icon name="search" class="w-4 h-4" />
                            <span>Search &amp; Filter</span>
                        </span>
                        <a href="{{ route('buyer.marketplace', ['tab' => $currentTab]) }}" class="text-[#15803d] hover:underline font-bold normal-case">Reset</a>
                    </summary>

                    <form action="{{ route('buyer.marketplace') }}" method="GET" class="p-5 space-y-4">
                        <input type="hidden" name="tab" value="{{ $currentTab }}">

                        <div>
                            <label for="search" class="block text-xs font-bold text-slate-700 mb-1">Keywords</label>
                            <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="Name, ref, variety, brand..." class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg py-2 px-3 text-xs text-slate-900 focus:ring-2 focus:ring-[#15803d] focus:bg-white">
                        </div>

                        @if($currentTab === 'produce' || $currentTab === 'fpo')
                            <div>
                                <label for="crop" class="block text-xs font-bold text-slate-700 mb-1">Crop Commodity</label>
                                <select name="crop" id="crop" class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg py-2 px-3 text-xs text-slate-900 focus:ring-2 focus:ring-[#15803d] focus:bg-white">
                                    <option value="">All Crops</option>
                                    @foreach($crops as $c)
                                        <option value="{{ $c->slug }}" {{ request('crop') === $c->slug ? 'selected' : '' }}>{{ $c->en_name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            @if($currentTab === 'produce')
                                <div>
                                    <label for="grade" class="block text-xs font-bold text-slate-700 mb-1">Grade</label>
                                    <select name="grade" id="grade" class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg py-2 px-3 text-xs text-slate-900 focus:ring-2 focus:ring-[#15803d] focus:bg-white">
                                        <option value="">All Grades</option>
                                        <option value="Good" {{ request('grade') === 'Good' ? 'selected' : '' }}>Good (Grade A)</option>
                                        <option value="Intermediate" {{ request('grade') === 'Intermediate' ? 'selected' : '' }}>Intermediate (Grade B)</option>
                                    </select>
                                </div>
                            @endif

                            <div>
                                <label for="district" class="block text-xs font-bold text-slate-700 mb-1">District</label>
                                <select name="district" id="district" class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg py-2 px-3 text-xs text-slate-900 focus:ring-2 focus:ring-[#15803d] focus:bg-white">
                                    <option value="">All Gujarat Districts</option>
                                    @foreach($districts as $d)
                                        <option value="{{ $d }}" {{ request('district') === $d ? 'selected' : '' }}>{{ $d }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <fieldset>
                                <legend class="block text-xs font-bold text-slate-700 mb-1">Price Range (₹/kg)</legend>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label for="price_min" class="sr-only">Minimum price per kg</label>
                                        <input id="price_min" type="number" name="price_min" value="{{ request('price_min') }}" placeholder="Min ₹" min="0" step="0.5" class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg py-1.5 px-2.5 text-xs tabular-nums focus:ring-2 focus:ring-[#15803d]">
                                    </div>
                                    <div>
                                        <label for="price_max" class="sr-only">Maximum price per kg</label>
                                        <input id="price_max" type="number" name="price_max" value="{{ request('price_max') }}" placeholder="Max ₹" min="0" step="0.5" class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg py-1.5 px-2.5 text-xs tabular-nums focus:ring-2 focus:ring-[#15803d]">
                                    </div>
                                </div>
                            </fieldset>

                            <div>
                                <label for="min_quantity" class="block text-xs font-bold text-slate-700 mb-1">Min Available Qty (kg)</label>
                                <input type="number" name="min_quantity" id="min_quantity" value="{{ request('min_quantity') }}" placeholder="e.g. 500" min="0" step="50" class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg py-1.5 px-2.5 text-xs tabular-nums focus:ring-2 focus:ring-[#15803d]">
                            </div>

                            @if($currentTab === 'produce')
                                <fieldset class="space-y-1.5">
                                    <legend class="block text-xs font-bold text-slate-700">Harvest Window</legend>
                                    <div>
                                        <label for="harvest_after" class="text-[10px] text-slate-500 block">From</label>
                                        <input id="harvest_after" type="date" name="harvest_after" value="{{ request('harvest_after') }}" class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg py-1 px-2 text-xs focus:ring-2 focus:ring-[#15803d]">
                                    </div>
                                    <div>
                                        <label for="harvest_before" class="text-[10px] text-slate-500 block">To</label>
                                        <input id="harvest_before" type="date" name="harvest_before" value="{{ request('harvest_before') }}" class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg py-1 px-2 text-xs focus:ring-2 focus:ring-[#15803d]">
                                    </div>
                                </fieldset>

                                <div>
                                    <label for="seller_type" class="block text-xs font-bold text-slate-700 mb-1">Seller Channel</label>
                                    <select name="seller_type" id="seller_type" class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg py-2 px-3 text-xs focus:ring-2 focus:ring-[#15803d]">
                                        <option value="">All Channels</option>
                                        <option value="farmer" {{ request('seller_type') === 'farmer' ? 'selected' : '' }}>Direct Farmers Only</option>
                                        <option value="fpo" {{ request('seller_type') === 'fpo' ? 'selected' : '' }}>FPO Collectives</option>
                                    </select>
                                </div>
                            @endif
                        @elseif($currentTab === 'inputs')
                            <div>
                                <label for="category" class="block text-xs font-bold text-slate-700 mb-1">Category</label>
                                <select name="category" id="category" class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg py-2 px-3 text-xs focus:ring-2 focus:ring-[#15803d]">
                                    <option value="">All Categories</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->slug }}" {{ request('category') === $cat->slug ? 'selected' : '' }}>{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="manufacturer_id" class="block text-xs font-bold text-slate-700 mb-1">Manufacturer</label>
                                <select name="manufacturer_id" id="manufacturer_id" class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg py-2 px-3 text-xs focus:ring-2 focus:ring-[#15803d]">
                                    <option value="">All Brands</option>
                                    @foreach($manufacturers as $mfg)
                                        <option value="{{ $mfg->id }}" {{ (string)request('manufacturer_id') === (string)$mfg->id ? 'selected' : '' }}>{{ $mfg->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <fieldset>
                                <legend class="block text-xs font-bold text-slate-700 mb-1">Price Range (₹)</legend>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label for="input_price_min" class="sr-only">Minimum price</label>
                                        <input id="input_price_min" type="number" name="price_min" value="{{ request('price_min') }}" placeholder="Min ₹" min="0" class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg py-1.5 px-2.5 text-xs tabular-nums focus:ring-2 focus:ring-[#15803d]">
                                    </div>
                                    <div>
                                        <label for="input_price_max" class="sr-only">Maximum price</label>
                                        <input id="input_price_max" type="number" name="price_max" value="{{ request('price_max') }}" placeholder="Max ₹" min="0" class="w-full bg-[#fafcf7] border border-slate-300 rounded-lg py-1.5 px-2.5 text-xs tabular-nums focus:ring-2 focus:ring-[#15803d]">
                                    </div>
                                </div>
                            </fieldset>
                        @endif

                        <button type="submit" class="w-full min-h-[42px] py-2 bg-[#14532d] hover:bg-[#0d3b20] text-white font-bold rounded-lg text-xs transition-colors cursor-pointer">
                            Apply Filters
                        </button>
                    </form>
                </details>

                @auth
                <div class="bg-white border border-[#d4e4d0] rounded-xl p-5 text-xs text-slate-700 space-y-2">
                    <h2 class="font-extrabold text-[#0c365b] flex items-center gap-1.5">
                        <x-icon name="file-text" class="w-4 h-4 text-[#15803d]" />
                        <span>Bulk Requirements</span>
                    </h2>
                    <p class="text-slate-600 leading-relaxed">
                        Need large volumes or custom specifications? Post a requirement and collect quotations.
                    </p>
                    <a href="{{ route('buyer.requirements.create') }}" class="inline-block font-bold text-[#14532d] hover:underline">
                        + New Requirement
                    </a>
                </div>
                @endauth
            </aside>

            {{-- MAIN CONTENT (DISTINCT LAYOUT PER TAB) --}}
            <main class="lg:col-span-9">

                {{-- TAB 1: FARM PRODUCE LOTS (2-COL SPEC CARDS) --}}
                @if($currentTab === 'produce')
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        @forelse($lots as $lot)
                            <article class="bg-white rounded-xl border border-[#d4e4d0] overflow-hidden flex flex-col justify-between">
                                <div class="grid grid-cols-1 sm:grid-cols-12">
                                    <div class="sm:col-span-5 relative bg-stone-100 min-h-[160px]">
                                        @if($lot->primaryImage)
                                            <img src="{{ asset($lot->primaryImage->image_path) }}" alt="{{ $lot->variety }}" width="400" height="300" loading="lazy" decoding="async" class="w-full h-full object-cover">
                                        @else
                                            <div class="w-full h-full flex items-center justify-center text-[#15803d] bg-[#eaf4e8]/60">
                                                <x-icon :name="$lot->crop->icon ?? 'crop'" class="w-10 h-10" />
                                            </div>
                                        @endif
                                        @if($lot->approved_grade)
                                            <span class="absolute top-2.5 left-2.5 px-2 py-0.5 rounded text-[11px] font-bold {{ $lot->getGradeBadgeClass() }}">
                                                Grade {{ $lot->approved_grade }}
                                            </span>
                                        @endif
                                    </div>

                                    <div class="sm:col-span-7 p-4 flex flex-col justify-between gap-3">
                                        <div>
                                            <div class="text-[11px] text-slate-500 mb-0.5">
                                                {{ $lot->crop->en_name ?? ucfirst($lot->crop_slug) }} · <span class="capitalize">{{ $lot->farming_method }}</span>
                                            </div>
                                            <h2 class="text-base font-extrabold text-[#0c365b] leading-snug">{{ $lot->variety }}</h2>
                                            <p class="text-xs text-slate-500 mt-0.5">{{ $lot->district }} · Pin {{ $lot->pincode }}</p>
                                        </div>

                                        <dl class="grid grid-cols-2 gap-2 text-xs border-t border-slate-100 pt-2.5">
                                            <div>
                                                <dt class="text-[10px] text-slate-500">Available</dt>
                                                <dd class="font-bold text-slate-900 tabular-nums">{{ number_format((float)$lot->available_quantity_kg, 1) }} kg</dd>
                                            </div>
                                            <div>
                                                <dt class="text-[10px] text-slate-500">Buyer Rate</dt>
                                                <dd class="font-extrabold text-[#14532d] tabular-nums">
                                                    @if((float) $lot->buyer_sale_price_per_kg > 0)
                                                        ₹{{ number_format((float) $lot->buyer_sale_price_per_kg, 2) }}/kg
                                                    @else
                                                        Quote required
                                                    @endif
                                                </dd>
                                            </div>
                                        </dl>
                                    </div>
                                </div>

                                <div class="px-4 py-3 bg-[#fafcf7] border-t border-[#d4e4d0] flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <span class="font-mono text-[11px] text-slate-500 tabular-nums">{{ $lot->lot_number }} · Harvest {{ $lot->harvest_date?->format('M d') ?? 'N/A' }}</span>
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('rfqs.create', ['produce_lot_id' => $lot->id]) }}" class="min-h-[36px] inline-flex items-center px-3 rounded-lg bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold">
                                            RFQ
                                        </a>
                                        <a href="{{ route('buyer.lot.show', $lot->id) }}" class="min-h-[36px] inline-flex items-center px-3.5 rounded-lg bg-[#14532d] hover:bg-[#0d3b20] text-white font-bold">
                                            Inspect &amp; Order
                                        </a>
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="col-span-full bg-white rounded-xl p-10 text-center text-slate-500 border border-[#d4e4d0]">
                                <x-icon name="shopping-cart" class="w-8 h-8 mx-auto mb-2 text-slate-500" />
                                <h2 class="text-base font-bold text-slate-800">No Produce Lots Found</h2>
                                <p class="text-xs text-slate-500 mt-1">No available produce matches these criteria. Try adjusting your filters.</p>
                            </div>
                        @endforelse
                    </div>

                    @if($lots->hasPages())
                        <div class="mt-6">{{ $lots->links() }}</div>
                    @endif

                {{-- TAB 2: AGRICULTURAL INPUTS (HORIZONTAL LEDGER ROWS) --}}
                @elseif($currentTab === 'inputs')
                    <div class="bg-white rounded-xl border border-[#d4e4d0] divide-y divide-[#d4e4d0] overflow-hidden">
                        @forelse($products as $product)
                            <article class="p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-12 gap-4 items-center">
                                <div class="sm:col-span-2 aspect-4/3 bg-stone-100 rounded-lg overflow-hidden">
                                    @if($product->image_url)
                                        <img src="{{ asset($product->image_url) }}" alt="{{ $product->name }}" width="240" height="180" loading="lazy" decoding="async" class="w-full h-full object-cover">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-[#15803d] bg-[#eaf4e8]/60">
                                            <x-icon name="flask" class="w-6 h-6" />
                                        </div>
                                    @endif
                                </div>

                                <div class="sm:col-span-6 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2 text-[11px]">
                                        <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-800 border border-blue-200 font-bold">{{ $product->category?->name ?? 'Agri Input' }}</span>
                                        @if($product->brand_name)<span class="text-slate-600 font-semibold">{{ $product->brand_name }}</span>@endif
                                    </div>
                                    <h2 class="text-base font-extrabold text-[#0c365b]">{{ $product->name }}</h2>
                                    <p class="text-xs text-slate-600 line-clamp-2">{{ $product->description }}</p>
                                    <p class="text-[11px] text-slate-500">
                                        Supplier: <strong class="text-slate-700">{{ $product->supplierOrganization?->name ?? 'Not specified' }}</strong>
                                        · MOQ <span class="tabular-nums">{{ number_format((float)$product->min_order_quantity) }} {{ $product->unit }}</span>
                                    </p>
                                </div>

                                <div class="sm:col-span-4 flex flex-row sm:flex-col items-center sm:items-end justify-between gap-2">
                                    <div class="sm:text-right">
                                        <div class="text-lg font-extrabold text-[#14532d] tabular-nums">₹{{ number_format((float)$product->unit_price, 2) }}<span class="text-xs font-normal text-slate-500">/{{ $product->unit }}</span></div>
                                        <div class="text-[11px] text-slate-500 tabular-nums">Stock: {{ number_format((float)$product->stock_quantity, 1) }} {{ $product->unit }}</div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('rfqs.create', ['product_id' => $product->id]) }}" class="min-h-[36px] inline-flex items-center px-3 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs font-semibold">
                                            RFQ
                                        </a>
                                        <a href="{{ route('products.show', $product->slug) }}" class="min-h-[36px] inline-flex items-center px-3.5 rounded-lg bg-[#14532d] hover:bg-[#0d3b20] text-white text-xs font-bold">
                                            View
                                        </a>
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="p-10 text-center text-slate-500">
                                <x-icon name="flask" class="w-8 h-8 mx-auto mb-2 text-slate-500" />
                                <h2 class="text-base font-bold text-slate-800">No Supplier Products Found</h2>
                                <p class="text-xs text-slate-500 mt-1">No available agricultural inputs match your criteria.</p>
                            </div>
                        @endforelse
                    </div>

                    @if($products->hasPages())
                        <div class="mt-6">{{ $products->links() }}</div>
                    @endif

                {{-- TAB 3: FPO COLLECTIVE BULK POOLS (FULL-WIDTH STRIPS) --}}
                @elseif($currentTab === 'fpo')
                    <div class="space-y-4">
                        @forelse($collectiveListings as $cl)
                            <article class="bg-white rounded-xl border border-[#d4e4d0] p-5 sm:p-6 grid grid-cols-1 md:grid-cols-12 gap-5 items-center">
                                <div class="md:col-span-6 space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-2 text-[11px]">
                                        <span class="px-2 py-0.5 rounded bg-[#eaf4e8] text-[#14532d] border border-[#b6d1b0] font-bold">FPO Collective Pool</span>
                                        <span class="font-mono text-slate-500">#{{ $cl->listing_number }}</span>
                                    </div>
                                    <h2 class="text-lg font-extrabold text-[#0c365b]">{{ $cl->title }}</h2>
                                    <p class="text-xs text-slate-600">{{ $cl->crop?->en_name }} ({{ $cl->variety }}) · {{ $cl->district }} · Pin {{ $cl->pincode }}</p>
                                    <p class="text-xs text-slate-500">Aggregator: <strong class="text-slate-700">{{ $cl->fpoOrganization?->name ?? 'Not specified' }}</strong> · Harvest: {{ $cl->harvest_period ?: 'Current' }}</p>
                                </div>

                                <dl class="md:col-span-3 grid grid-cols-2 md:grid-cols-1 gap-2 text-xs md:border-x border-[#d4e4d0] md:px-4">
                                    <div>
                                        <dt class="text-[10px] text-slate-500">Bulk Volume</dt>
                                        <dd class="text-base font-extrabold text-[#14532d] tabular-nums">{{ number_format((float)$cl->available_quantity_kg, 1) }} kg</dd>
                                    </div>
                                    <div>
                                        <dt class="text-[10px] text-slate-500">Grade</dt>
                                        <dd class="font-bold text-slate-800">{{ $cl->approved_grade ?: 'Pending' }}</dd>
                                    </div>
                                </dl>

                                <div class="md:col-span-3 flex md:justify-end">
                                    <a href="{{ route('rfqs.create', ['collective_listing_id' => $cl->id]) }}" class="min-h-[42px] inline-flex items-center justify-center px-4 py-2 bg-[#14532d] hover:bg-[#0d3b20] text-white rounded-lg text-xs font-bold whitespace-nowrap">
                                        Request Bulk RFQ
                                    </a>
                                </div>
                            </article>
                        @empty
                            <div class="bg-white rounded-xl p-10 text-center text-slate-500 border border-[#d4e4d0]">
                                <x-icon name="building" class="w-8 h-8 mx-auto mb-2 text-slate-500" />
                                <h2 class="text-base font-bold text-slate-800">No FPO Collective Lots Found</h2>
                                <p class="text-xs text-slate-500 mt-1">No collective bulk pools match your criteria.</p>
                            </div>
                        @endforelse
                    </div>

                    @if($collectiveListings->hasPages())
                        <div class="mt-6">{{ $collectiveListings->links() }}</div>
                    @endif
                @endif

            </main>
        </div>
    </div>
</div>
@endsection
