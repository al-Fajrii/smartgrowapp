<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($page_title ?? 'SmartGrow — Hidroponik Pintar Berbasis Mobile') ?></title>
    <meta name="description" content="SmartGrow adalah sistem pemantauan dan otomasi hidroponik pintar berbasis ESP32, Cloud Supabase, dan aplikasi Android APK khusus mobile untuk memantau suhu udara, kelembaban tanah, serta level air tandon secara real-time.">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#188655" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#08120e" media="(prefers-color-scheme: dark)">
    <link rel="icon" type="image/png" href="<?= base_url('assets/icons/icon-192x192.png') ?>">

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- CSS Khusus Website Produk -->
    <link href="<?= base_url('assets/css/website.css') ?>" rel="stylesheet">
</head>

<body>
    <!-- NAVBAR RESPONSIF -->
    <nav class="navbar navbar-expand-lg sticky-top sg-navbar">
        <div class="container">
            <a class="sg-brand" href="#beranda">
                <span class="sg-brand-logo">
                    <img src="<?= base_url('assets/icons/icon-192x192.png') ?>" alt="Logo SmartGrow">
                </span>
                <span>
                    <span class="sg-brand-name">Smart<span class="text-success">Grow</span></span>
                    <span class="sg-brand-sub">Hidroponik Pintar Berbasis Mobile</span>
                </span>
            </a>

            <button class="navbar-toggler sg-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse"
                data-bs-target="#sgNavbarMenu" aria-controls="sgNavbarMenu" aria-expanded="false"
                aria-label="Buka navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="sgNavbarMenu">
                <ul class="navbar-nav ms-auto me-lg-3 align-items-lg-center gap-1">
                    <li class="nav-item"><a class="nav-link sg-nav-link" href="#tentang">Tentang Produk</a></li>
                    <li class="nav-item"><a class="nav-link sg-nav-link" href="#fitur">Fitur Utama</a></li>
                    <li class="nav-item"><a class="nav-link sg-nav-link" href="#cara-pakai">Cara Menggunakan</a></li>
                    <li class="nav-item"><a class="nav-link sg-nav-link" href="#download-apk">Unduh APK</a></li>
                </ul>
                <a href="<?= esc($apk_url) ?>" class="btn-sg-primary btn-sg-nav">
                    <i class="bi bi-android2"></i>
                    <span>Download APK</span>
                </a>
            </div>
        </div>
    </nav>

    <!-- HERO SECTION: KETERANGAN SINGKAT + DOWNLOAD APK + TAMPILAN UTAMA MOBILE -->
    <section id="beranda" class="sg-hero">
        <div class="container">
            <?php if (! empty($apk_error)): ?>
                <div class="alert alert-warning rounded-4 mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= esc($apk_error) ?>
                </div>
            <?php endif; ?>

            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <span class="sg-eyebrow">
                        <i class="bi bi-cpu-fill"></i>
                        <span>IoT Hidroponik &bull; Aplikasi Khusus Mobile Android</span>
                    </span>

                    <h1 class="sg-hero-title">
                        Pantau Kebun Hidroponik <span>Lebih Mudah</span> Langsung dari Ponsel Anda
                    </h1>

                    <p class="sg-hero-lead">
                        <strong>SmartGrow</strong> menggabungkan sensor lingkungan fisik berbasis <strong>ESP32</strong>,
                        sinkronisasi <strong>Cloud Supabase</strong>, dan aplikasi <strong>Android APK</strong> yang dirancang khusus
                        untuk kenyamanan mobile. Pantau <strong>suhu udara</strong>, <strong>kelembaban tanah</strong>,
                        dan <strong>level air tandon</strong> secara real-time di mana saja.
                    </p>

                    <div class="d-flex flex-wrap align-items-center gap-3 sg-hero-actions">
                        <a href="<?= esc($apk_url) ?>" class="btn-sg-primary">
                            <i class="bi bi-download fs-5"></i>
                            <span>Download APK Mobile (<?= esc($apk_size_mb) ?> MB)</span>
                        </a>
                        <a href="<?= esc($mobile_url) ?>" class="btn-sg-outline">
                            <i class="bi bi-phone"></i>
                            <span>Lihat Demo Tampilan Mobile</span>
                        </a>
                    </div>

                    <div class="sg-hero-meta">
                        <div class="sg-meta-item">
                            <i class="bi bi-thermometer-half"></i>
                            <span>Sensor Suhu Udara (°C)</span>
                        </div>
                        <div class="sg-meta-item">
                            <i class="bi bi-moisture"></i>
                            <span>Kelembaban Tanah (%)</span>
                        </div>
                        <div class="sg-meta-item">
                            <i class="bi bi-cloud-check-fill"></i>
                            <span>Cloud Real-Time Mandiri</span>
                        </div>
                    </div>
                </div>

                <!-- TAMPILAN UTAMA APLIKASI MOBILE (PHONE MOCKUP) -->
                <div class="col-lg-6">
                    <div class="phone-stage">
                        <div class="phone-frame" aria-label="Pratinjau Tampilan Utama Aplikasi Mobile SmartGrow">
                            <div class="phone-notch"></div>
                            <div class="phone-screen">
                                <!-- Mock Header -->
                                <div class="mock-header">
                                    <div class="mock-brand">
                                        <span class="mock-brand-icon">
                                            <img src="<?= base_url('assets/icons/icon-192x192.png') ?>" alt="SmartGrow">
                                        </span>
                                        <div>
                                            <div class="fw-bold mock-brand-title">Smart<span class="text-success">Grow</span></div>
                                            <div class="mock-brand-sub">Pemantauan Kebun Hidroponik</div>
                                        </div>
                                    </div>
                                    <span class="mock-online">
                                        <span class="mock-online-dot"></span>
                                        Terhubung
                                    </span>
                                </div>

                                <!-- Mock Body -->
                                <div class="mock-body">
                                    <div class="mock-hero-card">
                                        <div class="d-flex justify-content-between align-items-start gap-2">
                                            <div>
                                                <div class="mock-hero-eyebrow">PROFIL PERAWATAN TANAMAN</div>
                                                <div class="mock-hero-title">Selada Hidroponik</div>
                                            </div>
                                            <span style="background:#fff;color:#112f23;font-size:0.54rem;font-weight:800;padding:3px 7px;border-radius:999px;">
                                                <i class="bi bi-sliders me-1"></i>Pilih
                                            </span>
                                        </div>
                                        <div class="mock-chips">
                                            <span class="mock-chip"><i class="bi bi-check-circle-fill me-1"></i>Semua Kondisi Aman</span>
                                            <span class="mock-chip mock-chip-neutral"><i class="bi bi-lightning-charge-fill me-1"></i>Siram Auto</span>
                                        </div>
                                        <div class="mock-growth-box">
                                            <div class="d-flex justify-content-between align-items-center" style="font-size: 0.56rem;">
                                                <span>Hari ke-15 dari 32 &bull; <strong style="color:#9ef0c0;">Fase Remaja</strong></span>
                                                <span style="color:#d6ffea;font-weight:700;">Panen ±17 hr</span>
                                            </div>
                                            <div class="mock-growth-bar"><span></span></div>
                                        </div>
                                    </div>

                                    <div class="mock-sec-label">
                                        <i class="bi bi-thermometer-half text-success me-1"></i>KONDISI KEBUN SAAT INI
                                    </div>

                                    <div class="mock-grid">
                                        <!-- Kartu Suhu Udara -->
                                        <div class="mock-sensor-card">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <i class="bi bi-thermometer-half text-success" style="font-size: 0.82rem;"></i>
                                                <span style="font-size:0.52rem;color:#607168;font-weight:700;">18–28°C</span>
                                            </div>
                                            <div class="mock-sensor-label">SUHU UDARA</div>
                                            <div class="mock-sensor-val">24.5<small style="font-size:0.65rem;color:#607168;">°C</small></div>
                                            <span class="mock-sensor-pill"><i class="bi bi-check-circle-fill"></i>Suhu Ideal</span>
                                        </div>

                                        <!-- Kartu Kelembaban Tanah -->
                                        <div class="mock-sensor-card">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <i class="bi bi-moisture text-success" style="font-size: 0.82rem;"></i>
                                                <span style="font-size:0.52rem;color:#607168;font-weight:700;">60–80%</span>
                                            </div>
                                            <div class="mock-sensor-label">KELEMBABAN TANAH</div>
                                            <div class="mock-sensor-val">72<small style="font-size:0.65rem;color:#607168;">%</small></div>
                                            <span class="mock-sensor-pill"><i class="bi bi-check-circle-fill"></i>Lembab Ideal</span>
                                        </div>

                                        <!-- Kartu Isi Tangki Air -->
                                        <div class="mock-sensor-card mock-sensor-wide">
                                            <div class="d-flex align-items-center gap-2">
                                                <span style="width:30px;height:30px;border-radius:9px;background:#e5f7ec;color:#188655;display:inline-flex;align-items:center;justify-content:center;">
                                                    <i class="bi bi-droplet-half"></i>
                                                </span>
                                                <div>
                                                    <div class="mock-sensor-label">ISI TANGKI AIR</div>
                                                    <div class="mock-sensor-val" style="font-size:0.9rem;">Penuh</div>
                                                </div>
                                            </div>
                                            <span class="mock-sensor-pill mt-0"><i class="bi bi-droplet-fill"></i>Aman</span>
                                        </div>
                                    </div>

                                    <!-- Mini Grafik Suhu -->
                                    <div class="mock-mini-chart">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="mock-chart-title">GRAFIK SUHU UDARA (24 JAM)</span>
                                            <span style="font-size:0.54rem;font-weight:700;color:#188655;">Live Sync</span>
                                        </div>
                                        <svg class="mock-chart-svg" viewBox="0 0 260 44" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M0 32 C 28 28, 45 20, 75 22 C 105 24, 128 14, 160 16 C 192 18, 220 12, 260 15 L 260 44 L 0 44 Z" fill="rgba(24,134,85,0.14)"/>
                                            <path d="M0 32 C 28 28, 45 20, 75 22 C 105 24, 128 14, 160 16 C 192 18, 220 12, 260 15" stroke="#188655" stroke-width="2.4" stroke-linecap="round"/>
                                            <circle cx="75" cy="22" r="2.8" fill="#188655"/>
                                            <circle cx="160" cy="16" r="2.8" fill="#188655"/>
                                            <circle cx="256" cy="15" r="3.2" fill="#0e6240"/>
                                        </svg>
                                    </div>
                                </div>

                                <!-- Mock Bottom Nav -->
                                <div class="mock-bottom-nav">
                                    <div class="mock-nav-btn active"><i class="bi bi-house-door-fill"></i><span>Beranda</span></div>
                                    <div class="mock-nav-btn"><i class="bi bi-clock-history"></i><span>Riwayat</span></div>
                                    <div class="mock-nav-btn"><i class="bi bi-sliders"></i><span>Kontrol</span></div>
                                    <div class="mock-nav-btn"><i class="bi bi-gear"></i><span>Pengaturan</span></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- KETERANGAN PRODUK -->
    <section id="tentang" class="sg-section sg-section-alt">
        <div class="container">
            <div class="row align-items-center g-4">
                <div class="col-lg-6">
                    <div class="sg-section-kicker">Keterangan Produk</div>
                    <h2 class="sg-section-title">Solusi Hidroponik Modern yang Dirancang Khusus untuk Kenyamanan Mobile</h2>
                    <p class="sg-section-desc mb-3">
                        <strong>SmartGrow</strong> adalah ekosistem perangkat keras dan aplikasi mobile pintar untuk membantu pekebun rumah tangga maupun pegiat urban farming menjaga lingkungan tumbuh tanaman hidroponik secara otomatis, presisi, dan mudah dipahami.
                    </p>
                    <p class="sg-section-desc mb-0">
                        Aplikasi mobile Android-nya berjalan <strong>mandiri langsung ke Supabase Cloud</strong> tanpa perlu menyalakan komputer atau server lokal. Cukup hubungkan perangkat <strong>ESP32</strong> ke Wi-Fi, dan seluruh data suhu udara, kelembaban media tanam, serta kondisi tandon air langsung tersinkronisasi ke genggaman Anda.
                    </p>

                    <div class="sg-stat-strip">
                        <div class="sg-stat-box">
                            <strong>3 Sensor</strong>
                            <span>Suhu, Tanah &amp; Air</span>
                        </div>
                        <div class="sg-stat-box">
                            <strong>24 Jam</strong>
                            <span>Pantauan Real-Time</span>
                        </div>
                        <div class="sg-stat-box">
                            <strong>100%</strong>
                            <span>Mandiri Cloud APK</span>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="sg-about-card">
                        <h3 class="h5 fw-bold mb-3" style="color: var(--sg-forest);">
                            <i class="bi bi-diagram-3-fill text-success me-2"></i>Arsitektur &amp; Komponen Sistem
                        </h3>
                        <ul class="list-unstyled d-flex flex-column gap-3 mb-0">
                            <li class="d-flex align-items-start gap-3">
                                <span class="sg-feature-icon mb-0 flex-shrink-0" style="width:42px;height:42px;font-size:1.1rem;">
                                    <i class="bi bi-motherboard"></i>
                                </span>
                                <div>
                                    <div class="fw-bold" style="font-size:0.94rem;">Node Perangkat Fisik ESP32</div>
                                    <div class="text-muted" style="font-size:0.84rem;">Membaca sensor <strong>Suhu Udara (DHT22)</strong>, <strong>Kelembaban Tanah Kapasitif</strong>, dan <strong>Float Switch Level Air</strong>, sekaligus menggerakkan relay pompa penyiraman &amp; lampu tanam.</div>
                                </div>
                            </li>
                            <li class="d-flex align-items-start gap-3">
                                <span class="sg-feature-icon mb-0 flex-shrink-0" style="width:42px;height:42px;font-size:1.1rem;">
                                    <i class="bi bi-cloud-check"></i>
                                </span>
                                <div>
                                    <div class="fw-bold" style="font-size:0.94rem;">Supabase PostgreSQL Cloud</div>
                                    <div class="text-muted" style="font-size:0.84rem;">Menyimpan log sensor 24 jam, ringkasan historis bulanan (30 hari), preset tanaman, dan status kontrol aktuator dengan keamanan Row Level Security (RLS) &amp; SHA-256 token.</div>
                                </div>
                            </li>
                            <li class="d-flex align-items-start gap-3">
                                <span class="sg-feature-icon mb-0 flex-shrink-0" style="width:42px;height:42px;font-size:1.1rem;">
                                    <i class="bi bi-phone-fill"></i>
                                </span>
                                <div>
                                    <div class="fw-bold" style="font-size:0.94rem;">Aplikasi Khusus Mobile Android (APK)</div>
                                    <div class="text-muted" style="font-size:0.84rem;">Antarmuka UI/UX yang dirancang 100% khusus untuk layar sentuh ponsel dengan navigasi bawah yang ringkas, cepat, dan ramah pengguna.</div>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FITUR-FITUR UTAMA PRODUK IoT HIDROPONIK -->
    <section id="fitur" class="sg-section">
        <div class="container">
            <div class="text-center mx-auto mb-5" style="max-width: 680px;">
                <div class="sg-section-kicker">Fitur Utama</div>
                <h2 class="sg-section-title">Semua yang Dibutuhkan untuk Merawat Kebun Hidroponik Pintar</h2>
                <p class="sg-section-desc mx-auto">
                    Dirancang agar praktis dipakai sehari-hari—tanpa istilah teknis yang rumit, cukup pantau indikator warna dan biarkan otomasi bekerja.
                </p>
            </div>

            <div class="row g-4">
                <div class="col-md-6 col-lg-4">
                    <div class="sg-feature-card">
                        <span class="sg-feature-icon"><i class="bi bi-thermometer-half"></i></span>
                        <h3 class="sg-feature-title">Pemantauan Suhu Udara Real-Time</h3>
                        <p class="sg-feature-text">
                            Memantau suhu udara sekitar tajuk tanaman (°C) secara langsung dan memberi peringatan otomatis apabila suhu terlalu panas atau terlalu dingin dari rentang ideal tanaman.
                        </p>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4">
                    <div class="sg-feature-card">
                        <span class="sg-feature-icon"><i class="bi bi-moisture"></i></span>
                        <h3 class="sg-feature-title">Kelembaban Tanah &amp; Siram Otomatis</h3>
                        <p class="sg-feature-text">
                            Sensor kelembaban media tanam (%) terhubung langsung dengan pompa penyiraman mode AUTO ber-histeresis aman—otomatis menyiram saat kering dan berhenti saat cukup lembab.
                        </p>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4">
                    <div class="sg-feature-card">
                        <span class="sg-feature-icon"><i class="bi bi-droplet-half"></i></span>
                        <h3 class="sg-feature-title">Sensor Tangki Air &amp; Auto-Cutoff</h3>
                        <p class="sg-feature-text">
                            Memantau isi tangki air (Penuh, Menipis, Habis) dan dilengkapi pelindung otomatis yang segera mematikan pompa ketika tangki kosong agar pompa tidak terbakar.
                        </p>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4">
                    <div class="sg-feature-card">
                        <span class="sg-feature-icon"><i class="bi bi-graph-up-arrow"></i></span>
                        <h3 class="sg-feature-title">Grafik Dual-Rentang 24 Jam &amp; 1 Bulan</h3>
                        <p class="sg-feature-text">
                            Visualisasi grafik interaktif untuk tren Suhu Udara (°C) dan Kelembaban Tanah (%) selama 24 jam terakhir maupun ringkasan rata-rata harian hingga 30 hari.
                        </p>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4">
                    <div class="sg-feature-card">
                        <span class="sg-feature-icon"><i class="bi bi-patch-check-fill"></i></span>
                        <h3 class="sg-feature-title">Preset Riset, Preset Kustom &amp; HST</h3>
                        <p class="sg-feature-text">
                            Tersedia katalog preset teruji riset (Selada, Pakcoy, Stroberi) serta fitur buat/edit/hapus Preset Kustom sendiri, lengkap dengan kalender Hari Setelah Tanam (HST) &amp; hitung mundur panen.
                        </p>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4">
                    <div class="sg-feature-card">
                        <span class="sg-feature-icon"><i class="bi bi-brightness-high-fill"></i></span>
                        <h3 class="sg-feature-title">Jadwal Lampu WIB &amp; Pengingat Kuras</h3>
                        <p class="sg-feature-text">
                            Atur jam nyala dan istirahat gelap lampu tanam otomatis sesuai waktu WIB, ditambah pengingat berkala kuras air tandon (10/14/21/30 hari) agar tanaman selalu segar.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CARA MENGGUNAKAN PRODUK -->
    <section id="cara-pakai" class="sg-section sg-section-alt">
        <div class="container">
            <div class="text-center mx-auto mb-5" style="max-width: 680px;">
                <div class="sg-section-kicker">Cara Menggunakan Produk</div>
                <h2 class="sg-section-title">Mulai Berkebun Pintar Hanya dalam 4 Langkah Mudah</h2>
                <p class="sg-section-desc mx-auto">
                    Ikuti panduan singkat berikut untuk menghubungkan perangkat IoT SmartGrow dengan aplikasi Android di ponsel Anda.
                </p>
            </div>

            <div class="row g-4">
                <div class="col-sm-6 col-lg-3">
                    <div class="sg-step-card">
                        <span class="sg-step-num">1</span>
                        <h3 class="sg-step-title">Pasang &amp; Nyalakan Perangkat</h3>
                        <p class="sg-step-desc">
                            Letakkan sensor suhu udara (DHT22) di sekitar tajuk tanaman, tancapkan probe kelembaban tanah di media akar, pasang pelampung di tandon air, lalu nyalakan ESP32 ke Wi-Fi.
                        </p>
                    </div>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <div class="sg-step-card">
                        <span class="sg-step-num">2</span>
                        <h3 class="sg-step-title">Download &amp; Install APK</h3>
                        <p class="sg-step-desc">
                            Unduh file <strong>SmartGrow-Mobile.apk</strong> melalui tombol di halaman ini, lalu pasang di smartphone Android Anda. Tidak perlu konfigurasi server lokal.
                        </p>
                    </div>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <div class="sg-step-card">
                        <span class="sg-step-num">3</span>
                        <h3 class="sg-step-title">Pilih Tanaman &amp; Atur Jadwal</h3>
                        <p class="sg-step-desc">
                            Buka menu <strong>Kontrol</strong> di aplikasi mobile, pilih preset tanaman (Selada, Pakcoy, Stroberi, atau buat Preset Kustom), atur tanggal mulai tanam &amp; jadwal lampu WIB.
                        </p>
                    </div>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <div class="sg-step-card">
                        <span class="sg-step-num">4</span>
                        <h3 class="sg-step-title">Pantau Otomatis 24 Jam</h3>
                        <p class="sg-step-desc">
                            Pantau suhu udara, kelembaban tanah, level air tangki, grafik 24 jam/1 bulan, dan pengingat kuras tandon langsung dari layar ponsel Anda kapan pun dan di mana pun.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- DOWNLOAD APK SECTION -->
    <section id="download-apk" class="sg-section">
        <div class="container">
            <div class="sg-download-banner">
                <div class="row align-items-center g-4">
                    <div class="col-lg-8">
                        <div class="fw-bold text-uppercase mb-2" style="font-size: 0.74rem; letter-spacing: 0.08em; color: #8ce0b3;">
                            Aplikasi Khusus Mobile Android
                        </div>
                        <h2 class="fw-bold mb-2" style="font-size: clamp(1.5rem, 2.8vw, 2.2rem); letter-spacing: -0.025em;">
                            Siap Mengendalikan Kebun Hidroponik dari Ponsel Anda?
                        </h2>
                        <p class="mb-0" style="color: rgba(246, 255, 249, 0.85); font-size: 0.94rem; line-height: 1.65; max-width: 600px;">
                            Unduh APK resmi <strong>SmartGrow</strong> yang didesain khusus untuk antarmuka mobile dengan fitur pemantauan Suhu Udara, Kelembaban Tanah, dan Kontrol Otomasi penuh.
                        </p>

                        <div class="sg-download-pills">
                            <span class="sg-download-pill"><i class="bi bi-android2"></i>Android 8.0+</span>
                            <span class="sg-download-pill"><i class="bi bi-hdd"></i>Ukuran: <?= esc($apk_size_mb) ?> MB</span>
                            <span class="sg-download-pill"><i class="bi bi-calendar-check"></i>Diperbarui: <?= esc($apk_updated) ?></span>
                            <span class="sg-download-pill"><i class="bi bi-shield-check"></i>Direct Cloud Sync</span>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-3 sg-download-actions">
                            <a href="<?= esc($apk_url) ?>" class="btn-sg-light">
                                <i class="bi bi-download fs-5"></i>
                                <span>Download SmartGrow APK Sekarang</span>
                            </a>
                            <a href="<?= esc($mobile_url) ?>" class="btn-sg-ghost-light">
                                <i class="bi bi-phone"></i>
                                <span>Coba Preview Mobile Web</span>
                            </a>
                        </div>
                    </div>

                    <div class="col-lg-4 text-center d-none d-lg-block">
                        <div class="d-inline-flex flex-column align-items-center justify-content-center p-4 rounded-4"
                            style="background: rgba(255,255,255,0.08); border: 1px solid rgba(158,240,192,0.25); min-width: 220px;">
                            <img src="<?= base_url('assets/icons/icon-192x192.png') ?>" alt="Ikon Aplikasi SmartGrow"
                                style="width: 84px; height: 84px; border-radius: 20px; background: #fff; padding: 6px; box-shadow: 0 10px 24px rgba(0,0,0,0.22);"
                                class="mb-3">
                            <div class="fw-bold" style="font-size: 1rem;">SmartGrow</div>
                            <small style="color: #9ef0c0; font-weight: 600;">Mobile APK Edition</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="sg-footer">
        <div class="container">
            <div class="d-flex flex-column flex-md-row align-items-center justify-content-between gap-2 text-center text-md-start">
                <div class="fw-semibold">
                    &copy; <?= date('Y') ?> <strong style="color: var(--sg-forest);">SmartGrow</strong> — Sistem Hidroponik Pintar Berbasis ESP32, Supabase Cloud &amp; Android APK.
                </div>
                <div class="d-flex align-items-center gap-3">
                    <a href="#tentang" class="text-decoration-none text-muted fw-semibold">Produk</a>
                    <a href="#fitur" class="text-decoration-none text-muted fw-semibold">Fitur</a>
                    <a href="#cara-pakai" class="text-decoration-none text-muted fw-semibold">Panduan</a>
                    <a href="<?= esc($apk_url) ?>" class="text-decoration-none text-success fw-bold">Download APK</a>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
