<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Rating;
use App\Models\RecommendationModel;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $year = (int) now()->year;

        // SQLite tidak punya MONTH(), jadi pakai strftime untuk tes lokal.
        $monthExpr = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%m', order_date) AS INTEGER)"
            : 'MONTH(order_date)';

        $salesByMonth = Order::where('status', 'completed')
            ->whereYear('order_date', $year)
            ->selectRaw("{$monthExpr} as m, SUM(total) as total")
            ->groupBy('m')
            ->pluck('total', 'm')
            ->map(fn ($v) => (float) $v);

        $monthlySales = collect(range(1, 12))->map(fn ($m) => [
            'month' => $m,
            'label' => \Illuminate\Support\Carbon::create()->month($m)->format('M'),
            'total' => $salesByMonth->get($m, 0),
        ]);

        $topProducts = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.status', 'completed')
            ->groupBy('products.id', 'products.name')
            ->selectRaw('products.name, SUM(order_items.quantity) as sold')
            ->orderByDesc('sold')
            ->limit(5)
            ->get();

        $ratingDistribution = Rating::selectRaw('rating, COUNT(*) as total')
            ->groupBy('rating')
            ->orderBy('rating')
            ->pluck('total', 'rating');

        return view('admin.dashboard', [
            'totalProducts' => Product::count(),
            'totalCustomers' => User::where('role', 'customer')->count(),
            'totalOrders' => Order::count(),
            'totalRatings' => Rating::count(),
            'pendingOrders' => Order::where('status', 'pending')->count(),
            'monthlySales' => $monthlySales,
            'year' => $year,
            'topProducts' => $topProducts,
            'ratingDistribution' => $ratingDistribution,
            'recentOrders' => Order::with('user')->latest('order_date')->take(6)->get(),
            'activeModel' => RecommendationModel::activeModel(),
        ]);
    }
}
