<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Support\Qris;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Pembayaran & invoice.
 * Admin melihat/verifikasi semua transaksi; member hanya miliknya sendiri.
 */
class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $payments = Payment::with(['user', 'membership.package'])
            ->when(!$user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($user->isAdmin() && $request->search, function ($q, $search) {
                $q->where(function ($w) use ($search) {
                    $w->where('invoice_number', 'like', "%{$search}%")
                      ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('payments.index', [
            'payments' => $payments,
            'statuses' => Payment::STATUSES,
        ]);
    }

    public function show(Request $request, Payment $payment)
    {
        $this->authorizeAccess($request, $payment);

        return view('payments.show', [
            'payment' => $payment->load(['user', 'membership.package', 'verifier']),
            'methods' => Payment::METHODS,
            // QRIS dinamis (nominal sudah terisi) — hanya untuk transaksi yang masih terbuka
            'qrisPayload' => $payment->isOpen() ? Qris::dynamic((int) $payment->amount) : null,
            'qrisDemo' => Qris::isDemo(),
        ]);
    }

    /** Member (atau admin) mengunggah bukti transfer. */
    public function uploadProof(Request $request, Payment $payment)
    {
        $this->authorizeAccess($request, $payment);

        if (!$payment->isOpen()) {
            return back()->with('error', 'Transaksi ini sudah tidak bisa diubah.');
        }

        $data = $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:3072'],
            'method' => ['nullable', 'in:transfer,qris'],
        ], [
            'proof.required' => 'Pilih file bukti pembayaran dulu.',
            'proof.uploaded' => 'Bukti gagal diunggah. Ukuran maksimal 3 MB (cek juga batas upload_max_filesize di php.ini).',
            'proof.max' => 'Ukuran bukti maksimal 3 MB.',
            'proof.mimes' => 'Format bukti harus JPG, PNG, WEBP, atau PDF.',
        ]);

        if ($payment->proof_path) {
            Storage::disk('public')->delete($payment->proof_path);
        }

        $payment->update([
            'proof_path' => $request->file('proof')->store('payment-proofs', 'public'),
            'method' => $data['method'] ?? $payment->method,
            'status' => 'pending',   // kalau sebelumnya ditolak, kembali menunggu verifikasi
            'note' => null,
        ]);

        return back()->with('success', 'Bukti pembayaran terkirim. Menunggu verifikasi admin.');
    }

    /** Hapus bukti transfer yang salah (hanya jika belum lunas). */
    public function destroyProof(Request $request, Payment $payment)
    {
        $this->authorizeAccess($request, $payment);

        if (!$payment->isOpen() || !$payment->proof_path) {
            return back()->with('error', 'Bukti pembayaran tidak dapat dihapus.');
        }

        Storage::disk('public')->delete($payment->proof_path);
        $payment->update(['proof_path' => null]);

        return back()->with('success', 'Bukti pembayaran dihapus. Silakan unggah yang benar.');
    }

    /** Admin: verifikasi -> lunas / ditolak. Lunas = membership langsung aktif. */
    public function verify(Request $request, Payment $payment)
    {
        $data = $request->validate([
            'status' => ['required', 'in:paid,rejected'],
            'note' => ['nullable', 'string', 'max:255', 'required_if:status,rejected'],
        ]);

        if (!$payment->isOpen()) {
            return back()->with('error', 'Transaksi ini sudah final.');
        }

        if ($data['status'] === 'paid') {
            if ($payment->method !== 'cash' && !$payment->proof_path) {
                return back()->with('error', 'Belum ada bukti pembayaran. Minta member mengunggah dulu (atau ubah metode ke Tunai).');
            }

            $payment->update([
                'status' => 'paid',
                'paid_at' => now(),
                'verified_by' => $request->user()->id,
                'note' => null,
            ]);

            if ($payment->membership->status === 'pending') {
                $payment->membership->activate();
            }

            return back()->with('success', 'Pembayaran lunas. Keanggotaan member sudah aktif.');
        }

        $payment->update([
            'status' => 'rejected',
            'note' => $data['note'],
            'verified_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Pembayaran ditolak.');
    }

    public function updateMethod(Request $request, Payment $payment)
    {
        $data = $request->validate([
            'method' => ['required', 'in:' . implode(',', array_keys(Payment::METHODS))],
        ]);

        if ($payment->status === 'cancelled') {
            return back()->with('error', 'Transaksi dibatalkan, metode tidak bisa diubah.');
        }

        $payment->update($data);

        return back()->with('success', 'Metode pembayaran diperbarui.');
    }

    /** Admin: batalkan transaksi tidak valid (membership yang masih pending ikut dibatalkan). */
    public function cancel(Payment $payment)
    {
        if (!$payment->isOpen()) {
            return back()->with('error', 'Hanya transaksi yang belum lunas yang bisa dibatalkan.');
        }

        $payment->update(['status' => 'cancelled']);

        if ($payment->membership->status === 'pending') {
            $payment->membership->update(['status' => 'cancelled']);
        }

        return back()->with('success', 'Transaksi dibatalkan.');
    }

    public function invoice(Request $request, Payment $payment)
    {
        $this->authorizeAccess($request, $payment);

        return view('payments.invoice', [
            'payment' => $payment->load(['user', 'membership.package']),
        ]);
    }

    private function authorizeAccess(Request $request, Payment $payment): void
    {
        $user = $request->user();

        abort_unless($user->isAdmin() || $payment->user_id === $user->id, 403, 'Anda tidak memiliki akses ke transaksi ini.');
    }
}
