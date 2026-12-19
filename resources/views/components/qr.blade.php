@props(['text', 'size' => 220])

{{-- Kode QR digambar di browser (qrcode-generator). Teks asli ikut ditampilkan bila script gagal dimuat. --}}
<div class="qr-box" data-qr="{{ $text }}" style="width: {{ $size }}px; height: {{ $size }}px;" role="img" aria-label="Kode QR"></div>

@once
    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.js"></script>
        <script>
            document.querySelectorAll('[data-qr]').forEach(function (el) {
                try {
                    var q = qrcode(0, 'M');
                    q.addData(el.dataset.qr);
                    q.make();
                    el.innerHTML = q.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
                    var svg = el.querySelector('svg');
                    svg.setAttribute('width', '100%');
                    svg.setAttribute('height', '100%');
                } catch (e) {
                    el.style.cssText += ';font:12px monospace;word-break:break-all;overflow:auto';
                    el.textContent = el.dataset.qr;
                }
            });
        </script>
    @endpush
@endonce
