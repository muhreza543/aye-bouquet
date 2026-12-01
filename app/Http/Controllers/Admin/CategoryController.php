<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('cari');
        $status = $request->query('status');

        $query = Category::withCount('products')->orderBy('display_order');

        if ($search) {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($status === 'aktif') {
            $query->where('is_active', true);
        } elseif ($status === 'nonaktif') {
            $query->where('is_active', false);
        }

        $categories = $query->get();

        return view('admin.categories.index', compact('categories', 'search', 'status'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'icon' => 'nullable|string',
            'display_order' => 'nullable|integer',
            'is_active' => 'boolean',
        ]);

        $slug = Str::slug($validated['name']);
        if (Category::where('slug', $slug)->exists()) {
            $slug .= '-' . time();
        }

        Category::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'icon' => ($validated['icon'] ?? null) ?: 'local_florist',
            'display_order' => ($validated['display_order'] ?? null) ?: 0,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', "Kategori {$validated['name']} berhasil ditambahkan!");
    }

    public function update(Request $request, $id)
    {
        $category = Category::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'icon' => 'nullable|string',
            'display_order' => 'nullable|integer',
            'is_active' => 'boolean',
        ]);

        $category->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'icon' => ($validated['icon'] ?? null) ?: $category->icon,
            'display_order' => $validated['display_order'] ?? $category->display_order,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "Kategori {$category->name} berhasil diperbarui!");
    }

    public function toggleActive($id)
    {
        $category = Category::findOrFail($id);
        $category->is_active = !$category->is_active;
        $category->save();

        return back()->with('success', "Status kategori {$category->name} telah diubah.");
    }

    public function destroy($id)
    {
        $category = Category::findOrFail($id);
        if ($category->products()->count() > 0) {
            return back()->with('error', "Kategori tidak dapat dihapus karena memiliki {$category->products()->count()} produk terkait.");
        }
        $category->delete();

        return back()->with('success', 'Kategori berhasil dihapus.');
    }
}
