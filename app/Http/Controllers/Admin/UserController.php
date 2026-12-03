<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Manajemen pengguna (khusus Admin).
 */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::query()
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->role, fn ($q, $role) => $q->where('role', $role))
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => User::ROLES,
            'statuses' => User::STATUSES,
        ]);
    }

    public function create()
    {
        return view('admin.users.create', [
            'roles' => User::ROLES,
            'statuses' => User::STATUSES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'role' => ['required', Rule::in(User::ROLES)],
            'status' => ['required', Rule::in(User::STATUSES)],
            'password' => ['required', 'confirmed', Password::min(8)],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'photo.uploaded' => 'Foto gagal diunggah. Ukuran maksimal 2 MB (cek juga batas upload_max_filesize di php.ini).',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
            'photo.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'photo.image' => 'File harus berupa gambar.',
        ]);

        if ($request->hasFile('photo')) {
            $data['profile_photo_path'] = $request->file('photo')
                ->store('profile-photos', 'public');
        }
        unset($data['photo']);

        User::create($data);

        return redirect()->route('users.index')
            ->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function show(User $user)
    {
        return view('admin.users.show', compact('user'));
    }

    public function edit(User $user)
    {
        return view('admin.users.edit', [
            'user' => $user,
            'roles' => User::ROLES,
            'statuses' => User::STATUSES,
        ]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'role' => ['required', Rule::in(User::ROLES)],
            'status' => ['required', Rule::in(User::STATUSES)],
            'password' => ['nullable', 'confirmed', Password::min(8)],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'photo.uploaded' => 'Foto gagal diunggah. Ukuran maksimal 2 MB (cek juga batas upload_max_filesize di php.ini).',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
            'photo.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'photo.image' => 'File harus berupa gambar.',
        ]);

        // Admin tidak boleh menurunkan role / menonaktifkan akunnya sendiri (anti lockout)
        if ($user->id === $request->user()->id
            && ($data['role'] !== $user->role || $data['status'] !== $user->status)) {
            return back()->withInput()->with('error',
                'Anda tidak dapat mengubah role atau status akun Anda sendiri.');
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        if ($request->hasFile('photo')) {
            if ($user->profile_photo_path) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }
            $data['profile_photo_path'] = $request->file('photo')
                ->store('profile-photos', 'public');
        }
        unset($data['photo']);

        $user->update($data);

        return redirect()->route('users.index')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    /**
     * Aktifkan / nonaktifkan akun.
     */
    public function toggleStatus(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->update(['status' => $user->isActive() ? 'inactive' : 'active']);

        return back()->with('success', $user->isActive()
            ? 'Akun berhasil diaktifkan.'
            : 'Akun berhasil dinonaktifkan.');
    }

    /**
     * Hapus (soft delete) — hanya untuk akun yang sudah nonaktif.
     */
    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($user->isActive()) {
            return back()->with('error', 'Nonaktifkan akun terlebih dahulu sebelum menghapus.');
        }

        $user->delete();

        return redirect()->route('users.index')
            ->with('success', 'Akun berhasil dihapus.');
    }
}
