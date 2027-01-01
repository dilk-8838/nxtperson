<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Distributor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TaskK37VerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_k37c_sitemap_suppresses_localhost_and_emits_public_only_https_xml(): void
    {
        config(['app.url' => 'http://localhost:8000']);
        $this->get('/sitemap.xml')
            ->assertStatus(404)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        config(['app.url' => 'https://www.nxtperson.com']);
        $res = $this->get('/sitemap.xml');
        $res->assertOk();
        $res->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = (string) $res->getContent();
        $this->assertStringContainsString('<loc>https://www.nxtperson.com/</loc>', $xml);
        $this->assertStringContainsString('<loc>https://www.nxtperson.com/about</loc>', $xml);
        $this->assertStringNotContainsString('/admin', $xml);
        $this->assertStringNotContainsString('/dashboard', $xml);
        $this->assertStringNotContainsString('/api/', $xml);
        $this->assertStringNotContainsString('/demo/', $xml);
        $this->assertStringNotContainsString('/login', $xml);
    }

    public function test_k37b_migration_000005_indexes_and_append_only_triggers_protect_distributor_logs(): void
    {
        $idxNames = collect(DB::select("SELECT name FROM sqlite_master WHERE type='index' AND tbl_name='distributor_verification_logs'"))->pluck('name')->all();
        $this->assertContains('idx_dist_verif_logs_distributor_id', $idxNames);
        $this->assertContains('idx_dist_verif_logs_actor_id', $idxNames);

        $trgNames = collect(DB::select("SELECT name FROM sqlite_master WHERE type='trigger' AND tbl_name='distributor_verification_logs'"))->pluck('name')->all();
        $this->assertContains('trg_dist_verif_logs_no_update', $trgNames);
        $this->assertContains('trg_dist_verif_logs_no_delete', $trgNames);

        $actor = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $dist = Distributor::create([
            'name' => 'Synth Dist',
            'business_name' => 'Synth Dist Agro',
            'license_number' => 'LIC-SYNTH-001',
            'owner_name' => 'Owner Synth',
            'phone' => '9876500111',
            'district' => 'Rajkot',
            'taluka' => 'Gondal',
            'state' => 'Gujarat',
            'pincode' => '360001',
            'address' => 'Test Address',
            'category' => 'seeds',
            'is_verified' => false,
            'source_type' => 'internal',
            'verification_status' => 'public',
        ]);

        DB::table('distributor_verification_logs')->insert([
            'distributor_id' => $dist->id,
            'actor_id' => $actor->id,
            'action' => 'verify',
            'previous_status' => 'public',
            'new_status' => 'verified',
            'created_at' => now(),
        ]);

        $id = (int) DB::table('distributor_verification_logs')->value('id');
        $this->assertGreaterThan(0, $id);

        try {
            DB::table('distributor_verification_logs')->where('id', $id)->update(['reason' => 'tamper']);
            $this->fail('Expected UPDATE on distributor_verification_logs to be blocked by trigger.');
        } catch (\Illuminate\Database\QueryException $e) {
            $this->assertStringContainsString('append-only', $e->getMessage());
        }

        try {
            DB::table('distributor_verification_logs')->where('id', $id)->delete();
            $this->fail('Expected DELETE on distributor_verification_logs to be blocked by trigger.');
        } catch (\Illuminate\Database\QueryException $e) {
            $this->assertStringContainsString('append-only', $e->getMessage());
        }
    }
}
