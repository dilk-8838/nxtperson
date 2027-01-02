<?php

use App\Http\Controllers\Api\DistributorLookupApiController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommercialPaymentController;
use App\Http\Controllers\DemoAuthController;
use App\Http\Controllers\DisputeController;
use App\Http\Controllers\FpoDashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ReturnController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SupplierDashboardController;
use App\Http\Controllers\SupplierDirectoryController;
use App\Models\Crop;
use App\Models\Manufacturer;
use Illuminate\Support\Facades\Route;

// Home (Database-Driven)
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

// Language Localization Switcher
Route::get('/locale/{lang}', function ($lang) {
    if (in_array($lang, ['en', 'hi', 'gu'])) {
        session(['locale' => $lang]);
    }

    return redirect()->back();
})->name('locale.set');

// Multi-Role Registration & Production Authentication
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::get('/register/{role}', [AuthController::class, 'showRegister'])->name('register.role');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:60,1,register')->name('register.submit');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:60,1,login')->name('login.submit');

// Password Reset & Sole-Owner Organization Recovery
Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:20,1,forgot-password')->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])->middleware('throttle:20,1,reset-password')->name('password.update');
Route::get('/organization-recovery', [PasswordResetController::class, 'showOrgRecoveryForm'])->name('org.recovery.request');
Route::post('/organization-recovery', [PasswordResetController::class, 'submitOrgRecovery'])->middleware('throttle:20,1,organization-recovery')->name('org.recovery.submit');

// Demo Role Authentication & Simulated OTP Flow (Server-side guarded by DemoAuthController when demo_mode=false or production)
Route::post('/demo/switch-role', [DemoAuthController::class, 'switchRole'])->middleware('throttle:15,1')->name('demo.switch-role');
Route::post('/demo/admin-unlock', [DemoAuthController::class, 'unlockAdmin'])->middleware('throttle:20,1,demo-admin-unlock')->name('demo.admin-unlock');
Route::get('/login', [DemoAuthController::class, 'showLogin'])->name('login');
Route::post('/demo/send-otp', [DemoAuthController::class, 'simulateSendOtp'])->middleware('throttle:20,1,demo-send-otp')->name('demo.send-otp');
Route::post('/demo/verify-otp', [DemoAuthController::class, 'simulateVerifyOtp'])->middleware('throttle:20,1,demo-verify-otp')->name('demo.verify-otp');
Route::post('/logout', [DemoAuthController::class, 'logout'])->name('logout');

use App\Http\Controllers\AdvisoryController;
use App\Http\Controllers\FarmerDashboardController;

// Crop Advisory Workflows (Public submission throttled; private tracking via signed token or auth)
Route::get('/advisory', [AdvisoryController::class, 'index'])->name('advisory.index');
Route::post('/advisory', [AdvisoryController::class, 'store'])->middleware('throttle:20,1,advisory')->name('advisory.store');
Route::get('/advisory/history', [AdvisoryController::class, 'history'])->middleware(['auth', 'active'])->name('advisory.history');
Route::get('/advisory/ticket/{ticket}', [AdvisoryController::class, 'show'])->name('advisory.show');
Route::post('/advisory/ticket/{ticket}/escalate', [AdvisoryController::class, 'escalate'])->middleware(['auth', 'active'])->name('advisory.escalate');

Route::redirect('/advisory/expert', '/contact')->name('advisory.expert');

Route::redirect('/advisory/upload', '/advisory')->name('advisory.upload');

use App\Http\Controllers\WeatherController;

Route::get('/weather', [WeatherController::class, 'index'])->name('weather.index');

Route::get('/weather/stations', function () {
    return view('pages.weather-stations');
})->name('weather.stations');

Route::get('/crops', fn () => view('pages.crops-index', ['crops' => Crop::where('is_active', true)->orderBy('en_name')->get()]))->name('crops.index');

Route::get('/crops/{slug}', function (string $slug) {
    $crop = Crop::where('slug', $slug)->where('is_active', true)->firstOrFail();

    return view('pages.crop-detail', compact('crop'));
})->name('crops.show');

use App\Http\Controllers\MandiController;
use App\Http\Controllers\SatelliteMappingController;
use App\Http\Controllers\SoilTestRequestController;

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/satellite', [SatelliteMappingController::class, 'index'])->name('satellite.index');
    Route::get('/api/parcels/{parcel}', [SatelliteMappingController::class, 'parcelData'])->name('api.parcels.data');
});

// Know Your Soil (Diagnostic Testing) Routes (Public submission throttled; tracking via signed token or auth)
Route::redirect('/soil-testing', '/services/know-your-soil', 301)->name('soil.redirect');
Route::get('/services/know-your-soil', [SoilTestRequestController::class, 'index'])->name('soil.index');
Route::post('/services/know-your-soil/book', [SoilTestRequestController::class, 'store'])->middleware('throttle:20,1,services-know-your-soil-book')->name('soil.book');
Route::get('/services/know-your-soil/{soilTestRequest}', [SoilTestRequestController::class, 'show'])->name('soil.show');
Route::get('/services/know-your-soil/{soilTestRequest}/report', [SoilTestRequestController::class, 'downloadReport'])->name('soil.report');

Route::get('/mandi', [MandiController::class, 'index'])->name('mandi.index');

use App\Http\Controllers\AdminRatingController;
use App\Http\Controllers\DeliveryEvidenceController;
use App\Http\Controllers\DistributorController;
use App\Http\Controllers\DownloadAppController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RatingController;

Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/it', function () {
    return view('pages.products.it');
})->name('products.it');
Route::get('/products/food-packaging', function () {
    return view('pages.products.food-packaging');
})->name('products.food-packaging');
Route::get('/products/{slug}', [ProductController::class, 'show'])->name('products.show');

Route::get('/manufacturers', function () {
    $manufacturers = Manufacturer::withCount('products')->where('is_verified', true)->get();

    return view('pages.manufacturers-preview', compact('manufacturers'));
})->name('manufacturers.index');

Route::get('/distributors', [DistributorController::class, 'index'])->name('distributors.index');

