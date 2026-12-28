<?php

namespace Tests\Feature;

use App\Models\FpoGateEntry;
use App\Models\FpoMember;
use App\Models\FpoOperationAuditLog;
use App\Models\FpoOperationalException;
use App\Models\FpoOrganization;
use App\Models\FpoWeightment;
use App\Models\User;
use App\Support\SqliteSerializedWrite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class Rem002CFpoSeparationOfDutiesTest extends TestCase
{
    use RefreshDatabase;

    private function createFpoOrg(User $owner, string $suffix = ''): FpoOrganization
    {
        return FpoOrganization::create([
            'name' => 'FPO SoD Org '.$suffix,
            'slug' => 'fpo-sod-'.Str::random(6),
            'organization_type' => 'FPC',
            'registration_number' => 'FPO-SOD-'.Str::random(5),
            'registered_address' => 'Rajkot Yard',
            'district' => 'Rajkot',
            'state' => 'Gujarat',
            'authorized_representative_name' => $owner->name,
            'contact_email' => $owner->email,
            'contact_phone' => '98000'.random_int(10000, 99999),
            'verification_status' => FpoOrganization::STATUS_APPROVED,
        ]);
    }

    private function createGateEntry(FpoOrganization $org, User $creator): FpoGateEntry
    {
        return FpoGateEntry::create([
            'entry_number' => 'GE-SOD-'.Str::random(5),
            'fpo_organization_id' => $org->id,
            'entry_type' => FpoGateEntry::ENTRY_TYPE_VEHICLE,
            'delivering_party_type' => 'farmer',
            'delivering_party_name' => 'Test Farmer',
            'crop_name' => 'Cotton',
            'declared_quantity' => 5000,
            'declared_unit' => 'kg',
            'entry_date_time' => now(),
            'status' => FpoGateEntry::STATUS_ENTERED,
            'created_by' => $creator->id,
        ]);
    }

    public function test_two_person_fpo_exception_and_weightment_discrepancy_resolution_matrix(): void
    {
        $creator = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $approver = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $secondApprover = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $staffMember = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $suspendedApprover = User::factory()->create(['role' => 'fpo', 'status' => 'suspended']);
        $deactivatedApprover = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $otherOrgApprover = User::factory()->create(['role' => 'fpo', 'status' => 'active']);

        $orgA = $this->createFpoOrg($creator, 'A');
        $orgB = $this->createFpoOrg($otherOrgApprover, 'B');

        FpoMember::create(['fpo_organization_id' => $orgA->id, 'user_id' => $creator->id, 'role_in_fpo' => 'admin', 'status' => 'active']);
        FpoMember::create(['fpo_organization_id' => $orgA->id, 'user_id' => $approver->id, 'role_in_fpo' => 'manager', 'status' => 'active']);
        FpoMember::create(['fpo_organization_id' => $orgA->id, 'user_id' => $secondApprover->id, 'role_in_fpo' => 'ceo', 'status' => 'active']);
        FpoMember::create(['fpo_organization_id' => $orgA->id, 'user_id' => $staffMember->id, 'role_in_fpo' => 'staff', 'status' => 'active']);
        FpoMember::create(['fpo_organization_id' => $orgA->id, 'user_id' => $suspendedApprover->id, 'role_in_fpo' => 'manager', 'status' => 'active']);
        FpoMember::create(['fpo_organization_id' => $orgA->id, 'user_id' => $deactivatedApprover->id, 'role_in_fpo' => 'manager', 'status' => FpoMember::STATUS_INACTIVE]);
        FpoMember::create(['fpo_organization_id' => $orgB->id, 'user_id' => $otherOrgApprover->id, 'role_in_fpo' => 'admin', 'status' => 'active']);

        $entry = $this->createGateEntry($orgA, $creator);
        $measuredAt = now()->subMinutes(10);

        $wm = FpoWeightment::create([
            'weightment_number' => 'WM-SOD-001',
            'fpo_gate_entry_id' => $entry->id,
            'sequence_number' => 1,
            'gross_weight' => 6000,
            'tare_weight' => 2000,
            'net_weight' => 4000,
            'net_weight_in_kg' => 4000,
            'unit' => 'kg',
            'operator_name' => 'Op 1',
            'measurement_method' => 'automated_weighbridge',
            'measured_at' => $measuredAt,
            'discrepancy_flag' => true,
            'discrepancy_percentage' => 20.0,
            'discrepancy_resolved' => false,
            'is_accepted' => true,
            'created_by' => $creator->id,
        ]);

        $exc = FpoOperationalException::create([
            'exception_number' => 'EXC-SOD-001',
            'fpo_organization_id' => $orgA->id,
            'fpo_gate_entry_id' => $entry->id,
            'exception_type' => FpoOperationalException::TYPE_WEIGHT_DISCREPANCY,
            'severity' => FpoOperationalException::SEVERITY_CRITICAL,
            'title' => 'Weight variance 20%',
            'description' => 'Declared 5000 kg vs Measured 4000 kg',
            'status' => FpoOperationalException::STATUS_OPEN,
            'created_by' => $creator->id,
        ]);

        // UI check: creator sees pending notice and no resolve button; approver sees form
        $creatorView = $this->actingAs($creator)->get(route('fpo.exceptions.index'));
        $creatorView->assertOk();
        $creatorView->assertSee('Pending Independent Resolution');
        $creatorView->assertSee('Two-person approval required: you originated this exception');
        $creatorView->assertDontSee('Sign & Resolve Exception', false);

        $approverView = $this->actingAs($approver)->get(route('fpo.exceptions.index'));
        $approverView->assertOk();
        $approverView->assertSee('Sign & Resolve Exception', false);

        $detailCreatorView = $this->actingAs($creator)->get(route('fpo.gate-entries.show', $entry->id));
        $detailCreatorView->assertOk();
        $detailCreatorView->assertSee('Pending Independent Approval');
        $detailCreatorView->assertSee('Two-person approval required: you recorded this weighment');

        // 1 & 2. Creator / weighment recorder attempting self-resolution -> 403, state preserved
        $this->actingAs($creator)->post(route('fpo.weightments.resolve', [$entry->id, $wm->id]), [
            'resolution_reason' => 'Self override attempt',
        ])->assertStatus(403);
        $this->actingAs($creator)->post(route('fpo.exceptions.resolve', $exc->id), [
            'resolution_action' => 'Self action',
            'resolution_reason' => 'Self reason',
        ])->assertStatus(403);

        // 4. Unauthorized org member (staff) -> 403
        $this->actingAs($staffMember)->post(route('fpo.weightments.resolve', [$entry->id, $wm->id]), [
            'resolution_reason' => 'Staff attempt',
        ])->assertStatus(403);
        $this->actingAs($staffMember)->post(route('fpo.exceptions.resolve', $exc->id), [
            'resolution_action' => 'Staff action',
            'resolution_reason' => 'Staff reason',
        ])->assertStatus(403);

        // 5. Suspended resolver -> 403
        $this->actingAs($suspendedApprover)->post(route('fpo.weightments.resolve', [$entry->id, $wm->id]), [
            'resolution_reason' => 'Suspended attempt',
        ])->assertStatus(403);
        $this->actingAs($suspendedApprover)->post(route('fpo.exceptions.resolve', $exc->id), [
            'resolution_action' => 'Suspended action',
            'resolution_reason' => 'Suspended reason',
        ])->assertStatus(403);

        // 6. Deactivated resolver -> 403
        $this->actingAs($deactivatedApprover)->post(route('fpo.weightments.resolve', [$entry->id, $wm->id]), [
            'resolution_reason' => 'Deactivated attempt',
        ])->assertStatus(403);
        $this->actingAs($deactivatedApprover)->post(route('fpo.exceptions.resolve', $exc->id), [
            'resolution_action' => 'Deactivated action',
            'resolution_reason' => 'Deactivated reason',
        ])->assertStatus(403);

        // 7. Cross-organization rejection -> 403
        $this->actingAs($otherOrgApprover)->post(route('fpo.weightments.resolve', [$entry->id, $wm->id]), [
            'resolution_reason' => 'Cross-org attempt',
        ])->assertStatus(403);
        $this->actingAs($otherOrgApprover)->post(route('fpo.exceptions.resolve', $exc->id), [
            'resolution_action' => 'Cross-org action',
            'resolution_reason' => 'Cross-org reason',
        ])->assertStatus(403);

        // 12 & 13. All rejected attempts preserved original state & measurements
        $wm->refresh();
        $exc->refresh();
        $this->assertFalse((bool) $wm->discrepancy_resolved);
        $this->assertNull($wm->discrepancy_resolved_by);
        $this->assertSame(FpoOperationalException::STATUS_OPEN, $exc->status);
        $this->assertNull($exc->resolved_by);
        $this->assertEquals(6000.0, (float) $wm->gross_weight);
        $this->assertEquals(2000.0, (float) $wm->tare_weight);
        $this->assertEquals(4000.0, (float) $wm->net_weight);
        $this->assertSame($creator->id, (int) $wm->created_by);

        // 3 & 11. Independent authorized resolver succeeds + audit attribution recorded
        $this->actingAs($approver)->post(route('fpo.weightments.resolve', [$entry->id, $wm->id]), [
            'resolution_reason' => 'Verified transit moisture shrinkage with mandi slip.',
        ])->assertRedirect(route('fpo.gate-entries.show', $entry->id))->assertSessionHasNoErrors();

        $wm->refresh();
        $exc->refresh();
        $this->assertTrue((bool) $wm->discrepancy_resolved);
        $this->assertSame($approver->id, (int) $wm->discrepancy_resolved_by);
        $this->assertSame('Verified transit moisture shrinkage with mandi slip.', $wm->discrepancy_resolution_notes);
        $this->assertSame(FpoOperationalException::STATUS_RESOLVED, $exc->status);
        $this->assertSame($approver->id, (int) $exc->resolved_by);
        $this->assertNotNull($exc->resolved_at);

        // Historical measurements remain unchanged
        $this->assertEquals(6000.0, (float) $wm->gross_weight);
        $this->assertEquals(2000.0, (float) $wm->tare_weight);
        $this->assertEquals(4000.0, (float) $wm->net_weight);
        $this->assertSame($creator->id, (int) $wm->created_by);
        $this->assertSame($measuredAt->toDateTimeString(), $wm->measured_at?->toDateTimeString());

        $wmLog = FpoOperationAuditLog::where('entity_type', 'weightment')
            ->where('entity_id', $wm->id)
            ->where('action', 'discrepancy_resolved')
            ->firstOrFail();
        $this->assertSame($approver->id, (int) $wmLog->actor_id);
        $this->assertSame('discrepancy_open', $wmLog->from_state);
        $this->assertSame('discrepancy_resolved', $wmLog->to_state);

        $excLog = FpoOperationAuditLog::where('entity_type', 'exception')
            ->where('entity_id', $exc->id)
            ->where('action', 'resolved')
            ->firstOrFail();
        $this->assertSame($approver->id, (int) $excLog->actor_id);
        $this->assertSame(FpoOperationalException::STATUS_OPEN, $excLog->from_state);
        $this->assertSame(FpoOperationalException::STATUS_RESOLVED, $excLog->to_state);

        // 10. Duplicate resolution prevention -> validation error, first approver preserved
        $this->actingAs($secondApprover)->post(route('fpo.weightments.resolve', [$entry->id, $wm->id]), [
            'resolution_reason' => 'Duplicate attempt',
        ])->assertSessionHasErrors('resolution_reason');
        $this->actingAs($secondApprover)->post(route('fpo.exceptions.resolve', $exc->id), [
            'resolution_action' => 'Duplicate',
            'resolution_reason' => 'Duplicate attempt',
        ])->assertSessionHasErrors('status');

        $this->assertSame($approver->id, (int) $wm->fresh()->discrepancy_resolved_by);
        $this->assertSame($approver->id, (int) $exc->fresh()->resolved_by);
    }

    public function test_admin_self_resolution_blocked_and_solo_org_remains_pending(): void
    {
        $platformAdmin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $soloFpo = User::factory()->create(['role' => 'fpo', 'status' => 'active']);

        $soloOrg = $this->createFpoOrg($soloFpo, 'SOLO');
        FpoMember::create(['fpo_organization_id' => $soloOrg->id, 'user_id' => $soloFpo->id, 'role_in_fpo' => 'admin', 'status' => 'active']);

        $entry = $this->createGateEntry($soloOrg, $soloFpo);

        $adminWm = FpoWeightment::create([
            'weightment_number' => 'WM-ADM-001',
            'fpo_gate_entry_id' => $entry->id,
            'sequence_number' => 1,
            'gross_weight' => 1000,
            'tare_weight' => 100,
            'net_weight' => 900,
            'net_weight_in_kg' => 900,
            'unit' => 'kg',
            'operator_name' => 'Admin Op',
            'measurement_method' => 'manual',
            'measured_at' => now(),
            'discrepancy_flag' => true,
            'discrepancy_percentage' => 15.0,
            'discrepancy_resolved' => false,
            'is_accepted' => true,
            'created_by' => $platformAdmin->id,
        ]);

        $adminExc = FpoOperationalException::create([
            'exception_number' => 'EXC-ADM-001',
            'fpo_organization_id' => $soloOrg->id,
            'fpo_gate_entry_id' => $entry->id,
            'exception_type' => FpoOperationalException::TYPE_QUANTITY_MISMATCH,
            'severity' => FpoOperationalException::SEVERITY_MEDIUM,
            'title' => 'Admin raised exception',
            'description' => 'Testing admin SoD',
            'status' => FpoOperationalException::STATUS_OPEN,
            'created_by' => $platformAdmin->id,
        ]);

        // 8. Platform Admin cannot self-resolve their own weightment or exception
        $this->actingAs($platformAdmin)->post(route('fpo.weightments.resolve', [$entry->id, $adminWm->id]), [
            'resolution_reason' => 'Admin self override',
        ])->assertStatus(403);
        $this->actingAs($platformAdmin)->post(route('fpo.exceptions.resolve', $adminExc->id), [
            'resolution_action' => 'Admin self action',
            'resolution_reason' => 'Admin self reason',
        ])->assertStatus(403);

        // 9. Solo FPO operator cannot self-resolve -> record remains pending
        $soloExc = FpoOperationalException::create([
            'exception_number' => 'EXC-SOLO-001',
            'fpo_organization_id' => $soloOrg->id,
            'fpo_gate_entry_id' => $entry->id,
            'exception_type' => FpoOperationalException::TYPE_QUANTITY_MISMATCH,
            'severity' => FpoOperationalException::SEVERITY_LOW,
            'title' => 'Solo pending exception',
            'description' => 'No independent resolver in org',
            'status' => FpoOperationalException::STATUS_OPEN,
            'created_by' => $soloFpo->id,
        ]);
        $this->actingAs($soloFpo)->post(route('fpo.exceptions.resolve', $soloExc->id), [
            'resolution_action' => 'Solo attempt',
            'resolution_reason' => 'Solo attempt',
        ])->assertStatus(403);

        $this->assertFalse((bool) $adminWm->fresh()->discrepancy_resolved);
        $this->assertSame(FpoOperationalException::STATUS_OPEN, $adminExc->fresh()->status);
        $this->assertSame(FpoOperationalException::STATUS_OPEN, $soloExc->fresh()->status);
    }

    public function test_exception_resolve_syncs_weightment_audit_and_blocks_non_discrepant_or_closed(): void
    {
        $recorder = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $excCreator = User::factory()->create(['role' => 'fpo', 'status' => 'active']);
        $approver = User::factory()->create(['role' => 'fpo', 'status' => 'active']);

        $org = $this->createFpoOrg($approver, 'SYNC');
        FpoMember::create(['fpo_organization_id' => $org->id, 'user_id' => $recorder->id, 'role_in_fpo' => 'manager', 'status' => 'active']);
        FpoMember::create(['fpo_organization_id' => $org->id, 'user_id' => $excCreator->id, 'role_in_fpo' => 'manager', 'status' => 'active']);
        FpoMember::create(['fpo_organization_id' => $org->id, 'user_id' => $approver->id, 'role_in_fpo' => 'admin', 'status' => 'active']);

        $entry = $this->createGateEntry($org, $recorder);
        $cleanWm = FpoWeightment::create([
            'weightment_number' => 'WM-CLEAN-01',
            'fpo_gate_entry_id' => $entry->id,
            'sequence_number' => 1,
            'gross_weight' => 5200,
            'tare_weight' => 200,
            'net_weight' => 5000,
            'unit' => 'kg',
            'operator_name' => 'Op 1',
            'measurement_method' => 'manual',
            'measured_at' => now(),
            'discrepancy_flag' => false,
            'discrepancy_percentage' => 0.0,
            'discrepancy_resolved' => false,
            'is_accepted' => true,
            'created_by' => $recorder->id,
        ]);

        // Cannot call resolveDiscrepancy on a non-discrepant weightment
        $this->actingAs($approver)->post(route('fpo.weightments.resolve', [$entry->id, $cleanWm->id]), [
            'resolution_reason' => 'No discrepancy exists',
        ])->assertSessionHasErrors('resolution_reason');

        $discrepantWm = FpoWeightment::create([
            'weightment_number' => 'WM-DISC-02',
            'fpo_gate_entry_id' => $entry->id,
            'sequence_number' => 2,
            'gross_weight' => 4200,
            'tare_weight' => 200,
            'net_weight' => 4000,
            'unit' => 'kg',
            'operator_name' => 'Op 1',
            'measurement_method' => 'manual',
            'measured_at' => now(),
            'discrepancy_flag' => true,
            'discrepancy_percentage' => 20.0,
            'discrepancy_resolved' => false,
            'is_accepted' => true,
            'created_by' => $recorder->id,
        ]);

        $exc = FpoOperationalException::create([
            'exception_number' => 'EXC-SYNC-01',
            'fpo_organization_id' => $org->id,
            'fpo_gate_entry_id' => $entry->id,
            'exception_type' => FpoOperationalException::TYPE_WEIGHT_DISCREPANCY,
            'severity' => FpoOperationalException::SEVERITY_CRITICAL,
            'title' => 'Variance',
            'description' => '20% variance',
            'status' => FpoOperationalException::STATUS_OPEN,
            'created_by' => $excCreator->id,
        ]);

        // Cross-actor SoD: weighment recorder cannot resolve exception even if created by excCreator
        $this->actingAs($recorder)->post(route('fpo.exceptions.resolve', $exc->id), [
            'resolution_action' => 'Recorder attempt',
            'resolution_reason' => 'Recorder attempt',
        ])->assertStatus(403);

        // Independent approver resolves via fpo.exceptions.resolve -> syncs weightment & writes both audit logs
        $this->actingAs($approver)->post(route('fpo.exceptions.resolve', $exc->id), [
            'resolution_action' => 'Committee approved',
            'resolution_reason' => 'Moisture loss verified',
        ])->assertSessionHasNoErrors();

        $this->assertTrue((bool) $discrepantWm->fresh()->discrepancy_resolved);
        $this->assertSame($approver->id, (int) $discrepantWm->fresh()->discrepancy_resolved_by);
        $this->assertDatabaseHas('fpo_operation_audit_logs', [
            'entity_type' => 'weightment',
            'entity_id' => $discrepantWm->id,
            'action' => 'discrepancy_resolved',
            'actor_id' => $approver->id,
        ]);

        // Closed exception cannot be re-resolved
        $closedExc = FpoOperationalException::create([
            'exception_number' => 'EXC-CLOSED-01',
            'fpo_organization_id' => $org->id,
            'fpo_gate_entry_id' => $entry->id,
            'exception_type' => FpoOperationalException::TYPE_QUANTITY_MISMATCH,
            'severity' => FpoOperationalException::SEVERITY_MEDIUM,
            'title' => 'Closed',
            'description' => 'Already closed',
            'status' => FpoOperationalException::STATUS_CLOSED,
            'created_by' => $excCreator->id,
        ]);
        $this->actingAs($approver)->post(route('fpo.exceptions.resolve', $closedExc->id), [
            'resolution_action' => 'Retry',
            'resolution_reason' => 'Retry',
        ])->assertSessionHasErrors('status');

        // Reweigh recalculates discrepancy_flag and creates exception when variance > tolerance
        $this->actingAs($recorder)->post(route('fpo.weightments.reweigh', $entry->id), [
            'original_weightment_id' => $cleanWm->id,
            'gross_weight' => 4200,
            'tare_weight' => 200,
            'unit' => 'kg',
            'operator_name' => 'Op 1',
            'reweighment_reason' => 'Reweigh variance check',
            'measurement_method' => 'manual',
        ])->assertSessionHasNoErrors();

        $reweighed = FpoWeightment::where('reweighment_of_id', $cleanWm->id)->firstOrFail();
        $this->assertTrue((bool) $reweighed->discrepancy_flag);
        $this->assertFalse((bool) $reweighed->discrepancy_resolved);

        // Approval is blocked while unresolved discrepant weightment exists
        $entry->update(['status' => FpoGateEntry::STATUS_QUALITY_PENDING_APPROVAL]);
        $this->actingAs($approver)->post(route('fpo.approvals.store', $entry->id), [
            'decision' => 'approved',
        ])->assertSessionHasErrors('decision');
    }

    public function test_disposable_file_sqlite_serialized_lock_blocks_competing_resolution(): void
    {
        $tempPath = storage_path('framework/testing/rem002c_sod_'.Str::random(8).'.sqlite');
        @mkdir(dirname($tempPath), 0777, true);
        touch($tempPath);

        try {
            Config::set('database.connections.rem002c_sqlite', [
                'driver' => 'sqlite',
                'database' => $tempPath,
                'prefix' => '',
                'foreign_key_constraints' => true,
            ]);
            DB::purge('rem002c_sqlite');
            $conn = DB::connection('rem002c_sqlite');
            $conn->statement('CREATE TABLE exc_locks (id INTEGER PRIMARY KEY, status TEXT NOT NULL, resolved_by INTEGER NULL)');
            $conn->statement("INSERT INTO exc_locks (id, status, resolved_by) VALUES (1, 'open', NULL)");

            $externalPdo = new \PDO('sqlite:'.$tempPath);
            $externalPdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            $externalPdo->exec('PRAGMA busy_timeout = 50');
            $externalPdo->exec('BEGIN IMMEDIATE');

            $conn->getPdo()->exec('PRAGMA busy_timeout = 50');
            try {
                SqliteSerializedWrite::run(function () use ($conn): void {
                    $conn->table('exc_locks')->where('id', 1)->update(['status' => 'resolved', 'resolved_by' => 2]);
                }, 'rem002c_sqlite');
                $this->fail('Expected SQLITE_BUSY lock exception while external IMMEDIATE lock held.');
            } catch (\Throwable $e) {
                $this->assertStringContainsString('locked', strtolower($e->getMessage()));
            } finally {
                $externalPdo->exec('ROLLBACK');
                $externalPdo = null;
            }

            $this->assertSame('open', $conn->table('exc_locks')->where('id', 1)->value('status'));
        } finally {
            DB::disconnect('rem002c_sqlite');
            @unlink($tempPath);
        }
    }
}
