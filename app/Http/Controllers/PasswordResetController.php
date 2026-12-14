<?php

namespace App\Http\Controllers;

use App\Models\BuyerMember;
use App\Models\BuyerOrganization;
use App\Models\FpoMember;
use App\Models\FpoOrganization;
use App\Models\LogisticsMember;
use App\Models\LogisticsOrganization;
use App\Models\OrganizationOwnerRecoveryRequest;
use App\Models\SupplierMember;
use App\Models\SupplierOrganization;
use App\Models\User;
use App\Notifications\PasswordResetLinkNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function showForgotForm(): View
    {
        return view('pages.auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if ($user) {
            $rawToken = Str::random(64);

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                [
                    'token' => Hash::make($rawToken),
                    'created_at' => now(),
                ]
            );

            $user->notify(new PasswordResetLinkNotification($rawToken, $user->email));
        }

        return redirect()->route('password.request')
            ->with('status', 'If an account matches that registered email address, password reset instructions have been issued.');
    }

    public function showResetForm(Request $request, string $token): View
    {
        return view('pages.auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $record = DB::table('password_reset_tokens')
            ->where('email', $validated['email'])
            ->first();

        if (! $record || ! Hash::check($validated['token'], $record->token)) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Invalid or expired password reset token.']);
        }

        if (Carbon::parse($record->created_at)->addMinutes(60)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'This password reset token has expired. Please request a new one.']);
        }

        $user = User::where('email', $validated['email'])->first();
        if (! $user) {
            return back()->withErrors(['email' => 'Account not found.']);
        }

        DB::transaction(function () use ($user, $validated): void {
            $user->update(['password' => Hash::make($validated['password'])]);
            DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
        });

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('login')
            ->with('role_message', 'Your password has been reset successfully. You may now sign in.');
    }

    public function showOrgRecoveryForm(): View
    {
        return view('pages.auth.org-recovery');
    }

    public function submitOrgRecovery(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'organization_type' => ['required', 'in:buyer,logistics,supplier,fpo'],
            'organization_identifier' => ['required', 'string', 'max:255'],
            'requester_name' => ['required', 'string', 'max:255'],
            'requester_email' => ['required', 'email', 'max:255'],
            'requester_phone' => ['nullable', 'string', 'max:30'],
            'reason' => ['required', 'string', 'max:2000'],
            'supporting_document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $orgId = $this->resolveOrganizationId($validated['organization_type'], $validated['organization_identifier']);
        if ($orgId === null) {
            return back()->withInput()->withErrors([
                'organization_identifier' => 'No matching organization found for the provided slug or registration/GST identifier.',
            ]);
        }

        $docPath = $request->file('supporting_document')->store('private/recovery_docs');

        $recovery = OrganizationOwnerRecoveryRequest::create([
            'request_number' => 'REC-'.date('Ymd').'-'.Str::upper(Str::random(5)),
            'organization_type' => $validated['organization_type'],
            'organization_id' => $orgId,
            'requester_user_id' => auth()->id(),
            'requester_name' => $validated['requester_name'],
            'requester_email' => $validated['requester_email'],
            'requester_phone' => $validated['requester_phone'] ?? null,
            'reason' => $validated['reason'],
            'supporting_document_path' => $docPath,
            'status' => OrganizationOwnerRecoveryRequest::STATUS_PENDING,
        ]);

        return redirect()->route('org.recovery.request')
            ->with('status', "Organization owner recovery request #{$recovery->request_number} has been submitted for NxtPerson Administrator review.");
    }

    protected function resolveOrganizationId(string $type, string $identifier): ?int
    {
        $term = trim($identifier);

        return match ($type) {
            'buyer' => BuyerOrganization::where('slug', $term)
                ->orWhere('registration_number', $term)
                ->orWhere('gst_number', $term)
                ->value('id'),
            'logistics' => LogisticsOrganization::where('slug', $term)
                ->orWhere('registration_number', $term)
                ->orWhere('gst_number', $term)
                ->value('id'),
            'supplier' => SupplierOrganization::where('slug', $term)
                ->orWhere('gst_number', $term)
                ->value('id'),
            'fpo' => FpoOrganization::where('slug', $term)
                ->orWhere('registration_number', $term)
                ->value('id'),
            default => null,
        };
    }

    /**
     * Transfer or grant owner access upon admin approval of a recovery request.
     */
    public static function grantRecoveredOwnerAccess(OrganizationOwnerRecoveryRequest $recovery, User $targetUser): void
    {
        DB::transaction(function () use ($recovery, $targetUser): void {
            if ($recovery->organization_type === 'buyer') {
                BuyerMember::updateOrCreate(
                    ['buyer_organization_id' => $recovery->organization_id, 'user_id' => $targetUser->id],
                    ['role_in_org' => BuyerMember::ROLE_OWNER, 'status' => BuyerMember::STATUS_ACTIVE, 'deactivated_at' => null]
                );
            } elseif ($recovery->organization_type === 'logistics') {
                LogisticsMember::updateOrCreate(
                    ['logistics_organization_id' => $recovery->organization_id, 'user_id' => $targetUser->id],
                    ['role_in_org' => LogisticsMember::ROLE_OWNER, 'status' => LogisticsMember::STATUS_ACTIVE, 'deactivated_at' => null]
                );
            } elseif ($recovery->organization_type === 'supplier') {
                SupplierMember::updateOrCreate(
                    ['supplier_organization_id' => $recovery->organization_id, 'user_id' => $targetUser->id],
                    ['role_in_org' => 'owner', 'is_primary_contact' => true]
                );
            } elseif ($recovery->organization_type === 'fpo') {
                FpoMember::updateOrCreate(
                    ['fpo_organization_id' => $recovery->organization_id, 'user_id' => $targetUser->id],
                    ['role_in_fpo' => 'admin', 'is_primary' => true]
                );
            }
        });
    }
}
