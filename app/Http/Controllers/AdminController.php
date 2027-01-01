<?php

namespace App\Http\Controllers;

use App\Models\Advisory;
use App\Models\BuyerProfile;
use App\Models\Crop;
use App\Models\Distributor;
use App\Models\FarmerProfile;
use App\Models\FpoOrganization;
use App\Models\Manufacturer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Notifications\BuyerVerificationStatusNotification;
use App\Notifications\FpoVerificationStatusNotification;
use App\Notifications\SupplierVerificationStatusNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class AdminController extends Controller
{
    /**
     * Admin Overview Dashboard.
     */
    public function index()
    {
        $stats = [
            'farmers_count' => User::where('role', 'farmer')->count(),
            'suppliers_count' => SupplierOrganization::count(),
            'pending_suppliers_count' => SupplierOrganization::where('verification_status', SupplierOrganization::STATUS_PENDING)->count(),
            'fpos_count' => FpoOrganization::count(),
            'pending_fpos_count' => FpoOrganization::where('verification_status', FpoOrganization::STATUS_PENDING)->count(),
            'buyers_count' => User::where('role', 'buyer')->count(),
            'pending_buyers_count' => BuyerProfile::where('verification_status', BuyerProfile::STATUS_PENDING)->count(),
            'advisories_count' => Advisory::count(),
            'escalated_advisories_count' => Advisory::where('status', 'escalated')->count(),
            'resolved_advisories_count' => Advisory::where('status', 'resolved')->count(),
            'products_count' => Product::count(),
            'distributors_count' => Distributor::count(),
        ];

        $pendingSuppliers = SupplierOrganization::where('verification_status', SupplierOrganization::STATUS_PENDING)
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();

        $pendingFpos = FpoOrganization::where('verification_status', FpoOrganization::STATUS_PENDING)
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();

        $pendingBuyers = BuyerProfile::with('user')
            ->where('verification_status', BuyerProfile::STATUS_PENDING)
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();

        $recentAdvisories = Advisory::with('crop')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('pages.admin-dashboard', compact('stats', 'pendingSuppliers', 'pendingFpos', 'pendingBuyers', 'recentAdvisories'));
    }

    /**
     * Update advisory review status and agronomist notes.
     */
    public function updateAdvisoryStatus(Request $request, Advisory $advisory)
    {
        $validated = $request->validate([
            'status' => 'required|in:ai_analyzed,escalated,resolved',
            'agronomist_notes' => 'nullable|string|max:2000',
        ]);

        $advisory->status = $validated['status'];
        if ($request->filled('agronomist_notes')) {
            $advisory->agronomist_notes = $validated['agronomist_notes'];
        }
        $advisory->save();

        return redirect()->back()->with('success', "Ticket {$advisory->ticket_number} status updated to {$advisory->status}.");
    }

    /**
     * Product Management Index.
     */
    public function products(Request $request)
    {
        $query = Product::with(['manufacturer', 'category'])->orderBy('id', 'desc');

        if ($request->filled('search') && is_string($request->input('search'))) {
            $search = trim($request->input('search'));
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $query->where(function ($q) use ($escaped): void {
                $q->whereRaw("name LIKE ? ESCAPE '\\'", ["%{$escaped}%"])
                    ->orWhereRaw("active_ingredient LIKE ? ESCAPE '\\'", ["%{$escaped}%"]);
            });
        }

        if ($request->filled('category')) {
            $query->where('category_slug', $request->input('category'));
        }

        $products = $query->paginate(15)->withQueryString();
        $categories = ProductCategory::all();
        $manufacturers = Manufacturer::all();
        $crops = Crop::all();

        return view('pages.admin-products', compact('products', 'categories', 'manufacturers', 'crops'));
    }

    /**
     * Store new product.
     */
    public function storeProduct(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'manufacturer_id' => 'required|exists:manufacturers,id',
            'category_slug' => 'required|string',
            'active_ingredient' => 'nullable|string|max:255',
            'package_size' => 'nullable|string|max:255',
            'price_guide' => 'nullable|string|max:255',
            'hsn_code' => 'nullable|required_with:gst_rate_bps|regex:/^\d{4,8}$/',
            'gst_rate_bps' => ['nullable', 'required_with:hsn_code', 'integer', Rule::in(config('tax.allowed_rates_bps'))],
            'description' => 'required|string',
            'usage_instructions' => 'nullable|string',
            'safety_guidelines' => 'nullable|string',
            'target_crops' => 'nullable|array',
            'is_featured' => 'nullable|boolean',
        ]);

        $slug = Str::slug($validated['name']);
        // Check uniqueness
        if (Product::where('slug', $slug)->exists()) {
            $slug .= '-'.Str::random(5);
        }

        Product::create([
            'manufacturer_id' => $validated['manufacturer_id'],
            'category_slug' => $validated['category_slug'],
            'name' => $validated['name'],
            'slug' => $slug,
            'active_ingredient' => $validated['active_ingredient'] ?? null,
            'package_size' => $validated['package_size'] ?? null,
            'price_guide' => $validated['price_guide'] ?? null,
            'hsn_code' => $validated['hsn_code'] ?? null,
            'gst_rate_bps' => $validated['gst_rate_bps'] ?? null,
            'description' => $validated['description'],
            'usage_instructions' => $validated['usage_instructions'] ?? null,
            'safety_guidelines' => $validated['safety_guidelines'] ?? null,
            'target_crops' => $request->input('target_crops', []),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => true,
        ]);

        return redirect()->route('admin.products')->with('success', "Product '{$validated['name']}' successfully added to catalog.");
    }

    /**
     * Update existing product.
     */
    public function updateProduct(Request $request, Product $product)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'manufacturer_id' => 'required|exists:manufacturers,id',
            'category_slug' => 'required|string',
            'active_ingredient' => 'nullable|string|max:255',
            'package_size' => 'nullable|string|max:255',
            'price_guide' => 'nullable|string|max:255',
            'hsn_code' => 'nullable|required_with:gst_rate_bps|regex:/^\d{4,8}$/',
            'gst_rate_bps' => ['nullable', 'required_with:hsn_code', 'integer', Rule::in(config('tax.allowed_rates_bps'))],
            'description' => 'required|string',
            'usage_instructions' => 'nullable|string',
            'safety_guidelines' => 'nullable|string',
            'target_crops' => 'nullable|array',
            'is_featured' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $product->update([
            'manufacturer_id' => $validated['manufacturer_id'],
            'category_slug' => $validated['category_slug'],
            'name' => $validated['name'],
            'active_ingredient' => $validated['active_ingredient'] ?? null,
            'package_size' => $validated['package_size'] ?? null,
            'price_guide' => $validated['price_guide'] ?? null,
            'hsn_code' => $validated['hsn_code'] ?? null,
            'gst_rate_bps' => $validated['gst_rate_bps'] ?? null,
            'description' => $validated['description'],
            'usage_instructions' => $validated['usage_instructions'] ?? null,
            'safety_guidelines' => $validated['safety_guidelines'] ?? null,
            'target_crops' => $request->input('target_crops', []),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.products')->with('success', "Product '{$product->name}' updated successfully.");
    }

    /**
     * Delete product.
     */
    public function destroyProduct(Product $product)
    {
        $name = $product->name;
        $product->delete();

        return redirect()->route('admin.products')->with('success', "Product '{$name}' deleted from catalog.");
    }

    /**
     * Distributor Management Index.
     */
    public function distributors(Request $request)
    {
        $query = Distributor::with('products')->orderBy('id', 'desc');

        if ($request->filled('search') && is_string($request->input('search'))) {
            $search = trim($request->input('search'));
            if ($search !== '') {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
                $query->where(function ($q) use ($escaped): void {
                    $q->whereRaw("business_name LIKE ? ESCAPE '\\'", ["%{$escaped}%"])
                        ->orWhereRaw("name LIKE ? ESCAPE '\\'", ["%{$escaped}%"])
                        ->orWhereRaw("pincode LIKE ? ESCAPE '\\'", ["%{$escaped}%"]);
                });
            }
        }

        if ($request->filled('district') && is_string($request->input('district'))) {
            $query->where('district', trim($request->input('district')));
        }

        $distributors = $query->paginate(15)->withQueryString();
        $districts = ['Rajkot', 'Anand', 'Banaskantha', 'Surat', 'Mehsana', 'Junagadh', 'Ahmedabad', 'Kheda', 'Vadodara'];
        $categories = ProductCategory::all();

        return view('pages.admin-distributors', compact('distributors', 'districts', 'categories'));
    }

    /**
     * Store new distributor.
     */
    public function storeDistributor(Request $request)
    {
        $validated = $request->validate([
            'business_name' => 'required|string|max:255',
            'name' => 'required|string|max:255',
            'license_number' => 'required|string|max:255',
            'district' => 'required|string|max:255',
            'taluka' => 'required|string|max:255',
            'address' => 'required|string',
            'pincode' => 'required|digits:6',
            'phone' => 'required|string|max:255',
            'whatsapp' => 'nullable|string|max:255',
            'authorized_categories' => 'nullable|array',
            'is_active' => 'nullable|boolean',
        ]);

        Distributor::create([
            'business_name' => $validated['business_name'],
            'name' => $validated['name'],
            'license_number' => $validated['license_number'],
            'district' => $validated['district'],
            'taluka' => $validated['taluka'],
            'address' => $validated['address'],
            'pincode' => $validated['pincode'],
            'phone' => $validated['phone'],
            'whatsapp' => $validated['whatsapp'] ?? $validated['phone'],
            'authorized_categories' => $request->input('authorized_categories', []),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.distributors')->with('success', "Distributor '{$validated['business_name']}' created successfully.");
    }

    /**
     * Update existing distributor.
     */
    public function updateDistributor(Request $request, Distributor $distributor)
    {
        $validated = $request->validate([
            'business_name' => 'required|string|max:255',
            'name' => 'required|string|max:255',
            'license_number' => 'required|string|max:255',
            'district' => 'required|string|max:255',
            'taluka' => 'required|string|max:255',
            'address' => 'required|string',
            'pincode' => 'required|digits:6',
            'phone' => 'required|string|max:255',
            'whatsapp' => 'nullable|string|max:255',
            'authorized_categories' => 'nullable|array',
            'is_active' => 'nullable|boolean',
        ]);

        $distributor->update([
            'business_name' => $validated['business_name'],
            'name' => $validated['name'],
            'license_number' => $validated['license_number'],
            'district' => $validated['district'],
            'taluka' => $validated['taluka'],
            'address' => $validated['address'],
            'pincode' => $validated['pincode'],
            'phone' => $validated['phone'],
            'whatsapp' => $validated['whatsapp'] ?? $validated['phone'],
            'authorized_categories' => $request->input('authorized_categories', []),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.distributors')->with('success', "Distributor '{$distributor->business_name}' updated successfully.");
    }

    /**
     * Delete distributor.
     */
    public function destroyDistributor(Distributor $distributor)
    {
        $name = $distributor->business_name;
        $distributor->delete();

        return redirect()->route('admin.distributors')->with('success', "Distributor '{$name}' removed from directory.");
    }

    /**
     * Manage distributor verification, contract validity, suspension, and restoration.
     * Enforces active-contract eligibility and writes append-only audit history.
     */
    public function updateDistributorVerification(Request $request, Distributor $distributor)
    {
        $actor = \Illuminate\Support\Facades\Auth::user();
        if (! $actor || $actor->role !== 'admin') {
            abort(403, 'Administrator access is required to manage distributor verification.');
        }

        $validated = $request->validate([
            'action' => 'required|in:approve,reject,suspend,restore',
            'contract_reference' => 'nullable|string|max:120',
            'contract_valid_from' => 'nullable|date',
            'contract_valid_until' => 'nullable|date|after_or_equal:contract_valid_from',
            'internal_notes' => 'nullable|string|max:2000',
            'reason' => 'required|string|max:500',
        ]);

        return \App\Support\SqliteSerializedWrite::run(function () use ($distributor, $actor, $validated) {
            $locked = Distributor::findOrFail($distributor->id);
            $previousStatus = (string) ($locked->verification_status ?? Distributor::STATUS_PUBLIC);
            $action = $validated['action'];
            $today = now()->toDateString();

            if ($action === 'approve') {
                if (($locked->source_type ?? Distributor::SOURCE_INTERNAL) !== Distributor::SOURCE_INTERNAL) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'source_type' => ['External public listings cannot be verified without converting to an internal contracted distributor record.'],
                    ]);
                }
                if (empty($validated['contract_reference']) || empty($validated['contract_valid_until']) || $validated['contract_valid_until'] < $today) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'contract_valid_until' => ['Approval requires an active contract reference and a non-expired contract validity date.'],
                    ]);
                }

                $locked->verification_status = Distributor::STATUS_VERIFIED;
                $locked->is_verified = true;
                $locked->contract_reference = $validated['contract_reference'];
                $locked->contract_valid_from = $validated['contract_valid_from'] ?? $today;
                $locked->contract_valid_until = $validated['contract_valid_until'];
                $locked->verified_at = now();
                $locked->verified_by = $actor->id;
                $locked->suspended_at = null;
            } elseif ($action === 'reject') {
                $locked->verification_status = Distributor::STATUS_REJECTED;
                $locked->is_verified = false;
                $locked->suspended_at = null;
            } elseif ($action === 'suspend') {
                $locked->verification_status = Distributor::STATUS_SUSPENDED;
                $locked->is_verified = false;
                $locked->suspended_at = now();
            } elseif ($action === 'restore') {
                if (($locked->source_type ?? Distributor::SOURCE_INTERNAL) !== Distributor::SOURCE_INTERNAL || ! $locked->hasActiveContract()) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'contract_valid_until' => ['Only internal distributors with an active, non-expired contract can be restored to verified status.'],
                    ]);
                }
                $locked->verification_status = Distributor::STATUS_VERIFIED;
                $locked->is_verified = true;
                $locked->suspended_at = null;
                $locked->verified_at = now();
                $locked->verified_by = $actor->id;
            }

            if (array_key_exists('internal_notes', $validated) && $validated['internal_notes'] !== null) {
                $locked->internal_notes = $validated['internal_notes'];
            }

            $locked->save();

            \App\Models\DistributorVerificationLog::create([
                'distributor_id' => $locked->id,
                'actor_id' => $actor->id,
                'action' => $action,
                'previous_status' => $previousStatus,
                'new_status' => $locked->verification_status,
                'contract_reference' => $locked->contract_reference,
                'contract_valid_until' => $locked->contract_valid_until,
                'reason' => $validated['reason'],
            ]);

            return redirect()->route('admin.distributors')->with('success', "Distributor '{$locked->business_name}' verification updated to '{$locked->verification_status}'.");
        });
    }

    /**
     * User Account Management Index.
     */
    public function users(Request $request)
    {
        $query = User::with(['farmerProfile', 'supplierOrganizations', 'fpoOrganizations', 'buyerProfile'])
            ->orderBy('id', 'desc');

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('search') && is_string($request->input('search'))) {
            $search = trim($request->input('search'));
            if ($search !== '') {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
                $query->where(function ($q) use ($escaped) {
                    $q->whereRaw("name LIKE ? ESCAPE '\\'", ["%{$escaped}%"])
                        ->orWhereRaw("email LIKE ? ESCAPE '\\'", ["%{$escaped}%"])
                        ->orWhereRaw("phone LIKE ? ESCAPE '\\'", ["%{$escaped}%"])
                        ->orWhereRaw("district LIKE ? ESCAPE '\\'", ["%{$escaped}%"]);
                });
            }
        }

        $users = $query->paginate(15)->withQueryString();

        $roleCounts = [
            'all' => User::count(),
            'farmer' => User::where('role', 'farmer')->count(),
            'supplier' => User::whereIn('role', ['supplier', 'distributor'])->count(),
            'buyer' => User::where('role', 'buyer')->count(),
            'fpo' => User::whereIn('role', ['fpo', 'cooperative'])->count(),
            'admin' => User::where('role', 'admin')->count(),
        ];

        return view('pages.admin-users', compact('users', 'roleCounts'));
    }

    /**
     * Update user account status (Activate / Suspend).
     */
    public function updateUserStatus(Request $request, User $user)
    {
        $validated = $request->validate([
            'status' => 'required|in:active,suspended',
            'rejection_reason' => 'nullable|string|max:500',
        ]);

        if ($user->isAdmin() && $user->id === Auth::id()) {
            return redirect()->back()->with('warning', 'You cannot suspend your own administrative account.');
        }

        $user->update([
            'status' => $validated['status'],
            'rejection_reason' => $validated['rejection_reason'] ?? null,
        ]);

        if ($validated['status'] === 'suspended') {
            $user->forceFill(['remember_token' => null])->save();
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        }

        $statusLabel = ucfirst($validated['status']);

        return redirect()->back()->with('success', "User account '{$user->name}' status updated to {$statusLabel}.");
    }

    /**
     * Supplier Organizations & Verification Queue.
     */
    public function suppliers(Request $request)
    {
        $query = SupplierOrganization::with(['supplierMembers.user', 'verifiedBy'])
            ->orderBy('id', 'desc');

        if ($request->filled('status')) {
            $query->where('verification_status', $request->input('status'));
        }

        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        if ($request->filled('search') && is_string($request->input('search'))) {
            $search = trim($request->input('search'));
            if ($search !== '') {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
                $query->where(function ($q) use ($escaped) {
                    $q->whereRaw("name LIKE ? ESCAPE '\\'", ["%{$escaped}%"])
                        ->orWhereRaw("authorized_representative_name LIKE ? ESCAPE '\\'", ["%{$escaped}%"])
                        ->orWhereRaw("district LIKE ? ESCAPE '\\'", ["%{$escaped}%"])
                        ->orWhereRaw("license_number LIKE ? ESCAPE '\\'", ["%{$escaped}%"]);
                });
            }
        }

        $suppliers = $query->paginate(15)->withQueryString();

        $statusCounts = [
            'all' => SupplierOrganization::count(),
            'pending' => SupplierOrganization::where('verification_status', SupplierOrganization::STATUS_PENDING)->count(),
            'approved' => SupplierOrganization::where('verification_status', SupplierOrganization::STATUS_APPROVED)->count(),
            'rejected' => SupplierOrganization::where('verification_status', SupplierOrganization::STATUS_REJECTED)->count(),
            'suspended' => SupplierOrganization::where('verification_status', SupplierOrganization::STATUS_SUSPENDED)->count(),
        ];

        return view('pages.admin-suppliers', compact('suppliers', 'statusCounts'));
    }

    /**
     * Review, approve, reject, or suspend supplier organization.
     */
    public function reviewSupplier(Request $request, SupplierOrganization $supplier)
    {
        $validated = $request->validate([
            'action' => 'required|in:approve,reject,suspend',
            'rejection_reason' => 'nullable|string|max:1000',
        ]);

        $admin = Auth::user();
        $action = $validated['action'];
        $newStatus = match ($action) {
            'approve' => SupplierOrganization::STATUS_APPROVED,
            'reject' => SupplierOrganization::STATUS_REJECTED,
            'suspend' => SupplierOrganization::STATUS_SUSPENDED,
        };

        $supplier->update([
            'verification_status' => $newStatus,
            'verified_at' => now(),
            'verified_by' => $admin?->id,
            'rejection_reason' => $validated['rejection_reason'] ?? null,
        ]);

        // Notify primary contact
        $primaryMember = $supplier->supplierMembers()->where('is_primary_contact', true)->first()
            ?? $supplier->supplierMembers()->first();

        if ($primaryMember && $primaryMember->user) {
            $primaryMember->user->notify(new SupplierVerificationStatusNotification(
                $supplier,
                $newStatus,
                $validated['rejection_reason'] ?? null
            ));
        }

        $actionLabel = ucfirst($action).'d';

        return redirect()->back()->with('success', "Supplier '{$supplier->name}' {$actionLabel} successfully.");
    }

    /**
     * FPO Cooperatives & Verification Queue.
     */
    public function fpos(Request $request)
    {
        $query = FpoOrganization::with(['fpoMembers.user', 'verifiedBy'])
            ->withCount('farmerMemberships')
            ->orderBy('id', 'desc');

        if ($request->filled('status')) {
            $query->where('verification_status', $request->input('status'));
        }

        if ($request->filled('search') && is_string($request->input('search'))) {
            $search = trim($request->input('search'));
            if ($search !== '') {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
                $query->where(function ($q) use ($escaped) {
                    $q->whereRaw("name LIKE ? ESCAPE '\\'", ["%{$escaped}%"])
                        ->orWhereRaw("registration_number LIKE ? ESCAPE '\\'", ["%{$escaped}%"])
                        ->orWhereRaw("authorized_representative_name LIKE ? ESCAPE '\\'", ["%{$escaped}%"])
                        ->orWhereRaw("district LIKE ? ESCAPE '\\'", ["%{$escaped}%"]);
                });
            }
        }

        $fpos = $query->paginate(15)->withQueryString();

        $statusCounts = [
            'all' => FpoOrganization::count(),
            'pending' => FpoOrganization::where('verification_status', FpoOrganization::STATUS_PENDING)->count(),
            'approved' => FpoOrganization::where('verification_status', FpoOrganization::STATUS_APPROVED)->count(),
            'rejected' => FpoOrganization::where('verification_status', FpoOrganization::STATUS_REJECTED)->count(),
            'suspended' => FpoOrganization::where('verification_status', FpoOrganization::STATUS_SUSPENDED)->count(),
        ];

        return view('pages.admin-fpos', compact('fpos', 'statusCounts'));
    }

    /**
     * Review, approve, reject, or suspend FPO organization.
     */
    public function reviewFpo(Request $request, FpoOrganization $fpo)
    {
        $validated = $request->validate([
            'action' => 'required|in:approve,reject,suspend',
            'rejection_reason' => 'nullable|string|max:1000',
        ]);

        $admin = Auth::user();
        $action = $validated['action'];
        $newStatus = match ($action) {
            'approve' => FpoOrganization::STATUS_APPROVED,
            'reject' => FpoOrganization::STATUS_REJECTED,
            'suspend' => FpoOrganization::STATUS_SUSPENDED,
        };

        $fpo->update([
            'verification_status' => $newStatus,
            'verified_at' => now(),
            'verified_by' => $admin?->id,
            'rejection_reason' => $validated['rejection_reason'] ?? null,
        ]);

        // Notify primary contact
        $primaryMember = $fpo->fpoMembers()->where('is_primary', true)->first()
            ?? $fpo->fpoMembers()->first();

        if ($primaryMember && $primaryMember->user) {
            $primaryMember->user->notify(new FpoVerificationStatusNotification(
                $fpo,
                $newStatus,
                $validated['rejection_reason'] ?? null
            ));
        }

        $actionLabel = ucfirst($action).'d';

        return redirect()->back()->with('success', "FPO '{$fpo->name}' {$actionLabel} successfully.");
    }

    /**
     * Buyer Procurement Organizations & Verification Queue.
     */
    public function buyers(Request $request)
    {
        $query = BuyerProfile::with(['user', 'verifiedBy'])
            ->orderBy('id', 'desc');

        if ($request->filled('status')) {
            $query->where('verification_status', $request->input('status'));
        }

        if ($request->filled('type')) {
            $query->where('buyer_type', $request->input('type'));
        }

        if ($request->filled('search') && is_string($request->input('search'))) {
            $search = trim($request->input('search'));
            if ($search !== '') {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
                $query->where(function ($q) use ($escaped) {
                    $q->whereRaw("company_name LIKE ? ESCAPE '\\'", ["%{$escaped}%"])
                        ->orWhereRaw("gst_number LIKE ? ESCAPE '\\'", ["%{$escaped}%"])
                        ->orWhereRaw("district LIKE ? ESCAPE '\\'", ["%{$escaped}%"])
                        ->orWhereHas('user', function ($uq) use ($escaped) {
                            $uq->whereRaw("name LIKE ? ESCAPE '\\'", ["%{$escaped}%"])
                                ->orWhereRaw("email LIKE ? ESCAPE '\\'", ["%{$escaped}%"])
                                ->orWhereRaw("phone LIKE ? ESCAPE '\\'", ["%{$escaped}%"]);
                        });
                });
            }
        }

        $buyers = $query->paginate(15)->withQueryString();

        $statusCounts = [
            'all' => BuyerProfile::count(),
            'pending' => BuyerProfile::where('verification_status', BuyerProfile::STATUS_PENDING)->count(),
            'verified' => BuyerProfile::where('verification_status', BuyerProfile::STATUS_APPROVED)->count(),
            'rejected' => BuyerProfile::where('verification_status', BuyerProfile::STATUS_REJECTED)->count(),
            'suspended' => BuyerProfile::where('verification_status', BuyerProfile::STATUS_SUSPENDED)->count(),
        ];

        return view('pages.admin-buyers', compact('buyers', 'statusCounts'));
    }

    /**
     * Review, approve, reject, or suspend Buyer profile.
     */
    public function reviewBuyer(Request $request, BuyerProfile $buyerProfile)
    {
        $validated = $request->validate([
            'action' => 'required|in:approve,reject,suspend',
            'rejection_reason' => 'nullable|string|max:1000',
        ]);

        $admin = Auth::user();
        $action = $validated['action'];
        $newStatus = match ($action) {
            'approve' => BuyerProfile::STATUS_APPROVED,
            'reject' => BuyerProfile::STATUS_REJECTED,
            'suspend' => BuyerProfile::STATUS_SUSPENDED,
        };

        $buyerProfile->update([
            'verification_status' => $newStatus,
            'verified_at' => now(),
            'verified_by' => $admin?->id,
            'rejection_reason' => $validated['rejection_reason'] ?? null,
        ]);

        if ($buyerProfile->user) {
            $buyerProfile->user->notify(new BuyerVerificationStatusNotification(
                $buyerProfile,
                $newStatus,
                $validated['rejection_reason'] ?? null
            ));
        }

        $actionLabel = $action === 'approve' ? 'Approved' : ucfirst($action).'d';

        return redirect()->back()->with('success', "Buyer '{$buyerProfile->company_name}' {$actionLabel} successfully.");
    }

    /**
     * Securely stream verification documents without public exposure.
     * Accessible only by authorized administrators or the respective profile owner.
     */
    public function streamVerificationDocument(Request $request, string $type, int $id): Response
    {
        $user = Auth::user();
        if (! $user) {
            abort(401, 'Authentication required to access verification records.');
        }

        $target = match ($type) {
            'supplier' => SupplierOrganization::findOrFail($id),
            'fpo' => FpoOrganization::findOrFail($id),
            'buyer' => BuyerProfile::findOrFail($id),
            'farmer' => FarmerProfile::findOrFail($id),
            default => abort(404, 'Invalid verification document type.'),
        };

        // Strict Authorization: Admin or Entity Owner
        $isAuthorized = false;
        if ($user->isAdmin()) {
            $isAuthorized = true;
        } elseif ($type === 'supplier') {
            $isAuthorized = $target->hasMember($user);
        } elseif ($type === 'fpo') {
            $isAuthorized = $target->hasStaffMember($user);
        } elseif ($type === 'buyer' || $type === 'farmer') {
            $isAuthorized = ($target->user_id === $user->id);
        }

        if (! $isAuthorized) {
            abort(403, 'Unauthorized access to confidential verification credentials.');
        }

        if (empty($target->document_path)) {
            abort(404, 'No verification document on file.');
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($target->document_path)) {
            abort(404, 'Verification document file could not be located in secure storage.');
        }

        $mime = $disk->mimeType($target->document_path) ?? 'application/octet-stream';

        return $disk->response($target->document_path, basename($target->document_path), [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
