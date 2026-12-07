<?php

namespace Database\Seeders;

use App\Models\BalanceMutation;
use App\Models\Banner;
use App\Models\Game;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Promo;
use App\Models\Review;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $isLocalOrTesting = app()->environment(['local', 'testing']);
        $adminEmail = env('SEED_ADMIN_EMAIL') ?: 'admin@dantzystore.test';
        $adminPassword = env('SEED_ADMIN_PASSWORD') ?: ($isLocalOrTesting ? 'password' : Str::random(24));
        $operatorEmail = env('SEED_OPERATOR_EMAIL') ?: 'operator@dantzystore.test';
        $operatorPassword = env('SEED_OPERATOR_PASSWORD') ?: ($isLocalOrTesting ? 'password' : Str::random(24));
        $memberPassword = env('SEED_MEMBER_PASSWORD') ?: ($isLocalOrTesting ? 'password' : Str::random(24));

        // 1. Users (Admin, Operator, Demo Member)
        User::query()->updateOrCreate(
            ['email' => $adminEmail],
            [
                'name' => 'Super Admin Dantzy',
                'password' => Hash::make($adminPassword),
                'role' => 'admin',
                'tier' => 'vip',
                'balance' => 0,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => $operatorEmail],
            [
                'name' => 'Operator Toko',
                'password' => Hash::make($operatorPassword),
                'role' => 'operator',
                'tier' => 'public',
                'balance' => 0,
            ]
        );

        $member = User::query()->updateOrCreate(
            ['email' => 'member@dantzystore.test'],
            [
                'name' => 'Reseller Demo',
                'password' => Hash::make($memberPassword),
                'role' => 'member',
                'tier' => 'reseller',
                'balance' => 500000,
            ]
        );

        // 2. Suppliers (one healthy, one below threshold to demonstrate FR-A06 alert)
        $digiflazz = Supplier::query()->updateOrCreate(
            ['name' => 'Digiflazz Sandbox'],
            [
                'driver' => 'sandbox',
                'balance' => 2450000,
                'low_balance_threshold' => 500000,
                'is_active' => true,
            ]
        );

        $vipReseller = Supplier::query()->updateOrCreate(
            ['name' => 'VIP Reseller Sandbox'],
            [
                'driver' => 'sandbox',
                'balance' => 320000,
                'low_balance_threshold' => 500000,
                'is_active' => true,
            ]
        );

        // 3. Games & Products (custom SVG artwork paths)
        $gamesData = [
            [
                'slug' => 'mobile-legends',
                'name' => 'Mobile Legends',
                'publisher' => 'Moonton',
                'category' => 'MOBA',
                'image' => '/images/games/mlbb.jpg',
                'input_fields' => 'id_zone',
                'input_config' => ['id_label' => 'User ID', 'zone_label' => 'Zone ID', 'id_placeholder' => 'Contoh: 12345678', 'zone_placeholder' => 'Contoh: 2024'],
                'is_popular' => true,
                'sort_order' => 1,
                'products' => [
                    ['sku' => 'ML-86', 'name' => '86 Diamonds (78 + 8 Bonus)', 'cost' => 19200, 'margin' => 6.0],
                    ['sku' => 'ML-172', 'name' => '172 Diamonds (156 + 16 Bonus)', 'cost' => 38400, 'margin' => 6.0],
                    ['sku' => 'ML-257', 'name' => '257 Diamonds (234 + 23 Bonus)', 'cost' => 57600, 'margin' => 5.5],
                    ['sku' => 'ML-344', 'name' => '344 Diamonds (312 + 32 Bonus)', 'cost' => 76800, 'margin' => 5.5],
                    ['sku' => 'ML-514', 'name' => '514 Diamonds (468 + 46 Bonus)', 'cost' => 115200, 'margin' => 5.0],
                    ['sku' => 'ML-706', 'name' => '706 Diamonds (625 + 81 Bonus)', 'cost' => 153600, 'margin' => 5.0],
                    ['sku' => 'ML-1412', 'name' => '1412 Diamonds (1250 + 162 Bonus)', 'cost' => 307200, 'margin' => 4.5],
                    ['sku' => 'ML-2195', 'name' => '2195 Diamonds (1860 + 335 Bonus)', 'cost' => 460800, 'margin' => 4.5],
                ],
            ],
            [
                'slug' => 'wdp-mobile-legends',
                'name' => 'WDP Mobile Legends',
                'publisher' => 'Moonton',
                'category' => 'MOBA',
                'image' => '/images/games/wdp-mlbb.jpg',
                'input_fields' => 'id_zone',
                'input_config' => ['id_label' => 'User ID', 'zone_label' => 'Zone ID', 'id_placeholder' => 'Contoh: 12345678', 'zone_placeholder' => 'Contoh: 2024'],
                'is_popular' => true,
                'sort_order' => 2,
                'products' => [
                    ['sku' => 'WDP-1X', 'name' => 'Weekly Diamond Pass (1x)', 'cost' => 25500, 'margin' => 7.0],
                    ['sku' => 'WDP-2X', 'name' => 'Weekly Diamond Pass (2x)', 'cost' => 51000, 'margin' => 6.5],
                    ['sku' => 'WDP-3X', 'name' => 'Weekly Diamond Pass (3x)', 'cost' => 76500, 'margin' => 6.0],
                    ['sku' => 'WDP-5X', 'name' => 'Weekly Diamond Pass (5x)', 'cost' => 127500, 'margin' => 5.5],
                ],
            ],
            [
                'slug' => 'free-fire',
                'name' => 'Free Fire',
                'publisher' => 'Garena',
                'category' => 'Battle Royale',
                'image' => '/images/games/free-fire.jpg',
                'input_fields' => 'id_only',
                'input_config' => ['id_label' => 'Player ID', 'id_placeholder' => 'Contoh: 2345678901'],
                'is_popular' => true,
                'sort_order' => 3,
                'products' => [
                    ['sku' => 'FF-70', 'name' => '70 Diamonds', 'cost' => 8800, 'margin' => 8.0],
                    ['sku' => 'FF-140', 'name' => '140 Diamonds', 'cost' => 17600, 'margin' => 7.5],
                    ['sku' => 'FF-355', 'name' => '355 Diamonds', 'cost' => 44000, 'margin' => 6.5],
                    ['sku' => 'FF-720', 'name' => '720 Diamonds', 'cost' => 88000, 'margin' => 6.0],
                    ['sku' => 'FF-1450', 'name' => '1450 Diamonds', 'cost' => 176000, 'margin' => 5.5],
                    ['sku' => 'FF-MM', 'name' => 'Membership Mingguan', 'cost' => 26000, 'margin' => 6.5],
                ],
            ],
            [
                'slug' => 'pubg-mobile',
                'name' => 'PUBG Mobile',
                'publisher' => 'Tencent Games',
                'category' => 'Battle Royale',
                'image' => '/images/games/pubg.jpg',
                'input_fields' => 'id_only',
                'input_config' => ['id_label' => 'Character ID', 'id_placeholder' => 'Contoh: 5123456789'],
                'is_popular' => true,
                'sort_order' => 4,
                'products' => [
                    ['sku' => 'PUBG-60', 'name' => '60 UC', 'cost' => 13500, 'margin' => 7.0],
                    ['sku' => 'PUBG-325', 'name' => '325 UC (300 + 25)', 'cost' => 67500, 'margin' => 6.0],
                    ['sku' => 'PUBG-660', 'name' => '660 UC (600 + 60)', 'cost' => 135000, 'margin' => 5.5],
                    ['sku' => 'PUBG-1800', 'name' => '1800 UC (1500 + 300)', 'cost' => 337500, 'margin' => 5.0],
                ],
            ],
            [
                'slug' => 'genshin-impact',
                'name' => 'Genshin Impact',
                'publisher' => 'HoYoverse',
                'category' => 'RPG',
                'image' => '/images/games/genshin.jpg',
                'input_fields' => 'id_zone',
                'input_config' => [
                    'id_label' => 'UID',
                    'zone_label' => 'Server',
                    'id_placeholder' => 'Contoh: 800123456',
                    'zone_options' => ['Asia', 'America', 'Europe', 'TW, HK, MO'],
                ],
                'is_popular' => true,
                'sort_order' => 5,
                'products' => [
                    ['sku' => 'GI-WELKIN', 'name' => 'Blessing of the Welkin Moon', 'cost' => 56000, 'margin' => 6.5],
                    ['sku' => 'GI-300', 'name' => '300 + 30 Genesis Crystals', 'cost' => 56000, 'margin' => 6.5],
                    ['sku' => 'GI-980', 'name' => '980 + 110 Genesis Crystals', 'cost' => 172000, 'margin' => 5.5],
                    ['sku' => 'GI-1980', 'name' => '1980 + 260 Genesis Crystals', 'cost' => 365000, 'margin' => 5.0],
                    ['sku' => 'GI-6480', 'name' => '6480 + 1600 Genesis Crystals', 'cost' => 1120000, 'margin' => 4.5],
                ],
            ],
            [
                'slug' => 'valorant',
                'name' => 'Valorant',
                'publisher' => 'Riot Games',
                'category' => 'FPS',
                'image' => '/images/games/valorant.jpg',
                'input_fields' => 'id_only',
                'input_config' => ['id_label' => 'Riot ID', 'id_placeholder' => 'Contoh: PlayerName#ID1'],
                'is_popular' => true,
                'sort_order' => 6,
                'products' => [
                    ['sku' => 'VAL-475', 'name' => '475 Valorant Points', 'cost' => 51000, 'margin' => 6.0],
                    ['sku' => 'VAL-1000', 'name' => '1000 Valorant Points', 'cost' => 102000, 'margin' => 5.5],
                    ['sku' => 'VAL-2050', 'name' => '2050 Valorant Points', 'cost' => 204000, 'margin' => 5.0],
                    ['sku' => 'VAL-3650', 'name' => '3650 Valorant Points', 'cost' => 355000, 'margin' => 4.5],
                ],
            ],
            [
                'slug' => 'honor-of-kings',
                'name' => 'Honor of Kings',
                'publisher' => 'Level Infinite',
                'category' => 'MOBA',
                'image' => '/images/games/hok.jpg',
                'input_fields' => 'id_only',
                'input_config' => ['id_label' => 'Player ID', 'id_placeholder' => 'Contoh: 987654321'],
                'is_popular' => true,
                'sort_order' => 7,
                'products' => [
                    ['sku' => 'HOK-80', 'name' => '80 Tokens', 'cost' => 13000, 'margin' => 7.0],
                    ['sku' => 'HOK-240', 'name' => '240 Tokens', 'cost' => 39000, 'margin' => 6.0],
                    ['sku' => 'HOK-800', 'name' => '800 Tokens', 'cost' => 130000, 'margin' => 5.5],
                ],
            ],
            [
                'slug' => 'roblox',
                'name' => 'Roblox Gift Card',
                'publisher' => 'Roblox Corp',
                'category' => 'Voucher',
                'image' => '/images/games/roblox.jpg',
                'input_fields' => 'id_only',
                'input_config' => ['id_label' => 'Username Roblox', 'id_placeholder' => 'Contoh: DantzyGamer'],
                'is_popular' => false,
                'sort_order' => 8,
                'products' => [
                    ['sku' => 'RBX-400', 'name' => '400 Robux', 'cost' => 65000, 'margin' => 7.0],
                    ['sku' => 'RBX-800', 'name' => '800 Robux', 'cost' => 130000, 'margin' => 6.5],
                    ['sku' => 'RBX-1700', 'name' => '1700 Robux', 'cost' => 260000, 'margin' => 6.0],
                ],
            ],
            [
                'slug' => 'honkai-star-rail',
                'name' => 'Honkai: Star Rail',
                'publisher' => 'HoYoverse',
                'category' => 'RPG',
                'image' => '/images/games/hsr.svg',
                'input_fields' => 'id_zone',
                'input_config' => [
                    'id_label' => 'UID',
                    'zone_label' => 'Server',
                    'id_placeholder' => 'Contoh: 801234567',
                    'zone_options' => ['Asia', 'America', 'Europe', 'TW, HK, MO'],
                ],
                'is_popular' => true,
                'sort_order' => 9,
                'products' => [
                    ['sku' => 'HSR-PASS', 'name' => 'Express Supply Pass', 'cost' => 56000, 'margin' => 6.5],
                    ['sku' => 'HSR-300', 'name' => '300 + 30 Oneiric Shards', 'cost' => 56000, 'margin' => 6.5],
                    ['sku' => 'HSR-980', 'name' => '980 + 110 Oneiric Shards', 'cost' => 172000, 'margin' => 5.5],
                    ['sku' => 'HSR-1980', 'name' => '1980 + 260 Oneiric Shards', 'cost' => 365000, 'margin' => 5.0],
                ],
            ],
            [
                'slug' => 'call-of-duty-mobile',
                'name' => 'Call of Duty: Mobile',
                'publisher' => 'Garena',
                'category' => 'FPS',
                'image' => '/images/games/codm.svg',
                'input_fields' => 'id_only',
                'input_config' => ['id_label' => 'OpenID', 'id_placeholder' => 'Contoh: 681234567890'],
                'is_popular' => false,
                'sort_order' => 10,
                'products' => [
                    ['sku' => 'CODM-62', 'name' => '62 CP', 'cost' => 9500, 'margin' => 7.0],
                    ['sku' => 'CODM-310', 'name' => '310 CP', 'cost' => 47500, 'margin' => 6.0],
                    ['sku' => 'CODM-620', 'name' => '620 CP', 'cost' => 95000, 'margin' => 5.5],
                    ['sku' => 'CODM-1240', 'name' => '1240 CP', 'cost' => 190000, 'margin' => 5.0],
                ],
            ],
        ];

        $seededProducts = [];
        foreach ($gamesData as $idx => $g) {
            $products = $g['products'];
            unset($g['products']);

            $game = Game::query()->updateOrCreate(['slug' => $g['slug']], $g);

            foreach ($products as $pIdx => $p) {
                $supplier = $idx % 2 === 0 ? $digiflazz : $vipReseller;
                $product = Product::query()->updateOrCreate(
                    ['game_id' => $game->id, 'supplier_sku' => $p['sku']],
                    [
                        'supplier_id' => $supplier->id,
                        'name' => $p['name'],
                        'cost_price' => $p['cost'],
                        'margin_percent' => $p['margin'],
                        'sell_price' => Product::calculateSellPrice($p['cost'], $p['margin']),
                        'is_active' => true,
                        'sort_order' => $pIdx + 1,
                    ]
                );
                $seededProducts[] = $product;
            }
        }

        // 4. Payment Methods
        $methods = [
            ['code' => 'SALDO', 'name' => 'Saldo Akun Dantzy', 'group' => 'saldo', 'fee_flat' => 0, 'fee_percent' => 0, 'sort_order' => 0],
            ['code' => 'QRIS', 'name' => 'QRIS (Semua E-Wallet & Mobile Banking)', 'group' => 'qris', 'fee_flat' => 0, 'fee_percent' => 0.70, 'sort_order' => 1],
            ['code' => 'DANA', 'name' => 'DANA', 'group' => 'ewallet', 'fee_flat' => 0, 'fee_percent' => 1.50, 'sort_order' => 2],
            ['code' => 'OVO', 'name' => 'OVO', 'group' => 'ewallet', 'fee_flat' => 0, 'fee_percent' => 1.50, 'sort_order' => 3],
            ['code' => 'GOPAY', 'name' => 'GoPay', 'group' => 'ewallet', 'fee_flat' => 0, 'fee_percent' => 2.00, 'sort_order' => 4],
            ['code' => 'SHOPEEPAY', 'name' => 'ShopeePay', 'group' => 'ewallet', 'fee_flat' => 0, 'fee_percent' => 1.80, 'sort_order' => 5],
            ['code' => 'BCAVA', 'name' => 'BCA Virtual Account', 'group' => 'va', 'fee_flat' => 4000, 'fee_percent' => 0, 'sort_order' => 6],
            ['code' => 'BRIVA', 'name' => 'BRI Virtual Account', 'group' => 'va', 'fee_flat' => 3500, 'fee_percent' => 0, 'sort_order' => 7],
            ['code' => 'MANDIRIVA', 'name' => 'Mandiri Virtual Account', 'group' => 'va', 'fee_flat' => 3500, 'fee_percent' => 0, 'sort_order' => 8],
            ['code' => 'ALFAMART', 'name' => 'Alfamart', 'group' => 'minimarket', 'fee_flat' => 5000, 'fee_percent' => 0, 'sort_order' => 9],
            ['code' => 'INDOMARET', 'name' => 'Indomaret', 'group' => 'minimarket', 'fee_flat' => 5000, 'fee_percent' => 0, 'sort_order' => 10],
        ];

        foreach ($methods as $m) {
            PaymentMethod::query()->updateOrCreate(['code' => $m['code']], $m);
        }

        // 5. Banners
        Banner::query()->updateOrCreate(
            ['title' => 'PENGUMUMAN'],
            [
                'subtitle' => 'Layanan Top Up Game Otomatis 24 Jam Nonstop. Proses instan 1–5 detik dengan metode pembayaran lengkap.',
                'image' => '/images/banners/announcement.svg',
                'link' => '/game/mobile-legends',
                'is_popup' => false,
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        Banner::query()->updateOrCreate(
            ['title' => 'FLASH TOPUP MINGGU INI'],
            [
                'subtitle' => 'Gunakan kode promo DANTZY10 untuk diskon 10% pada seluruh nominal Mobile Legends, Free Fire, dan Valorant.',
                'image' => '/images/banners/promo-weekend.svg',
                'link' => '/game/mobile-legends',
                'is_popup' => false,
                'is_active' => true,
                'sort_order' => 2,
            ]
        );

        Banner::query()->updateOrCreate(
            ['title' => 'PROGRAM MEMBER & RESELLER'],
            [
                'subtitle' => 'Gabung menjadi member Dantzy Store untuk menikmati diskon tier hingga 4% dan bayar instan pakai Saldo.',
                'image' => '/images/banners/member-reseller.svg',
                'link' => '/daftar',
                'is_popup' => false,
                'is_active' => true,
                'sort_order' => 3,
            ]
        );

        // 6. Settings
        $settings = [
            'invoice_expiry_minutes' => '60',
            'low_balance_threshold' => '500000',
            'announcement_popup' => '',
            'wa_template_created' => "Halo, invoice *{invoice_no}* sebesar *{total}* untuk *{product}* telah dibuat. Selesaikan pembayaran sebelum {expired_at}.",
            'wa_template_paid' => "Pembayaran untuk *{invoice_no}* telah diterima. Pesanan *{product}* ke ID *{target_id}* sedang diproses otomatis.",
            'wa_template_success' => "Top up *{invoice_no}* BERHASIL! Item *{product}* telah dikirim ke *{nickname}* ({target_id}). Terima kasih telah bertransaksi di Dantzy Store.",
            'wa_template_failed' => "Mohon maaf, pesanan *{invoice_no}* ({product}) gagal diproses oleh supplier. Tim admin akan segera menindaklanjuti atau melakukan refund.",
        ];
        foreach ($settings as $key => $val) {
            Setting::setValue($key, $val);
        }

        // 7. Promos
        Promo::query()->updateOrCreate(
            ['code' => 'DANTZY10'],
            ['discount_type' => 'percent', 'discount_value' => 10, 'quota' => 500, 'used_count' => 12, 'is_active' => true]
        );
        Promo::query()->updateOrCreate(
            ['code' => 'HEMAT5K'],
            ['discount_type' => 'flat', 'discount_value' => 5000, 'quota' => 200, 'used_count' => 8, 'is_active' => true]
        );

        if (BalanceMutation::query()->where('user_id', $member->id)->count() === 0) {
            BalanceMutation::query()->create([
                'user_id' => $member->id,
                'type' => 'deposit',
                'amount' => 500000,
                'balance_before' => 0,
                'balance_after' => 500000,
                'reference' => 'DEP-' . now()->format('Ymd') . '-001',
                'description' => 'Deposit saldo awal akun Reseller via QRIS',
                'created_at' => now()->subDays(1),
            ]);
        }

        // 8. Sample Transactions & Reviews (only if none exist yet)
        if (Transaction::query()->count() === 0 && count($seededProducts) >= 4) {
            $p1 = $seededProducts[0];
            $p2 = $seededProducts[8] ?? $seededProducts[1];
            $p3 = $seededProducts[12] ?? $seededProducts[2];
            $p4 = $seededProducts[16] ?? $seededProducts[3];

            $t1 = Transaction::query()->create([
                'invoice_no' => 'INV' . now()->format('Ymd') . 'DEMO01',
                'user_id' => $member->id,
                'game_id' => $p1->game_id,
                'product_id' => $p1->id,
                'supplier_id' => $p1->supplier_id,
                'target_id' => '12345678',
                'target_zone' => '2024',
                'nickname' => 'DantzyPro#2024',
                'buyer_whatsapp' => '081234567890',
                'cost_price' => $p1->cost_price,
                'sell_price' => $p1->sell_price,
                'payment_fee' => 200,
                'discount_amount' => 0,
                'total' => $p1->sell_price + 200,
                'status' => Transaction::STATUS_SUKSES,
                'payment_method' => 'QRIS',
                'payment_ref' => 'SBX-PAY-001',
                'supplier_ref' => 'SBX-SUP-001',
                'expired_at' => now()->addMinutes(60),
                'paid_at' => now()->subMinutes(25),
                'completed_at' => now()->subMinutes(24),
            ]);

            Transaction::query()->create([
                'invoice_no' => 'INV' . now()->format('Ymd') . 'DEMO02',
                'game_id' => $p2->game_id,
                'product_id' => $p2->id,
                'supplier_id' => $p2->supplier_id,
                'target_id' => '87654321',
                'target_zone' => '1001',
                'nickname' => 'TakashiKun',
                'buyer_whatsapp' => '081298765432',
                'cost_price' => $p2->cost_price,
                'sell_price' => $p2->sell_price,
                'payment_fee' => 400,
                'discount_amount' => 0,
                'total' => $p2->sell_price + 400,
                'status' => Transaction::STATUS_DIPROSES,
                'payment_method' => 'DANA',
                'payment_ref' => 'SBX-PAY-002',
                'supplier_ref' => 'SBX-SUP-002',
                'expired_at' => now()->addMinutes(60),
                'paid_at' => now()->subMinutes(5),
            ]);

            Transaction::query()->create([
                'invoice_no' => 'INV' . now()->format('Ymd') . 'DEMO03',
                'game_id' => $p3->game_id,
                'product_id' => $p3->id,
                'supplier_id' => $p3->supplier_id,
                'target_id' => '2345678901',
                'nickname' => 'SniperIndo99',
                'buyer_whatsapp' => '085611223344',
                'cost_price' => $p3->cost_price,
                'sell_price' => $p3->sell_price,
                'payment_fee' => 4000,
                'discount_amount' => 0,
                'total' => $p3->sell_price + 4000,
                'status' => Transaction::STATUS_PENDING,
                'payment_method' => 'BCAVA',
                'expired_at' => now()->addMinutes(45),
            ]);

            Transaction::query()->create([
                'invoice_no' => 'INV' . now()->format('Ymd') . 'DEMO04',
                'game_id' => $p4->game_id,
                'product_id' => $p4->id,
                'supplier_id' => $p4->supplier_id,
                'target_id' => '5123456789',
                'nickname' => 'ChickenDinner',
                'buyer_whatsapp' => '087755667788',
                'cost_price' => $p4->cost_price,
                'sell_price' => $p4->sell_price,
                'payment_fee' => 300,
                'discount_amount' => 0,
                'total' => $p4->sell_price + 300,
                'status' => Transaction::STATUS_GAGAL,
                'payment_method' => 'OVO',
                'payment_ref' => 'SBX-PAY-004',
                'expired_at' => now()->addMinutes(60),
                'paid_at' => now()->subMinutes(15),
                'completed_at' => now()->subMinutes(14),
            ]);

            // Populate realistic Leaderboard & Game Popularity transactions
            $buyers = [
                ['nick' => 'SultanNusantara', 'id' => '112233445', 'orders' => 6, 'sku_idx' => 7],
                ['nick' => 'KageRyu#8821', 'id' => '223344556', 'orders' => 5, 'sku_idx' => 26],
                ['nick' => 'AetherValkyrie', 'id' => '334455667', 'orders' => 4, 'sku_idx' => 22],
                ['nick' => 'MikoChanID', 'id' => '445566778', 'orders' => 5, 'sku_idx' => 6],
                ['nick' => 'BimaSakti99', 'id' => '556677889', 'orders' => 4, 'sku_idx' => 16],
                ['nick' => 'ZexyGaming', 'id' => '667788990', 'orders' => 3, 'sku_idx' => 21],
                ['nick' => 'RatuMalam', 'id' => '778899001', 'orders' => 4, 'sku_idx' => 10],
                ['nick' => 'KuroNeko77', 'id' => '889900112', 'orders' => 3, 'sku_idx' => 34],
                ['nick' => 'HanzProPlayer', 'id' => '990011223', 'orders' => 3, 'sku_idx' => 14],
                ['nick' => 'ViperZero#ID', 'id' => '102030405', 'orders' => 2, 'sku_idx' => 29],
            ];

            $seq = 10;
            foreach ($buyers as $bIdx => $b) {
                $prod = $seededProducts[$b['sku_idx'] % count($seededProducts)];
                for ($o = 0; $o < $b['orders']; $o++) {
                    $seq++;
                    $minutesAgo = ($bIdx * 40) + ($o * 15) + 30;
                    Transaction::query()->create([
                        'invoice_no' => 'INV' . now()->format('Ymd') . 'TOP' . str_pad((string) $seq, 3, '0', STR_PAD_LEFT),
                        'user_id' => $bIdx === 0 ? $member->id : null,
                        'game_id' => $prod->game_id,
                        'product_id' => $prod->id,
                        'supplier_id' => $prod->supplier_id,
                        'target_id' => $b['id'],
                        'nickname' => $b['nick'],
                        'buyer_whatsapp' => '08120000' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                        'cost_price' => $prod->cost_price,
                        'sell_price' => $prod->sell_price,
                        'payment_fee' => 1000,
                        'discount_amount' => 0,
                        'total' => $prod->sell_price + 1000,
                        'status' => Transaction::STATUS_SUKSES,
                        'payment_method' => ['QRIS', 'DANA', 'SALDO', 'BCAVA'][$seq % 4],
                        'payment_ref' => 'PAY-' . $seq,
                        'supplier_ref' => 'SUP-' . $seq,
                        'expired_at' => now()->subMinutes($minutesAgo - 60),
                        'paid_at' => now()->subMinutes($minutesAgo),
                        'completed_at' => now()->subMinutes($minutesAgo - 1),
                    ]);
                }
            }

            Review::query()->create([
                'transaction_id' => $t1->id,
                'game_id' => $p1->game_id,
                'reviewer_name' => 'Rizky Pratama',
                'rating' => 5,
                'comment' => 'Prosesnya cepat banget, baru bayar QRIS langsung masuk diamond-nya dalam hitungan detik!',
                'is_published' => true,
            ]);
            Review::query()->create([
                'game_id' => $p3->game_id,
                'reviewer_name' => 'Aulia Rahman',
                'rating' => 5,
                'comment' => 'Cek nickname akurat, harga lebih murah dibanding toko sebelah. Recommended!',
                'is_published' => true,
            ]);
            Review::query()->create([
                'game_id' => $p4->game_id,
                'reviewer_name' => 'Bagus Saputra',
                'rating' => 4,
                'comment' => 'Metode bayarnya lengkap, halaman cek transaksi juga update otomatis tanpa perlu refresh.',
                'is_published' => true,
            ]);
        }
    }
}
