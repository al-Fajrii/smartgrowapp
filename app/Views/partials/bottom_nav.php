<!-- ==========================================================================
     PARTIAL: BOTTOM NAVIGATION BAR (KHUSUS MOBILE)
     ========================================================================== -->
<nav class="pwa-bottom-nav" aria-label="Navigasi Utama">
    <div class="bottom-nav-grid">
        <button type="button" class="bottom-nav-item active" id="nav-beranda" onclick="handleBottomNav('beranda')">
            <i class="bi bi-house-door-fill"></i>
            <span>Beranda</span>
        </button>

        <button type="button" class="bottom-nav-item" id="nav-riwayat" onclick="handleBottomNav('riwayat')">
            <i class="bi bi-clock-history"></i>
            <span>Riwayat</span>
        </button>

        <button type="button" class="bottom-nav-item" id="nav-kontrol" onclick="handleBottomNav('kontrol')">
            <i class="bi bi-sliders"></i>
            <span>Kontrol</span>
        </button>

        <button type="button" class="bottom-nav-item" id="nav-pengaturan" onclick="handleBottomNav('pengaturan')">
            <i class="bi bi-gear"></i>
            <span>Pengaturan</span>
        </button>
    </div>
</nav>
