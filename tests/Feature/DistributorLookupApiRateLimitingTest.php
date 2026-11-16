<?php

namespace Tests\Feature;

use App\Models\Distributor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class DistributorLookupApiRateLimitingTest extends TestCase
{
    use RefreshDatabase;

    protected Distributor $distributor1;

    protected Distributor $distributor2;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear(sha1('localhost|127.0.0.1'));
        RateLimiter::clear(sha1('|127.0.0.1'));

        $this->distributor1 = Distributor::create([
            'name' => 'Kisan Agro Kendra',
            'business_name' => 'Kisan Agro Traders',
            'license_number' => 'GUJ-AGR-2026-001',
            'district' => 'Rajkot',
            'taluka' => 'Rajkot Rural',
            'address' => 'Near APMC Mandi Yard, Rajkot',
            'pincode' => '360001',
            'phone' => '9825000001',
            'whatsapp' => '9825000001',
            'authorized_categories' => ['seeds', 'fertilizers'],
            'featured_brands' => ['GSFC', 'GNFC'],
            'is_verified' => true,
            'is_active' => true,
        ]);

        $this->distributor2 = Distributor::create([
            'name' => 'Sardar Kisan Seva',
            'business_name' => 'Sardar Fertilizers & Seeds',
            'license_number' => 'GUJ-AGR-2026-002',
            'district' => 'Anand',
            'taluka' => 'Anand City',
            'address' => 'Station Road, Anand',
            'pincode' => '388001',
            'phone' => '9825000002',
            'whatsapp' => '9825000002',
            'authorized_categories' => ['fertilizers'],
            'featured_brands' => ['GSFC'],
            'is_verified' => true,
            'is_active' => true,
        ]);
    }

    /**
     * Test A: Requests below the limit.
     * Requests within the first 60-request window succeed with HTTP 200 and decrement X-RateLimit headers.
     */
    public function test_01_requests_within_sixty_request_limit_succeed_with_rate_limit_headers(): void
    {
        $clientIp = '10.0.0.1';

        for ($i = 1; $i <= 60; $i++) {
            $response = $this->withServerVariables(['REMOTE_ADDR' => $clientIp])
                ->get(route('api.distributors.lookup'));

            $response->assertStatus(200);
            $response->assertHeader('X-RateLimit-Limit', '60');
            $expectedRemaining = 60 - $i;
            $response->assertHeader('X-RateLimit-Remaining', (string) $expectedRemaining);

            if ($i === 1) {
                $response->assertJson([
                    'success' => true,
                    'total' => 2,
                ]);
                $response->assertJsonStructure([
                    'success',
                    'total',
                    'message',
                    'data' => [
                        '*' => [
                            'id',
                            'name',
                            'business_name',
                            'license_number',
                            'district',
                            'taluka',
                            'address',
                            'pincode',
                            'phone',
                            'whatsapp',
                            'authorized_categories',
                            'featured_brands',
                            'is_verified',
                        ],
                    ],
                ]);
            }
        }
    }

    /**
     * Test B: Limit enforcement.
     * The 61st request within the same 1-minute window is rejected with HTTP 429 and standard rate-limit headers.
     */
    public function test_02_sixty_first_request_is_rejected_with_http_429_too_many_requests(): void
    {
        $clientIp = '10.0.0.2';

        // Send 60 allowed requests
        for ($i = 1; $i <= 60; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $clientIp])
                ->get(route('api.distributors.lookup'))
                ->assertStatus(200);
        }

        // 61st request must be throttled with HTTP 429
        $throttledResponse = $this->withServerVariables(['REMOTE_ADDR' => $clientIp])
            ->get(route('api.distributors.lookup'));

        $throttledResponse->assertStatus(429);
        $throttledResponse->assertHeader('X-RateLimit-Limit', '60');
        $throttledResponse->assertHeader('X-RateLimit-Remaining', '0');
        $this->assertNotNull($throttledResponse->headers->get('Retry-After'));
        $this->assertGreaterThan(0, (int) $throttledResponse->headers->get('Retry-After'));
        $this->assertNotNull($throttledResponse->headers->get('X-RateLimit-Reset'));

        // Verify JSON response rendering under api/* exception handler
        $throttledResponse->assertJsonStructure(['message']);
        $this->assertSame('Too Many Attempts.', $throttledResponse->json('message'));
    }

    /**
     * Test C: Window reset.
     * After the applicable 1-minute rate-limit window expires, requests become available again.
     */
    public function test_03_rate_limit_resets_after_window_expires_using_time_travel(): void
    {
        $clientIp = '10.0.0.3';

        // Exhaust the 60 request limit
        for ($i = 1; $i <= 60; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $clientIp])
                ->get(route('api.distributors.lookup'))
                ->assertStatus(200);
        }

        // 61st is blocked
        $this->withServerVariables(['REMOTE_ADDR' => $clientIp])
            ->get(route('api.distributors.lookup'))
            ->assertStatus(429);

        // Travel 61 seconds into the future (past the 1-minute decay window)
        $this->travel(61)->seconds();

        // New request must succeed with HTTP 200 and quota restored to 59 remaining
        $freshResponse = $this->withServerVariables(['REMOTE_ADDR' => $clientIp])
            ->get(route('api.distributors.lookup'));

        $freshResponse->assertStatus(200);
        $freshResponse->assertHeader('X-RateLimit-Limit', '60');
        $freshResponse->assertHeader('X-RateLimit-Remaining', '59');
    }

    /**
     * Test D: Isolation.
     * The throttle on /api/distributors/lookup does not unintentionally affect unrelated routes.
     */
    public function test_04_throttle_is_isolated_and_does_not_affect_unrelated_routes(): void
    {
        $clientIp = '10.0.0.4';

        // Exhaust the rate limit on /api/distributors/lookup
        for ($i = 1; $i <= 60; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $clientIp])
                ->get(route('api.distributors.lookup'))
                ->assertStatus(200);
        }

        $this->withServerVariables(['REMOTE_ADDR' => $clientIp])
            ->get(route('api.distributors.lookup'))
            ->assertStatus(429);

        // Unrelated routes from the same IP must remain unaffected and return HTTP 200
        $this->withServerVariables(['REMOTE_ADDR' => $clientIp])
            ->get('/distributors')
            ->assertStatus(200);

        $this->withServerVariables(['REMOTE_ADDR' => $clientIp])
            ->get('/products')
            ->assertStatus(200);

        $this->withServerVariables(['REMOTE_ADDR' => $clientIp])
            ->get('/about')
            ->assertStatus(200);
    }

    /**
     * Test E (part 1): Rate-limit key behavior for guest requests.
     * Unauthenticated requests are keyed by domain and client IP address; different IPs have independent quotas.
     */
    public function test_05_rate_limit_key_behavior_guest_requests_are_keyed_by_ip_address(): void
    {
        $ipA = '192.168.10.1';
        $ipB = '192.168.10.2';

        // IP A exhausts all 60 requests
        for ($i = 1; $i <= 60; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $ipA])
                ->get(route('api.distributors.lookup'))
                ->assertStatus(200);
        }

        // IP A request 61 is blocked
        $this->withServerVariables(['REMOTE_ADDR' => $ipA])
            ->get(route('api.distributors.lookup'))
            ->assertStatus(429);

        // IP B makes its first request and succeeds with full quota
        $responseB = $this->withServerVariables(['REMOTE_ADDR' => $ipB])
            ->get(route('api.distributors.lookup'));

        $responseB->assertStatus(200);
        $responseB->assertHeader('X-RateLimit-Remaining', '59');
    }

    /**
     * Test E (part 2): Rate-limit key behavior for authenticated requests.
     * When authenticated, requests are keyed by the user identifier; different users have independent quotas.
     */
    public function test_06_rate_limit_key_behavior_authenticated_requests_are_keyed_by_user_id(): void
    {
        $sharedIp = '10.0.0.6';

        $user1 = User::create([
            'name' => 'API Buyer One',
            'email' => 'buyer1.api@nxtperson.farm',
            'phone' => '9825100001',
            'role' => 'buyer',
            'password' => bcrypt('password123'),
        ]);

        $user2 = User::create([
            'name' => 'API Buyer Two',
            'email' => 'buyer2.api@nxtperson.farm',
            'phone' => '9825100002',
            'role' => 'buyer',
            'password' => bcrypt('password123'),
        ]);

        // User 1 exhausts all 60 requests
        $this->actingAs($user1);
        for ($i = 1; $i <= 60; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $sharedIp])
                ->get(route('api.distributors.lookup'))
                ->assertStatus(200);
        }

        // User 1 request 61 is blocked with HTTP 429
        $this->withServerVariables(['REMOTE_ADDR' => $sharedIp])
            ->get(route('api.distributors.lookup'))
            ->assertStatus(429);

        // User 2 logs in from the exact same IP and is not blocked
        $this->actingAs($user2);
        $user2Response = $this->withServerVariables(['REMOTE_ADDR' => $sharedIp])
            ->get(route('api.distributors.lookup'));

        $user2Response->assertStatus(200);
        $user2Response->assertHeader('X-RateLimit-Remaining', '59');
    }

    /**
     * Test F: Distributor lookup query filtering and parameter validation.
     */
    public function test_07_distributor_lookup_filtering_and_parameter_validation(): void
    {
        // 1. Filter by pincode
        $pincodeResponse = $this->get(route('api.distributors.lookup', ['pincode' => '360001']));
        $pincodeResponse->assertStatus(200);
        $pincodeResponse->assertJson(['total' => 1]);
        $this->assertSame('Kisan Agro Kendra', $pincodeResponse->json('data.0.name'));

        // 2. Filter by district
        $districtResponse = $this->get(route('api.distributors.lookup', ['district' => 'Anand']));
        $districtResponse->assertStatus(200);
        $districtResponse->assertJson(['total' => 1]);
        $this->assertSame('Sardar Kisan Seva', $districtResponse->json('data.0.name'));

        // 3. Search query
        $searchResponse = $this->get(route('api.distributors.lookup', ['search' => 'Kendra']));
        $searchResponse->assertStatus(200);
        $searchResponse->assertJson(['total' => 1]);

        // 4. Validation error on invalid pincode (must be digits:6)
        $invalidPincode = $this->get(route('api.distributors.lookup', ['pincode' => '123']));
        $invalidPincode->assertStatus(422);
        $invalidPincode->assertJson([
            'success' => false,
            'message' => 'Invalid filter parameters provided.',
        ]);
        $invalidPincode->assertJsonValidationErrors(['pincode']);
    }
}
