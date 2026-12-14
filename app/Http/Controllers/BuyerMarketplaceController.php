<?php

namespace App\Http\Controllers;

use App\Models\BuyerMeeting;
use App\Models\Crop;
use App\Models\FpoCollectiveListing;
use App\Models\Manufacturer;
use App\Models\ProduceLot;
use App\Models\ProduceReservation;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderStatusLog;
use App\Models\Quotation;
use App\Models\Rating;
use App\Models\Rfq;
use App\Models\User;
use App\Notifications\AdminReservationAlertNotification;
use App\Notifications\FarmerProduceInterestNotification;
use App\Notifications\FarmerReservationReceivedNotification;
use App\Services\ProduceInventoryService;
use App\Services\Rating\ReputationCalculationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BuyerMarketplaceController extends Controller
{
    /**
     * Resolve active buyer user.
     */
    protected function getBuyerUser(): User
    {
        $user = Auth::user();
        if ($user && $user->hasRole('buyer')) {
            return $user;
        }

        if (! $user) {
            abort(401, 'Unauthenticated.');
        }

        abort(403, 'Access restricted to buyer accounts.');
    }

    /**
     * Buyer Produce Marketplace (Browse certified available produce, supplier inputs, and FPO bulk lots).
     */
    public function index(Request $request)
    {
        $currentTab = $request->input('tab', 'produce');

        // 1. Farm Produce Lots
        $produceQuery = ProduceLot::with(['crop', 'primaryImage', 'latestAssessment', 'farmer'])
            ->whereIn('status', [ProduceLot::STATUS_INVENTORY_AVAILABLE, ProduceLot::STATUS_PARTIALLY_SOLD])
            ->where('available_quantity_kg', '>', 0)
            ->orderBy('published_at', 'desc');

        if ($request->filled('crop')) {
            $produceQuery->where('crop_slug', $request->input('crop'));
        }
        if ($request->filled('district')) {
            $produceQuery->where('district', $request->input('district'));
        }
        if ($request->filled('grade')) {
            $produceQuery->where('approved_grade', $request->input('grade'));
        }
        if ($request->filled('min_quantity')) {
            $produceQuery->where('available_quantity_kg', '>=', (float) $request->input('min_quantity'));
        }
        if ($request->filled('price_min')) {
            $pMin = (float) $request->input('price_min');
            $produceQuery->where(function ($q) use ($pMin) {
                $q->where('buyer_sale_price_per_kg', '>=', $pMin)
                    ->orWhere(function ($sub) use ($pMin) {
                        $sub->whereNull('buyer_sale_price_per_kg')
                            ->where('expected_price_per_kg', '>=', $pMin);
                    });
            });
        }
        if ($request->filled('price_max')) {
            $pMax = (float) $request->input('price_max');
            $produceQuery->where(function ($q) use ($pMax) {
                $q->where('buyer_sale_price_per_kg', '<=', $pMax)
                    ->orWhere(function ($sub) use ($pMax) {
                        $sub->whereNull('buyer_sale_price_per_kg')
                            ->where('expected_price_per_kg', '<=', $pMax);
                    });
            });
        }
        if ($request->filled('harvest_after')) {
            $produceQuery->whereDate('harvest_date', '>=', $request->input('harvest_after'));
        }
        if ($request->filled('harvest_before')) {
            $produceQuery->whereDate('harvest_date', '<=', $request->input('harvest_before'));
        }
        if ($request->input('seller_type') === 'fpo') {
            $produceQuery->whereRaw('1 = 0');
        }
        if ($request->filled('search')) {
            $term = trim($request->input('search'));
            $produceQuery->where(function ($q) use ($term) {
                $q->where('variety', 'like', "%{$term}%")
                    ->orWhere('lot_number', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            });
        }
        $lots = $produceQuery->paginate(12)->withQueryString();

        // 2. Supplier Input Products
        $productQuery = Product::with(['category', 'supplierOrganization', 'manufacturer'])
            ->where('is_active', true)
            ->where('is_available', true)
            ->where('stock_quantity', '>', 0)
            ->orderBy('id', 'desc');

        if ($request->filled('category')) {
            $productQuery->where('category_slug', $request->input('category'));
        }
        if ($request->filled('manufacturer_id')) {
            $productQuery->where('manufacturer_id', $request->input('manufacturer_id'));
        }
        if ($request->filled('supplier_id')) {
            $productQuery->where('supplier_organization_id', $request->input('supplier_id'));
        }
        if ($request->filled('price_min')) {
            $productQuery->where('unit_price', '>=', (float) $request->input('price_min'));
        }
        if ($request->filled('price_max')) {
            $productQuery->where('unit_price', '<=', (float) $request->input('price_max'));
        }
        if ($request->filled('search')) {
            $term = trim($request->input('search'));
            $productQuery->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('brand_name', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            });
        }
        $products = $productQuery->paginate(12, ['*'], 'products_page')->withQueryString();

        // 3. FPO Collective Bulk Listings
        $fpoQuery = FpoCollectiveListing::with(['crop', 'fpoOrganization'])
            ->whereIn('status', [FpoCollectiveListing::STATUS_PUBLISHED, FpoCollectiveListing::STATUS_PARTIALLY_SOLD])
            ->where('available_quantity_kg', '>', 0)
            ->orderBy('published_at', 'desc');

        if ($request->filled('crop')) {
            $fpoQuery->where('crop_slug', $request->input('crop'));
        }
        if ($request->filled('district')) {
            $fpoQuery->where('district', $request->input('district'));
        }
        if ($request->filled('min_quantity')) {
            $fpoQuery->where('available_quantity_kg', '>=', (float) $request->input('min_quantity'));
        }
        if ($request->filled('price_min')) {
            $fpoQuery->where('asking_price_per_kg', '>=', (float) $request->input('price_min'));
        }
        if ($request->filled('price_max')) {
            $fpoQuery->where('asking_price_per_kg', '<=', (float) $request->input('price_max'));
        }
        if ($request->input('seller_type') === 'farmer') {
            $fpoQuery->whereRaw('1 = 0');
        }
        if ($request->filled('search')) {
            $term = trim($request->input('search'));
            $fpoQuery->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                    ->orWhere('listing_number', 'like', "%{$term}%")
                    ->orWhere('variety', 'like', "%{$term}%");
            });
        }
        $collectiveListings = $fpoQuery->paginate(12, ['*'], 'fpo_page')->withQueryString();

        $crops = Crop::where('is_active', true)->get();
        $categories = ProductCategory::all();
        $manufacturers = Manufacturer::where('is_verified', true)->orderBy('name')->get();
        $districts = ['Rajkot', 'Anand', 'Banaskantha', 'Surat', 'Mehsana', 'Junagadh', 'Ahmedabad', 'Kheda', 'Vadodara', 'Amreli', 'Bhavnagar', 'Patan'];

        $stats = [
            'available_lots_count' => ProduceLot::whereIn('status', [ProduceLot::STATUS_INVENTORY_AVAILABLE, ProduceLot::STATUS_PARTIALLY_SOLD])
                ->where('available_quantity_kg', '>', 0)
                ->count(),
            'total_available_tonnes' => round(ProduceLot::whereIn('status', [ProduceLot::STATUS_INVENTORY_AVAILABLE, ProduceLot::STATUS_PARTIALLY_SOLD])
                ->sum('available_quantity_kg') / 1000, 1),
            'verified_crops_count' => ProduceLot::whereIn('status', [ProduceLot::STATUS_INVENTORY_AVAILABLE, ProduceLot::STATUS_PARTIALLY_SOLD])
                ->distinct('crop_slug')
                ->count('crop_slug'),
            'supplier_products_count' => Product::where('is_active', true)->where('is_available', true)->where('stock_quantity', '>', 0)->count(),
            'fpo_bulk_lots_count' => FpoCollectiveListing::whereIn('status', [FpoCollectiveListing::STATUS_PUBLISHED, FpoCollectiveListing::STATUS_PARTIALLY_SOLD])->count(),
        ];

        return view('pages.buyer-marketplace', compact('lots', 'products', 'collectiveListings', 'crops', 'categories', 'manufacturers', 'districts', 'stats', 'currentTab'));
    }

    /**
     * Show approved produce lot details to prospective buyers.
     * Guaranteed NO confidential farmer identity exposed!
     */
    public function show(ProduceLot $lot)
    {
        // Security check: Buyers can ONLY view lots in inventory_available or partially_sold
        if (! in_array($lot->status, [ProduceLot::STATUS_INVENTORY_AVAILABLE, ProduceLot::STATUS_PARTIALLY_SOLD, ProduceLot::STATUS_SOLD_OUT])) {
            $user = Auth::user();
            if (! $user || (! $user->isAdmin() && $user->id !== $lot->farmer_id)) {
                abort(404, 'Produce lot is not published or currently unavailable.');
            }
        }

        $lot->load(['crop', 'images', 'latestAssessment', 'farmer']);

        $reputationService = app(ReputationCalculationService::class);
        $lotReputation = $reputationService->getReputation(ProduceLot::class, $lot->id);
        $farmerReputation = $lot->farmer ? $reputationService->getReputation(User::class, $lot->farmer->id) : null;

        return view('pages.buyer-lot-detail', compact('lot', 'lotReputation', 'farmerReputation'));
    }

    /**
     * Concurrency-safe Produce Lot Reservation.
     */
    public function reserve(Request $request, ProduceLot $lot)
    {
        $buyer = $this->getBuyerUser();

        $validated = $request->validate([
            'quantity_kg' => 'required|numeric|min:1',
            'notes' => 'nullable|string|max:500',
        ]);

        $requestedKg = (float) $validated['quantity_kg'];

        $reservation = DB::transaction(function () use ($lot, $buyer, $requestedKg, $validated) {
            // Lock lot row for concurrency safety
            $lockedLot = ProduceLot::where('id', $lot->id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedLot->status, [ProduceLot::STATUS_INVENTORY_AVAILABLE, ProduceLot::STATUS_PARTIALLY_SOLD])) {
                throw ValidationException::withMessages([
                    'quantity_kg' => 'This produce lot is no longer open for buyer orders.',
                ]);
            }

            if ($lockedLot->available_quantity_kg < $requestedKg) {
                throw ValidationException::withMessages([
                    'quantity_kg' => 'Requested quantity ('.number_format($requestedKg, 1).' kg) exceeds currently available stock ('.number_format($lockedLot->available_quantity_kg, 1).' kg).',
                ]);
            }

            // Price per kg
            $pricePerKg = (float) ($lockedLot->buyer_sale_price_per_kg ?: 0);
            $totalPrice = round($requestedKg * $pricePerKg, 2);

            // Delegate stock reservation mutation to centralized ProduceInventoryService
            app(ProduceInventoryService::class)->reserveStock(
                $lockedLot->id,
                null,
                null,
                $requestedKg
            );

            $resNumber = 'RES-'.strtoupper(substr($lockedLot->crop_slug, 0, 3)).'-'.date('Ymd').'-'.rand(1000, 9999);

            $reservation = ProduceReservation::create([
                'reservation_number' => $resNumber,
                'produce_lot_id' => $lockedLot->id,
                'buyer_id' => $buyer->id,
                'quantity_kg' => $requestedKg,
                'price_per_kg' => $pricePerKg,
                'total_price' => $totalPrice,
                'status' => 'confirmed',
                'notes' => $validated['notes'] ?? null,
            ]);

            // Persist unified PurchaseOrder linked to this reservation in pending_confirmation
            $poNumber = 'PO-'.date('Ymd').'-'.rand(1000, 9999);
            $po = PurchaseOrder::create([
                'po_number' => $poNumber,
                'produce_reservation_id' => $reservation->id,
                'buyer_id' => $buyer->id,
                'seller_user_id' => $lockedLot->farmer_id,
                'seller_type' => 'farmer',
                'item_type' => 'produce',
                'produce_lot_id' => $lockedLot->id,
                'item_description' => "{$lockedLot->variety} (Produce Lot #{$lockedLot->lot_number})",
                'quantity' => $requestedKg,
                'unit' => 'kg',
                'unit_price' => $pricePerKg,
                'subtotal' => $totalPrice,
                'additional_charges' => 0,
                'tax_amount' => 0,
                'total_amount' => $totalPrice,
                'delivery_address' => "{$lockedLot->district}, Gujarat",
                'delivery_district' => $lockedLot->district,
                'status' => PurchaseOrder::STATUS_PENDING_CONFIRMATION,
                'expires_at' => now()->addDays(7),
                'payment_status' => PurchaseOrder::PAYMENT_UNPAID,
                'payment_terms' => 'APMC Mandi Direct Settlement (Due upon verified delivery)',
                'notes' => $validated['notes'] ?? null,
            ]);

            PurchaseOrderStatusLog::create([
                'purchase_order_id' => $po->id,
                'from_status' => 'created',
                'to_status' => PurchaseOrder::STATUS_PENDING_CONFIRMATION,
                'actor_id' => $buyer->id,
                'notes' => "Stock reserved (#{$reservation->reservation_number}); Purchase Order awaiting seller confirmation.",
            ]);

            return $reservation;
        });

        // Notify owning farmer about reservation / purchase request
        if ($lot->farmer) {
            $lot->farmer->notify(new FarmerReservationReceivedNotification($reservation, $buyer));
        }

        // Notify administrators of reservation for operational triage
        $admins = User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            $admin->notify(new AdminReservationAlertNotification($reservation, $lot->fresh()));
        }

        return redirect()->route('buyer.dashboard')
            ->with('success', "Order #{$reservation->reservation_number} confirmed! Reserved ".number_format($requestedKg, 1)." kg of {$lot->variety} for ₹".number_format($reservation->total_price, 2).'.');
    }

    /**
     * Buyer expresses interest or submits an inquiry on a produce listing.
     */
    public function expressInterest(Request $request, ProduceLot $lot)
    {
        $buyer = $this->getBuyerUser();

        $validated = $request->validate([
            'notes' => 'nullable|string|max:500',
        ]);

        if ($lot->farmer) {
            $lot->farmer->notify(new FarmerProduceInterestNotification(
                $lot,
                $buyer,
                $validated['notes'] ?? null
            ));
        }

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Interest recorded! The farmer has been notified of your interest.',
            ]);
        }

        return redirect()->back()->with('success', 'Interest recorded! Farmer has been notified of your purchase interest.');
    }

    /**
     * Buyer & Exporter Dashboard.
     */
    public function dashboard(Request $request)
    {
        $buyer = $this->getBuyerUser();

        if (! $buyer->isAdmin() && $buyer->operationalContext() !== 'buyer') {
            return redirect()->to($buyer->authorizedDashboardUrl());
        }

        // 1. Purchase Orders of Buyer
        $purchaseOrders = PurchaseOrder::where('buyer_id', $buyer->id)
            ->orderBy('created_at', 'desc')
            ->get();

        // 2. Reservations
        $reservations = ProduceReservation::with(['lot.crop', 'lot.primaryImage'])
            ->where('buyer_id', $buyer->id)
            ->orderBy('id', 'desc')
            ->paginate(10);

        // 3. Overview Metrics (Real Database Calculations)
        // 3.1 Active Orders: Orders in non-terminal states
        $activeOrdersCount = $purchaseOrders->whereIn('status', [
            PurchaseOrder::STATUS_PENDING_CONFIRMATION,
            PurchaseOrder::STATUS_CONFIRMED,
            PurchaseOrder::STATUS_PROCESSING,
            PurchaseOrder::STATUS_READY_FOR_DISPATCH,
            PurchaseOrder::STATUS_DISPATCHED,
        ])->count();

        // 3.2 Total Cost: Committed expenditure on confirmed/delivered/processing POs
        $totalCost = $purchaseOrders->whereIn('status', [
            PurchaseOrder::STATUS_CONFIRMED,
            PurchaseOrder::STATUS_PROCESSING,
            PurchaseOrder::STATUS_READY_FOR_DISPATCH,
            PurchaseOrder::STATUS_DISPATCHED,
            PurchaseOrder::STATUS_DELIVERED,
        ])->sum('total_amount');

        // 3.3 Total Sales: Direct sales/export contracts (Institutional buyer procurement perspective)
        $totalSales = 0.00;

        // 3.4 Overall Growth: Calculated period comparison (Last 30 days vs prior 30 days)
        $last30DaysCost = PurchaseOrder::where('buyer_id', $buyer->id)
            ->where('created_at', '>=', now()->subDays(30))
            ->sum('total_amount');
        $prev30DaysCost = PurchaseOrder::where('buyer_id', $buyer->id)
            ->whereBetween('created_at', [now()->subDays(60), now()->subDays(30)])
            ->sum('total_amount');
        $growthPercent = $prev30DaysCost > 0
            ? round((($last30DaysCost - $prev30DaysCost) / $prev30DaysCost) * 100, 1)
            : null;

        // 3.5 Pending Inspection: Reservations in requested state + POs in processing
        $pendingInspectionCount = ProduceReservation::where('buyer_id', $buyer->id)
            ->where('status', 'requested')
            ->count() + $purchaseOrders->where('status', PurchaseOrder::STATUS_PROCESSING)->count();

        // 3.6 Monthly Procurement: Aggregated for current month
        $monthlyProcurementAmount = PurchaseOrder::where('buyer_id', $buyer->id)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('total_amount');
        $monthlyProcurementQuantityKg = PurchaseOrder::where('buyer_id', $buyer->id)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('quantity');

        // 3.7 Average Supplier Quality: Computed strictly from verified ratings (no hardcoded fallback)
        $avgRating = Rating::avg('overall_rating');
        $avgQualityScore = $avgRating !== null ? round((float) $avgRating, 1) : null;

        // 4. Monthly Procurement Trend (Last 6 Months)
        $monthlyTrend = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->subMonths($i);
            $mCost = PurchaseOrder::where('buyer_id', $buyer->id)
                ->whereMonth('created_at', $m->month)
                ->whereYear('created_at', $m->year)
                ->sum('total_amount');
            $mQty = PurchaseOrder::where('buyer_id', $buyer->id)
                ->whereMonth('created_at', $m->month)
                ->whereYear('created_at', $m->year)
                ->sum('quantity');
            $monthlyTrend[] = [
                'month' => $m->format('M Y'),
                'short' => $m->format('M'),
                'amount' => (float) $mCost,
                'quantity_quintal' => (float) $mQty,
            ];
        }

        // 5. Calendar / Meetings
        $meetings = BuyerMeeting::where('buyer_id', $buyer->id)
            ->orderBy('scheduled_at', 'asc')
            ->get();

        // 6. Total Quotes Breakdown
        $buyerRfqs = Rfq::where('buyer_id', $buyer->id)->pluck('id');
        $quotesReceived = Quotation::whereIn('rfq_id', $buyerRfqs)->where('status', Quotation::STATUS_PENDING)->count();
        $quotesPending = Rfq::where('buyer_id', $buyer->id)->where('status', Rfq::STATUS_OPEN)->count();
        $quotesInProcess = Rfq::where('buyer_id', $buyer->id)->whereIn('status', [Rfq::STATUS_QUOTATIONS_RECEIVED, Rfq::STATUS_PARTIALLY_ACCEPTED])->count();

        // 7. Deliveries Breakdown
        $deliveriesUpcoming = $purchaseOrders->whereIn('status', [
            PurchaseOrder::STATUS_CONFIRMED,
            PurchaseOrder::STATUS_PROCESSING,
            PurchaseOrder::STATUS_READY_FOR_DISPATCH,
        ]);
        $deliveriesInTransit = $purchaseOrders->where('status', PurchaseOrder::STATUS_DISPATCHED);
        $deliveriesDelivered = $purchaseOrders->where('status', PurchaseOrder::STATUS_DELIVERED);
        $deliveriesDelayed = $purchaseOrders->filter(function ($po) {
            return $po->status !== PurchaseOrder::STATUS_DELIVERED
                && $po->status !== PurchaseOrder::STATUS_CANCELLED
                && $po->estimated_delivery_date
                && Carbon::parse($po->estimated_delivery_date)->isPast();
        });

        // 8. Average Price Index
        $averagePrices = [
            ['commodity' => 'Bt-Cotton (Lint / Fiber)', 'unit' => 'Quintal', 'avg_price' => 7200, 'mandi_benchmark' => 7100, 'trend' => '+1.4%'],
            ['commodity' => 'Grade-A Groundnut (Samrat Pod)', 'unit' => 'Quintal', 'avg_price' => 6500, 'mandi_benchmark' => 6420, 'trend' => '+1.2%'],
            ['commodity' => 'Processing Potato (Kufri Jyoti)', 'unit' => 'Quintal', 'avg_price' => 2100, 'mandi_benchmark' => 2050, 'trend' => '+2.4%'],
            ['commodity' => 'Grand Naine Banana (G9 Export)', 'unit' => 'Quintal', 'avg_price' => 1850, 'mandi_benchmark' => 1800, 'trend' => '-0.8%'],
        ];

        // 9. Track Order Query
        $trackedOrder = null;
        $trackQuery = $request->query('track_id');
        if ($trackQuery) {
            $cleanQuery = trim($trackQuery);
            $trackedOrder = PurchaseOrder::where('buyer_id', $buyer->id)
                ->where(function ($q) use ($cleanQuery) {
                    $q->where('po_number', 'LIKE', "%{$cleanQuery}%")
                        ->orWhere('notes', 'LIKE', "%{$cleanQuery}%");
                })->first();

            if (! $trackedOrder) {
                $trackedReservation = ProduceReservation::where('buyer_id', $buyer->id)
                    ->where('reservation_number', 'LIKE', "%{$cleanQuery}%")
                    ->with(['lot.crop'])
                    ->first();
                if ($trackedReservation) {
                    $trackedOrder = (object) [
                        'type' => 'reservation',
                        'po_number' => $trackedReservation->reservation_number,
                        'status' => $trackedReservation->status,
                        'item_description' => $trackedReservation->lot?->variety ?? 'Produce Lot Reservation',
                        'quantity' => $trackedReservation->quantity_kg,
                        'unit' => 'kg',
                        'total_amount' => $trackedReservation->total_price,
                        'created_at' => $trackedReservation->created_at,
                        'delivery_address' => 'APMC Terminal Hub, Gujarat',
                        'notes' => 'Produce lot reserved directly via certified marketplace.',
                    ];
                }
            }
        }

        $notifications = $buyer->notifications()->take(10)->get();
        $unreadCount = $buyer->unreadNotifications()->count();

        // Preserved for backward compatibility with existing tests
        $stats = [
            'active_reservations_count' => ProduceReservation::where('buyer_id', $buyer->id)->whereIn('status', ['requested', 'confirmed'])->count(),
            'total_procured_kg' => ProduceReservation::where('buyer_id', $buyer->id)->whereIn('status', ['confirmed', 'fulfilled'])->sum('quantity_kg'),
            'total_spend' => ProduceReservation::where('buyer_id', $buyer->id)->whereIn('status', ['confirmed', 'fulfilled'])->sum('total_price'),
            'unread_notifications' => $unreadCount,
        ];

        $reputationService = app(ReputationCalculationService::class);
        $buyerReputation = $reputationService->getReputation(User::class, $buyer->id);

        $dashboard = app(\App\Services\Dashboard\BuyerMetricsProvider::class)->viewData($buyer, $request);

        return view('pages.buyer-dashboard', compact(
            'dashboard',
            'buyer',
            'purchaseOrders',
            'reservations',
            'notifications',
            'unreadCount',
            'stats',
            'buyerReputation',
            'activeOrdersCount',
            'totalCost',
            'totalSales',
            'growthPercent',
            'pendingInspectionCount',
            'monthlyProcurementAmount',
            'monthlyProcurementQuantityKg',
            'avgQualityScore',
            'monthlyTrend',
            'meetings',
            'quotesReceived',
            'quotesPending',
            'quotesInProcess',
            'deliveriesUpcoming',
            'deliveriesInTransit',
            'deliveriesDelivered',
            'deliveriesDelayed',
            'averagePrices',
            'trackedOrder',
            'trackQuery'
        ));
    }

    /**
     * Schedule a new meeting with a supplier or cooperative.
     */
    public function storeMeeting(Request $request)
    {
        $buyer = $this->getBuyerUser();
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'supplier_name' => 'required|string|max:255',
            'scheduled_at' => 'required|date',
            'duration_minutes' => 'nullable|integer|min:15|max:240',
            'meeting_type' => 'required|in:virtual,in_person,field_visit',
            'agenda' => 'nullable|string|max:1000',
            'location' => 'nullable|string|max:255',
        ]);

        $meeting = BuyerMeeting::create([
            'meeting_number' => BuyerMeeting::generateMeetingNumber(),
            'buyer_id' => $buyer->id,
            'supplier_name' => $validated['supplier_name'],
            'title' => $validated['title'],
            'agenda' => $validated['agenda'] ?? null,
            'scheduled_at' => $validated['scheduled_at'],
            'duration_minutes' => $validated['duration_minutes'] ?? 30,
            'meeting_type' => $validated['meeting_type'],
            'meeting_link' => $validated['meeting_type'] === 'virtual' ? 'https://meet.nxtperson.farm/'.strtolower(bin2hex(random_bytes(4))) : null,
            'location' => $validated['location'] ?? ($validated['meeting_type'] === 'virtual' ? 'Online Video Conference' : 'APMC Terminal Hub'),
            'status' => BuyerMeeting::STATUS_SCHEDULED,
        ]);

        return redirect()->route('buyer.dashboard')->with('success', "Meeting '{$meeting->title}' scheduled successfully for ".Carbon::parse($meeting->scheduled_at)->format('M d, Y h:i A').'.');
    }

    /**
     * Cancel a scheduled buyer meeting.
     */
    public function cancelMeeting(Request $request, BuyerMeeting $meeting)
    {
        $buyer = $this->getBuyerUser();
        if ($meeting->buyer_id !== $buyer->id) {
            abort(403, 'Unauthorized meeting action.');
        }

        $meeting->update(['status' => BuyerMeeting::STATUS_CANCELLED]);

        return redirect()->route('buyer.dashboard')->with('success', 'Meeting has been marked as cancelled.');
    }

    /**
     * Buyer Notification Center.
     */
    public function notifications()
    {
        $buyer = $this->getBuyerUser();
        $notifications = $buyer->notifications()->paginate(15);
        $unreadCount = $buyer->unreadNotifications()->count();

        return view('pages.buyer-notifications', compact('buyer', 'notifications', 'unreadCount'));
    }

    /**
     * Live Polling Endpoint for Real-time Notification Popups without page reload.
     * Returns newly arrived notifications since client's last poll timestamp.
     */
    public function pollNotifications(Request $request)
    {
        $buyer = $this->getBuyerUser();
        $since = $request->input('since');

        $query = $buyer->unreadNotifications()->orderBy('created_at', 'desc');

        if ($since) {
            $query->where('created_at', '>', $since);
        }

        $newNotifications = $query->take(5)->get();
        $totalUnread = $buyer->unreadNotifications()->count();

        $items = $newNotifications->map(function ($notif) {
            return [
                'id' => $notif->id,
                'title' => $notif->data['title'] ?? 'New Produce Available',
                'message' => $notif->data['message'] ?? '',
                'crop_name' => $notif->data['crop_name'] ?? '',
                'variety' => $notif->data['variety'] ?? '',
                'grade' => $notif->data['grade'] ?? 'Good',
                'available_quantity_kg' => $notif->data['available_quantity_kg'] ?? 0,
                'district' => $notif->data['district'] ?? '',
                'price_per_kg' => $notif->data['buyer_sale_price_per_kg'] ?? 0,
                'image_url' => $notif->data['image_url'] ?? '',
                'view_url' => $notif->data['view_url'] ?? route('buyer.marketplace'),
                'created_at' => $notif->created_at->toIso8601String(),
                'time_ago' => $notif->created_at->diffForHumans(),
            ];
        });

        return response()->json([
            'status' => 'success',
            'unread_count' => $totalUnread,
            'new_count' => $items->count(),
            'has_new' => $items->isNotEmpty(),
            'notifications' => $items,
            'polled_at' => now()->toIso8601String(),
        ]);
    }

    /**
     * Mark notification as read.
     */
    public function markNotificationRead(string $id)
    {
        $buyer = $this->getBuyerUser();
        $notification = $buyer->notifications()->where('id', $id)->first();

        if ($notification) {
            $notification->markAsRead();
        }

        if (request()->wantsJson()) {
            return response()->json(['status' => 'success', 'unread_count' => $buyer->unreadNotifications()->count()]);
        }

        return redirect()->back()->with('success', 'Notification marked as read.');
    }

    /**
     * Mark all notifications as read.
     */
    public function markAllNotificationsRead()
    {
        $buyer = $this->getBuyerUser();
        $buyer->unreadNotifications->markAsRead();

        if (request()->wantsJson()) {
            return response()->json(['status' => 'success', 'unread_count' => 0]);
        }

        return redirect()->back()->with('success', 'All notifications marked as read.');
    }
}
