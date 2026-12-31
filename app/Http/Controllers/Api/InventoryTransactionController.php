<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InventoryTransaction;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InventoryTransactionController extends Controller
{
    // Menampilkan riwayat transaksi dengan filter
    public function index(Request $request)
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'type' => ['nullable', 'in:IN,OUT'],
        ]);

        $transactions = InventoryTransaction::with([
            'user',
            'supplier',
            'items.product',
        ])
            ->when($validated['date_from'] ?? null, function ($query, $date) {
                $query->whereDate('transaction_date', '>=', $date);
            })
            ->when($validated['date_to'] ?? null, function ($query, $date) {
                $query->whereDate('transaction_date', '<=', $date);
            })
            ->when($validated['type'] ?? null, function ($query, $type) {
                $query->where('type', $type);
            })
            ->latest('transaction_date')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'message' => 'Riwayat transaksi berhasil diambil.',
            'data' => $transactions,
        ]);
    }

    // Menampilkan detail transaksi
    public function show(string $id)
    {
        $transaction = InventoryTransaction::with([
            'user',
            'supplier',
            'items.product',
        ])->find($id);

        if (!$transaction) {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail transaksi berhasil diambil.',
            'data' => $transaction,
        ]);
    }

    // Membuat transaksi barang masuk atau keluar
    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => ['required', 'in:IN,OUT'],

            'supplier_id' => [
                'nullable',
                'required_if:type,IN',
                'exists:suppliers,id',
            ],

            'transaction_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],

            'items.*.product_id' => [
                'required',
                'integer',
                'distinct',
                'exists:products,id',
            ],

            'items.*.quantity' => [
                'required',
                'integer',
                'min:1',
            ],

            'items.*.unit_cost' => [
                'nullable',
                'required_if:type,IN',
                'numeric',
                'min:0',
            ],
        ]);

        $transaction = DB::transaction(function () use ($validated, $request) {

            $transactionCode = 'TRX-' .
                now()->format('YmdHis') . '-' .
                strtoupper(Str::random(5));

            $transaction = InventoryTransaction::create([
                'user_id' => $request->user()->id,
                'supplier_id' => $validated['supplier_id'] ?? null,
                'transaction_code' => $transactionCode,
                'type' => $validated['type'],
                'transaction_date' => $validated['transaction_date'] ?? now(),
                'description' => $validated['description'] ?? null,
            ]);

            foreach ($validated['items'] as $item) {

                $product = Product::where('id', $item['product_id'])
                    ->lockForUpdate()
                    ->first();

                if (!$product) {
                    throw ValidationException::withMessages([
                        'product_id' => 'Produk tidak ditemukan.',
                    ]);
                }

                $quantity = $item['quantity'];

                if ($validated['type'] === 'IN') {
                    $product->stock += $quantity;
                }

                if ($validated['type'] === 'OUT') {
                    if ($product->stock < $quantity) {
                        throw ValidationException::withMessages([
                            'stock' => 'Stok produk ' .
                                $product->name .
                                ' tidak mencukupi. Stok tersedia: ' .
                                $product->stock,
                        ]);
                    }

                    $product->stock -= $quantity;
                }

                $product->save();

                $transaction->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_cost' => $item['unit_cost'] ?? null,
                ]);
            }

            return $transaction;
        });

        return response()->json([
            'success' => true,
            'message' => $validated['type'] === 'IN'
                ? 'Transaksi barang masuk berhasil.'
                : 'Transaksi barang keluar berhasil.',
            'data' => $transaction->load([
                'user',
                'supplier',
                'items.product',
            ]),
        ], 201);
    }

    // Laporan inventory berdasarkan periode
    public function report(Request $request)
    {
        $validated = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'type' => ['nullable', 'in:IN,OUT'],
        ]);

        // Query dasar untuk periode laporan
        $baseQuery = InventoryTransaction::query()
            ->when($validated['date_from'] ?? null, function ($query, $date) {
                $query->whereDate('transaction_date', '>=', $date);
            })
            ->when($validated['date_to'] ?? null, function ($query, $date) {
                $query->whereDate('transaction_date', '<=', $date);
            });

        // Ringkasan transaksi masuk dan keluar
        $summary = DB::table('inventory_transactions as t')
            ->leftJoin(
                'inventory_transaction_items as i',
                'i.transaction_id',
                '=',
                't.id'
            )
            ->when($validated['date_from'] ?? null, function ($query, $date) {
                $query->whereDate('t.transaction_date', '>=', $date);
            })
            ->when($validated['date_to'] ?? null, function ($query, $date) {
                $query->whereDate('t.transaction_date', '<=', $date);
            })
            ->selectRaw("
                COUNT(DISTINCT CASE WHEN t.type = 'IN' THEN t.id END) as total_transactions_in,
                COUNT(DISTINCT CASE WHEN t.type = 'OUT' THEN t.id END) as total_transactions_out,
                COALESCE(SUM(CASE WHEN t.type = 'IN' THEN i.quantity ELSE 0 END), 0) as total_quantity_in,
                COALESCE(SUM(CASE WHEN t.type = 'OUT' THEN i.quantity ELSE 0 END), 0) as total_quantity_out
            ")
            ->first();

        // Daftar transaksi sesuai filter
        $transactions = (clone $baseQuery)
            ->with([
                'user',
                'supplier',
                'items.product',
            ])
            ->when($validated['type'] ?? null, function ($query, $type) {
                $query->where('type', $type);
            })
            ->latest('transaction_date')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'message' => 'Laporan inventory berhasil diambil.',
            'data' => [
                'period' => [
                    'date_from' => $validated['date_from'] ?? null,
                    'date_to' => $validated['date_to'] ?? null,
                ],
                'summary' => $summary,
                'transactions' => $transactions,
            ],
        ]);
    }
}