// Verified Supplier Directory & Public Profiles
Route::get('/suppliers', [SupplierDirectoryController::class, 'index'])->name('suppliers.directory');
Route::get('/suppliers/{supplierOrganization:slug}', [SupplierDirectoryController::class, 'show'])->name('suppliers.directory.show');
Route::post('/suppliers/{supplierOrganization:slug}/enquiries', [SupplierDirectoryController::class, 'storeEnquiry'])
    ->middleware(['auth', 'active', 'throttle:30,1'])
    ->name('suppliers.enquiries.store');

// Distributor Lookup JSON API
Route::get('/api/distributors/lookup', [DistributorLookupApiController::class, 'lookup'])
    ->middleware('throttle:60,1')
    ->name('api.distributors.lookup');

Route::get('/about', function () {
    return view('pages.about');
})->name('about');

// Download Mobile & Progressive Web App (Public)
Route::get('/download-app', [DownloadAppController::class, 'index'])->name('download-app');

// Solutions Informational Routes (Client PDF 4 Core Pillars)
Route::get('/solutions', function () {
    return view('pages.solutions-overview');
})->name('solutions.index');

Route::get('/solutions/quality-grading', function () {
    return view('pages.solutions-quality-grading');
})->name('solutions.quality-grading');

Route::get('/solutions/precision-agriculture', function () {
    return view('pages.solutions-precision-agri');
})->name('solutions.precision-agri');

Route::get('/solutions/digital-farmer-platform', function () {
    return view('pages.solutions-digital-farmer');
})->name('solutions.digital-farmer');

Route::get('/solutions/integrated-marketplace', function () {
    return view('pages.solutions-marketplace');
})->name('solutions.marketplace');

// Marketplace Ecosystem Overview Route
Route::get('/marketplace', function () {
    return view('pages.marketplace-overview');
})->name('marketplace.index');

// Stakeholder Ecosystem Route
Route::get('/ecosystem', function () {
    return view('pages.ecosystem');
})->name('ecosystem.index');

use App\Http\Controllers\CorporateEnquiryController;

// --------------------------------------------------------------------------
// Corporate Website Restructuring Routes (8-Item Mandatory Navigation)
// --------------------------------------------------------------------------

// 1. Industry Service Routes
Route::redirect('/services', '/services/agriculture/farmer')->name('services.index');

Route::get('/services/agriculture', function () {
    return view('pages.services.agriculture');
})->name('services.agriculture');

Route::get('/services/agriculture/farmer', function (
    \App\Services\Weather\WeatherServiceInterface $weatherService,
    \App\Services\Mandi\MandiPriceServiceInterface $mandiService,
    \App\Services\Advisory\CropAdvisoryEngineInterface $advisoryEngine
) {
    $currentLocale = app()->getLocale();
    $crops = \App\Models\Crop::where('is_active', true)->get();
    $mandiRates = $mandiService->getLatestPrices();

    $weatherModel = $weatherService->getZoneWeather('Rajkot');
    $weatherSummary = $weatherModel ? [
        'district' => $weatherModel->district.' & '.$weatherModel->zone_name,
        'temperature' => (int) $weatherModel->temperature,
        'condition' => $weatherModel->condition,
        'humidity' => $weatherModel->humidity,
        'wind_speed' => $weatherModel->wind_speed,
        'wind_dir' => $weatherModel->wind_direction,
        'rainfall_prob' => $weatherModel->rainfall_probability,
        'spray_window' => $weatherModel->spray_window,
        'soil_moisture' => $weatherModel->soil_moisture,
        'heat_index' => $weatherModel->heat_index,
        'next_forecast' => $weatherModel->forecast_json ?? [],
    ] : null;

    $recentAdvisories = (config('app.demo_mode', false) && ! app()->isProduction())
        ? \App\Models\Advisory::latest()->take(3)->get()
        : collect();

    $diagnosticRules = $advisoryEngine->getRules();

    return view('pages.services.agriculture-farmer', compact(
        'crops',
        'mandiRates',
        'weatherSummary',
        'recentAdvisories',
        'diagnosticRules',
        'currentLocale'
    ));
})->name('services.agriculture.farmer');

Route::get('/services/agriculture/agripreneur', function () {
    return view('pages.services.agriculture-agripreneur');
})->name('services.agriculture.agripreneur');

Route::get('/services/agriculture/institutional-buyers', function () {
    return view('pages.services.agriculture-institutional-buyers');
})->name('services.agriculture.institutional-buyers');

Route::get('/services/it-technology', function () {
    return view('pages.services.it-technology');
})->name('services.it-technology');

Route::get('/services/food-packaging', function () {
    return view('pages.services.food-packaging');
})->name('services.food-packaging');

// 2. Products Master Catalogue & Dynamic Branded PDF Download (UI-005)
Route::get('/products-catalogue', [\App\Http\Controllers\CatalogueController::class, 'index'])->name('products.catalogue');
Route::get('/products-catalogue/download', [\App\Http\Controllers\CatalogueController::class, 'downloadPdf'])->name('products.catalogue.download');

// 2b. Policies & Compliance Centre (UI-007 — Drafts gated until legal sign-off)
Route::get('/policies', [\App\Http\Controllers\PolicyController::class, 'index'])->name('policies.index');
Route::get('/policies/{slug}', [\App\Http\Controllers\PolicyController::class, 'show'])->name('policies.show');

// 3. Partner / Network Routes
Route::get('/partner-network', function () {
    return view('pages.partner-network.index');
})->name('partner-network.index');

Route::get('/partner-network/partners', function () {
    return view('pages.partner-network.index', ['activeTab' => 'partners']);
})->name('partner-network.partners');

Route::get('/partner-network/investors', function () {
    return view('pages.partner-network.index', ['activeTab' => 'investors']);
})->name('partner-network.investors');

Route::get('/partner-network/register-business', function () {
    return view('pages.partner-network.index', ['activeTab' => 'register']);
})->name('partner-network.register');

Route::post('/partner-network/register-business', [CorporateEnquiryController::class, 'storeBusinessRegistration'])
    ->middleware('throttle:20,1,partner-network-register-business')
    ->name('partner-network.register.submit');

