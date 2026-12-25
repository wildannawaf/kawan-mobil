@extends('layouts.app')

@section('title', 'Kelola Pengguna · Admin')

@section('content')
<div class="container-page pt-10 md:pt-14">
    <div class="flex flex-wrap items-end justify-between gap-4 border-b-2 border-navy pb-5">
        <div>
            <p class="label-caps text-ink-2">Panel Administrator</p>
            <h1 class="mt-1 text-h1-sm md:text-h1">Kelola pengguna dan role</h1>
        </div>
        <a href="{{ route('dashboard') }}" class="font-ui text-[14px] font-semibold text-teal-ink underline underline-offset-4">← Kembali ke Workspace</a>
    </div>

    @if(session('status'))
        <div role="status" class="mt-6 border-l-4 border-teal bg-teal-tint px-4 py-3 text-small font-medium text-teal-ink">
            {{ session('status') }}
        </div>
    @endif
    @error('role')
        <div role="alert" class="mt-6 border-l-4 border-red bg-red-tint px-4 py-3 text-small font-medium text-red-ink">
            {{ $message }}
        </div>
    @enderror

    {{-- Filter role --}}
    <div class="mt-6 flex flex-wrap gap-2">
        <a href="{{ route('admin.users.index') }}" class="font-ui rounded-[var(--radius-control)] border px-3 py-1.5 text-[13px] font-semibold {{ $roleFilter === '' ? 'border-navy bg-navy text-white' : 'border-line bg-white text-charcoal hover:bg-muted-bg' }}">
            Semua ({{ $users->count() }})
        </a>
        @foreach($roles as $r)
            <a href="{{ route('admin.users.index', ['role' => $r->value]) }}" class="font-ui rounded-[var(--radius-control)] border px-3 py-1.5 text-[13px] font-semibold {{ $roleFilter === $r->value ? 'border-navy bg-navy text-white' : 'border-line bg-white text-charcoal hover:bg-muted-bg' }}">
                {{ $r->label() }}
            </a>
        @endforeach
    </div>

    <div class="mt-6 overflow-x-auto border-t border-line bg-white">
        <table class="w-full border-collapse text-left">
            <thead>
                <tr class="border-b-2 border-navy">
                    <th class="label-caps px-4 py-3 text-ink-2">Nama</th>
                    <th class="label-caps px-4 py-3 text-ink-2">Email</th>
                    <th class="label-caps px-4 py-3 text-ink-2">Role saat ini</th>
                    <th class="label-caps px-4 py-3 text-ink-2">Ubah role</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach($users as $u)
                    <tr>
                        <td class="px-4 py-3.5 font-ui font-semibold text-navy">{{ $u->name }}</td>
                        <td class="px-4 py-3.5 text-small text-ink-2">{{ $u->email }}</td>
                        <td class="px-4 py-3.5">
                            <span class="label-caps rounded-[var(--radius-control)] px-2 py-1 !tracking-[0.04em] {{ $u->role->badgeClass() }}">
                                {{ $u->role->label() }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5">
                            <form method="POST" action="{{ route('admin.users.role', $u) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <select name="role" aria-label="Role untuk {{ $u->name }}" class="h-9 rounded-[var(--radius-control)] border border-gray bg-white px-2.5 text-small text-charcoal">
                                    @foreach($roles as $r)
                                        <option value="{{ $r->value }}" @selected($u->role === $r)>{{ $r->label() }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="font-ui h-9 cursor-pointer rounded-[var(--radius-control)] border border-gray bg-white px-3 text-[13px] font-semibold text-charcoal hover:bg-muted-bg">
                                    Simpan
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
