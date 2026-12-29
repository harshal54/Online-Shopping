<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the administrator dashboard with KPIs, HTML/SVG charts, best sellers, and recent orders.
     */
    public function index(): View
    {
        $threshold = (int) config('services.shoestore.low_stock_threshold', 3);

        $productsWithStock = Product::query()
            ->withSum('variants', 'quantity')
            ->get();

        $lowStockCount = $productsWithStock->filter(function (Product $product) use ($threshold): bool {
            $stock = (int) ($product->variants_sum_quantity ?? 0);

            return $stock > 0 && $stock <= $threshold;
        })->count();

        $outOfStockCount = $productsWithStock->filter(function (Product $product): bool {
            return (int) ($product->variants_sum_quantity ?? 0) <= 0;
        })->count();

        $totalSales = (float) Order::query()
            ->where('payment_status', Order::PAYMENT_PAID)
            ->where('order_status', '!=', Order::STATUS_CANCELLED)
            ->sum('total_amount');

        $stats = [
            'total_products' => $productsWithStock->count(),
            'total_orders' => Order::count(),
            'total_sales' => $totalSales,
            'total_customers' => User::where('role', User::ROLE_CUSTOMER)->count(),
            'low_stock' => $lowStockCount,
            'out_of_stock' => $outOfStockCount,
            'pending_orders' => Order::whereIn('order_status', [Order::STATUS_PENDING, Order::STATUS_PROCESSING])->count(),
            'completed_orders' => Order::where('order_status', Order::STATUS_DELIVERED)->count(),
        ];

        // Daily Sales for the last 7 days
        $dailySales = collect(range(6, 0))->map(function (int $daysAgo): array {
            $date = Carbon::today()->subDays($daysAgo);
            $dayOrders = Order::query()
                ->whereDate(DB::raw('COALESCE(placed_at, created_at)'), $date->toDateString())
                ->where('order_status', '!=', Order::STATUS_CANCELLED);

            return [
                'label' => $date->format('d M'),
                'orders' => (clone $dayOrders)->count(),
                'revenue' => (float) (clone $dayOrders)->where('payment_status', Order::PAYMENT_PAID)->sum('total_amount'),
            ];
        });

        // Monthly Revenue for the last 6 months
        $monthlySales = collect(range(5, 0))->map(function (int $monthsAgo): array {
            $month = Carbon::now()->startOfMonth()->subMonths($monthsAgo);
            $start = $month->copy()->startOfMonth();
            $end = $month->copy()->endOfMonth();

            $monthOrders = Order::query()
                ->whereBetween(DB::raw('COALESCE(placed_at, created_at)'), [$start, $end])
                ->where('order_status', '!=', Order::STATUS_CANCELLED);

            return [
                'label' => $month->format('M Y'),
                'orders' => (clone $monthOrders)->count(),
                'revenue' => (float) (clone $monthOrders)->where('payment_status', Order::PAYMENT_PAID)->sum('total_amount'),
            ];
        });

        // Best-Selling Products
        $topProducts = OrderItem::query()
            ->select(
                'product_id',
                'product_name',
                DB::raw('SUM(quantity) as units_sold'),
                DB::raw('SUM(subtotal) as total_revenue')
            )
            ->whereHas('order', function ($query): void {
                $query->where('order_status', '!=', Order::STATUS_CANCELLED);
            })
            ->groupBy('product_id', 'product_name')
            ->orderByDesc('units_sold')
            ->limit(5)
            ->get();

        // Recent Orders
        $recentOrders = Order::query()
            ->with('user')
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return view('admin.dashboard.index', [
            'stats' => $stats,
            'dailySales' => $dailySales,
            'monthlySales' => $monthlySales,
            'topProducts' => $topProducts,
            'recentOrders' => $recentOrders,
        ]);
    }
}