Route::get('/partner-network/distribution-centres', function () {
    return view('pages.partner-network.index', ['activeTab' => 'centres']);
})->name('partner-network.centres');

// 4. Media, Career & Contact Routes
Route::get('/media', function () {
    return view('pages.media.index');
})->name('media.index');

Route::get('/careers', function () {
    return view('pages.careers');
})->name('careers.index');

Route::post('/careers/enquiry', [CorporateEnquiryController::class, 'storeCareerEnquiry'])
    ->middleware('throttle:20,1,careers-enquiry')
    ->name('careers.enquiry');

Route::post('/assistant', [AssistantController::class, 'reply'])->middleware('throttle:20,1,assistant')->name('assistant.reply');
Route::get('/contact', function () {
    return view('pages.contact');
})->name('contact.index');

Route::post('/contact', [CorporateEnquiryController::class, 'storeContactEnquiry'])
    ->middleware('throttle:20,1,contact')
    ->name('contact.send');

// Role Protected Portals
use App\Http\Controllers\AdminAccountController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminCropController;
use App\Http\Controllers\AdminEnterpriseController;
use App\Http\Controllers\AdminGateOperationsController;
use App\Http\Controllers\AdminProduceController;
use App\Http\Controllers\BuyerMarketplaceController;
use App\Http\Controllers\BuyerRequirementController;
use App\Http\Controllers\EnterprisePortalController;
use App\Http\Controllers\FarmerAdvisoryController;
use App\Http\Controllers\FarmerAppController;
use App\Http\Controllers\FarmerCropController;
use App\Http\Controllers\FarmerCropInfoController;
use App\Http\Controllers\FarmerMyFarmController;
use App\Http\Controllers\FarmerShopController;
use App\Http\Controllers\FinanceEnterpriseController;
use App\Http\Controllers\FpoAggregationController;
use App\Http\Controllers\FpoApprovalController;
use App\Http\Controllers\FpoExceptionController;
use App\Http\Controllers\FpoGateEntryController;
use App\Http\Controllers\FpoGateExitController;
use App\Http\Controllers\FpoInventoryPostingController;
use App\Http\Controllers\FpoQualityTestingController;
use App\Http\Controllers\FpoReportController;
use App\Http\Controllers\FpoWeightmentController;
use App\Http\Controllers\GrnController;
use App\Http\Controllers\KrishiCharchaController;
use App\Http\Controllers\LogisticsDashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProduceLotController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\RfqController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\SupplierProductController;

// 1. Mobile-First Farmer App Portal Experience
Route::middleware(['role:farmer'])->group(function () {
    Route::get('/dashboard', [FarmerAppController::class, 'home'])->name('dashboard');
    Route::get('/farmer', [FarmerAppController::class, 'home'])->name('farmer.home');
    Route::get('/farmer/dashboard', [FarmerAppController::class, 'home'])->name('farmer.dashboard');
    Route::get('/farmer/classic-dashboard', [FarmerDashboardController::class, 'index'])->name('farmer.classic-dashboard');
    Route::post('/farmer/profile', [FarmerDashboardController::class, 'updateProfile'])->name('farmer.profile.update');

    // Tab 2: Agri Shop
    Route::get('/farmer/shop', [FarmerShopController::class, 'index'])->name('farmer.shop');
    Route::get('/farmer/shop/product/{product:slug}', [FarmerShopController::class, 'product'])->name('farmer.shop.product');
    Route::get('/farmer/shop/store/{distributor}', [FarmerShopController::class, 'store'])->name('farmer.shop.store');
    Route::get('/farmer/cart', [FarmerShopController::class, 'cart'])->name('farmer.cart');
    Route::post('/farmer/cart/add/{product}', [FarmerShopController::class, 'addToCart'])->name('farmer.cart.add');
    Route::put('/farmer/cart/update/{item}', [FarmerShopController::class, 'updateCart'])->name('farmer.cart.update');
    Route::delete('/farmer/cart/remove/{item}', [FarmerShopController::class, 'removeFromCart'])->name('farmer.cart.remove');
    Route::post('/farmer/cart/checkout', [FarmerShopController::class, 'checkout'])->name('farmer.cart.checkout')->middleware('approved');

    // Tab 3: Krishi Charcha Community Feed
    Route::get('/farmer/charcha', [KrishiCharchaController::class, 'index'])->name('farmer.charcha');
    Route::get('/farmer/charcha/create', [KrishiCharchaController::class, 'create'])->name('farmer.charcha.create');
    Route::post('/farmer/charcha', [KrishiCharchaController::class, 'store'])->name('farmer.charcha.store');
    Route::get('/farmer/charcha/{post}', [KrishiCharchaController::class, 'show'])->name('farmer.charcha.show');
    Route::post('/farmer/charcha/{post}/like', [KrishiCharchaController::class, 'like'])->name('farmer.charcha.like');
    Route::post('/farmer/charcha/{post}/comment', [KrishiCharchaController::class, 'comment'])->name('farmer.charcha.comment');
    Route::post('/farmer/charcha/{post}/report', [KrishiCharchaController::class, 'report'])->name('farmer.charcha.report');

    // Tab 4: Crop Info Knowledge Hub
    Route::get('/farmer/crop-info', [FarmerCropInfoController::class, 'index'])->name('farmer.crop-info');

    // Tab 5: My Farm & Agricultural Profile Hub
    Route::get('/farmer/my-farm', [FarmerMyFarmController::class, 'index'])->name('farmer.my-farm');
    Route::post('/farmer/my-farm/profile', [FarmerMyFarmController::class, 'updateProfile'])->name('farmer.my-farm.profile.update');

    // Crop Selection & Personalization
    Route::get('/farmer/crops/select', [FarmerCropController::class, 'select'])->name('farmer.crops.select');
    Route::post('/farmer/crops/select', [FarmerCropController::class, 'update'])->name('farmer.crops.update');
    Route::post('/farmer/crops/toggle/{crop:slug}', [FarmerCropController::class, 'toggle'])->name('farmer.crops.toggle');

    // Agricultural Problem Diagnosis & Advisory
    Route::get('/farmer/advisory', [FarmerAdvisoryController::class, 'index'])->name('farmer.advisory');
    Route::post('/farmer/advisory', [FarmerAdvisoryController::class, 'store'])->name('farmer.advisory.store');
});

