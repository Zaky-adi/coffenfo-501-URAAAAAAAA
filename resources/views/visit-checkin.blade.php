@extends('layouts.app')

@section('title', 'Konfirmasi Kunjungan')

@section('content')
<main style="max-width:520px;margin:48px auto;padding:28px;border:1px solid #eae2d3;border-radius:16px;background:#fff;text-align:center">
    <h1 style="font-size:22px;color:#3b2620">Konfirmasi kunjungan</h1>
    <p style="margin:12px 0 24px;color:#705b4d">Catat kunjunganmu ke <strong>{{ $cafe->name }}</strong> agar kamu dapat menulis review setelah berkunjung.</p>
    @auth
        <form method="post" action="{{ route('visit.check-in', $token) }}">
            @csrf
            <button type="submit" style="padding:12px 20px;border:0;border-radius:9px;background:#3b2620;color:#fff;font-weight:700;cursor:pointer">Saya sedang berkunjung</button>
        </form>
    @else
        <a href="{{ route('login', ['visit' => $token]) }}" style="display:inline-block;padding:12px 20px;border-radius:9px;background:#3b2620;color:#fff;font-weight:700;text-decoration:none">Masuk untuk konfirmasi kunjungan</a>
    @endauth
</main>
@endsection
