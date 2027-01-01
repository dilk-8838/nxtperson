<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\K38SyntheticAuthQaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class TaskK38PublicLocalizationAndAuthQaTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_translation_groups_have_no_missing_or_empty_values(): void
    {
        $en = require lang_path('en/messages.php');
        $hi = require lang_path('hi/messages.php');
        $gu = require lang_path('gu/messages.php');

        foreach (['home_corporate', 'pages_public'] as $group) {
            $this->assertArrayHasKey($group, $en);
            $this->assertArrayHasKey($group, $hi);
            $this->assertArrayHasKey($group, $gu);

            foreach ($en[$group] as $key => $enVal) {
                $this->assertNotEmpty(trim((string) $enVal), "Empty EN key: {$group}.{$key}");
                $this->assertArrayHasKey($key, $hi[$group], "Missing HI key: {$group}.{$key}");
                $this->assertArrayHasKey($key, $gu[$group], "Missing GU key: {$group}.{$key}");
                $this->assertNotEmpty(trim((string) $hi[$group][$key]), "Empty HI key: {$group}.{$key}");
                $this->assertNotEmpty(trim((string) $gu[$group][$key]), "Empty GU key: {$group}.{$key}");
            }
            $this->assertSame(array_keys($en[$group]), array_keys($hi[$group]), "Bidirectional HI key mismatch in {$group}");
            $this->assertSame(array_keys($en[$group]), array_keys($gu[$group]), "Bidirectional GU key mismatch in {$group}");
        }
    }

    public function test_localized_corporate_pages_render_script_letters_inside_main(): void
    {
        $routes = ['/', '/about', '/services/it-technology', '/services/food-packaging', '/partner-network', '/contact', '/careers'];

        foreach ($routes as $uri) {
            $hiResp = $this->withSession(['locale' => 'hi'])->get($uri);
            $hiResp->assertOk();
            $this->assertSame(1, preg_match('/<main\b[^>]*>(.*?)<\/main>/is', $hiResp->getContent(), $hiM), "Missing <main> on HI {$uri}");
            $hiMain = strip_tags($hiM[1]);
            $this->assertGreaterThanOrEqual(3, preg_match_all('/[\x{0904}-\x{0939}\x{093D}\x{0950}\x{0958}-\x{0961}]/u', $hiMain), "Missing Devanagari letters inside <main> on HI {$uri}");

            $guResp = $this->withSession(['locale' => 'gu'])->get($uri);
            $guResp->assertOk();
            $this->assertSame(1, preg_match('/<main\b[^>]*>(.*?)<\/main>/is', $guResp->getContent(), $guM), "Missing <main> on GU {$uri}");
            $guMain = strip_tags($guM[1]);
            $this->assertGreaterThanOrEqual(3, preg_match_all('/[\x{0A85}-\x{0AB9}\x{0ABD}\x{0AD0}\x{0AE0}-\x{0AE1}]/u', $guMain), "Missing Gujarati letters inside <main> on GU {$uri}");
        }
    }

    public function test_synthetic_auth_qa_seeder_refuses_live_database_target(): void
    {
        $original = config('database.connections.sqlite.database');
        config(['database.connections.sqlite.database' => database_path('database.sqlite')]);
        try {
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage('live database');
            (new K38SyntheticAuthQaSeeder)->run();
        } finally {
            config(['database.connections.sqlite.database' => $original]);
        }
    }

    public function test_synthetic_auth_qa_seeder_runs_only_in_testing_and_seeds_expected_states(): void
    {
        $this->seed(K38SyntheticAuthQaSeeder::class);

        // K38-B added the active synthetic admin fixture (farmer, distributor, supplier, fpo, buyer, admin = 6 active)
        $this->assertSame(6, User::query()->where('email', 'like', 'qa.%@example.invalid')->where('status', 'active')->count());
        $this->assertSame(1, User::query()->where('email', 'qa.pending@example.invalid')->where('status', 'pending')->count());
        $this->assertSame(1, User::query()->where('email', 'qa.suspended@example.invalid')->where('status', 'suspended')->count());
    }
}
