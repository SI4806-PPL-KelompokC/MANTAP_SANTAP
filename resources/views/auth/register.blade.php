@extends('layouts.app')
@section('title', 'Daftar')
@section('content')
    <div class="auth-panel mx-auto">
        <div class="auth-intro"><p class="page-eyebrow mb-2">Pangan baik, dampak baik</p><p class="text-secondary mb-0">Satu akun untuk ikut menyelamatkan makanan surplus.</p></div>
        <div class="card rounded-4 shadow-sm">
            <div class="card-body p-4 p-md-5">
                <h1 class="h3 fw-semibold mb-4">Daftar akun SANTAP</h1>
                <form method="POST" action="{{ route('register') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="name">Nama</label>
                        <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="255" autocomplete="name" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                        @error('name')
                            <div id="name-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                        @error('email')
                            <div id="email-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="role">Peran</label>
                        <select class="form-select @error('role') is-invalid @enderror" id="role" name="role" required @error('role') aria-invalid="true" aria-describedby="role-error" @enderror>
                            <option value="">Pilih peran</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role }}" @selected(old('role') === $role)>{{ ucfirst($role) }}</option>
                            @endforeach
                        </select>
                        @error('role')
                            <div id="role-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Kata sandi (minimal 8 karakter)</label>
                        <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" required minlength="8" autocomplete="new-password" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                        @error('password')
                            <div id="password-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password_confirmation">Konfirmasi kata sandi</label>
                        <input class="form-control @error('password_confirmation') is-invalid @enderror" id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" @error('password_confirmation') aria-invalid="true" aria-describedby="password_confirmation-error" @enderror>
                        @error('password_confirmation')
                            <div id="password_confirmation-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <button class="btn btn-primary w-100" type="submit" dusk="register-submit">Daftar</button>
                </form>
            </div>
        </div>
    </div>
@endsection
