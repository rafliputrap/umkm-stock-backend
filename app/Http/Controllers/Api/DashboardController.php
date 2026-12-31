<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use App\Models\Supplier;
use App\Models\InventoryTransaction;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // Total data master
        $totalProducts = Product::count();
        $totalCategories = Category::count();
        $totalSuppliers = Supplier::count();

        // Total stok seluruh produk
        $totalStock = Product::sum('stock');

        // Estimasi nilai persediaan berdasarkan harga beli
        $totalStockValue = Product::selectRaw(
            'COALESCE(SUM(stock * purchase_price), 0) as total'
        )->value('total');

        // Produk dengan stok menipis
        $lowStockProducts = Product::with('category')
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->limit(5)
            ->get();

        // Transaksi hari ini
        $today = now()->toDateString();

        $todayTransactions = InventoryTransaction::whereDate(
            'transaction_date',
            $today
        );

        $totalTransactionsToday = (clone $todayTransactions)->count();

        $totalStockInToday = DB::table('inventory_transaction_items')
            ->join(
                'inventory_transactions',
                'inventory_transaction_items.transaction_id',
                '=',
                'inventory_transactions.id'
            )
            ->where('inventory_transactions.type', 'IN')
            ->whereDate('inventory_transactions.transaction_date', $today)
            ->sum('inventory_transaction_items.quantity');

        $totalStockOutToday = DB::table('inventory_transaction_items')
            ->join(
                'inventory_transactions',
                'inventory_transaction_items.transaction_id',
                '=',
                'inventory_transactions.id'
            )
            ->where('inventory_transactions.type', 'OUT')
            ->whereDate('inventory_transactions.transaction_date', $today)
            ->sum('inventory_transaction_items.quantity');

        // Riwayat transaksi terbaru
        $recentTransactions = InventoryTransaction::with([
            'user',
            'supplier',
            'items.product'
        ])
            ->latest('transaction_date')
            ->limit(5)
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Data dashboard berhasil diambil.',

            'data' => [
                'summary' => [
                    'total_products' => $totalProducts,
                    'total_categories' => $totalCategories,
                    'total_suppliers' => $totalSuppliers,
                    'total_stock' => $totalStock,
                    'total_stock_value' => $totalStockValue,
                ],

                'today' => [
                    'total_transactions' => $totalTransactionsToday,
                    'total_stock_in' => $totalStockInToday,
                    'total_stock_out' => $totalStockOutToday,
                ],

                'low_stock_products' => $lowStockProducts,

                'recent_transactions' => $recentTransactions,
            ],
        ]);
    }
}
