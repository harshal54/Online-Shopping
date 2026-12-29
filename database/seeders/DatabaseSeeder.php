<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Seed Admin & Customer Users
        $admin = User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin',
                'phone' => '9876543210',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
                'status' => User::STATUS_ACTIVE,
                'email_verified_at' => now(),
            ]
        );

        $demoCustomer = User::updateOrCreate(
            ['email' => 'customer@example.com'],
            [
                'name' => 'Demo Customer',
                'phone' => '9876543211',
                'password' => Hash::make('password'),
                'role' => User::ROLE_CUSTOMER,
                'status' => User::STATUS_ACTIVE,
                'email_verified_at' => now(),
            ]
        );

        $sampleCustomersData = [
            ['name' => 'John Doe', 'email' => 'john@example.com', 'phone' => '9876543212'],
            ['name' => 'Priya Sharma', 'email' => 'priya@example.com', 'phone' => '9876543213'],
            ['name' => 'Rahul Mehta', 'email' => 'rahul@example.com', 'phone' => '9876543214'],
            ['name' => 'Sneha Patel', 'email' => 'sneha@example.com', 'phone' => '9876543215'],
            ['name' => 'Amit Kumar', 'email' => 'amit@example.com', 'phone' => '9876543216'],
        ];

        $customers = collect([$demoCustomer]);

        foreach ($sampleCustomersData as $custData) {
            $customers->push(
                User::updateOrCreate(
                    ['email' => $custData['email']],
                    [
                        'name' => $custData['name'],
                        'phone' => $custData['phone'],
                        'password' => Hash::make('password'),
                        'role' => User::ROLE_CUSTOMER,
                        'status' => User::STATUS_ACTIVE,
                        'email_verified_at' => now(),
                    ]
                )
            );
        }

        // Default shipping address for Demo Customer
        Address::updateOrCreate(
            ['user_id' => $demoCustomer->id, 'pincode' => '400001'],
            [
                'full_name' => $demoCustomer->name,
                'phone' => $demoCustomer->phone ?? '9876543211',
                'address' => '123 Main Street, Fort',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'country' => 'India',
                'is_default' => true,
            ]
        );

        // 2. Seed 10 Categories
        $categoriesData = [
            [
                'name' => "Men's Shoes",
                'slug' => 'mens-shoes',
                'description' => 'Premium performance, casual, and formal shoes designed for men.',
                'image' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=600&q=80',
            ],
            [
                'name' => "Women's Shoes",
                'slug' => 'womens-shoes',
                'description' => 'Stylish and comfortable footwear crafted for women.',
                'image' => 'https://images.unsplash.com/photo-1595950653106-6c9ebd614d3a?auto=format&fit=crop&w=600&q=80',
            ],
            [
                'name' => 'Kids Shoes',
                'slug' => 'kids-shoes',
                'description' => 'Durable, lightweight shoes built for active kids.',
                'image' => 'https://images.unsplash.com/photo-1514989940723-e8e51635b782?auto=format&fit=crop&w=600&q=80',
            ],
            [
                'name' => 'Slippers',
                'slug' => 'slippers',
                'description' => 'Ultra-soft everyday slippers and slides for indoor and outdoor comfort.',
                'image' => 'https://images.unsplash.com/photo-1603487742131-4160ec999306?auto=format&fit=crop&w=600&q=80',
            ],
            [
                'name' => 'Sandals',
                'slug' => 'sandals',
                'description' => 'Breathable open-toe sandals with ergonomic arch support.',
                'image' => 'https://images.unsplash.com/photo-1562273138-f46be4ebdf33?auto=format&fit=crop&w=600&q=80',
            ],
            [
                'name' => 'Running Shoes',
                'slug' => 'running-shoes',
                'description' => 'High-energy return running shoes for road and track.',
                'image' => 'https://images.unsplash.com/photo-1460353581641-37baddab0fa2?auto=format&fit=crop&w=600&q=80',
            ],
            [
                'name' => 'Sports Shoes',
                'slug' => 'sports-shoes',
                'description' => 'Multi-sport training and court shoes with superior traction.',
                'image' => 'https://images.unsplash.com/photo-1608231387042-66d1773070a5?auto=format&fit=crop&w=600&q=80',
            ],
            [
                'name' => 'Casual Shoes',
                'slug' => 'casual-shoes',
                'description' => 'Versatile everyday sneakers and loafers.',
                'image' => 'https://images.unsplash.com/photo-1525966222134-fcfa99b8ae77?auto=format&fit=crop&w=600&q=80',
            ],
            [
                'name' => 'Formal Shoes',
                'slug' => 'formal-shoes',
                'description' => 'Classic leather oxfords, derbies, and dress loafers.',
                'image' => 'https://images.unsplash.com/photo-1614252369475-531eba835eb1?auto=format&fit=crop&w=600&q=80',
            ],
            [
                'name' => 'Walking Shoes',
                'slug' => 'walking-shoes',
                'description' => 'Memory-foam cushioned walking shoes for all-day ease.',
                'image' => 'https://images.unsplash.com/photo-1551107696-a4b0c5a0d9a2?auto=format&fit=crop&w=600&q=80',
            ],
        ];

        $categories = [];
        foreach ($categoriesData as $cat) {
            $categories[$cat['slug']] = Category::updateOrCreate(
                ['slug' => $cat['slug']],
                [
                    'name' => $cat['name'],
                    'description' => $cat['description'],
                    'image' => $cat['image'],
                    'status' => Category::STATUS_ACTIVE,
                ]
            );
        }

        // 3. Seed Sizes (6 through 12)
        $sizeNames = ['6', '7', '8', '9', '10', '11', '12'];
        $sizes = [];
        foreach ($sizeNames as $sizeName) {
            $sizes[$sizeName] = Size::updateOrCreate(
                ['name' => $sizeName],
                ['status' => Size::STATUS_ACTIVE]
            );
        }

        // 4. Seed 22 Realistic Products with Images & Per-Size Inventory
        $galleryUrls = [
            'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=700&q=80',
            'https://images.unsplash.com/photo-1608231387042-66d1773070a5?auto=format&fit=crop&w=700&q=80',
            'https://images.unsplash.com/photo-1525966222134-fcfa99b8ae77?auto=format&fit=crop&w=700&q=80',
            'https://images.unsplash.com/photo-1551107696-a4b0c5a0d9a2?auto=format&fit=crop&w=700&q=80',
            'https://images.unsplash.com/photo-1595950653106-6c9ebd614d3a?auto=format&fit=crop&w=700&q=80',
            'https://images.unsplash.com/photo-1460353581641-37baddab0fa2?auto=format&fit=crop&w=700&q=80',
            'https://images.unsplash.com/photo-1603487742131-4160ec999306?auto=format&fit=crop&w=700&q=80',
            'https://images.unsplash.com/photo-1514989940723-e8e51635b782?auto=format&fit=crop&w=700&q=80',
        ];

        $productsData = [
            [
                'name' => 'Nike Running Shoes',
                'slug' => 'nike-running-shoes',
                'sku' => 'NIK-1001',
                'brand' => 'Nike',
                'category' => 'running-shoes',
                'price' => 3999,
                'sale_price' => 2999,
                'color' => 'Grey/Orange',
                'featured' => true,
                'image' => $galleryUrls[0],
                'stock' => ['6' => 4, '7' => 8, '8' => 0, '9' => 5, '10' => 2],
            ],
            [
                'name' => 'Adidas Sports Shoes',
                'slug' => 'adidas-sports-shoes',
                'sku' => 'ADI-1002',
                'brand' => 'Adidas',
                'category' => 'sports-shoes',
                'price' => 4499,
                'sale_price' => 3499,
                'color' => 'Black/White',
                'featured' => true,
                'image' => $galleryUrls[1],
                'stock' => ['6' => 3, '7' => 5, '8' => 4, '9' => 2, '10' => 1],
            ],
            [
                'name' => 'Puma Casual Shoes',
                'slug' => 'puma-casual-shoes',
                'sku' => 'PUM-1003',
                'brand' => 'Puma',
                'category' => 'casual-shoes',
                'price' => 3499,
                'sale_price' => 2499,
                'color' => 'White/Grey',
                'featured' => true,
                'image' => $galleryUrls[2],
                'stock' => ['6' => 0, '7' => 0, '8' => 0, '9' => 0, '10' => 0],
            ],
            [
                'name' => 'Skechers Walking Shoes',
                'slug' => 'skechers-walking-shoes',
                'sku' => 'SKE-1004',
                'brand' => 'Skechers',
                'category' => 'walking-shoes',
                'price' => 3999,
                'sale_price' => 2999,
                'color' => 'Light Grey',
                'featured' => true,
                'image' => $galleryUrls[3],
                'stock' => ['6' => 1, '7' => 1, '8' => 0, '9' => 1, '10' => 0],
            ],
            [
                'name' => 'Red Tape Sneakers',
                'slug' => 'red-tape-sneakers',
                'sku' => 'RED-1005',
                'brand' => 'Red Tape',
                'category' => 'mens-shoes',
                'price' => 3499,
                'sale_price' => 2199,
                'color' => 'Blush Pink/White',
                'featured' => true,
                'image' => $galleryUrls[4],
                'stock' => ['6' => 6, '7' => 8, '8' => 6, '9' => 5, '10' => 5],
            ],
            [
                'name' => 'Campus Running Shoes',
                'slug' => 'campus-running-shoes',
                'sku' => 'CAM-1006',
                'brand' => 'Campus',
                'category' => 'running-shoes',
                'price' => 2799,
                'sale_price' => 1999,
                'color' => 'Navy/White',
                'featured' => true,
                'image' => $galleryUrls[5],
                'stock' => ['6' => 5, '7' => 4, '8' => 6, '9' => 4, '10' => 3],
            ],
            [
                'name' => 'Nike Air Zoom Pegasus',
                'slug' => 'nike-air-zoom-pegasus',
                'sku' => 'NIK-1007',
                'brand' => 'Nike',
                'category' => 'mens-shoes',
                'price' => 5999,
                'sale_price' => 4499,
                'color' => 'Crimson Red',
                'featured' => true,
                'image' => $galleryUrls[0],
                'stock' => ['7' => 6, '8' => 5, '9' => 4, '10' => 4, '11' => 2],
            ],
            [
                'name' => 'Adidas Ultraboost Light',
                'slug' => 'adidas-ultraboost-light',
                'sku' => 'ADI-1008',
                'brand' => 'Adidas',
                'category' => 'mens-shoes',
                'price' => 6499,
                'sale_price' => 4999,
                'color' => 'Core Black',
                'featured' => false,
                'image' => $galleryUrls[1],
                'stock' => ['7' => 4, '8' => 6, '9' => 5, '10' => 3, '11' => 2],
            ],
            [
                'name' => 'Puma Softride Women Sneakers',
                'slug' => 'puma-softride-women-sneakers',
                'sku' => 'PUM-1009',
                'brand' => 'Puma',
                'category' => 'womens-shoes',
                'price' => 3799,
                'sale_price' => 2799,
                'color' => 'Rose Quartz',
                'featured' => true,
                'image' => $galleryUrls[4],
                'stock' => ['6' => 7, '7' => 8, '8' => 5, '9' => 3],
            ],
            [
                'name' => 'Skechers Arch Fit Women',
                'slug' => 'skechers-arch-fit-women',
                'sku' => 'SKE-1010',
                'brand' => 'Skechers',
                'category' => 'womens-shoes',
                'price' => 4299,
                'sale_price' => 3299,
                'color' => 'Pearl White',
                'featured' => false,
                'image' => $galleryUrls[2],
                'stock' => ['6' => 5, '7' => 6, '8' => 4, '9' => 2],
            ],
            [
                'name' => 'Nike Star Runner Kids',
                'slug' => 'nike-star-runner-kids',
                'sku' => 'NIK-1011',
                'brand' => 'Nike',
                'category' => 'kids-shoes',
                'price' => 2499,
                'sale_price' => 1899,
                'color' => 'Royal Blue/White',
                'featured' => true,
                'image' => $galleryUrls[7],
                'stock' => ['6' => 8, '7' => 6, '8' => 4],
            ],
            [
                'name' => 'Adidas Duramo Kids Velcros',
                'slug' => 'adidas-duramo-kids-velcros',
                'sku' => 'ADI-1012',
                'brand' => 'Adidas',
                'category' => 'kids-shoes',
                'price' => 2299,
                'sale_price' => 1699,
                'color' => 'Cobalt Blue',
                'featured' => false,
                'image' => $galleryUrls[7],
                'stock' => ['6' => 5, '7' => 5, '8' => 3],
            ],
            [
                'name' => 'Puma Comfort Cloud Slides',
                'slug' => 'puma-comfort-cloud-slides',
                'sku' => 'PUM-1013',
                'brand' => 'Puma',
                'category' => 'slippers',
                'price' => 1499,
                'sale_price' => 999,
                'color' => 'White/Navy',
                'featured' => true,
                'image' => $galleryUrls[6],
                'stock' => ['6' => 10, '7' => 12, '8' => 9, '9' => 8, '10' => 6],
            ],
            [
                'name' => 'Adidas Adilette Aqua Slippers',
                'slug' => 'adidas-adilette-aqua-slippers',
                'sku' => 'ADI-1014',
                'brand' => 'Adidas',
                'category' => 'slippers',
                'price' => 1799,
                'sale_price' => 1299,
                'color' => 'Matte Black',
                'featured' => false,
                'image' => $galleryUrls[6],
                'stock' => ['7' => 8, '8' => 10, '9' => 7, '10' => 5, '11' => 4],
            ],
            [
                'name' => 'Bata Ortho Plus Flip Flops',
                'slug' => 'bata-ortho-plus-flip-flops',
                'sku' => 'BAT-1015',
                'brand' => 'Bata',
                'category' => 'slippers',
                'price' => 999,
                'sale_price' => 699,
                'color' => 'Tan Brown',
                'featured' => false,
                'image' => $galleryUrls[6],
                'stock' => ['7' => 6, '8' => 8, '9' => 9, '10' => 5],
            ],
            [
                'name' => 'Woodland Trekking Sandals',
                'slug' => 'woodland-trekking-sandals',
                'sku' => 'WOO-1016',
                'brand' => 'Woodland',
                'category' => 'sandals',
                'price' => 2999,
                'sale_price' => 2299,
                'color' => 'Olive Green',
                'featured' => false,
                'image' => $galleryUrls[5],
                'stock' => ['7' => 4, '8' => 5, '9' => 6, '10' => 4, '11' => 3],
            ],
            [
                'name' => 'Bata Sunshine Women Sandals',
                'slug' => 'bata-sunshine-women-sandals',
                'sku' => 'BAT-1017',
                'brand' => 'Bata',
                'category' => 'sandals',
                'price' => 1899,
                'sale_price' => 1399,
                'color' => 'Beige Gold',
                'featured' => false,
                'image' => $galleryUrls[4],
                'stock' => ['6' => 6, '7' => 7, '8' => 5, '9' => 2],
            ],
            [
                'name' => 'Red Tape Classic Leather Oxfords',
                'slug' => 'red-tape-classic-leather-oxfords',
                'sku' => 'RED-1018',
                'brand' => 'Red Tape',
                'category' => 'formal-shoes',
                'price' => 4499,
                'sale_price' => 3199,
                'color' => 'Chestnut Brown',
                'featured' => true,
                'image' => $galleryUrls[2],
                'stock' => ['7' => 4, '8' => 5, '9' => 6, '10' => 4, '11' => 2],
            ],
            [
                'name' => 'Bata Ambassador Formal Derbies',
                'slug' => 'bata-ambassador-formal-derbies',
                'sku' => 'BAT-1019',
                'brand' => 'Bata',
                'category' => 'formal-shoes',
                'price' => 3499,
                'sale_price' => 2699,
                'color' => 'Jet Black',
                'featured' => false,
                'image' => $galleryUrls[1],
                'stock' => ['7' => 5, '8' => 7, '9' => 5, '10' => 3, '12' => 2],
            ],
            [
                'name' => 'Campus Nitrofly Court Shoes',
                'slug' => 'campus-nitrofly-court-shoes',
                'sku' => 'CAM-1020',
                'brand' => 'Campus',
                'category' => 'sports-shoes',
                'price' => 2599,
                'sale_price' => 1899,
                'color' => 'White/Lime',
                'featured' => false,
                'image' => $galleryUrls[3],
                'stock' => ['6' => 3, '7' => 5, '8' => 6, '9' => 4, '10' => 2],
            ],
            [
                'name' => 'Woodland Urban Casual Loafers',
                'slug' => 'woodland-urban-casual-loafers',
                'sku' => 'WOO-1021',
                'brand' => 'Woodland',
                'category' => 'casual-shoes',
                'price' => 3899,
                'sale_price' => 2899,
                'color' => 'Camel Brown',
                'featured' => false,
                'image' => $galleryUrls[2],
                'stock' => ['7' => 1, '8' => 1, '9' => 0, '10' => 0],
            ],
            [
                'name' => 'Skechers Max Cushioning Elite',
                'slug' => 'skechers-max-cushioning-elite',
                'sku' => 'SKE-1022',
                'brand' => 'Skechers',
                'category' => 'walking-shoes',
                'price' => 5499,
                'sale_price' => 4199,
                'color' => 'Charcoal/Blue',
                'featured' => true,
                'image' => $galleryUrls[3],
                'stock' => ['7' => 6, '8' => 7, '9' => 5, '10' => 4, '11' => 3],
            ],
        ];

        $seededProducts = [];

        foreach ($productsData as $index => $prodData) {
            $category = $categories[$prodData['category']];

            $product = Product::updateOrCreate(
                ['sku' => $prodData['sku']],
                [
                    'category_id' => $category->id,
                    'name' => $prodData['name'],
                    'slug' => $prodData['slug'],
                    'brand' => $prodData['brand'],
                    'description' => 'Lightweight and comfortable '.strtolower($prodData['name']).' with superior cushioning, breathable upper mesh, and high-traction outsole. Perfect for daily runs, gym workouts, and casual wear.',
                    'price' => $prodData['price'],
                    'sale_price' => $prodData['sale_price'],
                    'color' => $prodData['color'],
                    'featured' => $prodData['featured'],
                    'status' => Product::STATUS_ACTIVE,
                    'created_by' => $admin->id,
                ]
            );

            // Primary + Secondary Images
            ProductImage::updateOrCreate(
                ['product_id' => $product->id, 'sort_order' => 0],
                [
                    'image' => $prodData['image'],
                    'is_primary' => true,
                ]
            );

            ProductImage::updateOrCreate(
                ['product_id' => $product->id, 'sort_order' => 1],
                [
                    'image' => $galleryUrls[($index + 1) % count($galleryUrls)],
                    'is_primary' => false,
                ]
            );

            ProductImage::updateOrCreate(
                ['product_id' => $product->id, 'sort_order' => 2],
                [
                    'image' => $galleryUrls[($index + 2) % count($galleryUrls)],
                    'is_primary' => false,
                ]
            );

            // Seed Variants per size
            foreach ($prodData['stock'] as $sizeLabel => $qty) {
                $sizeModel = $sizes[(string) $sizeLabel];

                ProductVariant::updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'size_id' => $sizeModel->id,
                    ],
                    [
                        'sku' => $product->sku.'-S'.$sizeLabel,
                        'quantity' => $qty,
                        'reserved_quantity' => 0,
                        'price' => $product->effectivePrice(),
                        'status' => ProductVariant::STATUS_ACTIVE,
                    ]
                );
            }

            $seededProducts[$prodData['slug']] = $product;
        }

        // 5. Seed Sample Orders, Order Items, and Payments (matching mockup order numbers)
        $nike = $seededProducts['nike-running-shoes'];
        $adidas = $seededProducts['adidas-sports-shoes'];
        $puma = $seededProducts['puma-casual-shoes'];
        $campus = $seededProducts['campus-running-shoes'];
        $redTape = $seededProducts['red-tape-sneakers'];

        $sampleOrders = [
            [
                'order_number' => 'ORD123456',
                'user' => $demoCustomer,
                'shipping_name' => 'John Doe',
                'subtotal' => 9497.00,
                'total_amount' => 9497.00,
                'payment_status' => Order::PAYMENT_PAID,
                'order_status' => Order::STATUS_PROCESSING,
                'placed_at' => now()->subDays(1),
                'items' => [
                    ['product' => $nike, 'size' => '9', 'quantity' => 2, 'price' => 2999.00],
                    ['product' => $adidas, 'size' => '8', 'quantity' => 1, 'price' => 3499.00],
                ],
            ],
            [
                'order_number' => 'ORD123455',
                'user' => $demoCustomer,
                'shipping_name' => 'Priya Sharma',
                'subtotal' => 2499.00,
                'total_amount' => 2499.00,
                'payment_status' => Order::PAYMENT_PAID,
                'order_status' => Order::STATUS_DELIVERED,
                'placed_at' => now()->subDays(3),
                'items' => [
                    ['product' => $puma, 'size' => '8', 'quantity' => 1, 'price' => 2499.00],
                ],
            ],
            [
                'order_number' => 'ORD123454',
                'user' => $demoCustomer,
                'shipping_name' => 'Rahul Mehta',
                'subtotal' => 1999.00,
                'total_amount' => 1999.00,
                'payment_status' => Order::PAYMENT_REFUNDED,
                'order_status' => Order::STATUS_CANCELLED,
                'placed_at' => now()->subDays(5),
                'items' => [
                    ['product' => $campus, 'size' => '9', 'quantity' => 1, 'price' => 1999.00],
                ],
            ],
            [
                'order_number' => 'ORD123453',
                'user' => $customers[3] ?? $demoCustomer,
                'shipping_name' => 'Sneha Patel',
                'subtotal' => 2999.00,
                'total_amount' => 2999.00,
                'payment_status' => Order::PAYMENT_PAID,
                'order_status' => Order::STATUS_SHIPPED,
                'placed_at' => now()->subDays(6),
                'items' => [
                    ['product' => $nike, 'size' => '7', 'quantity' => 1, 'price' => 2999.00],
                ],
            ],
            [
                'order_number' => 'ORD123452',
                'user' => $customers[4] ?? $demoCustomer,
                'shipping_name' => 'Amit Kumar',
                'subtotal' => 2199.00,
                'total_amount' => 2199.00,
                'payment_status' => Order::PAYMENT_PAID,
                'order_status' => Order::STATUS_DELIVERED,
                'placed_at' => now()->subDays(8),
                'items' => [
                    ['product' => $redTape, 'size' => '8', 'quantity' => 1, 'price' => 2199.00],
                ],
            ],
        ];

        foreach ($sampleOrders as $ordData) {
            /** @var User $orderUser */
            $orderUser = $ordData['user'];

            $order = Order::updateOrCreate(
                ['order_number' => $ordData['order_number']],
                [
                    'user_id' => $orderUser->id,
                    'subtotal' => $ordData['subtotal'],
                    'discount' => 0.00,
                    'shipping_amount' => 0.00,
                    'total_amount' => $ordData['total_amount'],
                    'currency' => 'INR',
                    'payment_status' => $ordData['payment_status'],
                    'order_status' => $ordData['order_status'],
                    'shipping_name' => $ordData['shipping_name'],
                    'shipping_phone' => $orderUser->phone ?? '9876543210',
                    'shipping_address' => '123 Main Street',
                    'shipping_city' => 'Mumbai',
                    'shipping_state' => 'Maharashtra',
                    'shipping_country' => 'India',
                    'shipping_pincode' => '400001',
                    'placed_at' => $ordData['placed_at'],
                ]
            );

            $order->items()->delete();

            foreach ($ordData['items'] as $itemData) {
                /** @var Product $itemProduct */
                $itemProduct = $itemData['product'];
                $sizeObj = $sizes[$itemData['size']];
                $variant = ProductVariant::query()
                    ->where('product_id', $itemProduct->id)
                    ->where('size_id', $sizeObj->id)
                    ->first();

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $itemProduct->id,
                    'product_variant_id' => $variant?->id,
                    'product_name' => $itemProduct->name,
                    'sku' => $variant?->sku ?? $itemProduct->sku,
                    'size' => $itemData['size'],
                    'quantity' => $itemData['quantity'],
                    'price' => $itemData['price'],
                    'subtotal' => $itemData['price'] * $itemData['quantity'],
                ]);
            }

            Payment::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'user_id' => $orderUser->id,
                    'payment_method' => 'razorpay',
                    'transaction_id' => 'pay_'.strtolower($ordData['order_number']),
                    'razorpay_order_id' => 'order_'.strtolower($ordData['order_number']),
                    'razorpay_payment_id' => 'pay_'.strtolower($ordData['order_number']),
                    'razorpay_signature' => hash('sha256', $ordData['order_number']),
                    'amount' => $ordData['total_amount'],
                    'currency' => 'INR',
                    'status' => $ordData['payment_status'],
                    'gateway_response' => ['seeded' => true, 'order_number' => $ordData['order_number']],
                    'paid_at' => $ordData['placed_at'],
                ]
            );
        }

        // 6. Seed Sample Wishlist Items for Demo Customer
        Wishlist::updateOrCreate([
            'user_id' => $demoCustomer->id,
            'product_id' => $nike->id,
        ]);

        Wishlist::updateOrCreate([
            'user_id' => $demoCustomer->id,
            'product_id' => $adidas->id,
        ]);
    }
}
