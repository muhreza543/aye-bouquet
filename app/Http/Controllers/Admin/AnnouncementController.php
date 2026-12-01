<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    /**
     * Tampilkan daftar pengumuman toko untuk dikelola
     */
    public function index()
    {
        $announcements = Announcement::orderBy('created_at', 'desc')->get();
        $activeCount = $announcements->where('is_active', true)->count();
        $isHolidayActive = $announcements->where('is_active', true)->where('type', 'libur')->count() > 0;

        return view('admin.announcements.index', compact('announcements', 'activeCount', 'isHolidayActive'));
    }

    /**
     * Simpan pengumuman toko baru
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:150',
            'content' => 'required|string|max:2000',
            'type' => 'required|in:info,promo,libur',
            'is_active' => 'nullable',
        ]);

        $validated['is_active'] = $request->has('is_active') && ($request->input('is_active') == '1' || $request->input('is_active') === true);

        Announcement::create($validated);

        return redirect()->route('admin.announcements.index')
            ->with('success', 'Pengumuman toko berhasil dibuat dan status ' . ($validated['is_active'] ? 'AKTIF (Tampil di Landing Page)' : 'NONAKTIF') . '.');
    }

    /**
     * Update data pengumuman toko
     */
    public function update(Request $request, $id)
    {
        $announcement = Announcement::findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:150',
            'content' => 'required|string|max:2000',
            'type' => 'required|in:info,promo,libur',
            'is_active' => 'nullable',
        ]);

        $validated['is_active'] = $request->has('is_active') && ($request->input('is_active') == '1' || $request->input('is_active') === true);

        $announcement->update($validated);

        return redirect()->route('admin.announcements.index')
            ->with('success', 'Pengumuman toko berhasil diperbarui.');
    }

    /**
     * 1-Click Sakelar ON / OFF (Instant Toggle Status Aktif)
     */
    public function toggleActive($id)
    {
        $announcement = Announcement::findOrFail($id);
        $announcement->is_active = !$announcement->is_active;
        $announcement->save();

        $statusText = $announcement->is_active ? 'DIAKTIFKAN (Sekarang tampil di Landing Page)' : 'DINONAKTIFKAN (Disembunyikan dari Landing Page)';

        return redirect()->route('admin.announcements.index')
            ->with('success', "Pengumuman '{$announcement->title}' berhasil {$statusText}.");
    }

    /**
     * Hapus pengumuman
     */
    public function destroy($id)
    {
        $announcement = Announcement::findOrFail($id);
        $title = $announcement->title;
        $announcement->delete();

        return redirect()->route('admin.announcements.index')
            ->with('success', "Pengumuman '{$title}' berhasil dihapus.");
    }
}