// Dedicated Distributor Operations Centre (DASH-005 — reuses Supplier backend & permissions)
Route::middleware(['role:supplier,distributor'])->group(function () {
    Route::get('/distributor/dashboard', [SupplierDashboardController::class, 'distributorIndex'])->name('distributor.dashboard');
});

// 2. Supplier / Input Distributor Business Portal & Organization Management
Route::middleware(['role:supplier,distributor'])->prefix('supplier')->name('supplier.')->group(function () {
    Route::get('/dashboard', [SupplierDashboardController::class, 'index'])->name('dashboard');
    Route::post('/profile', [SupplierDashboardController::class, 'updateProfile'])->name('profile.update');
    Route::post('/members', [SupplierDashboardController::class, 'addMember'])->name('members.store');
    Route::post('/members/{member}/status', [SupplierDashboardController::class, 'updateMemberStatus'])->name('members.status');
    Route::delete('/members/{member}', [SupplierDashboardController::class, 'removeMember'])->name('members.destroy');

    // Supplier Product Catalogue & Inventory Management
    Route::get('/products', [SupplierProductController::class, 'index'])->name('products.index');
    Route::get('/products/create', [SupplierProductController::class, 'create'])->name('products.create');
    Route::post('/products', [SupplierProductController::class, 'store'])->name('products.store');
    Route::get('/products/{product}/edit', [SupplierProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{product}', [SupplierProductController::class, 'update'])->name('products.update');
    Route::post('/products/{product}/stock', [SupplierProductController::class, 'updateStock'])->name('products.stock');
    Route::delete('/products/{product}', [SupplierProductController::class, 'destroy'])->name('products.destroy');
});

// 3. FPO / Cooperative Organization Management & Farmer Membership Portal
Route::middleware(['role:fpo,cooperative,admin'])->prefix('fpo')->name('fpo.')->group(function () {
    Route::get('/dashboard', [FpoDashboardController::class, 'index'])->name('dashboard');
    Route::post('/profile', [FpoDashboardController::class, 'updateProfile'])->name('profile.update');
    Route::post('/members', [FpoDashboardController::class, 'addFarmerMember'])->name('members.store');
    Route::post('/members/{membership}/status', [FpoDashboardController::class, 'updateMemberStatus'])->name('members.status');
    Route::post('/staff-members', [FpoDashboardController::class, 'addStaffMember'])->name('staff-members.store');
    Route::post('/staff-members/{member}/status', [FpoDashboardController::class, 'updateStaffMemberStatus'])->name('staff-members.status');

    // FPO Collective Produce Aggregation & Bulk Sales
    Route::get('/collective', [FpoAggregationController::class, 'index'])->name('collective.index');
    Route::get('/collective/create', [FpoAggregationController::class, 'create'])->name('collective.create');
    Route::post('/collective', [FpoAggregationController::class, 'store'])->name('collective.store');
    Route::get('/collective/{listing}', [FpoAggregationController::class, 'show'])->name('collective.show');
    Route::post('/collective/{listing}/withdraw', [FpoAggregationController::class, 'withdraw'])->name('collective.withdraw');

    // FPO Gate Operations (Batch 3)
    Route::get('/gate-entries', [FpoGateEntryController::class, 'index'])->name('gate-entries.index');
    Route::get('/gate-entries/create', [FpoGateEntryController::class, 'create'])->name('gate-entries.create');
    Route::post('/gate-entries', [FpoGateEntryController::class, 'store'])->name('gate-entries.store');
    Route::get('/gate-entries/{entry}', [FpoGateEntryController::class, 'show'])->name('gate-entries.show');
    Route::post('/gate-entries/{entry}/status', [FpoGateEntryController::class, 'updateStatus'])->name('gate-entries.status');

    // Weightment Workflows & Reweighment
    Route::post('/gate-entries/{entry}/weightments', [FpoWeightmentController::class, 'store'])->name('weightments.store');
    Route::post('/gate-entries/{entry}/weightments/reweigh', [FpoWeightmentController::class, 'reweigh'])->name('weightments.reweigh');
    Route::post('/gate-entries/{entry}/weightments/{weightment}/resolve', [FpoWeightmentController::class, 'resolveDiscrepancy'])->name('weightments.resolve');
    Route::get('/gate-entries/{entry}/weightments/{weightment}/slip', [FpoWeightmentController::class, 'printSlip'])->name('weightments.slip');

    // Sample Collection & Quality Testing
    Route::post('/gate-entries/{entry}/samples', [FpoQualityTestingController::class, 'collectSample'])->name('samples.store');
    Route::post('/gate-entries/{entry}/samples/{sample}/tests', [FpoQualityTestingController::class, 'recordTest'])->name('tests.store');
    Route::post('/gate-entries/{entry}/submit-approval', [FpoQualityTestingController::class, 'submitForApproval'])->name('gate-entries.submit-approval');

    // Quality Approval & Sign-Off
    Route::post('/gate-entries/{entry}/approve', [FpoApprovalController::class, 'approve'])->name('approvals.store');

    // Inventory Posting & Reversal
    Route::post('/gate-entries/{entry}/inventory/post', [FpoInventoryPostingController::class, 'post'])->name('inventory.post');
    Route::post('/gate-entries/{entry}/inventory/{posting}/reversal', [FpoInventoryPostingController::class, 'reversal'])->name('inventory.reversal');
    Route::get('/reconciliation', [FpoInventoryPostingController::class, 'reconciliation'])->name('reconciliation');

    // Gate Exit & Outgoing Dispatch Authorization
    Route::get('/gate-exits', [FpoGateExitController::class, 'index'])->name('gate-exits.index');
    Route::get('/gate-exits/create', [FpoGateExitController::class, 'create'])->name('gate-exits.create');
    Route::post('/gate-exits', [FpoGateExitController::class, 'store'])->name('gate-exits.store');
    Route::post('/gate-exits/{exit}/confirm-exit', [FpoGateExitController::class, 'confirmActualExit'])->name('gate-exits.confirm-exit');
    Route::post('/gate-exits/{exit}/confirm-handover', [FpoGateExitController::class, 'confirmHandover'])->name('gate-exits.confirm-handover');

    // Operational Exceptions
    Route::get('/exceptions', [FpoExceptionController::class, 'index'])->name('exceptions.index');
    Route::post('/exceptions', [FpoExceptionController::class, 'store'])->name('exceptions.store');
    Route::post('/exceptions/{exception}/resolve', [FpoExceptionController::class, 'resolve'])->name('exceptions.resolve');

    // Individual Gate Entry Reports & PDF Export
    Route::get('/reports/{entry}', [FpoReportController::class, 'show'])->name('reports.show');
    Route::get('/reports/{entry}/pdf', fn (string $entry) => to_route('fpo.reports.print', $entry))->name('reports.pdf');
    Route::get('/reports/{entry}/print', [FpoReportController::class, 'printView'])->name('reports.print');
});

// Farmer Produce Trading & Quality Assessment Routes (Authenticated)
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/sell-produce', [ProduceLotController::class, 'create'])->name('farmer.sell.create');
    Route::post('/sell-produce', [ProduceLotController::class, 'store'])->name('farmer.sell.store')->middleware('approved');
    Route::get('/farmer/lots', [ProduceLotController::class, 'index'])->name('farmer.lots.index');
    Route::get('/farmer/lots/{lot}', [ProduceLotController::class, 'show'])->name('farmer.lots.show');
    Route::get('/farmer/lots/{lot}/edit', [ProduceLotController::class, 'edit'])->name('farmer.lots.edit');
    Route::put('/farmer/lots/{lot}', [ProduceLotController::class, 'update'])->name('farmer.lots.update');
    Route::post('/farmer/lots/{lot}/withdraw', [ProduceLotController::class, 'withdraw'])->name('farmer.lots.withdraw');
    Route::post('/farmer/lots/{lot}/submit', [ProduceLotController::class, 'submitForReview'])->name('farmer.lots.submit')->middleware('approved');
});

