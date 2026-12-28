<?php

namespace App\Http\Controllers;

use App\Models\Distributor;
use App\Models\ProductCategory;
use App\Services\Distributors\GooglePlacesDistributorProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class DistributorController extends Controller
{
    /**
     * Display searchable distributor directory separating Public Listings
     * from NxtPerson Verified contracted distributors.
     */
    public function index(Request $request, GooglePlacesDistributorProvider $googlePlaces)
    {
        $hasVerificationSchema = Schema::hasColumn('distributors', 'verification_status');
        $query = Distributor::with('products')->where('is_active', true);

        if ($request->filled('pincode')) {
            $pincode = trim((string) $request->input('pincode'));
            $query->where('pincode', 'like', "{$pincode}%");
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            if ($search !== 'pincode') {
                $query->where(function ($q) use ($search, $hasVerificationSchema): void {
                    $q->where('pincode', 'like', "{$search}%")
                        ->orWhere('district', 'like', "%{$search}%")
                        ->orWhere('taluka', 'like', "%{$search}%")
                        ->orWhere('business_name', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                    if ($hasVerificationSchema) {
                        $q->orWhere('city', 'like', "%{$search}%")
                            ->orWhere('state', 'like', "%{$search}%");
                    }
                });
            }
        }

        if ($request->filled('state') && $hasVerificationSchema) {
            $query->where('state', trim((string) $request->input('state')));
        }

        if ($request->filled('district')) {
            $query->where('district', trim((string) $request->input('district')));
        }

        if ($request->filled('city') && $hasVerificationSchema) {
            $query->where('city', 'like', '%'.trim((string) $request->input('city')).'%');
        }

        if ($request->filled('category')) {
            $query->whereJsonContains('authorized_categories', (string) $request->input('category'));
        }

        $verifiedOnly = $request->boolean('verified_only');
        if ($verifiedOnly) {
            if ($hasVerificationSchema) {
                $query->nxtPersonVerified();
            } else {
                // Without the contract-verification schema, no listing may be presented as contract-verified.
                $query->whereRaw('1 = 0');
            }
        }

        $distributors = $query->orderBy('district')
            ->orderBy('business_name')
            ->paginate(12)
            ->withQueryString();

        $districts = ['Rajkot', 'Anand', 'Banaskantha', 'Surat', 'Mehsana', 'Junagadh', 'Ahmedabad'];
        $states = $hasVerificationSchema
            ? Distributor::where('is_active', true)->whereNotNull('state')->distinct()->orderBy('state')->pluck('state')->all()
            : ['Gujarat'];
        $categories = ProductCategory::all();
        $googlePlacesEnabled = $googlePlaces->isEnabled();

        return view('pages.distributors-directory', compact(
            'distributors',
            'districts',
            'states',
            'categories',
            'verifiedOnly',
            'hasVerificationSchema',
            'googlePlacesEnabled'
        ));
    }
}
