<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TagController extends Controller
{
    public function index()
    {
        $tags = Tag::latest()->get();
        return view('admin.tags.index', compact('tags'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:tags,name',
            'color' => 'nullable|string|max:30',
            'icon' => 'nullable|string|max:50',
        ]);

        Tag::create([
            'name' => trim($validated['name']),
            'slug' => Str::slug($validated['name']),
            'color' => $validated['color'] ?? '#88393e',
            'icon' => $validated['icon'] ?? 'label',
        ]);

        return redirect()->route('admin.tags.index')->with('success', 'Tag buket berhasil ditambahkan!');
    }

    public function update(Request $request, Tag $tag)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:tags,name,' . $tag->id,
            'color' => 'nullable|string|max:30',
            'icon' => 'nullable|string|max:50',
        ]);

        $tag->update([
            'name' => trim($validated['name']),
            'slug' => Str::slug($validated['name']),
            'color' => $validated['color'] ?? $tag->color,
            'icon' => $validated['icon'] ?? $tag->icon,
        ]);

        return redirect()->route('admin.tags.index')->with('success', 'Tag buket berhasil diperbarui!');
    }

    public function destroy(Tag $tag)
    {
        $tag->delete();
        return redirect()->route('admin.tags.index')->with('success', 'Tag buket berhasil dihapus!');
    }
}
