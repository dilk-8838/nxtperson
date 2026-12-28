<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Distributor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DistributorLookupApiController extends Controller
{
    /**
     * Query verified distributors by pincode, district, category, or manufacturer.
     */
    public function lookup(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'pincode' => ['nullable', 'string', 'digits:6'],
            'district' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'manufacturer_id' => ['nullable', 'integer', 'exists:manufacturers,id'],
            'search' => ['nullable', 'string', 'max:100'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid filter parameters provided.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $query = Distributor::where('is_active', true);

        if ($request->filled('pincode')) {
            $query->where('pincode', $request->input('pincode'));
        }

        if ($request->filled('district')) {
            $query->where('district', $request->input('district'));
        }

        if ($request->filled('category')) {
            $cat = $request->input('category');
            $query->where(function ($q) use ($cat) {
                $q->whereJsonContains('authorized_categories', $cat)
                    ->orWhere('authorized_categories', 'like', "%{$cat}%");
            });
        }

        if ($request->filled('manufacturer_id')) {
            $mfgId = (int) $request->input('manufacturer_id');
            $query->whereHas('products', function ($q) use ($mfgId) {
                $q->where('manufacturer_id', $mfgId);
            });
        }

        if ($request->filled('search')) {
            $term = trim($request->input('search'));
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('business_name', 'like', "%{$term}%")
                    ->orWhere('address', 'like', "%{$term}%")
                    ->orWhere('taluka', 'like', "%{$term}%");
            });
        }

        $limit = (int) $request->input('limit', 20);
        $distributors = $query->orderBy('name')->take($limit)->get();

        return response()->json([
            'success' => true,
            'total' => $distributors->count(),
            'message' => $distributors->isEmpty()
                ? 'No authorized distributors found for the specified criteria.'
                : 'Authorized distributors retrieved successfully.',
            'data' => $distributors->map(function (Distributor $d) {
                $contactPublic = array_key_exists('contact_public', $d->getAttributes())
                    ? (bool) $d->contact_public
                    : true;

                return [
                    'id' => $d->id,
                    'name' => $d->name,
                    'business_name' => $d->business_name,
                    'license_number' => $d->license_number,
                    'district' => $d->district,
                    'taluka' => $d->taluka,
                    'address' => $d->address,
                    'pincode' => $d->pincode,
                    'phone' => $contactPublic ? $d->phone : null,
                    'whatsapp' => $contactPublic ? $d->whatsapp : null,
                    'authorized_categories' => $d->authorized_categories,
                    'featured_brands' => $d->featured_brands,
                    'is_verified' => (bool) $d->is_verified,
                    'is_nxtperson_verified' => $d->isNxtPersonVerified(),
                ];
            }),
        ]);
    }
}
