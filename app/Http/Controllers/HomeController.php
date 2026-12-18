<?php

namespace App\Http\Controllers;

use App\Services\CatalogService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(CatalogService $catalog): View
    {
        $cars = $catalog->getAllCars();
        $bodyOrder = ['hatchback', 'mpv', 'suv', 'sedan'];
        $byBody = [];
        foreach ($bodyOrder as $body) {
            $list = array_values(array_filter($cars, static fn ($c) => $c['body'] === $body));
            if ($list !== []) {
                $byBody[] = ['body' => $body, 'list' => $list];
            }
        }

        return view('home', [
            'cars' => $cars,
            'byBody' => $byBody,
            'budgets' => [110, 130, 150, 175, 200, 250, 300],
            'paths' => [
                [
                    'title' => 'Belum tahu mau mobil apa',
                    'body' => 'Mulai dari budget dan kebutuhan. Kami tampilkan pilihan yang masuk akal beserta hal yang perlu diwaspadai.',
                    'href' => route('mobil.index'),
                    'cta' => 'Cari dari budget',
                ],
                [
                    'title' => 'Sudah punya incaran',
                    'body' => 'Baca kelebihan, kekurangan, penyakit umum, dan biaya kepemilikannya. Lalu bandingkan dengan 1–2 pilihan lain.',
                    'href' => route('mobil.index'),
                    'cta' => 'Baca analisisnya',
                ],
                [
                    // 'title' => 'Mau cek unit hari ini',
                    // 'body' => 'Buka checklist di HP saat melihat mobil. Tandai setiap poin, lalu lihat apa yang perlu ditanyakan ke penjual atau mekanik.',
                    // 'href' => route('checklist.index'),
                    // 'cta' => 'Buka checklist',
                ],
            ],
            'inside' => [
                ['01', 'Ringkasan', 'Spesifikasi utama, varian, dan kisaran harga pasar.'],
                ['02', 'Plus & minus', 'Kelebihan dan kekurangan, masing-masing dengan alasannya.'],
                ['03', 'Penyakit umum', 'Gejala, penyebab, cara memeriksa, dan perkiraan biaya perbaikan.'],
                ['04', 'Biaya kepemilikan', 'Pajak, servis, suku cadang, dan BBM per tahun.'],
                ['05', 'Kesimpulan', 'Cocok untuk siapa, risiko utama, dan apa yang wajib dicek.'],
            ],
        ]);
    }
}
