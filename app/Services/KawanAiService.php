<?php

namespace App\Services;

use App\Support\Format;
use Illuminate\Support\Facades\Http;

class KawanAiService
{
    public const SAMPLE_QUESTIONS = [
        'Saya punya budget 150 juta, mobil apa yang cocok?',
        'Apa kekurangan dan penyakit umum Honda Jazz GK5?',
        'Apakah Toyota Avanza cocok untuk perjalanan jauh?',
        'Mending Mitsubishi Xpander atau Suzuki Ertiga?',
        'Apa saja yang harus diperiksa sebelum membeli mobil bekas?',
    ];

    private const MODEL_ALIASES = [
        'toyota-avanza-2015-2021' => ['avanza', 'veloz', 'grand new avanza'],
        'daihatsu-xenia-2015-2021' => ['xenia', 'great new xenia', 'grand new xenia'],
        'honda-jazz-gk5-2014-2021' => ['jazz', 'gk5'],
        'honda-brio-satya-2018' => ['brio', 'brio satya'],
        'suzuki-ertiga-2018-2022' => ['ertiga', 'all new ertiga', 'k15b'],
        'mitsubishi-xpander-2017-2021' => ['xpander'],
        'toyota-rush-2018' => ['rush', 'all new rush'],
        'toyota-innova-reborn-2016-2020' => ['innova', 'reborn', 'kijang innova'],
        'toyota-calya-2016-2022' => ['calya'],
        'toyota-agya-1-2-2017-2022' => ['agya'],
    ];

    public function __construct(
        private readonly CatalogService $catalog,
        private readonly ChecklistService $checklist
    ) {
    }

    /** @return array{mode: string, provider: string|null} */
    public function detectProvider(): array
    {
        $pref = strtolower((string) config('kawan.ai_provider', 'gemini'));
        $openai = config('kawan.openai_api_key');
        $gemini = config('kawan.gemini_api_key');

        if ($pref === 'openai' && ! empty($openai)) {
            return ['mode' => 'live', 'provider' => 'openai'];
        }
        if (! empty($gemini)) {
            return ['mode' => 'live', 'provider' => 'gemini'];
        }
        if (! empty($openai)) {
            return ['mode' => 'live', 'provider' => 'openai'];
        }

        return ['mode' => 'demo', 'provider' => null];
    }

