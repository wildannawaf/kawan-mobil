<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Curator = 'curator';
    case Inspector = 'inspector';
    case Buyer = 'buyer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Curator => 'Kurator Data',
            self::Inspector => 'Inspektor / Mekanik',
            self::Buyer => 'Calon Pembeli',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Admin => 'Mengelola akun pengguna, menetapkan role, dan memantau sistem.',
            self::Curator => 'Menjaga integritas katalog mobil, estimasi harga, dan kamus istilah.',
            self::Inspector => 'Meninjau hasil checklist pembeli dan memberi catatan teknis mekanik.',
            self::Buyer => 'Mencari, membandingkan, menyimpan mobil, dan mengajukan tinjauan checklist.',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Admin => 'bg-navy text-white',
            self::Curator => 'bg-teal-tint text-teal-ink border border-teal/30',
            self::Inspector => 'bg-amber-tint text-amber-ink border border-amber/30',
            self::Buyer => 'bg-muted-bg text-charcoal border border-line',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Admin => 'admin.users.index',
            self::Curator => 'curator.catalog',
            self::Inspector => 'inspector.reviews.index',
            self::Buyer => 'dashboard',
        };
    }
}
