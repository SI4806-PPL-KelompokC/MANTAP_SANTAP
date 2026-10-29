@extends('layouts.auth')
@section('title', 'Daftar')
@section('content')
    <h1>Daftar akun SANTAP</h1>
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <p><label for="name">Nama</label><br>
            <input id="name" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name"></p>
        <p><label for="email">Email</label><br>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email"></p>
        <p><label for="role">Peran</label><br>
            <select id="role" name="role" required>
                <option value="">Pilih peran</option>
                @foreach ($roles as $role)
                    <option value="{{ $role }}" @selected(old('role') === $role)>{{ ucfirst($role) }}</option>
                @endforeach
            </select></p>
        <p><label for="password">Kata sandi (minimal 8 karakter)</label><br>
            <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"></p>
        <p><label for="password_confirmation">Konfirmasi kata sandi</label><br>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"></p>
        <button type="submit">Daftar</button>
    </form>
@endsection