// 4. Buyer Produce Marketplace & Procurement Portal (Role Protected)
Route::get('/buy-produce', [BuyerMarketplaceController::class, 'index'])->name('buyer.marketplace');
Route::get('/buy-produce/lot/{lot}', [BuyerMarketplaceController::class, 'show'])->name('buyer.lot.show');

Route::middleware(['role:buyer'])->group(function () {
    Route::get('/buyer/dashboard', [BuyerMarketplaceController::class, 'dashboard'])->name('buyer.dashboard');
    Route::post('/buy-produce/lot/{lot}/reserve', [BuyerMarketplaceController::class, 'reserve'])->name('buyer.lot.reserve')->middleware('approved');
    Route::post('/buy-produce/lot/{lot}/interest', [BuyerMarketplaceController::class, 'expressInterest'])->name('buyer.lot.interest');
    Route::post('/buyer/meetings', [BuyerMarketplaceController::class, 'storeMeeting'])->name('buyer.meetings.store');
    Route::post('/buyer/meetings/{meeting}/cancel', [BuyerMarketplaceController::class, 'cancelMeeting'])->name('buyer.meetings.cancel');
    Route::get('/buyer/notifications', [BuyerMarketplaceController::class, 'notifications'])->name('buyer.notifications');
    Route::get('/buyer/notifications/poll', [BuyerMarketplaceController::class, 'pollNotifications'])->name('buyer.notifications.poll');
    Route::post('/buyer/notifications/{id}/read', [BuyerMarketplaceController::class, 'markNotificationRead'])->name('buyer.notifications.read');
    Route::post('/buyer/notifications/mark-all-read', [BuyerMarketplaceController::class, 'markAllNotificationsRead'])->name('buyer.notifications.mark-all-read');

    // Buyer Bulk Procurement Requirements Routes
    Route::prefix('buyer/requirements')->name('buyer.requirements.')->group(function () {
        Route::get('/', [BuyerRequirementController::class, 'index'])->name('index');
        Route::get('/create', [BuyerRequirementController::class, 'create'])->name('create');
        Route::post('/', [BuyerRequirementController::class, 'store'])->name('store')->middleware('approved');
        Route::get('/{requirement}', [BuyerRequirementController::class, 'show'])->name('show');
        Route::post('/{requirement}/cancel', [BuyerRequirementController::class, 'destroy'])->name('cancel');
    });
});

