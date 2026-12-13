<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Review;
use App\Models\SkinType;
use App\Models\Sku;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorOrder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Enriches existing BeautyPals catalog products and adds curated bestselling skincare products
 * with verified INCI lists, product details, and Vietnamese-translated customer reviews
 * sourced from the Kaggle dataset "Sephora Products and Skincare Reviews" (nadyinky).
 *
 * All prices remain in Vietnamese Dong (VNĐ) — USD prices from Sephora are intentionally never applied.
 */
class SephoraEnrichmentSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('role', 'admin')->first();
        $vendor1 = Vendor::query()->where('store_name', 'BeautyPals Official Store')->first();
        $vendor2 = Vendor::query()->where('store_name', 'An Minh Cosmetics Store')->first();

        if (! $vendor1 || ! $vendor2) {
            return;
        }

        // 1. Ensure new Sephora brands exist
        $brandLaneige = Brand::query()->firstOrCreate(['name' => 'LANEIGE']);
        $brandGlowRecipe = Brand::query()->firstOrCreate(['name' => 'Glow Recipe']);
        $brandTO = Brand::query()->firstOrCreate(['name' => 'The Ordinary']);
        $brandInnisfree = Brand::query()->firstOrCreate(['name' => 'Innisfree']);
        $brandPaulasChoice = Brand::query()->firstOrCreate(['name' => "Paula's Choice"]);

        $catSerum = Category::query()->where('slug', 'serum-tinh-chat')->first();
        $catToner = Category::query()->where('slug', 'toner-nuoc-can-bang')->first();
        $catSunscreen = Category::query()->where('slug', 'kem-chong-nang')->first();
        $catLip = Category::query()->where('slug', 'son-moi')->first();

        // 2. Enrich 4 existing products matched directly with Sephora product_info.csv (preserving existing VNĐ prices)
        $this->enrichExistingProduct(
            slug: 'kem-duong-am-green-tea-seed-hyaluronic-cream',
            description: 'Kem dưỡng ẩm chuyên sâu chiết xuất trà xanh Jeju và phức hợp 5 loại Hyaluronic Acid giúp cấp ẩm đa tầng, làm dịu và củng cố hàng rào bảo vệ da. Công thức không dầu khoáng, không paraben (đối chiếu Sephora P503891 — 4,7/5 sao từ 411 đánh giá; dung tích tiêu chuẩn 50ml). Thành phần INCI đầy đủ tiêu biểu: Water/Aqua/Eau, Propanediol, Glycerin, Camellia Sinensis Seed Oil, Squalane, Panthenol, Allantoin, Camellia Sinensis Leaf Extract, Sodium Hyaluronate, Madecassoside, Ceramide NP, Tocopherol.',
            skinTypes: ['Da khô', 'Da hỗn hợp', 'Da thường', 'Da dầu'],
            ingredients: [
                ['inci' => 'Aqua', 'pos' => 1, 'conc' => null],
                ['inci' => 'Glycerin', 'pos' => 2, 'conc' => null],
                ['inci' => 'Squalane', 'pos' => 3, 'conc' => null],
                ['inci' => 'Panthenol', 'pos' => 4, 'conc' => 2.00],
                ['inci' => 'Allantoin', 'pos' => 5, 'conc' => null],
                ['inci' => 'Camellia Sinensis Leaf Extract', 'pos' => 6, 'conc' => null],
                ['inci' => 'Sodium Hyaluronate', 'pos' => 7, 'conc' => null],
                ['inci' => 'Ceramide NP', 'pos' => 8, 'conc' => null],
                ['inci' => 'Tocopherol', 'pos' => 9, 'conc' => null],
            ],
        );

        $this->enrichExistingProduct(
            slug: 'tinh-chat-the-ordinary-niacinamide-10-zinc-1',
            description: 'Tinh chất kiểm soát dầu nhờn bán chạy hàng đầu chứa Niacinamide 10% kết hợp muối kẽm Zinc PCA 1% giúp giảm bóng dầu, thu nhỏ lỗ chân lông và cải thiện thâm mụn. Công thức thuần chay (Vegan), không dầu, không silicone (đối chiếu Sephora P427417 — 4,2/5 sao từ 5.778 đánh giá; dung tích tiêu chuẩn 30ml/60ml). Thành phần INCI đầy đủ: Aqua (Water), Niacinamide, Pentylene Glycol, Zinc PCA, Dimethyl Isosorbide, Tamarindus Indica Seed Gum, Xanthan Gum, Isoceteth-20, Ethoxydiglycol, Phenoxyethanol, Chlorphenesin.',
            skinTypes: ['Da dầu', 'Da mụn', 'Da hỗn hợp'],
            ingredients: [
                ['inci' => 'Aqua', 'pos' => 1, 'conc' => null],
                ['inci' => 'Niacinamide', 'pos' => 2, 'conc' => 10.00],
                ['inci' => 'Zinc PCA', 'pos' => 3, 'conc' => 1.00],
            ],
        );

        $this->enrichExistingProduct(
            slug: 'dung-dich-paulas-choice-skin-perfecting-2-bha-liquid',
            description: 'Dung dịch tẩy tế bào chết hóa học dịu nhẹ chứa 2% Salicylic Acid (BHA) và chiết xuất lá trà xanh giúp làm sạch sâu lỗ chân lông, cải thiện mụn đầu đen, da xỉn màu và kết cấu da không đều. Không hương liệu (Fragrance-Free), phù hợp da dầu, hỗn hợp và da thường (đối chiếu Sephora P469502 — 4,4/5 sao từ 1.182 đánh giá; dung tích 30ml / 118ml). Thành phần INCI đầy đủ: Water (Aqua), Methylpropanediol, Butylene Glycol, Salicylic Acid, Polysorbate 20, Camellia Oleifera (Green Tea) Leaf Extract, Sodium Hydroxide, Tetrasodium EDTA.',
            skinTypes: ['Da dầu', 'Da mụn', 'Da hỗn hợp', 'Da thường'],
            ingredients: [
                ['inci' => 'Aqua', 'pos' => 1, 'conc' => null],
                ['inci' => 'Salicylic Acid', 'pos' => 2, 'conc' => 2.00],
                ['inci' => 'Camellia Sinensis Leaf Extract', 'pos' => 3, 'conc' => null],
            ],
        );

        $this->enrichExistingProduct(
            slug: 'tinh-chat-peel-da-the-ordinary-aha-30-bha-2-peeling-solution',
            description: 'Mặt nạ tẩy tế bào chết hóa học chuyên sâu 10 phút chứa 30% AHA (Glycolic, Lactic, Tartaric, Citric Acid) và 2% BHA (Salicylic Acid) giúp loại bỏ lớp sừng xỉn màu, thông thoáng lỗ chân lông và cải thiện bề mặt da rạng rỡ hơn. Công thức thuần chay, không dầu, không silicone, bổ sung Vitamin B5 và Hyaluronic Acid giúp làm dịu da (đối chiếu Sephora P442563 — 4,6/5 sao từ 3.242 đánh giá; dung tích 30ml). Thành phần INCI tiêu biểu: Glycolic Acid, Aqua (Water), Aloe Barbadensis Leaf Water, Salicylic Acid, Lactic Acid, Panthenol, Sodium Hyaluronate Crosspolymer, Glycerin.',
            skinTypes: ['Da dầu', 'Da hỗn hợp', 'Da thường'],
            ingredients: [
                ['inci' => 'Glycolic Acid', 'pos' => 1, 'conc' => 30.00],
                ['inci' => 'Aqua', 'pos' => 2, 'conc' => null],
                ['inci' => 'Aloe Barbadensis Leaf Juice', 'pos' => 3, 'conc' => null],
                ['inci' => 'Salicylic Acid', 'pos' => 4, 'conc' => 2.00],
                ['inci' => 'Panthenol', 'pos' => 5, 'conc' => null],
                ['inci' => 'Sodium Hyaluronate', 'pos' => 6, 'conc' => null],
                ['inci' => 'Glycerin', 'pos' => 7, 'conc' => null],
            ],
        );

        // 3. Add 6 iconic bestselling Sephora skincare products (VNĐ prices, verified photos, full INCI, FEFO batches)
        $newProducts = [
            [
                'slug' => 'tinh-chat-the-ordinary-hyaluronic-acid-2-b5',
                'vendor_id' => $vendor2->id,
                'brand_id' => $brandTO->id,
                'category_id' => $catSerum?->id,
                'name' => 'Tinh Chất Cấp Ẩm The Ordinary Hyaluronic Acid 2% + B5 Hydrating Serum',
                'description' => 'Tinh chất cấp nước đa tầng kết hợp Hyaluronic Acid đa phân tử và Vitamin B5 (Panthenol) giúp làm mềm mịn, căng bóng và hỗ trợ phục hồi hàng rào ẩm của da. Công thức thuần chay, không silicone, đạt giải Allure Best of Beauty (đối chiếu Sephora P427419 — 4,2/5 sao từ 3.788 đánh giá). Thành phần INCI đầy đủ: Water, Sodium Hyaluronate, Pentylene Glycol, Propanediol, Sodium Hyaluronate Crosspolymer, Panthenol, Ahnfeltia Concinna Extract, Glycerin, Citric Acid, Phenoxyethanol, Caprylyl Glycol.',
                'skin_types' => ['Da khô', 'Da thường', 'Da nhạy cảm', 'Da hỗn hợp'],
                'ingredients' => [
                    ['inci' => 'Aqua', 'pos' => 1, 'conc' => null],
                    ['inci' => 'Sodium Hyaluronate', 'pos' => 2, 'conc' => 2.00],
                    ['inci' => 'Panthenol', 'pos' => 3, 'conc' => null],
                    ['inci' => 'Glycerin', 'pos' => 4, 'conc' => null],
                ],
                'image' => 'products/the_ordinary_ha_b5_1.jpg',
                'skus' => [
                    ['code' => 'TO-HAB5-30ML', 'name' => 'Lọ 30ml', 'price' => 245000, 'size' => '30ml'],
                    ['code' => 'TO-HAB5-60ML', 'name' => 'Lọ lớn 60ml', 'price' => 420000, 'size' => '60ml'],
                ],
            ],
            [
                'slug' => 'toner-the-ordinary-glycolic-acid-7-exfoliating',
                'vendor_id' => $vendor2->id,
                'brand_id' => $brandTO->id,
                'category_id' => $catToner?->id,
                'name' => 'Nước Cân Bằng Tẩy Da Chết The Ordinary Glycolic Acid 7% Exfoliating Toning Solution 240ml',
                'description' => 'Toner tẩy tế bào chết bề mặt chứa 7% Glycolic Acid (AHA), nước hoa hồng Damask, lô hội và chiết xuất tiêu Tasmania giúp làm sáng da, cải thiện bề mặt da bong tróc và đều màu da. Không cồn, không dầu, không silicone (đối chiếu Sephora P427406 — 4,3/5 sao từ 2.891 đánh giá; dung tích 240ml). Thành phần INCI tiêu biểu: Aqua (Water), Glycolic Acid, Rosa Damascena Flower Water, Aloe Barbadensis Leaf Water, Propanediol, Glycerin, Panax Ginseng Root Extract, Tasmannia Lanceolata Fruit/Leaf Extract.',
                'skin_types' => ['Da hỗn hợp', 'Da dầu', 'Da thường'],
                'ingredients' => [
                    ['inci' => 'Aqua', 'pos' => 1, 'conc' => null],
                    ['inci' => 'Glycolic Acid', 'pos' => 2, 'conc' => 7.00],
                    ['inci' => 'Aloe Barbadensis Leaf Juice', 'pos' => 3, 'conc' => null],
                    ['inci' => 'Glycerin', 'pos' => 4, 'conc' => null],
                ],
                'image' => 'products/the_ordinary_glycolic_7_1.webp',
                'skus' => [
                    ['code' => 'TO-GLY7-240ML', 'name' => 'Chai 240ml', 'price' => 345000, 'size' => '240ml'],
                ],
            ],
            [
                'slug' => 'kem-chong-nang-innisfree-daily-uv-defense-spf36',
                'vendor_id' => $vendor1->id,
                'brand_id' => $brandInnisfree->id,
                'category_id' => $catSunscreen?->id,
                'name' => 'Kem Chống Nắng Innisfree Daily UV Defense Invisible Broad Spectrum SPF 36 50ml',
                'description' => 'Kem chống nắng phổ rộng SPF 36 kết cấu mỏng nhẹ trong suốt, không để lại vệt trắng, cấp ẩm và tạo hiệu ứng căng bóng tự nhiên dưới lớp trang điểm. Chứa trà xanh Jeju, rau má và dầu hạt hướng dương, không paraben, không phthalates (đối chiếu Sephora P456392 — 4,5/5 sao từ 1.452 đánh giá; dung tích 50ml). Thành phần INCI tiêu biểu: Water/Aqua/Eau, Butylene Glycol, Centella Asiatica Extract, Camellia Sinensis Leaf Extract, Helianthus Annuus Seed Oil, Tocopherol, Glycerin.',
                'skin_types' => ['Da khô', 'Da hỗn hợp', 'Da thường'],
                'ingredients' => [
                    ['inci' => 'Aqua', 'pos' => 1, 'conc' => null],
                    ['inci' => 'Centella Asiatica Extract', 'pos' => 2, 'conc' => null],
                    ['inci' => 'Camellia Sinensis Leaf Extract', 'pos' => 3, 'conc' => null],
                    ['inci' => 'Tocopherol', 'pos' => 4, 'conc' => null],
                    ['inci' => 'Glycerin', 'pos' => 5, 'conc' => null],
                ],
                'image' => 'products/innisfree_daily_uv_spf36_1.png',
                'skus' => [
                    ['code' => 'INN-UVD-50ML', 'name' => 'Tuýp 50ml', 'price' => 395000, 'size' => '50ml'],
                ],
            ],
            [
                'slug' => 'tinh-chat-paulas-choice-clinical-1-retinol-treatment',
                'vendor_id' => $vendor1->id,
                'brand_id' => $brandPaulasChoice->id,
                'category_id' => $catSerum?->id,
                'name' => "Tinh Chất Chống Lão Hóa Paula's Choice CLINICAL 1% Retinol Treatment 30ml",
                'description' => 'Tinh chất chống lão hóa nồng độ cao chứa 1% Retinol tinh khiết kết hợp phức hợp Peptide, Vitamin C, Hyaluronic Acid và chiết xuất cam thảo/yến mạch giúp làm mờ nếp nhăn sâu, cải thiện độ săn chắc và làm đều màu da. Không hương liệu (Fragrance-Free), dạng vòi nhấn kín khí bảo vệ hoạt chất (đối chiếu Sephora P469510 — 4,6/5 sao từ 263 đánh giá; dung tích 30ml). Thành phần INCI tiêu biểu: Water (Aqua), Dimethicone, Glycerin, Retinol, Ceramide NG, Palmitoyl Tripeptide-1, Sodium Hyaluronate, Allantoin.',
                'skin_types' => ['Da khô', 'Da hỗn hợp', 'Da thường', 'Da dầu'],
                'ingredients' => [
                    ['inci' => 'Aqua', 'pos' => 1, 'conc' => null],
                    ['inci' => 'Dimethicone', 'pos' => 2, 'conc' => null],
                    ['inci' => 'Glycerin', 'pos' => 3, 'conc' => null],
                    ['inci' => 'Retinol', 'pos' => 4, 'conc' => 1.00],
                    ['inci' => 'Sodium Hyaluronate', 'pos' => 5, 'conc' => null],
                    ['inci' => 'Allantoin', 'pos' => 6, 'conc' => null],
                ],
                'image' => 'products/paulas_choice_retinol_1.jpg',
                'skus' => [
                    ['code' => 'PC-RET1-30ML', 'name' => 'Chai vòi nhấn 30ml', 'price' => 1590000, 'size' => '30ml'],
                ],
            ],
            [
                'slug' => 'mat-na-u-moi-laneige-lip-sleeping-mask-vitamin-c',
                'vendor_id' => $vendor1->id,
                'brand_id' => $brandLaneige->id,
                'category_id' => $catLip?->id,
                'name' => 'Mặt Nạ Ủ Môi LANEIGE Lip Sleeping Mask Intense Hydration with Vitamin C 20g',
                'description' => 'Mặt nạ ngủ dưỡng môi chuyên sâu giàu Vitamin C, bơ hạt mỡ (Shea Butter), bơ hạt Murumuru và dầu dừa giúp cấp ẩm suốt đêm, làm mềm lớp tế bào chết và khắc phục môi khô nứt nẻ. Đạt giải Allure Best of Beauty, không paraben (đối chiếu Sephora P420652 — 4,4/5 sao từ 16.118 đánh giá; hũ 20g). Thành phần INCI tiêu biểu: Diisostearyl Malate, Butyrospermum Parkii (Shea) Butter, Cocos Nucifera (Coconut) Oil, Titanium Dioxide, Ascorbic Acid, Water/Aqua/Eau, Glycerin, chiết xuất quả mọng.',
                'skin_types' => ['Da khô', 'Da thường', 'Da hỗn hợp'],
                'ingredients' => [
                    ['inci' => 'Titanium Dioxide', 'pos' => 1, 'conc' => null],
                    ['inci' => 'Ascorbic Acid', 'pos' => 2, 'conc' => null],
                    ['inci' => 'Aqua', 'pos' => 3, 'conc' => null],
                    ['inci' => 'Glycerin', 'pos' => 4, 'conc' => null],
                ],
                'image' => 'products/laneige_lip_sleeping_mask_1.png',
                'skus' => [
                    ['code' => 'LAN-LSM-20G-BERRY', 'name' => 'Hũ 20g - Hương Berry', 'price' => 495000, 'size' => '20g'],
                    ['code' => 'LAN-LSM-20G-GRAPE', 'name' => 'Hũ 20g - Hương Grapefruit', 'price' => 495000, 'size' => '20g'],
                ],
            ],
            [
                'slug' => 'tinh-chat-glow-recipe-watermelon-glow-niacinamide-dew-drops',
                'vendor_id' => $vendor2->id,
                'brand_id' => $brandGlowRecipe->id,
                'category_id' => $catSerum?->id,
                'name' => 'Tinh Chất Căng Bóng Glow Recipe Watermelon Glow Niacinamide Dew Drops 40ml',
                'description' => 'Tinh chất dưỡng sáng và tạo hiệu ứng căng bóng tức thì kết hợp Niacinamide, chiết xuất dưa hấu (Citrullus Lanatus), Hyaluronic Acid và dầu hạt chùm ngây giúp làm đều màu da và làm lớp lót mịn mượt trước khi trang điểm. Công thức thuần chay, Clean at Sephora, không thử nghiệm trên động vật (đối chiếu Sephora P466123 — 4,4/5 sao từ 2.136 đánh giá; dung tích 40ml). Thành phần INCI đầy đủ tiêu biểu: Aqua/Water/Eau, Propanediol, Glycerin, Niacinamide, Citrullus Lanatus Fruit Extract, Sodium Hyaluronate, Moringa Oleifera Seed Oil.',
                'skin_types' => ['Da khô', 'Da hỗn hợp', 'Da thường', 'Da dầu'],
                'ingredients' => [
                    ['inci' => 'Aqua', 'pos' => 1, 'conc' => null],
                    ['inci' => 'Glycerin', 'pos' => 2, 'conc' => null],
                    ['inci' => 'Niacinamide', 'pos' => 3, 'conc' => null],
                    ['inci' => 'Sodium Hyaluronate', 'pos' => 4, 'conc' => null],
                ],
                'image' => 'products/glow_recipe_watermelon_dew_1.webp',
                'skus' => [
                    ['code' => 'GLW-DEW-40ML', 'name' => 'Chai 40ml', 'price' => 890000, 'size' => '40ml'],
                ],
            ],
        ];

        $disk = Storage::disk('public');

        foreach ($newProducts as $spec) {
            if (! $spec['category_id']) {
                continue;
            }

            $product = Product::query()->updateOrCreate(
                ['slug' => $spec['slug']],
                [
                    'vendor_id' => $spec['vendor_id'],
                    'brand_id' => $spec['brand_id'],
                    'category_id' => $spec['category_id'],
                    'name' => $spec['name'],
                    'description' => $spec['description'],
                    'status' => 'approved',
                    'moderated_by' => $admin?->id,
                    'moderated_at' => now(),
                ],
            );

            $this->attachSkinTypes($product, $spec['skin_types']);
            $this->syncIngredients($product, $spec['ingredients']);

            $sourcePath = database_path('seeders/assets/'.$spec['image']);
            if (File::exists($sourcePath)) {
                $disk->put($spec['image'], File::get($sourcePath));
            }
            ProductImage::query()->updateOrCreate(
                ['product_id' => $product->id, 'sort' => 1],
                ['path' => $spec['image']],
            );

            foreach ($spec['skus'] as $skuSpec) {
                $sku = Sku::query()->firstOrCreate(
                    ['sku_code' => $skuSpec['code']],
                    [
                        'product_id' => $product->id,
                        'variant_name' => $skuSpec['name'],
                        'price' => $skuSpec['price'],
                        'size' => $skuSpec['size'],
                        'is_active' => true,
                    ],
                );

                $batchNo = 'LOT-'.strtoupper(substr(md5($sku->sku_code), 0, 6));
                $batch = Batch::query()->firstOrCreate(
                    ['sku_id' => $sku->id, 'batch_no' => $batchNo],
                    [
                        'mfg_date' => now()->subMonths(2)->toDateString(),
                        'exp_date' => now()->addMonths(20)->toDateString(),
                        'qty_received' => 80,
                        'qty_on_hand' => 75,
                        'qty_reserved' => 0,
                        'status' => 'active',
                    ],
                );

                StockMovement::query()->firstOrCreate(
                    ['batch_id' => $batch->id, 'type' => 'inbound_purchase'],
                    [
                        'qty' => 80,
                        'ref_type' => 'purchase_order',
                        'ref_id' => 1,
                        'created_by' => $admin?->id,
                        'created_at' => now(),
                    ],
                );
            }
        }

        // 4. Create 5 verified reviewer customer accounts & seed 50 authentic Vietnamese-translated Sephora reviews
        $reviewers = [];
        $reviewerDefs = [
            ['email' => 'sephora.reviewer1@beautypals.test', 'name' => 'Nguyễn Minh Thư', 'phone' => '0911000001'],
            ['email' => 'sephora.reviewer2@beautypals.test', 'name' => 'Trần Khánh Linh', 'phone' => '0911000002'],
            ['email' => 'sephora.reviewer3@beautypals.test', 'name' => 'Lê Ngọc Hân', 'phone' => '0911000003'],
            ['email' => 'sephora.reviewer4@beautypals.test', 'name' => 'Phạm Thảo Vy', 'phone' => '0911000004'],
            ['email' => 'sephora.reviewer5@beautypals.test', 'name' => 'Võ Quỳnh Như', 'phone' => '0911000005'],
        ];

        foreach ($reviewerDefs as $def) {
            $reviewers[] = User::query()->firstOrCreate(
                ['email' => $def['email']],
                [
                    'name' => $def['name'],
                    'password' => DemoUserSeeder::PASSWORD,
                    'phone' => $def['phone'],
                    'role' => 'customer',
                    'status' => 'active',
                    'email_verified_at' => now(),
                ],
            );
        }

        // Authentic Sephora customer reviews faithfully translated into natural Vietnamese
        $reviewsBySlug = [
            // P503891 — Innisfree Green Tea Hyaluronic Acid Hydrating Moisturizer
            'kem-duong-am-green-tea-seed-hyaluronic-cream' => [
                [5, '2025-10-12', 'Mình mới bắt đầu dùng các sản phẩm có Hyaluronic Acid và thật sự đây là một trong những kem dưỡng ẩm tốt nhất mình từng thử. Hoàn toàn không gây kích ứng, chỉ có mùi hương dịu nhẹ rất dễ chịu, chắc chắn sẽ mua lại!'],
                [5, '2025-10-10', 'Cảm giác nhẹ và thoáng sạch! Mình dùng kem này cùng serum trà xanh Innisfree mỗi tối sau khi rửa mặt và cực kỳ ưng. Chất kem thấm nhẹ, mùi thơm dễ chịu, da trông khỏe và mướt hơn hẳn mỗi lần dùng.'],
                [5, '2025-10-08', 'Innisfree vốn là thương hiệu skincare quen thuộc của mình. Đã dùng serum cùng dòng suốt thời gian dài nên rất hào hứng thêm hũ kem dưỡng này vào chu trình, cực kỳ hiệu quả vào những ngày da cần cấp ẩm sâu.'],
                [4, '2025-10-05', 'Chất gel-cream mỏng nhẹ, cấp ẩm rất tốt cho làn da thiếu nước của mình. Công thức chứa trà xanh cùng 5 loại Hyaluronic Acid giúp làm dịu và nuôi dưỡng da, phù hợp với nhiều loại da.'],
                [4, '2025-10-02', 'Kem dưỡng rất nhẹ mặt, tệp mượt vào da suốt cả ngày. Dùng làm lớp lót trước kem nền cực ổn, không bị vón. Mùi thơm nhẹ nhàng dễ chịu, chưa có điểm gì để chê.'],
            ],
            // P427417 — The Ordinary Niacinamide 10% + Zinc 1% Oil Control Serum
            'tinh-chat-the-ordinary-niacinamide-10-zinc-1' => [
                [5, '2025-10-15', 'Tuyệt vời cho da dầu! Nếu bạn đang tìm một sản phẩm Niacinamide nồng độ cao để kiểm soát bã nhờn thì chính là em này. Da mình khô thoáng rõ rệt trong nhiều giờ trước khi tiết dầu trở lại.'],
                [5, '2025-10-11', 'Mình cực kỳ yêu thích chai này, đã dùng đều đặn suốt khoảng 3 năm ngày 2 lần sáng tối. Serum hỗ trợ giảm lên mụn rất rõ rệt; dù biết không phải da nào cũng hợp nhưng với mình thì hiệu quả ngoài mong đợi.'],
                [4, '2025-10-09', 'Sản phẩm dùng dễ chịu, không gây kích ứng nhưng mình mới dùng khoảng 3 tuần nên chưa thấy thay đổi quá rõ rệt trên da. Có lẽ cần kiên trì thêm thời gian để đánh giá chính xác hơn.'],
                [4, '2025-10-06', 'Có tác dụng kiềm dầu nhưng với da hỗn hợp của mình thì hơi khô nhẹ và dễ đọng vệt trắng nếu thoa quá nhiều. Các bạn nên dùng lượng nhỏ và dưỡng ẩm kỹ sau đó.'],
                [3, '2025-09-28', 'Hiệu quả kiềm dầu tạm ổn nhưng mình khó duy trì dùng thường xuyên vì mùi hương liệu nguyên bản của sản phẩm hơi nồng và không hợp sở thích cá nhân.'],
            ],
            // P469502 — Paula's Choice Skin Perfecting 2% BHA Liquid Exfoliant
            'dung-dich-paulas-choice-skin-perfecting-2-bha-liquid' => [
                [5, '2025-10-14', 'Sản phẩm giúp cải thiện hẳn tình trạng mụn lưng của mình chỉ sau 3 tuần! Mình thoa khoảng 3 lần mỗi tuần sau khi tắm tập thể dục, đã thử rất nhiều loại trước đây và mừng vì em này thực sự hiệu quả.'],
                [5, '2025-10-12', 'Hỗ trợ làm sạch lỗ chân lông số 1! Chỉ sau khoảng 1 tuần dùng đều, mụn đầu đen quanh vùng cánh mũi giảm đi rõ rệt, lỗ chân lông thông thoáng và sạch hơn hẳn. 10/10 rất đáng thử!'],
                [5, '2025-10-09', 'Rất thích dòng BHA này! Lời khuyên là chỉ nên dùng 1–2 lần mỗi tuần lúc mới bắt đầu và đừng kỳ vọng kết quả tức thì trong vài ngày; kiên trì chăm da đều đặn sẽ thấy bề mặt da cải thiện rất rõ.'],
                [4, '2025-10-03', 'Dùng khá êm sau vài tuần, không gây châm chích hay kích ứng. Vì mình cũng kết hợp thêm một vài sản phẩm mới trong chu trình nên cần thêm thời gian theo dõi hiệu quả riêng của em này.'],
                [3, '2025-09-25', 'Chai đầu tiên mình dùng rất ổn nhưng chai thứ hai có mùi đặc trưng hơi khó chịu dù tem niêm phong vẫn còn nguyên. Hiệu quả tẩy tế bào chết vẫn khá tốt nhưng mùi hơi trừ điểm.'],
            ],
            // P442563 — The Ordinary AHA 30% + BHA 2% Exfoliating Peeling Solution
            'tinh-chat-peel-da-the-ordinary-aha-30-bha-2-peeling-solution' => [
                [5, '2025-10-16', 'Mặt nạ peel này khác hẳn những loại mình từng dùng. Hai phút đầu có hơi châm chích nhẹ nhưng sau khi để đủ 10 phút rồi rửa sạch thì da mịn màng bất ngờ. Dùng đều tuần 1–2 lần không hề nổi mụn, tuy nhiên da nhạy cảm nên cân nhắc kỹ.'],
                [5, '2025-10-11', 'Tạo sự khác biệt rất rõ cho làn da! Mình thuộc da thường thiên dầu, ít mụn và sau khi dùng sản phẩm này da trông sáng khỏe, rạng rỡ hơn hẳn. Rất đáng mua 10/10.'],
                [5, '2025-10-07', 'Lúc đầu mình khá lo da sẽ bị kích ứng mạnh nhưng dùng rồi lại mê luôn. Rửa xong da mềm mịn rõ rệt kể cả những vùng da trước đó hay khô ráp.'],
                [4, '2025-10-04', 'Dùng xong da mịn, ẩm mượt và rất thích! Tuy nhiên nồng độ axit khá mạnh nên bạn nào da nhạy cảm nhớ canh thời gian và rửa sạch ngay nếu thấy rát.'],
                [4, '2025-09-22', 'Trước đây da mình bị bong tróc khô sần khá khó chịu, sau khi thử dùng đúng hướng dẫn và dưỡng ẩm phục hồi đầy đủ thì bề mặt da đã mịn màng hơn rất nhiều.'],
            ],
            // P427419 — The Ordinary Hyaluronic Acid 2% + B5 Hydrating Serum
            'tinh-chat-the-ordinary-hyaluronic-acid-2-b5' => [
                [5, '2025-10-15', 'Cảm giác thoa lên da cực kỳ mát dịu và giúp da mềm mịn ngay lập tức. Bạn nào da khô rất nên dùng em này vì khả năng cấp ẩm và làm mềm da thực sự ấn tượng.'],
                [5, '2025-10-12', 'Sau một thời gian sử dụng da mình trông căng khỏe và tươi tắn hơn hẳn! Kết cấu dễ thấm, giá hợp lý, thực sự là một chai serum cấp ẩm rất đáng có trong tủ đồ.'],
                [4, '2025-10-09', 'Thoa lên cho hiệu ứng căng bóng tự nhiên tức thì, nhìn da như luôn được uống đủ nước cả ngày vậy. Hợp cả cho da dầu thiếu nước.'],
                [4, '2025-10-03', 'Mình dùng serum này mỗi tối hằng ngày vì da khô và nhạy cảm rất hợp. Lưu ý nhỏ là không nên thoa ngay sau khi tẩy da chết vật lý quá mạnh vì có thể hơi châm chích nhẹ.'],
                [3, '2025-09-27', 'Cấp ẩm ban đầu khá ổn nhưng đôi lúc kết hợp cùng kem dưỡng khác mình thấy hơi châm chích nhẹ trên nền da hỗn hợp. Nên thoa khi da còn hơi ẩm để thẩm thấu tốt hơn.'],
            ],
            // P427406 — The Ordinary Glycolic Acid 7% Exfoliating Toning Solution
            'toner-the-ordinary-glycolic-acid-7-exfoliating' => [
                [5, '2025-10-15', 'Vùng trán mình trước đây rất hay khô bong tróc dù đã thử đủ loại kem dưỡng. Dùng toner Glycolic Acid 7% này lau nhẹ đều đặn giúp loại bỏ hẳn tình trạng sần sùi bong vảy!'],
                [5, '2025-10-12', 'Giá quá tốt mà hiệu quả rõ rệt! Mình dùng buổi tối trong chu trình dưỡng da và thấy da sáng, căng bóng hơn hẳn. Không bị quá gắt và còn dùng được cho nhiều vùng da cơ thể khác.'],
                [4, '2025-10-08', 'Sản phẩm thực sự rất đa năng và đáng tiền. Da mặt trông tươi trẻ, sáng mịn hơn, ngoài ra dùng lau vùng da dưới cánh tay cũng rất hiệu quả.'],
                [4, '2025-10-04', 'Với da mặt nhạy cảm thì hơi mạnh nhưng lại là "vũ khí bí mật" cho vùng da cơ thể và gót chân. Thấm nhanh không nhờn dính, dùng 1–2 lần/tuần sau khi tắm giúp da mịn màng hơn hẳn.'],
                [3, '2025-09-29', 'Nồng độ AHA khá mạnh nên nếu dùng quá thường xuyên da mặt sẽ dễ trở nên nhạy cảm. Tốt nhất chỉ dùng tối đa 1 lần/tuần trên mặt và nhớ chống nắng kỹ ban ngày.'],
            ],
            // P456392 — Innisfree Daily UV Defense Invisible Broad Spectrum SPF 36 Sunscreen
            'kem-chong-nang-innisfree-daily-uv-defense-spf36' => [
                [5, '2025-10-16', 'Mình rất thích tuýp kem chống nắng này, vừa làm dịu vừa cấp ẩm cho da mà hoàn toàn không gây nhờn rít. Giá mà hãng ra thêm phiên bản không mùi nữa thì hoàn hảo 100%.'],
                [5, '2025-10-13', 'Dùng ngay buổi sáng là mê luôn! Nhiều loại kem chống nắng hay bị vón cục hoặc đọng ở chân tóc/lông mày nhưng em này tán cực mượt, cấp ẩm tốt, để lại lớp nền căng bóng nhẹ chứ không hề bóng dầu.'],
                [5, '2025-10-10', 'Điểm cộng lớn nhất là hoàn toàn không để lại vệt trắng hay cảm giác nặng mặt. Có mùi thơm nhẹ thoáng qua nhưng hầu như không đáng kể khi tán đều.'],
                [4, '2025-10-06', 'Thoa lên da lúc nào cũng căng khỏe tự nhiên, không nâng tông trắng bệch và dưỡng ẩm rất ổn cho da khô.'],
                [3, '2025-09-30', 'Kết cấu mỏng nhẹ không làm da dầu bị bí, bám tốt dưới lớp trang điểm hằng ngày. Chỉ tiếc chỉ số SPF 36 hơi thấp nếu cần hoạt động ngoài trời nắng gắt lâu.'],
            ],
            // P469510 — Paula's Choice CLINICAL 1% Retinol Treatment
            'tinh-chat-paulas-choice-clinical-1-retinol-treatment' => [
                [5, '2025-10-14', 'Mình dùng đều đặn 1–2 lần mỗi tuần. Dù đã lớn tuổi nhưng mình vẫn thường được khen da sáng mịn và rất ít nếp nhăn. Gắn bó với Paula\'s Choice nhiều năm và kết quả thực sự xứng đáng.'],
                [5, '2025-10-10', 'Chất lượng điểm A+! Dùng gần hết chai vẫn lấy được rất trọn vẹn sản phẩm, không bị lãng phí. Mỗi lần đi khám da liễu nhắc tới sản phẩm Retinol này bác sĩ cũng đánh giá rất cao công thức.'],
                [5, '2025-10-05', 'Vài tuần đầu mới làm quen có hơi bong nhẹ một chút nhưng kết quả sau đó thật sự tuyệt vời: vết thâm sạm và mụn ẩn cải thiện rõ rệt, bề mặt da mịn hơn hẳn.'],
                [4, '2025-09-26', 'Hiệu quả rất rõ nhưng hoạt chất khá mạnh nên cần cẩn thận tần suất. Dùng 2 lần/tuần lúc mới bắt đầu khiến da mình hơi khô bong nhẹ, nên giảm tần suất và dưỡng ẩm phục hồi kỹ.'],
                [4, '2025-09-18', 'Từ khi bắt đầu dùng Retinol này mình thấy da thay đổi rõ, đặc biệt vùng rãnh quanh miệng trông săn chắc, mềm và mịn hơn. Rất háo hức duy trì lâu dài.'],
            ],
            // P420652 — LANEIGE Lip Sleeping Mask Intense Hydration with Vitamin C
            'mat-na-u-moi-laneige-lip-sleeping-mask-vitamin-c' => [
                [5, '2025-10-17', 'Món không thể thiếu trước khi đi ngủ! Môi mình vốn hay khô nứt nẻ dù uống nhiều nước và bôi son dưỡng hằng ngày, nhưng từ khi ủ môi với hũ Laneige này thì môi mềm ẩm khác biệt hẳn.'],
                [5, '2025-10-14', 'Mình yêu thích công thức này suốt thời gian dài, thậm chí không chỉ dùng ban đêm mà còn thoa như son dưỡng hằng ngày. Chất sáp êm mượt, hương quả mọng và hương bưởi đều cực kỳ thơm.'],
                [5, '2025-10-11', 'Nếu bạn hay bị khô nứt môi thì rất đáng thử. Lúc đầu thấy giá hơi cao nhưng mỗi lần chỉ cần lấy một lượng rất nhỏ nên dùng cực kỳ lâu, hoàn toàn xứng đáng với giá tiền.'],
                [4, '2025-10-07', 'Mùi hương không hẳn là gu mình thích nhất nhưng hiệu quả dưỡng ẩm thì tuyệt vời! Thoa mỗi tối trước khi ngủ, sáng dậy môi căng mềm và không còn vảy khô. Thiết kế hũ cũng rất đẹp.'],
                [3, '2025-09-29', 'Mùi hương cực kỳ ngọt thơm và dễ chịu nhưng khả năng giữ ẩm qua đêm với môi quá khô của mình chỉ ở mức khá; sáng dậy vẫn hơi khô nhẹ nên mình chuyển sang dùng dưỡng ban ngày.'],
            ],
            // P466123 — Glow Recipe Watermelon Glow Niacinamide Dew Drops
            'tinh-chat-glow-recipe-watermelon-glow-niacinamide-dew-drops' => [
                [5, '2025-10-16', 'Mình cực kỳ thích sản phẩm này, đây đã là chai thứ hai mua lại rồi. Luôn mang lại hiệu ứng căng bóng rạng rỡ tự nhiên ở bước cuối của chu trình dưỡng da.'],
                [5, '2025-10-13', 'Trải nghiệm dùng rất thích! Mùi dưa hấu thơm cuốn, thiết kế chai cầm vừa tay. Mình thoa cùng kem dưỡng buổi sáng là da giữ được độ căng bóng khỏe khoắn cả ngày; lưu ý bạn nào ngại mùi hương liệu thì nên cân nhắc.'],
                [5, '2025-10-09', 'Chất gel thấm cực mượt, tạo hiệu ứng da bóng khỏe mà không hề gây bết dính hay nhờn dầu. Đặc biệt làm lớp lót trước trang điểm giúp lớp nền tệp và rạng rỡ hơn hẳn.'],
                [4, '2025-10-05', 'Dùng như một bước serum dưỡng sáng giúp da có ánh bóng nhẹ rất tự nhiên. Hương dưa hấu thoang thoảng dễ chịu, vòi bơm tiện lợi và màu chai nhìn rất xinh.'],
                [3, '2025-09-28', 'Chưa thấy thay đổi quá rõ rệt về sắc tố da nhưng kết cấu thấm nhanh và mùi rất tươi mát. Dùng làm bước chuẩn bị da trước makeup giúp nền ẩm mịn và căng bóng hơn khá tốt.'],
            ],
        ];

        $seq = 1;
        foreach ($reviewsBySlug as $slug => $entries) {
            $product = Product::query()->with('skus')->where('slug', $slug)->first();
            if (! $product || $product->skus->isEmpty()) {
                continue;
            }
            $sku = $product->skus->first();

            foreach ($entries as $idx => [$rating, $dateStr, $comment]) {
                $reviewer = $reviewers[$idx % count($reviewers)];
                $orderCode = sprintf('ORD-2025-SEP%03d', $seq);
                $voCode = sprintf('VO-2025-SEP%03d-A', $seq);
                $reviewDate = Carbon::parse($dateStr.' 10:00:00');
                $price = (int) $sku->price;
                $commission = (int) round($price * 0.10);

                $order = Order::query()->firstOrCreate(
                    ['order_code' => $orderCode],
                    [
                        'customer_id' => $reviewer->id,
                        'receiver' => $reviewer->name,
                        'phone' => $reviewer->phone ?? '0911000001',
                        'address_text' => '18 Lê Duẩn, Phường Sài Gòn, TP. Hồ Chí Minh',
                        'subtotal' => $price,
                        'shipping_total' => 0,
                        'discount_total' => 0,
                        'grand_total' => $price,
                        'payment_method' => 'cod',
                        'payment_status' => 'paid',
                        'status' => 'completed',
                        'idempotency_key' => (string) Str::uuid(),
                        'placed_at' => $reviewDate->copy()->subDays(4),
                        'created_at' => $reviewDate->copy()->subDays(4),
                        'updated_at' => $reviewDate->copy()->subDay(),
                    ],
                );

                Payment::query()->firstOrCreate(
                    ['order_id' => $order->id],
                    [
                        'method' => 'cod',
                        'amount' => $price,
                        'status' => 'paid',
                        'txn_ref' => 'COD-'.$orderCode,
                        'paid_at' => $reviewDate->copy()->subDays(2),
                    ],
                );

                $vendorOrder = VendorOrder::query()->firstOrCreate(
                    ['order_id' => $order->id, 'vendor_id' => $product->vendor_id],
                    [
                        'vo_code' => $voCode,
                        'status' => 'completed',
                        'subtotal' => $price,
                        'shipping_fee' => 0,
                        'discount' => 0,
                        'total' => $price,
                        'commission_amount' => $commission,
                        'confirmed_at' => $reviewDate->copy()->subDays(4),
                        'shipped_at' => $reviewDate->copy()->subDays(3),
                        'delivered_at' => $reviewDate->copy()->subDays(2),
                        'completed_at' => $reviewDate->copy()->subDay(),
                    ],
                );

                $orderItem = OrderItem::query()->firstOrCreate(
                    ['vendor_order_id' => $vendorOrder->id, 'sku_id' => $sku->id],
                    [
                        'product_name' => $product->name,
                        'sku_code' => $sku->sku_code,
                        'unit_price' => $price,
                        'qty' => 1,
                        'line_total' => $price,
                        'commission_rate' => '10.00',
                        'commission_amount' => $commission,
                    ],
                );

                Review::query()->updateOrCreate(
                    ['order_item_id' => $orderItem->id],
                    [
                        'product_id' => $product->id,
                        'customer_id' => $reviewer->id,
                        'rating' => $rating,
                        'comment' => $comment,
                        'status' => 'visible',
                        'created_at' => $reviewDate,
                        'updated_at' => $reviewDate,
                    ],
                );

                $seq++;
            }
        }
    }

    /**
     * @param  array<int, string>  $skinTypes
     * @param  array<int, array{inci: string, pos: int, conc: ?float}>  $ingredients
     */
    private function enrichExistingProduct(string $slug, string $description, array $skinTypes, array $ingredients): void
    {
        $product = Product::query()->where('slug', $slug)->first();
        if (! $product) {
            return;
        }

        $product->update([
            'description' => $description,
        ]);

        $this->attachSkinTypes($product, $skinTypes);
        $this->syncIngredients($product, $ingredients);
    }

    /**
     * @param  array<int, string>  $skinTypeNames
     */
    private function attachSkinTypes(Product $product, array $skinTypeNames): void
    {
        $ids = SkinType::query()->whereIn('name', $skinTypeNames)->pluck('id');
        $product->skinTypes()->syncWithoutDetaching($ids);
    }

    /**
     * @param  array<int, array{inci: string, pos: int, conc: ?float}>  $items
     */
    private function syncIngredients(Product $product, array $items): void
    {
        $syncData = [];
        foreach ($items as $item) {
            $ing = Ingredient::query()->where('inci_name', $item['inci'])->first();
            if ($ing) {
                $syncData[$ing->id] = [
                    'position' => $item['pos'],
                    'concentration' => $item['conc'],
                ];
            }
        }

        if ($syncData !== []) {
            DB::transaction(function () use ($product, $syncData): void {
                $product->ingredients()->detach();
                $product->ingredients()->attach($syncData);
            });
        }
    }
}
