@extends('layouts.app')

@section('title', 'Daftar akun')
@section('description', 'Buat akun Calon Pembeli di Kawan Mobil.')

@section('content')
<div class="container-page pt-10 md:pt-14">
    <div class="mx-auto max-w-[460px]">
        <p class="label-caps text-ink-2">Pendaftaran</p>
        <h1 class="mt-2 text-h1-sm md:text-h1">Buat akun pembeli</h1>
        <p class="mt-2 text-ink-2">Akun baru otomatis terdaftar sebagai <strong>Calon Pembeli</strong> untuk mengajukan tinjauan checklist ke Inspektor.</p>

        <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-5 border-y border-line bg-white p-6">
            @csrf
            <div>
                <label for="name" class="label-caps mb-2 block text-ink-2">Nama lengkap</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus maxlength="80" class="h-11 w-full rounded-[var(--radius-control)] border border-gray bg-white px-3 text-body text-charcoal focus:border-navy focus:outline-none">
                @error('name')
                    <p role="alert" class="mt-1.5 text-small font-medium text-red-ink">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="label-caps mb-2 block text-ink-2">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="120" class="h-11 w-full rounded-[var(--radius-control)] border border-gray bg-white px-3 text-body text-charcoal focus:border-navy focus:outline-none">
                @error('email')
                    <p role="alert" class="mt-1.5 text-small font-medium text-red-ink">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="label-caps mb-2 block text-ink-2">Kata sandi (min. 8 karakter)</label>
                <input id="password" name="password" type="password" required minlength="8" class="h-11 w-full rounded-[var(--radius-control)] border border-gray bg-white px-3 text-body text-charcoal focus:border-navy focus:outline-none">
                @error('password')
                    <p role="alert" class="mt-1.5 text-small font-medium text-red-ink">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="label-caps mb-2 block text-ink-2">Ulangi kata sandi</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" class="h-11 w-full rounded-[var(--radius-control)] border border-gray bg-white px-3 text-body text-charcoal focus:border-navy focus:outline-none">
            </div>

            <button type="submit" class="font-ui inline-flex h-11 w-full cursor-pointer items-center justify-center rounded-[var(--radius-control)] bg-navy px-4 text-[14px] font-semibold text-white hover:bg-navy-hover">
                Daftar sekarang
            </button>
        </form>

        <p class="mt-5 text-small text-ink-2">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-ui font-semibold text-teal-ink underline underline-offset-4">Masuk di sini</a>
        </p>
    </div>
</div>
@endsection
