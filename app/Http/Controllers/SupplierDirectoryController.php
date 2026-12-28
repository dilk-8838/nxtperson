<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\SupplierEnquiry;
use App\Models\SupplierOrganization;
use App\Notifications\SupplierEnquiryNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class SupplierDirectoryController extends Controller
{
    /**
     * Browse verified commercial suppliers and input distributors.
     */
    public function index(Request $request)
    {
        $query = SupplierOrganization::withCount(['products' => function ($q) {
            $q->where('is_active', true)->where('is_available', true);
        }])
            ->where('verification_status', SupplierOrganization::STATUS_APPROVED)
            ->orderBy('name');

        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        if ($request->filled('district')) {
            $query->where('district', $request->input('district'));
        }

        if ($request->filled('search')) {
            $term = trim($request->input('search'));
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhere('authorized_representative_name', 'like', "%{$term}%");
            });
        }

        $suppliers = $query->paginate(12)->withQueryString();

        $categories = [
            'seeds' => 'Certified Seeds',
            'fertilizer' => 'Crop Nutrients & Fertilizer',
            'crop_protection' => 'Crop Protection & Bio-pesticides',
            'equipment' => 'Farm Machinery & Micro-Irrigation',
            'multi_category' => 'Multi-Category Agricultural Input Distributor',
        ];

        $districts = ['Rajkot', 'Anand', 'Banaskantha', 'Surat', 'Mehsana', 'Junagadh', 'Ahmedabad', 'Kheda', 'Vadodara', 'Amreli', 'Bhavnagar', 'Patan'];

        return view('pages.supplier-directory-index', compact('suppliers', 'categories', 'districts'));
    }

    /**
     * View public verified supplier organization profile and product offerings.
     */
    public function show(SupplierOrganization $supplierOrganization)
    {
        $user = Auth::user();

        // Prospective buyers can only view approved suppliers. Admins and org members may view anytime.
        if (! $supplierOrganization->isApproved()) {
            if (! $user || (! $user->isAdmin() && ! $supplierOrganization->hasMember($user))) {
                abort(404, 'Supplier organization profile is not publicly available.');
            }
        }

        $products = $supplierOrganization->products()
            ->with(['category', 'manufacturer'])
            ->where('is_active', true)
            ->where('is_available', true)
            ->orderBy('name')
            ->paginate(8, ['*'], 'catalog_page');

        return view('pages.supplier-directory-show', compact('supplierOrganization', 'products'));
    }

    /**
     * Submit commercial trade enquiry to an approved supplier.
     */
    public function storeEnquiry(Request $request, SupplierOrganization $supplierOrganization)
    {
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login')->with('error', 'Please sign in to send an enquiry.');
        }

        if ($user->isSuspended()) {
            abort(403, 'Your account is suspended and cannot submit enquiries.');
        }

        if (! $supplierOrganization->isApproved()) {
            abort(404);
        }

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'product_id' => ['nullable', 'exists:products,id'],
            'target_quantity' => ['nullable', 'numeric', 'min:0.01'],
            'target_unit' => ['nullable', 'string', 'max:30'],
        ]);

        if (! empty($validated['product_id'])) {
            $belongsToSupplier = \App\Models\Product::where('id', $validated['product_id'])
                ->where('supplier_organization_id', $supplierOrganization->id)
                ->exists();
            if (! $belongsToSupplier) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'product_id' => 'The selected product does not belong to this supplier organization.',
                ]);
            }
        }

        $enquiryNumber = 'ENQ-'.date('Ymd').'-'.strtoupper(Str::random(6));

        $enquiry = SupplierEnquiry::create([
            'enquiry_number' => $enquiryNumber,
            'supplier_organization_id' => $supplierOrganization->id,
            'buyer_id' => $user->id,
            'product_id' => $validated['product_id'] ?? null,
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'target_quantity' => $validated['target_quantity'] ?? null,
            'target_unit' => $validated['target_unit'] ?? 'unit',
            'status' => SupplierEnquiry::STATUS_OPEN,
        ]);

        // Dispatch notification to active supplier team members only
        foreach ($supplierOrganization->users()->wherePivot('status', \App\Models\SupplierMember::STATUS_ACTIVE)->get() as $member) {
            $member->notify(new SupplierEnquiryNotification($enquiry));
        }

        return redirect()->route('suppliers.directory.show', $supplierOrganization->slug)
            ->with('success', "Your commercial enquiry #{$enquiryNumber} has been delivered to {$supplierOrganization->name}.");
    }
}
