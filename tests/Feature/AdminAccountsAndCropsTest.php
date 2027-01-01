<?php

namespace Tests\Feature;

use App\Models\AdminActionLog;
use App\Models\Crop;
use App\Models\FarmerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminAccountsAndCropsTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_ADMIN = ['name' => 'New Admin', 'email' => 'new@example.com', 'phone' => '98765 43211'];

    private function admin(?string $level = null): User
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $admin->forceFill(['admin_level' => $level])->save();

        return $admin;
    }

    private function choosePassword(string $link, string $password = 'a-long-password'): void
    {
        parse_str((string) parse_url($link, PHP_URL_QUERY), $query);
        $this->post(route('password.update'), [
            'token' => basename((string) parse_url($link, PHP_URL_PATH)),
            'email' => $query['email'],
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertRedirect(route('login'));
    }

    public function test_server_command_sets_both_admins_and_stops_the_test_admin(): void
    {
        $test = $this->admin();
        $test->update(['email' => 'admin@demo.nxtperson.farm']);

        $this->artisan('admin:setup')
            ->expectsQuestion('Email of the MAIN admin (runs the website)', 'Owner@Example.com')
            ->expectsQuestion('Full name', 'Main Person')
            ->expectsQuestion('Mobile number (10 digits)', '98765-00001')
            ->expectsQuestion('Email of the TECHNICAL admin (repairs the website), or press Enter to skip', 'tech@example.com')
            ->expectsQuestion('Full name', 'Tech Person')
            ->expectsQuestion('Mobile number (10 digits)', '9876500002')
            ->expectsConfirmation('Stop them from signing in?', 'yes')
            ->expectsQuestion('Website address people open', 'https://demo.example/')
            ->expectsOutputToContain('https://demo.example/reset-password/')
            ->assertSuccessful();

        $main = User::where('email', 'owner@example.com')->firstOrFail();
        $this->assertTrue($main->isMainAdmin() && $main->isAwaitingSetup());
        $this->assertSame('9876500001', $main->phone);
        $this->assertTrue(User::where('email', 'tech@example.com')->firstOrFail()->isTechnicalAdmin());
        $this->assertTrue($test->fresh()->isSuspended());
    }

    public function test_server_command_never_turns_a_customer_into_an_admin(): void
    {
        $farmer = User::factory()->create(['role' => 'farmer', 'email' => 'farmer@example.com']);

        $this->artisan('admin:setup')
            ->expectsQuestion('Email of the MAIN admin (runs the website)', 'farmer@example.com')
            ->assertFailed();

        $this->assertSame('farmer', $farmer->fresh()->role);
    }

    public function test_there_can_be_only_one_main_admin(): void
    {
        $this->admin(User::ADMIN_MAIN);
        $this->expectException(\Illuminate\Database\QueryException::class);
        $this->admin(User::ADMIN_MAIN);
    }

    public function test_main_admin_adds_an_admin_who_chooses_a_password_once(): void
    {
        $main = $this->admin(User::ADMIN_MAIN);
        $link = $this->actingAs($main)->post(route('admin.administrators.store'), self::NEW_ADMIN + ['technical' => '1'])
            ->assertRedirect(route('admin.administrators.index'))->getSession()->get('setup_link');
        $this->actingAs($main)->get(route('admin.administrators.index'))->assertOk()->assertSee('Technical admin');
        auth()->logout();

        $this->travel(20)->hours();
        $this->choosePassword($link);
        $new = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertTrue($new->isActive() && $new->isTechnicalAdmin());
        $this->post(route('login'), ['login' => 'new@example.com', 'password' => 'a-long-password']);
        $this->assertAuthenticatedAs($new);
        auth()->logout();

        $this->post(route('password.update'), ['token' => basename((string) parse_url($link, PHP_URL_PATH)), 'email' => 'new@example.com', 'password' => 'another-password', 'password_confirmation' => 'another-password'])
            ->assertSessionHasErrors('email');
    }

    public function test_setup_link_expires_after_a_day_and_ordinary_reset_links_after_an_hour(): void
    {
        $main = $this->admin(User::ADMIN_MAIN);
        $link = $this->actingAs($main)->post(route('admin.administrators.store'), self::NEW_ADMIN)->getSession()->get('setup_link');
        auth()->logout();
        $farmer = User::factory()->create(['role' => 'farmer']);
        $token = \App\Http\Controllers\PasswordResetController::issueToken($farmer);
        $new = ['password' => 'a-long-password', 'password_confirmation' => 'a-long-password'];

        $this->travel(2)->hours();
        $this->post(route('password.update'), ['token' => $token, 'email' => $farmer->email] + $new)->assertSessionHasErrors('email');
        $this->travel(23)->hours();
        $this->post(route('password.update'), ['token' => basename((string) parse_url($link, PHP_URL_PATH)), 'email' => 'new@example.com'] + $new)->assertSessionHasErrors('email');
        $this->assertTrue(User::where('email', 'new@example.com')->firstOrFail()->isAwaitingSetup());
    }

    public function test_only_the_main_admin_manages_administrators(): void
    {
        $main = $this->admin(User::ADMIN_MAIN);
        $other = $this->admin();
        foreach ([$other, $this->admin(User::ADMIN_TECHNICAL)] as $notMain) {
            $this->actingAs($notMain)->get(route('admin.administrators.index'))->assertOk();
            $this->actingAs($notMain)->post(route('admin.administrators.store'), self::NEW_ADMIN)->assertForbidden();
            $this->actingAs($notMain)->post(route('admin.administrators.suspend', $main))->assertForbidden();
            $this->actingAs($notMain)->post(route('admin.administrators.link', $other))->assertForbidden();
            $this->actingAs($notMain)->post(route('admin.users.status', $main), ['status' => 'suspended']);
        }
        $this->assertTrue($main->fresh()->isActive());

        $this->actingAs(User::factory()->create(['role' => 'farmer']))->get(route('admin.administrators.index'))->assertForbidden();

        $this->actingAs($main)->post(route('admin.administrators.suspend', $main))->assertSessionHasErrors('admin');
        $this->actingAs($main)->post(route('admin.administrators.suspend', $other))->assertRedirect();
        $this->assertTrue($other->fresh()->isSuspended());
        $this->actingAs($main)->post(route('admin.administrators.link', $other))->assertRedirect();
        $this->assertTrue($other->fresh()->isAwaitingSetup());
    }

    public function test_main_admin_approves_a_farmer_alone(): void
    {
        $farmer = User::factory()->create(['role' => 'farmer', 'status' => 'active']);
        $profile = FarmerProfile::updateOrCreate(['user_id' => $farmer->id], ['verification_status' => FarmerProfile::STATUS_PENDING]);

        $this->actingAs($this->admin(User::ADMIN_MAIN))
            ->post(route('admin.farmers.review', $profile), ['action' => 'approve'])->assertSessionHasNoErrors();
        $this->assertSame('verified', $profile->fresh()->verification_status);
        $this->assertNull($farmer->fresh()->approvalNotice());
    }

    public function test_standing_in_ends_when_an_ordinary_admin_is_active_but_not_for_a_technical_one(): void
    {
        $main = $this->admin(User::ADMIN_MAIN);
        $this->admin(User::ADMIN_TECHNICAL);
        $this->assertTrue($main->actsAsOnlyAdmin());

        $second = $this->admin();
        $this->assertFalse($main->actsAsOnlyAdmin());
        $second->update(['status' => 'suspended']);
        $this->assertTrue($main->actsAsOnlyAdmin());
        $this->assertFalse($second->actsAsOnlyAdmin());
    }

    public function test_admin_record_cannot_be_changed_or_deleted(): void
    {
        $log = AdminActionLog::record($this->admin(User::ADMIN_MAIN), 'test', null, 'Something happened.');
        foreach ([fn () => $log->update(['details' => 'x']), fn () => DB::table('admin_action_logs')->delete()] as $attempt) {
            try {
                $attempt();
                $this->fail('The record was changed.');
            } catch (\Illuminate\Database\QueryException) {
                $this->assertDatabaseHas('admin_action_logs', ['details' => 'Something happened.']);
            }
        }
    }

    public function test_admin_adds_a_crop_with_a_photo_and_price_and_it_appears_on_the_website(): void
    {
        $main = $this->admin(User::ADMIN_MAIN);
        $this->actingAs($main)->get(route('admin.crops.create'))->assertOk();
        $this->actingAs($main)->post(route('admin.crops.store'), [
            'en_name' => 'Groundnut (Bold)', 'gu_name' => 'મગફળી', 'category' => 'Oilseed', 'season' => 'Kharif',
            'pests' => 'Tikka, White Grub, ', 'price' => '6180.50', 'price_unit' => 'Qtl', 'is_active' => '1',
            'photo' => UploadedFile::fake()->image('g.jpg', 800, 500),
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.crops.index'));

        $crop = Crop::where('slug', 'groundnut-bold')->firstOrFail();
        $this->assertSame('₹6,180.5 / Qtl', $crop->mandi_price);
        $this->assertNull($crop->mandi_trend);
        $this->assertSame(['Tikka', 'White Grub'], $crop->pests);
        $this->assertSame('Groundnut (Bold)', $crop->hi_name);
        $this->assertFileExists(public_path($crop->image_path));
        $this->get('/crops')->assertOk()->assertSee('Groundnut (Bold)')->assertSee($crop->image_path)->assertSee('₹6,180.5 / Qtl');
        $this->get(route('crops.show', $crop->slug))->assertOk();
        unlink(public_path($crop->image_path));
    }

    public function test_price_change_updates_the_trend_and_is_recorded(): void
    {
        $crop = $this->crop();
        $admin = $this->admin(User::ADMIN_MAIN);
        $this->actingAs($admin)->post(route('admin.crops.price', $crop), ['price' => '7300', 'price_unit' => 'Qtl'])->assertSessionHasNoErrors();
        $this->assertSame(['₹7,300 / Qtl', '+4.3%'], [$crop->fresh()->mandi_price, $crop->fresh()->mandi_trend]);
        $this->assertDatabaseHas('admin_action_logs', ['action' => 'crop_price_changed', 'details' => 'Cotton price: ₹7,000 / Qtl to ₹7,300 / Qtl.']);

        $this->actingAs($admin)->post(route('admin.crops.price', $crop), ['price' => '7300', 'price_unit' => 'Qtl']);
        $this->assertSame(1, AdminActionLog::where('action', 'crop_price_changed')->count());

        $this->actingAs($admin)->post(route('admin.crops.price', $crop), ['price' => '73', 'price_unit' => 'kg']);
        $this->assertNull($crop->fresh()->mandi_trend);

        foreach (['', '-5', 'abc', '1.234', '0'] as $bad) {
            $this->actingAs($admin)->post(route('admin.crops.price', $crop), ['price' => $bad, 'price_unit' => 'Qtl'])->assertSessionHasErrors('price');
        }
        $this->actingAs($admin)->post(route('admin.crops.price', $crop), ['price' => '5', 'price_unit' => 'box'])->assertSessionHasErrors('price_unit');
    }

    public function test_edit_keeps_the_address_and_hiding_removes_the_crop_from_the_website(): void
    {
        $crop = $this->crop();
        $this->actingAs($this->admin(User::ADMIN_MAIN))->get(route('admin.crops.edit', $crop))->assertOk()->assertSee('value="7000"', false);
        $this->put(route('admin.crops.update', $crop), ['en_name' => 'Cotton BT', 'category' => 'Cash Crop', 'season' => 'Kharif', 'price_unit' => 'Qtl'])->assertSessionHasNoErrors();

        $crop->refresh();
        $this->assertSame(['cotton', 'Cotton BT', '₹7,000 / Qtl', false], [$crop->slug, $crop->en_name, $crop->mandi_price, $crop->is_active]);
        $this->get('/crops')->assertDontSee('Cotton BT');
        $this->get(route('crops.show', 'cotton'))->assertNotFound();
    }

    public function test_crop_pages_are_for_admins_only_and_reject_bad_files(): void
    {
        $crop = $this->crop();
        $this->actingAs(User::factory()->create(['role' => 'supplier']))->post(route('admin.crops.price', $crop), ['price' => '1', 'price_unit' => 'kg'])->assertForbidden();
        $this->actingAs($this->admin(User::ADMIN_MAIN))->post(route('admin.crops.store'), [
            'en_name' => 'Bad', 'category' => 'X', 'season' => 'Y', 'price_unit' => 'kg',
            'photo' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php'),
        ])->assertSessionHasErrors('photo');
        $this->assertDatabaseMissing('crops', ['en_name' => 'Bad']);
        $this->post(route('admin.crops.store'), ['en_name' => 'Cotton', 'category' => 'X', 'season' => 'Y', 'price_unit' => 'kg'])->assertSessionHasErrors('en_name');
    }

    private function crop(): Crop
    {
        return Crop::create([
            'slug' => 'cotton', 'en_name' => 'Cotton', 'hi_name' => 'कपास', 'gu_name' => 'કપાસ', 'category' => 'Cash Crop',
            'season' => 'Kharif', 'optimal_temp' => '21°C - 35°C', 'mandi_price' => '₹7,000 / Qtl', 'is_active' => true,
        ]);
    }
}