// Commercial Transactions, Orders, Invoices & Settlement Routes (Strictly Authenticated)
Route::middleware(['auth', 'active'])->group(function () {
    // Request for Quotation (RFQ) Routes
    Route::get('/rfqs', [RfqController::class, 'index'])->name('rfqs.index');
    Route::get('/rfqs/seller', [RfqController::class, 'index'])->name('rfqs.seller');
    Route::get('/rfqs/create', [RfqController::class, 'create'])->name('rfqs.create');
    Route::post('/rfqs', [RfqController::class, 'store'])->name('rfqs.store')->middleware('approved');
    Route::get('/rfqs/{rfq}', [RfqController::class, 'show'])->name('rfqs.show');
    Route::get('/rfqs/{rfq}/compare', [RfqController::class, 'compare'])->name('rfqs.compare');
    Route::post('/rfqs/{rfq}/close', [RfqController::class, 'close'])->name('rfqs.close');

    // Quotation Submission, Viewing & Acceptance Routes
    Route::get('/rfqs/{rfq}/quote', [QuotationController::class, 'create'])->name('quotations.create');
    Route::post('/rfqs/{rfq}/quote', [QuotationController::class, 'store'])->name('quotations.store')->middleware('approved');
    Route::get('/quotations/{quotation}', [QuotationController::class, 'show'])->name('quotations.show');
    Route::post('/quotations/{quotation}/accept', [QuotationController::class, 'accept'])->name('quotations.accept')->middleware('approved');
    Route::post('/quotations/{quotation}/reject', [QuotationController::class, 'reject'])->name('quotations.reject');
    Route::post('/quotations/{quotation}/withdraw', [QuotationController::class, 'withdraw'])->name('quotations.withdraw');

    // Purchase Order Routes
    Route::get('/orders', [PurchaseOrderController::class, 'index'])->name('orders.index');
    Route::post('/orders', [PurchaseOrderController::class, 'store'])->name('orders.store')->middleware('approved');
    Route::get('/orders/{order}', [PurchaseOrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/accept', [PurchaseOrderController::class, 'accept'])->name('orders.accept')->middleware('approved');
    Route::post('/orders/{order}/reject', [PurchaseOrderController::class, 'reject'])->name('orders.reject');
    Route::post('/orders/{order}/status', [PurchaseOrderController::class, 'updateStatus'])->name('orders.status');
    Route::post('/orders/{order}/cancel', [PurchaseOrderController::class, 'cancel'])->name('orders.cancel');

    // Multi-Shipment Logistics Routes
    Route::post('/orders/{order}/shipments', [ShipmentController::class, 'store'])->name('orders.shipments.store');
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show'])->name('shipments.show');
    Route::post('/shipments/{shipment}/arrive', [ShipmentController::class, 'markArrived'])->name('shipments.arrive');
    Route::post('/shipments/{shipment}/evidence', [ShipmentController::class, 'uploadEvidence'])->name('shipments.evidence.store');
    Route::get('/shipments/{shipment}/evidence', [ShipmentController::class, 'streamEvidence'])->name('shipments.evidence.show');

    // Universal GRN, Weighment & Quality Routes
    Route::post('/shipments/{shipment}/grns', [GrnController::class, 'storeDraft'])->name('shipments.grns.store');
    Route::get('/grns/{grn}', [GrnController::class, 'show'])->name('grns.show');
    Route::post('/grns/{grn}/weightments', [GrnController::class, 'storeWeightment'])->name('grns.weightments.store');
    Route::post('/grns/{grn}/quality-tests', [GrnController::class, 'storeQualityTest'])->name('grns.quality-tests.store');
    Route::post('/grns/{grn}/finalize', [GrnController::class, 'finalizePhysical'])->name('grns.finalize');
    Route::post('/grns/{grn}/receipt-events', [GrnController::class, 'storeReceiptEvent'])->name('grns.receipt-events.store');
    Route::post('/grns/{grn}/commercial-decision', [GrnController::class, 'commercialDecision'])->name('grns.commercial-decision');
    Route::post('/grns/{grn}/supersede', [GrnController::class, 'supersede'])->name('grns.supersede');
    Route::post('/grns/{grn}/supersession-requests', [GrnController::class, 'requestSupersession'])->name('grns.supersession-requests.store');
    Route::post('/grn-supersession-requests/{supersessionRequest}/approve', [GrnController::class, 'approveSupersessionRequest'])->name('grn-supersession-requests.approve');
    Route::post('/grn-supersession-requests/{supersessionRequest}/reject', [GrnController::class, 'rejectSupersessionRequest'])->name('grn-supersession-requests.reject');

    // Physical Return Lifecycle (Authorize -> Quarantine Receipt -> QA Inspection -> Storage Release/Rejection)
    Route::post('/orders/{order}/returns', [ReturnController::class, 'authorizeReturn'])->name('orders.returns.store');
    Route::get('/returns/{return}', [ReturnController::class, 'show'])->name('returns.show');
    Route::post('/returns/{return}/receive', [ReturnController::class, 'receivePhysical'])->name('returns.receive');
    Route::post('/returns/{return}/inspect', [ReturnController::class, 'inspect'])->name('returns.inspect');
    Route::post('/returns/{return}/release', [ReturnController::class, 'release'])->name('returns.release');

    // Dedicated Logistics Operations Centre Routes (DASH-003)
    Route::get('/logistics/dashboard', [LogisticsDashboardController::class, 'index'])->name('logistics.dashboard');
    Route::get('/logistics/organizations/{organization}/export', [LogisticsDashboardController::class, 'export'])->name('logistics.export');

    // Enterprise Organization, Warehouse & Ledger Portal Routes
    Route::get('/enterprise', [EnterprisePortalController::class, 'index'])->name('enterprise.index');
    Route::post('/enterprise/buyer-orgs', [EnterprisePortalController::class, 'storeBuyerOrg'])->name('enterprise.buyer-orgs.store');
    Route::post('/enterprise/buyer-orgs/{organization}/members/{member}/status', [EnterprisePortalController::class, 'updateBuyerMemberStatus'])->name('enterprise.buyer-orgs.members.status');
    Route::post('/enterprise/logistics-orgs', [EnterprisePortalController::class, 'storeLogisticsOrg'])->name('enterprise.logistics-orgs.store');
    Route::post('/enterprise/logistics-orgs/{organization}/members/{member}/status', [EnterprisePortalController::class, 'updateLogisticsMemberStatus'])->name('enterprise.logistics-orgs.members.status');
    Route::post('/enterprise/warehouses', [EnterprisePortalController::class, 'storeWarehouse'])->name('enterprise.warehouses.store');
    Route::get('/enterprise/warehouses/{warehouse}', [EnterprisePortalController::class, 'showWarehouse'])->name('enterprise.warehouses.show');
    Route::get('/enterprise/warehouses/{warehouse}/export', [EnterprisePortalController::class, 'exportWarehouseReport'])->name('enterprise.warehouses.export');
    Route::post('/enterprise/warehouses/{warehouse}/compartments', [EnterprisePortalController::class, 'storeCompartment'])->name('enterprise.compartments.store');
    Route::post('/enterprise/warehouses/{warehouse}/staff', [EnterprisePortalController::class, 'storeStaff'])->name('enterprise.staff.store');
    Route::post('/enterprise/warehouses/{warehouse}/staff/{membership}/status', [EnterprisePortalController::class, 'updateWarehouseStaffStatus'])->name('enterprise.staff.status');
    Route::post('/enterprise/warehouses/{warehouse}/transfer', [EnterprisePortalController::class, 'transferStock'])->name('enterprise.warehouses.transfer');
    Route::post('/enterprise/warehouses/{warehouse}/quarantine-release', [EnterprisePortalController::class, 'releaseQuarantine'])->name('enterprise.warehouses.quarantine-release');
    Route::post('/enterprise/warehouses/{warehouse}/shrinkage', [EnterprisePortalController::class, 'recordShrinkage'])->name('enterprise.warehouses.shrinkage');
    Route::post('/enterprise/warehouses/{warehouse}/unit-conversion', [EnterprisePortalController::class, 'postUnitConversion'])->name('enterprise.warehouses.unit-conversion');
    Route::post('/grns/{grn}/post-ledger', [EnterprisePortalController::class, 'postGrnToLedger'])->name('grns.post-ledger');
    Route::post('/grns/{grn}/invoice', [FinanceEnterpriseController::class, 'generateInvoiceFromGrn'])->name('grns.invoice.store');

    // Commercial Invoices & Billing Routes
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'printView'])->name('invoices.print');
    Route::post('/orders/{order}/invoice', [InvoiceController::class, 'generate'])->name('orders.invoice.generate');
    Route::post('/invoices/{invoice}/adjustments', [FinanceEnterpriseController::class, 'storeAdjustment'])->name('invoices.adjustments.store');
    Route::post('/invoices/adjustments/{adjustment}/approve', [FinanceEnterpriseController::class, 'approveAdjustment'])->name('invoices.adjustments.approve');
    Route::post('/invoices/adjustments/{adjustment}/reject', [FinanceEnterpriseController::class, 'rejectAdjustment'])->name('invoices.adjustments.reject');

    // Commercial Offline Payments, Verification, Allocation & Compensation Routes
    Route::post('/invoices/{invoice}/payments', [CommercialPaymentController::class, 'store'])->name('invoices.payments.store');
    Route::post('/orders/{order}/advance-payments', [CommercialPaymentController::class, 'storeAdvance'])->name('orders.advance-payments.store');
    Route::post('/payments/{payment}/verify', [CommercialPaymentController::class, 'verify'])->name('payments.verify');
    Route::post('/payments/{payment}/allocate', [FinanceEnterpriseController::class, 'allocatePayment'])->name('payments.allocate');
    Route::post('/payments/{payment}/refund-requests', [FinanceEnterpriseController::class, 'initiateRefundRequest'])->name('payments.refund-requests.store');
    Route::post('/refund-requests/{refundRequest}/approve', [FinanceEnterpriseController::class, 'approveRefundRequest'])->name('refund-requests.approve');
    Route::post('/refund-requests/{refundRequest}/reject', [FinanceEnterpriseController::class, 'rejectRefundRequest'])->name('refund-requests.reject');
    Route::post('/refund-requests/{refundRequest}/execute', [FinanceEnterpriseController::class, 'executeRefundRequest'])->name('refund-requests.execute');
    Route::get('/payments/{payment}/proof', [CommercialPaymentController::class, 'streamProof'])->name('payments.proof');

    // Enterprise Disputes & Mediation Routes
    Route::get('/disputes', [DisputeController::class, 'index'])->name('disputes.index');
    Route::post('/orders/{order}/disputes', [DisputeController::class, 'store'])->name('orders.disputes.store');
    Route::get('/disputes/{dispute}', [DisputeController::class, 'show'])->name('disputes.show');
    Route::post('/disputes/{dispute}/escalate', [DisputeController::class, 'escalate'])->name('disputes.escalate');
    Route::post('/disputes/{dispute}/propose', [DisputeController::class, 'propose'])->name('disputes.propose');
    Route::post('/disputes/{dispute}/resolve', [DisputeController::class, 'resolve'])->name('disputes.resolve');
});

