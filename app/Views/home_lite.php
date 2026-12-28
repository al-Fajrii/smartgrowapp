<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

    <!-- 1. SCREEN 0: LAYAR MASUK & DAFTAR AKUN (MOBILE / APK ANDROID) -->
    <div id="screen-auth" class="screen-pane d-none">
        <?= $this->include('menus/auth') ?>
    </div>

    <!-- 2. SCREEN 1: BERANDA & RIWAYAT -->
    <div id="screen-dashboard" class="screen-pane">
        <?= $this->include('menus/beranda') ?>
        <?= $this->include('menus/riwayat') ?>
    </div>

    <!-- 3. SCREEN 2: KONTROL, PRESET & DEVICE THRESHOLD -->
    <div id="screen-control" class="screen-pane d-none">
        <?= $this->include('menus/kontrol') ?>
    </div>

    <!-- 4. SCREEN 3: PENGATURAN SISTEM & PERANGKAT IoT -->
    <div id="screen-settings" class="screen-pane d-none">
        <?= $this->include('menus/pengaturan') ?>
    </div>

<?= $this->endSection() ?>
