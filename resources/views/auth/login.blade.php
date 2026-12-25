@extends('layouts.app')

@section('title', 'Masuk')
@section('description', 'Masuk ke akun Kawan Mobil untuk mengakses workspace sesuai role Anda.')

@section('content')
<div class="container-page pt-10 md:pt-14">
    <div class="mx-auto max-w-[460px]">
        <p class="label-caps text-ink-2">Akun Kawan Mobil</p>
        <h1 class="mt-2 text-h1-sm md:text-h1">Masuk</h1>
        <p class="mt-2 text-ink-2">Masuk untuk mengakses dashboard peran Anda, sinkronisasi tinjauan checklist, atau pengelolaan katalog.</p>

        <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5 border-y border-line bg-white p-6">
            @csrf
            <div>
                <label for="email" class="label-caps mb-2 block text-ink-2">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="h-11 w-full rounded-[var(--radius-control)] border border-gray bg-white px-3 text-body text-charcoal focus:border-navy focus:outline-none">
                @error('email')
                    <p role="alert" class="mt-1.5 text-small font-medium text-red-ink">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="label-caps mb-2 block text-ink-2">Kata sandi</label>
                <input id="password" name="password" type="password" required autocomplete="current-password" class="h-11 w-full rounded-[var(--radius-control)] border border-gray bg-white px-3 text-body text-charcoal focus:border-navy focus:outline-none">
                @error('password')
                    <p role="alert" class="mt-1.5 text-small font-medium text-red-ink">{{ $message }}</p>
                @enderror
            </div>

            <label class="inline-flex items-center gap-2 text-small text-charcoal">
                <input type="checkbox" name="remember" class="size-4 rounded border-gray text-navy">
                <span>Ingat saya di perangkat ini</span>
            </label>

            <button type="submit" class="font-ui inline-flex h-11 w-full cursor-pointer items-center justify-center rounded-[var(--radius-control)] bg-navy px-4 text-[14px] font-semibold text-white hover:bg-navy-hover">
                Masuk
            </button>
        </form>

        <p class="mt-5 text-small text-ink-2">
            Belum punya akun?
            <a href="{{ route('register') }}" class="font-ui font-semibold text-teal-ink underline underline-offset-4">Daftar sebagai Pembeli</a>
        </p>

        @if(app()->environment('local'))
            <div class="mt-8 border-t border-line pt-5 text-small">
                <p class="label-caps text-ink-2">Akun demo lokal (kata sandi: <code class="text-charcoal">password</code>)</p>
                <ul class="mt-3 divide-y divide-line border-y border-line bg-white">
                    @foreach([
                        ['admin@kawanmobil.test', 'Administrator'],
                        ['kurator@kawanmobil.test', 'Kurator Data'],
                        ['inspektor@kawanmobil.test', 'Inspektor / Mekanik'],
                        ['pembeli@kawanmobil.test', 'Calon Pembeli'],
                    ] as [$mail, $roleLbl])
                        <li class="flex items-center justify-between px-3 py-2.5">
                            <span class="font-ui font-medium text-charcoal">{{ $mail }}</span>
                            <span class="text-ink-2">{{ $roleLbl }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</div>
@endsection
