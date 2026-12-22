/**
 * SMARTGROW — Interaksi & Validasi Halaman Login
 * Mendukung:
 * - Sinkronisasi tema terang/gelap dengan website utama
 * - Tab Akun Email & ID Perangkat (keyboard ArrowLeft/ArrowRight)
 * - Validasi aksesibel (inline error + focusable error summary + clear-on-fix)
 * - Integrasi Supabase Auth (jika dikonfigurasi) & fallback sesi lokal/demo
 * - Dialog Lupa Kata Sandi dengan focus trap & Escape-to-close
 */
(function () {
    'use strict';

    var authConfig = window.SMARTGROW_AUTH_CONFIG || {
        mobileUrl: '/mobile',
        homeUrl: '/',
        defaultDeviceId: 'SG-LITE-001',
        supabaseUrl: '',
        supabaseKey: ''
    };

    var activeTab = 'email';
    var isSubmitting = false;
    var lastModalTrigger = null;

    function getStorage(remember) {
        try {
            return remember ? window.localStorage : window.sessionStorage;
        } catch (e) {
            return null;
        }
    }

    function hasLiveSupabaseConfig() {
        var url = String(authConfig.supabaseUrl || '').trim();
        var key = String(authConfig.supabaseKey || '').trim();
        if (!url || !key) return false;
        if (url.indexOf('your_project_ref') !== -1 || key.indexOf('your_anon_public_key') !== -1) return false;
        return /^https?:\/\//i.test(url);
    }

    /* =========================================================================
       1. TEMA TERANG / GELAP (SINKRON DENGAN LANDING PAGE)
       ========================================================================= */
    function updateThemeUI(theme) {
        var isDark = theme === 'dark';
        var iconCls = isDark ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
        var btn = document.getElementById('themeToggleLogin');
        if (btn) {
            btn.innerHTML = '<i class="' + iconCls + '" aria-hidden="true"></i>';
            btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
        }
        var meta = document.getElementById('metaThemeColor');
        if (meta) {
            meta.setAttribute('content', isDark ? '#0f1512' : '#f5f3ec');
        }
    }

    window.toggleLoginTheme = function () {
        var root = document.documentElement;
        var current = root.getAttribute('data-theme');
        var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        var isCurrentlyDark = current ? current === 'dark' : prefersDark;
        var next = isCurrentlyDark ? 'light' : 'dark';
        root.setAttribute('data-theme', next);
        try {
            localStorage.setItem('smartgrow_web_theme', next);
        } catch (e) {}
        updateThemeUI(next);
    };

    /* =========================================================================
       2. TAB MODE MASUK (AKUN EMAIL / ID PERANGKAT)
       ========================================================================= */
    function clearFeedbackBanners() {
        var errBox = document.getElementById('authErrorSummary');
        var okBox = document.getElementById('authSuccessBanner');
        if (errBox) errBox.classList.add('d-none');
        if (okBox) okBox.classList.add('d-none');
    }

    window.switchAuthTab = function (mode) {
        activeTab = mode === 'device' ? 'device' : 'email';
        var tabEmail = document.getElementById('tabAuthEmail');
        var tabDevice = document.getElementById('tabAuthDevice');
        var paneEmail = document.getElementById('paneAuthEmail');
        var paneDevice = document.getElementById('paneAuthDevice');

        if (tabEmail) {
            var isEmail = activeTab === 'email';
            tabEmail.classList.toggle('active', isEmail);
            tabEmail.setAttribute('aria-selected', isEmail ? 'true' : 'false');
            tabEmail.setAttribute('tabindex', isEmail ? '0' : '-1');
        }
        if (tabDevice) {
            var isDevice = activeTab === 'device';
            tabDevice.classList.toggle('active', isDevice);
            tabDevice.setAttribute('aria-selected', isDevice ? 'true' : 'false');
            tabDevice.setAttribute('tabindex', isDevice ? '0' : '-1');
        }
        if (paneEmail) paneEmail.classList.toggle('d-none', activeTab !== 'email');
        if (paneDevice) paneDevice.classList.toggle('d-none', activeTab !== 'device');

        clearFeedbackBanners();
    };

    window.handleAuthTabKeydown = function (event) {
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
        event.preventDefault();
        var next = activeTab === 'email' ? 'device' : 'email';
        window.switchAuthTab(next);
        var nextEl = document.getElementById(next === 'email' ? 'tabAuthEmail' : 'tabAuthDevice');
        if (nextEl) nextEl.focus();
    };

    /* =========================================================================
       3. SHOW / HIDE PASSWORD & TOKEN
       ========================================================================= */
    window.toggleSecretVisibility = function (inputId, btnEl, labelName) {
        var input = document.getElementById(inputId);
        if (!input || !btnEl) return;
        var willShow = input.type === 'password';
        input.type = willShow ? 'text' : 'password';
        btnEl.setAttribute('aria-pressed', willShow ? 'true' : 'false');
        btnEl.setAttribute('aria-label', (willShow ? 'Sembunyikan ' : 'Tampilkan ') + labelName);
        btnEl.innerHTML = '<i class="bi ' + (willShow ? 'bi-eye-slash' : 'bi-eye') + '" aria-hidden="true"></i>';
    };

    /* =========================================================================
       4. VALIDASI AKSESIBEL (INLINE + FOCUSABLE SUMMARY + CLEAR ON FIX)
       ========================================================================= */
    function setFieldError(inputId, errorId, message) {
        var input = document.getElementById(inputId);
        var errEl = document.getElementById(errorId);
        if (!input || !errEl) return;

        if (message) {
            input.setAttribute('aria-invalid', 'true');
            errEl.innerHTML = '<i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i><span>' + escapeHtml(message) + '</span>';
            errEl.classList.remove('d-none');
        } else {
            input.removeAttribute('aria-invalid');
            errEl.textContent = '';
            errEl.classList.add('d-none');
        }
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function showErrorSummary(title, errors) {
        var summary = document.getElementById('authErrorSummary');
        var titleEl = document.getElementById('authErrorSummaryTitle');
        var listEl = document.getElementById('authErrorSummaryList');
        if (!summary || !titleEl || !listEl) return;

        titleEl.textContent = title;
        listEl.innerHTML = '';

        if (errors && errors.length > 0) {
            errors.forEach(function (item) {
                var li = document.createElement('li');
                if (item.inputId) {
                    var a = document.createElement('a');
                    a.href = '#' + item.inputId;
                    a.textContent = item.message;
                    a.addEventListener('click', function (e) {
                        e.preventDefault();
                        var target = document.getElementById(item.inputId);
                        if (target) target.focus();
                    });
                    li.appendChild(a);
                } else {
                    li.textContent = item.message;
                }
                listEl.appendChild(li);
            });
            listEl.classList.remove('d-none');
        } else {
            listEl.classList.add('d-none');
        }

        summary.classList.remove('d-none');
        summary.focus();
    }

    function showSuccessBanner(message) {
        var errBox = document.getElementById('authErrorSummary');
        var okBox = document.getElementById('authSuccessBanner');
        var okText = document.getElementById('authSuccessText');
        if (errBox) errBox.classList.add('d-none');
        if (okText) okText.textContent = message;
        if (okBox) okBox.classList.remove('d-none');
    }

    function validateEmailValue(raw) {
        var value = String(raw || '').trim();
        if (!value) return 'Alamat email wajib diisi.';
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
            return 'Format email belum valid. Contoh: nama@email.com';
        }
        return '';
    }

    function validatePasswordValue(raw) {
        var value = String(raw || '');
        if (!value.trim()) return 'Kata sandi wajib diisi.';
        if (value.length < 6) return 'Kata sandi minimal 6 karakter.';
        return '';
    }

    function validateDeviceIdValue(raw) {
        var value = String(raw || '').trim();
        if (!value) return 'ID perangkat ESP32 wajib diisi (contoh: SG-LITE-001).';
        if (!/^[A-Za-z0-9_-]{3,40}$/.test(value)) {
            return 'ID perangkat hanya boleh berisi huruf, angka, tanda hubung (-), atau garis bawah (_).';
        }
        return '';
    }

    function validateDeviceTokenValue(raw) {
        var value = String(raw || '').trim();
        if (!value) return 'Token perangkat wajib diisi.';
        if (value.length < 8) return 'Token perangkat minimal 8 karakter sesuai keamanan RLS Supabase.';
        return '';
    }

    function setSubmitLoading(btnId, loading, defaultHtml, loadingLabel) {
        var btn = document.getElementById(btnId);
        if (!btn) return;
        btn.disabled = loading;
        btn.setAttribute('aria-busy', loading ? 'true' : 'false');
        if (loading) {
            btn.innerHTML = '<span class="sg-btn-spinner" aria-hidden="true"></span><span>' + escapeHtml(loadingLabel) + '</span>';
        } else {
            btn.innerHTML = defaultHtml;
        }
    }

    function saveSessionAndRedirect(sessionData, remember, successMessage) {
        var store = getStorage(remember);
        if (store) {
            try {
                store.setItem('smartgrow_auth_session', JSON.stringify(sessionData));
            } catch (e) {}
        }
        showSuccessBanner(successMessage);
        setTimeout(function () {
            window.location.href = authConfig.mobileUrl || '/mobile';
        }, 700);
    }

    /* =========================================================================
       5. SUBMIT LOGIN EMAIL
       ========================================================================= */
    async function handleEmailFormSubmit(event) {
        event.preventDefault();
        if (isSubmitting) return;

        clearFeedbackBanners();

        var emailEl = document.getElementById('loginEmail');
        var passEl = document.getElementById('loginPassword');
        var rememberEl = document.getElementById('rememberEmail');

        var emailVal = emailEl ? emailEl.value.trim() : '';
        var passVal = passEl ? passEl.value : '';
        var remember = rememberEl ? Boolean(rememberEl.checked) : true;

        if (emailEl) emailEl.value = emailVal;

        var emailErr = validateEmailValue(emailVal);
        var passErr = validatePasswordValue(passVal);

        setFieldError('loginEmail', 'loginEmailError', emailErr);
        setFieldError('loginPassword', 'loginPasswordError', passErr);

        var errors = [];
        if (emailErr) errors.push({ inputId: 'loginEmail', message: emailErr });
        if (passErr) errors.push({ inputId: 'loginPassword', message: passErr });

        if (errors.length > 0) {
            if (errors.length === 1) {
                var singleTarget = document.getElementById(errors[0].inputId);
                if (singleTarget) singleTarget.focus();
            } else {
                showErrorSummary('Periksa kembali data masuk berikut:', errors);
            }
            return;
        }

        isSubmitting = true;
        var defaultBtnHtml = '<i class="bi bi-box-arrow-in-right" aria-hidden="true"></i><span>Masuk ke SmartGrow</span>';
        setSubmitLoading('btnSubmitEmail', true, defaultBtnHtml, 'Memverifikasi akun...');

        try {
            if (hasLiveSupabaseConfig()) {
                var endpoint = String(authConfig.supabaseUrl).replace(/\/+$/, '') + '/auth/v1/token?grant_type=password';
                var resp = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'apikey': authConfig.supabaseKey
                    },
                    body: JSON.stringify({ email: emailVal, password: passVal })
                });

                var payload = {};
                try {
                    payload = await resp.json();
                } catch (e) {}

                if (!resp.ok) {
                    var msg = (payload && (payload.error_description || payload.msg || payload.message))
                        ? String(payload.error_description || payload.msg || payload.message)
                        : 'Email atau kata sandi tidak cocok. Periksa kembali lalu coba lagi.';
                    if (/invalid login credentials/i.test(msg)) {
                        msg = 'Email atau kata sandi tidak sesuai. Pastikan akun sudah terdaftar di Supabase Auth atau gunakan Mode Demo.';
                    }
                    showErrorSummary('Gagal masuk ke akun SmartGrow', [{ inputId: 'loginEmail', message: msg }]);
                    return;
                }

                saveSessionAndRedirect({
                    mode: 'supabase_email',
                    email: emailVal,
                    accessToken: payload.access_token || '',
                    signedInAt: new Date().toISOString()
                }, remember, 'Berhasil masuk! Mengarahkan ke dashboard pemantauan kebun...');
                return;
            }

            // Mode pratinjau lokal ketika Supabase Auth belum dihubungkan di .env
            saveSessionAndRedirect({
                mode: 'local_preview',
                email: emailVal,
                deviceId: authConfig.defaultDeviceId || 'SG-LITE-001',
                signedInAt: new Date().toISOString()
            }, remember, 'Sesi lokal berhasil dibuat untuk ' + emailVal + '. Membuka aplikasi SmartGrow...');
        } catch (err) {
            showErrorSummary('Koneksi ke server sedang terganggu', [
                { message: 'Tidak dapat menghubungi layanan autentikasi. Periksa koneksi internet Anda atau coba Mode Demo.' }
            ]);
        } finally {
            isSubmitting = false;
            setSubmitLoading('btnSubmitEmail', false, defaultBtnHtml, 'Memverifikasi akun...');
        }
    }

    /* =========================================================================
       6. SUBMIT LOGIN ID PERANGKAT (ESP32 + TOKEN RLS)
       ========================================================================= */
    function handleDeviceFormSubmit(event) {
        event.preventDefault();
        if (isSubmitting) return;

        clearFeedbackBanners();

        var idEl = document.getElementById('loginDeviceId');
        var tokenEl = document.getElementById('loginDeviceToken');
        var rememberEl = document.getElementById('rememberDevice');

        var deviceIdVal = idEl ? idEl.value.trim().toUpperCase() : '';
        var tokenVal = tokenEl ? tokenEl.value.trim() : '';
        var remember = rememberEl ? Boolean(rememberEl.checked) : true;

        if (idEl) idEl.value = deviceIdVal;

        var idErr = validateDeviceIdValue(deviceIdVal);
        var tokenErr = validateDeviceTokenValue(tokenVal);

        setFieldError('loginDeviceId', 'loginDeviceIdError', idErr);
        setFieldError('loginDeviceToken', 'loginDeviceTokenError', tokenErr);

        var errors = [];
        if (idErr) errors.push({ inputId: 'loginDeviceId', message: idErr });
        if (tokenErr) errors.push({ inputId: 'loginDeviceToken', message: tokenErr });

        if (errors.length > 0) {
            if (errors.length === 1) {
                var singleTarget = document.getElementById(errors[0].inputId);
                if (singleTarget) singleTarget.focus();
            } else {
                showErrorSummary('Periksa kembali data perangkat ESP32:', errors);
            }
            return;
        }

        isSubmitting = true;
        var defaultBtnHtml = '<i class="bi bi-cpu" aria-hidden="true"></i><span>Hubungkan &amp; Masuk</span>';
        setSubmitLoading('btnSubmitDevice', true, defaultBtnHtml, 'Menghubungkan perangkat...');

        try {
            saveSessionAndRedirect({
                mode: 'device_token',
                deviceId: deviceIdVal,
                deviceToken: tokenVal,
                signedInAt: new Date().toISOString()
            }, remember, 'Perangkat ' + deviceIdVal + ' tersimpan. Membuka pemantauan kebun...');
        } finally {
            isSubmitting = false;
            setSubmitLoading('btnSubmitDevice', false, defaultBtnHtml, 'Menghubungkan perangkat...');
        }
    }

    /* =========================================================================
       7. MASUK CEPAT MODE DEMO
       ========================================================================= */
    window.handleDemoLogin = function () {
        if (isSubmitting) return;
        clearFeedbackBanners();
        saveSessionAndRedirect({
            mode: 'demo',
            email: 'demo@smartgrow.local',
            deviceId: authConfig.defaultDeviceId || 'SG-LITE-001',
            signedInAt: new Date().toISOString()
        }, false, 'Membuka SmartGrow dalam Mode Demo...');
    };

    /* =========================================================================
       8. DIALOG LUPA KATA SANDI (FOCUS MANAGEMENT & ESCAPE)
       ========================================================================= */
    window.openResetModal = function (triggerEl) {
        lastModalTrigger = triggerEl || document.activeElement;
        var modal = document.getElementById('resetPasswordModal');
        var resetEmail = document.getElementById('resetEmailInput');
        var loginEmail = document.getElementById('loginEmail');
        var feedback = document.getElementById('resetFeedbackBox');

        if (!modal) return;
        if (feedback) {
            feedback.classList.add('d-none');
            feedback.textContent = '';
        }
        setFieldError('resetEmailInput', 'resetEmailError', '');

        // Reuse email yang sudah diketik user (WCAG 2.2 redundant-entry)
        if (resetEmail && loginEmail && loginEmail.value.trim()) {
            resetEmail.value = loginEmail.value.trim();
        }

        modal.classList.remove('d-none');
        document.body.style.overflow = 'hidden';
        if (resetEmail) resetEmail.focus();
    };

    window.closeResetModal = function () {
        var modal = document.getElementById('resetPasswordModal');
        if (!modal) return;
        modal.classList.add('d-none');
        document.body.style.overflow = '';
        if (lastModalTrigger && typeof lastModalTrigger.focus === 'function') {
            lastModalTrigger.focus();
        }
    };

    async function handleResetSubmit(event) {
        event.preventDefault();
        var input = document.getElementById('resetEmailInput');
        var feedback = document.getElementById('resetFeedbackBox');
        var val = input ? input.value.trim() : '';
        if (input) input.value = val;

        var err = validateEmailValue(val);
        setFieldError('resetEmailInput', 'resetEmailError', err);
        if (err) {
            if (input) input.focus();
            return;
        }

        var defaultHtml = '<i class="bi bi-send" aria-hidden="true"></i><span>Kirim Tautan Reset</span>';
        setSubmitLoading('btnSubmitReset', true, defaultHtml, 'Mengirim tautan...');

        try {
            if (hasLiveSupabaseConfig()) {
                var endpoint = String(authConfig.supabaseUrl).replace(/\/+$/, '') + '/auth/v1/recover';
                await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'apikey': authConfig.supabaseKey
                    },
                    body: JSON.stringify({ email: val })
                });
            }

            if (feedback) {
                feedback.className = 'sg-auth-alert sg-auth-alert-success mt-3 mb-0';
                feedback.innerHTML = '<i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Jika email <strong>' + escapeHtml(val) + '</strong> terdaftar, tautan atur ulang kata sandi telah dikirim ke kotak masuk Anda.</span>';
                feedback.classList.remove('d-none');
            }
        } catch (e) {
            if (feedback) {
                feedback.className = 'sg-auth-alert sg-auth-alert-danger mt-3 mb-0';
                feedback.innerHTML = '<i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i><span>Gagal mengirim permintaan reset. Coba lagi beberapa saat.</span>';
                feedback.classList.remove('d-none');
            }
        } finally {
            setSubmitLoading('btnSubmitReset', false, defaultHtml, 'Mengirim tautan...');
        }
    }

    /* =========================================================================
       9. INISIALISASI EVENT LISTENER
       ========================================================================= */
    function bindFieldValidation(inputId, errorId, validatorFn) {
        var el = document.getElementById(inputId);
        if (!el) return;

        // Validasi saat blur hanya jika user sudah mengisi sesuatu (no-premature-validation)
        el.addEventListener('blur', function () {
            if (el.value.trim() === '') return;
            setFieldError(inputId, errorId, validatorFn(el.value));
        });

        // Clear-on-fix segera ketika field sedang menampilkan error
        el.addEventListener('input', function () {
            if (el.getAttribute('aria-invalid') === 'true') {
                setFieldError(inputId, errorId, validatorFn(el.value));
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        var savedTheme = document.documentElement.getAttribute('data-theme');
        var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        updateThemeUI(savedTheme || (prefersDark ? 'dark' : 'light'));

        var emailForm = document.getElementById('formEmailLogin');
        if (emailForm) emailForm.addEventListener('submit', handleEmailFormSubmit);

        var deviceForm = document.getElementById('formDeviceLogin');
        if (deviceForm) deviceForm.addEventListener('submit', handleDeviceFormSubmit);

        var resetForm = document.getElementById('formResetPassword');
        if (resetForm) resetForm.addEventListener('submit', handleResetSubmit);

        bindFieldValidation('loginEmail', 'loginEmailError', validateEmailValue);
        bindFieldValidation('loginPassword', 'loginPasswordError', validatePasswordValue);
        bindFieldValidation('loginDeviceId', 'loginDeviceIdError', validateDeviceIdValue);
        bindFieldValidation('loginDeviceToken', 'loginDeviceTokenError', validateDeviceTokenValue);
        bindFieldValidation('resetEmailInput', 'resetEmailError', validateEmailValue);

        // Tutup modal reset dengan Escape atau klik backdrop
        var modal = document.getElementById('resetPasswordModal');
        if (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) window.closeResetModal();
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !modal.classList.contains('d-none')) {
                    window.closeResetModal();
                }
            });
        }
    });
})();
