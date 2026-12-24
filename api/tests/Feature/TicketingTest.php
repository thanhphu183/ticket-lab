<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Filament\Resources\EventResource\Pages\EditEvent;
use App\Filament\Resources\EventResource\RelationManagers\TicketTypesRelationManager;
use App\Filament\Resources\TicketResource\Pages\ListTickets;
use App\Mail\TicketsIssued;
use App\Models\Event;
use App\Models\Order;
use App\Models\TicketType;
use App\Models\User;
use App\Services\OrderService;
use App\Services\VnPay;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class TicketingTest extends TestCase
{
    use RefreshDatabase;

    private Event $event;

    private TicketType $type;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['vnpay.hash_secret' => 'test-secret', 'vnpay.tmn_code' => 'TEST', 'vnpay.hold_minutes' => 10]);

        $this->event = Event::create([
            'title' => 'Show', 'slug' => 'show', 'venue' => 'Hà Nội',
            'starts_at' => now()->addMonth(), 'is_published' => true,
        ]);
        $this->type = $this->event->ticketTypes()->create(['name' => 'Thường', 'price' => 100000, 'quantity' => 5]);
    }

    private function buy(int $quantity = 2)
    {
        return $this->postJson('/api/orders', [
            'event' => 'show', 'name' => 'An', 'email' => 'an@example.test',
            'items' => [['ticket_type_id' => $this->type->id, 'quantity' => $quantity]],
        ]);
    }

    private function order(int $quantity = 2): Order
    {
        return Order::where('code', $this->buy($quantity)->assertCreated()->json('data.code'))->firstOrFail();
    }

    private function ipn(Order $order, array $override = [], bool $tamper = false)
    {
        $params = [
            'vnp_TxnRef' => $order->code.'261224120000',
            'vnp_Amount' => $order->total * 100,
            'vnp_OrderInfo' => 'Thanh toan don hang',
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
            ...$override,
        ];
        $params['vnp_SecureHash'] = app(VnPay::class)->sign($params);
        if ($tamper) {
            $params['vnp_Amount'] = 1;
        }

        return $this->getJson('/api/payments/vnpay/ipn?'.http_build_query($params));
    }

    public function test_only_published_events_are_visible(): void
    {
        Event::create(['title' => 'Nháp', 'slug' => 'nhap', 'venue' => 'HN', 'starts_at' => now()->addMonth()]);

        $this->getJson('/api/events')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.price_from', 100000);
        $this->getJson('/api/events/nhap')->assertNotFound();
    }

    public function test_ordering_holds_tickets(): void
    {
        $this->buy(2)->assertCreated()->assertJsonPath('data.status', 'pending')->assertJsonPath('data.total', 200000);
        $this->getJson('/api/events/show')->assertJsonPath('data.ticket_types.0.available', 3);
    }

    public function test_cannot_oversell_or_exceed_the_limit(): void
    {
        $this->buy(4)->assertCreated();
        $this->buy(2)->assertUnprocessable();
        $this->assertSame(4, $this->type->fresh()->reserved);

        $this->type->update(['quantity' => 100]);
        $this->buy(5)->assertUnprocessable();
    }

    public function test_paid_ipn_issues_tickets_once(): void
    {
        $order = $this->order();

        $this->ipn($order)->assertJsonPath('RspCode', '00');
        $this->ipn($order)->assertJsonPath('RspCode', '02');

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertSame(2, $order->tickets()->count());
        Mail::assertQueuedCount(1);
        Mail::assertQueued(TicketsIssued::class, 'an@example.test');
        $this->getJson("/api/orders/{$order->code}")->assertJsonCount(2, 'data.tickets');
    }

    public function test_ipn_rejects_bad_requests(): void
    {
        $order = $this->order();

        $this->ipn($order, tamper: true)->assertJsonPath('RspCode', '97');
        $this->ipn($order, ['vnp_Amount' => 100])->assertJsonPath('RspCode', '04');
        $this->ipn($order, ['vnp_TxnRef' => 'KHONGCO'])->assertJsonPath('RspCode', '01');
        $this->getJson('/api/payments/vnpay/ipn')->assertJsonPath('RspCode', '97');
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_failed_payment_keeps_the_hold(): void
    {
        $order = $this->order();

        $this->ipn($order, ['vnp_ResponseCode' => '24', 'vnp_TransactionStatus' => '02'])->assertJsonPath('RspCode', '00');

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->postJson("/api/orders/{$order->code}/pay")->assertOk();
    }

    public function test_payment_url_is_signed(): void
    {
        $path = '/api/orders/'.$this->order()->code.'/pay';
        $this->postJson($path, ['method' => 'KHAC'])->assertJsonValidationErrors('method');
        $url = $this->postJson($path, ['method' => 'VNPAYQR'])->assertOk()->json('payment_url');
        parse_str(parse_url($url, PHP_URL_QUERY), $params);

        $this->assertTrue(app(VnPay::class)->verify($params));
        $this->assertSame('20000000', $params['vnp_Amount']);
        $this->assertSame('VNPAYQR', $params['vnp_BankCode']);
    }

    public function test_expired_orders_release_tickets(): void
    {
        $order = $this->order();
        $this->artisan('orders:expire');
        $this->assertSame(2, $this->type->fresh()->reserved);

        $this->travel(11)->minutes();
        $this->artisan('orders:expire');
        $this->artisan('orders:expire');

        $this->assertSame(OrderStatus::Expired, $order->fresh()->status);
        $this->assertSame(0, $this->type->fresh()->reserved);
        $this->postJson("/api/orders/{$order->code}/pay")->assertConflict();
    }

    public function test_late_payment_takes_tickets_back_or_flags_a_refund(): void
    {
        $first = $this->order(4);
        $second = $this->order(1);
        $this->travel(11)->minutes();
        app(OrderService::class)->expireOverdue();

        $this->ipn($first)->assertJsonPath('RspCode', '00');
        $this->assertSame(OrderStatus::Paid, $first->fresh()->status);

        $this->type->update(['quantity' => 4]);
        $this->ipn($second)->assertJsonPath('RspCode', '00');
        $this->assertSame(OrderStatus::RefundNeeded, $second->fresh()->status);
        $this->assertSame(0, $second->tickets()->count());
        $this->assertSame(4, $this->type->fresh()->reserved);
    }

    public function test_simulator_is_off_by_default(): void
    {
        $this->postJson('/api/dev/vnpay')->assertNotFound();
    }

    public function test_only_admins_enter_the_panel(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web')->get('/admin')->assertRedirect('/admin/login');
        $this->actingAs($user, 'admin')->get('/admin')->assertForbidden();

        $user->forceFill(['is_admin' => true])->save();
        $this->actingAs($user, 'admin')->get('/admin')->assertOk();
    }

    public function test_admin_pages_render_and_check_in_works_once(): void
    {
        $order = $this->order();
        $this->ipn($order);
        $ticket = $order->tickets()->first();
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin, 'admin');

        $this->get('/admin/events')->assertOk()->assertSee('Show');
        $this->get('/admin/events/create')->assertOk();
        $this->get("/admin/events/{$this->event->id}/edit")->assertOk();
        Livewire::test(TicketTypesRelationManager::class, ['ownerRecord' => $this->event, 'pageClass' => EditEvent::class])
            ->assertCanSeeTableRecords([$this->type]);
        $this->get('/admin/orders')->assertOk()->assertSee($order->code);

        Livewire::test(ListTickets::class)
            ->assertCanSeeTableRecords([$ticket])
            ->callAction(TestAction::make('checkIn')->table($ticket))
            ->assertNotified('Đã check-in')
            ->assertActionHidden(TestAction::make('checkIn')->table($ticket));
        $this->assertNotNull($ticket->fresh()->checked_in_at);
    }
}
