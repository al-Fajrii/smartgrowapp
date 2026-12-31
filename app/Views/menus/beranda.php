<?php
    $curPreset = $active_preset ?? [
        'tag'  => 'Selada',
        'name' => 'Selada Hidroponik',
    ];
    $th = $threshold ?? [
        'min_temp'     => '18.0',
        'max_temp'     => '28.0',
        'min_moisture' => 60,
        'max_moisture' => 80,
    ];
    $ctrl = $controls ?? [
        'pump_on'               => true,
        'pump_auto'             => true,
        'grow_light_on'         => false,
        'grow_light_auto'       => true,
        'alert_extreme_enabled' => true,
    ];
    $activeAlerts = (! empty($ctrl['alert_extreme_enabled']) && ! empty($alerts)) ? $alerts : [];
    $alertCount   = is_array($alerts ?? null) ? count($alerts) : 0;
    $isOnline     = $db_online ?? true;
    $hasDataInit  = ! empty($has_data);

    $wlRaw = strtolower(trim((string) ($water_level ?? '-')));
    $wlLabelInit = ! $hasDataInit ? '-' : ($wlRaw === 'safe' ? 'Penuh' : ($wlRaw === 'low' ? 'Menipis' : ($wlRaw === 'empty' ? 'Habis' : ($water_level ?? '-'))));

    $pumpActive = ! empty($ctrl['pump_on']);
    $pumpAuto   = ! array_key_exists('pump_auto', $ctrl) || ! empty($ctrl['pump_auto']);
    $lightAuto  = ! array_key_exists('grow_light_auto', $ctrl) || ! empty($ctrl['grow_light_auto']);
    $lightOn    = ! empty($ctrl['grow_light_on']);
    $autoActive = $pumpAuto || $lightAuto;

    $equipParts = [$pumpAuto ? ($pumpActive ? 'Siram Auto (ON)' : 'Siram Auto (Siaga)') : 'Pompa Manual'];
    if ($lightAuto) {
        $equipParts[] = 'Lampu Terjadwal';
    } elseif ($lightOn) {
        $equipParts[] = 'Lampu ON';
    }
    $equipParts[]  = $autoActive ? 'Otomasi Aktif' : 'Mode Manual';
    $equipInitText = implode(' • ', $equipParts);

    $healthInitOk = ($alertCount === 0);
    $healthInitText = ! $hasDataInit
        ? 'Menunggu pembacaan sensor'
        : ($healthInitOk ? 'Semua Kondisi Sudah Aman' : $alertCount . ' Kondisi Perlu Dicek');

    $tf = $tank_flush ?? [
        'days_remaining' => 14,
        'is_due'         => false,
        'is_soon'        => false,
        'hero_text'      => 'Kuras Tandon: 14 hari lagi',
    ];
    $flushWarn = ! empty($tf['is_due']) || ! empty($tf['is_soon']);

    $gr = $growth ?? [
        'hst'              => 1,
        'harvest_days'     => 32,
        'days_remaining'   => 31,
        'is_harvest_ready' => false,
        'progress_pct'     => 4,
        'stage_label'      => 'Fase Bibit',
    ];
    $heroEtaText = ! empty($gr['is_harvest_ready'])
        ? 'Siap Dipetik Hari Ini!'
        : 'Panen ±' . (int) ($gr['days_remaining'] ?? 31) . ' hari lagi';
?>

<!-- Header Bersih Khusus Mobile -->
<header class="pwa-header d-flex align-items-center justify-content-between gap-2">
    <div class="d-flex align-items-center gap-2 min-w-0">
        <span class="brand-logo-box flex-shrink-0">
            <img src="<?= base_url('assets/icons/icon-192x192.png') ?>" alt="Logo SmartGrow" class="brand-logo-img">
        </span>
        <div class="min-w-0">
            <h1 class="brand-title text-truncate">Smart<span class="text-success">Grow</span></h1>
            <small class="header-submeta text-truncate d-block">Hidroponik Pintar</small>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2 flex-shrink-0">
        <span class="online-pill <?= $isOnline ? '' : 'is-offline' ?>" id="onlineBadge" title="Status Koneksi">
            <span class="online-dot" id="onlineDot"></span>
            <span id="onlineBadgeText"><?= $isOnline ? 'Terhubung' : 'Terputus' ?></span>
        </span>

        <button type="button" class="mobile-theme-switch" id="mobileThemeToggle" onclick="toggleMobileTheme()"
            aria-label="Ganti mode terang atau gelap" aria-pressed="false" title="Mode Gelap / Terang">
            <span class="mobile-theme-knob" aria-hidden="true"></span>
            <span class="mobile-theme-icon is-sun" aria-hidden="true"><i class="bi bi-sun-fill"></i></span>
            <span class="mobile-theme-icon is-moon" aria-hidden="true"><i class="bi bi-moon-stars-fill"></i></span>
        </button>

        <div id="mobileAccountStrip" class="d-none">
            <button type="button" class="mobile-header-avatar-btn" onclick="openAccountSettingsCard()"
                aria-label="Info Akun" title="Akun SmartGrow">
                <span class="mobile-account-avatar is-header" id="berandaAccountAvatar" aria-hidden="true">SG</span>
            </button>
            <span class="d-none" id="berandaAccountName"></span>
            <span class="d-none" id="berandaAccountEmail"></span>
            <span class="d-none" id="berandaAccountModeBadge"></span>
        </div>
    </div>
