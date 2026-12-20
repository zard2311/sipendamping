@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h3 class="fw-bold text-dark m-0"><i class="bi bi-question-circle-fill text-primary me-2"></i>FAQ &amp; Pusat Bantuan SIPENDAMPING</h3>
            <p class="text-muted m-0">Temukan jawaban cepat seputar akun, pemilihan sasaran, distribusi telur, laporan pendampingan, dan kendala teknis.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary rounded-pill px-4 fw-semibold">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
        </a>
    </div>

    <div class="card card-custom border-0 shadow-sm p-4 mb-4">
        <div class="input-group input-group-lg">
            <span class="input-group-text bg-light border-0"><i class="bi bi-search text-primary"></i></span>
            <input type="text" id="faqSearchInput" class="form-control bg-light border-0" placeholder="Ketik kata kunci pertanyaan (misal: kuota, telur, ganti sasaran, password, PDF)...">
        </div>
    </div>

    @php
        $categories = [
            [
                'title' => '1. Akun, Login & Keamanan Password',
                'icon' => 'bi-shield-lock-fill text-primary',
                'items' => [
                    ['q' => 'Bagaimana cara mengubah kata sandi akun saya?', 'a' => 'Masuk ke menu kanan atas (nama Anda) lalu pilih Profil & Domisili, kemudian isi form Ubah Kata Sandi Akun dengan memenuhi ketentuan Strong Password (minimal 8 karakter, huruf besar, huruf kecil, angka, dan simbol).', 'link' => route('profile.index'), 'link_label' => 'Buka Profil Saya'],
                    ['q' => 'Bagaimana jika saya lupa kata sandi?', 'a' => 'Hubungi Admin Program atau Super Administrator untuk melakukan reset kata sandi melalui menu Kelola User & Password.', 'link' => null, 'link_label' => null],
                ],
            ],
            [
                'title' => '2. Domisili & Pemilihan Sasaran',
                'icon' => 'bi-geo-alt-fill text-danger',
                'items' => [
                    ['q' => 'Mengapa rekomendasi sasaran tidak muncul sesuai tempat tinggal saya?', 'a' => 'Pastikan Anda sudah melengkapi Kabupaten/Kota, Kecamatan, dan Desa/Kelurahan domisili riil pada halaman Profil & Domisili.', 'link' => route('profile.index'), 'link_label' => 'Lengkapi Domisili'],
                    ['q' => 'Bagaimana cara mengganti atau membatalkan sasaran yang sudah dipilih?', 'a' => 'Buka menu Alokasi Wilayah Domisili atau tabel Sasaran Aktif di Dashboard, lalu klik tombol Ganti / Batal untuk melepas sasaran lama dan memilih sasaran pengganti.', 'link' => route('allocations.index'), 'link_label' => 'Buka Alokasi Wilayah'],
                ],
            ],
            [
                'title' => '3. Distribusi Telur & Kunjungan Rumah',
                'icon' => 'bi-egg-fried text-warning',
                'items' => [
                    ['q' => 'Berapa target pemberian telur harian untuk setiap sasaran?', 'a' => 'Setiap sasaran Balita Gizi Kurang maupun Ibu Hamil KEK memiliki target 2 butir telur per hari.', 'link' => route('eggs.index'), 'link_label' => 'Catat Distribusi Telur'],
                    ['q' => 'Kapan saya harus mengisi Log Kunjungan dan Daftar Tilik?', 'a' => 'Setiap kali melakukan kunjungan rumah atau pemantauan langsung, catat pada menu Log Kunjungan dan lengkapi Daftar Tilik untuk merekam perkembangan sasaran.', 'link' => route('visits.index'), 'link_label' => 'Buka Log Kunjungan'],
                ],
            ],
            [
                'title' => '4. Report Summary (PDF & Word)',
                'icon' => 'bi-file-earmark-text-fill text-success',
                'items' => [
                    ['q' => 'Bagaimana cara mengunduh laporan pendampingan dalam format PDF atau Word?', 'a' => 'Buka menu Report Summary di sidebar, lalu pilih tombol Unduh PDF atau Word (.docx) baik per sasaran maupun gabungan seluruh sasaran.', 'link' => route('reports.asn.index'), 'link_label' => 'Buka Report Summary'],
                ],
            ],
            [
                'title' => '5. Impor Data & Monitoring Admin / JPT',
                'icon' => 'bi-bar-chart-fill text-info',
                'items' => [
                    ['q' => 'Mengapa sebagian baris Excel gagal diimpor?', 'a' => 'Gunakan template resmi dari menu Import Data Excel dan pastikan format tanggal lahir serta kolom wajib sesuai petunjuk. Baris dengan tanggal kosong akan otomatis menggunakan tanggal fallback sistem.', 'link' => null, 'link_label' => null],
                ],
            ],
        ];
    @endphp

    <div class="row g-4" id="faqContainer">
        @foreach($categories as $cIdx => $cat)
            <div class="col-12 faq-category-card">
                <div class="card card-custom border-0 shadow-sm p-4">
                    <h5 class="fw-bold text-dark mb-3"><i class="bi {{ $cat['icon'] }} me-2"></i>{{ $cat['title'] }}</h5>
                    <div class="accordion" id="faqAcc{{ $cIdx }}">
                        @foreach($cat['items'] as $iIdx => $item)
                            <div class="accordion-item faq-item border rounded-3 mb-2">
                                <h2 class="accordion-header">
                                    <button class="accordion-button {{ $iIdx > 0 ? 'collapsed' : '' }} fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#faqCol{{ $cIdx }}_{{ $iIdx }}">
                                        {{ $item['q'] }}
                                    </button>
                                </h2>
                                <div id="faqCol{{ $cIdx }}_{{ $iIdx }}" class="accordion-collapse collapse {{ $iIdx === 0 ? 'show' : '' }}" data-bs-parent="#faqAcc{{ $cIdx }}">
                                    <div class="accordion-body text-secondary small">
                                        <p class="mb-2">{{ $item['a'] }}</p>
                                        @if($item['link'])
                                            <a href="{{ $item['link'] }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                                <i class="bi bi-box-arrow-up-right me-1"></i> {{ $item['link_label'] }}
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('faqSearchInput');
    if (!input) return;

    input.addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        document.querySelectorAll('.faq-category-card').forEach(function (card) {
            let visibleInCard = 0;
            card.querySelectorAll('.faq-item').forEach(function (item) {
                const match = q === '' || item.textContent.toLowerCase().includes(q);
                item.style.display = match ? '' : 'none';
                if (match) visibleInCard++;
            });
            card.style.display = visibleInCard > 0 ? '' : 'none';
        });
    });
});
</script>
@endpush
@endsection
