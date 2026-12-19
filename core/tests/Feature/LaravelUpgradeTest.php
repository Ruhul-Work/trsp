<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ShippingChargeService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LaravelUpgradeTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_expired_backend_otp_cannot_change_a_password(): void
    {
        Carbon::setTestNow('2026-12-17 12:00:00');
        $user = $this->createUser();
        $originalPassword = $user->password;

        $response = $this->withSession([
            'otp_code' => '1234',
            'otp_user_id' => $user->id,
            'otp_generated_at' => now()->subMinutes(3),
        ])->post(route('backend.forget.password.verify'), [
            'otp' => '1234', 'new_password' => 'changed-password',
        ]);

        $this->assertFalse(json_decode($response->getContent(), true)['login']);
        $this->assertStringContainsString('expired', $response->getContent());
        $response->assertSessionMissing('otp_code');
        $this->assertSame($originalPassword, $user->fresh()->password);
    }

    public function test_valid_backend_otp_changes_the_password(): void
    {
        $user = $this->createUser();

        $response = $this->withSession([
            'otp_code' => '1234', 'otp_user_id' => $user->id,
            'otp_generated_at' => now()->subMinute(),
        ])->post(route('backend.forget.password.verify'), [
            'otp' => '1234', 'new_password' => 'changed-password',
        ]);

        $response->assertOk()->assertSessionMissing('otp_code');
        $this->assertTrue(json_decode($response->getContent(), true)['login']);
        $this->assertTrue(Hash::check('changed-password', $user->fresh()->password));
    }

    public function test_expired_frontend_otp_cannot_change_a_password(): void
    {
        Carbon::setTestNow('2026-12-17 12:00:00');
        $user = $this->createUser();
        $originalPassword = $user->password;

        $this->withSession([
            'frontend_otp_code' => '1234', 'frontend_otp_user_id' => $user->id,
            'frontend_otp_generated_at' => now()->subMinutes(3),
        ])->post(route('password.update'), [
            'otp' => '1234', 'password' => 'changed-password',
            'password_confirmation' => 'changed-password',
        ])->assertRedirect()->assertSessionHasErrors('otp')
            ->assertSessionMissing('frontend_otp_code');

        $this->assertSame($originalPassword, $user->fresh()->password);
    }

    public function test_valid_frontend_otp_changes_the_password(): void
    {
        $user = $this->createUser();

        $this->withSession([
            'frontend_otp_code' => '1234', 'frontend_otp_user_id' => $user->id,
            'frontend_otp_generated_at' => now()->subMinute(),
        ])->post(route('password.update'), [
            'otp' => '1234', 'password' => 'changed-password',
            'password_confirmation' => 'changed-password',
        ])->assertRedirect(route('login'))->assertSessionMissing('frontend_otp_code');

        $this->assertTrue(Hash::check('changed-password', $user->fresh()->password));
    }

    public function test_customer_can_log_in_with_existing_password_hash(): void
    {
        $user = $this->createUser();

        $this->post('/login', [
            'identifier' => $user->email, 'password' => 'original-password',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_sanctum_token_authentication_still_works(): void
    {
        $user = $this->createUser();
        $token = $user->createToken('upgrade-test')->plainTextToken;

        $this->withToken($token)->getJson('/api/user')
            ->assertOk()->assertJsonPath('id', $user->id);
    }

    public function test_pos_shipping_uses_database_weight_instead_of_submitted_weight(): void
    {
        $user = $this->createUser(['is_admin' => 1, 'user_role' => '1', 'status' => 1]);
        $productId = DB::table('products')->insertGetId([
            'english_name' => 'Test book', 'bangla_name' => 'Test book',
            'searchable_data' => 'Test book', 'slug' => 'test-book',
            'weight' => 750, 'isBundle' => 0,
        ]);

        $this->actingAs($user)->postJson(route('pos.shipping.summary'), [
            'cart' => [['id' => $productId, 'quantity' => 2, 'weight' => 1]],
        ])->assertOk()->assertJsonPath('total_weight_kg', 1.5)
            ->assertJsonPath('shipping_charge', 90);
    }

    public function test_pos_shipping_requires_authentication(): void
    {
        $this->postJson(route('pos.shipping.summary'), ['cart' => []])->assertUnauthorized();
    }

    public function test_empty_cart_page_renders(): void
    {
        $this->get(route('cart.show'))->assertOk();
    }

    public function test_empty_cart_cannot_open_checkout(): void
    {
        $this->from(route('cart.show'))->get(route('checkout.order.form'))
            ->assertRedirect(route('cart.show'))->assertSessionHas('message');
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('shippingBoundaries')]
    public function test_shipping_weight_boundaries(int $grams, int $expectedCharge): void
    {
        $summary = app(ShippingChargeService::class)->calculateForItems([
            ['weight' => $grams, 'quantity' => 1],
        ]);

        $this->assertSame($expectedCharge, $summary['shipping_charge']);
    }

    public static function shippingBoundaries(): array
    {
        return [[1000, 70], [1001, 90], [2000, 90], [2001, 110]];
    }

    public function test_free_shipping_remains_payment_method_specific(): void
    {
        $items = [['weight' => 1500, 'quantity' => 1, 'free_shipping_methods' => ['bkash']]];
        $shipping = app(ShippingChargeService::class);

        $this->assertSame(0, $shipping->calculateForItems($items, 'bkash')['shipping_charge']);
        $this->assertSame(90, $shipping->calculateForItems($items, 'cod')['shipping_charge']);
    }

    public function test_image_processing_can_encode_and_read_webp(): void
    {
        $manager = \Intervention\Image\ImageManager::gd();
        $encoded = $manager->create(20, 30)->toWebp();
        $decoded = $manager->read((string) $encoded);

        $this->assertSame(20, $decoded->width());
        $this->assertSame(30, $decoded->height());
    }

    private function createUser(array $attributes = []): User
    {
        return User::forceCreate(array_merge([
            'name' => 'Upgrade Test', 'email' => 'upgrade@example.test',
            'phone' => '01700000001', 'password' => Hash::make('original-password'),
        ], $attributes));
    }
}
