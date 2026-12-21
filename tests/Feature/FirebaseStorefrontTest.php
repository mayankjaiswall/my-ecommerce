<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use OpenSSLAsymmetricKey;
use Tests\TestCase;

class FirebaseStorefrontTest extends TestCase
{
    use RefreshDatabase;

    private static OpenSSLAsymmetricKey $signingKey;

    protected function setUp(): void
    {
        parent::setUp();

        config(['firebase.enabled' => true, 'firebase.web.projectId' => 'storefront-test']);
        self::$signingKey ??= $this->createSigningKey();
        $publicKey = openssl_pkey_get_details(self::$signingKey)['key'];

        Http::preventStrayRequests();
        Http::fake([
            'https://www.googleapis.com/robot/v1/metadata/x509/*' => Http::response(
                ['test-key' => $publicKey],
                200,
                ['Cache-Control' => 'public, max-age=3600'],
            ),
        ]);
    }

    public function test_storefront_uses_a_verified_bearer_token_on_each_request(): void
    {
        $customer = User::factory()->create(['firebase_uid' => 'firebase-customer']);
        $product = Product::factory()->create();
        $headers = ['Authorization' => 'Bearer '.$this->token($customer->firebase_uid)];

        $this->get(route('account'), $headers)->assertOk()->assertSee($customer->name)
            ->assertSee('account-sidebar__logout', false)
            ->assertSee('data-firebase-action="sign-out"', false);
        $this->postJson(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 1], $headers)
            ->assertOk()->assertJsonPath('cart.quantity', 1);
        $this->get(route('checkout'), $headers)->assertOk();
        $this->getJson(route('cart.contents'))->assertUnauthorized();
        $this->get(route('firebase.worker'))->assertOk()
            ->assertHeader('Content-Type', 'application/javascript; charset=UTF-8')
            ->assertSee('storefront-test');
        $this->assertGuest('web');
        Http::assertSentCount(1);
    }

    public function test_session_and_legacy_login_cannot_authenticate_the_storefront_in_firebase_mode(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer, 'web')->get(route('account'))->assertRedirect(route('login'));
        $this->postJson(route('login'), ['email' => $customer->email, 'password' => 'password'])->assertNotFound();
        $this->postJson(route('password.email'), ['email' => $customer->email])->assertNotFound();
        $this->get(route('social.callback', 'google'))->assertNotFound();
    }

    public function test_expired_wrong_project_and_inactive_customer_tokens_are_rejected(): void
    {
        $active = User::factory()->create(['firebase_uid' => 'firebase-active']);
        $inactive = User::factory()->create(['firebase_uid' => 'firebase-inactive', 'is_active' => false]);
        $admin = User::factory()->create(['firebase_uid' => 'firebase-admin', 'role_id' => 1]);

        foreach ([
            $this->token($active->firebase_uid, ['exp' => time() - 60]),
            $this->token($active->firebase_uid, ['aud' => 'another-project']),
            $this->token($inactive->firebase_uid),
            $this->token($admin->firebase_uid),
        ] as $token) {
            $this->getJson(route('account'), ['Authorization' => 'Bearer '.$token])->assertUnauthorized();
        }
    }

    public function test_enrollment_is_repeatable_and_requires_an_explicit_link_for_existing_email(): void
    {
        $existing = User::factory()->create();
        $conflicting = $this->token('different-uid', ['email' => $existing->email]);
        $this->postJson(route('firebase.customer'), [], ['Authorization' => 'Bearer '.$conflicting])->assertConflict();
        $this->assertNull($existing->fresh()->firebase_uid);

        $token = $this->token('new-customer', ['email' => 'new@example.com']);
        $headers = ['Authorization' => 'Bearer '.$token];
        $this->postJson(route('firebase.customer'), ['name' => 'New Customer'], $headers)->assertOk();
        $this->postJson(route('firebase.customer'), [], $headers)->assertOk();
        $this->get(route('account'), $headers)->assertOk()->assertSee('New Customer');
        $this->assertDatabaseCount('users', 2);
        $this->assertGuest('web');
    }

    private function token(string $uid, array $claims = []): string
    {
        return JWT::encode($claims + [
            'sub' => $uid,
            'aud' => 'storefront-test',
            'iss' => 'https://securetoken.google.com/storefront-test',
            'iat' => time() - 120,
            'auth_time' => time() - 120,
            'exp' => time() + 3600,
            'firebase' => ['sign_in_provider' => 'password'],
        ], self::$signingKey, 'RS256', 'test-key');
    }

    private function createSigningKey(): OpenSSLAsymmetricKey
    {
        // XAMPP may omit a default configuration path for OpenSSL.
        $config = tempnam(sys_get_temp_dir(), 'firebase-test-');
        try {
            file_put_contents($config, "# OpenSSL test configuration\n");
            $key = openssl_pkey_new(['private_key_bits' => 2048, 'config' => $config]);
            $this->assertInstanceOf(OpenSSLAsymmetricKey::class, $key);

            return $key;
        } finally {
            unlink($config);
        }
    }
}
