{{-- Dipakai create & edit. Variabel: $user (opsional), $roles, $statuses --}}
@php $isEdit = isset($user); @endphp

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">Nama</label>
        <input type="text" name="name" value="{{ old('name', $user->name ?? '') }}"
               class="form-control @error('name') is-invalid @enderror" required>
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label">Email</label>
        <input type="email" name="email" value="{{ old('email', $user->email ?? '') }}"
               class="form-control @error('email') is-invalid @enderror" required>
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label">No. Telepon</label>
        <input type="text" name="phone" value="{{ old('phone', $user->phone ?? '') }}"
               class="form-control @error('phone') is-invalid @enderror">
        @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-3 mb-3">
        <label class="form-label">Role</label>
        <select name="role" class="form-select @error('role') is-invalid @enderror" required>
            @foreach($roles as $role)
                <option value="{{ $role }}" @selected(old('role', $user->role ?? 'member') === $role)>
                    {{ ucfirst($role) }}
                </option>
            @endforeach
        </select>
        @error('role') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-3 mb-3">
        <label class="form-label">Status</label>
        <select name="status" class="form-select @error('status') is-invalid @enderror" required>
            @foreach($statuses as $status)
                <option value="{{ $status }}" @selected(old('status', $user->status ?? 'active') === $status)>
                    {{ ucfirst($status) }}
                </option>
            @endforeach
        </select>
        @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 mb-3">
        <label class="form-label">Alamat</label>
        <textarea name="address" rows="2"
                  class="form-control @error('address') is-invalid @enderror">{{ old('address', $user->address ?? '') }}</textarea>
        @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label">Password {{ $isEdit ? '(kosongkan jika tidak diubah)' : '' }}</label>
        <input type="password" name="password" autocomplete="new-password"
               class="form-control @error('password') is-invalid @enderror" {{ $isEdit ? '' : 'required' }}>
        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label">Konfirmasi Password</label>
        <input type="password" name="password_confirmation" autocomplete="new-password" class="form-control">
    </div>

    <div class="col-12 mb-3">
        <label class="form-label">Foto Profil</label>
        @if($isEdit && $user->profile_photo_path)
            <div class="mb-2"><img src="{{ $user->profile_photo_url }}" class="rounded-circle"
                 style="width:64px;height:64px;object-fit:cover;"></div>
        @endif
        <input type="file" name="photo" accept="image/*"
               class="form-control @error('photo') is-invalid @enderror">
        <div class="form-text">JPG/PNG/WEBP, maks. 2 MB.</div>
        @error('photo') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
