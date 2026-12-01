<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Promo;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PromoController extends Controller
{
    public function index()
    {
        if (auth()->user()->role !== 'owner') {
            abort(403, 'Akses ditolak: Hanya Owner yang berhak mengakses halaman diskon.');
        }

        $promos = Promo::with(['category', 'product'])->latest()->get();
        $categories = Category::where('is_active', true)->orderBy('display_order')->get();
        $products = Product::where('status', '!=', 'habis')->orderBy('name')->get();

        return view('admin.discounts.index', compact('promos', 'categories', 'products'));
    }

    public function store(Request $request)
    {
        if (auth()->user()->role !== 'owner') {
            abort(403, 'Akses ditolak: Hanya Owner yang berhak menambahkan diskon.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'nullable|exists:categories,id',
            'product_id' => 'nullable|exists:products,id',
            'type' => 'required|in:percent,fixed',
            'amount' => 'required|numeric|min:0',
            'duration_days' => 'required|integer|min:1|max:90',
            'is_active' => 'boolean',
        ]);

        $duration = (int) $validated['duration_days'];
        $startDate = Carbon::today();
        $endDate = Carbon::today()->addDays($duration);

        // Auto-generate unique code for reference
        $prefix = $validated['type'] === 'percent' ? 'FLASH' . (int)$validated['amount'] : 'DISKON';
        $code = $prefix . '-' . strtoupper(substr(uniqid(), -4));

        Promo::create([
            'code' => $code,
            'title' => $validated['title'],
            'category_id' => $validated['category_id'] ?: null,
            'product_id' => $validated['product_id'] ?: null,
            'type' => $validated['type'],
            'amount' => $validated['amount'],
            'duration_days' => $duration,
            'min_purchase' => 0,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'quota' => 999,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', "Diskon {$validated['title']} ({$validated['amount']}" . ($validated['type'] === 'percent' ? '%' : ' Rp') . ") selama {$duration} hari berhasil diterapkan ke produk!");
    }

    public function toggleActive($id)
    {
        if (auth()->user()->role !== 'owner') {
            abort(403, 'Akses ditolak: Hanya Owner yang berhak mengubah status diskon.');
        }

        $promo = Promo::findOrFail($id);
        $promo->is_active = !$promo->is_active;
        $promo->save();

        return back()->with('success', "Status diskon {$promo->title} berhasil diubah.");
    }

    public function destroy($id)
    {
        if (auth()->user()->role !== 'owner') {
            abort(403, 'Akses ditolak: Hanya Owner yang berhak menghapus diskon.');
        }

        $promo = Promo::findOrFail($id);
        $promo->delete();

        return back()->with('success', "Diskon promo berhasil dihapus. Produk kembali ke harga normal.");
    }
}
