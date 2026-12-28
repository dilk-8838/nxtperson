<?php

namespace App\Http\Controllers;

use App\Services\PolicyRegistryService;
use Illuminate\Support\Facades\Auth;

class PolicyController extends Controller
{
    public function index(PolicyRegistryService $policyRegistry)
    {
        $grouped = $policyRegistry->groupedByCategory();
        $isAdminReviewer = Auth::check() && Auth::user()->role === 'admin';

        return view('pages.policies.index', compact('grouped', 'isAdminReviewer'));
    }

    public function show(string $slug, PolicyRegistryService $policyRegistry)
    {
        $policy = $policyRegistry->findBySlug($slug);
        if (! $policy) {
            abort(404);
        }

        $isAdminReviewer = Auth::check() && Auth::user()->role === 'admin';
        $isPublished = ($policy['status'] ?? 'draft') === 'approved';
        $canViewDraft = $isPublished || $isAdminReviewer;
        $related = $policyRegistry->related($slug);

        return view('pages.policies.show', compact('policy', 'related', 'isPublished', 'isAdminReviewer', 'canViewDraft'));
    }
}
