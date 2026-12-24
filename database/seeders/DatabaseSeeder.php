<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\InspectionReview;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@kawanmobil.test'],
            ['name' => 'Admin Kawan Mobil', 'password' => 'password', 'role' => UserRole::Admin]
        );

        User::updateOrCreate(
            ['email' => 'kurator@kawanmobil.test'],
            ['name' => 'Kurator Data', 'password' => 'password', 'role' => UserRole::Curator]
        );

        User::updateOrCreate(
            ['email' => 'inspektor@kawanmobil.test'],
            ['name' => 'Budi Inspektor', 'password' => 'password', 'role' => UserRole::Inspector]
        );

        $buyer = User::updateOrCreate(
            ['email' => 'pembeli@kawanmobil.test'],
            ['name' => 'Andi Pembeli', 'password' => 'password', 'role' => UserRole::Buyer]
        );

        if (InspectionReview::count() === 0) {
            InspectionReview::create([
                'user_id' => $buyer->id,
                'car_slug' => 'toyota-avanza-2015-2021',
                'unit_name' => 'Avanza Veloz 1.5 AT 2018 — Surabaya Timur',
                'buyer_notes' => 'Mesin halus saat dingin dan AC dingin. Saat melewati polisi tidur terdengar bunyi gluduk di kaki depan dan ada sedikit rembes di tutup klep.',
                'status' => 'pending',
            ]);
        }
    }
}
