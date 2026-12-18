@extends('layouts.app')

@section('title', 'Halaman tidak ditemukan')

@section('content')
<div class="container-page pt-14">
    <x-empty-state title="Halaman tidak ditemukan">
        <p>Tautan yang Anda buka mungkin salah ketik atau halaman sudah dipindahkan.</p>
        <x-slot:actions>
            <a href="{{ route('home') }}" class="font-ui inline-flex h-11 items-center justify-center rounded-[var(--radius-control)] bg-navy px-4 text-[14px] font-semibold text-white hover:bg-navy-hover">Ke beranda</a>
            <a href="{{ route('mobil.index') }}" class="font-ui inline-flex h-11 items-center justify-center rounded-[var(--radius-control)] border border-gray bg-white px-4 text-[14px] font-semibold text-charcoal hover:bg-muted-bg">Cari mobil</a>
        </x-slot:actions>
    </x-empty-state>
</div>
@endsection
