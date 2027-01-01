<?php

namespace App\Http\Controllers;

use App\Models\Distributor;
use App\Models\FarmerCartItem;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\GstService;
use App\Services\Rating\ReputationCalculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FarmerShopController extends Controller
{
    /**
     * Resolve active farmer user with demo fallback.
     */
    protected function getActiveFarmer(): User
    {
        $user = Auth::user();
        if ($user) {
            if (! $user->isFarmer() && ! $user->isAdmin()) {
                abort(403, 'Farmer account required.');
            }

            return $user;
        }

        if (app()->isProduction() || config('app.env') === 'production' || ! config('app.demo_mode', false)) {
            abort(401, 'Authentication required.');
        }

        return User::firstOrCreate(
            ['email' => 'suresh.patel@demo.nxtperson.farm'],
            [
                'name' => 'Suresh Patel',
                'phone' => '9876543210',
                'role' => 'farmer',
                'status' => 'active',
                'district' => 'Rajkot',
                'state' => 'Gujarat',
                'pincode' => '360311',
                'password' => bcrypt('demo1234'),
            ]
        );
    }

    /**
     * Agri Shop Homepage.
     */
    public function index(Request $request): View
    {
        $user = $this->getActiveFarmer();
        $profile = $user->farmerProfile;
        $myCrops = $profile->crops_cultivated ?? ['cotton', 'chilli', 'groundnut'];

        $categories = ProductCategory::all();

        // Product query with search and category filtering
        $productQuery = Product::where('is_active', true)
            ->with(['manufacturer', 'supplierOrganization']);

        if ($request->filled('category') && $request->query('category') !== 'all') {
            $productQuery->where('category_slug', $request->query('category'));
        }

        if ($request->filled('q')) {
            $term = '%'.$request->query('q').'%';
            $productQuery->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('brand_name', 'like', $term)
                    ->orWhere('active_ingredient', 'like', $term);
            });
        }

        $products = $productQuery->orderBy('is_featured', 'desc')->paginate(12)->withQueryString();

        // Recommended Products matching farmer's crops
        $recommendedProducts = Product::where('is_active', true)
            ->where(function ($q) use ($myCrops) {
                foreach ($myCrops as $cropSlug) {
                    $q->orWhereJsonContains('target_crops', $cropSlug);
                }
            })
            ->take(4)
            ->get();

        // Featured Products
        $featuredProducts = Product::where('is_active', true)
            ->where('is_featured', true)
            ->take(4)
            ->get();

        // Local Agricultural Stores (Distributors)
        $stores = Distributor::where('is_active', true)
            ->withCount('products')
            ->get();

        return view('farmer.shop', compact(
            'user',
            'categories',
            'products',
            'recommendedProducts',
            'featuredProducts',
            'stores',
            'myCrops'
        ));
    }

    /**
     * Product details view.
     */
    public function product(Product $product): View
    {
        $product->load(['manufacturer', 'supplierOrganization', 'distributors']);

        $relatedProducts = Product::where('is_active', true)
            ->where('id', '!=', $product->id)
            ->where('category_slug', $product->category_slug)
            ->take(4)
            ->get();

        $reputationService = app(ReputationCalculationService::class);
        $productReputation = $reputationService->getReputation(Product::class, $product->id);

        return view('farmer.product-detail', compact('product', 'relatedProducts', 'productReputation'));
    }

    /**
     * Local Store details view.
     */
    public function store(Distributor $distributor): View
    {
        $distributor->load(['products' => function ($q) {
            $q->where('is_active', true);
        }]);

        $reputationService = app(ReputationCalculationService::class);
        // Distributor / local store reputation
        $storeReputation = $reputationService->getReputation(Distributor::class, $distributor->id);

        return view('farmer.store-detail', compact('distributor', 'storeReputation'));
    }

    /**
     * Display farmer cart.
     */
    public function cart(): View
    {
        $user = $this->getActiveFarmer();
        $cartItems = FarmerCartItem::with('product.supplierOrganization')
            ->where('user_id', $user->id)
            ->get();

        $hasUnpricedItems = $cartItems->contains(fn ($item) => ! $item->product || ! $item->product->hasAuthoritativePrice());
        $requiresReconfirmation = $cartItems->contains(fn ($item) => $item->requiresReconfirmation());
        $confirmationToken = FarmerCartItem::computeCartConfirmationToken($cartItems);
        $lineTotals = $cartItems->mapWithKeys(fn ($item) => [$item->id => $item->product ? $this->lineTotals($item, $item->product, $user) : null]);
        $subtotalPaise = $lineTotals->sum('subtotal_paise');
        $taxPaise = $lineTotals->sum('tax_paise');

        return view('farmer.cart', compact('user', 'cartItems', 'lineTotals', 'subtotalPaise', 'taxPaise', 'hasUnpricedItems', 'requiresReconfirmation', 'confirmationToken'));
    }

    /**
     * Authoritative totals for one cart line in integer paise. The cart page and checkout both use this.
     *
     * @return array{unit_paise: int, subtotal_paise: int, tax_paise: int, hsn: string, rate_bps: int, supply_type: ?string}|null
     */
    private function lineTotals(FarmerCartItem $item, Product $product, User $buyer): ?array
    {
        $gst = app(GstService::class);
        $unitPaise = $product->unitPricePaise();
        $classification = $gst->classify($product);
        if ($unitPaise === null || $classification === null) {
            return null;
        }

        $subtotalPaise = $unitPaise * $item->quantity;
        $supplyType = $gst->supplyType($product->supplierOrganization?->state, $buyer->state ?? $buyer->farmerProfile?->state);

        return [
            'unit_paise' => $unitPaise,
            'subtotal_paise' => $subtotalPaise,
            'tax_paise' => $gst->taxPaise($subtotalPaise, $classification['rate_bps'], $supplyType),
            'hsn' => $classification['hsn'],
            'rate_bps' => $classification['rate_bps'],
            'supply_type' => $supplyType,
        ];
    }

    /**
     * Add product to cart.
     */
    public function addToCart(Request $request, Product $product): RedirectResponse
    {
        $user = $this->getActiveFarmer();


        if (! $product->is_active) {
            return back()->withErrors([
                'cart' => __('messages.farmer_app.product_inactive_cart', ['product' => $product->name]),
            ]);
        }

        if (! $product->hasAuthoritativePrice()) {
            return back()->withErrors([
                'cart' => __('messages.farmer_app.price_unavailable_cart', ['product' => $product->name]),
            ]);
        }

        if (! $product->is_available || (float) $product->stock_quantity <= 0) {
            return back()->with('warning', "{$product->name} is currently out of stock.");
        }

        $cartItem = FarmerCartItem::where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->first();

        // Quick-add buttons send no quantity: start at the supplier's minimum, then add one at a time.
        $cartQuantity = $cartItem ? (int) $cartItem->quantity : 0;
        $minimum = $product->minimumOrderUnits();
        $quantity = $request->filled('quantity')
            ? max(1, (int) $request->input('quantity'))
            : max(1, $minimum - $cartQuantity);

        $totalRequested = $quantity + $cartQuantity;
        if ($totalRequested < $minimum) {
            return back()->withErrors([
                'cart' => __('messages.farmer_app.minimum_order_quantity', ['product' => $product->name, 'minimum' => $minimum]),
            ]);
        }

        if ($totalRequested > (float) $product->stock_quantity) {
            return back()->with('warning', "Only {$product->stock_quantity} unit(s) of {$product->name} are available in stock.");
        }

        if ($cartItem) {
            $cartItem->increment('quantity', $quantity);
        } else {
            FarmerCartItem::create([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'quantity' => $quantity,
                'unit_price_snapshot_paise' => $product->unitPricePaise(),
                'price_snapshotted_at' => now(),
            ]);
        }

        return back()->with('success', "{$product->name} added to your Agri Cart!");
    }

    /**
     * Update quantity of a cart item.
     */
    public function updateCart(Request $request, FarmerCartItem $item): RedirectResponse
    {
        $user = $this->getActiveFarmer();
        if ($item->user_id !== $user->id) {
            abort(403);
        }

        $validated = $request->validate([
            'quantity' => 'required|integer|min:1|max:'.max(100, $item->product?->minimumOrderUnits() ?? 1),
        ]);

        $minimum = $item->product?->minimumOrderUnits() ?? 1;
        if ($validated['quantity'] < $minimum) {
            return back()->withErrors([
                'cart' => __('messages.farmer_app.minimum_order_quantity', ['product' => $item->product->name, 'minimum' => $minimum]),
            ]);
        }

        $item->quantity = $validated['quantity'];
        $item->save();

        return back()->with('success', 'Cart quantity updated.');
    }

    /**
     * Remove item from cart.
     */
    public function removeFromCart(FarmerCartItem $item): RedirectResponse
    {
        $user = $this->getActiveFarmer();
        if ($item->user_id !== $user->id) {
            abort(403);
        }

        $item->delete();

        return back()->with('success', 'Item removed from cart.');
    }

    /**
     * Database-backed order checkout.
     */
    public function checkout(Request $request): RedirectResponse
    {
        $user = $this->getActiveFarmer();

        $validated = $request->validate([
            'delivery_address' => 'required|string|max:500',
            'payment_method' => 'required|string|in:cash_on_delivery,dealer_pickup',
        ]);

        app(GstService::class)->assertTransactionsAllowed('cart');

        try {
            $createdOrders = \App\Support\SqliteSerializedWrite::run(function () use ($user, $validated, $request): array {
                $cartItems = FarmerCartItem::with('product')->where('user_id', $user->id)->get();
                if ($cartItems->isEmpty()) {
                    return [];
                }

                $lockedItems = [];
                $errors = [];
                $unpricedNames = [];
                $reconfirmNames = [];

                foreach ($cartItems as $item) {
                    $lockedProduct = Product::where('id', $item->product_id)->lockForUpdate()->first();

                    if (! $lockedProduct) {
                        $errors[] = __('messages.farmer_app.missing_product_cart');

                        continue;
                    }

                    if (! $lockedProduct->is_active) {
                        $errors[] = __('messages.farmer_app.checkout_product_inactive', ['product' => $lockedProduct->name]);

                        continue;
                    }

                    if (! $lockedProduct->hasAuthoritativePrice()) {
                        $unpricedNames[] = $lockedProduct->name;

                        continue;
                    }

                    $item->setRelation('product', $lockedProduct);
                    if ($item->requiresReconfirmation()) {
                        $reconfirmNames[] = $lockedProduct->name;
                    }

                    if (! $lockedProduct->is_available || (float) $lockedProduct->stock_quantity < $item->quantity) {
                        $errors[] = __('messages.farmer_app.checkout_insufficient_stock', ['product' => $lockedProduct->name]);

                        continue;
                    }

                    if ($item->quantity < $lockedProduct->minimumOrderUnits()) {
                        $errors[] = __('messages.farmer_app.minimum_order_quantity', [
                            'product' => $lockedProduct->name,
                            'minimum' => $lockedProduct->minimumOrderUnits(),
                        ]);

                        continue;
                    }

                    $supplierOrg = $lockedProduct->supplierOrganization;
                    if (! $supplierOrg) {
                        $errors[] = __('messages.farmer_app.supplier_missing_org', ['product' => $lockedProduct->name]);

                        continue;
                    }

                    $repCheck = $supplierOrg->resolveCheckoutRepresentative();
                    if (! $repCheck['ok'] || ! $repCheck['user']) {
                        $msgKey = match ($repCheck['reason']) {
                            'org_not_approved' => 'messages.farmer_app.supplier_not_approved',
                            'ambiguous_primary_rep' => 'messages.farmer_app.supplier_ambiguous_rep',
                            default => 'messages.farmer_app.supplier_ineligible_rep',
                        };
                        $errors[] = __($msgKey, ['product' => $lockedProduct->name]);

                        continue;
                    }

                    $sellerUserId = $repCheck['user']->id;

                    $totals = $this->lineTotals($item, $lockedProduct, $user);
                    if ($totals === null) {
                        $errors[] = __('messages.farmer_app.gst_unclassified', ['product' => $lockedProduct->name]);

                        continue;
                    }

                    $lockedItems[] = [
                        'totals' => $totals,
                        'item' => $item,
                        'product' => $lockedProduct,
                        'seller_user_id' => $sellerUserId,
                    ];
                }

                if (! empty($unpricedNames)) {
                    $errors[] = __('messages.farmer_app.checkout_blocked_unpriced', ['products' => implode(', ', $unpricedNames)]);
                }

                $expectedToken = FarmerCartItem::computeCartConfirmationToken($cartItems);
                $submittedToken = (string) $request->input('cart_confirmation_token', '');
                $accepted = $request->boolean('price_reconfirmation_accepted');

                if (! empty($reconfirmNames)) {
                    if (! $accepted || $submittedToken === '' || ! hash_equals($expectedToken, $submittedToken)) {
                        $errors[] = __('messages.farmer_app.checkout_reconfirmation_required', ['products' => implode(', ', $reconfirmNames)]);
                    }
                } elseif ($submittedToken !== '' && ! hash_equals($expectedToken, $submittedToken)) {
                    $errors[] = __('messages.farmer_app.checkout_cart_changed');
                }

                if (! empty($errors)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'cart' => $errors,
                    ]);
                }

                $orders = [];

                foreach ($lockedItems as $entry) {
                    $item = $entry['item'];
                    $lockedProduct = $entry['product'];
                    $sellerUserId = $entry['seller_user_id'];

                    $lockedProduct->stock_quantity = max(0, round((float) $lockedProduct->stock_quantity - (float) $item->quantity, 2));
                    if ($lockedProduct->stock_quantity <= 0) {
                        $lockedProduct->stock_quantity = 0;
                        $lockedProduct->is_available = false;
                    }
                    $lockedProduct->save();

                    $poNumber = 'PO-INPUT-'.date('Ymd').'-'.Str::upper(Str::random(8));

                    $totals = $entry['totals'];

                    PurchaseOrder::create([
                        'po_number' => $poNumber,
                        'buyer_id' => $user->id,
                        'seller_user_id' => $sellerUserId,
                        'seller_type' => 'supplier',
                        'supplier_organization_id' => $lockedProduct->supplier_organization_id,
                        'item_type' => 'product',
                        'product_id' => $lockedProduct->id,
                        'item_description' => $lockedProduct->name.($lockedProduct->brand_name ? " ({$lockedProduct->brand_name})" : ''),
                        'quantity' => $item->quantity,
                        'unit' => $lockedProduct->unit ?? 'Unit',
                        'unit_price' => GstService::formatPaise($totals['unit_paise']),
                        'subtotal' => GstService::formatPaise($totals['subtotal_paise']),
                        'tax_amount' => GstService::formatPaise($totals['tax_paise']),
                        'hsn_code' => $totals['hsn'],
                        'gst_rate_bps' => $totals['rate_bps'],
                        'gst_supply_type' => $totals['supply_type'],
                        'total_amount' => GstService::formatPaise($totals['subtotal_paise'] + $totals['tax_paise']),
                        'delivery_address' => $validated['delivery_address'],
                        'delivery_district' => $user->district ?? $user->farmerProfile?->district ?? 'Rajkot',
                        'status' => PurchaseOrder::STATUS_CONFIRMED,
                        'payment_status' => PurchaseOrder::PAYMENT_PENDING,
                        'payment_terms' => $validated['payment_method'] === 'dealer_pickup' ? 'Pay upon Dealer Store Pickup' : 'Cash on Farm-Gate Delivery (COD)',
                    ]);

                    $orders[] = $poNumber;
                }

                // Clear the cart atomically inside the serialized write
                FarmerCartItem::where('user_id', $user->id)->delete();

                return $orders;
            });

            if (empty($createdOrders)) {
                return redirect()->route('farmer.shop')->with('warning', 'Your cart is empty.');
            }

            $poList = implode(', ', $createdOrders);

            return redirect()->route('farmer.my-farm')
                ->with('success', "Order placed successfully! Purchase Order(s): {$poList}. Your local dealer has received your order request.");
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('FarmerShop checkout failed', ['user_id' => $user->id, 'error' => $e->getMessage()]);

            return back()->with('warning', 'Could not complete your order right now. Please verify product availability and try again.');
        }
    }
}
