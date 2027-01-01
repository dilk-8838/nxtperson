<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesSupplier;
use App\Models\Distributor;
use App\Models\SupplierMember;
use App\Models\User;
use App\Services\OrganizationMembershipService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SupplierDashboardController extends Controller
{
    use ResolvesSupplier;

    /**
     * Supplier Business Dashboard (DASH-007).
     */
    public function index(Request $request)
    {
        return $this->renderOperationsDashboard($request, 'supplier');
    }

    /**
     * Dedicated Distributor Operations Centre (DASH-005).
     * Reuses Supplier backend, organization, models and permissions verbatim.
     */
    public function distributorIndex(Request $request)
    {
        return $this->renderOperationsDashboard($request, 'distributor');
    }

    protected function renderOperationsDashboard(Request $request, string $mode)
    {
        $user = $this->getSupplierUser();
        $organization = $this->getOrCreateSupplierOrg($user);

        $dashboard = app(\App\Services\Dashboard\SupplierMetricsProvider::class)->viewData($user, $organization, $request, $mode);

        return view('pages.supplier-dashboard', compact(
            'dashboard',
            'organization'
        ));
    }

    /**
     * Update supplier business organization profile.
     */
    public function updateProfile(Request $request)
    {
        $user = $this->getSupplierUser();
        $organization = $this->getOrCreateSupplierOrg($user);

        // Authorization check via policy
        if ($user->id) {
            $this->authorize('update', $organization);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:2000'],
            'gst_number' => ['nullable', 'string', 'max:30'],
            'license_number' => ['nullable', 'string', 'max:50'],
            'authorized_representative_name' => ['required', 'string', 'max:255'],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => ['required', 'string', 'min:10', 'max:20'],
            'operating_address' => ['required', 'string', 'max:500'],
            'district' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:10'],
        ]);

        $organization->update($validated);

        return redirect()->back()->with('role_message', 'Supplier organization profile updated successfully.');
    }

    /**
     * Add authorized team member to supplier business.
     */
    public function addMember(Request $request)
    {
        $user = $this->getSupplierUser();
        $organization = $this->getOrCreateSupplierOrg($user);

        if ($user->id) {
            $this->authorize('manageMembers', $organization);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'min:10', 'max:20'],
            'role_in_org' => ['required', 'string', 'in:manager,sales_rep,operations'],
        ]);

        $memberUser = User::firstOrCreate(
            ['email' => $validated['email']],
            [
                'name' => $validated['name'],
                'phone' => preg_replace('/[^0-9]/', '', $validated['phone']),
                'role' => 'supplier',
                'status' => 'active',
                'district' => $organization->district,
                'state' => $organization->state,
                'password' => Hash::make(Str::random(16)),
            ]
        );

        $existingMember = SupplierMember::where('supplier_organization_id', $organization->id)
            ->where('user_id', $memberUser->id)
            ->first();

        if ($existingMember) {
            $message = $existingMember->status !== SupplierMember::STATUS_ACTIVE
                ? 'This user already has an inactive or suspended membership record in this organization. Use the member status action to explicitly reactivate or update their role.'
                : 'This user is already an active member of this organization. Use the member status action to update their role or status.';

            return redirect()->back()
                ->withErrors(['email' => $message])
                ->with('warning', $message);
        }

        SupplierMember::create([
            'supplier_organization_id' => $organization->id,
            'user_id' => $memberUser->id,
            'role_in_org' => $validated['role_in_org'],
            'status' => SupplierMember::STATUS_ACTIVE,
            'is_primary_contact' => false,
            'deactivated_at' => null,
        ]);

        return redirect()->back()->with('role_message', "Team member '{$validated['name']}' added to supplier organization.");
    }

    /**
     * Deactivate (never physically delete) an authorized team member from supplier business.
     */
    public function removeMember(Request $request, SupplierMember $member, OrganizationMembershipService $service)
    {
        $user = $this->getSupplierUser();
        $organization = $this->getOrCreateSupplierOrg($user);

        if ($user->id) {
            $this->authorize('manageMembers', $organization);
        }

        if ($member->supplier_organization_id !== $organization->id) {
            abort(403, 'Unauthorized action on another organization.');
        }

        if ($member->is_primary_contact) {
            return redirect()->back()->with('warning', 'Primary contact cannot be deactivated. Reassign primary contact first.');
        }

        $service->updateSupplierMembership($member, null, SupplierMember::STATUS_INACTIVE, Auth::user());

        return redirect()->back()->with('role_message', 'Team member deactivated from organization. Historical records preserved.');
    }

    /**
     * Explicitly deactivate, suspend, reactivate, or update role for a supplier team member.
     */
    public function updateMemberStatus(Request $request, SupplierMember $member, OrganizationMembershipService $service)
    {
        $user = $this->getSupplierUser();
        $organization = $this->getOrCreateSupplierOrg($user);

        if ($user->id) {
            $this->authorize('manageMembers', $organization);
        }

        if ($member->supplier_organization_id !== $organization->id) {
            abort(403, 'Unauthorized action on another organization.');
        }

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', SupplierMember::ALLOWED_STATUSES)],
            'role_in_org' => ['nullable', 'string', 'in:'.implode(',', SupplierMember::ALLOWED_ROLES)],
        ]);

        if ($member->is_primary_contact && $validated['status'] !== SupplierMember::STATUS_ACTIVE) {
            return redirect()->back()->with('warning', 'Primary contact cannot be deactivated. Reassign primary contact first.');
        }

        $service->updateSupplierMembership($member, $validated['role_in_org'] ?? null, $validated['status'], Auth::user());

        return redirect()->back()->with('role_message', "Team member status updated to {$validated['status']}.");
    }
}
