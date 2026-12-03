@php $p = $package ?? null; @endphp
<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">Nama paket</label>
        <input type="text" name="name" value="{{ old('name', $p->name ?? '') }}"
               class="form-control @error('name') is-invalid @enderror" placeholder="mis. Gold Bulanan" required>
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-3 mb-3">
        <label class="form-label">Durasi</label>
        <select name="duration_months" class="form-select @error('duration_months') is-invalid @enderror" required>
            @foreach([1 => 'Bulanan (1 bulan)', 3 => '3 Bulan', 12 => 'Tahunan (12 bulan)'] as $v => $label)
                <option value="{{ $v }}" @selected((int) old('duration_months', $p->duration_months ?? 1) === $v)>{{ $label }}</option>
            @endforeach
        </select>
        @error('duration_months') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-3 mb-3">
        <label class="form-label">Harga (Rp)</label>
        <input type="number" name="price" min="0" step="1000" value="{{ old('price', $p->price ?? '') }}"
               class="form-control @error('price') is-invalid @enderror" required>
        @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 mb-3">
        <label class="form-label">Fasilitas (satu per baris)</label>
        <textarea name="facilities" rows="5" class="form-control @error('facilities') is-invalid @enderror"
                  placeholder="Akses area gym&#10;Locker&#10;Kelas grup">{{ old('facilities', $p->facilities ?? '') }}</textarea>
        @error('facilities') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <div class="form-check">
            <input type="checkbox" name="is_active" value="1" id="is_active" class="form-check-input"
                   @checked(old('is_active', $p->is_active ?? true))>
            <label for="is_active" class="form-check-label">Ditawarkan (tampil di katalog member)</label>
        </div>
    </div>
</div>
