<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Models\Sku;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class VendorReturnRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_routes_require_an_approved_vendor(): void
    {
        [$return] = $this->createReturn();
        $index = route('vendor.return-requests.index');

        $this->get($index)->assertRedirect(route('login'));
        $this->getJson($index)->assertUnauthorized();
        foreach (['decide', 'receive', 'inspect'] as $action) {
            $this->postJson($this->url($action, $return))->assertUnauthorized();
        }

        foreach ([User::factory()->customer()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)->getJson($index)->assertForbidden();
            $this->getJson($this->url('show', $return))->assertForbidden();
            foreach (['decide', 'receive', 'inspect'] as $action) {
                $this->postJson($this->url($action, $return))->assertForbidden();
            }
        }

        $pending = Vendor::factory()->create(['status' => 'pending']);
        $this->actingAs($pending->owner)->get($index)->assertRedirect(route('vendor.pending'));
        $this->assertSame('requested', $return->fresh()->status);
    }

    public function test_vendor_can_only_list_view_and_process_its_own_returns(): void
    {
        [$own, $vendor] = $this->createReturn();
        [$foreign, , $foreignItem] = $this->createReturn();
        $foreignBatch = $this->createBatch($foreignItem);

        $this->actingAs($vendor)->getJson(route('vendor.return-requests.index'))
            ->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $own->id);
        $this->getJson($this->url('show', $own))->assertOk()
            ->assertJsonPath('data.id', $own->id)->assertJsonPath('data.status', 'requested');
        $this->getJson($this->url('show', $foreign))->assertForbidden();
        $this->postJson($this->url('decide', $foreign), ['approve' => true])->assertForbidden();
        $foreign->update(['status' => 'approved']);
        $this->postJson($this->url('receive', $foreign))->assertForbidden();
        $this->assertSame('approved', $foreign->fresh()->status);
        $foreign->update(['status' => 'received']);
        $this->postJson($this->url('inspect', $foreign), $this->inspection($foreign, [$foreignBatch->id => 1]))
            ->assertForbidden();

        $this->assertSame('received', $foreign->fresh()->status);
        $this->assertNull($foreign->fresh()->handled_by);
        $this->assertFalse($foreign->items()->firstOrFail()->restock);
        $this->assertSame(0, $foreignBatch->fresh()->qty_on_hand);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_vendor_can_approve_and_receive_only_once_and_inspect_only_after_receipt(): void
    {
        [$return, $vendor, $item] = $this->createReturn();
        $batch = $this->createBatch($item);
        $inspection = $this->inspection($return, [$batch->id => 1]);
        $this->actingAs($vendor);

        $this->postJson($this->url('receive', $return))->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->postJson($this->url('decide', $return), ['approve' => true])
            ->assertOk()->assertJsonPath('data.status', 'approved');
        $this->assertDatabaseHas('return_requests', ['id' => $return->id, 'handled_by' => $vendor->id]);
        $this->postJson($this->url('decide', $return), ['approve' => false])
            ->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->postJson($this->url('inspect', $return), $inspection)
            ->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->postJson($this->url('receive', $return))->assertOk()->assertJsonPath('data.status', 'received');
        $this->postJson($this->url('receive', $return))->assertUnprocessable()->assertJsonValidationErrors('status');

        $this->assertSame('received', $return->fresh()->status);
        $this->assertSame(0, $batch->fresh()->qty_on_hand);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_vendor_can_reject_and_cannot_receive_a_rejected_return(): void
    {
        [$return, $vendor] = $this->createReturn();

        $this->actingAs($vendor)->postJson($this->url('decide', $return), ['approve' => false])
            ->assertOk()->assertJsonPath('data.status', 'rejected');
        $this->postJson($this->url('receive', $return))->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->assertDatabaseHas('return_requests', [
            'id' => $return->id,
            'status' => 'rejected',
            'handled_by' => $vendor->id,
        ]);
    }

    public function test_inspection_restores_quantities_to_both_original_batches_once(): void
    {
        [$return, $vendor, $item] = $this->createReturn('received');
        $first = $this->createBatch($item);
        $second = $this->createBatch($item);
        $payload = $this->inspection($return, [$first->id => 1, $second->id => 1]);

        $this->actingAs($vendor)->getJson($this->url('show', $return))
            ->assertOk()
            ->assertJsonPath('data.items.0.original_allocations', $payload['items'][0]['batches']);
        $this->get($this->url('show', $return), ['Accept' => 'text/html'])
            ->assertOk()->assertViewIs('returns.show')
            ->assertSee($this->url('inspect', $return))
            ->assertSee('data-batch="'.$first->id.'"', false)
            ->assertSee('data-batch="'.$second->id.'"', false);
        $this->postJson($this->url('inspect', $return), $payload)->assertOk()
            ->assertJsonPath('data.status', 'inspected')
            ->assertJsonPath('data.items.0.restock', true)
            ->assertJsonPath('data.items.0.batch_id', null);
        $this->postJson($this->url('inspect', $return), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('status');

        $this->assertSame('inspected', $return->fresh()->status);
        foreach ([$first, $second] as $batch) {
            $this->assertSame(1, $batch->fresh()->qty_on_hand);
            $this->assertDatabaseHas('stock_movements', [
                'batch_id' => $batch->id,
                'type' => 'return',
                'qty' => 1,
                'ref_type' => 'return_item',
                'ref_id' => $payload['items'][0]['return_item_id'],
                'created_by' => $vendor->id,
            ]);
        }
        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_damaged_items_are_inspected_without_restock(): void
    {
        [$return, $vendor, $item] = $this->createReturn('received');
        $batch = $this->createBatch($item);

        $this->actingAs($vendor)->postJson($this->url('inspect', $return), $this->inspection($return, []))
            ->assertOk()->assertJsonPath('data.status', 'inspected')->assertJsonPath('data.items.0.restock', false);

        $this->assertSame('inspected', $return->fresh()->status);
        $this->assertSame(0, $batch->fresh()->qty_on_hand);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_inspection_cannot_restore_more_than_the_original_batch_allocation(): void
    {
        [$return, $vendor, $item] = $this->createReturn('received');
        $batch = $this->createBatch($item);
        $url = $this->url('inspect', $return);

        $this->actingAs($vendor)->postJson($url, $this->inspection($return, [$batch->id => 2]))
            ->assertUnprocessable()->assertJsonValidationErrors('items');

        $this->assertSame('received', $return->fresh()->status);
        $this->assertSame(0, $batch->fresh()->qty_on_hand);
        $this->assertDatabaseCount('stock_movements', 0);

        $this->postJson($url, $this->inspection($return, [$batch->id => 1]))
            ->assertOk()
            ->assertJsonPath('data.status', 'inspected')
            ->assertJsonPath('data.items.0.batch_id', $batch->id);

        $this->assertSame(1, $batch->fresh()->qty_on_hand);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_foreign_batch_rolls_back_a_valid_batch_restock(): void
    {
        [$return, $vendor, $item] = $this->createReturn('received');
        $validBatch = $this->createBatch($item);
        [$foreign, , $foreignItem] = $this->createReturn('received');
        $foreignBatch = $this->createBatch($foreignItem);

        $this->actingAs($vendor)->postJson($this->url('inspect', $return), $this->inspection($return, [
            $validBatch->id => 1,
            $foreignBatch->id => 1,
        ]))->assertUnprocessable()->assertJsonValidationErrors('items');

        $this->assertSame('received', $return->fresh()->status);
        $this->assertSame('received', $foreign->fresh()->status);
        $this->assertFalse($return->items()->firstOrFail()->restock);
        $this->assertSame(0, $validBatch->fresh()->qty_on_hand);
        $this->assertSame(0, $foreignBatch->fresh()->qty_on_hand);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_invalid_decision_and_inspection_payloads_are_rejected(): void
    {
        [$return, $vendor, $item] = $this->createReturn();
        $batch = $this->createBatch($item);
        $this->actingAs($vendor)->postJson($this->url('decide', $return), ['approve' => 'maybe'])
            ->assertUnprocessable()->assertJsonValidationErrors('approve');
        $this->assertSame('requested', $return->fresh()->status);
        $return->update(['status' => 'received']);

        $payload = $this->inspection($return, [$batch->id => 0]);
        $this->postJson($this->url('inspect', $return), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.batches.0.qty');

        $payload = $this->inspection($return, [$batch->id => 1]);
        $payload['items'][0]['batches'][] = $payload['items'][0]['batches'][0];
        $this->postJson($this->url('inspect', $return), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.batches');

        $this->assertSame('received', $return->fresh()->status);
        $this->assertSame(0, $batch->fresh()->qty_on_hand);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    private function url(string $action, ReturnRequest $return): string
    {
        return route("vendor.return-requests.$action", $return);
    }

    private function inspection(ReturnRequest $return, array $batches): array
    {
        return ['items' => [[
            'return_item_id' => $return->items()->firstOrFail()->id,
            'batches' => array_map(
                fn (int $id, int $qty) => ['batch_id' => $id, 'qty' => $qty],
                array_keys($batches),
                array_values($batches)
            ),
        ]]];
    }

    private function createBatch(OrderItem $item): Batch
    {
        $batch = Batch::query()->create([
            'sku_id' => $item->sku_id,
            'batch_no' => 'RET-'.Str::random(8),
            'mfg_date' => today()->subMonth(),
            'exp_date' => today()->addMonths(6),
            'qty_received' => 1,
            'qty_on_hand' => 0,
            'qty_reserved' => 0,
            'status' => 'active',
        ]);
        $item->allocations()->create(['batch_id' => $batch->id, 'qty' => 1, 'status' => 'committed']);

        return $batch;
    }

    private function createReturn(string $status = 'requested'): array
    {
        $customer = User::factory()->customer()->create();
        $vendor = Vendor::factory()->approved()->create();
        $product = Product::factory()->for($vendor)->approved()->create();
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
        $vendorOrder = $order->vendorOrders()->create([
            'vendor_id' => $vendor->id,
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
        $return = ReturnRequest::query()->create([
            'vendor_order_id' => $vendorOrder->id,
            'customer_id' => $customer->id,
            'reason' => 'Return test',
            'status' => $status,
            'refund_amount' => 0,
        ]);
        $return->items()->create(['order_item_id' => $item->id, 'qty' => 2, 'restock' => false]);

        return [$return, $vendor->owner, $item];
    }
}
