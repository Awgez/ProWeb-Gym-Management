<?php

namespace App\Http\Controllers;

use App\Models\GymClass;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GymClassController extends Controller
{
    // Menampilkan daftar kelas
    public function index(Request $request)
    {
        $classes = GymClass::with('trainer')
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('category', 'like', "%{$search}%");
                });
            })
            ->when($request->category, function ($query, $category) {
                $query->where('category', $category);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $categories = GymClass::select('category')
            ->distinct()
            ->pluck('category');

        return view('classes.index', compact(
            'classes',
            'categories'
        ));
    }

    // Form tambah kelas
    public function create()
    {
        $trainers = User::where('role', 'trainer')
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('classes.create', compact('trainers'));
    }

    // Menyimpan kelas baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'description' => 'nullable|string',
            'trainer_id' => 'nullable|exists:users,id',
            'start_at' => 'required|date',
            'end_at' => 'required|date|after:start_at',
            'quota' => 'required|integer|min:1',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if (!empty($validated['trainer_id'])) {
            $trainer = User::where('id', $validated['trainer_id'])
                ->where('role', 'trainer')
                ->where('status', 'active')
                ->exists();

            if (!$trainer) {
                return back()->withErrors([
                    'trainer_id' => 'Trainer tidak valid atau tidak aktif.'
                ])->withInput();
            }
        }

        if ($request->hasFile('photo')) {
            $validated['photo'] = $request->file('photo')
                ->store('classes', 'public');
        }

        GymClass::create($validated);

        return redirect()->route('classes.index')
            ->with('success', 'Kelas berhasil ditambahkan.');
    }

    // Form edit kelas
   public function edit(GymClass $class)
{
    $trainers = User::where('role', 'trainer')
        ->where('status', 'active')
        ->orderBy('name')
        ->get();

    return view('classes.edit', [
        'gymClass' => $class,
        'trainers' => $trainers
    ]);
}

    // Memperbarui kelas
    
public function update(Request $request, GymClass $class)
{
    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'category' => 'required|string|max:100',
        'description' => 'nullable|string',
        'trainer_id' => 'nullable|exists:users,id',
        'start_at' => 'required|date',
        'end_at' => 'required|date|after:start_at',
        'quota' => 'required|integer|min:1',
        'status' => 'required|in:open,closed',
        'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
    ]);

    if (!empty($validated['trainer_id'])) {
        $trainer = User::where('id', $validated['trainer_id'])
            ->where('role', 'trainer')
            ->where('status', 'active')
            ->exists();

        if (!$trainer) {
            return back()->withErrors([
                'trainer_id' => 'Trainer tidak valid atau tidak aktif.'
            ])->withInput();
        }
    }

    if ($request->hasFile('photo')) {
        if ($class->photo) {
            Storage::disk('public')->delete($class->photo);
        }

        $validated['photo'] = $request->file('photo')
            ->store('classes', 'public');
    }

    $class->update($validated);

    return redirect()->route('classes.index')
        ->with('success', 'Kelas berhasil diperbarui.');
}

    // Menghapus kelas
    
public function destroy(GymClass $class)
{
    // Cek apakah kelas memiliki riwayat booking
    if ($class->bookings()->exists()) {
        return redirect()->route('classes.index')
            ->with('error', 'Kelas tidak dapat dihapus karena sudah memiliki riwayat booking.');
    }

    // Hapus foto kelas jika tersedia
    if ($class->photo) {
        Storage::disk('public')->delete($class->photo);
    }

    // Hapus data kelas dari database
    $class->delete();

    return redirect()->route('classes.index')
        ->with('success', 'Kelas berhasil dihapus.');
}

}
