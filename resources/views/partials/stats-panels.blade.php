{{-- Grafik + tabel ringkas. Butuh: $daily, $topPackages, $popularClasses --}}
<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title">Pendapatan per Hari</h3></div>
            <div class="card-body"><div style="height:240px"><canvas id="chartRevenue"></canvas></div></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title">Kunjungan per Hari</h3></div>
            <div class="card-body"><div style="height:240px"><canvas id="chartVisits"></canvas></div></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title">Paket Terlaris</h3></div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>Paket</th><th class="text-end">Terjual</th><th class="text-end">Pendapatan</th></tr></thead>
                    <tbody>
                        @forelse($topPackages as $row)
                            <tr><td>{{ $row['name'] }}</td><td class="text-end">{{ $row['total'] }}</td><td class="text-end">@rupiah($row['revenue'])</td></tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">Belum ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><h3 class="card-title">Kelas Terpopuler</h3></div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>Kelas</th><th class="text-end">Booking</th></tr></thead>
                    <tbody>
                        @forelse($popularClasses as $row)
                            <tr><td>{{ $row['name'] }}</td><td class="text-end">{{ $row['total'] }}</td></tr>
                        @empty
                            <tr><td colspan="2" class="text-center text-muted py-3">Belum ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.js"></script>
<script>
    (function () {
        var rows = @json($daily);
        var labels = rows.map(function (r) { return r.label; });
        Chart.defaults.font.family = 'Barlow, Arial, sans-serif';
        Chart.defaults.color = '#6c6f74';

        var base = {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false }, ticks: { maxTicksLimit: 10 } },
                y: { beginAtZero: true, grid: { color: '#ececea' } }
            }
        };

        new Chart(document.getElementById('chartRevenue'), {
            type: 'bar',
            data: { labels: labels, datasets: [{ data: rows.map(function (r) { return r.revenue; }), backgroundColor: '#e4572e', borderRadius: 2 }] },
            options: Object.assign({}, base, {
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return 'Rp ' + c.parsed.y.toLocaleString('id-ID'); } } } },
                scales: Object.assign({}, base.scales, { y: { beginAtZero: true, grid: { color: '#ececea' }, ticks: { callback: function (v) { return v >= 1000000 ? (v / 1000000) + ' jt' : (v >= 1000 ? (v / 1000) + ' rb' : v); } } } })
            })
        });

        new Chart(document.getElementById('chartVisits'), {
            type: 'line',
            data: { labels: labels, datasets: [{ data: rows.map(function (r) { return r.visits; }), borderColor: '#18191b', backgroundColor: '#18191b', borderWidth: 2, pointRadius: 2, tension: 0.25 }] },
            options: Object.assign({}, base, { scales: Object.assign({}, base.scales, { y: { beginAtZero: true, grid: { color: '#ececea' }, ticks: { precision: 0 } } }) })
        });
    })();
</script>
@endpush
