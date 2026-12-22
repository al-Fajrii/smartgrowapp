<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($page_title ?? 'Masuk & Daftar — SmartGrow Hidroponik Pintar') ?></title>
    <meta name="description" content="Masuk atau daftar akun SmartGrow untuk memantau suhu udara, kelembaban media tanam, dan otomasi pompa kebun hidroponik Anda.">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" id="metaThemeColor" content="#f5f3ec">
    <link rel="icon" type="image/png" href="<?= base_url('assets/icons/icon-192x192.png') ?>">

    <!-- Tipografi: Plus Jakarta Sans + Playfair Display (Italic Accent) + JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Playfair+Display:ital,wght@1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap Grid & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Design System Organic Biophilic SmartGrow -->
    <link href="<?= base_url('assets/css/website.css') ?>" rel="stylesheet">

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

<body class="sg-auth-page">
    <a href="#konten-login" class="skip-link">Lewati ke formulir autentikasi</a>

    <!-- TOPBAR -->
    <header class="sg-navbar sticky-top">
        <div class="container">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <a class="sg-brand" href="<?= esc($home_url ?? '/') ?>">
                    <span class="sg-brand-logo">
                        <img src="<?= base_url('assets/icons/icon-192x192.png') ?>" alt="Logo SmartGrow">
                    </span>
                    <span>
                        <span class="sg-brand-name">Smart<span class="sg-brand-accent">Grow</span></span>
                        <span class="sg-brand-sub">Aplikasi Hidroponik Android</span>
                    </span>
                </a>

                <div class="d-flex align-items-center gap-2">
                    <a href="<?= esc($home_url ?? '/') ?>" class="sg-nav-link d-none d-sm-inline-flex gap-1">
                        <i class="bi bi-arrow-left" aria-hidden="true"></i>
                        <span>Beranda</span>
                    </a>
                    <button type="button" class="sg-icon-btn" id="themeToggleLogin" onclick="toggleLoginTheme()"
                        aria-label="Ganti mode terang atau gelap" aria-pressed="false" title="Ganti tema">
                        <i class="bi bi-circle-half" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>
    </header>

    <!-- MAIN CONTENT: SPLIT EDITORIAL + LOGIN / REGISTER FORM -->
    <main id="konten-login" class="sg-auth-main">
        <div class="sg-hero-pattern" aria-hidden="true"></div>
        <div class="container">
            <div class="sg-auth-shell">
                <div class="row g-4 align-items-stretch">
                    <!-- KARTU AUTH (PRIORITAS UTAMA DI MOBILE: order-1, DESKTOP KANAN: order-lg-2) -->
                    <div class="col-lg-6 order-1 order-lg-2">
                        <section class="sg-auth-card" aria-labelledby="authHeading">
                            <div>
                                <h1 id="authHeading" class="sg-auth-card-title">Masuk ke SmartGrow</h1>
                                <p id="authSubheading" class="sg-auth-card-sub">
                                    Kelola sensor suhu udara, kelembaban media, dan otomasi pompa kebun Anda dari mana saja.
                                </p>
                            </div>

                            <!-- Switcher Mode: Masuk / Daftar Akun -->
                            <div class="sg-auth-tabs" role="tablist" aria-label="Pilih Masuk atau Daftar Akun" onkeydown="handleAuthTabKeydown(event)">
                                <button type="button" class="sg-auth-tab active" role="tab" id="tabAuthLogin"
                                    aria-selected="true" aria-controls="paneAuthLogin" tabindex="0"
                                    onclick="switchAuthTab('login')">
                                    <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                                    <span>Masuk</span>
                                </button>
                                <button type="button" class="sg-auth-tab" role="tab" id="tabAuthRegister"
                                    aria-selected="false" aria-controls="paneAuthRegister" tabindex="-1"
                                    onclick="switchAuthTab('register')">
                                    <i class="bi bi-person-plus" aria-hidden="true"></i>
                                    <span>Daftar Akun</span>
                                </button>
                            </div>

                            <!-- Focusable Error Summary (WCAG 2.2) -->
                            <div id="authErrorSummary" class="sg-auth-alert sg-auth-alert-danger d-none" role="alert" tabindex="-1" aria-live="assertive">
                                <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                                <div class="min-w-0">
                                    <strong id="authErrorSummaryTitle">Periksa kembali data Anda:</strong>
                                    <ul id="authErrorSummaryList" class="sg-auth-error-list d-none"></ul>
                                </div>
                            </div>

                            <!-- Success Banner -->
                            <div id="authSuccessBanner" class="sg-auth-alert sg-auth-alert-success d-none" role="status" aria-live="polite">
                                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                <span id="authSuccessText">Berhasil masuk. Mengarahkan ke aplikasi...</span>
                            </div>

                            <!-- TAB 1: MASUK (LOGIN) -->
                            <div id="paneAuthLogin" role="tabpanel" aria-labelledby="tabAuthLogin">
                                <form id="formEmailLogin" novalidate>
                                    <div class="sg-form-group">
                                        <div class="sg-form-label-row">
                                            <label for="loginEmail" class="sg-form-label">
                                                Alamat Email <span class="sg-required-mark" aria-hidden="true">*</span>
                                            </label>
                                        </div>
                                        <div class="sg-input-wrap">
                                            <span class="sg-input-icon" aria-hidden="true"><i class="bi bi-envelope"></i></span>
                                            <input type="email" id="loginEmail" name="email" class="sg-input"
                                                autocomplete="email" inputmode="email" spellcheck="false"
                                                placeholder="nama@email.com"
                                                aria-describedby="loginEmailError" required>
                                        </div>
                                        <div id="loginEmailError" class="sg-field-error d-none" aria-live="polite"></div>
                                    </div>

                                    <div class="sg-form-group">
                                        <div class="sg-form-label-row">
                                            <label for="loginPassword" class="sg-form-label">
                                                Kata Sandi <span class="sg-required-mark" aria-hidden="true">*</span>
                                            </label>
                                            <button type="button" class="sg-link-btn" onclick="openResetModal(this)">
                                                Lupa kata sandi?
                                            </button>
                                        </div>
                                        <div class="sg-input-wrap">
                                            <span class="sg-input-icon" aria-hidden="true"><i class="bi bi-lock"></i></span>
                                            <input type="password" id="loginPassword" name="password" class="sg-input has-trailing"
                                                autocomplete="current-password"
                                                placeholder="Masukkan kata sandi"
                                                aria-describedby="loginPasswordError" required>
                                            <button type="button" class="sg-password-toggle"
                                                onclick="toggleSecretVisibility('loginPassword', this, 'kata sandi')"
                                                aria-label="Tampilkan kata sandi" aria-pressed="false">
                                                <i class="bi bi-eye" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                        <div id="loginPasswordError" class="sg-field-error d-none" aria-live="polite"></div>
                                    </div>

                                    <div class="sg-check-row">
                                        <label class="sg-check-label" for="rememberEmail">
                                            <input type="checkbox" id="rememberEmail" class="sg-check-input" checked>
                                            <span>Ingat sesi di perangkat ini</span>
                                        </label>
                                    </div>

                                    <button type="submit" id="btnSubmitEmail" class="btn-sg-primary w-100">
                                        <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                                        <span>Masuk ke SmartGrow</span>
                                    </button>
                                </form>
                            </div>

                            <!-- TAB 2: DAFTAR AKUN (REGISTER) -->
                            <div id="paneAuthRegister" class="d-none" role="tabpanel" aria-labelledby="tabAuthRegister">
                                <form id="formEmailRegister" novalidate>
                                    <div class="sg-form-group">
                                        <div class="sg-form-label-row">
                                            <label for="registerName" class="sg-form-label">
                                                Nama Lengkap <span class="sg-required-mark" aria-hidden="true">*</span>
                                            </label>
                                        </div>
                                        <div class="sg-input-wrap">
                                            <span class="sg-input-icon" aria-hidden="true"><i class="bi bi-person"></i></span>
                                            <input type="text" id="registerName" name="full_name" class="sg-input"
                                                autocomplete="name"
                                                placeholder="Contoh: Syafiq Al Fajri"
                                                aria-describedby="registerNameError" required>
                                        </div>
                                        <div id="registerNameError" class="sg-field-error d-none" aria-live="polite"></div>
                                    </div>

                                    <div class="sg-form-group">
                                        <div class="sg-form-label-row">
                                            <label for="registerEmail" class="sg-form-label">
                                                Alamat Email <span class="sg-required-mark" aria-hidden="true">*</span>
                                            </label>
                                        </div>
                                        <div class="sg-input-wrap">
                                            <span class="sg-input-icon" aria-hidden="true"><i class="bi bi-envelope"></i></span>
                                            <input type="email" id="registerEmail" name="email" class="sg-input"
                                                autocomplete="email" inputmode="email" spellcheck="false"
                                                placeholder="nama@email.com"
                                                aria-describedby="registerEmailError" required>
                                        </div>
                                        <div id="registerEmailError" class="sg-field-error d-none" aria-live="polite"></div>
                                    </div>

                                    <div class="sg-form-group">
                                        <div class="sg-form-label-row">
                                            <label for="registerPassword" class="sg-form-label">
                                                Kata Sandi <span class="sg-required-mark" aria-hidden="true">*</span>
                                            </label>
                                        </div>
                                        <div class="sg-input-wrap">
                                            <span class="sg-input-icon" aria-hidden="true"><i class="bi bi-lock"></i></span>
                                            <input type="password" id="registerPassword" name="password" class="sg-input has-trailing"
                                                autocomplete="new-password"
                                                placeholder="Minimal 6 karakter"
                                                aria-describedby="registerPasswordHint registerPasswordError" required>
                                            <button type="button" class="sg-password-toggle"
                                                onclick="toggleSecretVisibility('registerPassword', this, 'kata sandi')"
                                                aria-label="Tampilkan kata sandi" aria-pressed="false">
                                                <i class="bi bi-eye" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                        <div id="registerPasswordHint" class="sg-field-hint">
                                            Gunakan minimal 6 karakter (kombinasi huruf dan angka lebih disarankan).
                                        </div>
                                        <div id="registerPasswordError" class="sg-field-error d-none" aria-live="polite"></div>
                                    </div>

                                    <div class="sg-form-group">
                                        <div class="sg-form-label-row">
                                            <label for="registerPasswordConfirm" class="sg-form-label">
                                                Konfirmasi Kata Sandi <span class="sg-required-mark" aria-hidden="true">*</span>
                                            </label>
                                        </div>
                                        <div class="sg-input-wrap">
                                            <span class="sg-input-icon" aria-hidden="true"><i class="bi bi-shield-check"></i></span>
                                            <input type="password" id="registerPasswordConfirm" name="password_confirm" class="sg-input has-trailing"
                                                autocomplete="new-password"
                                                placeholder="Ulangi kata sandi"
                                                aria-describedby="registerPasswordConfirmError" required>
                                            <button type="button" class="sg-password-toggle"
                                                onclick="toggleSecretVisibility('registerPasswordConfirm', this, 'konfirmasi kata sandi')"
                                                aria-label="Tampilkan konfirmasi kata sandi" aria-pressed="false">
                                                <i class="bi bi-eye" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                        <div id="registerPasswordConfirmError" class="sg-field-error d-none" aria-live="polite"></div>
                                    </div>

                                    <div class="sg-form-group">
                                        <div class="sg-form-label-row">
                                            <label for="registerDeviceId" class="sg-form-label">
                                                ID Perangkat ESP32 <span style="font-weight:500;color:var(--ink-muted);">(Opsional)</span>
                                            </label>
                                        </div>
                                        <div class="sg-input-wrap">
                                            <span class="sg-input-icon" aria-hidden="true"><i class="bi bi-cpu"></i></span>
                                            <input type="text" id="registerDeviceId" name="device_id" class="sg-input font-mono-sg"
                                                spellcheck="false"
                                                value="<?= esc($device_id ?? 'SG-LITE-001') ?>"
                                                placeholder="SG-LITE-001"
                                                aria-describedby="registerDeviceIdHint registerDeviceIdError">
                                        </div>
                                        <div id="registerDeviceIdHint" class="sg-field-hint">
                                            Biarkan default <span class="font-mono-sg">SG-LITE-001</span> jika belum mengganti ID perangkat.
                                        </div>
                                        <div id="registerDeviceIdError" class="sg-field-error d-none" aria-live="polite"></div>
                                    </div>

                                    <button type="submit" id="btnSubmitRegister" class="btn-sg-primary w-100">
                                        <i class="bi bi-person-plus" aria-hidden="true"></i>
                                        <span>Buat Akun SmartGrow</span>
                                    </button>
                                </form>
                            </div>

                            <!-- JALUR ALTERNATIF / MODE DEMO -->
                            <div class="sg-auth-divider" aria-hidden="true">atau coba tanpa akun</div>

                            <button type="button" class="btn-sg-secondary w-100" onclick="handleDemoLogin()">
                                <i class="bi bi-phone" aria-hidden="true"></i>
                                <span>Masuk ke Demo Web Mobile</span>
                            </button>

                            <div class="sg-auth-foot-note">
                                <span>Belum punya aplikasi Android?</span>
                                <a href="<?= esc($apk_url ?? '/download/apk') ?>">
                                    <i class="bi bi-download me-1" aria-hidden="true"></i>Unduh SmartGrow APK
                                </a>
                            </div>
                        </section>
                    </div>

                    <!-- PANEL EDITORIAL BOTANICAL (DESKTOP KIRI: order-lg-1, MOBILE BAWAH: order-2) -->
                    <div class="col-lg-6 order-2 order-lg-1">
                        <aside class="sg-auth-aside" aria-label="Ringkasan ekosistem SmartGrow">
                            <div>
                                <div class="sg-auth-aside-eyebrow">
                                    <i class="bi bi-cloud-check" aria-hidden="true"></i>
                                    <span>SMARTGROW CLOUD &bull; SUPABASE AUTH</span>
                                </div>
                                <h2 class="sg-auth-aside-title">
                                    Satu akun untuk memantau kebun tetap <span class="font-editorial-italic">segar &amp; otomatis</span>.
                                </h2>
                                <p class="sg-auth-aside-lead">
                                    Akun SmartGrow tersimpan aman di Supabase Auth &amp; tabel profil, sehingga seluruh data sensor ESP32 dan jadwal otomasi kebun Anda selalu tersinkron.
                                </p>
                            </div>

                            <!-- Cuplikan Telemetri -->
                            <div class="sg-auth-telemetry-card">
                                <div class="sg-auth-telemetry-head">
                                    <span class="sg-auth-device-badge">
                                        <i class="bi bi-hdd-network" aria-hidden="true"></i>
                                        <span><?= esc($device_id ?? 'SG-LITE-001') ?></span>
                                    </span>
                                    <span class="sg-auth-online-tag">
                                        <span class="mock-pill-live-dot" aria-hidden="true"></span>
                                        <span>Cloud Siap</span>
                                    </span>
                                </div>
                                <div class="sg-auth-metrics-grid">
                                    <div class="sg-auth-metric">
                                        <div class="sg-auth-metric-label">Suhu Udara</div>
                                        <div class="sg-auth-metric-value">24.5°C</div>
                                    </div>
                                    <div class="sg-auth-metric">
                                        <div class="sg-auth-metric-label">Kelembaban</div>
                                        <div class="sg-auth-metric-value">72%</div>
                                    </div>
                                    <div class="sg-auth-metric">
                                        <div class="sg-auth-metric-label">Pompa Air</div>
                                        <div class="sg-auth-metric-value" style="color:#93d9ab;">AUTO</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Poin Keunggulan -->
                            <ul class="sg-auth-trust-list">
                                <li>
                                    <i class="bi bi-shield-lock-fill" aria-hidden="true"></i>
                                    <span>Autentikasi email &amp; kata sandi terenkripsi melalui Supabase Auth + Row Level Security.</span>
                                </li>
                                <li>
                                    <i class="bi bi-droplet-half" aria-hidden="true"></i>
                                    <span>Auto-cutoff pompa saat air tandon habis demi menjaga keamanan peralatan.</span>
                                </li>
                                <li>
                                    <i class="bi bi-graph-up-arrow" aria-hidden="true"></i>
                                    <span>Riwayat grafik 24 jam &amp; 30 hari plus preset riset Selada, Pakcoy, dan Stroberi.</span>
                                </li>
                            </ul>
                        </aside>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- FOOTER RINGKAS -->
    <footer class="sg-footer">
        <div class="container">
            <div class="d-flex flex-column flex-md-row align-items-center justify-content-between gap-2 text-center text-md-start">
                <div>
                    &copy; <?= date('Y') ?> <strong style="color:var(--ink-primary);">SmartGrow</strong> &mdash; Sistem Hidroponik Pintar ESP32 &amp; Supabase Cloud.
                </div>
                <div class="d-flex align-items-center gap-3">
                    <a href="<?= esc($home_url ?? '/') ?>">Beranda</a>
                    <a href="<?= esc($mobile_url ?? '/mobile') ?>">Demo Mobile</a>
                    <a href="<?= esc($apk_url ?? '/download/apk') ?>">Unduh APK</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- MODAL LUPA KATA SANDI (AKSESIBEL: ESCAPE + FOCUS RETURN) -->
    <div id="resetPasswordModal" class="sg-modal-backdrop d-none" role="dialog" aria-modal="true" aria-labelledby="resetModalTitle">
        <div class="sg-modal-dialog">
            <div class="sg-modal-header">
                <div>
                    <h2 id="resetModalTitle" class="sg-modal-title">Atur Ulang Kata Sandi</h2>
                    <p class="sg-field-hint mt-1 mb-0">
                        Masukkan alamat email akun SmartGrow Anda untuk menerima tautan pemulihan.
                    </p>
                </div>
                <button type="button" class="sg-icon-btn flex-shrink-0" onclick="closeResetModal()" aria-label="Tutup dialog atur ulang kata sandi">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>

            <form id="formResetPassword" novalidate>
                <div class="sg-form-group">
                    <div class="sg-form-label-row">
                        <label for="resetEmailInput" class="sg-form-label">
                            Alamat Email <span class="sg-required-mark" aria-hidden="true">*</span>
                        </label>
                    </div>
                    <div class="sg-input-wrap">
                        <span class="sg-input-icon" aria-hidden="true"><i class="bi bi-envelope"></i></span>
                        <input type="email" id="resetEmailInput" name="reset_email" class="sg-input"
                            autocomplete="email" inputmode="email" placeholder="nama@email.com"
                            aria-describedby="resetEmailError" required>
                    </div>
                    <div id="resetEmailError" class="sg-field-error d-none" aria-live="polite"></div>
                </div>

                <div class="d-flex gap-2 justify-content-end">
                    <button type="button" class="btn-sg-secondary" onclick="closeResetModal()">Batal</button>
                    <button type="submit" id="btnSubmitReset" class="btn-sg-primary">
                        <i class="bi bi-send" aria-hidden="true"></i>
                        <span>Kirim Tautan Reset</span>
                    </button>
                </div>

                <div id="resetFeedbackBox" class="d-none" role="status" aria-live="polite"></div>
            </form>
        </div>
    </div>

    <script>
        window.SMARTGROW_AUTH_CONFIG = <?= json_encode([
            'homeUrl'         => $home_url ?? '/',
            'mobileUrl'       => $mobile_url ?? '/mobile',
            'initialTab'      => $initial_tab ?? 'login',
            'defaultDeviceId' => $device_id ?? 'SG-LITE-001',
            'supabaseUrl'     => $supabase_url ?? '',
            'supabaseKey'     => $supabase_key ?? '',
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <script src="<?= base_url('assets/js/login.js') ?>"></script>
</body>

</html>
