<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesFpo;
use App\Models\FarmerProfile;
use App\Models\FpoFarmerMembership;
use App\Models\FpoMember;
use App\Models\User;
use App\Notifications\AccountAwaitingApprovalNotification;
use App\Notifications\FpoFarmerMembershipNotification;
use App\Services\OrganizationMembershipService;
use App\Support\Reject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class FpoDashboardController extends Controller
{
    use ResolvesFpo;

    /**
     * FPO Cooperative Management Dashboard.
     */
    public function index()
    {
        $user = $this->getFpoUser();
        $organization = $this->getOrCreateFpoOrg($user);

        // Farmer memberships
        $memberships = $organization->farmerMemberships()
            ->with(['farmerUser.farmerProfile', 'farmerUser.produceLots'])
            ->orderBy('id', 'desc')
            ->paginate(10);

        $activeMemberCount = $organization->farmerMemberships()->where('status', 'active')->count();
        $totalAcreage = $organization->totalMemberAcreage();
        $memberCrops = $organization->distinctMemberCrops();

        $staff = FpoMember::with('user')->where('fpo_organization_id', $organization->id)->orderByDesc('is_primary')->get();

        return view('pages.fpo-dashboard', compact(
            'organization',
            'staff',
            'memberships',
            'activeMemberCount',
            'totalAcreage',
            'memberCrops'
        ));
    }

    /**
     * Update FPO organization profile.
     */
    public function updateProfile(Request $request)
    {
        $user = $this->getFpoUser();
        $organization = $this->getOrCreateFpoOrg($user);

        if ($user->id) {
            $this->authorize('update', $organization);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'organization_type' => ['required', 'string', 'max:100'],
            'registration_number' => ['required', 'string', 'max:50'],
            'incorporation_year' => ['nullable', 'integer', 'min:1950', 'max:'.date('Y')],
            'description' => ['nullable', 'string', 'max:2000'],
            'registered_address' => ['required', 'string', 'max:500'],
            'village' => ['nullable', 'string', 'max:100'],
            'taluka' => ['nullable', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:10'],
            'authorized_representative_name' => ['required', 'string', 'max:255'],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => ['required', 'string', 'min:10', 'max:20'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
            'ifsc_code' => ['nullable', 'string', 'max:20'],
        ]);

        $organization->update($validated);

        return redirect()->back()->with('role_message', 'FPO organization profile updated successfully.');
    }

    /**
     * Enroll or link farmer to FPO organization.
     */
    public function addFarmerMember(Request $request)
    {
        $user = $this->getFpoUser();
        $organization = $this->getOrCreateFpoOrg($user);

        if ($user->id) {
            $this->authorize('manageMembers', $organization);
        }

        $validated = $request->validate([
            'farmer_identifier' => ['nullable', 'string', 'max:255'],
            'farmer_name' => ['nullable', 'string', 'max:255'],
            'farmer_phone' => ['nullable', 'string', 'min:10', 'max:20'],
            'farmer_email' => ['nullable', 'email', 'max:255'],
            'member_code' => ['nullable', 'string', 'max:30'],
            'share_units' => ['required', 'integer', 'min:1', 'max:1000'],
            'total_acreage' => ['nullable', 'numeric', 'min:0'],
            'crops' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $farmerUser = null;
        $cleanIdentifierPhone = '';
        if ($request->filled('farmer_identifier')) {
            $identifier = trim($request->input('farmer_identifier'));
            $cleanIdentifierPhone = preg_replace('/[^0-9]/', '', $identifier);
            $farmerUser = User::where('id', $identifier)
                ->orWhere('email', $identifier)
                ->when(strlen($cleanIdentifierPhone) >= 10, fn ($q) => $q->orWhere('phone', $cleanIdentifierPhone))
                ->first();
        }

        if (! $farmerUser && $request->filled('farmer_phone')) {
            $cleanPhone = preg_replace('/[^0-9]/', '', $validated['farmer_phone']);
            $farmerUser = User::where('phone', $cleanPhone)->first();
        }

        // Find or create farmer user if not found
        if (! $farmerUser) {
            $name = $validated['farmer_name'] ?? 'Member Farmer';
            $phone = ! empty($validated['farmer_phone'])
                ? preg_replace('/[^0-9]/', '', $validated['farmer_phone'])
                : $cleanIdentifierPhone;
            Reject::if(strlen($phone) < 10, 'farmer_identifier', 'No farmer matches that entry. Enter the farmer\'s 10-digit mobile number to add a new one.');

            $farmerUser = User::create([
                'name' => $name,
                'email' => $validated['farmer_email'] ?? "farmer.{$phone}@fpo.nxtperson.farm",
                'phone' => $phone,
                'role' => 'farmer',
                'status' => 'active',
                'district' => $organization->district,
                'state' => $organization->state,
                'password' => Hash::make(Str::random(16)),
            ]);
        }

        Reject::if(! $farmerUser->isFarmer(), 'farmer_identifier', 'That account is not a farmer account.');

        // Ensure farmer has farm profile
        if (! $farmerUser->farmerProfile()->exists()) {
            $farmerProfile = FarmerProfile::create([
                'user_id' => $farmerUser->id,
                'farm_name' => "{$farmerUser->name}'s Farm",
                'district' => $organization->district,
                'state' => $organization->state,
                'total_acreage' => $validated['total_acreage'] ?? 0,
                'cultivated_acreage' => $validated['total_acreage'] ?? 0,
                'crops_cultivated' => empty($validated['crops']) ? null : array_map('trim', explode(',', $validated['crops'])),
            ]);
            Notification::send(User::where('role', 'admin')->get(), new AccountAwaitingApprovalNotification($farmerProfile));
        }

        // Generate member code if not provided
        $code = $validated['member_code'] ?? ('MEM-'.strtoupper(Str::random(6)));

        // Create or update membership linkage
        $membership = FpoFarmerMembership::updateOrCreate(
            ['fpo_organization_id' => $organization->id, 'farmer_user_id' => $farmerUser->id],
            [
                'member_code' => $code,
                'share_units' => $validated['share_units'],
                'status' => 'active',
                'joined_at' => now()->toDateString(),
                'notes' => $validated['notes'] ?? null,
            ]
        );

        // Send notification to farmer
        $farmerUser->notify(new FpoFarmerMembershipNotification($membership, 'registered'));

        return redirect()->back()->with('role_message', "Farmer '{$farmerUser->name}' enrolled in {$organization->name} (Code: {$code}).");
    }

    /**
     * Toggle farmer membership status.
     */
    public function updateMemberStatus(Request $request, FpoFarmerMembership $membership)
    {
        $user = $this->getFpoUser();
        $organization = $this->getOrCreateFpoOrg($user);

        if ($user->id) {
            $this->authorize('manageMembers', $organization);
        }

        abort_if($membership->fpo_organization_id !== $organization->id, 403, 'Unauthorized action on another organization.');

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:active,pending,inactive'],
        ]);

        $membership->update(['status' => $validated['status']]);

        if ($membership->farmerUser) {
            $membership->farmerUser->notify(new FpoFarmerMembershipNotification(
                $membership,
                $validated['status'] === 'active' ? 'updated' : 'deactivated'
            ));
        }

        return redirect()->back()->with('role_message', "Membership status for {$membership->farmerUser->name} updated to {$validated['status']}.");
    }

    /**
     * Add a second person to the FPO team, needed because whoever tests quality may not approve it.
     */
    public function addStaffMember(Request $request, OrganizationMembershipService $service)
    {
        $organization = $this->getOrCreateFpoOrg($this->getFpoUser());
        $this->authorize('manageMembers', $organization);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'min:10', 'max:20'],
            'role_in_fpo' => ['required', 'string', 'in:'.implode(',', [FpoMember::ROLE_STAFF, FpoMember::ROLE_CEO, FpoMember::ROLE_BOARD_DIRECTOR])],
        ]);

        $person = $service->findOrCreateTeamUser($validated, 'fpo', $organization->district, $organization->state);
        Reject::if(FpoMember::where('user_id', $person->id)->exists(), 'email', 'This person is already on an FPO team.');

        FpoMember::create([
            'fpo_organization_id' => $organization->id,
            'user_id' => $person->id,
            'role_in_fpo' => $validated['role_in_fpo'],
            'status' => FpoMember::STATUS_ACTIVE,
            'is_primary' => false,
        ]);

        return redirect()->back()->with('role_message', "{$person->name} added. They can set their password with 'Forgot password' on the login page.");
    }

    /**
     * Explicitly deactivate, suspend, or reactivate an FPO staff/leadership member.
     */
    public function updateStaffMemberStatus(Request $request, FpoMember $member, OrganizationMembershipService $service)
    {
        $user = $this->getFpoUser();
        $organization = $this->getOrCreateFpoOrg($user);

        if ($user->id) {
            $this->authorize('manageMembers', $organization);
        }

        abort_if($member->fpo_organization_id !== $organization->id, 403, 'Unauthorized action on another organization.');

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', FpoMember::ALLOWED_STATUSES)],
            'role_in_fpo' => ['nullable', 'string', 'in:'.implode(',', FpoMember::ALLOWED_ROLES)],
        ]);

        if ($member->is_primary && $validated['status'] !== FpoMember::STATUS_ACTIVE) {
            return redirect()->back()->with('warning', 'Primary FPO contact cannot be deactivated. Reassign primary contact first.');
        }

        $service->updateFpoMembership($member, $validated['role_in_fpo'] ?? null, $validated['status'], Auth::user());

        return redirect()->back()->with('role_message', "Staff member status updated to {$validated['status']}.");
    }
}
