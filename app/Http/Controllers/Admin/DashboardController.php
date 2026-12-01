<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CashTransaction;
use App\Models\Material;
use App\Models\Order;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today('Asia/Jakarta');
        $thisMonth = Carbon::now('Asia/Jakarta')->startOfMonth();

        // Metric 1: Total Pesanan Aktif (menunggu, diproses, siap diambil)
        $activeOrdersCount = Order::whereIn('status', ['menunggu_pembayaran', 'diproses', 'siap_diambil'])->count();

        // Metric 2: Jadwal Penyerahan / Pengambilan Hari Ini
        $todayPickupsCount = Order::whereDate('pickup_or_delivery_date', $today)
            ->whereIn('status', ['diproses', 'siap_diambil'])
            ->count();

        // Metric 3: Stok Kritis / Menipis
        $lowStockMaterials = Material::whereColumn('current_stock', '<=', 'minimum_stock')->get();
        $lowStockCount = $lowStockMaterials->count();

        // Metric 4: Keuangan Bulan Ini
        $monthlyIncome = CashTransaction::where('type', 'in')
            ->where('transaction_date', '>=', $thisMonth)
            ->sum('amount');

        $monthlyExpense = CashTransaction::where('type', 'out')
            ->where('transaction_date', '>=', $thisMonth)
            ->sum('amount');

        $monthlyNetProfit = $monthlyIncome - $monthlyExpense;
        $profitMargin = $monthlyIncome > 0 ? round(($monthlyNetProfit / $monthlyIncome) * 100, 1) : 0;

        // Saldo per Saluran Pembayaran (QRIS, Bank, Kas Tunai)
        $bankIn = CashTransaction::whereIn('payment_channel', ['transfer_bank', 'bca'])->where('type', 'in')->sum('amount');
        $bankOut = CashTransaction::whereIn('payment_channel', ['transfer_bank', 'bca'])->where('type', 'out')->sum('amount');
        $bankBalance = $bankIn - $bankOut;
        $bcaBalance = $bankBalance; // alias

        $qrisIn = CashTransaction::where('payment_channel', 'qris')->where('type', 'in')->sum('amount');
        $qrisOut = CashTransaction::where('payment_channel', 'qris')->where('type', 'out')->sum('amount');
        $qrisBalance = $qrisIn - $qrisOut;

        $cashIn = CashTransaction::where('payment_channel', 'cash')->where('type', 'in')->sum('amount');
        $cashOut = CashTransaction::where('payment_channel', 'cash')->where('type', 'out')->sum('amount');
        $cashBalance = $cashIn - $cashOut;

        // Recent Orders
        $recentOrders = Order::with(['items.product', 'florist'])
            ->latest('order_date')
            ->take(6)
            ->get();

        // Recent Cash Mutations
        $recentTransactions = CashTransaction::latest('transaction_date')
            ->take(5)
            ->get();

        // All products & showcase for dynamic expand & preview
        $allProducts = Product::with('category')->latest()->get();
        $totalProducts = $allProducts->count();
        $showcaseProducts = $allProducts->take(5);

        return view('admin.dashboard', compact(
            'activeOrdersCount',
            'todayPickupsCount',
            'lowStockCount',
            'lowStockMaterials',
            'monthlyIncome',
            'monthlyExpense',
            'monthlyNetProfit',
            'profitMargin',
            'bankBalance',
            'bcaBalance',
            'qrisBalance',
            'cashBalance',
            'recentOrders',
            'recentTransactions',
            'totalProducts',
            'showcaseProducts',
            'allProducts'
        ));
    }
}
