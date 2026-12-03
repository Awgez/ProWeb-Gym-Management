<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MembershipPackage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Paket membership (khusus Admin): bulanan / 3 bulan / tahunan.
 */
class PackageController extends Controller
{
    public function index()
    {
        $packages = MembershipPackage::withCount('memberships')
            ->orderBy('duration_months')
            ->orderBy('price')
            ->get();

        return view('admin.packages.index', compact('packages'));
    }

    public function create()
    {
        return view('admin.packages.create');
    }

    public function store(Request $request)
    {
        MembershipPackage::create($this->validated($request));

        return redirect()->route('packages.index')->with('success', 'Paket berhasil dibuat.');
    }

    public function edit(MembershipPackage $package)
    {
        return view('admin.packages.edit', compact('package'));
    }

    public function update(Request $request, MembershipPackage $package)
    {
        $package->update($this->validated($request));

        return redirect()->route('packages.index')->with('success', 'Paket berhasil diperbarui.');
    }

    /**
     * Hapus paket yang tidak ditawarkan lagi (soft delete, riwayat tetap aman).
     * Ditolak jika masih ada keanggotaan berjalan yang memakainya.
     */
    public function destroy(MembershipPackage $package)
    {
        $running = $package->memberships()
            ->where(function ($q) {
                $q->whereIn('status', ['pending', 'frozen'])
                  ->orWhere(fn ($a) => $a->where('status', 'active')->whereDate('end_date', '>=', today()));
            })
            ->count();

        if ($running > 0) {
            return back()->with('error',
                "Paket masih dipakai {$running} keanggotaan berjalan. Hilangkan centang \"Ditawarkan\" agar tidak tampil di katalog.");
        }

        $package->delete();

        return redirect()->route('packages.index')->with('success', 'Paket dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'duration_months' => ['required', Rule::in([1, 3, 12])],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'facilities' => ['nullable', 'string', 'max:2000'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
