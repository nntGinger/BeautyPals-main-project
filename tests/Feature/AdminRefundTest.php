<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Models\Sku;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\TestCase;

class AdminRefundTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_access_refund_routes(): void
    {
        $return = $this->createReturn();
        $index = route('admin.return-requests.index');
        $show = route('admin.return-requests.show', $return);

        $this->get($index)->assertRedirect(route('login'));
        $this->getJson($index)->assertUnauthorized();
        $this->getJson($show)->assertUnauthorized();
        $this->confirm($return, 'REF-1')->assertUnauthorized();

        foreach ([User::factory()->customer()->create(), User::factory()->vendor()->create()] as $user) {
            $this->actingAs($user)->getJson($index)->assertForbidden();
            $this->getJson($show)->assertForbidden();
            $this->confirm($return, 'REF-1')->assertForbidden();
        }

        $this->assertUnconfirmed($return);
    }

    public function test_admin_can_list_returns_and_view_details_and_calculated_quote(): void
    {
        $return = $this->createReturn();
        $pending = $this->createReturn('requested');
        $item = $return->items()->firstOrFail()->orderItem;
        $this->actingAs(User::factory()->admin()->create());

        $this->getJson(route('admin.return-requests.index'))->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('data.0.id', $pending->id)
            ->assertJsonPath('data.1.id', $return->id);
        $this->getJson(route('admin.return-requests.show', $return))->assertOk()
            ->assertJsonPath('data.customer.id', $return->customer_id)
            ->assertJsonPath('data.vendor.id', $return->vendorOrder->vendor_id)
            ->assertJsonPath('data.status', 'inspected')
            ->assertJsonPath('data.items.0.product_name', $item->product_name)
            ->assertJsonPath('data.items.0.sku_code', $item->sku_code)
            ->assertJsonPath('data.items.0.qty', 1)
            ->assertJsonPath('data.estimated_refund_amount', 90000)
            ->assertJsonPath('data.confirmation', null)
            ->assertJsonCount(0, 'data.audit_logs');
        $this->getJson(route('admin.return-requests.show', $pending))->assertOk()
            ->assertJsonPath('data.status', 'requested')
            ->assertJsonPath('data.estimated_refund_amount', null);
        $this->getJson(route('admin.return-requests.show', $pending->id + 100))->assertNotFound();
        $this->assertUnconfirmed($return);
    }

    public function test_admin_confirms_refund_and_can_view_confirmation_and_matching_audit_log(): void
    {
        $admin = User::factory()->admin()->create();
        $return = $this->createReturn();
        $otherReturn = $this->createReturn();
        $this->actingAs($admin);
        $this->confirm($otherReturn, 'OTHER-REF')->assertOk();
        $this->confirm($return, ' REF-90000 ')->assertOk()
            ->assertJsonPath('data.status', 'refunded')
            ->assertJsonPath('data.refund_amount', 90000);

        $this->assertDatabaseHas('return_requests', [
            'id' => $return->id,
            'status' => 'refunded',
            'refund_amount' => 90000,
        ]);
        $this->assertDatabaseHas('return_refund_confirmations', [
            'return_request_id' => $return->id,
            'reference' => 'REF-90000',
            'amount' => 90000,
            'confirmed_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'entity_type' => 'return_request',
            'entity_id' => $return->id,
            'action' => 'return_refund.confirmed',
            'actor_id' => $admin->id,
        ]);
        $this->getJson(route('admin.return-requests.show', $return))->assertOk()
            ->assertJsonPath('data.estimated_refund_amount', null)
            ->assertJsonPath('data.confirmation.reference', 'REF-90000')
            ->assertJsonPath('data.confirmation.amount', 90000)
            ->assertJsonPath('data.confirmation.confirmed_by', $admin->id)
            ->assertJsonCount(1, 'data.audit_logs')
            ->assertJsonPath('data.audit_logs.0.actor_id', $admin->id)
            ->assertJsonPath('data.audit_logs.0.old_values.status', 'inspected')
            ->assertJsonPath('data.audit_logs.0.new_values.status', 'refunded')
            ->assertJsonPath('data.audit_logs.0.new_values.refund_amount', 90000)
            ->assertJsonPath('data.audit_logs.0.new_values.reference', 'REF-90000');
    }

    public function test_admin_cannot_confirm_before_inspection(): void
    {
        $return = $this->createReturn('received');
        $this->actingAs(User::factory()->admin()->create());

        $this->confirm($return, 'REF-EARLY')->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->assertUnconfirmed($return, 'received');
    }

    public function test_admin_can_record_a_manually_verified_refund_from_the_blade_screen(): void
    {
        $return = $this->createReturn();
        $show = route('admin.return-requests.show', $return);
        $url = route('admin.return-requests.refund.confirm', $return);
        $headers = ['Accept' => 'text/html'];
        $this->actingAs(User::factory()->admin()->create());

        $this->get($show, $headers)->assertOk()->assertViewIs('returns.show')
            ->assertSee('90.000')->assertSee($url)->assertSee('transaction_verified');
        $this->post($url, ['reference' => 'BLADE-REF', 'transaction_verified' => '1'], $headers)
            ->assertRedirect($show);
        $this->get($show, $headers)->assertOk()->assertSee('BLADE-REF')
            ->assertSee('return_refund.confirmed')->assertDontSee('transaction_verified');
    }

    public function test_admin_cannot_confirm_the_same_return_twice(): void
    {
        $return = $this->createReturn();
        $this->actingAs(User::factory()->admin()->create());

        $this->confirm($return, 'REF-FIRST')->assertOk();
        $this->confirm($return, 'REF-SECOND')->assertUnprocessable()->assertJsonValidationErrors('status');

        $this->assertDatabaseHas('return_refund_confirmations', ['return_request_id' => $return->id, 'reference' => 'REF-FIRST']);
        $this->assertDatabaseCount('return_refund_confirmations', 1);
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_admin_cannot_reuse_a_refund_reference(): void
    {
        $first = $this->createReturn();
        $second = $this->createReturn();
        $this->actingAs(User::factory()->admin()->create());

        $this->confirm($first, 'REF-SHARED')->assertOk();
        $this->confirm($second, 'REF-SHARED')->assertUnprocessable()->assertJsonValidationErrors('reference');

        $this->assertSame('inspected', $second->fresh()->status);
        $this->assertSame(0, $second->fresh()->refund_amount);
        $this->assertDatabaseMissing('return_refund_confirmations', ['return_request_id' => $second->id]);
        $this->assertDatabaseCount('return_refund_confirmations', 1);
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_confirmation_rejects_invalid_references_missing_attestation_and_client_amounts(): void
    {
        $return = $this->createReturn();
        $url = route('admin.return-requests.refund.confirm', $return);
        $this->actingAs(User::factory()->admin()->create());

        $this->confirm($return, '   ')->assertUnprocessable()->assertJsonValidationErrors('reference');
        $this->confirm($return, str_repeat('x', 101))->assertUnprocessable()->assertJsonValidationErrors('reference');
        $this->postJson($url, ['reference' => 'VALID'])->assertUnprocessable()->assertJsonValidationErrors('transaction_verified');
        $this->postJson($url, ['reference' => 'VALID', 'transaction_verified' => false])
            ->assertUnprocessable()->assertJsonValidationErrors('transaction_verified');
        $this->postJson($url, ['reference' => 'VALID', 'transaction_verified' => true, 'amount' => 1, 'refund_amount' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors(['amount', 'refund_amount']);

        $this->assertUnconfirmed($return);
    }

    public function test_audit_failure_rolls_back_and_admin_can_retry_the_same_reference(): void
    {
        $return = $this->createReturn();
        $this->actingAs(User::factory()->admin()->create());
        $event = 'eloquent.creating: '.AuditLog::class;
        Event::listen($event, static function (): void {
            throw new RuntimeException('Simulated refund audit failure');
        });

        try {
            $this->confirm($return, 'REF-RETRY')->assertInternalServerError();
        } finally {
            Event::forget($event);
        }

        $this->assertUnconfirmed($return);
        $this->confirm($return, 'REF-RETRY')->assertOk()->assertJsonPath('data.status', 'refunded');
        $this->assertDatabaseCount('return_refund_confirmations', 1);
        $this->assertDatabaseCount('audit_logs', 1);
    }

    private function confirm(ReturnRequest $return, string $reference): TestResponse
    {
        return $this->postJson(route('admin.return-requests.refund.confirm', $return), [
            'reference' => $reference,
            'transaction_verified' => true,
        ]);
    }

    private function assertUnconfirmed(ReturnRequest $return, string $status = 'inspected'): void
    {
        $this->assertSame($status, $return->fresh()->status);
        $this->assertSame(0, $return->fresh()->refund_amount);
        $this->assertDatabaseCount('return_refund_confirmations', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    private function createReturn(string $status = 'inspected'): ReturnRequest
    {
        $customer = User::factory()->customer()->create();
        $product = Product::factory()->approved()->create();
        $sku = Sku::factory()->for($product)->create(['price' => 100000]);
        $order = Order::query()->create([
            'order_code' => 'ORD-'.Str::random(16),
            'customer_id' => $customer->id,
            'receiver' => $customer->name,
            'phone' => '0900000000',
            'address_text' => 'Test address',
            'subtotal' => 200000,
            'grand_total' => 180000,
            'status' => 'processing',
            'idempotency_key' => (string) Str::uuid(),
            'placed_at' => now()->subDays(2),
        ]);
        $vendorOrder = $order->vendorOrders()->create([
            'vendor_id' => $product->vendor_id,
            'vo_code' => 'VO-'.Str::random(16),
            'status' => 'delivered',
            'subtotal' => 200000,
            'discount' => 20000,
            'total' => 180000,
            'delivered_at' => now()->subDay(),
        ]);
        $item = $vendorOrder->items()->create([
            'sku_id' => $sku->id,
            'product_name' => $product->name,
            'sku_code' => $sku->sku_code,
            'unit_price' => 100000,
            'qty' => 2,
            'line_total' => 200000,
            'commission_rate' => 10,
            'commission_amount' => 20000,
        ]);
        $return = ReturnRequest::query()->create([
            'vendor_order_id' => $vendorOrder->id,
            'customer_id' => $customer->id,
            'reason' => 'Refund test',
            'status' => $status,
            'refund_amount' => 0,
        ]);
        $return->items()->create(['order_item_id' => $item->id, 'qty' => 1, 'restock' => false]);

        return $return;
    }
}
