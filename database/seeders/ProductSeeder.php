<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\SkinType;
use App\Models\Sku;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();
        $vendor1 = Vendor::where('store_name', 'BeautyPals Official Store')->first();
        $vendor2 = Vendor::where('store_name', 'An Minh Cosmetics Store')->first();

        // 1. Innisfree Cream (Vendor 1)
        $brandInnisfree = Brand::where('name', 'Innisfree')->first();
        $catMoisturizer = Category::where('slug', 'kem-duong-am')->first();

        $p1 = Product::query()->firstOrCreate(
            ['slug' => 'kem-duong-am-green-tea-seed-hyaluronic-cream'],
            [
                'vendor_id' => $vendor1->id,
                'brand_id' => $brandInnisfree?->id,
                'category_id' => $catMoisturizer->id,
                'name' => 'Kem Dưỡng Ẩm Trà Xanh Innisfree Green Tea Seed Hyaluronic Cream',
                'description' => 'Kem dưỡng ẩm chuyên sâu chiết xuất từ trà xanh đảo Jeju và Axit Hyaluronic giúp cấp ẩm, phục hồi hàng rào bảo vệ da, dưỡng da căng mọng tự nhiên.',
                'status' => 'approved',
                'moderated_by' => $admin?->id,
                'moderated_at' => now(),
            ],
        );

        $this->attachSkinTypes($p1, ['Da dầu', 'Da khô', 'Da hỗn hợp']);
        $this->attachIngredients($p1, [
            ['inci' => 'Camellia Sinensis Leaf Extract', 'pos' => 1, 'conc' => 75.00],
            ['inci' => 'Sodium Hyaluronate', 'pos' => 2, 'conc' => 5.00],
            ['inci' => 'Panthenol', 'pos' => 3, 'conc' => 2.00],
        ]);
        $this->createImages($p1, [
            ['path' => 'products/innisfree_green_tea_cream_1.jpg', 'sort' => 1],
            ['path' => 'products/innisfree_green_tea_cream_2.webp', 'sort' => 2],
        ]);
        $this->createSkus($p1, [
            ['code' => 'INN-GTC-50ML', 'name' => 'Hũ 50ml', 'price' => 450000, 'size' => '50ml'],
            ['code' => 'INN-GTC-80ML', 'name' => 'Hũ 80ml (Tiết kiệm)', 'price' => 620000, 'size' => '80ml'],
        ]);

        // 2. La Roche-Posay Sunscreen (Vendor 1)
        $brandLRP = Brand::where('name', 'La Roche-Posay')->first();
        $catSunscreen = Category::where('slug', 'kem-chong-nang')->first();

        $p2 = Product::query()->firstOrCreate(
            ['slug' => 'kem-chong-nang-la-roche-posay-anthelios-oil-control'],
            [
                'vendor_id' => $vendor1->id,
                'brand_id' => $brandLRP?->id,
                'category_id' => $catSunscreen->id,
                'name' => 'Kem Chống Nắng La Roche-Posay Anthelios UVMune 400 Oil Control Gel-Cream 50ml',
                'description' => 'Màng lọc Mexoryl 400 bảo vệ tối ưu trước tia UVA siêu dài, công nghệ Airlicium kiểm soát dầu nhờn suốt 12 giờ, không nhờn rít, không để lại vệt trắng.',
                'status' => 'approved',
                'moderated_by' => $admin?->id,
                'moderated_at' => now(),
            ],
        );

        $this->attachSkinTypes($p2, ['Da dầu', 'Da mụn', 'Da nhạy cảm']);
        $this->attachIngredients($p2, [
            ['inci' => 'Zinc PCA', 'pos' => 1, 'conc' => 2.00],
            ['inci' => 'Niacinamide', 'pos' => 2, 'conc' => 1.50],
            ['inci' => 'Tocopherol', 'pos' => 3, 'conc' => 1.00],
        ]);
        $this->createImages($p2, [
            ['path' => 'products/lrp_anthelios_uvmune_1.jpg', 'sort' => 1],
        ]);
        $this->createSkus($p2, [
            ['code' => 'LRP-ANT-50ML', 'name' => 'Tuýp 50ml', 'price' => 485000, 'size' => '50ml'],
        ]);

        // 3. CeraVe Foaming Cleanser (Vendor 1)
        $brandCeraVe = Brand::where('name', 'CeraVe')->first();
        $catCleanser = Category::where('slug', 'sua-rua-mat')->first();

        $p3 = Product::query()->firstOrCreate(
            ['slug' => 'sua-rua-mat-cerave-foaming-cleanser'],
            [
                'vendor_id' => $vendor1->id,
                'brand_id' => $brandCeraVe?->id,
                'category_id' => $catCleanser->id,
                'name' => 'Sữa Rửa Mặt CeraVe Foaming Facial Cleanser Cho Da Dầu Mụn',
                'description' => 'Chứa 3 loại Ceramide thiết yếu, Niacinamide và Hyaluronic Acid giúp làm sạch sâu bụi bẩn, bã nhờn mà không phá vỡ màng ẩm tự nhiên của da.',
                'status' => 'approved',
                'moderated_by' => $admin?->id,
                'moderated_at' => now(),
            ],
        );

        $this->attachSkinTypes($p3, ['Da dầu', 'Da hỗn hợp', 'Da mụn']);
        $this->attachIngredients($p3, [
            ['inci' => 'Ceramide NP', 'pos' => 1, 'conc' => 2.00],
            ['inci' => 'Niacinamide', 'pos' => 2, 'conc' => 1.00],
            ['inci' => 'Sodium Hyaluronate', 'pos' => 3, 'conc' => 1.00],
        ]);
        $this->createImages($p3, [
            ['path' => 'products/cerave_foaming_cleanser_1.jpg', 'sort' => 1],
        ]);
        $this->createSkus($p3, [
            ['code' => 'CRV-FOAM-236ML', 'name' => 'Chai 236ml', 'price' => 280000, 'size' => '236ml'],
            ['code' => 'CRV-FOAM-473ML', 'name' => 'Chai lớn 473ml', 'price' => 430000, 'size' => '473ml'],
        ]);

        // 4. Draft Product for Vendor 1
        $p4 = Product::query()->firstOrCreate(
            ['slug' => 'kem-duong-phuc-hoi-rau-ma-draft'],
            [
                'vendor_id' => $vendor1->id,
                'brand_id' => $brandInnisfree?->id,
                'category_id' => $catMoisturizer->id,
                'name' => 'Kem Dưỡng Ẩm Phục Hồi Rau Má (Bản nháp)',
                'description' => 'Sản phẩm đang được biên tập nội dung trước khi gửi duyệt.',
                'status' => 'draft',
            ],
        );
        $this->createImages($p4, [
            ['path' => 'products/cica_soothing_cream_1.jpg', 'sort' => 1],
        ]);
        $this->createSkus($p4, [
            ['code' => 'BP-CICA-DRAFT-50ML', 'name' => 'Tuýp 50ml', 'price' => 350000, 'size' => '50ml'],
        ]);

        // 5. The Ordinary Serum (Vendor 2)
        $brandTO = Brand::where('name', 'The Ordinary')->first();
        $catSerum = Category::where('slug', 'serum-tinh-chat')->first();

        $p5 = Product::query()->firstOrCreate(
            ['slug' => 'tinh-chat-the-ordinary-niacinamide-10-zinc-1'],
            [
                'vendor_id' => $vendor2->id,
                'brand_id' => $brandTO?->id,
                'category_id' => $catSerum->id,
                'name' => 'Tinh Chất The Ordinary Niacinamide 10% + Zinc 1% Giảm Thâm Mụn',
                'description' => 'Công thức chứa nồng độ cao Niacinamide 10% kết hợp cùng muối kẽm 1% Zinc PCA giúp giảm mẩn đỏ, thu nhỏ lỗ chân lông và làm mờ thâm sau mụn hiệu quả.',
                'status' => 'approved',
                'moderated_by' => $admin?->id,
                'moderated_at' => now(),
            ],
        );

        $this->attachSkinTypes($p5, ['Da dầu', 'Da mụn', 'Da hỗn hợp']);
        $this->attachIngredients($p5, [
            ['inci' => 'Niacinamide', 'pos' => 1, 'conc' => 10.00],
            ['inci' => 'Zinc PCA', 'pos' => 2, 'conc' => 1.00],
        ]);
        $this->createImages($p5, [
            ['path' => 'products/the_ordinary_niacinamide_1.webp', 'sort' => 1],
        ]);
        $this->createSkus($p5, [
            ['code' => 'TO-NIA-30ML', 'name' => 'Lọ 30ml', 'price' => 195000, 'size' => '30ml'],
            ['code' => 'TO-NIA-60ML', 'name' => 'Lọ 60ml', 'price' => 340000, 'size' => '60ml'],
        ]);

        // 6. Klairs Toner (Vendor 2)
        $brandKlairs = Brand::where('name', 'Klairs')->first();
        $catToner = Category::where('slug', 'toner-nuoc-can-bang')->first();

        $p6 = Product::query()->firstOrCreate(
            ['slug' => 'nuoc-hoa-hong-klairs-supple-preparation-unscented'],
            [
                'vendor_id' => $vendor2->id,
                'brand_id' => $brandKlairs?->id,
                'category_id' => $catToner->id,
                'name' => 'Nước Hoa Hồng Klairs Supple Preparation Unscented Toner Không Mùi',
                'description' => 'Nước hoa hồng không mùi, không cồn, không tinh dầu, cấp ẩm tức thì và cân bằng độ pH lý tưởng cho làn da nhạy cảm nhất.',
                'status' => 'approved',
                'moderated_by' => $admin?->id,
                'moderated_at' => now(),
            ],
        );

        $this->attachSkinTypes($p6, ['Da nhạy cảm', 'Da khô', 'Da thường']);
        $this->attachIngredients($p6, [
            ['inci' => 'Sodium Hyaluronate', 'pos' => 1, 'conc' => 5.00],
            ['inci' => 'Centella Asiatica Extract', 'pos' => 2, 'conc' => 3.00],
            ['inci' => 'Panthenol', 'pos' => 3, 'conc' => 1.50],
        ]);
        $this->createImages($p6, [
            ['path' => 'products/klairs_supple_toner_1.jpg', 'sort' => 1],
        ]);
        $this->createSkus($p6, [
            ['code' => 'KLA-TON-180ML', 'name' => 'Chai 180ml', 'price' => 310000, 'size' => '180ml'],
        ]);

        // 7. MAC Lipstick (Vendor 2)
        $brandMAC = Brand::where('name', 'MAC')->first();
        $catLipstick = Category::where('slug', 'son-moi')->first();

        $p7 = Product::query()->firstOrCreate(
            ['slug' => 'son-thoi-mac-matte-lipstick-chili'],
            [
                'vendor_id' => $vendor2->id,
                'brand_id' => $brandMAC?->id,
                'category_id' => $catLipstick->id,
                'name' => 'Son Thỏi MAC Matte Lipstick - Màu Chili Đỏ Gạch',
                'description' => 'Màu đỏ gạch thời thượng tôn mọi sắc tố da, chất son lì mịn mượt như nhung, chuẩn màu sau một lần quẹt và bền màu suốt cả ngày.',
                'status' => 'approved',
                'moderated_by' => $admin?->id,
                'moderated_at' => now(),
            ],
        );

        $this->attachSkinTypes($p7, ['Da thường']);
        $this->createImages($p7, [
            ['path' => 'products/mac_chili_lipstick_1.jpg', 'sort' => 1],
        ]);
        $this->createSkus($p7, [
            ['code' => 'MAC-LIP-CHILI', 'name' => 'Thỏi 3g - Màu Chili', 'price' => 610000, 'size' => '3g'],
        ]);

        // 8. Anessa Sunscreen Milk (Vendor 2)
        $brandAnessa = Brand::where('name', 'Anessa')->first();

        $p8 = Product::query()->firstOrCreate(
            ['slug' => 'kem-chong-nang-anessa-perfect-uv-skincare-milk'],
            [
                'vendor_id' => $vendor2->id,
                'brand_id' => $brandAnessa?->id,
                'category_id' => $catSunscreen->id,
                'name' => 'Sữa Chống Nắng Anessa Perfect UV Sunscreen Skincare Milk SPF50+ PA++++ 60ml',
                'description' => 'Công nghệ Auto Booster độc quyền giúp màng chống UV trở nên bền vững hơn khi tiếp xúc với Độ ẩm - Mồ hôi - Nước - Nhiệt độ cao, kết cấu dạng sữa mỏng nhẹ thấm nhanh.',
                'status' => 'approved',
                'moderated_by' => $admin?->id,
                'moderated_at' => now(),
            ],
        );

        $this->attachSkinTypes($p8, ['Da dầu', 'Da hỗn hợp', 'Da thường']);
        $this->createImages($p8, [
            ['path' => 'products/anessa_perfect_uv_milk_1.jpg', 'sort' => 1],
        ]);
        $this->createSkus($p8, [
            ['code' => 'ANE-MILK-60ML', 'name' => 'Chai 60ml', 'price' => 550000, 'size' => '60ml'],
        ]);

        // 9. Pending Product for Vendor 2 (Moderation testing)
        $p9 = Product::query()->firstOrCreate(
            ['slug' => 'serum-vitamin-c-cho-duyet'],
            [
                'vendor_id' => $vendor2->id,
                'brand_id' => $brandTO?->id,
                'category_id' => $catSerum->id,
                'name' => 'Serum Vitamin C Dưỡng Sáng Chống Lão Hóa (Chờ duyệt)',
                'description' => 'Sản phẩm mới do gian hàng An Minh đăng tải, đang chờ Admin duyệt.',
                'status' => 'pending',
            ],
        );
        $this->createImages($p9, [
            ['path' => 'products/vitamin_c_serum_1.jpg', 'sort' => 1],
        ]);
        $this->createSkus($p9, [
            ['code' => 'ANM-VITC-PENDING', 'name' => 'Lọ 30ml', 'price' => 420000, 'size' => '30ml'],
        ]);

        // 10. Paula's Choice 2% BHA Liquid Exfoliant (Vendor 1)
        $brandPaulasChoice = Brand::where('name', "Paula's Choice")->first();

        $p10 = Product::query()->firstOrCreate(
            ['slug' => 'dung-dich-paulas-choice-skin-perfecting-2-bha-liquid'],
            [
                'vendor_id' => $vendor1->id,
                'brand_id' => $brandPaulasChoice?->id,
                'category_id' => $catToner->id,
                'name' => "Dung Dịch Tẩy Tế Bào Chết Paula's Choice Skin Perfecting 2% BHA Liquid Exfoliant",
                'description' => 'Công thức chứa 2% Salicylic Acid (BHA) kết hợp chiết xuất trà xanh giúp làm sạch sâu lỗ chân lông, giảm mụn đầu đen, điều tiết dầu thừa và cải thiện bề mặt da mịn màng.',
                'status' => 'approved',
                'moderated_by' => $admin?->id,
                'moderated_at' => now(),
            ],
        );

        $this->attachSkinTypes($p10, ['Da dầu', 'Da mụn', 'Da hỗn hợp']);
        $this->attachIngredients($p10, [
            ['inci' => 'Salicylic Acid', 'pos' => 1, 'conc' => 2.00],
            ['inci' => 'Camellia Sinensis Leaf Extract', 'pos' => 2, 'conc' => 1.00],
            ['inci' => 'Glycerin', 'pos' => 3, 'conc' => 3.00],
        ]);
        $this->createImages($p10, [
            ['path' => 'products/paulas_choice_bha_1.webp', 'sort' => 1],
        ]);
        $this->createSkus($p10, [
            ['code' => 'PC-BHA-30ML', 'name' => 'Chai 30ml (Mini)', 'price' => 339000, 'size' => '30ml'],
            ['code' => 'PC-BHA-118ML', 'name' => 'Chai 118ml (Fullsize)', 'price' => 899000, 'size' => '118ml'],
        ]);

        // 11. La Roche-Posay Toleriane Micellar Water Ultra (Vendor 1)
        $catMakeupRemover = Category::where('slug', 'tay-trang')->first();

        $p11 = Product::query()->firstOrCreate(
            ['slug' => 'nuoc-tay-trang-la-roche-posay-toleriane-micellar-water-ultra'],
            [
                'vendor_id' => $vendor1->id,
                'brand_id' => $brandLRP?->id,
                'category_id' => $catMakeupRemover->id,
                'name' => 'Nước Tẩy Trang La Roche-Posay Toleriane Micellar Water Ultra Làm Dịu Da Nhạy Cảm',
                'description' => 'Công nghệ Glyco Micellar làm sạch tới 99% lớp trang điểm, bụi mịn PM2.5 và bã nhờn mà không cần rửa lại với nước, không cồn, dịu nhẹ cho cả vùng mắt và môi.',
                'status' => 'approved',
                'moderated_by' => $admin?->id,
                'moderated_at' => now(),
            ],
        );

        $this->attachSkinTypes($p11, ['Da nhạy cảm', 'Da thường', 'Da khô']);
        $this->attachIngredients($p11, [
            ['inci' => 'Aqua', 'pos' => 1, 'conc' => 85.00],
            ['inci' => 'Glycerin', 'pos' => 2, 'conc' => 5.00],
            ['inci' => 'Allantoin', 'pos' => 3, 'conc' => 0.50],
        ]);
        $this->createImages($p11, [
            ['path' => 'products/lrp_micellar_water_1.webp', 'sort' => 1],
        ]);
        $this->createSkus($p11, [
            ['code' => 'LRP-MIC-200ML', 'name' => 'Chai 200ml', 'price' => 345000, 'size' => '200ml'],
            ['code' => 'LRP-MIC-400ML', 'name' => 'Chai lớn 400ml', 'price' => 465000, 'size' => '400ml'],
        ]);

        // 12. CeraVe Moisturising Lotion (Vendor 1)
        $catBodyLotion = Category::where('slug', 'sua-tam-duong-the')->first();

        $p12 = Product::query()->firstOrCreate(
            ['slug' => 'sua-duong-the-cerave-moisturising-lotion-cho-da-kho'],
            [
                'vendor_id' => $vendor1->id,
                'brand_id' => $brandCeraVe?->id,
                'category_id' => $catBodyLotion->id,
                'name' => 'Sữa Dưỡng Thể & Mặt CeraVe Moisturising Lotion Phục Hồi Da Khô',
                'description' => 'Công nghệ MVE phóng thích dưỡng chất liên tục 24 giờ cùng 3 loại Ceramide thiết yếu và Hyaluronic Acid giúp cấp ẩm sâu, phục hồi màng ẩm tự nhiên mà không gây bết dính.',
                'status' => 'approved',
                'moderated_by' => $admin?->id,
                'moderated_at' => now(),
            ],
        );

        $this->attachSkinTypes($p12, ['Da khô', 'Da nhạy cảm', 'Da thường']);
        $this->attachIngredients($p12, [
            ['inci' => 'Ceramide NP', 'pos' => 1, 'conc' => 2.00],
            ['inci' => 'Sodium Hyaluronate', 'pos' => 2, 'conc' => 1.50],
            ['inci' => 'Glycerin', 'pos' => 3, 'conc' => 6.00],
        ]);
        $this->createImages($p12, [
            ['path' => 'products/cerave_moisturising_lotion_1.jpg', 'sort' => 1],
        ]);
        $this->createSkus($p12, [
            ['code' => 'CRV-LOT-236ML', 'name' => 'Chai 236ml', 'price' => 320000, 'size' => '236ml'],
            ['code' => 'CRV-LOT-473ML', 'name' => 'Chai vòi 473ml', 'price' => 495000, 'size' => '473ml'],
        ]);

        // 13. Innisfree No-Sebum Mineral Powder (Vendor 1)
        $catFoundation = Category::where('slug', 'phan-nen-cushion')->first();

        $p13 = Product::query()->firstOrCreate(
            ['slug' => 'phan-phu-kiem-dau-innisfree-no-sebum-mineral-powder'],
            [
                'vendor_id' => $vendor1->id,
                'brand_id' => $brandInnisfree?->id,
                'category_id' => $catFoundation->id,
                'name' => 'Phấn Phủ Kiềm Dầu Dạng Bột Innisfree No-Sebum Mineral Powder 5g',
                'description' => 'Hạt phấn khoáng tự nhiên Jeju siêu mịn giúp hấp thụ bã nhờn dư thừa tức thì, cố định lớp nền mịn lì khô thoáng suốt nhiều giờ mà không gây bí da.',
                'status' => 'approved',
                'moderated_by' => $admin?->id,
                'moderated_at' => now(),
            ],
        );

        $this->attachSkinTypes($p13, ['Da dầu', 'Da hỗn hợp', 'Da thường']);
        $this->attachIngredients($p13, [
            ['inci' => 'Camellia Sinensis Leaf Extract', 'pos' => 1, 'conc' => 2.00],
            ['inci' => 'Dimethicone', 'pos' => 2, 'conc' => 3.00],
        ]);
        $this->createImages($p13, [
            ['path' => 'products/innisfree_nosebum_powder_1.jpg', 'sort' => 1],
        ]);
        $this->createSkus($p13, [
            ['code' => 'INN-NSP-5G', 'name' => 'Hộp 5g (Trong suốt)', 'price' => 165000, 'size' => '5g'],
        ]);

        // 14. La Roche-Posay Cicaplast Baume B5+ (Vendor 1)
        $p14 = Product::query()->firstOrCreate(
            ['slug' => 'kem-duong-phuc-hoi-la-roche-posay-cicaplast-baume-b5-plus'],
            [
                'vendor_id' => $vendor1->id,
                'brand_id' => $brandLRP?->id,
                'category_id' => $catMoisturizer->id,
                'name' => 'Kem Dưỡng Phục Hồi Làm Dịu Da La Roche-Posay Cicaplast Baume B5+',
                'description' => 'Phiên bản nâng cấp B5+ chứa 5% Panthenol, chiết xuất rau má Madecassoside và phức hợp lợi khuẩn Tribioma giúp làm dịu nhanh da kích ứng, phục hồi da sau mụn và treatment.',
                'status' => 'approved',
                'moderated_by' => $admin?->id,
                'moderated_at' => now(),
            ],
        );

        $this->attachSkinTypes($p14, ['Da nhạy cảm', 'Da khô', 'Da mụn']);
        $this->attachIngredients($p14, [
            ['inci' => 'Panthenol', 'pos' => 1, 'conc' => 5.00],
            ['inci' => 'Centella Asiatica Extract', 'pos' => 2, 'conc' => 3.00],
            ['inci' => 'Zinc Oxide', 'pos' => 3, 'conc' => 1.50],
        ]);
        $this->createImages($p14, [
            ['path' => 'products/lrp_cicaplast_b5_1.webp', 'sort' => 1],
        ]);
        $this->createSkus($p14, [
            ['code' => 'LRP-B5-40ML', 'name' => 'Tuýp 40ml', 'price' => 360000, 'size' => '40ml'],
            ['code' => 'LRP-B5-100ML', 'name' => 'Tuýp lớn 100ml', 'price' => 635000, 'size' => '100ml'],
        ]);

        // 15. The Ordinary AHA 30% + BHA 2% Peeling Solution (Vendor 2)
        $p15 = Product::query()->firstOrCreate(
            ['slug' => 'tinh-chat-peel-da-the-ordinary-aha-30-bha-2-peeling-solution'],
            [
                'vendor_id' => $vendor2->id,
                'brand_id' => $brandTO?->id,
                'category_id' => $catSerum->id,
                'name' => 'Tinh Chất Tẩy Tế Bào Chết The Ordinary AHA 30% + BHA 2% Peeling Solution 30ml',
                'description' => 'Dung dịch tẩy tế bào chết hóa học chuyên sâu 10 phút giúp loại bỏ lớp sừng xỉn màu, thông thoáng lỗ chân lông, hỗ trợ mờ thâm mụn và tái tạo kết cấu da sáng mịn.',
                'status' => 'approved',
                'moderated_by' => $admin?->id,
                'moderated_at' => now(),
            ],
        );

        $this->attachSkinTypes($p15, ['Da dầu', 'Da hỗn hợp', 'Da mụn']);
        $this->attachIngredients($p15, [
            ['inci' => 'Glycolic Acid', 'pos' => 1, 'conc' => 30.00],
            ['inci' => 'Salicylic Acid', 'pos' => 2, 'conc' => 2.00],
            ['inci' => 'Sodium Hyaluronate', 'pos' => 3, 'conc' => 1.00],
        ]);
        $this->createImages($p15, [
            ['path' => 'products/the_ordinary_aha_bha_1.png', 'sort' => 1],
        ]);
        $this->createSkus($p15, [
            ['code' => 'TO-AHA-30ML', 'name' => 'Lọ 30ml', 'price' => 295000, 'size' => '30ml'],
        ]);

        // 16. MAC Retro Matte Lipstick - Ruby Woo (Vendor 2)
        $p16 = Product::query()->firstOrCreate(
            ['slug' => 'son-thoi-mac-retro-matte-lipstick-ruby-woo'],
            [
                'vendor_id' => $vendor2->id,
                'brand_id' => $brandMAC?->id,
                'category_id' => $catLipstick->id,
                'name' => 'Son Thỏi MAC Retro Matte Lipstick - Màu 707 Ruby Woo Đỏ Thuần',
                'description' => 'Sắc đỏ cổ điển pha ánh xanh giúp trắng răng và tôn mọi tông da; kết cấu siêu lì Retro Matte bám màu bền bỉ suốt 8 giờ không lem trôi.',
                'status' => 'approved',
                'moderated_by' => $admin?->id,
                'moderated_at' => now(),
            ],
        );

        $this->attachSkinTypes($p16, ['Da thường']);
        $this->attachIngredients($p16, [
            ['inci' => 'Dimethicone', 'pos' => 1, 'conc' => 5.00],
            ['inci' => 'Tocopherol', 'pos' => 2, 'conc' => 0.50],
        ]);
        $this->createImages($p16, [
            ['path' => 'products/mac_ruby_woo_1.jpg', 'sort' => 1],
        ]);
        $this->createSkus($p16, [
            ['code' => 'MAC-LIP-RUBYWOO', 'name' => 'Thỏi 3g - Màu 707 Ruby Woo', 'price' => 620000, 'size' => '3g'],
        ]);

        // 17. Klairs Gentle Black Deep Cleansing Oil (Vendor 2)
        $p17 = Product::query()->firstOrCreate(
            ['slug' => 'dau-tay-trang-klairs-gentle-black-deep-cleansing-oil'],
            [
                'vendor_id' => $vendor2->id,
                'brand_id' => $brandKlairs?->id,
                'category_id' => $catMakeupRemover->id,
                'name' => 'Dầu Tẩy Trang Klairs Gentle Black Deep Cleansing Oil Làm Sạch Sâu 150ml',
                'description' => 'Chiết xuất dầu đậu đen, dầu mè đen và dầu hạt nho tự nhiên hòa tan sạch lớp trang điểm chống nước và bã nhờn, nhũ hóa nhanh, giữ da ẩm mịn không khô căng.',
                'status' => 'approved',
                'moderated_by' => $admin?->id,
                'moderated_at' => now(),
            ],
        );

        $this->attachSkinTypes($p17, ['Da khô', 'Da nhạy cảm', 'Da hỗn hợp']);
        $this->attachIngredients($p17, [
            ['inci' => 'Squalane', 'pos' => 1, 'conc' => 4.00],
            ['inci' => 'Tocopherol', 'pos' => 2, 'conc' => 1.00],
            ['inci' => 'Glycerin', 'pos' => 3, 'conc' => 2.00],
        ]);
        $this->createImages($p17, [
            ['path' => 'products/klairs_cleansing_oil_1.jpg', 'sort' => 1],
        ]);
        $this->createSkus($p17, [
            ['code' => 'KLA-OIL-150ML', 'name' => 'Chai 150ml', 'price' => 375000, 'size' => '150ml'],
        ]);

        // 18. MAC Studio Fix Fluid SPF15 Foundation (Vendor 2)
        $p18 = Product::query()->firstOrCreate(
            ['slug' => 'kem-nen-mac-studio-fix-fluid-spf15-foundation'],
            [
                'vendor_id' => $vendor2->id,
                'brand_id' => $brandMAC?->id,
                'category_id' => $catFoundation->id,
                'name' => 'Kem Nền Kiềm Dầu MAC Studio Fix Fluid SPF15/PA++ Foundation 30ml',
                'description' => 'Kem nền che phủ trung bình đến cao mang lại lớp nền lì tự nhiên lâu trôi đến 24 giờ, kiềm dầu hiệu quả và tích hợp chỉ số chống nắng SPF15/PA++.',
                'status' => 'approved',
                'moderated_by' => $admin?->id,
                'moderated_at' => now(),
            ],
        );

        $this->attachSkinTypes($p18, ['Da dầu', 'Da hỗn hợp', 'Da thường']);
        $this->attachIngredients($p18, [
            ['inci' => 'Titanium Dioxide', 'pos' => 1, 'conc' => 4.00],
            ['inci' => 'Dimethicone', 'pos' => 2, 'conc' => 6.00],
            ['inci' => 'Tocopherol', 'pos' => 3, 'conc' => 0.50],
        ]);
        $this->createImages($p18, [
            ['path' => 'products/mac_studio_fix_fluid_1.jpg', 'sort' => 1],
        ]);
        $this->createSkus($p18, [
            ['code' => 'MAC-SFF-NC20', 'name' => 'Chai 30ml - Tone NC20 (Sáng vừa)', 'price' => 980000, 'size' => '30ml'],
            ['code' => 'MAC-SFF-NC25', 'name' => 'Chai 30ml - Tone NC25 (Tự nhiên)', 'price' => 980000, 'size' => '30ml'],
        ]);
    }

    private function attachSkinTypes(Product $product, array $skinTypeNames): void
    {
        $ids = SkinType::whereIn('name', $skinTypeNames)->pluck('id');
        $product->skinTypes()->syncWithoutDetaching($ids);
    }

    private function attachIngredients(Product $product, array $items): void
    {
        foreach ($items as $item) {
            $ing = Ingredient::where('inci_name', $item['inci'])->first();
            if ($ing) {
                $product->ingredients()->syncWithoutDetaching([
                    $ing->id => [
                        'position' => $item['pos'],
                        'concentration' => $item['conc'] ?? null,
                    ],
                ]);
            }
        }
    }

    private function createImages(Product $product, array $images): void
    {
        $disk = Storage::disk('public');

        foreach ($images as $img) {
            $sourcePath = database_path('seeders/assets/'.$img['path']);

            if (File::exists($sourcePath) && ! $disk->exists($img['path'])) {
                $disk->put($img['path'], File::get($sourcePath));
            }

            ProductImage::query()->updateOrCreate(
                ['product_id' => $product->id, 'sort' => $img['sort']],
                ['path' => $img['path']],
            );
        }
    }

    private function createSkus(Product $product, array $skus): void
    {
        foreach ($skus as $sku) {
            Sku::query()->firstOrCreate(
                ['sku_code' => $sku['code']],
                [
                    'product_id' => $product->id,
                    'variant_name' => $sku['name'],
                    'price' => $sku['price'],
                    'size' => $sku['size'] ?? null,
                    'is_active' => true,
                ],
            );
        }
    }
}
