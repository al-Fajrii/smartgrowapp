<!-- ==========================================================================
     LAYAR AUTENTIKASI NATIVE MOBILE / APK (MASUK, DAFTAR AKUN, & MODE DEMO)
     Desain Full-Bleed Deep Forest Header + Edge-to-Edge Sheet (Native Android)
     ========================================================================== -->
<div class="apk-auth-wrap">
    <!-- Hero Branding Atas (Clean Full-Bleed Deep Forest) -->
    <div class="apk-auth-hero">
        <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
            <div class="apk-auth-brand-row mb-0">
                <span class="apk-auth-logo">
                    <img src="<?= base_url('assets/icons/icon-192x192.png') ?>" alt="Logo SmartGrow">
                </span>
                <div class="min-w-0">
                    <div class="apk-auth-brand">Smart<span>Grow</span></div>
                    <div class="apk-auth-brand-sub">Hidroponik Pintar</div>
                </div>
            </div>

            <button type="button" class="mobile-theme-switch is-on-dark" id="mobileAuthThemeToggle" onclick="toggleMobileTheme()"
                aria-label="Ganti mode terang atau gelap" aria-pressed="false" title="Mode Gelap / Terang">
                <span class="mobile-theme-knob" aria-hidden="true"></span>
                <span class="mobile-theme-icon is-sun" aria-hidden="true"><i class="bi bi-sun-fill"></i></span>
                <span class="mobile-theme-icon is-moon" aria-hidden="true"><i class="bi bi-moon-stars-fill"></i></span>
            </button>
        </div>
        <h1 class="apk-auth-title" id="apkAuthHeading">Selamat Datang</h1>
        <p class="apk-auth-sub" id="apkAuthSubheading">
            Masuk untuk memantau suhu udara, kelembaban media, dan otomasi kebun Anda.
        </p>
    </div>

    <!-- Bottom Sheet Penuh Edge-to-Edge (Tanpa sudut bertumpuk & tanpa ruang kosong janggal) -->
    <div class="apk-auth-sheet">
        <div class="apk-auth-sheet-main">
            <!-- Switcher Tab Masuk / Daftar Akun -->
            <div class="apk-auth-tabs" role="tablist" aria-label="Pilih Masuk atau Daftar Akun">
                <button type="button" class="apk-auth-tab active" role="tab" id="apkTabLogin"
                    aria-selected="true" aria-controls="apkPaneLogin" onclick="switchApkAuthTab('login')">
                    <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                    <span>Masuk</span>
                </button>
                <button type="button" class="apk-auth-tab" role="tab" id="apkTabRegister"
                    aria-selected="false" aria-controls="apkPaneRegister" onclick="switchApkAuthTab('register')">
                    <i class="bi bi-person-plus" aria-hidden="true"></i>
                    <span>Daftar Akun</span>
                </button>
            </div>

            <!-- Alert Error & Sukses -->
            <div id="apkAuthErrorBox" class="apk-auth-alert is-danger d-none" role="alert" tabindex="-1" aria-live="assertive">
                <i class="bi bi-exclamation-triangle-fill flex-shrink-0" aria-hidden="true"></i>
                <span id="apkAuthErrorText">Periksa kembali data Anda.</span>
            </div>

            <div id="apkAuthSuccessBox" class="apk-auth-alert is-success d-none" role="status" aria-live="polite">
                <i class="bi bi-check-circle-fill flex-shrink-0" aria-hidden="true"></i>
                <span id="apkAuthSuccessText">Berhasil masuk...</span>
            </div>

            <!-- TAB 1: MASUK -->
            <div id="apkPaneLogin" role="tabpanel" aria-labelledby="apkTabLogin">
                <form id="apkFormLogin" novalidate onsubmit="handleApkLoginSubmit(event)">
                    <div class="apk-field-group">
                        <label for="apkLoginEmail" class="apk-field-label">
                            Alamat Email <span class="apk-req" aria-hidden="true">*</span>
                        </label>
                        <div class="apk-input-wrap">
                            <span class="apk-input-icon" aria-hidden="true"><i class="bi bi-envelope"></i></span>
                            <input type="email" id="apkLoginEmail" class="apk-input"
                                autocomplete="email" inputmode="email" spellcheck="false"
                                placeholder="nama@email.com" aria-describedby="apkLoginEmailErr" required>
                        </div>
                        <div id="apkLoginEmailErr" class="apk-field-error d-none" aria-live="polite"></div>
                    </div>

                    <div class="apk-field-group">
                        <div class="apk-label-row">
                            <label for="apkLoginPassword" class="apk-field-label mb-0">
                                Kata Sandi <span class="apk-req" aria-hidden="true">*</span>
                            </label>
                            <button type="button" class="apk-link-btn" onclick="toggleApkResetBox()">
                                Lupa kata sandi?
                            </button>
                        </div>
                        <div class="apk-input-wrap">
                            <span class="apk-input-icon" aria-hidden="true"><i class="bi bi-lock"></i></span>
                            <input type="password" id="apkLoginPassword" class="apk-input has-trailing"
                                autocomplete="current-password"
                                placeholder="Masukkan kata sandi" aria-describedby="apkLoginPasswordErr" required>
                            <button type="button" class="apk-pass-toggle"
                                onclick="toggleApkPasswordVisibility('apkLoginPassword', this, 'kata sandi')"
                                aria-label="Tampilkan kata sandi" aria-pressed="false">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div id="apkLoginPasswordErr" class="apk-field-error d-none" aria-live="polite"></div>
                    </div>

                    <label class="apk-remember-row" for="apkRememberMe">
                        <input type="checkbox" id="apkRememberMe" class="apk-remember-check" checked>
                        <span>Ingat sesi di ponsel ini</span>
                    </label>

                    <button type="submit" id="apkBtnLoginSubmit" class="apk-btn-primary w-100">
                        <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                        <span>Masuk ke SmartGrow</span>
                    </button>
                </form>

                <!-- Panel Lupa Kata Sandi Ringkas -->
                <div id="apkResetBox" class="apk-reset-box d-none">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                        <strong style="font-size: 0.8rem; color: var(--tp-ink);">Atur Ulang Kata Sandi</strong>
                        <button type="button" class="apk-link-btn" onclick="toggleApkResetBox(false)">Tutup</button>
                    </div>
                    <form id="apkFormReset" novalidate onsubmit="handleApkResetSubmit(event)">
                        <div class="apk-field-group mb-2">
                            <label for="apkResetEmail" class="apk-field-label">Email Akun Anda</label>
                            <div class="apk-input-wrap">
                                <span class="apk-input-icon" aria-hidden="true"><i class="bi bi-envelope"></i></span>
                                <input type="email" id="apkResetEmail" class="apk-input"
                                    autocomplete="email" inputmode="email" placeholder="nama@email.com" required>
                            </div>
                        </div>
                        <button type="submit" id="apkBtnResetSubmit" class="apk-btn-secondary w-100">
                            <i class="bi bi-send" aria-hidden="true"></i>
                            <span>Kirim Tautan Reset</span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- TAB 2: DAFTAR AKUN -->
            <div id="apkPaneRegister" class="d-none" role="tabpanel" aria-labelledby="apkTabRegister">
                <form id="apkFormRegister" novalidate onsubmit="handleApkRegisterSubmit(event)">
                    <div class="apk-field-group">
                        <label for="apkRegisterName" class="apk-field-label">
                            Nama Lengkap <span class="apk-req" aria-hidden="true">*</span>
                        </label>
                        <div class="apk-input-wrap">
                            <span class="apk-input-icon" aria-hidden="true"><i class="bi bi-person"></i></span>
                            <input type="text" id="apkRegisterName" class="apk-input"
                                autocomplete="name"
                                placeholder="Masukkan nama lengkap" aria-describedby="apkRegisterNameErr" required>
                        </div>
                        <div id="apkRegisterNameErr" class="apk-field-error d-none" aria-live="polite"></div>
                    </div>

                    <div class="apk-field-group">
                        <label for="apkRegisterEmail" class="apk-field-label">
                            Alamat Email <span class="apk-req" aria-hidden="true">*</span>
                        </label>
                        <div class="apk-input-wrap">
                            <span class="apk-input-icon" aria-hidden="true"><i class="bi bi-envelope"></i></span>
                            <input type="email" id="apkRegisterEmail" class="apk-input"
                                autocomplete="email" inputmode="email" spellcheck="false"
                                placeholder="nama@email.com" aria-describedby="apkRegisterEmailErr" required>
                        </div>
                        <div id="apkRegisterEmailErr" class="apk-field-error d-none" aria-live="polite"></div>
                    </div>

                    <div class="apk-field-group">
                        <label for="apkRegisterPassword" class="apk-field-label">
                            Kata Sandi <span class="apk-req" aria-hidden="true">*</span>
                        </label>
                        <div class="apk-input-wrap">
                            <span class="apk-input-icon" aria-hidden="true"><i class="bi bi-lock"></i></span>
                            <input type="password" id="apkRegisterPassword" class="apk-input has-trailing"
                                autocomplete="new-password"
                                placeholder="Minimal 8 karakter" aria-describedby="apkRegisterPassHint apkRegisterPasswordErr" required>
                            <button type="button" class="apk-pass-toggle"
                                onclick="toggleApkPasswordVisibility('apkRegisterPassword', this, 'kata sandi')"
                                aria-label="Tampilkan kata sandi" aria-pressed="false">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div id="apkRegisterPassHint" class="apk-field-hint">
                            Minimal 8 karakter (kombinasi huruf dan angka lebih aman).
                        </div>
                        <div id="apkRegisterPasswordErr" class="apk-field-error d-none" aria-live="polite"></div>
                    </div>

                    <div class="apk-field-group">
                        <label for="apkRegisterConfirm" class="apk-field-label">
                            Konfirmasi Kata Sandi <span class="apk-req" aria-hidden="true">*</span>
                        </label>
                        <div class="apk-input-wrap">
                            <span class="apk-input-icon" aria-hidden="true"><i class="bi bi-shield-check"></i></span>
                            <input type="password" id="apkRegisterConfirm" class="apk-input has-trailing"
                                autocomplete="new-password"
                                placeholder="Ulangi kata sandi" aria-describedby="apkRegisterConfirmErr" required>
                            <button type="button" class="apk-pass-toggle"
                                onclick="toggleApkPasswordVisibility('apkRegisterConfirm', this, 'konfirmasi kata sandi')"
                                aria-label="Tampilkan konfirmasi kata sandi" aria-pressed="false">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div id="apkRegisterConfirmErr" class="apk-field-error d-none" aria-live="polite"></div>
                    </div>

                    <button type="submit" id="apkBtnRegisterSubmit" class="apk-btn-primary w-100 mt-1">
                        <i class="bi bi-person-plus" aria-hidden="true"></i>
                        <span>Buat Akun SmartGrow</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Footer Sheet: Mode Demo + Info Aplikasi -->
        <div class="apk-auth-sheet-foot">
            <div class="apk-auth-divider" aria-hidden="true">atau coba tanpa akun</div>

            <button type="button" class="apk-btn-secondary w-100" onclick="handleApkDemoLogin()">
                <i class="bi bi-play-circle" aria-hidden="true"></i>
                <span>Masuk ke Mode Demo</span>
            </button>

            <div class="apk-auth-footnote">
                SmartGrow IoT &bull; Pemantauan Hidroponik Cloud
            </div>
        </div>
    </div>
</div>