// Verified Transaction Rating & Reputation System Routes (Strictly Authenticated)
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/ratings/create', [RatingController::class, 'create'])->name('ratings.create');
    Route::post('/ratings', [RatingController::class, 'store'])->name('ratings.store');
    Route::post('/ratings/{rating}/respond', [RatingController::class, 'respond'])->name('ratings.respond');
    Route::post('/ratings/{rating}/dispute', [RatingController::class, 'dispute'])->name('ratings.dispute');
    Route::post('/ratings/{rating}/report', [RatingController::class, 'report'])->name('ratings.report');

    // Secure evidence streaming routes
    Route::get('/ratings/evidence/{evidence}', [RatingController::class, 'streamEvidence'])->name('ratings.evidence.show');
    Route::get('/rating-disputes/{dispute}/counter-evidence', [RatingController::class, 'streamCounterEvidence'])->name('ratings.counter-evidence.show');

    // Delivery & Handover Inspection Evidence Routes
    Route::post('/delivery-evidence', [DeliveryEvidenceController::class, 'store'])->name('delivery-evidence.store');
    Route::get('/delivery-evidence/{evidence}', [DeliveryEvidenceController::class, 'streamEvidence'])->name('delivery-evidence.show');
    Route::post('/reservations/{reservation}/verify-delivery', [DeliveryEvidenceController::class, 'verifyReservation'])->name('reservations.verify-delivery');

    // Profile & Account Management Routes
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/profile/resubmit-verification', [ProfileController::class, 'resubmitVerification'])->name('profile.resubmit-verification');
    Route::get('/verification-documents/{type}/{id}', [AdminController::class, 'streamVerificationDocument'])->name('admin.verification-documents.show');
});

// Unified Multi-Role Notification Center Routes (Authenticated)
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/poll', [NotificationController::class, 'poll'])->name('notifications.poll');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
});

