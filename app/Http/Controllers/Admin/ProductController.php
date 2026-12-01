<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $categoryId = $request->query('category_id');
        $search = $request->query('cari');

        $query = Product::with('category')->latest();

        if ($categoryId && $categoryId !== 'semua') {
            $query->where('category_id', $categoryId);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('tags', 'like', "%{$search}%")
                  ->orWhereHas('category', function ($catQ) use ($search) {
                      $catQ->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $products = $query->paginate(12);
        $categories = Category::where('is_active', true)->orderBy('display_order')->get();

        $editProduct = null;
        if ($request->has('edit')) {
            $editProduct = Product::find($request->query('edit'));
        }
        $autoCreate = $request->query('action') === 'create';

        return view('admin.products.index', compact('products', 'categories', 'categoryId', 'search', 'editProduct', 'autoCreate'));
    }

    public function create()
    {
        $categories = Category::where('is_active', true)->orderBy('display_order')->get();
        $products = Product::with('category')->latest()->paginate(12);
        $categoryId = null;
        $search = null;
        $editProduct = null;
        $autoCreate = true;
        return view('admin.products.index', compact('products', 'categories', 'categoryId', 'search', 'editProduct', 'autoCreate'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'price' => 'required|numeric|min:0',
            'cost_price' => 'nullable|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'status' => 'required|in:tersedia,preorder,habis',
            'estimated_days' => 'required|string',
            'description' => 'nullable|string',
            'tags' => 'nullable|string',
            'image_url' => 'nullable|string',
            'image_file' => 'nullable|image|max:3072',
            'is_featured' => 'boolean',
            'is_ai_recommended' => 'boolean',
            'moments' => 'nullable|array',
            'variation_labels' => 'nullable|array',
            'variation_values' => 'nullable|array',
        ]);

        $slug = Str::slug($validated['name']);
        if (Product::where('slug', $slug)->exists()) {
            $slug .= '-' . time();
        }

        $imagePath = null;
        if ($request->hasFile('image_file')) {
            $uploaded = $request->file('image_file')->store('products', 'public');
            $imagePath = '/storage/' . $uploaded;
        } elseif (!empty($validated['image_url'])) {
            $imagePath = $validated['image_url'];
        }

        if (!$imagePath) {
            $imagePath = '/images/logo.jpg';
        }

        // Build variations JSON
        $variations = [];
        if (!empty($validated['variation_labels'])) {
            foreach ($validated['variation_labels'] as $idx => $label) {
                if (!empty($label) && !empty($validated['variation_values'][$idx])) {
                    $vals = array_map('trim', explode(',', $validated['variation_values'][$idx]));
                    $variations[$label] = $vals;
                }
            }
        }

        $description = $validated['description'] ?? null;
        if (empty($description)) {
            $catName = Category::find($validated['category_id'])?->name;
            $description = app(\App\Services\GroqService::class)->generateProductDescription(
                $validated['name'],
                $catName,
                $validated['tags'] ?? null,
                (int) $validated['price']
            );
        }

        $product = Product::create([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $description,
            'price' => $validated['price'],
            'cost_price' => $validated['cost_price'] ?? null,
            'stock' => $validated['stock'],
            'status' => $validated['status'],
            'estimated_days' => $validated['estimated_days'],
            'image' => $imagePath,
            'tags' => $validated['tags'] ?? null,
            'variations' => $variations,
            'is_featured' => $request->boolean('is_featured'),
            'is_ai_recommended' => $request->boolean('is_ai_recommended', true),
            'recommended_moments' => $request->input('moments', []),
        ]);

        return redirect()->route('admin.products.index')->with('success', "Produk {$product->name} berhasil ditambahkan!");
    }

    public function edit($id)
    {
        $editProduct = Product::findOrFail($id);
        $categories = Category::where('is_active', true)->orderBy('display_order')->get();
        $products = Product::with('category')->latest()->paginate(12);
        $categoryId = null;
        $search = null;
        $autoCreate = false;
        return view('admin.products.index', compact('products', 'categories', 'categoryId', 'search', 'editProduct', 'autoCreate'));
    }

    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'price' => 'required|numeric|min:0',
            'cost_price' => 'nullable|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'status' => 'required|in:tersedia,preorder,habis',
            'estimated_days' => 'required|string',
            'description' => 'nullable|string',
            'tags' => 'nullable|string',
            'image_url' => 'nullable|string',
            'image_file' => 'nullable|image|max:3072',
            'is_featured' => 'boolean',
            'is_ai_recommended' => 'boolean',
            'moments' => 'nullable|array',
            'variation_labels' => 'nullable|array',
            'variation_values' => 'nullable|array',
        ]);

        $imagePath = $product->image;
        if ($request->hasFile('image_file')) {
            $uploaded = $request->file('image_file')->store('products', 'public');
            $imagePath = '/storage/' . $uploaded;
        } elseif (!empty($validated['image_url'])) {
            $imagePath = $validated['image_url'];
        }

        $variations = [];
        if (!empty($validated['variation_labels'])) {
            foreach ($validated['variation_labels'] as $idx => $label) {
                if (!empty($label) && !empty($validated['variation_values'][$idx])) {
                    $vals = array_map('trim', explode(',', $validated['variation_values'][$idx]));
                    $variations[$label] = $vals;
                }
            }
        }

        $description = $validated['description'] ?? null;
        if (empty($description)) {
            $catName = Category::find($validated['category_id'])?->name;
            $description = app(\App\Services\GroqService::class)->generateProductDescription(
                $validated['name'],
                $catName,
                $validated['tags'] ?? null,
                (int) $validated['price']
            );
        }

        $product->update([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'description' => $description,
            'price' => $validated['price'],
            'cost_price' => $validated['cost_price'] ?? null,
            'stock' => $validated['stock'],
            'status' => $validated['status'],
            'estimated_days' => $validated['estimated_days'],
            'image' => $imagePath,
            'tags' => $validated['tags'] ?? null,
            'variations' => $variations,
            'is_featured' => $request->boolean('is_featured'),
            'is_ai_recommended' => $request->boolean('is_ai_recommended', true),
            'recommended_moments' => $request->input('moments', []),
        ]);

        return redirect()->route('admin.products.index')->with('success', "Produk {$product->name} berhasil diperbarui!");
    }

    public function toggleFavorite($id)
    {
        $product = Product::findOrFail($id);
        $product->is_featured = !$product->is_featured;
        $product->save();

        $statusMsg = $product->is_featured ? "dijadikan Produk Favorit etalase" : "dihapus dari daftar Favorit";
        return back()->with('success', "Produk \"{$product->name}\" berhasil {$statusMsg}!");
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        $product->delete();

        return back()->with('success', 'Produk berhasil dihapus dari etalase.');
    }
}
