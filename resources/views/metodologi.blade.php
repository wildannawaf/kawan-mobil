@extends('layouts.app')

@section('title', 'Metodologi dan integritas data')
@section('description', 'Cara Kawan Mobil membedakan fakta terverifikasi, estimasi, data demo, dan data yang belum tersedia.')

@section('content')
<div class="container-page pt-10 md:pt-14">
    <p class="label-caps text-ink-2">Integritas data</p>
    <h1 class="mt-2 max-w-[24ch] text-h1-sm md:text-h1">Cara kami menyusun dan memberi label setiap informasi</h1>
    <p class="measure mt-4 text-body-lg text-charcoal">
        Membeli mobil bekas melibatkan uang yang tidak sedikit. Karena itu, Kawan Mobil tidak pernah mencampur fakta resmi, perkiraan pasar, dan contoh prototipe tanpa penanda yang jelas.
    </p>

    <div class="mt-12 max-w-[780px] space-y-14">
        <section aria-labelledby="m-status">
            <x-section-header id="m-status" number="01" label="Empat status data" title="Arti tanda di samping setiap angka" />
            <dl class="mt-5 divide-y divide-line border-b border-line">
                <div class="grid gap-2 py-4 sm:grid-cols-[180px_1fr]">
                    <dt class="label-caps flex items-center gap-2 text-teal-ink"><x-status-mark status="verified" /> Terverifikasi</dt>
                    <dd class="text-body">Angka diambil langsung dari dokumen resmi pabrikan atau regulasi pemerintah yang dapat diperiksa ulang (misalnya kapasitas silinder, dimensi, jumlah tempat duduk standar dari brosur resmi).</dd>
                </div>
                <div class="grid gap-2 py-4 sm:grid-cols-[180px_1fr]">
                    <dt class="label-caps flex items-center gap-2 text-charcoal"><x-status-mark status="estimated" /> Estimasi</dt>
                    <dd class="text-body">Disajikan <strong>selalu dalam bentuk rentang</strong> (bukan satu angka pasti), disertai tanggal pengambilan dan sumber rujukan. Dipakai untuk harga pasar unit bekas, konsumsi BBM pemakaian nyata, pajak tahunan (PKB), dan ongkos servis bengkel.</dd>
                </div>
                <div class="grid gap-2 py-4 sm:grid-cols-[180px_1fr]">
                    <dt class="label-caps flex items-center gap-2 text-demo-ink"><x-status-mark status="demo" /> Data demo</dt>
                    <dd class="text-body">Contoh terstruktur selama tahap prototipe (Fase 4) untuk menguji antarmuka dan alur interaksi. Data berlabel ini fiktif dan <strong>dilarang dipakai untuk keputusan pembelian nyata</strong>.</dd>
                </div>
                <div class="grid gap-2 py-4 sm:grid-cols-[180px_1fr]">
                    <dt class="label-caps flex items-center gap-2 text-ink-2"><x-status-mark status="unavailable" /> Belum ada data</dt>
                    <dd class="text-body">Jika kami belum memiliki sumber yang memadai untuk suatu varian atau suku cadang, kami menulis &ldquo;Belum ada data&rdquo; secara terbuka daripada menebak.</dd>
                </div>
            </dl>
        </section>

        <section aria-labelledby="m-skor">
            <x-section-header id="m-skor" number="02" label="Tanpa skor semu" title="Mengapa tidak ada skor 8,5/10 atau kesehatan 92%?" />
            <div class="measure mt-4 space-y-3 text-body">
                <p>Skor tunggal menyembunyikan konteks. Mobil 7 kursi yang agak boros bisa bernilai sangat baik bagi keluarga besar yang jarang keluar rumah, tetapi buruk bagi pekerja komuter harian.</p>
                <p>Sebagai ganti skor tanpa dasar, kami menggunakan kriteria tertulis yang bisa Anda uji sendiri:</p>
            </div>
            <dl class="mt-4 divide-y divide-line border-y border-line">
                @foreach($impacts as $imp)
                    <div class="grid gap-2 py-3.5 sm:grid-cols-[160px_1fr]">
                        <dt class="font-ui font-semibold text-navy">{{ $impactLabels[$imp] }}</dt>
                        <dd class="text-small text-charcoal">{{ $impactDescriptions[$imp] }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section aria-labelledby="m-batasan">
            <x-section-header id="m-batasan" number="03" label="Batasan tanggung jawab" title="Apa yang tidak bisa dilakukan Kawan Mobil" />
            <ul class="measure mt-4 list-disc space-y-2 pl-5 text-body">
                <li><strong>Bukan penilai unit spesifik.</strong> Dua mobil dengan merek, model, dan tahun yang sama bisa memiliki kondisi yang bertolak belakang tergantung cara pemilik sebelumnya merawat.</li>
                <li><strong>Bukan pengganti mekanik atau inspektor profesional.</strong> Checklist kami membantu pembeli awam menyaring tanda bahaya awal dan menyiapkan pertanyaan, bukan mendiagnosis mesin secara otomatis.</li>
                <li><strong>Perbedaan wilayah pajak.</strong> Angka pajak kendaraan bermotor (PKB) dipengaruhi nilai jual kendaraan dan tarif pajak progresif masing-masing provinsi.</li>
            </ul>
            <p class="mt-6">
                <a href="{{ route('mobil.index') }}" class="font-ui font-semibold text-teal-ink underline underline-offset-4">Kembali ke daftar mobil</a>
            </p>
        </section>
    </div>
</div>
@endsection
