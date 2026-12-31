<!-- ==========================================================================
     MENU RIWAYAT (MOBILE-ONLY): GRAFIK 24 JAM & 1 BULAN + TABEL RINGKASAN
     ========================================================================== -->
<div class="app-content-pad pb-3">
    <div id="section-riwayat" class="card chart-card border-0 mb-3 sg-anim-in" style="--anim-delay: 200ms;">
        <!-- Grafik Perkembangan Suhu Udara & Kelembaban Tanah -->
        <div class="d-flex flex-column">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                <div class="min-w-0">
                    <h2 class="h6 fw-extrabold mb-0" style="font-size: 0.85rem; font-weight: 800; letter-spacing: 0.02em;">
                        GRAFIK SENSOR
                    </h2>
                </div>
                <small class="text-muted flex-shrink-0 fw-semibold" style="font-size: 0.68rem;" id="lastTimestampLabel">
                    <?= esc($created_at ? substr((string) $created_at, 11, 5) . ' WIB' : '') ?>
                </small>
            </div>

            <!-- Baris Filter Ganda Mobile: Rentang Waktu (1 Hari | 1 Bulan) & Parameter (Suhu °C | Tanah %) -->
            <div class="chart-toolbar-row mb-2">
                <div class="chart-mode-seg" role="group" aria-label="Rentang Waktu Grafik">
                    <button type="button" class="chart-seg-btn active" id="btnRange24h"
                        onclick="setChartTimeRange('24h')">
                        1 Hari (24J)
                    </button>
                    <button type="button" class="chart-seg-btn" id="btnRange30d"
                        onclick="setChartTimeRange('30d')">
                        1 Bulan
                    </button>
                </div>

                <div class="chart-mode-seg" role="group" aria-label="Parameter Grafik">
                    <button type="button" class="chart-seg-btn active" id="btnChartModeTemp"
                        onclick="setChartMetricMode('temp')">
                        Suhu (°C)
                    </button>
                    <button type="button" class="chart-seg-btn" id="btnChartModeMoisture"
                        onclick="setChartMetricMode('moisture')">
                        Tanah (%)
                    </button>
                </div>
            </div>

            <!-- Ringkasan Statistik Cepat (Terendah / Rata-rata / Tertinggi) -->
            <div class="chart-stats-strip mb-2" id="chartStatsStrip">
                <div class="chart-stat-pill">
                    <span class="chart-stat-label">Terendah</span>
                    <strong class="chart-stat-val" id="chartStatMin">-</strong>
                </div>
                <div class="chart-stat-pill is-accent">
                    <span class="chart-stat-label">Rata-rata</span>
                    <strong class="chart-stat-val" id="chartStatAvg">-</strong>
                </div>
                <div class="chart-stat-pill">
                    <span class="chart-stat-label">Tertinggi</span>
                    <strong class="chart-stat-val" id="chartStatMax">-</strong>
                </div>
            </div>

            <div class="chart-live-box mb-0">
                <canvas id="telemetryHistoryChart" aria-label="Grafik Perkembangan Suhu Udara dan Kelembaban Tanah"></canvas>
                <div class="chart-empty-overlay d-none" id="chartEmptyOverlay">
                    <i class="bi bi-graph-up text-muted"></i>
                    <span id="chartEmptyText">Belum ada data hari ini</span>
                    <small>Nyalakan alat untuk mulai merekam</small>
                </div>
            </div>
        </div>
    </div>

    <button type="button" onclick="switchScreen('screen-control')" class="btn-cta-control w-100 sg-anim-in" style="--anim-delay: 240ms;">
        <span><i class="bi bi-sliders me-2"></i>Atur Kebun</span>
        <i class="bi bi-chevron-right"></i>
    </button>
</div>
