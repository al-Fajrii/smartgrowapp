<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($page_title ?? 'SmartGrow — Pemantau & Otomasi Kebun Hidroponik untuk Android') ?></title>
    <meta name="description" content="SmartGrow — Aplikasi pintar untuk memantau dan merawat kebun hidroponik rumahan secara otomatis langsung dari ponsel Anda.">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" id="metaThemeColor" content="#f5f3ec">
    <link rel="icon" type="image/png" href="<?= base_url('assets/icons/icon-192x192.png') ?>">

    <!-- Tipografi: Outfit (Display) + Plus Jakarta Sans (Body) + Playfair Display (Italic Accent) + JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Outfit:wght@600;700;800&family=Playfair+Display:ital,wght@1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap Grid & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Design System Organic Biophilic SmartGrow -->
    <link href="<?= base_url('assets/css/website.css') ?>?v=3" rel="stylesheet">

    <!-- Terapkan preferensi tema sebelum render untuk mencegah flicker -->
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('smartgrow_web_theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var resolved = (saved === 'dark' || saved === 'light') ? saved : (prefersDark ? 'dark' : 'light');
                if (saved === 'dark' || saved === 'light') {
                    document.documentElement.setAttribute('data-theme', saved);
                }
                var meta = document.getElementById('metaThemeColor');
                if (meta) meta.setAttribute('content', resolved === 'dark' ? '#0f1512' : '#f5f3ec');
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
                <button type="button" class="sg-theme-switch" id="themeToggleMobile" onclick="toggleSiteTheme()"
                    aria-label="Ganti mode terang atau gelap" aria-pressed="false" title="Ganti tema">
                    <span class="sg-theme-knob" aria-hidden="true"></span>
                    <span class="sg-theme-track-icon is-sun" aria-hidden="true"><i class="bi bi-sun-fill"></i></span>
                    <span class="sg-theme-track-icon is-moon" aria-hidden="true"><i class="bi bi-moon-stars-fill"></i></span>
                </button>
                <button class="navbar-toggler sg-toggler shadow-none" type="button" data-bs-toggle="collapse"
                    data-bs-target="#sgNavbarMenu" aria-controls="sgNavbarMenu" aria-expanded="false"
                    aria-label="Buka menu navigasi">
                    <i class="bi bi-list fs-4" aria-hidden="true"></i>
                </button>
            </div>

            <div class="collapse navbar-collapse" id="sgNavbarMenu">
                <ul class="navbar-nav ms-auto me-lg-3 align-items-lg-center gap-1">
                    <li class="nav-item"><a class="nav-link sg-nav-link" href="#fitur">Fitur</a></li>
                    <li class="nav-item"><a class="nav-link sg-nav-link" href="#cara-pakai">Cara Pakai</a></li>
                    <li class="nav-item"><a class="nav-link sg-nav-link" href="#unduh">Unduh APK</a></li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="sg-theme-switch d-none d-lg-inline-flex" id="themeToggleDesktop"
                        onclick="toggleSiteTheme()" aria-label="Ganti mode terang atau gelap" aria-pressed="false" title="Ganti tema">
                        <span class="sg-theme-knob" aria-hidden="true"></span>
                        <span class="sg-theme-track-icon is-sun" aria-hidden="true"><i class="bi bi-sun-fill"></i></span>
                        <span class="sg-theme-track-icon is-moon" aria-hidden="true"><i class="bi bi-moon-stars-fill"></i></span>
                    </button>
                    <a href="<?= esc($login_url ?? site_url('login')) ?>" class="btn-sg-secondary btn-sg-nav">
                        <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                        <span>Masuk</span>
                    </a>
                    <a href="<?= esc($apk_url) ?>" class="btn-sg-primary btn-sg-nav" onclick="handleApkDownloadClick()">
                        <i class="bi bi-android2" aria-hidden="true"></i>
                        <span>Unduh APK</span>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <main id="konten-utama">
        <!-- HERO: EDITORIAL SPLIT + INTERACTIVE PHONE PREVIEW -->
        <section id="beranda" class="sg-hero">
            <div class="sg-hero-pattern" aria-hidden="true"></div>
            <div class="container">
                <?php if (! empty($apk_error)): ?>
                    <div class="alert alert-warning rounded-3 mb-4" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i><?= esc($apk_error) ?>
                    </div>
                <?php endif; ?>

                <div class="row align-items-center g-5">
                    <div class="col-lg-6">
                        <div class="sg-tag-line">
                            <span>SMARTGROW</span>
                            <span aria-hidden="true">&bull;</span>
                            <span>APLIKASI HIDROPONIK PINTAR</span>
                        </div>

                        <h1 class="sg-hero-title">
                            Kebun hidroponik tetap <span class="font-editorial-italic">terpantau</span>, bahkan saat Anda jauh dari rumah.
                        </h1>

                        <p class="sg-hero-lead">
                            Pantau <strong>suhu udara</strong>, <strong>kelembaban media tanam</strong>, dan <strong>ketersediaan air</strong> secara real-time—lengkap dengan perawatan otomatis dari ponsel Anda.
                        </p>

                        <div class="d-flex flex-wrap align-items-center gap-2 sg-hero-actions">
                            <a href="<?= esc($apk_url) ?>" class="btn-sg-primary" id="heroDownloadBtn" onclick="handleApkDownloadClick()">
                                <i class="bi bi-download" aria-hidden="true"></i>
                                <span>Unduh APK Android (<?= esc($apk_size_mb) ?> MB)</span>
                            </a>
                            <a href="<?= esc($mobile_url) ?>" class="btn-sg-secondary">
                                <i class="bi bi-phone" aria-hidden="true"></i>
                                <span>Buka Demo Web Mobile</span>
                            </a>
                        </div>

                        <!-- Edge Case UX: Catatan otomatis jika dibuka dari iPhone/iOS -->
                        <div class="sg-platform-notice d-none" id="iosNoticeBox" role="status">
                            <i class="bi bi-info-circle-fill me-1" aria-hidden="true"></i>
                            Anda membuka dari perangkat <strong>iOS/iPhone</strong>. File <code>.apk</code> hanya berjalan di Android&mdash;gunakan
                            <a href="<?= esc($mobile_url) ?>">Demo Web Mobile</a> untuk langsung memantau kebun di Safari.
                        </div>
                    </div>

                    <!-- INTERACTIVE PHONE PREVIEW -->
                    <div class="col-lg-6">
                        <div class="preview-wrap" id="previewWrap">
                            <div class="preview-switcher" id="previewSwitcher" role="tablist" aria-label="Pilih simulasi tampilan aplikasi" onkeydown="handlePreviewTabKeydown(event)">
                                <span class="preview-switcher-thumb" id="previewSwitcherThumb" aria-hidden="true"></span>
                                <button type="button" class="preview-tab active" role="tab" aria-selected="true"
                                    aria-controls="mockPaneHome" id="tabPreviewNormal" onclick="setPhonePreview('normal')">
                                    Kondisi Normal
                                </button>
                                <button type="button" class="preview-tab" role="tab" aria-selected="false"
                                    aria-controls="mockPaneHome" id="tabPreviewAlert" onclick="setPhonePreview('alert')">
                                    Suhu Panas (33.5°C)
                                </button>
                                <button type="button" class="preview-tab" role="tab" aria-selected="false"
                                    aria-controls="mockPaneControl" id="tabPreviewControl" onclick="setPhonePreview('control')">
                                    Menu Kontrol
                                </button>
                            </div>

                            <div class="phone-device" aria-label="Pratinjau interaktif tampilan utama aplikasi mobile SmartGrow">
                                <div class="phone-speaker" aria-hidden="true"></div>
                                <div class="phone-viewport">
                                    <!-- Topbar -->
                                    <div class="mock-topbar">
                                        <div class="mock-brand">
                                            <span class="mock-brand-icon">
                                                <img src="<?= base_url('assets/icons/icon-192x192.png') ?>" alt="Ikon SmartGrow">
                                            </span>
                                            <div>
                                                <div class="mock-brand-title">Smart<span class="sg-brand-accent">Grow</span></div>
                                                <div class="mock-brand-sub" id="mockHeaderSub">Hidroponik Pintar</div>
                                            </div>
                                        </div>
                                        <span class="mock-pill-live"><span class="mock-pill-live-dot" aria-hidden="true"></span>Terhubung</span>
                                    </div>

                                    <!-- Screen: Beranda (Normal / Alert) -->
                                    <div class="mock-body" id="mockPaneHome" role="tabpanel" aria-labelledby="tabPreviewNormal">
                                        <div class="mock-alert-strip d-none" id="mockAlertBanner" role="status">
                                            <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                                            <span>Suhu udara terlalu panas (33.5°C) &bull; Air tandon menipis</span>
                                        </div>

                                        <div class="mock-plant-card">
                                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                                <div>
                                                    <div class="mock-plant-eyebrow">TANAMAN AKTIF</div>
                                                    <div class="mock-plant-name mb-0">Selada Hidroponik</div>
                                                </div>
                                                <span class="mock-hero-ganti"><i class="bi bi-sliders" aria-hidden="true"></i>Ganti</span>
                                            </div>
                                            <div class="mock-progress-row">
                                                <span>Hari ke-15 dari 32 &bull; Fase Remaja</span>
                                                <strong style="color:#93d9ab;">Panen ±17 hr</strong>
                                            </div>
                                            <div class="mock-progress-track" aria-hidden="true">
                                                <div class="mock-progress-fill"></div>
                                            </div>
                                        </div>

                                        <div class="mock-sensor-grid">
                                            <div class="mock-sensor-box" id="mockCardTemp">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <span class="mock-icon-box" id="mockIconBoxTemp"><i class="bi bi-thermometer-half" aria-hidden="true"></i></span>
                                                    <span class="mock-target-pill">18.0–28.0°C</span>
                                                </div>
                                                <div class="mock-sensor-k">SUHU UDARA</div>
                                                <div class="mock-sensor-v" id="mockValTemp">24.5<small>°C</small></div>
                                                <span class="mock-status-tag" id="mockTagTemp"><i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>Suhu Ideal</span>
                                            </div>

                                            <div class="mock-sensor-box" id="mockCardMoist">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <span class="mock-icon-box"><i class="bi bi-moisture" aria-hidden="true"></i></span>
                                                    <span class="mock-target-pill">60–80%</span>
                                                </div>
                                                <div class="mock-sensor-k">KELEMBABAN TANAH</div>
                                                <div class="mock-sensor-v" id="mockValMoist">72<small>%</small></div>
                                                <span class="mock-status-tag" id="mockTagMoist"><i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>Lembab Ideal</span>
                                            </div>

                                            <div class="mock-sensor-box is-wide" id="mockCardWater">
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="mock-icon-box" id="mockIconBoxWater"><i class="bi bi-droplet-half" aria-hidden="true"></i></span>
                                                    <div>
                                                        <div class="mock-sensor-k">ISI TANGKI AIR</div>
                                                        <div class="mock-sensor-v" id="mockValWater" style="font-size:0.9rem;">Penuh</div>
                                                    </div>
                                                </div>
                                                <span class="mock-status-tag mt-0" id="mockTagWater"><i class="bi bi-droplet-fill me-1" aria-hidden="true"></i>Aman</span>
                                            </div>
                                        </div>

                                        <div class="mock-chart-panel">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span style="font-size:0.56rem;font-weight:800;color:var(--mock-ink);letter-spacing:0.02em;">GRAFIK SENSOR</span>
                                                <span class="font-mono-sg" style="font-size:0.52rem;color:var(--mock-muted);" id="mockChartLabel">14:15 WIB</span>
                                            </div>
                                            <svg viewBox="0 0 260 40" width="100%" height="36" fill="none" aria-hidden="true">
                                                <defs>
                                                    <linearGradient id="mockAreaGrad" x1="0" y1="0" x2="0" y2="1">
                                                        <stop offset="0%" stop-color="#188655" stop-opacity="0.22"/>
                                                        <stop offset="100%" stop-color="#188655" stop-opacity="0"/>
                                                    </linearGradient>
                                                </defs>
                                                <line x1="0" y1="22" x2="260" y2="22" stroke="rgba(96,113,104,0.32)" stroke-width="1" stroke-dasharray="3 3"/>
                                                <path id="mockChartArea" d="M0 28 C 35 25, 65 18, 100 20 C 135 22, 175 14, 215 17 C 235 19, 248 16, 254 15 L254 40 L0 40 Z" fill="url(#mockAreaGrad)"/>
                                                <path id="mockChartPath" class="sg-brand-accent mock-line-draw" d="M0 28 C 35 25, 65 18, 100 20 C 135 22, 175 14, 215 17 C 235 19, 248 16, 254 15" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                                <circle id="mockChartPulse" class="mock-chart-pulse-ring" cx="254" cy="15" r="3" fill="none" stroke="#188655" stroke-width="1.5"/>
                                                <circle id="mockChartDot" cx="254" cy="15" r="3" fill="#ffffff" stroke="#188655" stroke-width="2"/>
                                            </svg>
                                        </div>
                                    </div>

                                    <!-- Screen: Kontrol -->
                                    <div class="mock-body d-none" id="mockPaneControl" role="tabpanel" aria-labelledby="tabPreviewControl">
                                        <div style="font-size:0.58rem;font-weight:800;color:var(--mock-muted);margin-bottom:6px;">PERALATAN KEBUN</div>
                                        <div class="mock-control-row">
                                            <div>
                                                <div style="font-size:0.74rem;font-weight:800;color:var(--mock-ink);">Pompa Air</div>
                                                <div style="font-size:0.58rem;color:var(--accent-green);font-weight:600;">Siaga Otomatis (&lt; 60%)</div>
                                            </div>
                                            <span class="mock-auto-pill">AUTO</span>
                                        </div>

                                        <div class="mock-control-row">
                                            <div>
                                                <div style="font-size:0.74rem;font-weight:800;color:var(--mock-ink);">Lampu Tanam</div>
                                                <div style="font-size:0.58rem;color:var(--mock-muted);font-weight:600;">Terjadwal 06:00–20:00 WIB</div>
                                            </div>
                                            <span class="mock-auto-pill">AUTO</span>
                                        </div>

                                        <div style="font-size:0.58rem;font-weight:800;color:var(--mock-muted);margin:10px 0 6px;">PRESET TANAMAN</div>
                                        <div class="mock-control-row is-active-preset">
                                            <div>
                                                <div style="font-size:0.74rem;font-weight:800;">Selada Hidroponik</div>
                                                <div class="font-mono-sg" style="font-size:0.56rem;color:#93d9ab;">18–28°C &bull; Tanah 60–80%</div>
                                            </div>
                                            <span style="font-size:0.56rem;font-weight:700;background:var(--accent-green);color:#fff;padding:3px 7px;border-radius:999px;">Dipakai</span>
                                        </div>
                                        <div class="mock-control-row">
                                            <div>
                                                <div style="font-size:0.74rem;font-weight:800;color:var(--mock-ink);">Pakcoy Hidroponik</div>
                                                <div class="font-mono-sg" style="font-size:0.56rem;color:var(--mock-muted);">18–28°C &bull; Tanah 60–78%</div>
                                            </div>
                                            <span style="font-size:0.56rem;font-weight:700;color:var(--mock-muted);">Pilih</span>
                                        </div>
                                        <div class="mock-control-row">
                                            <div>
                                                <div style="font-size:0.74rem;font-weight:800;color:var(--mock-ink);">Stroberi Hidroponik</div>
                                                <div class="font-mono-sg" style="font-size:0.56rem;color:var(--mock-muted);">16–25°C &bull; Tanah 55–75%</div>
                                            </div>
                                            <span style="font-size:0.56rem;font-weight:700;color:var(--mock-muted);">Pilih</span>
                                        </div>
                                    </div>

                                    <!-- Bottom Nav -->
                                    <div class="mock-bottom-bar" role="group" aria-label="Navigasi simulasi ponsel">
                                        <button type="button" class="mock-tab-btn active" id="mockNavHome" onclick="setPhonePreview('normal')">
                                            <i class="bi bi-house-door-fill" aria-hidden="true"></i><span>Beranda</span>
                                        </button>
                                        <button type="button" class="mock-tab-btn" id="mockNavAlert" onclick="setPhonePreview('alert')">
                                            <i class="bi bi-clock-history" aria-hidden="true"></i><span>Riwayat</span>
                                        </button>
                                        <button type="button" class="mock-tab-btn" id="mockNavCtrl" onclick="setPhonePreview('control')">
                                            <i class="bi bi-sliders" aria-hidden="true"></i><span>Kontrol</span>
                                        </button>
                                        <button type="button" class="mock-tab-btn" onclick="setPhonePreview('normal')">
                                            <i class="bi bi-gear" aria-hidden="true"></i><span>Pengaturan</span>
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
                <div class="mb-4 reveal-item">
                    <div class="sg-section-label">Fitur Utama</div>
                    <h2 class="sg-section-heading">Apa yang dikerjakan SmartGrow setiap hari</h2>
                    <p class="sg-section-sub">
                        Dirancang sederhana untuk memantau dan merawat kebun hidroponik rumahan setiap hari.
                    </p>
                </div>

                <div class="row g-3">
                    <!-- Bento Besar 1 (7 col) -->
                    <div class="col-lg-7 reveal-item">
                        <div class="bento-card">
                            <div>
                                <div class="bento-eyebrow"><i class="bi bi-thermometer-half" aria-hidden="true"></i>PEMANTAUAN IKLIM MIKRO</div>
                                <h3 class="bento-title">Suhu udara &amp; kelembaban media dibaca real-time</h3>
                                <p class="bento-desc">
                                    Begitu suhu sekitar tajuk melewati batas ideal tanaman (misalnya di atas 28°C untuk selada) atau media tanam mulai mengering, kartu indikator langsung berubah warna dan menampilkan peringatan di beranda aplikasi.
                                </p>
                            </div>
                            <div class="range-demo-box">
                                <div class="range-bar-row">
                                    <div class="d-flex justify-content-between font-mono-sg" style="font-size:0.75rem;">
                                        <span>Suhu Udara Ideal</span>
                                        <strong>18.0°C – 28.0°C</strong>
                                    </div>
                                    <div class="range-bar-track" aria-hidden="true">
                                        <span class="range-bar-zone" style="left:28%;width:42%;"></span>
                                    </div>
                                </div>
                                <div class="range-bar-row">
                                    <div class="d-flex justify-content-between font-mono-sg" style="font-size:0.75rem;">
                                        <span>Kelembaban Media Ideal</span>
                                        <strong>60% – 80%</strong>
                                    </div>
                                    <div class="range-bar-track" aria-hidden="true">
                                        <span class="range-bar-zone" style="left:60%;width:22%;"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Bento Besar 2 (5 col, Moss Highlight) -->
                    <div class="col-lg-5 reveal-item">
                        <div class="bento-card bento-card-moss">
                            <div>
                                <div class="bento-eyebrow"><i class="bi bi-shield-fill-check" aria-hidden="true"></i>PERAWATAN OTOMATIS</div>
                                <h3 class="bento-title">Penyiraman otomatis &amp; aman saat air habis</h3>
                                <p class="bento-desc">
                                    Pada mode <strong>AUTO</strong>, penyiraman berjalan otomatis saat media tanam mulai kering dan berhenti begitu kelembaban ideal tercapai. Sistem juga langsung berhenti otomatis saat air tandon habis.
                                </p>
                            </div>
                            <div class="mt-4 pt-3" style="border-top:1px solid rgba(255,255,255,0.16);font-family:var(--font-mono);font-size:0.75rem;color:#93d9ab;">
                                Mode AUTO &bull; Penyiraman &amp; Pengaman Air Otomatis
                            </div>
                        </div>
                    </div>

                    <!-- Baris Bawah: 3 Kolom -->
                    <div class="col-md-4 reveal-item">
                        <div class="bento-card">
                            <div>
                                <div class="bento-eyebrow"><i class="bi bi-graph-up" aria-hidden="true"></i>RIWAYAT 24H / 30D</div>
                                <h3 class="bento-title">Grafik harian &amp; rekap 1 bulan</h3>
                                <p class="bento-desc">
                                    Pantau tren suhu udara (°C) dan kelembaban tanah (%) sepanjang hari hingga rekap rata-rata harian selama 30 hari terakhir.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4 reveal-item">
                        <div class="bento-card">
                            <div>
                                <div class="bento-eyebrow"><i class="bi bi-calendar2-check" aria-hidden="true"></i>PRESET &amp; HST</div>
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

                    <div class="col-md-4 reveal-item">
                        <div class="bento-card">
                            <div>
                                <div class="bento-eyebrow"><i class="bi bi-brightness-high" aria-hidden="true"></i>JADWAL &amp; PERAWATAN</div>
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

        <!-- CARA MENGGUNAKAN PRODUK -->
        <section id="cara-pakai" class="sg-section">
            <div class="container">
                <div class="reveal-item">
                    <div class="sg-section-label">Cara Menggunakan</div>
                    <h2 class="sg-section-heading">Mulai pantau kebun Anda dalam 4 langkah mudah</h2>
                </div>

                <div class="steps-grid">
                    <div class="step-col reveal-item">
                        <div class="step-num">01 / UNDUH</div>
                        <h3 class="step-heading">Pasang aplikasi SmartGrow</h3>
                        <p class="step-body">
                            Unduh <strong>SmartGrow-Mobile.apk</strong> di HP Android Anda, atau buka langsung lewat Demo Web Mobile di browser.
                        </p>
                    </div>

                    <div class="step-col reveal-item">
                        <div class="step-num">02 / MASUK</div>
                        <h3 class="step-heading">Login atau coba Mode Demo</h3>
                        <p class="step-body">
                            Masuk dengan akun SmartGrow Anda, atau gunakan <strong>Mode Demo</strong> untuk langsung melihat tampilan dashboard.
                        </p>
                    </div>

                    <div class="step-col reveal-item">
                        <div class="step-num">03 / ATUR</div>
                        <h3 class="step-heading">Pilih tanaman &amp; jadwal lampu</h3>
                        <p class="step-body">
                            Masuk ke tab <strong>Kontrol</strong>, pilih jenis tanaman (atau tambah Preset Kustom), atur tanggal mulai tanam dan jam lampu WIB.
                        </p>
                    </div>

                    <div class="step-col reveal-item">
                        <div class="step-num">04 / PANTAU</div>
                        <h3 class="step-heading">Biarkan otomasi bekerja</h3>
                        <p class="step-body">
                            Cek suhu udara, grafik harian/bulanan, hitung mundur panen, dan pengingat kuras tandon kapan saja dari ponsel Anda.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- UNDUH APK + PANDUAN INSTALASI -->
        <section id="unduh" class="sg-section">
            <div class="container">
                <div class="download-panel reveal-item">
                    <div class="row align-items-center g-4">
                        <div class="col-lg-7">
                            <div class="font-mono-sg mb-2" style="font-size:0.74rem;color:#93d9ab;">
                                SMARTGROW-MOBILE.APK &bull; <?= esc($apk_size_mb) ?> MB &bull; DIPERBARUI <?= esc($apk_updated) ?>
                            </div>
                            <h2 class="fw-bold mb-2" style="font-size:clamp(1.5rem, 2.8vw, 2.15rem);letter-spacing:-0.03em;">
                                Pasang SmartGrow di Android Anda
                            </h2>
                            <p class="mb-4" style="color:var(--ink-on-moss-muted);font-size:0.94rem;max-width:540px;">
                                Antarmuka aplikasi dirancang khusus untuk layar sentuh ponsel dengan navigasi bawah yang ringkas. Gunakan Demo Web Mobile jika ingin mencoba langsung lewat browser.
                            </p>

                            <div class="d-flex flex-wrap align-items-center gap-2 sg-download-actions">
                                <a href="<?= esc($apk_url) ?>" class="btn-sg-paper" onclick="handleApkDownloadClick()">
                                    <i class="bi bi-download" aria-hidden="true"></i>
                                    <span>Unduh SmartGrow-Mobile.apk</span>
                                </a>
                                <a href="<?= esc($mobile_url) ?>" class="btn-sg-moss-outline">
                                    <i class="bi bi-phone" aria-hidden="true"></i>
                                    <span>Buka Demo Web Mobile</span>
                                </a>
                            </div>
                        </div>

                        <div class="col-lg-5">
                            <div class="install-guide-box">
                                <div class="fw-bold mb-2" style="font-size:0.88rem;">
                                    <i class="bi bi-android2 me-1" style="color:#93d9ab;" aria-hidden="true"></i>Jika Android memblokir instalasi APK:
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
                    &copy; <?= date('Y') ?> <strong style="color:var(--ink-primary);">SmartGrow</strong> &mdash; Solusi Pemantauan &amp; Perawatan Kebun Hidroponik Pintar.
                </div>
                <div class="d-flex align-items-center gap-3">
                    <a href="#fitur">Fitur</a>
                    <a href="#cara-pakai">Cara Pakai</a>
                    <a href="<?= esc($login_url ?? site_url('login')) ?>">Masuk</a>
                    <a href="<?= esc($mobile_url) ?>">Demo Mobile</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- STICKY DOWNLOAD BAR KHUSUS MOBILE (TOUCH TARGET >= 44px, SAFE-AREA COMPLIANT) -->
    <div class="mobile-sticky-cta" id="mobileStickyCta" aria-label="Pintasan unduh aplikasi">
        <div class="d-flex align-items-center gap-2 min-w-0">
            <span class="sg-brand-logo" style="width:34px;height:34px;border-radius:8px;">
                <img src="<?= base_url('assets/icons/icon-192x192.png') ?>" alt="SmartGrow">
            </span>
            <div class="min-w-0">
                <div class="fw-bold text-truncate" style="font-size:0.82rem;line-height:1.15;">SmartGrow Android</div>
                <div class="font-mono-sg" style="font-size:0.68rem;color:var(--ink-muted);"><?= esc($apk_size_mb) ?> MB &bull; Gratis</div>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-shrink-0">
            <a href="<?= esc($apk_url) ?>" class="btn-sg-primary" style="min-height:44px;padding:0.45rem 0.95rem;font-size:0.82rem;border-radius:10px;" onclick="handleApkDownloadClick()">
                <i class="bi bi-download" aria-hidden="true"></i><span>Unduh</span>
            </a>
            <button type="button" class="sg-icon-btn" onclick="dismissStickyCta()" aria-label="Tutup pintasan unduh">
                <i class="bi bi-x-lg" style="font-size:0.82rem;" aria-hidden="true"></i>
            </button>
        </div>
    </div>

    <!-- TOAST FEEDBACK SAAT KLIK UNDUH APK -->
    <div class="sg-toast" id="downloadToast" role="status" aria-live="polite">
        <div class="fw-bold mb-1"><i class="bi bi-check-circle-fill me-1" style="color:#67d698;" aria-hidden="true"></i>Mengunduh SmartGrow-Mobile.apk</div>
        <div style="color:var(--ink-on-moss-muted);">Setelah selesai, buka file di folder Downloads Android Anda untuk memasang aplikasi.</div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // 1. Toggle Tema (Terang / Gelap) + sinkronisasi status bar HP (theme-color) & aria-pressed
        function toggleSiteTheme() {
            var root = document.documentElement;
            var current = root.getAttribute('data-theme');
            var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            var isCurrentlyDark = current ? current === 'dark' : prefersDark;
            var next = isCurrentlyDark ? 'light' : 'dark';
            root.setAttribute('data-theme', next);
            try { localStorage.setItem('smartgrow_web_theme', next); } catch (e) {}
            updateThemeUI(next);
        }

        function updateThemeUI(theme) {
            var isDark = (theme === 'dark');
            ['themeToggleMobile', 'themeToggleDesktop'].forEach(function (id) {
                var btn = document.getElementById(id);
                if (btn) {
                    btn.classList.toggle('is-dark', isDark);
                    btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
                }
            });
            var meta = document.getElementById('metaThemeColor');
            if (meta) meta.setAttribute('content', isDark ? '#0f1512' : '#f5f3ec');
        }

        // 2. Pratinjau Interaktif Ponsel + Keyboard Tab Navigation (ArrowLeft / ArrowRight)
        var previewOrder = ['normal', 'alert', 'control'];
        var currentPreviewMode = 'normal';

        function handlePreviewTabKeydown(e) {
            if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
            e.preventDefault();
            var idx = previewOrder.indexOf(currentPreviewMode);
            var nextIdx = e.key === 'ArrowRight'
                ? (idx + 1) % previewOrder.length
                : (idx - 1 + previewOrder.length) % previewOrder.length;
            var nextMode = previewOrder[nextIdx];
            setPhonePreview(nextMode);
            var targetId = nextMode === 'normal' ? 'tabPreviewNormal' : (nextMode === 'alert' ? 'tabPreviewAlert' : 'tabPreviewControl');
            var targetEl = document.getElementById(targetId);
            if (targetEl) targetEl.focus();
        }

        function movePreviewThumb(activeBtn) {
            var switcher = document.getElementById('previewSwitcher');
            var thumb = document.getElementById('previewSwitcherThumb');
            if (!switcher || !thumb || !activeBtn) return;
            switcher.classList.add('has-thumb');
            thumb.style.width = activeBtn.offsetWidth + 'px';
            thumb.style.transform = 'translateX(' + activeBtn.offsetLeft + 'px)';
        }

        function animateMockPane(el) {
            if (!el) return;
            el.classList.remove('mock-pane-enter');
            void el.offsetWidth;
            el.classList.add('mock-pane-enter');
        }

        function setPhonePreview(mode) {
            currentPreviewMode = mode;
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
            var activeTabEl = null;

            ['tabPreviewNormal', 'tabPreviewAlert', 'tabPreviewControl'].forEach(function (id) {
                var el = document.getElementById(id);
                if (!el) return;
                var isAct = (id === 'tabPreviewNormal' && mode === 'normal')
                    || (id === 'tabPreviewAlert' && mode === 'alert')
                    || (id === 'tabPreviewControl' && mode === 'control');
                el.classList.toggle('active', isAct);
                el.setAttribute('aria-selected', isAct ? 'true' : 'false');
                el.setAttribute('tabindex', isAct ? '0' : '-1');
                if (isAct) activeTabEl = el;
            });
            movePreviewThumb(activeTabEl);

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
                animateMockPane(paneCtrl);
                if (sub) sub.textContent = 'Kontrol Kebun & Preset';
                return;
            }

            paneCtrl.classList.add('d-none');
            paneHome.classList.remove('d-none');
            animateMockPane(paneHome);
            if (sub) sub.textContent = 'Hidroponik Pintar';

            var chartArea = document.getElementById('mockChartArea');
            var chartDot = document.getElementById('mockChartDot');
            var chartPulse = document.getElementById('mockChartPulse');
            var iconBoxTemp = document.getElementById('mockIconBoxTemp');
            var iconBoxWater = document.getElementById('mockIconBoxWater');
            var previewWrap = document.getElementById('previewWrap');
            if (previewWrap) previewWrap.classList.toggle('is-alert-mode', mode === 'alert');

            if (chartPath) {
                chartPath.classList.remove('mock-line-draw');
                void chartPath.getBoundingClientRect();
                chartPath.classList.add('mock-line-draw');
            }

            if (mode === 'alert') {
                alertBanner.classList.remove('d-none');
                cardTemp.className = 'mock-sensor-box is-danger';
                valTemp.innerHTML = '33.5<small>°C</small>';
                tagTemp.className = 'mock-status-tag is-danger';
                tagTemp.innerHTML = '<i class="bi bi-thermometer-sun me-1" aria-hidden="true"></i>Sangat Panas!';
                if (iconBoxTemp) iconBoxTemp.className = 'mock-icon-box is-danger';

                cardWater.className = 'mock-sensor-box is-wide is-warn';
                valWater.textContent = 'Menipis';
                tagWater.className = 'mock-status-tag is-warn mt-0';
                tagWater.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i>Segera Isi Air';
                if (iconBoxWater) iconBoxWater.className = 'mock-icon-box is-warn';

                if (chartLbl) { chartLbl.textContent = '14:15 WIB'; }
                if (chartPath) {
                    chartPath.setAttribute('d', 'M0 30 C 40 27, 80 24, 120 19 C 160 15, 200 10, 254 6');
                    chartPath.setAttribute('stroke', 'var(--accent-danger)');
                }
                if (chartArea) {
                    chartArea.setAttribute('d', 'M0 30 C 40 27, 80 24, 120 19 C 160 15, 200 10, 254 6 L254 40 L0 40 Z');
                    chartArea.setAttribute('fill', 'rgba(180, 35, 24, 0.14)');
                }
                if (chartDot) {
                    chartDot.setAttribute('cy', '6');
                    chartDot.setAttribute('stroke', 'var(--accent-danger)');
                }
                if (chartPulse) {
                    chartPulse.setAttribute('cy', '6');
                    chartPulse.setAttribute('stroke', 'var(--accent-danger)');
                }
            } else {
                alertBanner.classList.add('d-none');
                cardTemp.className = 'mock-sensor-box';
                valTemp.innerHTML = '24.5<small>°C</small>';
                tagTemp.className = 'mock-status-tag';
                tagTemp.innerHTML = '<i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>Suhu Ideal';
                if (iconBoxTemp) iconBoxTemp.className = 'mock-icon-box';

                cardWater.className = 'mock-sensor-box is-wide';
                valWater.textContent = 'Penuh';
                tagWater.className = 'mock-status-tag mt-0';
                tagWater.innerHTML = '<i class="bi bi-droplet-fill me-1" aria-hidden="true"></i>Aman';
                if (iconBoxWater) iconBoxWater.className = 'mock-icon-box';

                if (chartLbl) { chartLbl.textContent = '14:15 WIB'; }
                if (chartPath) {
                    chartPath.setAttribute('d', 'M0 28 C 35 25, 65 18, 100 20 C 135 22, 175 14, 215 17 C 235 19, 248 16, 254 15');
                    chartPath.setAttribute('stroke', 'var(--accent-green)');
                }
                if (chartArea) {
                    chartArea.setAttribute('d', 'M0 28 C 35 25, 65 18, 100 20 C 135 22, 175 14, 215 17 C 235 19, 248 16, 254 15 L254 40 L0 40 Z');
                    chartArea.setAttribute('fill', 'url(#mockAreaGrad)');
                }
                if (chartDot) {
                    chartDot.setAttribute('cy', '15');
                    chartDot.setAttribute('stroke', 'var(--accent-green)');
                }
                if (chartPulse) {
                    chartPulse.setAttribute('cy', '15');
                    chartPulse.setAttribute('stroke', 'var(--accent-green)');
                }
            }
        }

        // 3. Feedback Download APK + Sticky Mobile Bar + Deteksi iOS + Stagger Reveal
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
            updateThemeUI(saved || (prefersDark ? 'dark' : 'light'));

            // Posisikan sliding pill toggle pratinjau awal & jaga responsif saat resize
            var initActiveTab = document.querySelector('#previewSwitcher .preview-tab.active');
            movePreviewThumb(initActiveTab);
            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(function () {
                    movePreviewThumb(document.querySelector('#previewSwitcher .preview-tab.active'));
                });
            }
            window.addEventListener('resize', function () {
                movePreviewThumb(document.querySelector('#previewSwitcher .preview-tab.active'));
            });

            // Navbar elevasi halus saat halaman di-scroll
            var navbarEl = document.querySelector('.sg-navbar');
            if (navbarEl) {
                var syncNavbarScroll = function () {
                    navbarEl.classList.toggle('is-scrolled', window.scrollY > 12);
                };
                syncNavbarScroll();
                window.addEventListener('scroll', syncNavbarScroll, { passive: true });
            }

            // Denyut live halus pada angka sensor demo HP (mode Normal) agar terasa hidup
            var mockLiveSamples = [
                { t: '24.5', m: '72' },
                { t: '24.6', m: '73' },
                { t: '24.4', m: '72' },
                { t: '24.7', m: '71' }
            ];
            var mockSampleIdx = 0;
            setInterval(function () {
                if (document.hidden || currentPreviewMode !== 'normal') return;
                mockSampleIdx = (mockSampleIdx + 1) % mockLiveSamples.length;
                var s = mockLiveSamples[mockSampleIdx];
                var vt = document.getElementById('mockValTemp');
                var vm = document.getElementById('mockValMoist');
                if (vt) {
                    vt.innerHTML = s.t + '<small>°C</small>';
                    vt.classList.remove('mock-val-pop');
                    void vt.offsetWidth;
                    vt.classList.add('mock-val-pop');
                }
                if (vm) {
                    vm.innerHTML = s.m + '<small>%</small>';
                    vm.classList.remove('mock-val-pop');
                    void vm.offsetWidth;
                    vm.classList.add('mock-val-pop');
                }
            }, 3400);

            // Deteksi iPhone / iPad
            var ua = navigator.userAgent || '';
            if (/iPhone|iPad|iPod/i.test(ua)) {
                var iosBox = document.getElementById('iosNoticeBox');
                if (iosBox) iosBox.classList.remove('d-none');
            }

            // Tutup navbar collapse saat link diklik di mobile & scroll presisi tepat di bawah navbar
            var navCollapse = document.getElementById('sgNavbarMenu');
            document.querySelectorAll('a[href^="#"]').forEach(function (link) {
                link.addEventListener('click', function (e) {
                    var href = link.getAttribute('href');
                    if (!href || href === '#' || href === '#konten-utama') return;
                    var target = document.querySelector(href);
                    if (!target) return;
                    e.preventDefault();
                    if (navCollapse && typeof bootstrap !== 'undefined') {
                        var inst = bootstrap.Collapse.getInstance(navCollapse);
                        if (inst) inst.hide();
                    }
                    var navEl = document.querySelector('.sg-navbar');
                    var navH = navEl ? navEl.offsetHeight : 64;
                    var extraDrop = (href === '#beranda') ? 0 : 28;
                    var targetY = (href === '#beranda')
                        ? 0
                        : Math.max(0, target.getBoundingClientRect().top + window.scrollY - navH + extraDrop);
                    window.scrollTo({ top: targetY, behavior: 'smooth' });
                    if (history.replaceState) {
                        history.replaceState(null, '', href);
                    }
                });
            });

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

            // Stagger Reveal Motion (UI/UX Pro Max Standard Motion, skip jika reduced-motion)
            var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            var revealEls = document.querySelectorAll('.reveal-item');
            if (prefersReduced || !('IntersectionObserver' in window)) {
                revealEls.forEach(function (el) { el.classList.add('is-revealed'); });
            } else {
                var revealObs = new IntersectionObserver(function (entries) {
                    var visibleBatch = 0;
                    entries.forEach(function (entry) {
                        var target = entry.target;
                        if (target._revealTimer) {
                            clearTimeout(target._revealTimer);
                            target._revealTimer = null;
                        }
                        if (entry.isIntersecting) {
                            var delay = Math.min(visibleBatch * 85, 320);
                            visibleBatch++;
                            target._revealTimer = setTimeout(function () {
                                target.classList.add('is-revealed');
                                target._revealTimer = null;
                            }, delay);
                        } else {
                            target.classList.remove('is-revealed');
                        }
                    });
                }, { threshold: 0.08, rootMargin: '0px' });
                revealEls.forEach(function (el) { revealObs.observe(el); });
            }
        });
    </script>
</body>

</html>
