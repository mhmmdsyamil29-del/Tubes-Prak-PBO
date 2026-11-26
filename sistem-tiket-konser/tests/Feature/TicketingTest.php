<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Exceptions\TicketingException;
use App\Models\Event;
use App\Models\Order;
use App\Models\TicketCategory;
use App\Models\User;
use App\Services\CheckInService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class TicketingTest extends TestCase
{
    use RefreshDatabase;

    private function makeEvent(array $overrides = []): Event
    {
        return Event::create(array_merge([
            'title' => 'Konser Uji',
            'slug' => 'konser-uji-'.Str::lower(Str::random(6)),
            'artist' => 'Band Uji',
            'venue' => 'Gedung Uji',
            'city' => 'Jakarta',
            'starts_at' => now()->addMonth(),
            'status' => EventStatus::Published,
            'max_per_user' => 4,
        ], $overrides));
    }

    private function makeCategory(Event $event, int $quota = 10, string $name = 'Festival'): TicketCategory
    {
        return $event->categories()->create(['name' => $name, 'price' => 100000, 'quota' => $quota]);
    }

    private function userWithRole(UserRole $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function orders(): OrderService
    {
        return app(OrderService::class);
    }

    private function assertTicketingFails(callable $action): void
    {
        try {
            $action();
            $this->fail('Seharusnya melempar TicketingException.');
        } catch (TicketingException $e) {
            $this->assertNotEmpty($e->getMessage());
        }
    }

    private function paidOrder(Event $event, TicketCategory $category, int $qty = 1): Order
    {
        $order = $this->orders()->create(User::factory()->create(), $event, [$category->id => $qty]);
        $this->orders()->submitProof($order, 'payment-proofs/uji.pdf');
        $this->orders()->approve($order, $this->userWithRole(UserRole::Admin));

        return $order;
    }

    public function test_order_reserves_stock_and_calculates_total(): void
    {
        $event = $this->makeEvent();
        $category = $this->makeCategory($event);

        $order = $this->orders()->create(User::factory()->create(), $event, [$category->id => 3]);

        $this->assertSame(300000, $order->total_amount);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(3, $category->fresh()->booked);
    }

    public function test_cannot_oversell(): void
    {
        $event = $this->makeEvent();
        $category = $this->makeCategory($event, quota: 2);

        $this->orders()->create(User::factory()->create(), $event, [$category->id => 2]);

        $this->assertTicketingFails(fn () => $this->orders()->create(User::factory()->create(), $event, [$category->id => 1]));
        $this->assertSame(2, $category->fresh()->booked);
    }

    public function test_failed_order_rolls_back_every_category(): void
    {
        $event = $this->makeEvent();
        $available = $this->makeCategory($event, quota: 10, name: 'A');
        $soldOut = $this->makeCategory($event, quota: 0, name: 'B');

        $this->assertTicketingFails(fn () => $this->orders()->create(
            User::factory()->create(), $event, [$available->id => 2, $soldOut->id => 1]
        ));

        $this->assertSame(0, $available->fresh()->booked);
        $this->assertSame(0, Order::count());
    }

    public function test_limit_per_account_is_enforced_across_orders(): void
    {
        $event = $this->makeEvent(['max_per_user' => 3]);
        $category = $this->makeCategory($event);
        $user = User::factory()->create();

        $this->orders()->create($user, $event, [$category->id => 2]);

        $this->assertTicketingFails(fn () => $this->orders()->create($user, $event, [$category->id => 2]));
        $this->assertSame(2, $category->fresh()->booked);
    }

    public function test_category_of_another_event_is_rejected(): void
    {
        $event = $this->makeEvent();
        $foreign = $this->makeCategory($this->makeEvent());

        $this->assertTicketingFails(fn () => $this->orders()->create(User::factory()->create(), $event, [$foreign->id => 1]));
        $this->assertSame(0, $foreign->fresh()->booked);
    }

    public function test_expired_order_releases_stock_only_once(): void
    {
        $event = $this->makeEvent();
        $category = $this->makeCategory($event);
        $order = $this->orders()->create(User::factory()->create(), $event, [$category->id => 2]);

        $this->travel(config('ticketing.payment_window_minutes') + 1)->minutes();

        $this->assertSame(1, $this->orders()->expireOverdue());
        $this->assertSame(0, $this->orders()->expireOverdue());
        $this->assertSame(0, $category->fresh()->booked);
        $this->assertSame(OrderStatus::Expired, $order->fresh()->status);
        $this->assertTicketingFails(fn () => $this->orders()->submitProof($order, 'x.pdf'));
    }

    public function test_cancel_releases_stock_only_once(): void
    {
        $event = $this->makeEvent();
        $category = $this->makeCategory($event);
        $order = $this->orders()->create(User::factory()->create(), $event, [$category->id => 2]);

        $this->orders()->cancel($order);

        $this->assertTicketingFails(fn () => $this->orders()->cancel($order));
        $this->assertSame(0, $category->fresh()->booked);
    }

    public function test_approval_issues_tickets_only_once(): void
    {
        $event = $this->makeEvent();
        $order = $this->paidOrder($event, $this->makeCategory($event), qty: 3);

        $this->assertSame(3, $order->tickets()->count());
        $this->assertTicketingFails(fn () => $this->orders()->approve($order, $this->userWithRole(UserRole::Admin)));
        $this->assertSame(3, $order->tickets()->count());
    }

    public function test_rejected_proof_returns_order_to_pending(): void
    {
        $event = $this->makeEvent();
        $category = $this->makeCategory($event);
        $order = $this->orders()->create(User::factory()->create(), $event, [$category->id => 1]);
        $this->orders()->submitProof($order, 'payment-proofs/buram.jpg');

        $this->orders()->reject($order, 'Bukti buram');

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->assertSame('Bukti buram', $order->fresh()->admin_note);
        $this->assertSame(1, $category->fresh()->booked);
    }

    public function test_cancelled_event_blocks_payment(): void
    {
        $event = $this->makeEvent();
        $order = $this->orders()->create(User::factory()->create(), $event, [$this->makeCategory($event)->id => 1]);

        $event->update(['status' => EventStatus::Cancelled]);

        $this->assertTicketingFails(fn () => $this->orders()->submitProof($order, 'payment-proofs/uji.pdf'));
        $this->actingAs($order->user)->get(route('orders.show', $order))->assertOk()->assertSee('Event ini dibatalkan');
    }

    public function test_ticket_can_only_enter_once_and_only_at_its_event(): void
    {
        $event = $this->makeEvent();
        $ticket = $this->paidOrder($event, $this->makeCategory($event))->tickets()->first();
        $staff = $this->userWithRole(UserRole::Petugas);
        $gate = app(CheckInService::class);

        $this->assertSame('wrong_event', $gate->checkIn($ticket->code, $this->makeEvent(), $staff)['status']);
        $this->assertSame('success', $gate->checkIn(' '.strtolower($ticket->code).' ', $event, $staff)['status']);
        $this->assertSame('already_used', $gate->checkIn($ticket->code, $event, $staff)['status']);
        $this->assertSame('invalid', $gate->checkIn('TKT-PALSU', $event, $staff)['status']);
    }

    public function test_buyer_can_order_and_upload_proof_over_http(): void
    {
        Storage::fake('local');
        $event = $this->makeEvent();
        $category = $this->makeCategory($event);
        $buyer = User::factory()->create();

        $this->actingAs($buyer)
            ->post(route('orders.store', $event), ['quantities' => [$category->id => 2]])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $order = Order::firstOrFail();

        $this->actingAs($buyer)
            ->post(route('orders.proof.store', $order), [
                'payment_proof' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame(OrderStatus::WaitingVerification, $order->fresh()->status);
        Storage::disk('local')->assertExists($order->fresh()->payment_proof_path);
    }

    public function test_business_error_is_shown_as_flash_message(): void
    {
        $event = $this->makeEvent();
        $category = $this->makeCategory($event, quota: 0);

        $this->actingAs(User::factory()->create())
            ->from(route('events.show', $event))
            ->post(route('orders.store', $event), ['quantities' => [$category->id => 1]])
            ->assertRedirect(route('events.show', $event))
            ->assertSessionHas('error');
    }

    public function test_other_users_cannot_see_order_ticket_or_proof(): void
    {
        $event = $this->makeEvent();
        $order = $this->paidOrder($event, $this->makeCategory($event));
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->get(route('orders.show', $order))->assertForbidden();
        $this->actingAs($stranger)->get(route('orders.proof.show', $order))->assertForbidden();
        $this->actingAs($stranger)->get(route('tickets.show', $order->tickets()->first()))->assertForbidden();
    }

    public function test_role_restrictions(): void
    {
        $buyer = User::factory()->create();
        $staff = $this->userWithRole(UserRole::Petugas);

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->actingAs($buyer)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($buyer)->get(route('gate.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($staff)->get(route('gate.index'))->assertOk();
    }

    public function test_registration_cannot_choose_a_role(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Iseng',
            'email' => 'iseng@contoh.test',
            'password' => 'rahasia-123',
            'password_confirmation' => 'rahasia-123',
            'role' => 'admin',
        ])->assertRedirect();

        $this->assertSame(UserRole::Pembeli, User::where('email', 'iseng@contoh.test')->firstOrFail()->role);
    }

    public function test_public_pages_render(): void
    {
        $event = $this->makeEvent();
        $this->makeCategory($event);

        $this->get(route('home'))->assertOk()->assertSee('Konser Uji');
        $this->get(route('events.show', $event))->assertOk()->assertSee('Festival');
        $this->get(route('login'))->assertOk();
        $this->get(route('register'))->assertOk();
    }

    public function test_draft_event_is_hidden_from_public(): void
    {
        $event = $this->makeEvent(['status' => EventStatus::Draft]);

        $this->get(route('events.show', $event))->assertNotFound();
        $this->actingAs($this->userWithRole(UserRole::Admin))->get(route('events.show', $event))->assertOk();
    }

    public function test_buyer_pages_render(): void
    {
        $event = $this->makeEvent();
        $order = $this->paidOrder($event, $this->makeCategory($event));
        $buyer = $order->user;

        $this->actingAs($buyer)->get(route('orders.index'))->assertOk()->assertSee($order->code);
        $this->actingAs($buyer)->get(route('orders.show', $order))->assertOk();
        $this->actingAs($buyer)->get(route('tickets.show', $order->tickets()->first()))->assertOk();
    }

    public function test_admin_and_gate_pages_render(): void
    {
        $event = $this->makeEvent();
        $order = $this->paidOrder($event, $this->makeCategory($event));
        $admin = $this->userWithRole(UserRole::Admin);

        $this->actingAs($admin);

        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Konser Uji');
        $this->get(route('admin.events.index'))->assertOk();
        $this->get(route('admin.events.create'))->assertOk();
        $this->get(route('admin.events.edit', $event))->assertOk();
        $this->get(route('admin.orders.index'))->assertOk()->assertSee($order->code);
        $this->get(route('admin.orders.show', $order))->assertOk();
        $this->get(route('gate.index', ['event_id' => $event->id]))->assertOk();

        $this->post(route('gate.check-in'), ['event_id' => $event->id, 'code' => $order->tickets()->first()->code])
            ->assertSessionHas('result');
        $this->get(route('gate.index', ['event_id' => $event->id]))->assertOk();
    }

    public function test_admin_cannot_lower_quota_below_booked(): void
    {
        $event = $this->makeEvent();
        $category = $this->makeCategory($event, quota: 10);
        $this->orders()->create(User::factory()->create(), $event, [$category->id => 3]);

        $this->actingAs($this->userWithRole(UserRole::Admin))
            ->put(route('admin.categories.update', $category), ['name' => 'Festival', 'price' => 100000, 'quota' => 2])
            ->assertSessionHas('error');

        $this->assertSame(10, $category->fresh()->quota);
    }

    public function test_sales_report_csv_escapes_formulas(): void
    {
        $event = $this->makeEvent(['title' => '=HYPERLINK("x")']);
        $order = $this->paidOrder($event, $this->makeCategory($event));

        $csv = $this->actingAs($this->userWithRole(UserRole::Admin))
            ->get(route('admin.reports.sales'))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString($order->code, $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }
}
