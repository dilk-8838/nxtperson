<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\BuyerProfile;
use App\Models\FarmerProfile;
use App\Models\FpoMember;
use App\Models\FpoOrganization;
use App\Models\SupplierMember;
use App\Models\SupplierOrganization;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Isolated synthetic fixture seeder for K38-B authenticated browser & PHPUnit QA.
 *
 * Security guarantees:
 * - Strictly refuses to execute outside APP_ENV=testing.
 * - Requires sqlite connection with empty DB_URL and exact resolved DB path (rejects live
 *   database.sqlite and requires non-:memory: files to live inside sys_get_temp_dir()).
 * - Verifies PRAGMA database_list (including :memory: and attached DBs).
 * - Creates active synthetic org memberships for supplier, distributor, and fpo so their
 *   authorized portals return HTTP 200 instead of 403.
 * - Uses reserved .invalid synthetic domains and fresh per-run random passwords.
 * - Optional secure credential handoff: if K38_CREDENTIAL_FILE is set AND resolves inside
 *   sys_get_temp_dir() (never a symlink, never inside the repo), writes JSON with mode 0600.
 */
final class K38SyntheticAuthQaSeeder extends Seeder
{
    /**
     * @return list<array{key: string, email: string, name: string, role: string, status: string, expected_home: string}>
     */
    public static function fixtureDefinitions(): array
    {
        return [
            ['key' => 'farmer', 'email' => 'qa.farmer@example.invalid', 'name' => 'QA Synthetic Farmer', 'role' => 'farmer', 'status' => 'active', 'expected_home' => '/farmer/dashboard'],
            ['key' => 'distributor', 'email' => 'qa.distributor@example.invalid', 'name' => 'QA Synthetic Distributor', 'role' => 'distributor', 'status' => 'active', 'expected_home' => '/distributor/dashboard'],
            ['key' => 'supplier', 'email' => 'qa.supplier@example.invalid', 'name' => 'QA Synthetic Supplier', 'role' => 'supplier', 'status' => 'active', 'expected_home' => '/supplier/dashboard'],
            ['key' => 'fpo', 'email' => 'qa.fpo@example.invalid', 'name' => 'QA Synthetic FPO', 'role' => 'fpo', 'status' => 'active', 'expected_home' => '/fpo/dashboard'],
            ['key' => 'buyer', 'email' => 'qa.buyer@example.invalid', 'name' => 'QA Synthetic Buyer', 'role' => 'buyer', 'status' => 'active', 'expected_home' => '/buyer/dashboard'],
            ['key' => 'admin', 'email' => 'qa.admin@example.invalid', 'name' => 'QA Synthetic Admin', 'role' => 'admin', 'status' => 'active', 'expected_home' => '/admin'],
            ['key' => 'pending_farmer', 'email' => 'qa.pending@example.invalid', 'name' => 'QA Synthetic Pending', 'role' => 'farmer', 'status' => 'pending', 'expected_home' => '/farmer/dashboard'],
            ['key' => 'suspended', 'email' => 'qa.suspended@example.invalid', 'name' => 'QA Synthetic Suspended', 'role' => 'farmer', 'status' => 'suspended', 'expected_home' => '/login'],
        ];
    }

