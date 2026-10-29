@extends('layouts.auth')
@section('title', 'Masuk')
@section('content')
    <h1>Masuk ke SANTAP</h1>
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <p><label for="email">Email</label><br>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email"></p>
        <p><label for="password">Kata sandi</label><br>
            <input id="password" name="password" type="password" required autocomplete="current-password"></p>
        <button type="submit">Masuk</button>
    </form>
@endsection