    /** @return array{status: int, payload: array<string, mixed>} */
    public function answer(string $question): array
    {
        $det = $this->detectProvider();
        if ($det['mode'] === 'demo' || $det['provider'] === null) {
            return [
                'status' => 200,
                'payload' => [
                    'mode' => 'demo',
                    'answer' => $this->buildDemoAnswer($question),
                ],
            ];
        }

        $systemPrompt = $this->buildSystemContext();

        try {
            if ($det['provider'] === 'gemini') {
                $model = config('kawan.ai_model') ?: 'gemini-3.5-flash-lite';
                $key = (string) config('kawan.gemini_api_key');
                $res = Http::timeout(25)->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=".urlencode($key),
                    [
                        'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
                        'contents' => [['role' => 'user', 'parts' => [['text' => $question]]]],
                        'generationConfig' => [
                            'responseMimeType' => 'application/json',
                            'temperature' => 0.2,
                        ],
                    ]
                );
                if (! $res->successful()) {
                    return ['status' => 502, 'payload' => ['error' => 'Layanan AI sedang tidak dapat dihubungi. Coba lagi sebentar.']];
                }
                $text = (string) ($res->json('candidates.0.content.parts.0.text') ?? '');

                return [
                    'status' => 200,
                    'payload' => [
                        'mode' => 'live',
                        'answer' => $this->normalizeAiJson($text, $question),
                    ],
                ];
            }

            // OpenAI
            $model = config('kawan.ai_model') ?: 'gpt-4o-mini';
            $key = (string) config('kawan.openai_api_key');
            $res = Http::timeout(25)
                ->withToken($key)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => $model,
                    'temperature' => 0.2,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $question],
                    ],
                ]);
            if (! $res->successful()) {
                return ['status' => 502, 'payload' => ['error' => 'Layanan AI sedang tidak dapat dihubungi. Coba lagi sebentar.']];
            }
            $text = (string) ($res->json('choices.0.message.content') ?? '');

            return [
                'status' => 200,
                'payload' => [
                    'mode' => 'live',
                    'answer' => $this->normalizeAiJson($text, $question),
                ],
            ];
        } catch (\Throwable) {
            return ['status' => 502, 'payload' => ['error' => 'Koneksi ke layanan AI gagal. Silakan coba lagi.']];
        }
    }

    /** @return array<string, mixed> */
    private function normalizeAiJson(string $raw, string $fallbackQuestion): array
    {
        $cleaned = trim((string) preg_replace('/^```(?:json)?|```$/i', '', trim($raw)));
        $obj = json_decode($cleaned, true);
        if (is_array($obj) && isset($obj['short']) && is_string($obj['short']) && trim($obj['short']) !== '') {
            return array_filter([
                'short' => trim($obj['short']),
                'explanation' => isset($obj['explanation']) && is_array($obj['explanation']) ? array_map('strval', $obj['explanation']) : null,
                'checks' => isset($obj['checks']) && is_array($obj['checks']) ? array_map('strval', $obj['checks']) : null,
                'facts' => isset($obj['facts']) && is_array($obj['facts']) ? array_map('strval', $obj['facts']) : null,
                'estimates' => isset($obj['estimates']) && is_array($obj['estimates']) ? array_map('strval', $obj['estimates']) : null,
                'sources' => isset($obj['sources']) && is_array($obj['sources']) ? array_map('strval', $obj['sources']) : ['Katalog Kawan Mobil'],
            ], static fn ($v) => $v !== null);
        }

        if ($cleaned !== '') {
            return [
                'short' => mb_substr($cleaned, 0, 600),
                'sources' => ['Kawan AI (berdasarkan katalog Kawan Mobil)'],
            ];
        }

        return $this->buildDemoAnswer($fallbackQuestion);
    }

    /** @return array<string, mixed> */
    public function buildDemoAnswer(string $question): array
    {
        $q = trim(mb_strtolower($question));
        $all = $this->catalog->getAllCars();
        $mentioned = $this->findMentionedCars($q, $all);
        $budget = $this->parseBudgetRupiah($question);

        // 1. Istilah teknis
        foreach ($this->catalog->getGlossary() as $entry) {
            $termNorm = mb_strtolower($entry['term']);
            if (
                (str_contains($q, 'apa itu') || str_contains($q, 'bedanya') || str_contains($q, 'arti') || str_contains($q, 'maksud'))
                && str_contains($q, $termNorm)
            ) {
                $extraCvt = $termNorm === 'cvt'
                    ? ['Dibanding otomatis konvensional (4-AT atau 6-AT bertingkat seperti pada Avanza, Ertiga, atau Agya 1.2), CVT (seperti pada Jazz GK5 dan Brio Satya) terasa lebih halus tanpa hentakan gigi, tetapi jauh lebih sensitif jika jadwal penggantian oli khusus CVT diabaikan.']
                    : [];

                return [
                    'short' => "{$entry['term']}: {$entry['definition']}",
                    'explanation' => $extraCvt,
                    'checks' => [
                        'Saat cek unit bertransmisi otomatis, minta bukti nota penggantian oli transmisi di riwayat servis.',
                        'Rasakan apakah ada hentakan, getaran (judder), atau dengung saat mulai berjalan ketika mesin sudah panas.',
                    ],
                    'facts' => ["Definisi istilah teknis dari Kamus Istilah Kawan Mobil ({$entry['term']})."],
                    'sources' => ['Kamus Istilah Kawan Mobil'],
                ];
            }
        }

        // 2. Bandingkan 2 model
        if (count($mentioned) >= 2) {
            [$a, $b] = [$mentioned[0], $mentioned[1]];
            $nameA = $this->catalog->carName($a);
            $nameB = $this->catalog->carName($b);
            $priceA = $this->catalog->carPriceRange($a);
            $priceB = $this->catalog->carPriceRange($b);
            $estimates = [];
            if ($priceA) {
                $estimates[] = "{$nameA}: kisaran harga pasar ".Format::rupiahRange($priceA).'.';
            }
            if ($priceB) {
                $estimates[] = "{$nameB}: kisaran harga pasar ".Format::rupiahRange($priceB).'.';
            }

            return [
                'short' => "Membandingkan {$nameA} dan {$nameB}: keduanya melayani kebutuhan yang sedikit berbeda dalam kenyamanan, biaya kepemilikan, serta poin risiko utamanya.",
                'explanation' => [
                    "{$nameA} (".Format::years($a['yearStart'], $a['yearEnd'])."): {$a['summary']}",
                    "{$nameB} (".Format::years($b['yearStart'], $b['yearEnd'])."): {$b['summary']}",
                ],
                'checks' => [
                    "{$nameA} — wajib cek: ".implode('; ', $a['verdict']['mustCheck']).'.',
                    "{$nameB} — wajib cek: ".implode('; ', $b['verdict']['mustCheck']).'.',
                ],
                'facts' => [
                    "{$nameA}: ".($a['seats']['value'] ?? '—').' kursi, mesin '.implode('/', array_map(static fn ($v) => Format::number($v['engineCc']['value'] ?? 0).' cc', $a['variants'])).'.',
                    "{$nameB}: ".($b['seats']['value'] ?? '—').' kursi, mesin '.implode('/', array_map(static fn ($v) => Format::number($v['engineCc']['value'] ?? 0).' cc', $b['variants'])).'.',
                ],
                'estimates' => $estimates,
                'related' => [
                    ['slug' => $a['slug'], 'label' => "Analisis {$nameA}"],
                    ['slug' => $b['slug'], 'label' => "Analisis {$nameB}"],
                ],
                'sources' => ['Katalog Terkurasi Kawan Mobil (Brosur Resmi Pabrikan & Kompilasi Pasar Indonesia)'],
            ];
        }

        // 3. Pertanyaan umum tips pemeriksaan
        if (
            (str_contains($q, 'periksa') || str_contains($q, 'cek') || str_contains($q, 'beli mobil bekas') || str_contains($q, 'tips'))
            && $mentioned === []
            && $budget === null
        ) {
            return [
                'short' => 'Prioritaskan tiga hal yang paling berisiko merugikan: keaslian dokumen kepemilikan, tanda bekas tabrakan struktural atau banjir, serta fungsi rem, kemudi, dan transmisi saat test drive.',
                'explanation' => [
                    'Banyak pembeli awam terpaku pada cat mulus atau angka odometer rendah. Padahal bodi bisa dipoles dan angka odometer bisa diputar mundur.',
                    'Pemeriksaan mandiri berguna untuk menyaring unit yang jelas bermasalah sebelum Anda mengeluarkan biaya pengecekan di bengkel.',
                ],
                'checks' => [
                    'Dokumen: cocokkan nomor rangka dan nomor mesin di fisik mobil dengan STNK dan BPKB asli, serta periksa apakah eks perusahaan/rental.',
                    'Interior & kolong: cium bau apak, cek karat di rel jok dan baut bawah dasbor untuk mendeteksi bekas banjir.',
                    'Mesin dingin: minta mesin belum dipanaskan sebelum Anda datang agar mudah menilai starter awal, getaran langsam, dan suara mesin.',
                    'Test drive 15–20 menit: rasakan kehalusan transmisi, bunyi kaki-kaki (rack steer/suspensi) di jalan keriting, dan pengereman lurus.',
                ],
                'facts' => ['Checklist umum Kawan Mobil memuat '.count($this->checklist->getGeneralItems()).' poin pemeriksaan dalam 9 kategori.'],
                'sources' => ['Checklist Pemeriksaan Umum Kawan Mobil'],
            ];
        }

        // 4. budget / rekomendasi
        if ($budget !== null) {
            $budgetJt = (int) round($budget / Format::JT);
            $wantsFamily = str_contains($q, 'keluarga') || str_contains($q, '7') || str_contains($q, 'anak') || str_contains($q, 'mudik') || str_contains($q, 'mpv');
            $wantsCity = str_contains($q, 'kota') || str_contains($q, 'irit') || str_contains($q, 'kuliah') || str_contains($q, 'kantor') || str_contains($q, 'hatchback');

            $matches = array_values(array_filter($all, function ($c) use ($budget, $wantsFamily, $wantsCity) {
                $r = $this->catalog->carPriceRange($c);
                if (! $r || $r['min'] > $budget) {
                    return false;
                }
                if ($wantsFamily) {
                    return ($c['seats']['value'] ?? 0) >= 7;
                }
                if ($wantsCity && ! $wantsFamily) {
                    return in_array('irit', $c['goodFor'] ?? [], true) || in_array('kota', $c['goodFor'] ?? [], true);
                }

                return true;
            }));

            if ($matches === []) {
                return [
                    'short' => 'Dalam 10 model terkurasi kami saat ini, belum ada model'.($wantsFamily ? ' 7 kursi' : '')." dengan kisaran harga mulai di bawah Rp{$budgetJt} juta.",
                    'explanation' => [
                        'Pada kisaran di bawah Rp95 juta, unit di pasar biasanya berusia di atas 10 tahun yang menuntut cadangan dana perbaikan lebih besar.',
                        'Selalu sisihkan sekitar Rp8–15 juta dari total tabungan Anda untuk pajak/balik nama dan servis peremajaan awal.',
                    ],
                    'checks' => [
                        'Lihat seluruh rentang harga model di halaman Cari Mobil.',
                        'Hindari tergiur unit yang dijual jauh di bawah harga pasar tanpa memeriksa keaslian BPKB dan bekas banjir/tabrakan.',
                    ],
                    'sources' => ['Riset Pasar Kawan Mobil'],
                    'outOfScope' => true,
                ];
            }

            usort($matches, fn ($a, $b) => ($this->catalog->carPriceRange($b)['min'] ?? 0) <=> ($this->catalog->carPriceRange($a)['min'] ?? 0));
            $picked = array_slice($matches, 0, 4);

            return [
                'short' => "Dengan budget sekitar Rp{$budgetJt} juta, kandidat rasional di katalog kami antara lain: ".implode(', ', array_map(fn ($c) => $this->catalog->carName($c), $picked)).'.',
                'explanation' => array_merge(
                    ["Saran anggaran: jangan habiskan seluruh Rp{$budgetJt} juta untuk harga tebus mobil. Sisihkan sekitar Rp7–12 juta untuk ganti seluruh oli/cairan, servis rem, dan biaya surat."],
                    array_map(fn ($c) => $this->catalog->carName($c).' ('.Format::years($c['yearStart'], $c['yearEnd'])."): {$c['summary']}", $picked)
                ),
                'checks' => array_map(fn ($c) => $this->catalog->carName($c).' — wajib cek: '.implode('; ', $c['verdict']['mustCheck']).'.', $picked),
                'facts' => array_map(fn ($c) => $this->catalog->carName($c).': kapasitas '.($c['seats']['value'] ?? '—').' kursi ('.strtoupper($c['body']).').', $picked),
                'estimates' => array_map(function ($c) {
                    $p = $this->catalog->carPriceRange($c);
                    $tax = $c['ownership']['annualTax']['value'] ?? null;

                    return $this->catalog->carName($c).': estimasi pasar '.($p ? Format::rupiahRange($p) : 'belum ada data').', pajak PKB Jatim '.($tax ? Format::rupiahRange($tax) : '—').'/tahun.';
                }, $picked),
                'related' => array_map(fn ($c) => ['slug' => $c['slug'], 'label' => 'Baca analisis '.$this->catalog->carName($c)], $picked),
                'sources' => ['Brosur Resmi Pabrikan & Kompilasi Kisaran Pasar Mobil Bekas Indonesia'],
            ];
        }

        // 5. Satu model spesifik
        if (count($mentioned) === 1) {
            $car = $mentioned[0];
            $name = $this->catalog->carName($car);
            $price = $this->catalog->carPriceRange($car);

            if (str_contains($q, 'jauh') || str_contains($q, 'mudik') || str_contains($q, 'luar kota') || str_contains($q, 'tanjakan')) {
                $goodLong = in_array('perjalanan-jauh', $car['goodFor'] ?? [], true);
                $estimates = [];
                if ($price) {
                    $estimates[] = 'Kisaran harga pasar bekas: '.Format::rupiahRange($price).'.';
                }
                if (($car['variants'][0]['fuelEconomy']['value'] ?? null) !== null) {
                    $estimates[] = "Konsumsi BBM pemakaian nyata ({$car['variants'][0]['name']}): ".Format::range($car['variants'][0]['fuelEconomy']['value'], 'km/l').'.';
                }

                return [
                    'short' => $goodLong
                        ? "{$name} termasuk pilihan yang cocok untuk perjalanan jauh atau mudik, didukung oleh ".mb_strtolower(implode(', ', $car['verdict']['strengths'])).'.'
                        : "{$name} lebih optimal sebagai mobil komuter perkotaan. Untuk perjalanan jauh sesekali masih sanggup, namun ada kompromi kenyamanan dan ruang barang.",
                    'explanation' => [
                        'Kelebihan relevan: '.implode(' ', array_map(static fn ($p) => "{$p['title']} ({$p['detail']})", $car['pros'])),
                        'Catatan kompromi: '.implode(' ', array_map(static fn ($c) => "{$c['title']} ({$c['detail']})", $car['cons'])),
                    ],
                    'checks' => $car['verdict']['mustCheck'],
                    'facts' => [
                        'Spesifikasi pabrikan: '.($car['seats']['value'] ?? '—').' kursi, pilihan mesin '.implode('; ', array_map(static fn ($v) => "{$v['name']} (".Format::number($v['engineCc']['value'] ?? 0).' cc, '.($v['powerPs']['value'] ?? '—').' PS)', $car['variants'])).'.',
                    ],
                    'estimates' => $estimates,
                    'related' => [['slug' => $car['slug'], 'label' => "Analisis lengkap {$name}"]],
                    'sources' => array_column($car['sources'], 'publisher'),
                ];
            }

            $problemLines = ($car['problems'] ?? []) !== []
                ? array_map(
                    static fn ($p) => "Penyakit umum — {$p['component']}: gejala berupa ".lcfirst($p['symptoms']).' Estimasi perbaikan '.(($p['repairCost']['value'] ?? null) ? Format::rupiahRange($p['repairCost']['value']) : 'belum ada data').'.',
                    $car['problems']
                )
                : ['Belum ada daftar penyakit umum khusus di luar pemeriksaan standar.'];

            $v0 = $car['variants'][0] ?? null;
            $estimates = [];
            if ($price) {
                $estimates[] = 'Kisaran harga pasar bekas: '.Format::rupiahRange($price).'.';
            }
            if ($v0 && ($v0['fuelEconomy']['value'] ?? null) !== null) {
                $estimates[] = "Konsumsi BBM nyata ({$v0['name']}): ".Format::range($v0['fuelEconomy']['value'], 'km/l').'.';
            }
            if (($car['ownership']['annualTax']['value'] ?? null) !== null) {
                $estimates[] = 'Estimasi PKB Jawa Timur: '.Format::rupiahRange($car['ownership']['annualTax']['value']).'/tahun.';
            }
            if (($car['ownership']['serviceCostPerYear']['value'] ?? null) !== null) {
                $estimates[] = 'Servis berkala: '.Format::rupiahRange($car['ownership']['serviceCostPerYear']['value']).'/tahun.';
            }

            return [
                'short' => "{$name} (".Format::years($car['yearStart'], $car['yearEnd'])."): {$car['summary']}",
                'explanation' => array_merge(
                    ['Kekurangan yang harus dipertimbangkan: '.implode(' ', array_map(static fn ($c) => "{$c['title']} — {$c['detail']}", $car['cons']))],
                    $problemLines
                ),
                'checks' => $car['verdict']['mustCheck'],
                'facts' => [
                    'Varian terkurasi: '.implode('; ', array_map(static fn ($v) => "{$v['name']} (".Format::number($v['engineCc']['value'] ?? 0).' cc, '.($v['powerPs']['value'] ?? '—')." PS, {$v['transmissionLabel']})", $car['variants'])).'.',
                ],
                'estimates' => $estimates,
                'related' => [['slug' => $car['slug'], 'label' => "Buka halaman Insight {$name}"]],
                'sources' => array_column($car['sources'], 'publisher'),
            ];
        }

        // 6. Model di luar 10 katalog MVP
        $uncurated = ['mobilio', 'ayla', 'sigra', 'yaris', 'hrv', 'hr-v', 'crv', 'cr-v', 'terios', 'fortuner', 'pajero', 'livina', 'march', 'mirage', 'ignis', 'raize', 'rocky', 'zenix', 'stargazer', 'creta', 'almaz', 'confero'];
        foreach ($uncurated as $m) {
            if (str_contains($q, $m)) {
                return [
                    'short' => 'Model "'.strtoupper($m).'" belum termasuk dalam 10 model yang dikurasi pada versi MVP Kawan Mobil saat ini.',
                    'explanation' => [
                        'Sesuai prinsip integritas data Kawan Mobil, kami tidak mengarang spesifikasi, harga pasar, maupun penyakit umum untuk model yang belum kami verifikasi sumbernya.',
                        'Saat ini katalog kami membahas 10 model populer: '.implode(', ', array_map(fn ($c) => $this->catalog->carName($c), $all)).'.',
                    ],
                    'checks' => [
                        'Jika model tersebut memiliki saudara kembar satu platform di katalog kami (misalnya Sigra dengan Calya, Ayla 1.2 dengan Agya 1.2, atau Terios 2018+ dengan Rush 2018+), karakter mesin dan poin pemeriksaan mekanisnya sangat berdekatan.',
                        'Gunakan Checklist Pemeriksaan Umum 9 kategori kami saat memeriksa unitnya di lapangan.',
                    ],
                    'related' => array_map(fn ($c) => ['slug' => $c['slug'], 'label' => $this->catalog->carName($c)], array_slice($all, 0, 3)),
                    'sources' => ['Kebijakan Integritas Data Kawan Mobil'],
                    'outOfScope' => true,
                ];
            }
        }

        // 7. Default
        return [
            'short' => 'Saya dapat membantu Anda memilih dari 10 model mobil bekas populer di Indonesia berdasarkan budget, membedah penyakit umumnya, menjelaskan istilah teknis, atau menyiapkan poin pengecekan unit.',
            'explanation' => [
                'Sebutkan budget Anda (contoh: "budget 150 juta untuk keluarga"), tanyakan model tertentu ('.implode(', ', array_map(fn ($c) => $this->catalog->carName($c), array_slice($all, 0, 5))).', dll.), atau tanyakan perbedaan dua model.',
            ],
            'checks' => [
                'Tentukan batas dana total, lalu sisihkan sekitar Rp7–12 juta untuk servis awal dan pajak.',
                'Bandingkan 2–3 kandidat secara adil di menu Bandingkan.',
                'Bawa Checklist Kawan Mobil di HP Anda saat melihat unit langsung.',
            ],
            'related' => array_map(fn ($c) => ['slug' => $c['slug'], 'label' => $this->catalog->carName($c)], array_slice($all, 0, 3)),
            'sources' => ['Katalog Terkurasi Kawan Mobil'],
        ];
    }

    public function buildSystemContext(): string
    {
        $lines = array_map(function ($c) {
            $p = $this->catalog->carPriceRange($c);
            $tax = $c['ownership']['annualTax']['value'] ?? null;

            return '- '.$this->catalog->carName($c)." ({$c['slug']}, ".Format::years($c['yearStart'], $c['yearEnd']).', '.strtoupper($c['body']).', '.($c['seats']['value'] ?? '?').' kursi [verified]): estimasi harga pasar '.($p ? Format::rupiahRange($p) : 'belum ada data').'; PKB Jatim '.($tax ? Format::rupiahRange($tax) : '—')."/thn. Ringkasan: {$c['summary']} Risiko: ".implode('; ', $c['verdict']['mainRisks']).'. Wajib cek: '.implode('; ', $c['verdict']['mustCheck']).'.';
        }, $this->catalog->getAllCars());

        return implode("\n", [
            'Anda adalah Kawan AI, konsultan otomotif dari Kawan Mobil yang membantu calon pembeli mobil bekas awam di Indonesia.',
            'Aturan ketat:',
            '1. Gunakan bahasa Indonesia yang natural, tenang, mudah dipahami, tanpa kalimat promosi berlebihan.',
            '2. Jelaskan istilah teknis otomotif dengan bahasa sederhana.',
            '3. Pisahkan fakta spesifikasi resmi (verified) dari estimasi pasar (harga/biaya/BBM). Jangan mengarang statistik atau angka pasti; selalu gunakan rentang untuk estimasi.',
            '4. Rujuk 10 model terkurasi Kawan Mobil berikut:',
            implode("\n", $lines),
            'Balas HANYA dalam JSON valid dengan skema: {"short": string, "explanation": string[], "checks": string[], "facts": string[], "estimates": string[], "sources": string[]}.',
        ]);
    }

    private function parseBudgetRupiah(string $text): ?int
    {
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(jt|juta)/i', $text, $m)) {
            $num = (float) str_replace(',', '.', $m[1]);
            if ($num > 20 && $num < 2000) {
                return (int) round($num * Format::JT);
            }
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $all
     * @return array<int, array<string, mixed>>
     */
    private function findMentionedCars(string $q, array $all): array
    {
        return array_values(array_filter($all, function ($c) use ($q) {
            $aliases = self::MODEL_ALIASES[$c['slug']] ?? [mb_strtolower($c['model'])];
            $full = mb_strtolower($this->catalog->carName($c));
            if (str_contains($q, $full)) {
                return true;
            }
            foreach ($aliases as $al) {
                if (str_contains($q, $al)) {
                    return true;
                }
            }

            return false;
        }));
    }
}