</header>

<div class="app-content-pad pt-3">
    <!-- Banner Peringatan Ringkas Kondisi Kebun -->
    <div id="extremeAlertBanner" class="alert-extreme-banner mb-3 <?= empty($activeAlerts) ? 'd-none' : '' ?>"
        role="alert">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
            <div id="extremeAlertText" class="min-w-0" style="font-size: 0.74rem; font-weight: 600; line-height: 1.38;">
                <?= esc(implode(' • ', $activeAlerts)) ?>
            </div>
        </div>
    </div>

    <!-- Kartu Utama Ringkasan Kebun & Profil Tanaman -->
    <div class="forest-summary-bar mb-3 sg-anim-in" style="--anim-delay: 0ms;">
        <div class="d-flex align-items-center justify-content-between gap-2">
            <div class="min-w-0">
                <div class="forest-eyebrow">TANAMAN AKTIF</div>
                <div class="fw-bold text-truncate" style="font-size: 1.06rem; line-height: 1.25;"
                    id="activePresetLabel">
                    <?= esc($curPreset['name']) ?>
                </div>
                <div class="forest-guide-note d-none" id="activePresetGuide">
                    <?= esc($curPreset['guide'] ?? '') ?>
                </div>
            </div>
            <button type="button" onclick="switchScreen('screen-control')" class="btn-hero-action flex-shrink-0">
                <i class="bi bi-sliders"></i>
                <span>Ganti</span>
            </button>
        </div>

        <!-- Baris Status Ringkas Kesehatan Kebun & Peralatan -->
        <div class="hero-status-chips">
            <span class="hero-chip <?= $healthInitOk ? 'is-good' : 'is-warn' ?>" id="heroHealthChip">
                <i class="bi <?= $healthInitOk ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?>"
                    id="heroHealthIcon"></i>
                <span id="heroHealthText"><?= esc($healthInitText) ?></span>
            </span>
            <span class="hero-chip is-neutral" id="heroEquipChip">
                <i class="bi bi-lightning-charge-fill"></i>
                <span id="heroEquipText"><?= esc($equipInitText) ?></span>
            </span>
            <button type="button" onclick="openTankFlushPanel()"
                class="hero-chip hero-chip-btn <?= $flushWarn ? 'is-warn' : 'is-neutral' ?>"
                id="heroFlushChip" title="Lihat jadwal kuras air tandon">
                <i class="bi <?= $flushWarn ? 'bi-exclamation-circle-fill' : 'bi-droplet-half' ?>"
                    id="heroFlushIcon"></i>
                <span id="heroFlushText"><?= esc($tf['hero_text'] ?? 'Kuras Tandon: 14 hari lagi') ?></span>
            </button>
        </div>

        <!-- Bar Progres Umur Tanam (HST) & Hitung Mundur Panen -->
        <div class="hero-growth-box">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                <span class="hero-growth-label text-truncate">
                    <i class="bi bi-calendar2-check-fill me-1"></i>
                    <span id="heroHstText">Hari ke-<?= esc($gr['hst']) ?> dari <?= esc($gr['harvest_days']) ?></span>
                    &bull;
                    <strong id="heroStageBadge"><?= esc($gr['stage_label']) ?></strong>
                </span>
                <span class="hero-harvest-eta flex-shrink-0 <?= ! empty($gr['is_harvest_ready']) ? 'is-ready' : '' ?>"
                    id="heroHarvestCountdown">
                    <?= esc($heroEtaText) ?>
                </span>
            </div>
            <div class="hero-growth-track" role="progressbar"
                aria-valuenow="<?= esc($gr['progress_pct']) ?>" aria-valuemin="0" aria-valuemax="100">
                <div class="hero-growth-fill" id="heroGrowthFill"
                    style="width: <?= esc($gr['progress_pct']) ?>%;"></div>
            </div>
        </div>
    </div>

    <!-- KARTU KONDISI LINGKUNGAN & AIR (MOBILE 2+1 PRESISI) -->
    <div class="section-heading">
        <span class="text-truncate"><i class="bi bi-thermometer-half me-1 text-success"></i>KONDISI SAAT INI</span>
    </div>

    <div class="telemetry-grid mb-4">
        <!-- Kartu 1: SUHU UDARA (°C) -->
        <div class="card telemetry-card border-0 sg-anim-in tone-card-<?= esc($temp_tone ?? 'success') ?>" id="cardBoxTemp" style="--anim-delay: 60ms;">
            <div class="telemetry-card-top">
                <span class="telemetry-icon-wrap">
                    <i class="bi bi-thermometer-half"></i>
                </span>
                <span class="threshold-target-pill" id="rangeTemp">
                    <?= esc($th['min_temp'] ?? '18.0') ?>–<?= esc($th['max_temp'] ?? '28.0') ?>°C
                </span>
            </div>
            <div class="telemetry-card-mid">
                <div class="telemetry-label">SUHU UDARA</div>
                <div class="telemetry-value">
                    <span id="valTemp"><?= esc($temp_formatted ?? '0.0') ?></span><small class="telemetry-unit">°C</small>
                </div>
            </div>
            <div class="telemetry-card-foot">
                <span class="telemetry-status" id="badgeTemp">
                    <i class="bi <?= esc($temp_icon ?? 'bi-check-circle-fill') ?> flex-shrink-0" id="iconTemp"></i>
                    <span class="text-truncate" id="textTemp"><?= esc($temp_status ?? 'Suhu Ideal') ?></span>
                </span>
            </div>
        </div>

        <!-- Kartu 2: KELEMBABAN TANAH (%) -->
        <div class="card telemetry-card border-0 sg-anim-in tone-card-<?= esc($moisture_tone ?? 'success') ?>" id="cardBoxMoisture" style="--anim-delay: 110ms;">
            <div class="telemetry-card-top">
                <span class="telemetry-icon-wrap">
                    <i class="bi bi-moisture"></i>
                </span>
                <span class="threshold-target-pill" id="rangeMoisture">
                    <?= esc($th['min_moisture'] ?? 60) ?>–<?= esc($th['max_moisture'] ?? 80) ?>%
                </span>
            </div>
            <div class="telemetry-card-mid">
                <div class="telemetry-label">KELEMBABAN TANAH</div>
                <div class="telemetry-value">
                    <span id="valMoisture"><?= esc($moisture_formatted ?? '0') ?></span><small class="telemetry-unit">%</small>
                </div>
            </div>
            <div class="telemetry-card-foot">
                <span class="telemetry-status" id="badgeMoisture">
                    <i class="bi <?= esc($moisture_icon ?? 'bi-check-circle-fill') ?> flex-shrink-0" id="iconMoisture"></i>
                    <span class="text-truncate" id="textMoisture"><?= esc($moisture_status ?? 'Lembab Ideal') ?></span>
                </span>
            </div>
        </div>

        <!-- Kartu 3: ISI TANGKI AIR (Full Width Mobile Card) -->
        <div class="card telemetry-card telemetry-card-wide border-0 sg-anim-in tone-card-<?= esc($water_tone ?? 'success') ?>" id="cardBoxWater" style="--anim-delay: 160ms;">
            <div class="telemetry-wide-left">
                <span class="telemetry-icon-wrap telemetry-icon-lg">
                    <i class="bi bi-droplet-half"></i>
                </span>
                <div class="min-w-0">
                    <div class="telemetry-label mb-0">ISI TANGKI AIR</div>
                    <div class="telemetry-value" id="valWater"><?= esc($wlLabelInit) ?></div>
                </div>
            </div>
            <div class="telemetry-wide-right">
                <span class="telemetry-status" id="badgeWater">
                    <i class="bi <?= esc($water_icon ?? 'bi-droplet-fill') ?> flex-shrink-0" id="iconWater"></i>
                    <span class="text-truncate" id="textWater"><?= esc($water_status ?? 'Aman') ?></span>
                </span>
            </div>
        </div>
    </div>
</div>
