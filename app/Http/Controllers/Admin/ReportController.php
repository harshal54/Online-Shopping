<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * Display the sales and analytics report with date range filters.
     */
    public function index(Request $request): View
    {
        $period = $request->string('period', 'this_month')->value();
        $customStart = $request->string('start_date')->value();
        $customEnd = $request->string('end_date')->value();

        [$startDate, $endDate] = $this->resolveDateRange($period, $customStart, $customEnd);

        $ordersQuery = Order::query()
            ->whereBetween(DB::raw('COALESCE(placed_at, created_at)'), [$startDate, $endDate])
            ->where('order_status', '!=', Order::STATUS_CANCELLED);

        $paidOrdersQuery = (clone $ordersQuery)->where('payment_status', Order::PAYMENT_PAID);

        $totalOrders = (clone $ordersQuery)->count();
        $totalRevenue = (float) (clone $paidOrdersQuery)->sum('total_amount');
        $averageOrderValue = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0.0;

        $totalCustomers = User::query()
            ->where('role', User::ROLE_CUSTOMER)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();

        // Top Products in range
        $topProducts = OrderItem::query()
            ->select(
                'order_items.product_id',
                'order_items.product_name',
                'order_items.sku',
                DB::raw('SUM(order_items.quantity) as units_sold'),
                DB::raw('SUM(order_items.subtotal) as revenue')
            )
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween(DB::raw('COALESCE(orders.placed_at, orders.created_at)'), [$startDate, $endDate])
            ->where('orders.order_status', '!=', Order::STATUS_CANCELLED)
            ->groupBy('order_items.product_id', 'order_items.product_name', 'order_items.sku')
            ->orderByDesc('revenue')
            ->limit(8)
            ->get();

        // Top Categories in range
        $topCategories = OrderItem::query()
            ->select(
                'categories.id',
                'categories.name',
                DB::raw('SUM(order_items.quantity) as units_sold'),
                DB::raw('SUM(order_items.subtotal) as revenue')
            )
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->whereBetween(DB::raw('COALESCE(orders.placed_at, orders.created_at)'), [$startDate, $endDate])
            ->where('orders.order_status', '!=', Order::STATUS_CANCELLED)
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('revenue')
            ->limit(8)
            ->get();

        // Sales by Date in range
        $salesByDate = Order::query()
            ->select(
                DB::raw('DATE(COALESCE(placed_at, created_at)) as sale_date'),
                DB::raw('COUNT(*) as orders_count'),
                DB::raw('SUM(CASE WHEN payment_status = "paid" THEN total_amount ELSE 0 END) as revenue')
            )
            ->whereBetween(DB::raw('COALESCE(placed_at, created_at)'), [$startDate, $endDate])
            ->where('order_status', '!=', Order::STATUS_CANCELLED)
            ->groupBy(DB::raw('DATE(COALESCE(placed_at, created_at))'))
            ->orderByDesc('sale_date')
            ->limit(15)
            ->get();

        // Sales by Month (last 12 months)
        $salesByMonth = collect(range(5, 0))->map(function (int $monthsAgo): array {
            $month = Carbon::now()->startOfMonth()->subMonths($monthsAgo);
            $mStart = $month->copy()->startOfMonth();
            $mEnd = $month->copy()->endOfMonth();

            $mOrders = Order::query()
                ->whereBetween(DB::raw('COALESCE(placed_at, created_at)'), [$mStart, $mEnd])
                ->where('order_status', '!=', Order::STATUS_CANCELLED);

            return [
                'month' => $month->format('F Y'),
                'orders_count' => (clone $mOrders)->count(),
                'revenue' => (float) (clone $mOrders)->where('payment_status', Order::PAYMENT_PAID)->sum('total_amount'),
            ];
        });

        return view('admin.reports.index', [
            'period' => $period,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'metrics' => [
                'total_revenue' => $totalRevenue,
                'total_orders' => $totalOrders,
                'total_customers' => $totalCustomers,
                'average_order_value' => $averageOrderValue,
            ],
            'topProducts' => $topProducts,
            'topCategories' => $topCategories,
            'salesByDate' => $salesByDate,
            'salesByMonth' => $salesByMonth,
        ]);
    }

    /**
     * Resolve the start and end timestamps for the selected report period.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolveDateRange(string $period, string $customStart, string $customEnd): array
    {
        $now = Carbon::now();

        return match ($period) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'yesterday' => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()],
            'this_week' => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
            'this_year' => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            'custom' => [
                $customStart !== '' ? Carbon::parse($customStart)->startOfDay() : $now->copy()->startOfMonth(),
                $customEnd !== '' ? Carbon::parse($customEnd)->endOfDay() : $now->copy()->endOfDay(),
            ],
            default => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
        };
    }
}
