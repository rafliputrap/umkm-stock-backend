<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class StockAlertController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::with('category')
            ->whereColumn('stock', '<=', 'min_stock')
            ->when($request->query('search'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->orderBy('stock')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'message' => 'Data stok menipis berhasil diambil.',
            'data' => $products,
        ]);
    }
}
