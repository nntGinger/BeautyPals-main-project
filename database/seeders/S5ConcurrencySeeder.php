<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\Batch;
use App\Models\Cart;
use App\Models\Category;
use App\Models\CommissionRule;
use App\Models\Product;
use App\Models\Sku;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class S5ConcurrencySeeder extends Seeder
{
    public function run(): void
    {
        // Không bao giờ seed nhầm database demo.
        if (
            DB::connection()->getDatabaseName()
                !== 'beautypals_s5_concurrency_final_20261129'
            || ! app()->environment(['local', 'testing'])
        ) {
            throw new RuntimeException(
                'S5 Seeder chỉ được chạy trên database kiểm thử riêng.'
            );
        }

        DB::transaction(function (): void {
            $today = today('Asia/Ho_Chi_Minh');

            $owner = User::query()->firstOrCreate(
                ['email' => 's5.vendor@beautypals.test'],
                [
                    'name' => 'S5 Test Vendor',
                    'password' => Str::random(40),
                    'role' => 'vendor',
                    'status' => 'active',
                ]
            );

            $vendor = Vendor::query()->firstOrCreate(
                ['owner_user_id' => $owner->id],
                [
                    'store_name' => 'S5 Concurrency Store',
                    'tax_code' => 'S5-CONCURRENCY',
                    'license_file' => 'demo/s5-test.pdf',
                    'status' => 'approved',
                    'approved_at' => now(),
                ]
            );

            $category = Category::query()->firstOrCreate(
                ['slug' => 's5-concurrency'],
                ['name' => 'S5 Concurrency Test']
            );

            CommissionRule::query()->firstOrCreate(
                [
                    'category_id' => null,
                    'effective_from' => $today->copy()
                        ->subDay()->toDateString(),
                ],
                [
                    'rate' => '10.00',
                    'is_active' => true,
                ]
            );

            $product = Product::query()->firstOrCreate(
                ['slug' => 's5-concurrency-serum'],
                [
                    'vendor_id' => $vendor->id,
                    'category_id' => $category->id,
                    'name' => 'Serum S5 Concurrency Test',
                    'status' => 'approved',
                ]
            );

            $sku = Sku::query()->firstOrCreate(
                ['sku_code' => 'S5-RACE-SERUM-30ML'],
                [
                    'product_id' => $product->id,
                    'variant_name' => '30 ml',
                    'price' => 100000,
                    'is_active' => true,
                ]
            );

            Batch::query()->firstOrCreate(
                [
                    'sku_id' => $sku->id,
                    'batch_no' => 'S5-RACE-LOT',
                ],
                [
                    'mfg_date' => $today->copy()
                        ->subMonth()->toDateString(),
                    'exp_date' => $today->copy()
                        ->addMonth()->toDateString(),
                    'qty_received' => 5,
                    'qty_on_hand' => 5,
                    'qty_reserved' => 0,
                    'status' => 'active',
                ]
            );

            for ($i = 1; $i <= 20; $i++) {
                $customer = User::query()->firstOrCreate(
                    [
                        'email' => sprintf(
                            's5.customer.%02d@beautypals.test',
                            $i
                        ),
                    ],
                    [
                        'name' => 'S5 Customer '.$i,
                        'password' => Str::random(40),
                        'role' => 'customer',
                        'status' => 'active',
                    ]
                );

                Address::query()->firstOrCreate(
                    [
                        'user_id' => $customer->id,
                        'line' => 'S5 Test Address',
                    ],
                    [
                        'receiver' => $customer->name,
                        'phone' => '0900000000',
                        'ward' => 'Phường Demo',
                        'district' => 'Quận Demo',
                        'city' => 'TP. Hồ Chí Minh',
                        'is_default' => true,
                    ]
                );

                $cart = Cart::query()->firstOrCreate([
                    'user_id' => $customer->id,
                ]);

                $cart->items()->firstOrCreate(
                    ['sku_id' => $sku->id],
                    ['qty' => 1]
                );
            }
        });

        $this->command?->info(
            'S5-07: Đã chuẩn bị dữ liệu kiểm thử concurrency.'
        );
    }
}