    public function run(): void
    {
        if (! app()->environment('testing')) {
            throw new RuntimeException('K38SyntheticAuthQaSeeder may only run in the testing environment.');
        }

        $defaultConn = (string) config('database.default');
        $dbDriver = (string) config('database.connections.sqlite.driver', '');
        $dbUrl = (string) config('database.connections.sqlite.url', '');
        $dbTarget = (string) config('database.connections.sqlite.database');
        if ($defaultConn !== 'sqlite' || $dbDriver !== 'sqlite' || $dbTarget === '') {
            throw new RuntimeException('K38SyntheticAuthQaSeeder requires an isolated sqlite connection.');
        }
        if ($dbUrl !== '') {
            throw new RuntimeException('Refusing to run K38SyntheticAuthQaSeeder with non-empty sqlite.url override.');
        }

        $tempReal = realpath(sys_get_temp_dir());
        $liveReal = realpath(database_path('database.sqlite'));
        $pragmaRows = DB::connection('sqlite')->select('PRAGMA database_list');

        if ($dbTarget === ':memory:') {
            foreach ($pragmaRows as $row) {
                if ((string) ($row->file ?? '') !== '') {
                    throw new RuntimeException('Refusing to run K38SyntheticAuthQaSeeder: unexpected file-backed attached database in :memory: mode.');
                }
            }
        } else {
            $targetReal = realpath($dbTarget);
            if ($targetReal === false) {
                throw new RuntimeException('Refusing to run K38SyntheticAuthQaSeeder: database target path could not be resolved.');
            }
            if ($liveReal !== false && strcasecmp($liveReal, $targetReal) === 0) {
                throw new RuntimeException('Refusing to run K38SyntheticAuthQaSeeder against the live database.');
            }
            if ($tempReal === false || stripos($targetReal, rtrim($tempReal, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR) !== 0) {
                throw new RuntimeException('Refusing to run K38SyntheticAuthQaSeeder: non-memory database must reside inside the system temporary directory.');
            }
            $mainMatched = false;
            foreach ($pragmaRows as $row) {
                $rowFile = (string) ($row->file ?? '');
                if ($rowFile === '') {
                    continue;
                }
                $rowReal = realpath($rowFile);
                if ($rowReal === false) {
                    throw new RuntimeException('Refusing to run K38SyntheticAuthQaSeeder: unresolved attached SQLite file.');
                }
                if ($liveReal !== false && strcasecmp($liveReal, $rowReal) === 0) {
                    throw new RuntimeException('Refusing to run K38SyntheticAuthQaSeeder: live database attached.');
                }
                if (stripos($rowReal, rtrim($tempReal, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR) !== 0) {
                    throw new RuntimeException('Refusing to run K38SyntheticAuthQaSeeder: attached database outside temp directory.');
                }
                if (($row->name ?? '') === 'main' && strcasecmp($rowReal, $targetReal) === 0) {
                    $mainMatched = true;
                }
            }
            if (! $mainMatched) {
                throw new RuntimeException('Refusing to run K38SyntheticAuthQaSeeder: connected main SQLite file mismatch.');
            }
        }

        $handoff = [];
        DB::transaction(function () use (&$handoff): void {
            $usersByKey = [];
            foreach (self::fixtureDefinitions() as $fixture) {
                $plainPassword = Str::random(24).'Aa1!';
                $user = User::query()->updateOrCreate(
                    ['email' => $fixture['email']],
                    [
                        'name' => $fixture['name'],
                        'password' => Hash::make($plainPassword),
                        'role' => $fixture['role'],
                        'status' => $fixture['status'],
                    ]
                );
                $usersByKey[$fixture['key']] = $user;
                $profile = ['farmer' => FarmerProfile::class, 'buyer' => BuyerProfile::class][$fixture['role']] ?? null;
                $profile && $profile::updateOrCreate(['user_id' => $user->id], ['verification_status' => $fixture['status'] === 'active' ? 'verified' : 'pending']);
                $handoff[$fixture['key']] = [
                    'email' => $fixture['email'],
                    'password' => $plainPassword,
                    'role' => $fixture['role'],
                    'status' => $fixture['status'],
                    'expected_home' => $fixture['expected_home'],
                ];
            }

            // Seed active synthetic org memberships so org-scoped portals return HTTP 200 instead of 403
            foreach (['supplier', 'distributor'] as $supKey) {
                $supUser = $usersByKey[$supKey];
                $org = SupplierOrganization::query()->updateOrCreate(
                    ['slug' => 'qa-synthetic-'.$supKey.'-org'],
                    [
                        'name' => 'QA Synthetic '.ucfirst($supKey).' Org',
                        'category' => 'seeds',
                        'authorized_representative_name' => $supUser->name,
                        'contact_email' => $supUser->email,
                        'contact_phone' => '0000000000',
                        'operating_address' => 'Synthetic QA Address',
                        'district' => 'Anand',
                        'state' => 'Gujarat',
                        'verification_status' => SupplierOrganization::STATUS_APPROVED,
                    ]
                );
                SupplierMember::query()->updateOrCreate(
                    ['supplier_organization_id' => $org->id, 'user_id' => $supUser->id],
                    [
                        'role_in_org' => SupplierMember::ROLE_OWNER,
                        'status' => SupplierMember::STATUS_ACTIVE,
                        'is_primary_contact' => true,
                    ]
                );
            }

            $fpoUser = $usersByKey['fpo'];
            $fpoOrg = FpoOrganization::query()->updateOrCreate(
                ['slug' => 'qa-synthetic-fpo-org'],
                [
                    'name' => 'QA Synthetic FPO Org',
                    'organization_type' => 'FPO',
                    'registration_number' => 'QA-SYNTH-FPO-001',
                    'registered_address' => 'Synthetic QA FPO Address',
                    'authorized_representative_name' => $fpoUser->name,
                    'contact_email' => $fpoUser->email,
                    'contact_phone' => '0000000000',
                    'district' => 'Anand',
                    'state' => 'Gujarat',
                    'verification_status' => FpoOrganization::STATUS_APPROVED,
                ]
            );
            FpoMember::query()->updateOrCreate(
                ['fpo_organization_id' => $fpoOrg->id, 'user_id' => $fpoUser->id],
                [
                    'role_in_fpo' => FpoMember::ROLE_ADMIN,
                    'status' => FpoMember::STATUS_ACTIVE,
                    'is_primary' => true,
                ]
            );
        });

        $credFile = (string) (getenv('K38_CREDENTIAL_FILE') ?: ($_ENV['K38_CREDENTIAL_FILE'] ?? ''));
        if ($credFile !== '') {
            if ($tempReal === false) {
                throw new RuntimeException('Cannot resolve temporary directory for K38_CREDENTIAL_FILE.');
            }
            clearstatcache(true, $credFile);
            if (is_link($credFile)) {
                throw new RuntimeException('Refusing to write K38_CREDENTIAL_FILE to a symlink.');
            }
            $repoReal = realpath(base_path());
            $parentReal = realpath(dirname($credFile));
            $tempPrefix = rtrim($tempReal, DIRECTORY_SEPARATOR);
            $insideTemp = $parentReal !== false && (
                strcasecmp($parentReal, $tempPrefix) === 0 ||
                stripos($parentReal, $tempPrefix.DIRECTORY_SEPARATOR) === 0
            );
            $insideRepo = $repoReal !== false && $parentReal !== false && (
                strcasecmp($parentReal, rtrim($repoReal, DIRECTORY_SEPARATOR)) === 0 ||
                stripos($parentReal, rtrim($repoReal, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR) === 0
            );
            if (! $insideTemp || $insideRepo) {
                throw new RuntimeException('Refusing to write K38_CREDENTIAL_FILE outside the system temporary directory or inside the repository.');
            }
            $encoded = json_encode($handoff, JSON_THROW_ON_ERROR);
            $prevUmask = umask(0077);
            try {
                if (file_put_contents($credFile, $encoded, LOCK_EX) === false) {
                    throw new RuntimeException('Failed to write temporary credential handoff file.');
                }
                if (! chmod($credFile, 0600) && DIRECTORY_SEPARATOR === '/') {
                    @unlink($credFile);
                    throw new RuntimeException('Failed to restrict permissions on temporary credential handoff file.');
                }
            } finally {
                umask($prevUmask);
            }
        }
    }
}
