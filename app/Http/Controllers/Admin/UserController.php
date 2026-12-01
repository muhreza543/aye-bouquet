<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class UserController extends Controller
{
    public function index()
    {
        $users = User::latest()->get();
        return view('admin.users.index', compact('users'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:50|regex:/^[a-zA-Z0-9._-]+$/|unique:users,username',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => 'required|in:owner,karyawan,florist,admin',
            'phone' => 'nullable|string|max:30',
            'is_active' => 'nullable|boolean',
        ], [
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik (.), strip (-), dan garis bawah (_).',
            'username.unique' => 'Username ini sudah digunakan, silakan pilih username lain.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        User::create([
            'name' => $validated['name'],
            'username' => strtolower($validated['username']),
            'email' => strtolower($validated['email']),
            'password' => Hash::make($validated['password']),
            'encrypted_password' => Crypt::encryptString($validated['password']),
            'role' => $validated['role'],
            'phone' => $validated['phone'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $roleLabel = $validated['role'] === 'owner' ? 'Owner Toko' : 'Florist';
        return back()->with('success', "Akun {$roleLabel} ({$validated['name']}) berhasil dibuat dan langsung aktif!");
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:50|regex:/^[a-zA-Z0-9._-]+$/|unique:users,username,' . $id,
            'email' => 'required|email|unique:users,email,' . $id,
            'password' => 'nullable|string|min:6',
            'role' => 'required|in:owner,karyawan,florist,admin',
            'phone' => 'nullable|string|max:30',
            'is_active' => 'nullable|boolean',
        ], [
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik (.), strip (-), dan garis bawah (_).',
            'username.unique' => 'Username ini sudah digunakan.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        $user->name = $validated['name'];
        $user->username = strtolower($validated['username']);
        $user->email = strtolower($validated['email']);
        $user->role = $validated['role'];
        $user->phone = $validated['phone'] ?? null;
        if ($request->has('is_active')) {
            $user->is_active = $request->boolean('is_active');
        }

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
            $user->encrypted_password = Crypt::encryptString($validated['password']);
        }

        $user->save();

        return back()->with('success', "Data akun {$user->name} berhasil diperbarui!");
    }

    /**
     * 1-Klik Toggle Status Aktif / Nonaktif
     */
    public function toggleActive($id)
    {
        $user = User::findOrFail($id);

        $user->is_active = !$user->is_active;
        $user->save();

        $msg = $user->is_active
            ? "Akun {$user->name} berhasil DIAKTIFKAN. Akses login dibuka."
            : "Akun {$user->name} berhasil DINONAKTIFKAN. Akses login ditutup.";

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'is_active' => $user->is_active,
                'message' => $msg,
            ]);
        }

        return back()->with('success', $msg);
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        }

        $user->delete();
        return back()->with('success', 'Akun pengguna berhasil dihapus.');
    }

    /**
     * Buka Intip Kata Sandi Karyawan dengan PIN Keamanan Owner (6-Digit)
     */
    public function revealPassword(Request $request, $id)
    {
        $owner = auth()->user();
        if (!$owner || $owner->role !== 'owner') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Owner Toko yang memiliki hak akses melihat kata sandi.',
            ], 403);
        }

        $request->validate([
            'pin' => 'required|digits:6',
        ], [
            'pin.required' => 'Masukkan 6 digit PIN keamanan Owner.',
            'pin.digits' => 'PIN keamanan harus terdiri dari 6 digit angka.',
        ]);

        $pin = $request->input('pin');
        $throttleKey = 'owner-pin-reveal|' . $owner->id;

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return response()->json([
                'success' => false,
                'message' => 'Terlalu banyak percobaan PIN salah. Harap tunggu ' . $seconds . ' detik demi keamanan toko.',
            ], 429);
        }

        $isPinValid = $owner->security_pin 
            ? Hash::check($pin, $owner->security_pin)
            : ($pin === '123456');

        if (!$isPinValid) {
            RateLimiter::hit($throttleKey, 300);
            $remaining = RateLimiter::remaining($throttleKey, 5);
            return response()->json([
                'success' => false,
                'message' => 'PIN Keamanan Owner salah! Akses ditolak. (Sisa percobaan: ' . $remaining . 'x)',
            ], 422);
        }

        RateLimiter::clear($throttleKey);

        $user = User::findOrFail($id);

        if (empty($user->encrypted_password)) {
            return response()->json([
                'success' => false,
                'message' => 'Akun ini belum memiliki rekaman kata sandi terenkripsi dua arah. Silakan lakukan edit akun untuk memperbarui kata sandinya.',
            ], 404);
        }

        try {
            $plainPassword = Crypt::decryptString($user->encrypted_password);
            return response()->json([
                'success' => true,
                'user_name' => $user->name,
                'username' => $user->username,
                'password' => $plainPassword,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuka dekripsi kata sandi: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Ganti / Tetapkan PIN Keamanan Owner (6-Digit)
     */
    public function updatePin(Request $request)
    {
        $owner = auth()->user();
        if (!$owner || $owner->role !== 'owner') {
            abort(403);
        }

        $hasCustomPin = !empty($owner->security_pin);

        $rules = [
            'new_pin' => 'required|digits:6|confirmed',
        ];

        if ($hasCustomPin) {
            $rules['current_pin'] = 'required|digits:6';
        } else {
            $rules['current_pin'] = 'nullable|digits:6';
        }

        $request->validate($rules, [
            'current_pin.required' => 'PIN saat ini wajib diisi.',
            'current_pin.digits' => 'PIN harus 6 digit angka.',
            'new_pin.required' => 'PIN baru wajib diisi.',
            'new_pin.digits' => 'PIN baru harus 6 digit angka.',
            'new_pin.confirmed' => 'Konfirmasi PIN baru tidak cocok.',
        ]);

        if ($hasCustomPin) {
            if (!Hash::check($request->current_pin, $owner->security_pin)) {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'PIN Keamanan saat ini salah. Masukkan PIN yang sebelumnya telah Anda buat.',
                    ], 422);
                }
                return back()->withErrors(['current_pin' => 'PIN Keamanan saat ini salah.']);
            }
        } else {
            if (!empty($request->current_pin) && $request->current_pin !== '123456') {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'PIN awal salah (masukkan 123456 atau kosongkan untuk langsung membuat PIN baru).',
                    ], 422);
                }
                return back()->withErrors(['current_pin' => 'PIN awal salah.']);
            }
        }

        $owner->security_pin = Hash::make($request->new_pin);
        $owner->save();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'has_custom_pin' => true,
                'message' => 'PIN Keamanan Owner berhasil diperbarui!',
            ]);
        }

        return back()->with('success', 'PIN Keamanan Owner (6 digit) berhasil diperbarui!');
    }
}