Route::middleware(['role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('index');
    Route::post('/advisories/{advisory}/status', [AdminController::class, 'updateAdvisoryStatus'])->name('advisories.status');

    // User Management & Account Suspension / Activation
    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::post('/users/{user}/status', [AdminController::class, 'updateUserStatus'])->name('users.status');

    // Administrators: only the main admin can change them
    Route::get('/administrators', [AdminAccountController::class, 'index'])->name('administrators.index');
    Route::post('/administrators', [AdminAccountController::class, 'store'])->name('administrators.store');
    Route::post('/administrators/{admin}/link', [AdminAccountController::class, 'link'])->name('administrators.link');
    Route::post('/administrators/{admin}/suspend', [AdminAccountController::class, 'suspend'])->name('administrators.suspend');

    // Crops and their market prices
    Route::get('/crops', [AdminCropController::class, 'index'])->name('crops.index');
    Route::get('/crops/new', [AdminCropController::class, 'create'])->name('crops.create');
    Route::post('/crops', [AdminCropController::class, 'store'])->name('crops.store');
    Route::get('/crops/{crop}/edit', [AdminCropController::class, 'edit'])->name('crops.edit');
    Route::put('/crops/{crop}', [AdminCropController::class, 'update'])->name('crops.update');
    Route::post('/crops/{crop}/price', [AdminCropController::class, 'price'])->name('crops.price');

    // Supplier Organization Verification & Management
    Route::get('/suppliers', [AdminController::class, 'suppliers'])->name('suppliers');
    Route::post('/suppliers/{supplier}/review', [AdminController::class, 'reviewSupplier'])->name('suppliers.review');

    // FPO Cooperative Organization Verification & Management
    Route::get('/fpos', [AdminController::class, 'fpos'])->name('fpos');
    Route::post('/fpos/{fpo}/review', [AdminController::class, 'reviewFpo'])->name('fpos.review');

    // Buyer Verification & Account Management
    Route::get('/buyers', [AdminController::class, 'buyers'])->name('buyers');
    Route::post('/buyers/{buyerProfile}/review', [AdminController::class, 'reviewBuyer'])->name('buyers.review');
    Route::get('/farmers', [AdminController::class, 'farmers'])->name('farmers');
    Route::post('/farmers/{farmerProfile}/review', [AdminController::class, 'reviewFarmer'])->name('farmers.review');

    // Product Management CRUD
    Route::get('/products', [AdminController::class, 'products'])->name('products');
    Route::post('/products', [AdminController::class, 'storeProduct'])->name('products.store');
    Route::put('/products/{product}', [AdminController::class, 'updateProduct'])->name('products.update');
    Route::delete('/products/{product}', [AdminController::class, 'destroyProduct'])->name('products.destroy');

    // Distributor Management CRUD
    Route::get('/distributors', [AdminController::class, 'distributors'])->name('distributors');
    Route::post('/distributors', [AdminController::class, 'storeDistributor'])->name('distributors.store');
    Route::put('/distributors/{distributor}', [AdminController::class, 'updateDistributor'])->name('distributors.update');
    Route::post('/distributors/{distributor}/verification', [AdminController::class, 'updateDistributorVerification'])->name('distributors.verification');
    Route::delete('/distributors/{distributor}', [AdminController::class, 'destroyDistributor'])->name('distributors.destroy');

    // Produce Quality Grading & Procurement Management
    Route::get('/produce', [AdminProduceController::class, 'index'])->name('produce.index');
    Route::get('/produce/{lot}', [AdminProduceController::class, 'show'])->name('produce.show');
    Route::post('/produce/{lot}/override-grade', [AdminProduceController::class, 'overrideGrade'])->name('produce.override-grade');
    Route::post('/produce/{lot}/approve-procurement', [AdminProduceController::class, 'approveProcurement'])->name('produce.approve-procurement');
    Route::post('/produce/{lot}/confirm-purchase', [AdminProduceController::class, 'confirmPurchase'])->name('produce.confirm-purchase');
    Route::post('/produce/{lot}/publish', [AdminProduceController::class, 'publishInventory'])->name('produce.publish');
    Route::post('/produce/{lot}/reject', [AdminProduceController::class, 'reject'])->name('produce.reject');
    Route::get('/produce-reservations', [AdminProduceController::class, 'reservations'])->name('produce.reservations');
    Route::post('/produce-reservations/{reservation}/status', [AdminProduceController::class, 'updateReservationStatus'])->name('produce.reservations.status');
    Route::get('/produce-notifications', [AdminProduceController::class, 'notificationHistory'])->name('produce.notifications');

    // Cross-Organization Gate Operations Oversight
    Route::get('/gate-operations', [AdminGateOperationsController::class, 'index'])->name('gate-operations.index');

    // Enterprise Oversight (Orgs, Warehouses, Operator Replacement, Recovery & Corporate Enquiries)
    Route::get('/enterprise', [AdminEnterpriseController::class, 'index'])->name('enterprise.index');
    Route::post('/enterprise/buyer-orgs/{organization}/review', [AdminEnterpriseController::class, 'reviewBuyerOrg'])->name('enterprise.buyer-orgs.review');
    Route::post('/enterprise/logistics-orgs/{organization}/review', [AdminEnterpriseController::class, 'reviewLogisticsOrg'])->name('enterprise.logistics-orgs.review');
    Route::post('/enterprise/warehouses/{warehouse}/replace-operator', [AdminEnterpriseController::class, 'replaceWarehouseOperator'])->name('enterprise.warehouses.replace-operator');
    Route::post('/enterprise/recovery/{recovery}/review', [AdminEnterpriseController::class, 'reviewRecovery'])->name('enterprise.recovery.review');
    Route::post('/enterprise/enquiries/{enquiry}/status', [AdminEnterpriseController::class, 'updateEnquiryStatus'])->name('enterprise.enquiries.status');
    Route::post('/enterprise/outbox/{event}/retry', [AdminEnterpriseController::class, 'retryOutboxEvent'])->name('enterprise.outbox.retry');

    // Rating Moderation & Dispute Resolution Dashboard
    Route::get('/ratings', [AdminRatingController::class, 'index'])->name('ratings.index');
    Route::get('/ratings/{rating}', [AdminRatingController::class, 'show'])->name('ratings.show');
    Route::post('/ratings/{rating}/moderate', [AdminRatingController::class, 'moderate'])->name('ratings.moderate');
    Route::post('/rating-disputes/{dispute}/resolve', [AdminRatingController::class, 'resolveDispute'])->name('ratings.disputes.resolve');
});
