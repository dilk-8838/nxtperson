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
use App\Support\ReferenceNumber;
use App\Support\SqliteSerializedWrite;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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

        $normalizedEmail = strtolower(trim($validated['email']));
        $user = User::whereRaw('LOWER(TRIM(email)) = ?', [$normalizedEmail])->first();

        if ($user) {
            $user->notify(new PasswordResetLinkNotification(self::issueToken($user), $user->email));
        }

        return redirect()->route('password.request')
            ->with('status', 'If an account matches that registered email address, password reset instructions have been issued.');
    }

    /**
     * Replace any earlier token of this user and return the new one. Only its hash is stored.
     */
    public static function issueToken(User $user): string
    {
        $rawToken = Str::random(64);
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => Hash::make($rawToken), 'created_at' => now()]
        );

        return $rawToken;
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

        $normalizedEmail = strtolower(trim($validated['email']));

        $record = DB::table('password_reset_tokens')
            ->whereRaw('LOWER(TRIM(email)) = ?', [$normalizedEmail])
            ->first();

        if (! $record || ! Hash::check($validated['token'], $record->token)) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Invalid or expired password reset token.']);
        }

        $user = User::whereRaw('LOWER(TRIM(email)) = ?', [$normalizedEmail])->first();
        $validMinutes = $user?->isAwaitingSetup() ? 24 * 60 : 60;
        if (Carbon::parse($record->created_at)->addMinutes($validMinutes)->isPast()) {
            DB::table('password_reset_tokens')->whereRaw('LOWER(TRIM(email)) = ?', [$normalizedEmail])->delete();

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'This password reset token has expired. Please request a new one.']);
        }

        if (! $user) {
            return back()->withErrors(['email' => 'Account not found.']);
        }

        DB::transaction(function () use ($user, $normalizedEmail, $validated): void {
            $user->forceFill([
                'password' => Hash::make($validated['password']),
                'remember_token' => null,
                'status' => $user->isAwaitingSetup() ? 'active' : $user->status,
            ])->save();
            DB::table('password_reset_tokens')->whereRaw('LOWER(TRIM(email)) = ?', [$normalizedEmail])->delete();
            if (\Illuminate\Support\Facades\Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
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
            'recovery_mode' => ['nullable', 'in:additional_owner,compromised_owner'],
            'compromised_owner_email' => ['nullable', 'email', 'max:255'],
            'supporting_document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $genericMessage = 'If the provided organization details match our records, a recovery request has been queued for NxtPerson Administrator review.';

        $normalizedEmail = strtolower(trim($validated['requester_email']));

        $orgId = $this->resolveOrganizationId($validated['organization_type'], $validated['organization_identifier']);
        if ($orgId === null) {
            return redirect()->route('org.recovery.request')->with('status', $genericMessage);
        }

        // Store file outside SQLite write lock on explicit private 'local' disk.
        $docPath = $request->file('supporting_document')->store('recovery_docs', 'local');
        if ($docPath === false || $docPath === '') {
            return back()->withInput($request->except('supporting_document'))
                ->withErrors(['supporting_document' => 'Unable to store the supporting document securely. Please try again.']);
        }

        try {
            $created = SqliteSerializedWrite::run(function () use ($validated, $normalizedEmail, $orgId, $docPath): bool {
                $duplicatePending = OrganizationOwnerRecoveryRequest::where('organization_type', $validated['organization_type'])
                    ->where('organization_id', $orgId)
                    ->whereRaw('LOWER(TRIM(requester_email)) = ?', [$normalizedEmail])
                    ->where('status', OrganizationOwnerRecoveryRequest::STATUS_PENDING)
                    ->exists();

                if ($duplicatePending) {
                    return false;
                }

                OrganizationOwnerRecoveryRequest::create([
                    'request_number' => ReferenceNumber::make('REC'),
                    'organization_type' => $validated['organization_type'],
                    'organization_id' => $orgId,
                    'requester_user_id' => auth()->id(),
                    'requester_name' => trim($validated['requester_name']),
                    'requester_email' => $normalizedEmail,
                    'requester_phone' => isset($validated['requester_phone']) ? trim($validated['requester_phone']) : null,
                    'reason' => $validated['reason'],
                    'supporting_document_path' => $docPath,
                    'status' => OrganizationOwnerRecoveryRequest::STATUS_PENDING,
                    'recovery_mode' => $validated['recovery_mode'] ?? OrganizationOwnerRecoveryRequest::MODE_ADDITIONAL_OWNER,
                    'compromised_owner_email' => isset($validated['compromised_owner_email'])
                        ? strtolower(trim($validated['compromised_owner_email']))
                        : null,
                ]);

                return true;
            });

            if (! $created) {
                Storage::disk('local')->delete($docPath);
            }
        } catch (QueryException $e) {
            Storage::disk('local')->delete($docPath);
            if (! str_contains(strtolower($e->getMessage()), 'unique')) {
                throw $e;
            }
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($docPath);
            throw $e;
        }

        return redirect()->route('org.recovery.request')->with('status', $genericMessage);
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
                $hasPrimary = SupplierMember::where('supplier_organization_id', $recovery->organization_id)
                    ->where('status', SupplierMember::STATUS_ACTIVE)
                    ->where('is_primary_contact', true)
                    ->where('user_id', '!=', $targetUser->id)
                    ->exists();
                SupplierMember::updateOrCreate(
                    ['supplier_organization_id' => $recovery->organization_id, 'user_id' => $targetUser->id],
                    ['role_in_org' => 'owner', 'is_primary_contact' => ! $hasPrimary, 'status' => SupplierMember::STATUS_ACTIVE, 'deactivated_at' => null]
                );
            } elseif ($recovery->organization_type === 'fpo') {
                $hasPrimary = FpoMember::where('fpo_organization_id', $recovery->organization_id)
                    ->where('status', FpoMember::STATUS_ACTIVE)
                    ->where('is_primary', true)
                    ->where('user_id', '!=', $targetUser->id)
                    ->exists();
                FpoMember::updateOrCreate(
                    ['fpo_organization_id' => $recovery->organization_id, 'user_id' => $targetUser->id],
                    ['role_in_fpo' => 'admin', 'is_primary' => ! $hasPrimary, 'status' => FpoMember::STATUS_ACTIVE, 'deactivated_at' => null]
                );
            }
        });
    }
}
