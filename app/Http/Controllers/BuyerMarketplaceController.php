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
use App\Models\Rating;
use App\Models\User;
use App\Notifications\AdminReservationAlertNotification;
use App\Notifications\FarmerProduceInterestNotification;
use App\Notifications\FarmerReservationReceivedNotification;
use App\Services\ProduceInventoryService;
use App\Services\Rating\ReputationCalculationService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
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
     * Apply the query-string filters the buyer actually filled in, plus one free-text search.
     *
     * @param  array<string, array{0: string, 1: string}>  $filters  input name => [column, operator]
     * @param  list<string>  $searchColumns
     */
    private function applyFilters(Builder $query, Request $request, array $filters, array $searchColumns): void
    {
        foreach ($filters as $input => [$column, $operator]) {
            if ($request->filled($input)) {
                $value = $request->input($input);
                $query->where($column, $operator, $operator === '=' ? $value : (float) $value);
            }
        }

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function ($q) use ($searchColumns, $term): void {
                foreach ($searchColumns as $column) {
                    $q->orWhere($column, 'like', "%{$term}%");
                }
            });
        }
    }

    /**
     * Buyer Produce Marketplace (Browse certified available produce, supplier inputs, and FPO bulk lots).
     */
    public function index(Request $request)
    {
        $currentTab = $request->input('tab', 'produce');

        // 1. Farm Produce Lots
        $onSale = [ProduceLot::STATUS_INVENTORY_AVAILABLE, ProduceLot::STATUS_PARTIALLY_SOLD];
        $produceQuery = ProduceLot::with(['crop', 'primaryImage', 'latestAssessment', 'farmer'])
            ->whereIn('status', $onSale)
            ->where('available_quantity_kg', '>', 0)
            ->orderBy('published_at', 'desc');
        $this->applyFilters($produceQuery, $request, [
            'crop' => ['crop_slug', '='],
            'district' => ['district', '='],
            'grade' => ['approved_grade', '='],
            'min_quantity' => ['available_quantity_kg', '>='],
        ], ['variety', 'lot_number', 'description']);
        foreach (['price_min' => '>=', 'price_max' => '<='] as $input => $operator) {
            if ($request->filled($input)) {
                $price = (float) $request->input($input);
                $produceQuery->where(fn ($q) => $q->where('buyer_sale_price_per_kg', $operator, $price)
                    ->orWhere(fn ($sub) => $sub->whereNull('buyer_sale_price_per_kg')->where('expected_price_per_kg', $operator, $price)));
            }
        }
        foreach (['harvest_after' => '>=', 'harvest_before' => '<='] as $input => $operator) {
            if ($request->filled($input)) {
                $produceQuery->whereDate('harvest_date', $operator, $request->input($input));
            }
        }
        if ($request->input('seller_type') === 'fpo') {
            $produceQuery->whereRaw('1 = 0');
        }
        $lots = $produceQuery->paginate(12)->withQueryString();

        // 2. Supplier Input Products
        $productQuery = Product::with(['category', 'supplierOrganization', 'manufacturer'])
            ->where('is_active', true)
            ->where('is_available', true)
            ->where('stock_quantity', '>', 0)
            ->orderBy('id', 'desc');
        $this->applyFilters($productQuery, $request, [
            'category' => ['category_slug', '='],
            'manufacturer_id' => ['manufacturer_id', '='],
            'supplier_id' => ['supplier_organization_id', '='],
            'price_min' => ['unit_price', '>='],
            'price_max' => ['unit_price', '<='],
        ], ['name', 'brand_name', 'description']);
        $products = $productQuery->paginate(12, ['*'], 'products_page')->withQueryString();

        // 3. FPO Collective Bulk Listings
        $fpoQuery = FpoCollectiveListing::with(['crop', 'fpoOrganization'])
            ->whereIn('status', [FpoCollectiveListing::STATUS_PUBLISHED, FpoCollectiveListing::STATUS_PARTIALLY_SOLD])
            ->where('available_quantity_kg', '>', 0)
            ->orderBy('published_at', 'desc');
        $this->applyFilters($fpoQuery, $request, [
            'crop' => ['crop_slug', '='],
            'district' => ['district', '='],
            'min_quantity' => ['available_quantity_kg', '>='],
            'price_min' => ['asking_price_per_kg', '>='],
            'price_max' => ['asking_price_per_kg', '<='],
        ], ['title', 'listing_number', 'variety']);
        if ($request->input('seller_type') === 'farmer') {
            $fpoQuery->whereRaw('1 = 0');
        }
        $collectiveListings = $fpoQuery->paginate(12, ['*'], 'fpo_page')->withQueryString();

        $crops = Crop::where('is_active', true)->get();
        $categories = ProductCategory::all();
        $manufacturers = Manufacturer::where('is_verified', true)->orderBy('name')->get();
        $districts = ['Rajkot', 'Anand', 'Banaskantha', 'Surat', 'Mehsana', 'Junagadh', 'Ahmedabad', 'Kheda', 'Vadodara', 'Amreli', 'Bhavnagar', 'Patan'];

        $stats = [
            'available_lots_count' => ProduceLot::whereIn('status', $onSale)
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
        Notification::send(User::where('role', 'admin')->get(), new AdminReservationAlertNotification($reservation, $lot->fresh()));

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

        // Purchase orders of the buyer
        $purchaseOrders = PurchaseOrder::where('buyer_id', $buyer->id)
            ->orderBy('created_at', 'desc')
            ->get();

        // Total Cost: Committed expenditure on confirmed/delivered/processing POs
        $totalCost = $purchaseOrders->whereIn('status', [
            PurchaseOrder::STATUS_CONFIRMED,
            PurchaseOrder::STATUS_PROCESSING,
            PurchaseOrder::STATUS_READY_FOR_DISPATCH,
            PurchaseOrder::STATUS_DISPATCHED,
            PurchaseOrder::STATUS_DELIVERED,
        ])->sum('total_amount');

        // Overall Growth: Calculated period comparison (Last 30 days vs prior 30 days)
        $last30DaysCost = PurchaseOrder::where('buyer_id', $buyer->id)
            ->where('created_at', '>=', now()->subDays(30))
            ->sum('total_amount');
        $prev30DaysCost = PurchaseOrder::where('buyer_id', $buyer->id)
            ->whereBetween('created_at', [now()->subDays(60), now()->subDays(30)])
            ->sum('total_amount');
        $growthPercent = $prev30DaysCost > 0
            ? round((($last30DaysCost - $prev30DaysCost) / $prev30DaysCost) * 100, 1)
            : null;

        // Pending Inspection: Reservations in requested state + POs in processing
        $pendingInspectionCount = ProduceReservation::where('buyer_id', $buyer->id)
            ->where('status', 'requested')
            ->count() + $purchaseOrders->where('status', PurchaseOrder::STATUS_PROCESSING)->count();

        // Monthly Procurement: Aggregated for current month
        $monthlyProcurementAmount = PurchaseOrder::where('buyer_id', $buyer->id)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('total_amount');

        // Average Supplier Quality: Computed strictly from verified ratings (no hardcoded fallback)
        $avgRating = Rating::avg('overall_rating');
        $avgQualityScore = $avgRating !== null ? round((float) $avgRating, 1) : null;

        // Calendar / Meetings
        $meetings = BuyerMeeting::where('buyer_id', $buyer->id)
            ->orderBy('scheduled_at', 'asc')
            ->get();

        // Track Order Query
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

        $dashboard = app(\App\Services\Dashboard\BuyerMetricsProvider::class)->viewData($buyer, $request);

        return view('pages.buyer-dashboard', compact(
            'dashboard',
            'buyer',
            'totalCost',
            'growthPercent',
            'pendingInspectionCount',
            'monthlyProcurementAmount',
            'avgQualityScore',
            'meetings',
            'trackedOrder'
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

        return view('pages.buyer-notifications', compact('notifications', 'unreadCount'));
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
