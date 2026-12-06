<?php

namespace Tests\Feature;

use App\Enums\ReturnStatus;
use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Models\Sku;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Returns\ReturnRefundCalculator;
use App\Services\Returns\ReturnRefundService;
use App\Services\Returns\ReturnRequestService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class ReturnRequestServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_submit_a_valid_return_request(): void
    {
        $customer = User::factory()->customer()->create();

        [$vendorOrder, $orderItem] =
            $this->createDeliveredOrder($customer);

        $service = app(ReturnRequestService::class);

        $request = $service->submit(
            $customer,
            $vendorOrder,
            'Sản phẩm không phù hợp',
            [
                [
                    'order_item_id' => $orderItem->id,
                    'qty' => 1,
                ],
            ]
        );

        $this->assertSame(
            ReturnStatus::REQUESTED->value,
            $request->status
        );

        $this->assertSame(0, $request->refund_amount);

        $this->assertDatabaseHas('return_requests', [
            'id' => $request->id,
            'vendor_order_id' => $vendorOrder->id,
            'customer_id' => $customer->id,
            'status' => 'requested',
        ]);

        $this->assertDatabaseHas('return_items', [
            'return_request_id' => $request->id,
            'order_item_id' => $orderItem->id,
            'qty' => 1,
            'restock' => 0,
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_customer_cannot_return_another_customers_order(): void
    {
        $owner = User::factory()->customer()->create();
        $otherCustomer = User::factory()->customer()->create();

        [$vendorOrder, $orderItem] =
            $this->createDeliveredOrder($owner);

        $this->expectException(AuthorizationException::class);

        try {
            app(ReturnRequestService::class)->submit(
                $otherCustomer,
                $vendorOrder,
                'Yêu cầu không hợp lệ',
                [
                    [
                        'order_item_id' => $orderItem->id,
                        'qty' => 1,
                    ],
                ]
            );
        } finally {
            $this->assertDatabaseCount('return_requests', 0);
            $this->assertDatabaseCount('return_items', 0);
        }
    }

    public function test_customer_cannot_return_more_than_purchased(): void
    {
        $customer = User::factory()->customer()->create();

        [$vendorOrder, $orderItem] =
            $this->createDeliveredOrder($customer);

        $this->expectException(ValidationException::class);

        try {
            app(ReturnRequestService::class)->submit(
                $customer,
                $vendorOrder,
                'Muốn trả nhiều hơn số lượng đã mua',
                [
                    [
                        'order_item_id' => $orderItem->id,
                        'qty' => 3,
                    ],
                ]
            );
        } finally {
            $this->assertDatabaseCount('return_requests', 0);
            $this->assertDatabaseCount('return_items', 0);
        }
    }

    private function createDeliveredOrder(User $customer): array
    {
        $vendor = Vendor::factory()->approved()->create();

        $category = Category::create([
            'name' => 'Chăm sóc da',
            'slug' => 'category-'.Str::random(12),
        ]);

        $product = Product::create([
            'vendor_id' => $vendor->id,
            'category_id' => $category->id,
            'name' => 'Serum Test',
            'slug' => 'serum-'.Str::random(12),
            'status' => 'approved',
        ]);

        $sku = Sku::create([
            'product_id' => $product->id,
            'sku_code' => 'SKU-'.Str::random(12),
            'variant_name' => '30ml',
            'price' => 100000,
            'is_active' => true,
        ]);

        $order = Order::create([
            'order_code' => 'ORD-'.Str::random(16),
            'customer_id' => $customer->id,
            'receiver' => $customer->name,
            'phone' => '0900000000',
            'address_text' => 'Địa chỉ kiểm thử',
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

        $orderItem = $vendorOrder->items()->create([
            'sku_id' => $sku->id,
            'product_name' => $product->name,
            'sku_code' => $sku->sku_code,
            'unit_price' => 100000,
            'qty' => 2,
            'line_total' => 200000,
            'commission_rate' => 10,
            'commission_amount' => 20000,
        ]);

        return [$vendorOrder, $orderItem];
    }

    public function test_completed_order_cannot_be_returned(): void
    {
        $customer = User::factory()->customer()->create();

        [$vendorOrder, $orderItem] =
            $this->createDeliveredOrder($customer);

        $vendorOrder->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        $this->expectException(ValidationException::class);

        try {
            app(ReturnRequestService::class)->submit(
                $customer,
                $vendorOrder,
                'Yêu cầu trả hàng',
                [
                    [
                        'order_item_id' => $orderItem->id,
                        'qty' => 1,
                    ],
                ]
            );
        } finally {
            $this->assertDatabaseCount('return_requests', 0);
            $this->assertDatabaseCount('return_items', 0);
        }
    }

    public function test_return_is_rejected_after_seven_days(): void
    {
        $customer = User::factory()->customer()->create();

        [$vendorOrder, $orderItem] =
            $this->createDeliveredOrder($customer);

        $vendorOrder->update([
            'delivered_at' => now()->subDays(8),
        ]);

        $this->expectException(ValidationException::class);

        try {
            app(ReturnRequestService::class)->submit(
                $customer,
                $vendorOrder,
                'Yêu cầu trả hàng quá hạn',
                [
                    [
                        'order_item_id' => $orderItem->id,
                        'qty' => 1,
                    ],
                ]
            );
        } finally {
            $this->assertDatabaseCount('return_requests', 0);
            $this->assertDatabaseCount('return_items', 0);
        }
    }

    public function test_multiple_returns_cannot_exceed_purchased_quantity(): void
    {
        $customer = User::factory()->customer()->create();

        [$vendorOrder, $orderItem] =
            $this->createDeliveredOrder($customer);

        $service = app(ReturnRequestService::class);

        $lines = [
            [
                'order_item_id' => $orderItem->id,
                'qty' => 1,
            ],
        ];

        // Yêu cầu lần 1: trả 1/2 sản phẩm.
        $service->submit(
            $customer,
            $vendorOrder,
            'Trả sản phẩm thứ nhất',
            $lines
        );

        // Yêu cầu lần 2: trả thêm 1/2 sản phẩm.
        $service->submit(
            $customer,
            $vendorOrder,
            'Trả sản phẩm thứ hai',
            $lines
        );

        $this->assertDatabaseCount('return_requests', 2);
        $this->assertDatabaseCount('return_items', 2);

        // Lần 3 phải bị từ chối vì đã yêu cầu trả đủ 2 sản phẩm.
        $this->expectException(ValidationException::class);

        try {
            $service->submit(
                $customer,
                $vendorOrder,
                'Yêu cầu trả vượt số lượng',
                $lines
            );
        } finally {
            $this->assertDatabaseCount('return_requests', 2);
            $this->assertDatabaseCount('return_items', 2);
        }
    }

    public function test_vendor_can_approve_return_request_only_once(): void
    {
        $customer = User::factory()->customer()->create();

        [$vendorOrder, $orderItem] =
            $this->createDeliveredOrder($customer);

        $service = app(ReturnRequestService::class);

        $returnRequest = $service->submit(
            $customer,
            $vendorOrder,
            'Sản phẩm không phù hợp',
            [
                [
                    'order_item_id' => $orderItem->id,
                    'qty' => 1,
                ],
            ]
        );

        $vendorUser = $vendorOrder->vendor->owner;

        $approved = $service->decide(
            $vendorUser,
            $returnRequest,
            true
        );

        $this->assertSame(
            ReturnStatus::APPROVED->value,
            $approved->status
        );

        $this->assertDatabaseHas('return_requests', [
            'id' => $returnRequest->id,
            'status' => 'approved',
            'handled_by' => $vendorUser->id,
        ]);

        // Duyệt yêu cầu chưa được tự động hoàn kho.
        $this->assertDatabaseCount('stock_movements', 0);

        // Xét duyệt lại phải bị từ chối.
        try {
            $service->decide($vendorUser, $returnRequest, true);
            $this->fail('Không được xét duyệt hai lần.');
        } catch (ValidationException) {
            $this->assertSame(
                'approved',
                $returnRequest->fresh()->status
            );
        }
    }

    public function test_other_vendor_cannot_approve_return_request(): void
    {
        $customer = User::factory()->customer()->create();

        [$vendorOrder, $orderItem] =
            $this->createDeliveredOrder($customer);

        $service = app(ReturnRequestService::class);

        $returnRequest = $service->submit(
            $customer,
            $vendorOrder,
            'Yêu cầu kiểm thử phân quyền',
            [
                [
                    'order_item_id' => $orderItem->id,
                    'qty' => 1,
                ],
            ]
        );

        // Tạo Vendor khác, không sở hữu đơn hàng.
        $otherVendor = Vendor::factory()
            ->approved()
            ->create();

        try {
            $service->decide(
                $otherVendor->owner,
                $returnRequest,
                true
            );

            $this->fail('Vendor khác không được xét duyệt.');
        } catch (AuthorizationException) {
            $this->assertSame(
                'requested',
                $returnRequest->fresh()->status
            );
        }
    }

    public function test_vendor_can_reject_return_request(): void
    {
        $customer = User::factory()->customer()->create();

        [$vendorOrder, $orderItem] =
            $this->createDeliveredOrder($customer);

        $service = app(ReturnRequestService::class);

        $request = $service->submit(
            $customer,
            $vendorOrder,
            'Muốn trả sản phẩm',
            [
                [
                    'order_item_id' => $orderItem->id,
                    'qty' => 1,
                ],
            ]
        );

        $vendorUser = $vendorOrder->vendor->owner;

        $rejected = $service->decide(
            $vendorUser,
            $request,
            false
        );

        $this->assertSame(
            ReturnStatus::REJECTED->value,
            $rejected->status
        );

        $this->assertSame(
            $vendorUser->id,
            $rejected->handled_by
        );

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_vendor_can_receive_approved_return_only_once(): void
    {
        $customer = User::factory()->customer()->create();

        [$vendorOrder, $orderItem] =
            $this->createDeliveredOrder($customer);

        $service = app(ReturnRequestService::class);

        $request = $service->submit(
            $customer,
            $vendorOrder,
            'Trả hàng sau khi nhận',
            [
                [
                    'order_item_id' => $orderItem->id,
                    'qty' => 1,
                ],
            ]
        );

        $vendorUser = $vendorOrder->vendor->owner;

        $service->decide($vendorUser, $request, true);

        $received = $service->receive(
            $vendorUser,
            $request
        );

        $this->assertSame(
            ReturnStatus::RECEIVED->value,
            $received->status
        );

        $this->assertDatabaseCount('stock_movements', 0);

        $this->assertDatabaseHas('return_items', [
            'return_request_id' => $request->id,
            'restock' => 0,
        ]);

        // Nhận lại lần hai phải thất bại.
        try {
            $service->receive($vendorUser, $request);

            $this->fail('Không được nhận hàng hai lần.');
        } catch (ValidationException) {
            $this->assertSame(
                'received',
                $request->fresh()->status
            );
        }
    }

    public function test_vendor_cannot_receive_unapproved_return(): void
    {
        $customer = User::factory()->customer()->create();

        [$vendorOrder, $orderItem] =
            $this->createDeliveredOrder($customer);

        $service = app(ReturnRequestService::class);

        $request = $service->submit(
            $customer,
            $vendorOrder,
            'Yêu cầu đang chờ duyệt',
            [
                [
                    'order_item_id' => $orderItem->id,
                    'qty' => 1,
                ],
            ]
        );

        $vendorUser = $vendorOrder->vendor->owner;

        $this->expectException(ValidationException::class);

        try {
            $service->receive($vendorUser, $request);
        } finally {
            $this->assertSame(
                'requested',
                $request->fresh()->status
            );

            $this->assertDatabaseCount('stock_movements', 0);
        }
    }

    private function createCommittedBatch(
        OrderItem $orderItem,
        int $qty,
        string $suffix
    ): Batch {
        // Mô phỏng hàng đã được xuất khỏi kho.
        $batch = Batch::create([
            'sku_id' => $orderItem->sku_id,
            'batch_no' => 'RET-'.$suffix.'-'.Str::random(8),
            'mfg_date' => today()->subMonth(),
            'exp_date' => today()->addMonths(6),
            'qty_received' => $qty,
            'qty_on_hand' => 0,
            'qty_reserved' => 0,
            'status' => 'active',
        ]);

        // Lưu lại nguồn Batch thực tế của OrderItem.
        $orderItem->allocations()->create([
            'batch_id' => $batch->id,
            'qty' => $qty,
            'status' => 'committed',
        ]);

        return $batch;
    }

    public function test_restock_returns_quantity_to_original_batch_only_once(): void
    {
        $customer = User::factory()->customer()->create();

        [$vendorOrder, $orderItem] =
            $this->createDeliveredOrder($customer);

        $batch = $this->createCommittedBatch(
            $orderItem,
            2,
            'SINGLE'
        );

        $service = app(ReturnRequestService::class);

        $request = $service->submit(
            $customer,
            $vendorOrder,
            'Trả một sản phẩm',
            [
                [
                    'order_item_id' => $orderItem->id,
                    'qty' => 1,
                ],
            ]
        );

        $vendorUser = $vendorOrder->vendor->owner;

        $service->decide($vendorUser, $request, true);
        $service->receive($vendorUser, $request);

        $returnItem = $request->items()->firstOrFail();

        $inspected = $service->inspectAndRestock(
            $vendorUser,
            $request,
            [
                $returnItem->id => [
                    $batch->id => 1,
                ],
            ]
        );

        $this->assertSame(
            ReturnStatus::INSPECTED->value,
            $inspected->status
        );

        $this->assertSame(1, $batch->fresh()->qty_on_hand);

        $this->assertDatabaseHas('stock_movements', [
            'batch_id' => $batch->id,
            'type' => 'return',
            'qty' => 1,
            'ref_type' => 'return_item',
            'ref_id' => $returnItem->id,
        ]);

        $this->assertDatabaseCount('stock_movements', 1);

        // Gọi lại không được cộng tồn lần hai.
        try {
            $service->inspectAndRestock(
                $vendorUser,
                $request,
                [
                    $returnItem->id => [
                        $batch->id => 1,
                    ],
                ]
            );

            $this->fail('Không được hoàn kho hai lần.');
        } catch (ValidationException) {
            $this->assertSame(1, $batch->fresh()->qty_on_hand);
            $this->assertDatabaseCount('stock_movements', 1);
        }
    }

    public function test_restock_can_restore_items_to_two_original_batches(): void
    {
        $customer = User::factory()->customer()->create();

        [$vendorOrder, $orderItem] =
            $this->createDeliveredOrder($customer);

        $batchA = $this->createCommittedBatch(
            $orderItem, 1, 'A'
        );

        $batchB = $this->createCommittedBatch(
            $orderItem, 1, 'B'
        );

        $service = app(ReturnRequestService::class);

        $request = $service->submit(
            $customer,
            $vendorOrder,
            'Trả cả hai sản phẩm',
            [
                [
                    'order_item_id' => $orderItem->id,
                    'qty' => 2,
                ],
            ]
        );

        $vendorUser = $vendorOrder->vendor->owner;

        $service->decide($vendorUser, $request, true);
        $service->receive($vendorUser, $request);

        $returnItem = $request->items()->firstOrFail();

        $service->inspectAndRestock(
            $vendorUser,
            $request,
            [
                $returnItem->id => [
                    $batchA->id => 1,
                    $batchB->id => 1,
                ],
            ]
        );

        $this->assertSame(1, $batchA->fresh()->qty_on_hand);
        $this->assertSame(1, $batchB->fresh()->qty_on_hand);

        $this->assertDatabaseCount('stock_movements', 2);

        $this->assertDatabaseHas('stock_movements', [
            'batch_id' => $batchA->id,
            'type' => 'return',
            'qty' => 1,
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'batch_id' => $batchB->id,
            'type' => 'return',
            'qty' => 1,
        ]);

        $this->assertNull($returnItem->fresh()->batch_id);
        $this->assertTrue($returnItem->fresh()->restock);
    }

    public function test_invalid_batch_rolls_back_entire_restock(): void
    {
        $customer = User::factory()->customer()->create();

        [$vendorOrder, $orderItem] =
            $this->createDeliveredOrder($customer);

        $batch = $this->createCommittedBatch(
            $orderItem,
            2,
            'ROLLBACK'
        );

        $service = app(ReturnRequestService::class);

        $request = $service->submit(
            $customer,
            $vendorOrder,
            'Kiểm thử rollback',
            [
                [
                    'order_item_id' => $orderItem->id,
                    'qty' => 2,
                ],
            ]
        );

        $vendorUser = $vendorOrder->vendor->owner;

        $service->decide($vendorUser, $request, true);
        $service->receive($vendorUser, $request);

        $returnItem = $request->items()->firstOrFail();

        try {
            $service->inspectAndRestock(
                $vendorUser,
                $request,
                [
                    $returnItem->id => [
                        $batch->id => 1,
                        999999 => 1,
                    ],
                ]
            );

            $this->fail('Batch không hợp lệ phải bị từ chối.');
        } catch (ValidationException) {
            // Batch hợp lệ đã xử lý trước đó cũng phải rollback.
            $this->assertSame(
                0,
                $batch->fresh()->qty_on_hand
            );

            $this->assertSame(
                ReturnStatus::RECEIVED->value,
                $request->fresh()->status
            );

            $this->assertDatabaseCount('stock_movements', 0);

            $this->assertFalse(
                $returnItem->fresh()->restock
            );
        }
    }

    public function test_multiple_returns_cannot_restock_more_than_original_batch_allocation(): void
    {
        $customer = User::factory()->customer()->create();

        [$vendorOrder, $orderItem] =
            $this->createDeliveredOrder($customer);

        // Đơn có 2 sản phẩm: mỗi Batch đã xuất 1.
        $batchA = $this->createCommittedBatch(
            $orderItem, 1, 'LIMIT-A'
        );

        $batchB = $this->createCommittedBatch(
            $orderItem, 1, 'LIMIT-B'
        );

        $service = app(ReturnRequestService::class);
        $vendorUser = $vendorOrder->vendor->owner;

        $lines = [
            [
                'order_item_id' => $orderItem->id,
                'qty' => 1,
            ],
        ];

        // Hai yêu cầu hợp lệ, mỗi yêu cầu trả 1/2.
        $request1 = $service->submit(
            $customer,
            $vendorOrder,
            'Trả sản phẩm thứ nhất',
            $lines
        );

        $request2 = $service->submit(
            $customer,
            $vendorOrder,
            'Trả sản phẩm thứ hai',
            $lines
        );

        foreach ([$request1, $request2] as $request) {
            $service->decide($vendorUser, $request, true);
            $service->receive($vendorUser, $request);
        }

        $item1 = $request1->items()->firstOrFail();
        $item2 = $request2->items()->firstOrFail();

        // Yêu cầu thứ nhất hoàn 1 sản phẩm về LOT-A.
        $service->inspectAndRestock(
            $vendorUser,
            $request1,
            [
                $item1->id => [
                    $batchA->id => 1,
                ],
            ]
        );

        $this->assertSame(1, $batchA->fresh()->qty_on_hand);
        $this->assertSame(0, $batchB->fresh()->qty_on_hand);

        // Yêu cầu thứ hai cố hoàn thêm 1 về LOT-A.
        // Phải bị từ chối vì LOT-A chỉ xuất 1 sản phẩm.
        try {
            $service->inspectAndRestock(
                $vendorUser,
                $request2,
                [
                    $item2->id => [
                        $batchA->id => 1,
                    ],
                ]
            );

            $this->fail(
                'Không được hoàn kho vượt phân bổ Batch gốc.'
            );
        } catch (ValidationException) {
            $this->assertSame(
                1,
                $batchA->fresh()->qty_on_hand
            );

            $this->assertSame(
                ReturnStatus::RECEIVED->value,
                $request2->fresh()->status
            );

            $this->assertDatabaseCount('stock_movements', 1);
        }

        // Nhập về LOT-B mới hợp lệ.
        $service->inspectAndRestock(
            $vendorUser,
            $request2,
            [
                $item2->id => [
                    $batchB->id => 1,
                ],
            ]
        );

        $this->assertSame(1, $batchA->fresh()->qty_on_hand);
        $this->assertSame(1, $batchB->fresh()->qty_on_hand);

        $this->assertDatabaseCount('stock_movements', 2);

        $this->assertSame(
            ReturnStatus::INSPECTED->value,
            $request2->fresh()->status
        );
    }

    public function test_other_vendor_cannot_restock_returned_items(): void
    {
        $customer = User::factory()->customer()->create();

        [$vendorOrder, $orderItem] =
            $this->createDeliveredOrder($customer);

        $batch = $this->createCommittedBatch(
            $orderItem, 2, 'AUTH'
        );

        $service = app(ReturnRequestService::class);

        $request = $service->submit(
            $customer,
            $vendorOrder,
            'Trả sản phẩm',
            [
                [
                    'order_item_id' => $orderItem->id,
                    'qty' => 1,
                ],
            ]
        );

        $vendorUser = $vendorOrder->vendor->owner;

        $service->decide($vendorUser, $request, true);
        $service->receive($vendorUser, $request);

        $returnItem = $request->items()->firstOrFail();

        // Vendor khác không sở hữu đơn hàng.
        $otherVendor = Vendor::factory()
            ->approved()
            ->create();

        try {
            $service->inspectAndRestock(
                $otherVendor->owner,
                $request,
                [
                    $returnItem->id => [
                        $batch->id => 1,
                    ],
                ]
            );

            $this->fail(
                'Vendor khác không được phép hoàn kho.'
            );
        } catch (AuthorizationException) {
            $this->assertSame(
                0,
                $batch->fresh()->qty_on_hand
            );

            $this->assertSame(
                ReturnStatus::RECEIVED->value,
                $request->fresh()->status
            );

            $this->assertDatabaseCount(
                'stock_movements', 0
            );
        }
    }

    public function test_damaged_return_is_inspected_without_restock(): void
    {
        $customer = User::factory()->customer()->create();

        [$vendorOrder, $orderItem] =
            $this->createDeliveredOrder($customer);

        $batch = $this->createCommittedBatch(
            $orderItem, 2, 'DAMAGED'
        );

        $service = app(ReturnRequestService::class);

        $request = $service->submit(
            $customer,
            $vendorOrder,
            'Sản phẩm bị hỏng bao bì',
            [
                [
                    'order_item_id' => $orderItem->id,
                    'qty' => 1,
                ],
            ]
        );

        $vendorUser = $vendorOrder->vendor->owner;

        $service->decide($vendorUser, $request, true);
        $service->receive($vendorUser, $request);

        $returnItem = $request->items()->firstOrFail();

        // Không có Batch nào được duyệt để nhập kho.
        $inspected = $service->inspectAndRestock(
            $vendorUser,
            $request,
            [
                $returnItem->id => [],
            ]
        );

        $this->assertSame(
            ReturnStatus::INSPECTED->value,
            $inspected->status
        );

        $this->assertSame(
            0,
            $batch->fresh()->qty_on_hand
        );

        $this->assertFalse(
            $returnItem->fresh()->restock
        );

        $this->assertNull(
            $returnItem->fresh()->batch_id
        );

        $this->assertDatabaseCount(
            'stock_movements', 0
        );

        // Đã kiểm tra thì không thể thực hiện lại.
        $this->expectException(ValidationException::class);

        $service->inspectAndRestock(
            $vendorUser,
            $request,
            [
                $returnItem->id => [
                    $batch->id => 1,
                ],
            ]
        );
    }

    public function test_refund_quote_handles_rounding_across_partial_returns(): void
    {
        $customer = User::factory()->customer()->create();

        [$vendorOrder, $orderItem] =
            $this->createDeliveredOrder($customer);

        // Tổng 200.000đ, giảm 1đ.
        $vendorOrder->update([
            'discount' => 1,
            'total' => 199999,
        ]);

        $service = app(ReturnRequestService::class);
        $calculator = app(ReturnRefundCalculator::class);
        $vendorUser = $vendorOrder->vendor->owner;

        $refunds = [];

        for ($i = 0; $i < 2; $i++) {
            $request = $service->submit(
                $customer,
                $vendorOrder,
                'Trả một phần đơn hàng',
                [
                    [
                        'order_item_id' => $orderItem->id,
                        'qty' => 1,
                    ],
                ]
            );

            $service->decide($vendorUser, $request, true);
            $service->receive($vendorUser, $request);

            $returnItem = $request->items()->firstOrFail();

            // Hàng không nhập lại kho bán được.
            $service->inspectAndRestock(
                $vendorUser,
                $request,
                [
                    $returnItem->id => [],
                ]
            );

            $amount = $calculator->quote(
                $request->fresh()
            );

            $refunds[] = $amount;

            if ($i === 0) {
                // Chỉ mô phỏng một yêu cầu đã hoàn tiền
                // để kiểm tra cách tính lũy kế.
                $request->update([
                    'status' => ReturnStatus::REFUNDED->value,
                    'refund_amount' => $amount,
                ]);
            }
        }

        $this->assertSame(99999, $refunds[0]);
        $this->assertSame(100000, $refunds[1]);
        $this->assertSame(199999, array_sum($refunds));

        $this->assertDatabaseCount('stock_movements', 0);
    }

    private function createInspectedReturnForRefund(): ReturnRequest
    {
        $customer = User::factory()->customer()->create();

        [$vendorOrder, $orderItem] =
            $this->createDeliveredOrder($customer);

        $service = app(ReturnRequestService::class);

        $returnRequest = $service->submit(
            $customer,
            $vendorOrder,
            'Yêu cầu hoàn tiền',
            [
                [
                    'order_item_id' => $orderItem->id,
                    'qty' => 1,
                ],
            ]
        );

        $vendorUser = $vendorOrder->vendor->owner;

        $service->decide($vendorUser, $returnRequest, true);
        $service->receive($vendorUser, $returnRequest);

        $returnItem = $returnRequest->items()->firstOrFail();

        // Hàng đã kiểm tra nhưng không nhập lại kho.
        $service->inspectAndRestock(
            $vendorUser,
            $returnRequest,
            [
                $returnItem->id => [],
            ]
        );

        return $returnRequest->fresh();
    }

    public function test_admin_can_confirm_manual_refund(): void
    {
        $admin = User::factory()->admin()->create();

        $returnRequest = $this->createInspectedReturnForRefund();

        $refunded = app(ReturnRefundService::class)
            ->confirmManualRefund(
                $admin,
                $returnRequest,
                'BANK-REF-10001'
            );

        $this->assertSame(
            ReturnStatus::REFUNDED->value,
            $refunded->status
        );

        $this->assertSame(
            100000,
            $refunded->refund_amount
        );

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'return_refund.confirmed',
            'entity_type' => 'return_request',
            'entity_id' => $returnRequest->id,
        ]);

        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_admin_cannot_confirm_same_refund_twice(): void
    {
        $admin = User::factory()->admin()->create();

        $returnRequest = $this->createInspectedReturnForRefund();

        $service = app(ReturnRefundService::class);

        $service->confirmManualRefund(
            $admin,
            $returnRequest,
            'BANK-REF-20001'
        );

        try {
            $service->confirmManualRefund(
                $admin,
                $returnRequest,
                'BANK-REF-20001'
            );

            $this->fail('Không được hoàn tiền hai lần.');
        } catch (ValidationException) {
            $this->assertSame(
                ReturnStatus::REFUNDED->value,
                $returnRequest->fresh()->status
            );

            $this->assertSame(
                100000,
                $returnRequest->fresh()->refund_amount
            );

            $this->assertDatabaseCount('audit_logs', 1);
        }
    }

    public function test_vendor_cannot_confirm_manual_refund(): void
    {
        $returnRequest = $this->createInspectedReturnForRefund();

        $vendorUser = $returnRequest
            ->vendorOrder
            ->vendor
            ->owner;

        try {
            app(ReturnRefundService::class)
                ->confirmManualRefund(
                    $vendorUser,
                    $returnRequest,
                    'BANK-REF-30001'
                );

            $this->fail('Vendor không được xác nhận hoàn tiền.');
        } catch (AuthorizationException) {
            $this->assertSame(
                ReturnStatus::INSPECTED->value,
                $returnRequest->fresh()->status
            );

            $this->assertDatabaseCount('audit_logs', 0);
        }
    }

    public function test_admin_cannot_refund_uninspected_return(): void
    {
        $customer = User::factory()->customer()->create();
        $admin = User::factory()->admin()->create();

        [$vendorOrder, $orderItem] =
            $this->createDeliveredOrder($customer);

        $returnRequest = app(ReturnRequestService::class)->submit(
            $customer,
            $vendorOrder,
            'Yêu cầu trả hàng chưa được kiểm tra',
            [
                [
                    'order_item_id' => $orderItem->id,
                    'qty' => 1,
                ],
            ]
        );

        try {
            app(ReturnRefundService::class)->confirmManualRefund(
                $admin,
                $returnRequest,
                'BANK-REF-40001'
            );

            $this->fail('Không được hoàn tiền trước khi kiểm tra hàng.');
        } catch (ValidationException) {
            $this->assertSame(
                ReturnStatus::REQUESTED->value,
                $returnRequest->fresh()->status
            );

            $this->assertSame(
                0,
                $returnRequest->fresh()->refund_amount
            );

            $this->assertDatabaseCount('audit_logs', 0);
        }
    }

    public function test_refund_rolls_back_when_audit_log_fails(): void
    {
        $admin = User::factory()->admin()->create();

        $returnRequest = $this->createInspectedReturnForRefund();

        // Giả lập lỗi trong quá trình tạo Audit Log.
        Event::listen(
            'eloquent.creating: '.AuditLog::class,
            static function (): void {
                throw new RuntimeException(
                    'Simulated audit log failure'
                );
            }
        );

        try {
            app(ReturnRefundService::class)->confirmManualRefund(
                $admin,
                $returnRequest,
                'BANK-REF-50001'
            );

            $this->fail(
                'Ghi Audit Log thất bại phải làm transaction rollback.'
            );
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Simulated audit log failure',
                $exception->getMessage()
            );

            $this->assertSame(
                ReturnStatus::INSPECTED->value,
                $returnRequest->fresh()->status
            );

            $this->assertSame(
                0,
                $returnRequest->fresh()->refund_amount
            );

            $this->assertDatabaseCount('audit_logs', 0);
        } finally {
            Event::forget(
                'eloquent.creating: '.AuditLog::class
            );
        }
    }

    public function test_same_refund_reference_cannot_be_used_for_two_requests(): void
    {
        $admin = User::factory()->admin()->create();

        $service = app(ReturnRefundService::class);

        // Hai yêu cầu trả hàng độc lập,
        // đều đã được Vendor kiểm tra.
        $firstRequest = $this->createInspectedReturnForRefund();

        $secondRequest = $this->createInspectedReturnForRefund();

        $reference = 'BANK-REF-DUPLICATE-001';

        // Xác nhận hoàn tiền cho yêu cầu thứ nhất.
        $firstRefund = $service->confirmManualRefund(
            $admin,
            $firstRequest,
            $reference
        );

        $this->assertSame(
            ReturnStatus::REFUNDED->value,
            $firstRefund->status
        );

        // Không được dùng cùng mã cho yêu cầu thứ hai.
        try {
            $service->confirmManualRefund(
                $admin,
                $secondRequest,
                $reference
            );

            $this->fail(
                'Một mã hoàn tiền không được sử dụng cho hai yêu cầu.'
            );
        } catch (ValidationException) {
            $this->assertSame(
                ReturnStatus::INSPECTED->value,
                $secondRequest->fresh()->status
            );

            $this->assertSame(
                0,
                $secondRequest->fresh()->refund_amount
            );

            $this->assertDatabaseCount('audit_logs', 1);
        }
    }

    public function test_audit_failure_rolls_back_confirmation_and_allows_retry(): void
    {
        $admin = User::factory()->admin()->create();

        $returnRequest = $this->createInspectedReturnForRefund();

        $service = app(ReturnRefundService::class);

        $reference = 'BANK-REF-ROLLBACK-001';

        // Mô phỏng lỗi khi tạo AuditLog.
        Event::listen(
            'eloquent.creating: '.AuditLog::class,
            static function (): void {
                throw new RuntimeException(
                    'Simulated audit failure'
                );
            }
        );

        try {
            $service->confirmManualRefund(
                $admin,
                $returnRequest,
                $reference
            );

            $this->fail(
                'Transaction phải rollback khi AuditLog thất bại.'
            );
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Simulated audit failure',
                $exception->getMessage()
            );
        } finally {
            Event::forget(
                'eloquent.creating: '.AuditLog::class
            );
        }

        // Xác nhận cả ba thao tác đã rollback.
        $this->assertSame(
            ReturnStatus::INSPECTED->value,
            $returnRequest->fresh()->status
        );

        $this->assertSame(
            0,
            $returnRequest->fresh()->refund_amount
        );

        $this->assertDatabaseCount(
            'return_refund_confirmations',
            0
        );

        $this->assertDatabaseCount('audit_logs', 0);

        // Thử lại với cùng reference sau khi lỗi đã được xử lý.
        $result = $service->confirmManualRefund(
            $admin,
            $returnRequest,
            $reference
        );

        $this->assertSame(
            ReturnStatus::REFUNDED->value,
            $result->status
        );

        $this->assertSame(
            100000,
            $result->refund_amount
        );

        $this->assertDatabaseHas(
            'return_refund_confirmations',
            [
                'return_request_id' => $returnRequest->id,
                'reference' => $reference,
                'amount' => 100000,
            ]
        );

        $this->assertDatabaseCount(
            'return_refund_confirmations',
            1
        );

        $this->assertDatabaseCount('audit_logs', 1);
    }
}
