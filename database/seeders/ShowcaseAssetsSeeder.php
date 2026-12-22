<?php

namespace Database\Seeders;

use App\Models\Buyer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductImage;
use App\Models\ProductReview;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ShowcaseAssetsSeeder extends Seeder
{
    public function run(): void
    {
        $userPhotos = [
            'assets/showcase/users/photo-1.png',
            'assets/showcase/users/photo-2.png',
            'assets/showcase/users/photo-3.png',
            'assets/showcase/users/photo-4.png',
            'assets/showcase/users/photo-5.png',
            'assets/showcase/users/photo-6.png',
            'assets/showcase/users/photo-7.png',
            'assets/showcase/users/photo-8.png',
        ];

        $indonesianNames = [
            'Raka Pratama', 'Nadia Putri', 'Dimas Saputra', 'Aulia Rahmawati', 'Bagus Wijaya',
            'Citra Lestari', 'Fajar Nugroho', 'Gita Permata', 'Hendra Kusuma', 'Intan Sari',
            'Joko Santoso', 'Kartika Dewi', 'Lukman Hakim', 'Maya Anggraini', 'Naufal Ramadhan',
            'Putri Maharani', 'Qori Aisyah', 'Reza Mahendra', 'Salsa Azzahra', 'Taufik Hidayat',
            'Umar Faruq', 'Vina Melati', 'Wahyu Setiawan', 'Yasmine Anindya', 'Zaki Alamsyah',
            'Andi Firmansyah', 'Bella Kusumawati', 'Cahyo Purnomo', 'Dina Marissa', 'Eko Prasetyo',
        ];

        $protectedEmails = [
            'admin@admin.com',
            'seller.e2e.1797927811564@example.com',
            'buyer.e2e.checkout1@example.com',
        ];

        User::orderBy('id')->get()->each(function (User $user, int $index) use ($userPhotos, $indonesianNames, $protectedEmails) {
            if ($user->email === 'admin@admin.com') {
                $user->profile_picture = 'assets/showcase/users/photo-1.png';
            } elseif ($user->email === 'seller.e2e.1797927811564@example.com') {
                $user->profile_picture = 'assets/showcase/users/photo-2.png';
            } elseif ($user->email === 'buyer.e2e.checkout1@example.com') {
                $user->profile_picture = 'assets/showcase/users/photo-3.png';
            } else {
                $user->profile_picture = $userPhotos[$index % count($userPhotos)];
                if (!in_array($user->email, $protectedEmails, true)) {
                    $baseName = $indonesianNames[$index % count($indonesianNames)];
                    $suffix = intdiv($index, count($indonesianNames));
                    $user->name = $suffix > 0 ? "{$baseName} {$suffix}" : $baseName;
                }
            }

            $user->save();
        });

        Buyer::with('user')->get()->each(function (Buyer $buyer, int $index) use ($userPhotos) {
            $buyer->profile_picture = $buyer->user?->profile_picture ?: $userPhotos[$index % count($userPhotos)];
            $buyer->phone_number = '0812' . str_pad((string) (10000000 + $index * 137), 8, '0', STR_PAD_LEFT);
            $buyer->save();
        });

        $storeLogos = [
            'assets/showcase/stores/apple.png',
            'assets/showcase/stores/samsung.png',
            'assets/showcase/stores/xiaomi.png',
            'assets/showcase/stores/th-1.svg',
            'assets/showcase/stores/th-2.svg',
            'assets/showcase/stores/th-3.svg',
            'assets/showcase/stores/th-4.svg',
            'assets/showcase/stores/th-5.svg',
            'assets/showcase/stores/th-6.svg',
            'assets/showcase/stores/th-7.svg',
        ];

        $storeBrands = [
            ['name' => 'Nusa Gadget Official', 'about' => 'Pusat smartphone, tablet iOS, dan aksesoris elektronik bergaransi resmi Indonesia.'],
            ['name' => 'iTech Nusantara Mall', 'about' => 'Authorized reseller perangkat Apple, MacBook, iPad Pro, dan AirPods original 100%.'],
            ['name' => 'UrbanWear Bandung', 'about' => 'Toko fashion pria & wanita lokal berkualitas ekspor dengan bahan katun & linen pilihan.'],
            ['name' => 'GlowLab Indonesia', 'about' => 'Official store skincare BPOM, serum pencerah wajah, dan perawatan kulit harian terpercaya.'],
            ['name' => 'Sentral Audio & Smartwatch', 'about' => 'Menyediakan headphone ANC, TWS premium, dan smartwatch olahraga garansi resmi 1 tahun.'],
            ['name' => 'SehatPrima Official', 'about' => 'Distributor resmi suplemen vitamin harian, omega-3, dan produk kesehatan keluarga.'],
            ['name' => 'LaptopPro Indonesia', 'about' => 'Spesialis laptop kerja, ultrabook, dan perangkat produktivitas profesional siap pakai.'],
            ['name' => 'Kasual Studio Jakarta', 'about' => 'Koleksi kemeja Oxford, jaket Harrington, dan blouse kasual modern untuk aktivitas harian.'],
            ['name' => 'Ransel & Travel ID', 'about' => 'Tas ransel anti air, tas laptop ergonomis, dan perlengkapan komuter urban berkualitas.'],
            ['name' => 'EraDigital Store', 'about' => 'Belanja aman perangkat elektronik pintar dengan pengiriman cepat ke seluruh Indonesia.'],
        ];

        $cities = [
            ['address_id' => '17473', 'city' => 'JAKARTA BARAT', 'address' => 'Jl. Tanjung Duren Raya No. 45, Grogol Petamburan', 'postal_code' => '11470'],
            ['address_id' => '17601', 'city' => 'JAKARTA PUSAT', 'address' => 'Jl. Kebon Sirih No. 18, Gambir', 'postal_code' => '10110'],
            ['address_id' => '17547', 'city' => 'JAKARTA SELATAN', 'address' => 'Jl. Iskandar Muda No. 22, Kebayoran Lama', 'postal_code' => '12220'],
            ['address_id' => '4816', 'city' => 'BANDUNG', 'address' => 'Jl. Dago Ir. H. Juanda No. 88, Coblong', 'postal_code' => '40135'],
            ['address_id' => '41068', 'city' => 'MEDAN', 'address' => 'Jl. Panglima Denai No. 12, Medan Denai', 'postal_code' => '20228'],
        ];

        Store::orderBy('id')->get()->each(function (Store $store, int $index) use ($storeLogos, $storeBrands, $cities) {
            if ($store->id === '20b55392-0bc9-4331-aa24-3ed42a5f68f4') {
                $store->logo = 'assets/showcase/stores/th-1.svg';
                $store->about = 'Toko elektronik resmi dengan pengiriman cepat dan garansi produk terjamin.';
                $store->save();
                return;
            }

            $brand = $storeBrands[$index % count($storeBrands)];
            $round = intdiv($index, count($storeBrands));
            $cityData = $cities[$index % count($cities)];

            $store->name = $round > 0 ? "{$brand['name']} {$cityData['city']}" : $brand['name'];
            $store->logo = $storeLogos[$index % count($storeLogos)];
            $store->about = $brand['about'];
            $store->address_id = $cityData['address_id'];
            $store->city = $cityData['city'];
            $store->address = $cityData['address'];
            $store->postal_code = $cityData['postal_code'];
            $store->phone = '0813' . str_pad((string) (20000000 + $index * 91), 8, '0', STR_PAD_LEFT);
            $store->save();
        });

        $categoryConfigs = [
            'elektronik' => [
                'name' => 'Elektronik',
                'tagline' => 'Temukan berbagai perangkat elektronik resmi terbaik',
                'description' => 'Kategori produk elektronik resmi seperti Smartwatch, Headphone Wireless, Laptop, Smartphone, dan Tablet.',
                'image' => 'assets/showcase/categories/elektronik.jpg',
            ],
            'smartphone' => [
                'name' => 'Smartphone',
                'tagline' => 'Smartphone flagship terbaru bergaransi resmi',
                'description' => 'Koleksi smartphone 5G kamera jernih dan performa kencang dengan garansi resmi Indonesia.',
                'image' => 'assets/showcase/categories/iphone.png',
            ],
            'tablet' => [
                'name' => 'Tablet',
                'tagline' => 'Lengkapi tablet kerja & hiburan Anda dengan kualitas terbaik',
                'description' => 'Pilihan tablet iOS iPad Pro, iPad Air, dan tablet Android layar tajam untuk produktivitas & desain.',
                'image' => 'assets/showcase/categories/tablet.jpg',
            ],
            'laptop' => [
                'name' => 'Laptop',
                'tagline' => 'Laptop performa tinggi untuk kerja, kuliah, dan kreatif',
                'description' => 'Laptop ultrabook tipis bertenaga chip terbaru dengan garansi resmi dan pengiriman aman.',
                'image' => 'assets/showcase/categories/macbook.png',
            ],
            'fashion' => [
                'name' => 'Fashion',
                'tagline' => 'Koleksi fashion modern pilihan gaya sehari-hari',
                'description' => 'Beragam pilihan pakaian pria, pakaian wanita, tas ransel komuter, dan aksesoris kasual.',
                'image' => 'assets/showcase/categories/backpack-1.png',
            ],
            'pakaian-pria' => [
                'name' => 'Pakaian Pria',
                'tagline' => 'Kemeja, jaket, dan busana kasual pria terkini',
                'description' => 'Pilihan pakaian pria bahan katun & twill premium yang nyaman dipakai seharian.',
                'image' => 'assets/showcase/categories/pakaian-pria.jpg',
            ],
            'pakaian-wanita' => [
                'name' => 'Pakaian Wanita',
                'tagline' => 'Blouse, outer, dan busana wanita elegan kekinian',
                'description' => 'Koleksi pakaian wanita berbahan linen & rajut lembut dengan potongan rapi.',
                'image' => 'assets/showcase/categories/pakaian-wanita.jpg',
            ],
            'kesehatan-kecantikan' => [
                'name' => 'Kesehatan & Kecantikan',
                'tagline' => 'Solusi lengkap perawatan kulit dan kesehatan harian',
                'description' => 'Produk skincare BPOM dan suplemen vitamin terpercaya untuk menjaga kesehatan luar dalam.',
                'image' => 'assets/showcase/categories/skincare.jpg',
            ],
            'skincare' => [
                'name' => 'Skincare',
                'tagline' => 'Perawatan kulit wajah terbaik & aman BPOM',
                'description' => 'Serum pencerah, pelembap ceramide, dan perawatan kulit sensitif berkualitas tinggi.',
                'image' => 'assets/showcase/categories/skincare.jpg',
            ],
            'supelmen' => [
                'name' => 'Suplemen',
                'tagline' => 'Suplemen vitamin & nutrisi harian untuk daya tahan tubuh',
                'description' => 'Vitamin harian, Omega-3 fish oil, dan suplemen kebugaran resmi terjamin keasliannya.',
                'image' => 'assets/showcase/categories/suplemen.jpg',
            ],
        ];

        ProductCategory::all()->each(function (ProductCategory $cat) use ($categoryConfigs) {
            if (isset($categoryConfigs[$cat->slug])) {
                $cfg = $categoryConfigs[$cat->slug];
                $cat->name = $cfg['name'];
                $cat->tagline = $cfg['tagline'];
                $cat->description = $cfg['description'];
                $cat->image = $cfg['image'];
                $cat->save();
            }
        });

        $catalogByCategory = [
            'tablet' => [
                [
                    'name' => 'iPad Pro M4 11 Inch Wi-Fi 256GB Space Black',
                    'description' => 'Tablet iOS performa profesional dengan layar Ultra Retina XDR OLED, dukungan Stylus Magnetik, cocok untuk desain grafis, catatan kuliah, dan editing video.',
                    'price' => 16499000, 'weight' => 0.65,
                    'images' => ['assets/showcase/products/tablet-ipad-pro.jpg', 'assets/showcase/products/tablet-ipad-silver.jpg'],
                ],
                [
                    'name' => 'iPad Air M2 11 Inch 128GB Silver + Keyboard Folio',
                    'description' => 'Paket tablet iOS ringan bertenaga chip M2 dengan layar Liquid Retina tajam dan dukungan keyboard folio magnetik untuk produktivitas mobile.',
                    'price' => 10999000, 'weight' => 0.85,
                    'images' => ['assets/showcase/products/tablet-ipad-silver.jpg', 'assets/showcase/products/tablet-ipad-pro.jpg'],
                ],
                [
                    'name' => 'Tablet Pro 12.9 Inch Stylus Edition 512GB Garansi Resmi',
                    'description' => 'Tablet layar luas 120Hz ProMotion lengkap dengan pena digital presisi tinggi dan baterai tahan hingga 10 jam pemakaian nonstop.',
                    'price' => 18299000, 'weight' => 0.90,
                    'images' => ['assets/showcase/products/tablet-ipad-pro.jpg', 'assets/showcase/products/tablet-ipad-silver.jpg'],
                ],
            ],
            'smartphone' => [
                [
                    'name' => 'iPhone 15 Pro 256GB Titanium Resmi iBox',
                    'description' => 'Smartphone flagship dengan chip A17 Pro, kamera utama 48MP ProRAW, port USB-C cepat, serta garansi resmi Indonesia.',
                    'price' => 18999000, 'weight' => 0.35,
                    'images' => ['assets/showcase/products/ip-blue.png', 'assets/showcase/products/ip-gold.png', 'assets/showcase/products/ip-white.png', 'assets/showcase/products/iphone.png'],
                ],
                [
                    'name' => 'iPhone 15 128GB Garansi Resmi Indonesia',
                    'description' => 'Smartphone dengan Dynamic Island, layar Super Retina XDR cerah, dual kamera 48MP jernih di kondisi minim cahaya.',
                    'price' => 12999000, 'weight' => 0.32,
                    'images' => ['assets/showcase/products/iphone.png', 'assets/showcase/products/iphone-2.png', 'assets/showcase/products/ip-green.png', 'assets/showcase/products/ip-pink.png'],
                ],
                [
                    'name' => 'Smartphone Flagship 5G 256GB Kamera Pro',
                    'description' => 'Ponsel 5G dengan layar AMOLED 120Hz, pengisian daya super cepat, dan penyimpanan lega 256GB untuk foto maupun game.',
                    'price' => 8499000, 'weight' => 0.30,
                    'images' => ['assets/showcase/products/ip-green.png', 'assets/showcase/products/ip-pink.png', 'assets/showcase/products/ip-blue.png', 'assets/showcase/products/ip-gold.png'],
                ],
            ],
            'laptop' => [
                [
                    'name' => 'MacBook Pro M2 14 Inch 16GB/512GB Garansi Resmi',
                    'description' => 'Laptop bertenaga chip Apple Silicon, layar Liquid Retina XDR tajam, kipas senyap, dan daya tahan baterai hingga 18 jam.',
                    'price' => 21499000, 'weight' => 1.80,
                    'images' => ['assets/showcase/products/macbook-pro-m2.png', 'assets/showcase/products/macbook-quarter-side.png', 'assets/showcase/products/macbook-side.png', 'assets/showcase/products/macbook-back.png'],
                ],
                [
                    'name' => 'MacBook Air M3 13 Inch 8GB/256GB Space Gray',
                    'description' => 'Ultrabook super tipis dan ringan hanya 1.24 kg, ideal untuk mahasiswa, programmer, dan pekerja remote yang mobile.',
                    'price' => 16999000, 'weight' => 1.45,
                    'images' => ['assets/showcase/products/macbook.png', 'assets/showcase/products/macbook-side.png', 'assets/showcase/products/macbook-quarter-side.png', 'assets/showcase/products/macbook-back.png'],
                ],
            ],
            'elektronik' => [
                [
                    'name' => 'Smartwatch Titanium GPS Series 9 45mm + Dock Charger',
                    'description' => 'Jam tangan pintar layar AMOLED cerah, sensor detak jantung & SpO2 akurat, tahan air 5ATM, sudah termasuk wireless charging dock.',
                    'price' => 2499000, 'weight' => 0.25,
                    'images' => ['assets/showcase/products/elektronik-smartwatch.jpg'],
                ],
                [
                    'name' => 'Headphone Wireless ANC Studio Pro Bluetooth 5.3',
                    'description' => 'Headphone over-ear dengan Active Noise Cancelling, bantalan memory foam empuk, suara jernih berkelas studio, dan baterai 40 jam.',
                    'price' => 1799000, 'weight' => 0.45,
                    'images' => ['assets/showcase/products/headphone-white.png', 'assets/showcase/products/headphone-beige.png', 'assets/showcase/products/headphone-gold.png', 'assets/showcase/products/headphone-pink.png'],
                ],
                [
                    'name' => 'TWS Wireless Earbuds Pro Gen 2 USB-C Noise Cancelling',
                    'description' => 'Earphone nirkabel ringkas dengan kualitas suara bass seimbang, mikrofon jernih untuk meeting online, dan casing isi daya USB-C.',
                    'price' => 1399000, 'weight' => 0.20,
                    'images' => ['assets/showcase/products/airpod.png', 'assets/showcase/products/headphone-white.png'],
                ],
            ],
            'pakaian-pria' => [
                [
                    'name' => 'Jaket Harrington Pria Katun Twill Navy Premium',
                    'description' => 'Jaket kasual pria berbahan katun twill tebal yang lembut dan adem, dilengkapi resleting metal kokoh dan kerah berkancing rapi.',
                    'price' => 349000, 'weight' => 0.55,
                    'images' => ['assets/showcase/products/pakaian-pria-jaket.jpg', 'assets/showcase/products/pakaian-pria-kemeja.jpg'],
                ],
                [
                    'name' => 'Kemeja Oxford Lengan Panjang Pria Sage Green',
                    'description' => 'Kemeja pria potongan regular fit berbahan katun Oxford breathable, cocok untuk kerja kantor maupun acara santai akhir pekan.',
                    'price' => 229000, 'weight' => 0.35,
                    'images' => ['assets/showcase/products/pakaian-pria-kemeja.jpg', 'assets/showcase/products/pakaian-pria-jaket.jpg'],
                ],
            ],
            'pakaian-wanita' => [
                [
                    'name' => 'Blouse Linen Wanita Lengan Panjang Cream Minimalis',
                    'description' => 'Atasan blouse wanita bahan katun linen adem dengan kancing mutiara elegan dan potongan santai yang mudah dipadupadankan.',
                    'price' => 245000, 'weight' => 0.30,
                    'images' => ['assets/showcase/products/pakaian-wanita-blouse.jpg', 'assets/showcase/products/pakaian-wanita-cardigan.jpg'],
                ],
                [
                    'name' => 'Cardigan Rajut Wanita Dusty Rose Ribbed Knit',
                    'description' => 'Cardigan wanita rajut lembut tidak gatal di kulit, model cropped modern dengan kancing depan dan warna dusty rose manis.',
                    'price' => 269000, 'weight' => 0.38,
                    'images' => ['assets/showcase/products/pakaian-wanita-cardigan.jpg', 'assets/showcase/products/pakaian-wanita-blouse.jpg'],
                ],
            ],
            'fashion' => [
                [
                    'name' => 'Tas Ransel Laptop Anti Air Minimalis 15.6 Inch',
                    'description' => 'Tas ransel harian dengan kompartemen laptop berlapis busa empuk, bahan kanvas water-repellent, ringan dan nyaman di bahu.',
                    'price' => 389000, 'weight' => 0.70,
                    'images' => ['assets/showcase/products/backpack-1.png', 'assets/showcase/products/backpack-2.png', 'assets/showcase/products/backpack-3.png', 'assets/showcase/products/backpack-4.png'],
                ],
                [
                    'name' => 'Daypack Urban Commuter Canvas 20L Multifungsi',
                    'description' => 'Tas punggung bergaya modern dengan banyak saku organizer rapi untuk keperluan kerja, kuliah, maupun traveling singkat.',
                    'price' => 329000, 'weight' => 0.65,
                    'images' => ['assets/showcase/products/backpack-2.png', 'assets/showcase/products/backpack-3.png', 'assets/showcase/products/backpack-4.png', 'assets/showcase/products/backpack-1.png'],
                ],
            ],
            'skincare' => [
                [
                    'name' => 'Paket Skincare Brightening Serum Niacinamide + Moisturizer Ceramide',
                    'description' => 'Rangkaian perawatan wajah BPOM untuk mencerahkan kulit kusam, menyamarkan noda hitam, dan memperkuat skin barrier tanpa terasa lengket.',
                    'price' => 189000, 'weight' => 0.25,
                    'images' => ['assets/showcase/products/skincare-serum.jpg'],
                ],
                [
                    'name' => 'Serum Hydrating Hyaluronic & Centella 30ml',
                    'description' => 'Serum wajah tekstur ringan cepat meresap untuk menenangkan kemerahan sekaligus menjaga kelembapan kulit hingga 24 jam.',
                    'price' => 129000, 'weight' => 0.15,
                    'images' => ['assets/showcase/products/skincare-serum.jpg'],
                ],
            ],
            'kesehatan-kecantikan' => [
                [
                    'name' => 'Set Perawatan Kulit & Vitamin Harian Glowing Wellness',
                    'description' => 'Kombinasi skincare barrier repair dan vitamin harian BPOM untuk menjaga kesegaran kulit serta kebugaran tubuh setiap hari.',
                    'price' => 275000, 'weight' => 0.35,
                    'images' => ['assets/showcase/products/skincare-serum.jpg', 'assets/showcase/products/suplemen-vitamin.jpg'],
                ],
            ],
            'supelmen' => [
                [
                    'name' => 'Suplemen Omega-3 Fish Oil 1000mg Isi 60 Softgel BPOM',
                    'description' => 'Suplemen minyak ikan murni kaya EPA dan DHA untuk mendukung kesehatan jantung, fungsi otak, dan daya tahan tubuh harian.',
                    'price' => 165000, 'weight' => 0.25,
                    'images' => ['assets/showcase/products/suplemen-vitamin.jpg'],
                ],
                [
                    'name' => 'Multivitamin Harian Vitamin C 500mg + D3 + Zinc 60 Kapsul',
                    'description' => 'Suplemen penunjang imunitas tubuh agar tetap bugar beraktivitas seharian, aman dikonsumsi rutin setiap pagi setelah makan.',
                    'price' => 145000, 'weight' => 0.22,
                    'images' => ['assets/showcase/products/suplemen-vitamin.jpg'],
                ],
            ],
        ];

        $categoryCounters = [];

        Product::with('productCategory')->orderBy('id')->get()->each(function (Product $product) use ($catalogByCategory, &$categoryCounters) {
            if ($product->id === '18b1118b-5bdc-411f-9d87-8acfcd205e6e') {
                $product->name = 'Headset Gaming Wireless Studio Pro';
                $product->description = 'Headset wireless audio jernih dengan mikrofon noise-cancelling, bantalan telinga empuk, dan baterai tahan lama untuk gaming maupun meeting.';
                $product->price = 150000;
                $product->condition = 'new';
                $product->save();

                $gallery = [
                    'assets/showcase/products/headphone-white.png',
                    'assets/showcase/products/headphone-beige.png',
                    'assets/showcase/products/headphone-gold.png',
                    'assets/showcase/products/headphone-pink.png',
                ];
                ProductImage::where('product_id', $product->id)->delete();
                foreach ($gallery as $imgIndex => $imgPath) {
                    ProductImage::create([
                        'product_id' => $product->id,
                        'image' => $imgPath,
                        'is_thumbnail' => $imgIndex === 0,
                    ]);
                }
                return;
            }

            $catSlug = $product->productCategory?->slug ?? 'elektronik';
            $catIndex = $categoryCounters[$catSlug] ?? 0;
            $categoryCounters[$catSlug] = $catIndex + 1;

            $variants = $catalogByCategory[$catSlug] ?? $catalogByCategory['elektronik'];
            $item = $variants[$catIndex % count($variants)];
            $round = intdiv($catIndex, count($variants));

            $displayName = $round > 0 ? "{$item['name']} (Seri {$round})" : $item['name'];
            $product->name = $displayName;
            $product->slug = Str::slug($item['name']) . '-' . substr($product->id, 0, 8);
            $product->description = $item['description'];
            $product->price = $item['price'];
            $product->weight = $item['weight'];
            $product->condition = $catIndex % 5 === 0 ? 'second' : 'new';
            $product->stock = max(15, ($product->stock ?: 25));
            $product->save();

            ProductImage::where('product_id', $product->id)->delete();
            foreach ($item['images'] as $imgIndex => $imgPath) {
                ProductImage::create([
                    'product_id' => $product->id,
                    'image' => $imgPath,
                    'is_thumbnail' => $imgIndex === 0,
                ]);
            }
        });

        $indonesianReviews = [
            'Barang original sesuai deskripsi, pengiriman super cepat dan packing sangat aman pakai bubble wrap tebal!',
            'Kualitas produk sangat memuaskan, seller ramah dan responsif banget. Pasti repeat order di toko ini.',
            'Produk mendarat mulus tanpa cacat, harga bersaing dan kualitas benar-benar premium.',
            'Recommended seller! Pengemasan rapi, barang berfungsi normal dan tampilannya elegan.',
        ];

        ProductReview::orderBy('id')->get()->each(function (ProductReview $review, int $index) use ($indonesianReviews) {
            if (!str_contains(strtolower($review->riview), 'bagus') && !str_contains(strtolower($review->riview), 'cepat')) {
                $review->riview = $indonesianReviews[$index % count($indonesianReviews)];
                $review->save();
            }
        });

        Withdrawal::where('status', 'approved')->whereNull('proof')->update([
            'proof' => 'assets/showcase/proofs/proof.png',
        ]);

        Transaction::whereIn('delivery_status', ['delivering', 'completed'])
            ->whereNull('delivery_proof')
            ->update([
                'delivery_proof' => 'assets/showcase/proofs/delivering.svg',
            ]);

        Cache::forever('catalog_cache_version', ((int) Cache::get('catalog_cache_version', 1)) + 1);
    }
}
