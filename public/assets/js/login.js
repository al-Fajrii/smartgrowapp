/**
 * SMARTGROW — Interaksi & Validasi Halaman Masuk & Daftar Akun
 * Mendukung:
 * - Sinkronisasi tema terang/gelap dengan website utama
 * - Tab Masuk & Daftar Akun (keyboard ArrowLeft/ArrowRight + deep link /register & ?mode=register)
 * - Validasi aksesibel (inline error + focusable error summary + clear-on-fix)
 * - Supabase Auth (/auth/v1/signup & /auth/v1/token) jika .env terkonfigurasi
 * - Penyimpanan akun lokal (localStorage + SHA-256 hash) saat berjalan tanpa .env Supabase
 * - Dialog Lupa Kata Sandi dengan focus management & Escape-to-close
 */
(function () {
    'use strict';

    var authConfig = window.SMARTGROW_AUTH_CONFIG || {
        mobileUrl: '/mobile',
        homeUrl: '/',
        initialTab: 'login',
        defaultDeviceId: 'SG-LITE-001',
        supabaseUrl: '',
        supabaseKey: ''
    };

    var LOCAL_USERS_KEY = 'smartgrow_local_users_v1';
    var AUTH_SESSION_KEY = 'smartgrow_auth_session';

    var activeTab = 'login';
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

    async function hashPasswordLocal(email, password) {
        var raw = String(email).toLowerCase() + '::smartgrow::' + String(password);
        try {
            if (window.crypto && window.crypto.subtle && window.TextEncoder) {
                var data = new TextEncoder().encode(raw);
                var digest = await window.crypto.subtle.digest('SHA-256', data);
                return Array.from(new Uint8Array(digest))
                    .map(function (b) { return b.toString(16).padStart(2, '0'); })
                    .join('');
            }
        } catch (e) {}
        // Fallback sederhana untuk konteks non-HTTPS lokal
        var hash = 0;
        for (var i = 0; i < raw.length; i++) {
            hash = ((hash << 5) - hash) + raw.charCodeAt(i);
            hash |= 0;
        }
        return 'local_' + Math.abs(hash).toString(16);
    }

    function loadLocalUsers() {
        try {
            var raw = window.localStorage.getItem(LOCAL_USERS_KEY);
            if (!raw) return [];
            var parsed = JSON.parse(raw);
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    }

    function saveLocalUsers(users) {
        try {
            window.localStorage.setItem(LOCAL_USERS_KEY, JSON.stringify(users));
            return true;
        } catch (e) {
            return false;
        }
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
       2. TAB MODE AUTH (MASUK / DAFTAR AKUN)
       ========================================================================= */
    function clearFeedbackBanners() {
        var errBox = document.getElementById('authErrorSummary');
        var okBox = document.getElementById('authSuccessBanner');
        if (errBox) errBox.classList.add('d-none');
        if (okBox) okBox.classList.add('d-none');
    }

    window.switchAuthTab = function (mode, keepSuccessBanner) {
        activeTab = mode === 'register' ? 'register' : 'login';
        var tabLogin = document.getElementById('tabAuthLogin');
        var tabRegister = document.getElementById('tabAuthRegister');
        var paneLogin = document.getElementById('paneAuthLogin');
        var paneRegister = document.getElementById('paneAuthRegister');
        var heading = document.getElementById('authHeading');
        var subheading = document.getElementById('authSubheading');

        var isLogin = activeTab === 'login';

        if (tabLogin) {
            tabLogin.classList.toggle('active', isLogin);
            tabLogin.setAttribute('aria-selected', isLogin ? 'true' : 'false');
            tabLogin.setAttribute('tabindex', isLogin ? '0' : '-1');
        }
        if (tabRegister) {
            tabRegister.classList.toggle('active', !isLogin);
            tabRegister.setAttribute('aria-selected', !isLogin ? 'true' : 'false');
            tabRegister.setAttribute('tabindex', !isLogin ? '0' : '-1');
        }
        if (paneLogin) paneLogin.classList.toggle('d-none', !isLogin);
        if (paneRegister) paneRegister.classList.toggle('d-none', isLogin);

        if (heading) {
            heading.textContent = isLogin ? 'Masuk ke SmartGrow' : 'Daftar Akun SmartGrow';
        }
        if (subheading) {
            subheading.textContent = isLogin
                ? 'Kelola sensor suhu udara, kelembaban media, dan otomasi pompa kebun Anda dari mana saja.'
                : 'Buat akun baru untuk menyimpan profil kebun dan menyinkronkan perangkat ESP32 Anda ke Cloud.';
        }

        var errBox = document.getElementById('authErrorSummary');
        if (errBox) errBox.classList.add('d-none');
        if (!keepSuccessBanner) {
            var okBox = document.getElementById('authSuccessBanner');
            if (okBox) okBox.classList.add('d-none');
        }
    };

    window.handleAuthTabKeydown = function (event) {
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
        event.preventDefault();
        var next = activeTab === 'login' ? 'register' : 'login';
        window.switchAuthTab(next);
        var nextEl = document.getElementById(next === 'login' ? 'tabAuthLogin' : 'tabAuthRegister');
        if (nextEl) nextEl.focus();
    };

    /* =========================================================================
       3. SHOW / HIDE PASSWORD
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
    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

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

    function validateNameValue(raw) {
        var value = String(raw || '').trim();
        if (!value) return 'Nama lengkap wajib diisi.';
        if (value.length < 2) return 'Nama lengkap minimal 2 karakter.';
        return '';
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

    function validateConfirmPasswordValue(rawConfirm) {
        var passEl = document.getElementById('registerPassword');
        var passVal = passEl ? passEl.value : '';
        var confirmVal = String(rawConfirm || '');
        if (!confirmVal.trim()) return 'Konfirmasi kata sandi wajib diisi.';
        if (confirmVal !== passVal) return 'Konfirmasi kata sandi tidak sama dengan kata sandi di atas.';
        return '';
    }

    function validateOptionalDeviceId(raw) {
        var value = String(raw || '').trim();
        if (!value) return '';
        if (!/^[A-Za-z0-9_-]{3,40}$/.test(value)) {
            return 'ID perangkat hanya boleh berisi huruf, angka, tanda hubung (-), atau garis bawah (_).';
        }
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
                store.setItem(AUTH_SESSION_KEY, JSON.stringify(sessionData));
            } catch (e) {}
        }
        showSuccessBanner(successMessage);
        setTimeout(function () {
            window.location.href = authConfig.mobileUrl || '/mobile';
        }, 750);
    }

    /* =========================================================================
       5. SUBMIT LOGIN (MASUK)
       ========================================================================= */
    async function handleEmailFormSubmit(event) {
        event.preventDefault();
        if (isSubmitting) return;

        clearFeedbackBanners();

        var emailEl = document.getElementById('loginEmail');
        var passEl = document.getElementById('loginPassword');
        var rememberEl = document.getElementById('rememberEmail');

        var emailVal = emailEl ? emailEl.value.trim().toLowerCase() : '';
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
                        : 'Email atau kata sandi tidak cocok.';
                    if (/invalid login credentials/i.test(msg)) {
                        msg = 'Email atau kata sandi tidak sesuai. Jika belum punya akun, daftar dulu di tab Daftar Akun.';
                    } else if (/email not confirmed/i.test(msg)) {
                        msg = 'Email Anda belum diverifikasi. Silakan buka kotak masuk email Anda untuk konfirmasi akun.';
                    }
                    showErrorSummary('Gagal masuk ke akun SmartGrow', [{ inputId: 'loginEmail', message: msg }]);
                    return;
                }

                var userMeta = (payload.user && payload.user.user_metadata) ? payload.user.user_metadata : {};
                saveSessionAndRedirect({
                    mode: 'supabase_email',
                    email: emailVal,
                    fullName: userMeta.full_name || '',
                    deviceId: userMeta.device_id || authConfig.defaultDeviceId || 'SG-LITE-001',
                    accessToken: payload.access_token || '',
                    signedInAt: new Date().toISOString()
                }, remember, 'Berhasil masuk! Mengarahkan ke dashboard pemantauan kebun...');
                return;
            }

            // Mode lokal: cek terhadap akun yang sudah didaftarkan di browser ini
            var localUsers = loadLocalUsers();
            var matched = localUsers.find(function (u) {
                return u && String(u.email || '').toLowerCase() === emailVal;
            });

            if (!matched) {
                showErrorSummary('Akun belum terdaftar', [
                    { inputId: 'loginEmail', message: 'Email ' + emailVal + ' belum terdaftar. Silakan buat akun terlebih dahulu di tab Daftar Akun.' }
                ]);
                return;
            }

            var suppliedHash = await hashPasswordLocal(emailVal, passVal);
            if (matched.passwordHash !== suppliedHash) {
                showErrorSummary('Kata sandi tidak sesuai', [
                    { inputId: 'loginPassword', message: 'Kata sandi yang Anda masukkan salah. Periksa kembali lalu coba lagi.' }
                ]);
                return;
            }

            saveSessionAndRedirect({
                mode: 'local_registered',
                email: matched.email,
                fullName: matched.fullName || '',
                deviceId: matched.deviceId || authConfig.defaultDeviceId || 'SG-LITE-001',
                signedInAt: new Date().toISOString()
            }, remember, 'Selamat datang kembali, ' + (matched.fullName || matched.email) + '! Membuka SmartGrow...');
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
       6. SUBMIT REGISTER (DAFTAR AKUN)
       ========================================================================= */
    async function handleRegisterFormSubmit(event) {
        event.preventDefault();
        if (isSubmitting) return;

        clearFeedbackBanners();

        var nameEl = document.getElementById('registerName');
        var emailEl = document.getElementById('registerEmail');
        var passEl = document.getElementById('registerPassword');
        var confirmEl = document.getElementById('registerPasswordConfirm');
        var deviceEl = document.getElementById('registerDeviceId');

        var nameVal = nameEl ? nameEl.value.trim() : '';
        var emailVal = emailEl ? emailEl.value.trim().toLowerCase() : '';
        var passVal = passEl ? passEl.value : '';
        var confirmVal = confirmEl ? confirmEl.value : '';
        var deviceVal = deviceEl ? deviceEl.value.trim().toUpperCase() : '';

        if (nameEl) nameEl.value = nameVal;
        if (emailEl) emailEl.value = emailVal;
        if (deviceEl && deviceVal) deviceEl.value = deviceVal;

        var nameErr = validateNameValue(nameVal);
        var emailErr = validateEmailValue(emailVal);
        var passErr = validatePasswordValue(passVal);
        var confirmErr = validateConfirmPasswordValue(confirmVal);
        var deviceErr = validateOptionalDeviceId(deviceVal);

        setFieldError('registerName', 'registerNameError', nameErr);
        setFieldError('registerEmail', 'registerEmailError', emailErr);
        setFieldError('registerPassword', 'registerPasswordError', passErr);
        setFieldError('registerPasswordConfirm', 'registerPasswordConfirmError', confirmErr);
        setFieldError('registerDeviceId', 'registerDeviceIdError', deviceErr);

        var errors = [];
        if (nameErr) errors.push({ inputId: 'registerName', message: nameErr });
        if (emailErr) errors.push({ inputId: 'registerEmail', message: emailErr });
        if (passErr) errors.push({ inputId: 'registerPassword', message: passErr });
        if (confirmErr) errors.push({ inputId: 'registerPasswordConfirm', message: confirmErr });
        if (deviceErr) errors.push({ inputId: 'registerDeviceId', message: deviceErr });

        if (errors.length > 0) {
            if (errors.length === 1) {
                var singleTarget = document.getElementById(errors[0].inputId);
                if (singleTarget) singleTarget.focus();
            } else {
                showErrorSummary('Periksa kembali formulir pendaftaran berikut:', errors);
            }
            return;
        }

        var resolvedDeviceId = deviceVal || authConfig.defaultDeviceId || 'SG-LITE-001';
        isSubmitting = true;
        var defaultBtnHtml = '<i class="bi bi-person-plus" aria-hidden="true"></i><span>Buat Akun SmartGrow</span>';
        setSubmitLoading('btnSubmitRegister', true, defaultBtnHtml, 'Mendaftarkan akun...');

        try {
            if (hasLiveSupabaseConfig()) {
                var endpoint = String(authConfig.supabaseUrl).replace(/\/+$/, '') + '/auth/v1/signup';
                var resp = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'apikey': authConfig.supabaseKey
                    },
                    body: JSON.stringify({
                        email: emailVal,
                        password: passVal,
                        data: {
                            full_name: nameVal,
                            device_id: resolvedDeviceId
                        }
                    })
                });

                var payload = {};
                try {
                    payload = await resp.json();
                } catch (e) {}

                if (!resp.ok) {
                    var msg = (payload && (payload.error_description || payload.msg || payload.message))
                        ? String(payload.error_description || payload.msg || payload.message)
                        : 'Pendaftaran akun gagal. Silakan periksa data Anda.';
                    if (/already registered|user already exists/i.test(msg)) {
                        msg = 'Email ini sudah terdaftar. Silakan masuk melalui tab Masuk.';
                    } else if (/password/i.test(msg) && /weak|short|6/i.test(msg)) {
                        msg = 'Kata sandi terlalu lemah. Gunakan minimal 6 karakter yang lebih kuat.';
                    }
                    showErrorSummary('Gagal membuat akun SmartGrow', [{ inputId: 'registerEmail', message: msg }]);
                    return;
                }

                // Jika konfirmasi email dimatikan di Supabase, access_token langsung tersedia
                if (payload && payload.access_token) {
                    saveSessionAndRedirect({
                        mode: 'supabase_email',
                        email: emailVal,
                        fullName: nameVal,
                        deviceId: resolvedDeviceId,
                        accessToken: payload.access_token,
                        signedInAt: new Date().toISOString()
                    }, true, 'Akun berhasil dibuat! Mengarahkan ke dashboard SmartGrow...');
                    return;
                }

                // Jika Supabase meminta verifikasi email terlebih dahulu
                var loginEmailInput = document.getElementById('loginEmail');
                if (loginEmailInput) loginEmailInput.value = emailVal;
                window.switchAuthTab('login', true);
                showSuccessBanner('Pendaftaran berhasil! Silakan cek kotak masuk email ' + emailVal + ' untuk verifikasi akun sebelum masuk.');
                return;
            }

            // Mode lokal (tanpa .env Supabase): simpan akun ke localStorage dengan hash SHA-256
            var localUsers = loadLocalUsers();
            var exists = localUsers.some(function (u) {
                return u && String(u.email || '').toLowerCase() === emailVal;
            });

            if (exists) {
                showErrorSummary('Email sudah digunakan', [
                    { inputId: 'registerEmail', message: 'Email ' + emailVal + ' sudah terdaftar di browser ini. Silakan masuk lewat tab Masuk.' }
                ]);
                return;
            }

            var passwordHash = await hashPasswordLocal(emailVal, passVal);
            localUsers.push({
                fullName: nameVal,
                email: emailVal,
                deviceId: resolvedDeviceId,
                passwordHash: passwordHash,
                createdAt: new Date().toISOString()
            });
            saveLocalUsers(localUsers);

            saveSessionAndRedirect({
                mode: 'local_registered',
                email: emailVal,
                fullName: nameVal,
                deviceId: resolvedDeviceId,
                signedInAt: new Date().toISOString()
            }, true, 'Akun ' + nameVal + ' berhasil didaftarkan (mode lokal)! Membuka SmartGrow...');
        } catch (err) {
            showErrorSummary('Koneksi ke server sedang terganggu', [
                { message: 'Tidak dapat menghubungi layanan pendaftaran. Periksa koneksi internet Anda lalu coba lagi.' }
            ]);
        } finally {
            isSubmitting = false;
            setSubmitLoading('btnSubmitRegister', false, defaultBtnHtml, 'Mendaftarkan akun...');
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
            fullName: 'Pengguna Demo',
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
        var val = input ? input.value.trim().toLowerCase() : '';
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
       9. INISIALISASI EVENT LISTENER & DEEP LINK TAB
       ========================================================================= */
    function bindFieldValidation(inputId, errorId, validatorFn) {
        var el = document.getElementById(inputId);
        if (!el) return;

        el.addEventListener('blur', function () {
            if (el.value.trim() === '') return;
            setFieldError(inputId, errorId, validatorFn(el.value));
        });

        el.addEventListener('input', function () {
            if (el.getAttribute('aria-invalid') === 'true') {
                setFieldError(inputId, errorId, validatorFn(el.value));
            }
        });
    }

    function resolveInitialTab() {
        if (authConfig.initialTab === 'register') return 'register';
        try {
            var path = String(window.location.pathname || '').toLowerCase().replace(/\/+$/, '');
            if (path.endsWith('/register')) return 'register';
            var params = new URLSearchParams(window.location.search || '');
            if (params.get('mode') === 'register' || params.get('tab') === 'register') return 'register';
            if (String(window.location.hash || '').toLowerCase() === '#register') return 'register';
        } catch (e) {}
        return 'login';
    }

    document.addEventListener('DOMContentLoaded', function () {
        var savedTheme = document.documentElement.getAttribute('data-theme');
        var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        updateThemeUI(savedTheme || (prefersDark ? 'dark' : 'light'));

        window.switchAuthTab(resolveInitialTab());

        var emailForm = document.getElementById('formEmailLogin');
        if (emailForm) emailForm.addEventListener('submit', handleEmailFormSubmit);

        var registerForm = document.getElementById('formEmailRegister');
        if (registerForm) registerForm.addEventListener('submit', handleRegisterFormSubmit);

        var resetForm = document.getElementById('formResetPassword');
        if (resetForm) resetForm.addEventListener('submit', handleResetSubmit);

        bindFieldValidation('loginEmail', 'loginEmailError', validateEmailValue);
        bindFieldValidation('loginPassword', 'loginPasswordError', validatePasswordValue);
        bindFieldValidation('registerName', 'registerNameError', validateNameValue);
        bindFieldValidation('registerEmail', 'registerEmailError', validateEmailValue);
        bindFieldValidation('registerPassword', 'registerPasswordError', validatePasswordValue);
        bindFieldValidation('registerPasswordConfirm', 'registerPasswordConfirmError', validateConfirmPasswordValue);
        bindFieldValidation('registerDeviceId', 'registerDeviceIdError', validateOptionalDeviceId);
        bindFieldValidation('resetEmailInput', 'resetEmailError', validateEmailValue);

        // Perbarui validasi konfirmasi sandi saat sandi utama berubah (jika sudah error)
        var regPassEl = document.getElementById('registerPassword');
        var regConfirmEl = document.getElementById('registerPasswordConfirm');
        if (regPassEl && regConfirmEl) {
            regPassEl.addEventListener('input', function () {
                if (regConfirmEl.getAttribute('aria-invalid') === 'true') {
                    setFieldError('registerPasswordConfirm', 'registerPasswordConfirmError', validateConfirmPasswordValue(regConfirmEl.value));
                }
            });
        }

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
