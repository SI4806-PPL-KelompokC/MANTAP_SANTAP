@extends('layouts.app')
@section('title', 'Masuk')
@section('content')
    <div class="auth-panel mx-auto">
        <div class="auth-intro"><p class="page-eyebrow mb-2">Pangan baik, dampak baik</p><p class="text-secondary mb-0">Masuk dan lanjutkan langkah kecil untuk pangan yang lebih berarti.</p></div>
        <div class="card rounded-4 shadow-sm">
            <div class="card-body p-4 p-md-5">
                <h1 class="h3 fw-semibold mb-4">Masuk ke SANTAP</h1>
                <form method="POST" action="{{ route('login') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                        @error('email')
                            <div id="email-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Kata sandi</label>
                        <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" required autocomplete="current-password" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                        @error('password')
                            <div id="password-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <button class="btn btn-primary w-100" type="submit" dusk="login-submit">Masuk</button>
                </form>
            </div>
        </div>
    </div>
@endsection
