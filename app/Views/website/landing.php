<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($page_title ?? 'SmartGrow — Pemantau & Otomasi Kebun Hidroponik untuk Android') ?></title>
    <meta name="description" content="SmartGrow menghubungkan sensor suhu udara, kelembaban media tanam, dan pelampung tandon ESP32 langsung ke aplikasi Android Anda tanpa server lokal.">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#f4f1ea" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#111613" media="(prefers-color-scheme: dark)">
    <link rel="icon" type="image/png" href="<?= base_url('assets/icons/icon-192x192.png') ?>">

    <!-- Tipografi Berkarakter: Plus Jakarta Sans + JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap Grid & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Design System Editorial SmartGrow -->
    <link href="<?= base_url('assets/css/website.css') ?>" rel="stylesheet">

    <!-- Terapkan preferensi tema sebelum render untuk mencegah flicker -->
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('smartgrow_web_theme');
                if (saved === 'dark' || saved === 'light') {
                    document.documentElement.setAttribute('data-theme', saved);
                }
            } catch (e) {}
        })();
    </script>
</head>

<body>
    <a href="#konten-utama" class="skip-link">Lewati ke konten utama</a>

    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg sticky-top sg-navbar" aria-label="Navigasi utama">
        <div class="container">
            <a class="sg-brand" href="#beranda">
                <span class="sg-brand-logo">
                    <img src="<?= base_url('assets/icons/icon-192x192.png') ?>" alt="Logo SmartGrow">
                </span>
                <span>
                    <span class="sg-brand-name">Smart<span class="sg-brand-accent">Grow</span></span>
                    <span class="sg-brand-sub">Aplikasi Hidroponik Android</span>
                </span>
            </a>

            <div class="d-flex align-items-center gap-2 d-lg-none">
                <button type="button" class="sg-icon-btn" id="themeToggleMobile" onclick="toggleSiteTheme()"
                    aria-label="Ganti mode terang atau gelap" title="Ganti tema">
                    <i class="bi bi-circle-half"></i>
                </button>
                <button class="navbar-toggler sg-toggler shadow-none" type="button" data-bs-toggle="collapse"
                    data-bs-target="#sgNavbarMenu" aria-controls="sgNavbarMenu" aria-expanded="false"
                    aria-label="Buka menu navigasi">
                    <i class="bi bi-list fs-4"></i>
                </button>
            </div>

            <div class="collapse navbar-collapse" id="sgNavbarMenu">
                <ul class="navbar-nav ms-auto me-lg-3 align-items-lg-center gap-1">
                    <li class="nav-item"><a class="nav-link sg-nav-link" href="#fitur">Fitur</a></li>
                    <li class="nav-item"><a class="nav-link sg-nav-link" href="#spesifikasi">Perangkat</a></li>
                    <li class="nav-item"><a class="nav-link sg-nav-link" href="#cara-pakai">Cara Pakai</a></li>
                    <li class="nav-item"><a class="nav-link sg-nav-link" href="#unduh">Unduh APK</a></li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="sg-icon-btn d-none d-lg-inline-flex" id="themeToggleDesktop"
                        onclick="toggleSiteTheme()" aria-label="Ganti mode terang atau gelap" title="Ganti tema">
                        <i class="bi bi-circle-half"></i>
                    </button>
                    <a href="<?= esc($apk_url) ?>" class="btn-sg-primary btn-sg-nav" onclick="handleApkDownloadClick()">
                        <i class="bi bi-android2"></i>
                        <span>Unduh APK</span>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <main id="konten-utama">
        <!-- HERO: EDITORIAL SPLIT + INTERACTIVE PHONE PREVIEW -->
        <section id="beranda" class="sg-hero">
            <div class="container">
                <?php if (! empty($apk_error)): ?>
                    <div class="alert alert-warning rounded-3 mb-4" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= esc($apk_error) ?>
                    </div>
                <?php endif; ?>

                <div class="row align-items-center g-5">
                    <div class="col-lg-6">
                        <div class="sg-tag-line">
                            <span>ANDROID APK</span>
                            <span>&bull;</span>
                            <span>ESP32 + SUPABASE CLOUD</span>
                        </div>

                        <h1 class="sg-hero-title">
                            Kebun hidroponik tetap terpantau, bahkan saat Anda jauh dari rumah.
                        </h1>

                        <p class="sg-hero-lead">
                            SmartGrow membaca <strong>suhu udara</strong>, <strong>kelembaban media tanam</strong>, dan
                            <strong>level air tandon</strong> langsung ke ponsel Android Anda. Pompa menyiram otomatis saat media
                            kering, lampu menyala sesuai jam WIB, dan pompa langsung berhenti jika air tandon habis.
                        </p>

                        <div class="d-flex flex-wrap align-items-center gap-2 sg-hero-actions">
                            <a href="<?= esc($apk_url) ?>" class="btn-sg-primary" id="heroDownloadBtn" onclick="handleApkDownloadClick()">
                                <i class="bi bi-download"></i>
                                <span>Unduh APK Android (<?= esc($apk_size_mb) ?> MB)</span>
                            </a>
                            <a href="<?= esc($mobile_url) ?>" class="btn-sg-secondary">
                                <i class="bi bi-phone"></i>
                                <span>Buka Demo Web Mobile</span>
                            </a>
                        </div>

                        <div class="sg-download-footnote">
                            <span>Android 8.0+</span>
                            <span>&bull;</span>
                            <span>Update <?= esc($apk_updated) ?></span>
                            <span>&bull;</span>
                            <span>Tanpa XAMPP / Server Lokal</span>
                        </div>

                        <!-- Edge Case UX: Catatan otomatis jika dibuka dari iPhone/iOS -->
                        <div class="sg-platform-notice d-none" id="iosNoticeBox" role="status">
                            <i class="bi bi-info-circle-fill me-1"></i>
                            Anda membuka dari perangkat <strong>iOS/iPhone</strong>. File <code>.apk</code> hanya berjalan di Android—gunakan
                            <a href="<?= esc($mobile_url) ?>">Demo Web Mobile</a> untuk langsung memantau kebun di Safari.
                        </div>
                    </div>

                    <!-- INTERACTIVE PHONE PREVIEW -->
                    <div class="col-lg-6">
                        <div class="preview-wrap">
                            <div class="preview-switcher" role="tablist" aria-label="Pilih simulasi tampilan aplikasi">
                                <button type="button" class="preview-tab active" role="tab" aria-selected="true"
                                    id="tabPreviewNormal" onclick="setPhonePreview('normal')">
                                    Kondisi Normal
                                </button>
                                <button type="button" class="preview-tab" role="tab" aria-selected="false"
                                    id="tabPreviewAlert" onclick="setPhonePreview('alert')">
                                    Suhu Panas (33.5°C)
                                </button>
                                <button type="button" class="preview-tab" role="tab" aria-selected="false"
                                    id="tabPreviewControl" onclick="setPhonePreview('control')">
                                    Menu Kontrol
                                </button>
                            </div>

                            <div class="phone-device" aria-label="Pratinjau interaktif tampilan utama aplikasi mobile SmartGrow">
                                <div class="phone-speaker"></div>
                                <div class="phone-viewport">
                                    <!-- Topbar -->
                                    <div class="mock-topbar">
                                        <div class="mock-brand">
                                            <span class="mock-brand-icon">
                                                <img src="<?= base_url('assets/icons/icon-192x192.png') ?>" alt="SmartGrow">
                                            </span>
                                            <div>
                                                <div class="mock-brand-title">Smart<span style="color:#1e6b43;">Grow</span></div>
                                                <div class="mock-brand-sub" id="mockHeaderSub">Pemantauan Kebun Hidroponik</div>
                                            </div>
                                        </div>
                                        <span class="mock-pill-live"><i></i>Terhubung</span>
                                    </div>

                                    <!-- Screen: Beranda (Normal / Alert) -->
                                    <div class="mock-body" id="mockPaneHome">
                                        <div class="mock-alert-strip d-none" id="mockAlertBanner">
                                            <i class="bi bi-exclamation-triangle-fill"></i>
                                            <span>Suhu udara terlalu panas (33.5°C) &bull; Air tandon menipis</span>
                                        </div>

                                        <div class="mock-plant-card">
                                            <div class="mock-plant-eyebrow">PROFIL TANAMAN AKTIF</div>
                                            <div class="mock-plant-name">Selada Hidroponik</div>
                                            <div class="mock-progress-row">
                                                <span>Hari ke-15 / 32 &bull; Fase Remaja</span>
                                                <strong style="color:#96cfa9;">Panen ±17 hr</strong>
                                            </div>
                                            <div class="mock-progress-track">
                                                <div class="mock-progress-fill"></div>
                                            </div>
                                        </div>

                                        <div class="mock-sensor-grid">
                                            <div class="mock-sensor-box" id="mockCardTemp">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <i class="bi bi-thermometer-half" style="color:#1e6b43;"></i>
                                                    <span class="font-mono-sg" style="font-size:0.52rem;color:#5f6d65;">18–28°C</span>
                                                </div>
                                                <div class="mock-sensor-k">SUHU UDARA</div>
                                                <div class="mock-sensor-v" id="mockValTemp">24.5°C</div>
                                                <span class="mock-status-tag" id="mockTagTemp">Suhu Ideal</span>
                                            </div>

                                            <div class="mock-sensor-box" id="mockCardMoist">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <i class="bi bi-moisture" style="color:#1e6b43;"></i>
                                                    <span class="font-mono-sg" style="font-size:0.52rem;color:#5f6d65;">60–80%</span>
                                                </div>
                                                <div class="mock-sensor-k">KELEMBABAN TANAH</div>
                                                <div class="mock-sensor-v" id="mockValMoist">72%</div>
                                                <span class="mock-status-tag" id="mockTagMoist">Lembab Ideal</span>
                                            </div>

                                            <div class="mock-sensor-box is-wide" id="mockCardWater">
                                                <div>
                                                    <div class="mock-sensor-k">ISI TANGKI AIR</div>
                                                    <div class="mock-sensor-v" id="mockValWater" style="font-size:0.9rem;">Penuh</div>
                                                </div>
                                                <span class="mock-status-tag mt-0" id="mockTagWater">Aman</span>
                                            </div>
                                        </div>

                                        <div style="background:#fff;border:1px solid #e1e7e3;border-radius:12px;padding:8px 10px;">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span style="font-size:0.56rem;font-weight:800;color:#171f1a;">TREN SUHU UDARA (24 JAM)</span>
                                                <span class="font-mono-sg" style="font-size:0.54rem;color:#1e6b43;" id="mockChartLabel">24.5°C</span>
                                            </div>
                                            <svg viewBox="0 0 260 40" width="100%" height="38" fill="none" aria-hidden="true">
                                                <path id="mockChartPath" d="M0 28 C 35 25, 65 18, 100 20 C 135 22, 175 14, 215 17 C 235 19, 248 16, 260 15" stroke="#1e6b43" stroke-width="2.2" stroke-linecap="round"/>
                                            </svg>
                                        </div>
                                    </div>

                                    <!-- Screen: Kontrol -->
                                    <div class="mock-body d-none" id="mockPaneControl">
                                        <div style="font-size:0.58rem;font-weight:800;color:#5f6d65;margin-bottom:6px;">PERALATAN KEBUN</div>
                                        <div class="mock-control-row">
                                            <div>
                                                <div style="font-size:0.74rem;font-weight:800;color:#171f1a;">Pompa Penyiraman</div>
                                                <div style="font-size:0.58rem;color:#1e6b43;font-weight:600;">Siaga Otomatis (Aktif &lt; 60%)</div>
                                            </div>
                                            <span class="mock-auto-pill">AUTO</span>
                                        </div>

                                        <div class="mock-control-row">
                                            <div>
                                                <div style="font-size:0.74rem;font-weight:800;color:#171f1a;">Lampu Tanam</div>
                                                <div style="font-size:0.58rem;color:#5f6d65;font-weight:600;">Terjadwal 06:00–20:00 WIB</div>
                                            </div>
                                            <span class="mock-auto-pill">AUTO</span>
                                        </div>

                                        <div style="font-size:0.58rem;font-weight:800;color:#5f6d65;margin:10px 0 6px;">PRESET TANAMAN</div>
                                        <div class="mock-control-row" style="background:#163022;border-color:#1e6b43;color:#fff;">
                                            <div>
                                                <div style="font-size:0.74rem;font-weight:800;">Selada Hidroponik</div>
                                                <div class="font-mono-sg" style="font-size:0.56rem;color:#96cfa9;">18–28°C &bull; Tanah 60–80%</div>
                                            </div>
                                            <span style="font-size:0.56rem;font-weight:700;background:#1e6b43;padding:3px 7px;border-radius:999px;">Dipakai</span>
                                        </div>
                                        <div class="mock-control-row">
                                            <div>
                                                <div style="font-size:0.74rem;font-weight:800;color:#171f1a;">Pakcoy Hidroponik</div>
                                                <div class="font-mono-sg" style="font-size:0.56rem;color:#5f6d65;">18–28°C &bull; Tanah 60–78%</div>
                                            </div>
                                            <span style="font-size:0.56rem;font-weight:700;color:#5f6d65;">Pilih</span>
                                        </div>
                                        <div class="mock-control-row">
                                            <div>
                                                <div style="font-size:0.74rem;font-weight:800;color:#171f1a;">Stroberi Hidroponik</div>
                                                <div class="font-mono-sg" style="font-size:0.56rem;color:#5f6d65;">16–25°C &bull; Tanah 55–75%</div>
                                            </div>
                                            <span style="font-size:0.56rem;font-weight:700;color:#5f6d65;">Pilih</span>
                                        </div>
                                    </div>

                                    <!-- Bottom Nav -->
                                    <div class="mock-bottom-bar">
                                        <button type="button" class="mock-tab-btn active" id="mockNavHome" onclick="setPhonePreview('normal')">
                                            <i class="bi bi-house-door-fill"></i><span>Beranda</span>
                                        </button>
                                        <button type="button" class="mock-tab-btn" id="mockNavAlert" onclick="setPhonePreview('alert')">
                                            <i class="bi bi-exclamation-circle"></i><span>Peringatan</span>
                                        </button>
                                        <button type="button" class="mock-tab-btn" id="mockNavCtrl" onclick="setPhonePreview('control')">
                                            <i class="bi bi-sliders"></i><span>Kontrol</span>
                                        </button>
                                        <button type="button" class="mock-tab-btn" onclick="setPhonePreview('normal')">
                                            <i class="bi bi-gear"></i><span>Pengaturan</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- FITUR UTAMA (BENTO GRID ASIMETRIS) -->
        <section id="fitur" class="sg-section sg-section-surface">
            <div class="container">
                <div class="mb-4">
                    <div class="sg-section-label">Fitur Utama</div>
                    <h2 class="sg-section-heading">Apa yang dikerjakan SmartGrow setiap hari</h2>
                    <p class="sg-section-sub">
                        Fokus pada tiga sensor paling menentukan di kebun hidroponik rumahan—tanpa menu rumit atau istilah laboratorium.
                    </p>
                </div>

                <div class="row g-3">
                    <!-- Bento Besar 1 (7 col) -->
                    <div class="col-lg-7">
                        <div class="bento-card">
                            <div>
                                <div class="bento-eyebrow"><i class="bi bi-thermometer-half"></i>PEMANTAUAN IKLIM MIKRO</div>
                                <h3 class="bento-title">Suhu udara &amp; kelembaban media dibaca real-time</h3>
                                <p class="bento-desc">
                                    Begitu suhu sekitar tajuk melewati batas ideal tanaman (misalnya di atas 28°C untuk selada) atau media tanam mulai mengering, kartu indikator langsung berubah warna dan mengirim peringatan di beranda aplikasi.
                                </p>
                            </div>
                            <div class="range-demo-box">
                                <div class="range-bar-row">
                                    <div class="d-flex justify-content-between font-mono-sg" style="font-size:0.74rem;">
                                        <span>Suhu Udara Ideal</span>
                                        <strong>18.0°C – 28.0°C</strong>
                                    </div>
                                    <div class="range-bar-track">
                                        <span class="range-bar-zone" style="left:28%;width:42%;"></span>
                                    </div>
                                </div>
                                <div class="range-bar-row">
                                    <div class="d-flex justify-content-between font-mono-sg" style="font-size:0.74rem;">
                                        <span>Kelembaban Media Ideal</span>
                                        <strong>60% – 80%</strong>
                                    </div>
                                    <div class="range-bar-track">
                                        <span class="range-bar-zone" style="left:60%;width:22%;"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Bento Besar 2 (5 col, Moss Highlight) -->
                    <div class="col-lg-5">
                        <div class="bento-card bento-card-moss">
                            <div>
                                <div class="bento-eyebrow"><i class="bi bi-shield-fill-check"></i>PROTEKSI PERANGKAT</div>
                                <h3 class="bento-title">Pompa otomatis menyiram &amp; anti terbakar</h3>
                                <p class="bento-desc">
                                    Pada mode <strong>AUTO</strong>, pompa menyala saat kelembaban turun di bawah batas minimum dan berhenti di batas maksimum (histeresis). Jika pelampung tandon mendeteksi air <strong>Habis (Empty)</strong>, pompa langsung diputus otomatis.
                                </p>
                            </div>
                            <div class="mt-4 pt-3" style="border-top:1px solid rgba(255,255,255,0.14);font-family:var(--font-mono);font-size:0.75rem;color:#96cfa9;">
                                Air = Empty &rarr; Relay Pompa OFF (Auto-Cutoff)
                            </div>
                        </div>
                    </div>

                    <!-- Baris Bawah: 3 Kolom -->
                    <div class="col-md-4">
                        <div class="bento-card">
                            <div>
                                <div class="bento-eyebrow"><i class="bi bi-graph-up"></i>RIWAYAT 24H / 30D</div>
                                <h3 class="bento-title">Grafik 24 jam &amp; rekap 1 bulan</h3>
                                <p class="bento-desc">
                                    Bandingkan fluktuasi suhu udara (°C) dan kelembaban tanah (%) per jam selama 24 jam terakhir atau lihat rata-rata hariannya hingga 30 hari.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="bento-card">
                            <div>
                                <div class="bento-eyebrow"><i class="bi bi-calendar2-check"></i>PRESET &amp; HST</div>
                                <h3 class="bento-title">Preset riset, preset kustom &amp; hitung panen</h3>
                                <p class="bento-desc">
                                    Pilih profil siap pakai atau buat racikan batas suhu &amp; kelembaban sendiri. Kalender Hari Setelah Tanam (HST) otomatis menghitung estimasi tanggal panen.
                                </p>
                            </div>
                            <div class="preset-chips-row">
                                <span class="preset-chip">Selada • 32 hr</span>
                                <span class="preset-chip">Pakcoy • 28 hr</span>
                                <span class="preset-chip">Stroberi • 65 hr</span>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="bento-card">
                            <div>
                                <div class="bento-eyebrow"><i class="bi bi-brightness-high"></i>JADWAL &amp; PERAWATAN</div>
                                <h3 class="bento-title">Timer lampu WIB &amp; pengingat kuras tandon</h3>
                                <p class="bento-desc">
                                    Atur jam nyala dan istirahat gelap lampu tanam sesuai waktu WIB, ditambah pengingat ganti air tandon berkala (10, 14, 21, atau 30 hari).
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- KETERANGAN PRODUK & SPESIFIKASI PERANGKAT -->
        <section id="spesifikasi" class="sg-section">
            <div class="container">
                <div class="row align-items-start g-4">
                    <div class="col-lg-5">
                        <div class="sg-section-label">Tentang Produk</div>
                        <h2 class="sg-section-heading">Bekerja mandiri langsung ke Cloud, tanpa komputer menyala</h2>
                        <p class="bento-desc mb-3">
                            Berbeda dengan sistem pemantauan lokal yang mewajibkan laptop atau XAMPP terus aktif, perangkat <strong>ESP32</strong> SmartGrow mengirim data sensor langsung ke <strong>Supabase PostgreSQL Cloud</strong> lewat Wi-Fi.
                        </p>
                        <p class="bento-desc mb-0">
                            Aplikasi <strong>Android APK</strong> di ponsel Anda membaca dan mengirim perintah kontrol ke Cloud yang sama dengan proteksi token SHA-256 dan Row Level Security (RLS), sehingga kebun tetap bisa dicek dari kantor atau luar kota.
                        </p>
                    </div>

                    <div class="col-lg-7">
                        <div class="spec-table-card">
                            <div class="spec-row">
                                <span class="spec-key">Mikrokontroler</span>
                                <span class="spec-val font-mono-sg">ESP32 (Wi-Fi + NTP WIB)</span>
                            </div>
                            <div class="spec-row">
                                <span class="spec-key">Sensor Suhu Udara</span>
                                <span class="spec-val font-mono-sg">DHT22 / DHT11 (GPIO 4)</span>
                            </div>
                            <div class="spec-row">
                                <span class="spec-key">Sensor Kelembaban Media</span>
                                <span class="spec-val font-mono-sg">Capacitive Soil v1.2 (GPIO 32 / ADC1)</span>
                            </div>
                            <div class="spec-row">
                                <span class="spec-key">Sensor Level Air Tandon</span>
                                <span class="spec-val font-mono-sg">Dual Float Switch Low &amp; Empty (GPIO 18, 19)</span>
                            </div>
                            <div class="spec-row">
                                <span class="spec-key">Kontrol Aktuator</span>
                                <span class="spec-val font-mono-sg">Relay 2-Ch: Pompa (GPIO 26) &amp; Lampu (GPIO 27)</span>
                            </div>
                            <div class="spec-row">
                                <span class="spec-key">Aplikasi Mobile</span>
                                <span class="spec-val font-mono-sg">Android APK (Capacitor) &bull; Direct Cloud Sync</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- CARA MENGGUNAKAN PRODUK -->
        <section id="cara-pakai" class="sg-section sg-section-surface">
            <div class="container">
                <div class="sg-section-label">Cara Menggunakan</div>
                <h2 class="sg-section-heading">Dari pemasangan sensor hingga panen pertama</h2>

                <div class="steps-grid">
                    <div class="step-col">
                        <div class="step-num">01 / PASANG</div>
                        <h3 class="step-heading">Rakit sensor &amp; hubungkan Wi-Fi</h3>
                        <p class="step-body">
                            Letakkan sensor suhu DHT22 di tempat teduh dekat daun, tancapkan probe kelembaban di media akar, pasang pelampung tandon, lalu nyalakan ESP32.
                        </p>
                    </div>

                    <div class="step-col">
                        <div class="step-num">02 / INSTAL</div>
                        <h3 class="step-heading">Pasang APK di HP Android</h3>
                        <p class="step-body">
                            Unduh file <strong>SmartGrow-Mobile.apk</strong> di bawah, buka file dari notifikasi unduhan, lalu izinkan instalasi aplikasi di Android Anda.
                        </p>
                    </div>

                    <div class="step-col">
                        <div class="step-num">03 / ATUR</div>
                        <h3 class="step-heading">Pilih tanaman &amp; jadwal lampu</h3>
                        <p class="step-body">
                            Masuk ke tab <strong>Kontrol</strong>, pilih jenis tanaman (atau tambah Preset Kustom), atur tanggal mulai tanam dan jam nyala lampu WIB.
                        </p>
                    </div>

                    <div class="step-col">
                        <div class="step-num">04 / PANTAU</div>
                        <h3 class="step-heading">Biarkan otomasi berjalan</h3>
                        <p class="step-body">
                            Cek suhu udara, grafik 24 jam/1 bulan, dan pengingat kuras tandon kapan saja dari ponsel. Pompa menyiram dan berhenti sendiri sesuai batas aman.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- UNDUH APK + PANDUAN INSTALASI (UX EDGE CASE) -->
        <section id="unduh" class="sg-section">
            <div class="container">
                <div class="download-panel">
                    <div class="row align-items-center g-4">
                        <div class="col-lg-7">
                            <div class="font-mono-sg mb-2" style="font-size:0.74rem;color:#96cfa9;">
                                SMARTGROW-MOBILE.APK &bull; <?= esc($apk_size_mb) ?> MB &bull; DIPERBARUI <?= esc($apk_updated) ?>
                            </div>
                            <h2 class="fw-bold mb-2" style="font-size:clamp(1.5rem, 2.8vw, 2.15rem);letter-spacing:-0.03em;">
                                Pasang SmartGrow di Android Anda
                            </h2>
                            <p class="mb-4" style="color:var(--ink-on-moss-muted);font-size:0.93rem;max-width:540px;">
                                Antarmuka aplikasi dirancang khusus untuk layar sentuh ponsel dengan navigasi bawah yang ringkas. Gunakan Demo Web Mobile jika ingin mencoba langsung lewat browser.
                            </p>

                            <div class="d-flex flex-wrap align-items-center gap-2 sg-download-actions">
                                <a href="<?= esc($apk_url) ?>" class="btn-sg-paper" onclick="handleApkDownloadClick()">
                                    <i class="bi bi-download"></i>
                                    <span>Unduh SmartGrow-Mobile.apk</span>
                                </a>
                                <a href="<?= esc($mobile_url) ?>" class="btn-sg-moss-outline">
                                    <i class="bi bi-phone"></i>
                                    <span>Buka Demo Web Mobile</span>
                                </a>
                            </div>
                        </div>

                        <div class="col-lg-5">
                            <div class="install-guide-box">
                                <div class="fw-bold mb-2" style="font-size:0.86rem;">
                                    <i class="bi bi-android2 me-1" style="color:#96cfa9;"></i>Jika Android memblokir instalasi APK:
                                </div>
                                <ol class="install-guide-list">
                                    <li>Saat muncul peringatan browser, pilih <strong>Tetap unduh (Download anyway)</strong>.</li>
                                    <li>Ketuk file <code>SmartGrow-Mobile.apk</code> di notifikasi atau folder <em>Downloads</em>.</li>
                                    <li>Jika diminta, aktifkan <strong>Izinkan dari sumber ini (Allow from this source)</strong> lalu tekan <strong>Install</strong>.</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- FOOTER -->
    <footer class="sg-footer">
        <div class="container">
            <div class="d-flex flex-column flex-md-row align-items-center justify-content-between gap-2 text-center text-md-start">
                <div>
                    &copy; <?= date('Y') ?> <strong style="color:var(--ink-primary);">SmartGrow</strong> &mdash; Pemantauan &amp; Otomasi Hidroponik Berbasis ESP32, Supabase, dan Android.
                </div>
                <div class="d-flex align-items-center gap-3">
                    <a href="#fitur">Fitur</a>
                    <a href="#spesifikasi">Perangkat</a>
                    <a href="#cara-pakai">Cara Pakai</a>
                    <a href="<?= esc($mobile_url) ?>">Demo Mobile</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- STICKY DOWNLOAD BAR KHUSUS MOBILE (MUNCUL SAAT SCROLL LEWAT HERO) -->
    <div class="mobile-sticky-cta" id="mobileStickyCta" aria-label="Pintasan unduh aplikasi">
        <div class="d-flex align-items-center gap-2 min-w-0">
            <span class="sg-brand-logo" style="width:32px;height:32px;border-radius:8px;">
                <img src="<?= base_url('assets/icons/icon-192x192.png') ?>" alt="SmartGrow">
            </span>
            <div class="min-w-0">
                <div class="fw-bold text-truncate" style="font-size:0.8rem;line-height:1.15;">SmartGrow Android</div>
                <div class="font-mono-sg" style="font-size:0.65rem;color:var(--ink-muted);"><?= esc($apk_size_mb) ?> MB &bull; Gratis</div>
            </div>
        </div>
        <div class="d-flex align-items-center gap-1 flex-shrink-0">
            <a href="<?= esc($apk_url) ?>" class="btn-sg-primary" style="min-height:36px;padding:0.4rem 0.85rem;font-size:0.78rem;border-radius:9px;" onclick="handleApkDownloadClick()">
                <i class="bi bi-download"></i><span>Unduh</span>
            </a>
            <button type="button" class="sg-icon-btn" style="width:34px;height:34px;" onclick="dismissStickyCta()" aria-label="Tutup pintasan unduh">
                <i class="bi bi-x-lg" style="font-size:0.75rem;"></i>
            </button>
        </div>
    </div>

    <!-- TOAST FEEDBACK SAAT KLIK UNDUH APK -->
    <div class="sg-toast" id="downloadToast" role="status" aria-live="polite">
        <div class="fw-bold mb-1"><i class="bi bi-check-circle-fill me-1" style="color:#67d698;"></i>Mengunduh SmartGrow-Mobile.apk</div>
        <div style="color:var(--ink-on-moss-muted);">Setelah selesai, buka file di folder Downloads Android Anda untuk memasang aplikasi.</div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // 1. Toggle Tema (Terang / Gelap) yang menghormati sistem + simpan di localStorage
        function toggleSiteTheme() {
            var root = document.documentElement;
            var current = root.getAttribute('data-theme');
            var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            var isCurrentlyDark = current ? current === 'dark' : prefersDark;
            var next = isCurrentlyDark ? 'light' : 'dark';
            root.setAttribute('data-theme', next);
            try { localStorage.setItem('smartgrow_web_theme', next); } catch (e) {}
            updateThemeIcons(next);
        }

        function updateThemeIcons(theme) {
            var iconCls = theme === 'dark' ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
            ['themeToggleMobile', 'themeToggleDesktop'].forEach(function (id) {
                var btn = document.getElementById(id);
                if (btn) btn.innerHTML = '<i class="' + iconCls + '"></i>';
            });
        }

        // 2. Pratinjau Interaktif Ponsel di Hero (Normal | Suhu Panas | Kontrol)
        function setPhonePreview(mode) {
            var paneHome = document.getElementById('mockPaneHome');
            var paneCtrl = document.getElementById('mockPaneControl');
            var alertBanner = document.getElementById('mockAlertBanner');
            var cardTemp = document.getElementById('mockCardTemp');
            var cardWater = document.getElementById('mockCardWater');
            var valTemp = document.getElementById('mockValTemp');
            var tagTemp = document.getElementById('mockTagTemp');
            var valWater = document.getElementById('mockValWater');
            var tagWater = document.getElementById('mockTagWater');
            var chartLbl = document.getElementById('mockChartLabel');
            var chartPath = document.getElementById('mockChartPath');
            var sub = document.getElementById('mockHeaderSub');

            ['tabPreviewNormal', 'tabPreviewAlert', 'tabPreviewControl'].forEach(function (id) {
                var el = document.getElementById(id);
                if (!el) return;
                var isAct = (id === 'tabPreviewNormal' && mode === 'normal')
                    || (id === 'tabPreviewAlert' && mode === 'alert')
                    || (id === 'tabPreviewControl' && mode === 'control');
                el.classList.toggle('active', isAct);
                el.setAttribute('aria-selected', isAct ? 'true' : 'false');
            });

            ['mockNavHome', 'mockNavAlert', 'mockNavCtrl'].forEach(function (id) {
                var el = document.getElementById(id);
                if (!el) return;
                el.classList.toggle('active',
                    (id === 'mockNavHome' && mode === 'normal') ||
                    (id === 'mockNavAlert' && mode === 'alert') ||
                    (id === 'mockNavCtrl' && mode === 'control')
                );
            });

            if (mode === 'control') {
                paneHome.classList.add('d-none');
                paneCtrl.classList.remove('d-none');
                if (sub) sub.textContent = 'Kontrol Kebun & Preset';
                return;
            }

            paneCtrl.classList.add('d-none');
            paneHome.classList.remove('d-none');
            if (sub) sub.textContent = 'Pemantauan Kebun Hidroponik';

            if (mode === 'alert') {
                alertBanner.classList.remove('d-none');
                cardTemp.className = 'mock-sensor-box is-danger';
                valTemp.textContent = '33.5°C';
                tagTemp.className = 'mock-status-tag is-danger';
                tagTemp.textContent = 'Sangat Panas!';

                cardWater.className = 'mock-sensor-box is-wide is-warn';
                valWater.textContent = 'Menipis';
                tagWater.className = 'mock-status-tag is-warn mt-0';
                tagWater.textContent = 'Segera Isi Air';

                if (chartLbl) { chartLbl.textContent = '33.5°C'; chartLbl.style.color = '#b9382c'; }
                if (chartPath) {
                    chartPath.setAttribute('d', 'M0 30 C 40 27, 80 24, 120 19 C 160 15, 200 10, 260 6');
                    chartPath.setAttribute('stroke', '#b9382c');
                }
            } else {
                alertBanner.classList.add('d-none');
                cardTemp.className = 'mock-sensor-box';
                valTemp.textContent = '24.5°C';
                tagTemp.className = 'mock-status-tag';
                tagTemp.textContent = 'Suhu Ideal';

                cardWater.className = 'mock-sensor-box is-wide';
                valWater.textContent = 'Penuh';
                tagWater.className = 'mock-status-tag mt-0';
                tagWater.textContent = 'Aman';

                if (chartLbl) { chartLbl.textContent = '24.5°C'; chartLbl.style.color = '#1e6b43'; }
                if (chartPath) {
                    chartPath.setAttribute('d', 'M0 28 C 35 25, 65 18, 100 20 C 135 22, 175 14, 215 17 C 235 19, 248 16, 260 15');
                    chartPath.setAttribute('stroke', '#1e6b43');
                }
            }
        }

        // 3. Feedback Download APK + Sticky Mobile Bar + Deteksi iOS Edge Case
        var toastTimer = null;
        function handleApkDownloadClick() {
            var toast = document.getElementById('downloadToast');
            if (!toast) return;
            toast.classList.add('is-open');
            if (toastTimer) clearTimeout(toastTimer);
            toastTimer = setTimeout(function () {
                toast.classList.remove('is-open');
            }, 5000);
        }

        var stickyDismissed = false;
        function dismissStickyCta() {
            stickyDismissed = true;
            var bar = document.getElementById('mobileStickyCta');
            if (bar) bar.classList.remove('is-visible');
        }

        document.addEventListener('DOMContentLoaded', function () {
            var saved = document.documentElement.getAttribute('data-theme');
            var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            updateThemeIcons(saved || (prefersDark ? 'dark' : 'light'));

            // Deteksi iPhone / iPad
            var ua = navigator.userAgent || '';
            if (/iPhone|iPad|iPod/i.test(ua)) {
                var iosBox = document.getElementById('iosNoticeBox');
                if (iosBox) iosBox.classList.remove('d-none');
            }

            // Tutup navbar collapse saat link diklik di mobile
            var navCollapse = document.getElementById('sgNavbarMenu');
            if (navCollapse && typeof bootstrap !== 'undefined') {
                navCollapse.querySelectorAll('a.nav-link').forEach(function (link) {
                    link.addEventListener('click', function () {
                        var inst = bootstrap.Collapse.getInstance(navCollapse);
                        if (inst) inst.hide();
                    });
                });
            }

            // Sticky mobile download bar muncul setelah melewati hero
            var heroEl = document.getElementById('beranda');
            var stickyBar = document.getElementById('mobileStickyCta');
            if (heroEl && stickyBar && 'IntersectionObserver' in window) {
                var obs = new IntersectionObserver(function (entries) {
                    if (stickyDismissed) return;
                    stickyBar.classList.toggle('is-visible', !entries[0].isIntersecting);
                }, { threshold: 0.1 });
                obs.observe(heroEl);
            }
        });
    </script>
</body>

</html>
