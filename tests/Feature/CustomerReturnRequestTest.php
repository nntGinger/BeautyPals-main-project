<?php

namespace Tests\Feature;

use App\Enums\ReturnStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Models\Sku;
use App\Models\User;
use App\Models\VendorOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerReturnRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_requires_authentication(): void
    {
        $index = route('customer.return-requests.index');

        $this->get($index)->assertRedirect(route('login'));
        $this->getJson($index)->assertUnauthorized();
        $this->getJson(route('customer.return-requests.show', 1))->assertUnauthorized();
        $this->postJson(route('customer.return-requests.store', 1))->assertUnauthorized();
    }

    public function test_vendor_and_admin_cannot_use_customer_routes(): void
    {
        [$order] = $this->deliveredOrder(User::factory()->customer()->create());

        foreach ([User::factory()->vendor()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)
                ->postJson(route('customer.return-requests.store', $order))
                ->assertForbidden();
            $this->getJson(route('customer.return-requests.index'))->assertForbidden();
            $this->getJson(route('customer.return-requests.show', 1))->assertForbidden();
        }

        $this->assertDatabaseCount('return_requests', 0);
    }

    public function test_customer_can_submit_a_return_and_view_its_current_status(): void
    {
        $customer = User::factory()->customer()->create();
        [$order, $payload] = $this->deliveredOrder($customer);

        $response = $this->actingAs($customer)
            ->postJson(route('customer.return-requests.store', $order), $payload)
            ->assertCreated()
            ->assertJsonPath('data.status', ReturnStatus::REQUESTED->value)
            ->assertJsonPath('data.items', $payload['items']);

        $id = $response->json('data.id');
        $detail = route('customer.return-requests.show', $id);
        $response->assertHeader('Location', $detail);

        $this->assertDatabaseHas('return_requests', [
            'id' => $id,
            'customer_id' => $customer->id,
            'vendor_order_id' => $order->id,
            'reason' => $payload['reason'],
            'status' => ReturnStatus::REQUESTED->value,
            'refund_amount' => 0,
        ]);
        $this->assertDatabaseHas('return_items', ['return_request_id' => $id] + $payload['items'][0]);
        $this->assertDatabaseCount('return_requests', 1);
        $this->assertDatabaseCount('return_items', 1);

        ReturnRequest::query()->findOrFail($id)->update(['status' => ReturnStatus::APPROVED->value]);

        $this->getJson($detail)
            ->assertOk()
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.status', ReturnStatus::APPROVED->value)
            ->assertJsonPath('data.items', $payload['items'])
            ->assertJsonMissingPath('data.handled_by')
            ->assertJsonMissingPath('data.items.0.batch_id');
    }

    public function test_customer_can_open_the_return_form_and_browse_returns_in_blade(): void
    {
        $customer = User::factory()->customer()->create();
        [$order, $payload] = $this->deliveredOrder($customer);
        $this->actingAs($customer);

        $this->get(route('customer.orders.show', $order->order_id))
            ->assertOk()->assertSee(route('customer.return-requests.store', $order));
        $created = $this->postJson(route('customer.return-requests.store', $order), $payload)->assertCreated();
        $this->get($created->headers->get('Location'), ['Accept' => 'text/html'])
            ->assertOk()->assertViewIs('returns.show')->assertSee($payload['reason']);
        $this->get(route('customer.return-requests.index'), ['Accept' => 'text/html'])
            ->assertOk()->assertViewIs('returns.index')->assertSee($created->headers->get('Location'));
    }

    public function test_customer_lists_only_own_returns_and_cannot_view_another_customers_return(): void
    {
        $customer = User::factory()->customer()->create();
        $otherCustomer = User::factory()->customer()->create();
        [$ownOrder, $ownPayload] = $this->deliveredOrder($customer);
        [$otherOrder, $otherPayload] = $this->deliveredOrder($otherCustomer);

        $otherId = $this->actingAs($otherCustomer)
            ->postJson(route('customer.return-requests.store', $otherOrder), $otherPayload)
            ->assertCreated()->json('data.id');
        $ownId = $this->actingAs($customer)
            ->postJson(route('customer.return-requests.store', $ownOrder), $ownPayload)
            ->assertCreated()->json('data.id');

        $this->getJson(route('customer.return-requests.index'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('total', 1)
            ->assertJsonPath('per_page', 10)
            ->assertJsonPath('data.0.id', $ownId);

        $this->getJson(route('customer.return-requests.show', $otherId))->assertNotFound();
        $this->getJson(route('customer.return-requests.show', $ownId + 100))->assertNotFound();
    }

    public function test_customer_cannot_submit_for_another_customers_order(): void
    {
        [$order, $payload] = $this->deliveredOrder(User::factory()->customer()->create());
        $this->actingAs(User::factory()->customer()->create())
            ->postJson(route('customer.return-requests.store', $order), $payload)
            ->assertForbidden();

        $this->assertNoReturns();
    }

    public function test_invalid_payload_returns_field_errors_for_json_and_flashes_errors_for_web(): void
    {
        $customer = User::factory()->customer()->create();
        [$order, $payload] = $this->deliveredOrder($customer);
        $url = route('customer.return-requests.store', $order);
        $invalidPayload = [
            'reason' => str_repeat('x', 501),
            'items' => [
                ['order_item_id' => $payload['items'][0]['order_item_id'], 'qty' => 0],
                $payload['items'][0],
            ],
        ];

        $this->actingAs($customer)->postJson($url, $invalidPayload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason', 'items.0.order_item_id', 'items.0.qty']);

        $index = route('customer.return-requests.index');
        $this->from($index)->post($url)
            ->assertRedirect($index)
            ->assertSessionHasErrors(['reason', 'items']);

        $this->assertNoReturns();
    }

    public function test_service_validation_rejects_foreign_items_and_expired_orders(): void
    {
        $customer = User::factory()->customer()->create();
        [$order, $payload] = $this->deliveredOrder($customer);
        [, $otherPayload] = $this->deliveredOrder(User::factory()->customer()->create());
        $url = route('customer.return-requests.store', $order);

        $this->actingAs($customer)->postJson($url, $otherPayload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items');

        $order->update(['delivered_at' => now()->subDays(8)]);
        $this->postJson($url, $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('order');

        $this->assertNoReturns();
    }

    public function test_completed_order_cannot_be_returned_through_json_or_web(): void
    {
        $customer = User::factory()->customer()->create();
        [$order, $payload] = $this->deliveredOrder($customer);
        $order->update(['status' => 'completed', 'completed_at' => now()]);
        $url = route('customer.return-requests.store', $order);
        $index = route('customer.return-requests.index');

        $this->actingAs($customer)->postJson($url, $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('order');

        $this->from($index)->post($url, $payload)
            ->assertRedirect($index)
            ->assertSessionHasErrors('order');

        $this->assertNoReturns();
    }

    private function assertNoReturns(): void
    {
        $this->assertDatabaseCount('return_requests', 0);
        $this->assertDatabaseCount('return_items', 0);
    }

    private function deliveredOrder(User $customer): array
    {
        $product = Product::factory()->approved()->create();
        $sku = Sku::factory()->for($product)->create(['price' => 100000]);
        $order = Order::query()->create([
            'order_code' => 'ORD-'.Str::random(16),
            'customer_id' => $customer->id,
            'receiver' => $customer->name,
            'phone' => '0900000000',
            'address_text' => 'Test address',
            'subtotal' => 200000,
            'grand_total' => 200000,
            'status' => 'processing',
            'idempotency_key' => (string) Str::uuid(),
            'placed_at' => now()->subDays(2),
        ]);
        /** @var VendorOrder $vendorOrder */
        $vendorOrder = $order->vendorOrders()->create([
            'vendor_id' => $product->vendor_id,
            'vo_code' => 'VO-'.Str::random(16),
            'status' => 'delivered',
            'subtotal' => 200000,
            'total' => 200000,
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

        return [$vendorOrder, [
            'reason' => 'Wrong item delivered',
            'items' => [['order_item_id' => $item->id, 'qty' => 1]],
        ]];
    }
}
