<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $payment->invoice_number }}</title>
    <link rel="stylesheet" href="{{ asset('css/gym.css') }}">
    <style>
        body { background: #e9e9e6; margin: 0; font-family: "Barlow", Arial, sans-serif; color: #1c1d1f; }
        .sheet { max-width: 720px; margin: 24px auto; background: #fff; padding: 40px 44px; border: 1px solid #d9d9d5; }
        .top { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #18191b; padding-bottom: 18px; }
        .brand { font-family: "Barlow Condensed", Arial, sans-serif; font-weight: 700; font-size: 28px; letter-spacing: .08em; text-transform: uppercase; }
        .brand i { color: #00873f; font-style: normal; }
        .inv { text-align: right; }
        .inv h1 { font-family: "Barlow Condensed", Arial, sans-serif; margin: 0; font-size: 30px; letter-spacing: .06em; text-transform: uppercase; }
        .meta { display: flex; justify-content: space-between; margin: 24px 0; font-size: 14px; line-height: 1.6; }
        .meta small { color: #6c6f74; text-transform: uppercase; letter-spacing: .08em; font-size: 11px; display: block; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th { text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: .08em; color: #6c6f74; border-bottom: 1px solid #d9d9d5; padding: 8px 0; }
        td { padding: 12px 0; border-bottom: 1px solid #ececea; }
        .r { text-align: right; }
        .total td { font-weight: 700; font-size: 16px; border-bottom: 0; padding-top: 16px; }
        .stamp { display: inline-block; border: 2px solid; padding: 2px 12px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; font-size: 13px; transform: rotate(-4deg); }
        .stamp.paid { color: #2f7d4f; } .stamp.unpaid { color: #b3261e; }
        .actions { max-width: 720px; margin: 16px auto 0; text-align: right; }
        .actions button { background: #00e676; color: #04110a; border: 0; border-radius: 4px; padding: 8px 18px; font: inherit; font-weight: 600; cursor: pointer; }
        .actions button:hover { background: #5dffa8; }
        .note { margin-top: 32px; padding-top: 14px; border-top: 1px solid #ececea; font-size: 12px; color: #6c6f74; }
        @media print { body { background: #fff; } .sheet { border: 0; margin: 0; max-width: none; } .actions { display: none; } }
    </style>
</head>
<body>
    <div class="actions">
        <button onclick="window.print()">Cetak</button>
    </div>

    <div class="sheet">
        <div class="top">
            <div class="brand">Gym<i>.</i></div>
            <div class="inv">
                <h1>Invoice</h1>
                <div>{{ $payment->invoice_number }}</div>
            </div>
        </div>

        <div class="meta">
            <div>
                <small>Ditagihkan kepada</small>
                <strong>{{ $payment->user->name }}</strong><br>
                {{ $payment->user->email }}
            </div>
            <div class="r">
                <small>Tanggal</small>
                {{ $payment->created_at->translatedFormat('d F Y') }}<br>
                <small style="margin-top:8px">Status</small>
                @if($payment->status === 'paid')
                    <span class="stamp paid">Lunas</span>
                @else
                    <span class="stamp unpaid">{{ $payment->status === 'cancelled' ? 'Dibatalkan' : 'Belum lunas' }}</span>
                @endif
            </div>
        </div>

        <table>
            <thead><tr><th>Deskripsi</th><th>Durasi</th><th class="r">Jumlah</th></tr></thead>
            <tbody>
                <tr>
                    <td>Membership {{ $payment->membership->package->name }}</td>
                    <td>{{ $payment->membership->package->duration_label }}</td>
                    <td class="r">@rupiah($payment->amount)</td>
                </tr>
                <tr class="total"><td colspan="2" class="r">Total</td><td class="r">@rupiah($payment->amount)</td></tr>
            </tbody>
        </table>

        <div class="note">
            Metode: {{ $payment->method_label }}
            @if($payment->paid_at) · Dibayar {{ $payment->paid_at->translatedFormat('d F Y') }} @endif
            @if($payment->membership->start_date)
                <br>Masa aktif: {{ $payment->membership->start_date->translatedFormat('d M Y') }} – {{ $payment->membership->end_date->translatedFormat('d M Y') }}
            @endif
        </div>
    </div>
</body>
</html>
