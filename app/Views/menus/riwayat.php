<!-- ==========================================================================
     MENU RIWAYAT (MOBILE-ONLY): GRAFIK 24 JAM & 1 BULAN + TABEL RINGKASAN
     ========================================================================== -->
<div class="app-content-pad pb-3">
    <div id="section-riwayat" class="card chart-card border-0 mb-3">
        <!-- Grafik Perkembangan Suhu Udara & Kelembaban Tanah -->
        <div class="d-flex flex-column">
            <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                <div class="min-w-0">
                    <h2 class="h6 fw-extrabold mb-0" style="font-size: 0.85rem; font-weight: 800; letter-spacing: 0.02em;">
                        GRAFIK SUHU UDARA &amp; TANAH
                    </h2>
                    <small class="text-muted d-block" style="font-size: 0.7rem; line-height: 1.35;" id="chartRangeInfoLabel">
                        Grafik per 1 menit hari ini (mulai 1 jam &amp; bertambah hingga 24 jam penuh)
                    </small>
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

            <div class="chart-live-box mb-3">
                <canvas id="telemetryHistoryChart" aria-label="Grafik Perkembangan Suhu Udara dan Kelembaban Tanah"></canvas>
            </div>
        </div>

        <!-- Tabel Catatan Dinamis (Mengikuti Pilihan 24 Jam atau 1 Bulan) -->
        <div class="history-log-column d-flex flex-column">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                <span class="fw-bold text-truncate" style="font-size: 0.75rem; color: var(--tp-ink);" id="historyTableTitle">
                    <i class="bi bi-clock-history text-success me-1"></i>Catatan 24 Jam Terakhir
                </span>
            </div>
            <div class="table-responsive rounded-3 border">
                <table class="table table-sm table-hover align-middle sensor-log-table">
                    <thead>
                        <tr>
                            <th class="ps-2" id="historyColTimeHeader">Jam</th>
                            <th>Suhu Udara</th>
                            <th>Tanah</th>
                            <th class="pe-2">Tangki</th>
                        </tr>
                    </thead>
                    <tbody id="sensorLogTableBody">
                        <?php if (! empty($recent_logs)): ?>
                        <?php foreach (array_reverse($recent_logs) as $row): ?>
                        <?php
                            $wl = strtolower(trim((string) $row->water_level));
                            $wlText = $wl === 'safe' ? 'Aman' : ($wl === 'low' ? 'Menipis' : ($wl === 'empty' ? 'Habis' : $row->water_level));
                            $tempVal = isset($row->temperature) ? number_format((float) $row->temperature, 1) : '25.0';
                            $moistVal = isset($row->soil_moisture) ? (int) round((float) $row->soil_moisture) : 68;
                        ?>
                        <tr>
                            <td class="ps-2 text-muted fw-semibold">
                                <?= esc(substr((string) $row->created_at, 11, 5) ?: $row->created_at) ?>
                            </td>
                            <td class="fw-bold"><?= esc($tempVal) ?>°C</td>
                            <td><?= esc($moistVal) ?>%</td>
                            <td class="pe-2">
                                <span
                                    class="badge rounded-pill <?= $wl === 'safe' ? 'bg-success-subtle text-success' : ($wl === 'low' ? 'bg-warning-subtle text-warning-emphasis' : 'bg-danger-subtle text-danger') ?>">
                                    <?= esc($wlText) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted py-3">Belum ada catatan sensor</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <button type="button" onclick="switchScreen('screen-control')" class="btn-cta-control w-100">
        <span><i class="bi bi-sliders me-2"></i>Atur Tanaman &amp; Peralatan Kebun</span>
        <i class="bi bi-chevron-right"></i>
    </button>
</div>
