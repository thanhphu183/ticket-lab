<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private const ACCOUNT = ['name' => 'An', 'email' => 'an@example.test', 'password' => 'mat-khau-dai'];

    public function test_register_signs_in_and_logout_signs_out(): void
    {
        $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('data', null);

        $this->postJson('/api/auth/register', [...self::ACCOUNT, 'is_admin' => true])->assertCreated()
            ->assertExactJson(['data' => ['name' => 'An', 'email' => 'an@example.test']]);
        $this->getJson('/api/auth/me')->assertJsonPath('data.email', 'an@example.test');
        $this->assertFalse(User::first()->is_admin);
        $this->assertNotSame(self::ACCOUNT['password'], User::first()->password);

        $this->postJson('/api/auth/logout')->assertNotFound();
        $this->assertGuest('web');
    }

    public function test_register_rejects_taken_email_and_short_password(): void
    {
        User::factory()->create(['email' => 'an@example.test']);

        $this->postJson('/api/auth/register', [...self::ACCOUNT, 'email' => 'AN@example.test'])->assertJsonValidationErrors('email');
        $this->postJson('/api/auth/register', [...self::ACCOUNT, 'email' => 'b@example.test', 'password' => 'ngan'])->assertJsonValidationErrors('password');
        $this->assertSame(1, User::count());
    }

    public function test_login_checks_the_password_and_limits_guessing(): void
    {
        User::factory()->create(['email' => 'an@example.test', 'password' => 'mat-khau-dai']);

        $this->postJson('/api/auth/login', ['email' => ' AN@example.test ', 'password' => 'mat-khau-dai'])->assertOk();
        $this->postJson('/api/auth/logout');

        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/api/auth/login', ['email' => 'an@example.test', 'password' => 'sai'])->assertUnprocessable();
        }
        $this->postJson('/api/auth/login', ['email' => 'an@example.test', 'password' => 'mat-khau-dai'])->assertTooManyRequests();
    }

    public function test_my_orders_shows_only_orders_placed_while_signed_in(): void
    {
        $event = Event::create(['title' => 'Show', 'slug' => 'show', 'venue' => 'HN', 'starts_at' => now()->addMonth(), 'is_published' => true]);
        $type = $event->ticketTypes()->create(['name' => 'Thường', 'price' => 100000, 'quantity' => 5]);
        $order = ['event' => 'show', 'name' => 'An', 'email' => 'an@example.test', 'items' => [['ticket_type_id' => $type->id, 'quantity' => 1]]];

        $this->getJson('/api/my/orders')->assertUnauthorized();
        $this->postJson('/api/orders', $order)->assertCreated(); // guest, same email

        $this->actingAs(User::factory()->create(['email' => 'an@example.test']));
        $code = $this->postJson('/api/orders', $order)->assertCreated()->json('data.code');

        $this->getJson('/api/my/orders')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', $code);
    }

    public function test_responses_carry_security_headers(): void
    {
        foreach (['/admin/login', '/api/events', '/api/khong-co'] as $path) {
            $this->get($path)
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Content-Security-Policy', "frame-ancestors 'none'; object-src 'none'; base-uri 'self'")
                ->assertHeader('Referrer-Policy', 'same-origin');
        }
    }
}
