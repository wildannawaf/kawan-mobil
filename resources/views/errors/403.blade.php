@extends('layouts.app')

@section('title', 'Akses ditolak')

@section('content')
<div class="container-page pt-14">
    <x-empty-state title="Anda tidak memiliki akses ke halaman ini">
        <p>Halaman ini hanya tersedia untuk role tertentu. Silakan kembali ke workspace Anda atau halaman utama.</p>
        <x-slot:actions>
            @auth
                <a href="{{ route('dashboard') }}" class="font-ui inline-flex h-11 items-center justify-center rounded-[var(--radius-control)] bg-navy px-4 text-[14px] font-semibold text-white hover:bg-navy-hover">Ke Workspace</a>
            @else
                <a href="{{ route('login') }}" class="font-ui inline-flex h-11 items-center justify-center rounded-[var(--radius-control)] bg-navy px-4 text-[14px] font-semibold text-white hover:bg-navy-hover">Masuk</a>
            @endauth
            <a href="{{ route('home') }}" class="font-ui inline-flex h-11 items-center justify-center rounded-[var(--radius-control)] border border-gray bg-white px-4 text-[14px] font-semibold text-charcoal hover:bg-muted-bg">Ke beranda</a>
        </x-slot:actions>
    </x-empty-state>
</div>
@endsection
