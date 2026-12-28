<?php

namespace App\Models;

use App\Libraries\SupabaseClient;
use CodeIgniter\Model;

class SensorModel extends Model
{
    protected $table         = 'sensor_logs';
    protected $primaryKey    = 'log_id';
    protected $returnType    = 'object';
    protected $allowedFields = [
        'device_id',
        'ph_value',
        'tds_value',
        'temperature',
        'soil_moisture',
        'water_level',
        'created_at',
    ];

    public function __construct()
    {
        if (SupabaseClient::canUseDirectDatabase()) {
            parent::__construct();
        }
    }

    /**
     * Normalisasi tipe data & zona waktu satu baris sensor_logs.
     */
    private function normalizeRow(?object $row): ?object
    {
        if ($row === null) {
            return null;
        }

        $row->log_id        = isset($row->log_id) ? (int) $row->log_id : 0;
        $row->device_id     = (string) ($row->device_id ?? 'SG-LITE-001');
        $row->ph_value      = isset($row->ph_value) ? round((float) $row->ph_value, 2) : 0.0;
        $row->tds_value     = isset($row->tds_value) ? (int) $row->tds_value : 0;
        $row->temperature   = isset($row->temperature) ? round((float) $row->temperature, 2) : 0.0;
        $row->soil_moisture = isset($row->soil_moisture) ? round((float) $row->soil_moisture, 1) : 68.0;
        $row->water_level   = trim((string) ($row->water_level ?? 'Safe'));
        $row->created_at    = SupabaseClient::formatLocalTimestamp(isset($row->created_at) ? (string) $row->created_at : null);

        return $row;
    }

    /**
     * Ambil 1 rekaman terbaru berdasarkan ID perangkat.
     */
    public function getLatestLog(string $deviceId): ?object
    {
        if (SupabaseClient::canUseDirectDatabase()) {
            $row = $this->where('device_id', $deviceId)
                        ->orderBy('log_id', 'DESC')
                        ->first();

            return $this->normalizeRow($row);
        }

        $client = new SupabaseClient();
        $rows   = $client->select('sensor_logs', [
            'device_id' => 'eq.' . $deviceId,
            'select'    => 'log_id,device_id,ph_value,tds_value,temperature,soil_moisture,water_level,created_at',
            'order'     => 'log_id.desc',
            'limit'     => 1,
        ]);

        return $this->normalizeRow($rows[0] ?? null);
    }

    /**
     * Ambil riwayat rekaman terakhir (urut kronologis naik untuk grafik & tabel).
     *
     * @return list<object>
     */
    public function getRecentLogs(string $deviceId, int $limit = 24): array
    {
        if (SupabaseClient::canUseDirectDatabase()) {
            $logs = $this->where('device_id', $deviceId)
                         ->orderBy('log_id', 'DESC')
                         ->findAll($limit);
            $logs = array_reverse($logs);

            return array_values(array_filter(array_map([$this, 'normalizeRow'], $logs)));
        }

        $client = new SupabaseClient();
        $rows   = $client->select('sensor_logs', [
            'device_id' => 'eq.' . $deviceId,
            'select'    => 'log_id,device_id,ph_value,tds_value,temperature,soil_moisture,water_level,created_at',
            'order'     => 'log_id.desc',
            'limit'     => $limit,
        ]);

        $rows = array_reverse($rows);

        return array_values(array_filter(array_map([$this, 'normalizeRow'], $rows)));
    }

    /**
     * Ambil agregasi per 1 menit untuk hari ini (00:00 WIB - sekarang, maks 1.440 titik).
     *
     * @return list<object>
     */
    public function getTodayMinuteLogs(string $deviceId): array
    {
        if (! SupabaseClient::canUseDirectDatabase()) {
            return [];
        }

        try {
            $sql = "
                SELECT
                    (EXTRACT(HOUR FROM (created_at AT TIME ZONE 'Asia/Jakarta'))::int * 60
                     + EXTRACT(MINUTE FROM (created_at AT TIME ZONE 'Asia/Jakarta'))::int) AS m,
                    ROUND(AVG(temperature)::numeric, 1) AS t,
                    ROUND(AVG(soil_moisture)::numeric, 1) AS h,
                    COUNT(*)::int AS n
                FROM sensor_logs
                WHERE device_id = ?
                  AND created_at >= (date_trunc('day', NOW() AT TIME ZONE 'Asia/Jakarta') AT TIME ZONE 'Asia/Jakarta')
                GROUP BY 1
                ORDER BY 1 ASC
            ";
            $rows = $this->db->query($sql, [$deviceId])->getResultObject();
            foreach ($rows as $r) {
                $r->m = isset($r->m) ? (int) $r->m : 0;
                $r->t = isset($r->t) ? round((float) $r->t, 1) : 0.0;
                $r->h = isset($r->h) ? round((float) $r->h, 1) : 68.0;
                $r->n = isset($r->n) ? (int) $r->n : 1;
            }

            return $rows;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Ambil agregasi per jam selama 24 jam penuh (1 hari) untuk grafik halus.
     *
     * @return list<object>
     */
    public function getHourlyHistoryLogs(string $deviceId, int $hours = 24): array
    {
        if (! SupabaseClient::canUseDirectDatabase()) {
            return [];
        }

        try {
            $sql = "
                SELECT
                    date_trunc('hour', created_at) AS bucket_ts,
                    ROUND(AVG(temperature)::numeric, 1) AS avg_temp,
                    ROUND(MIN(temperature)::numeric, 1) AS min_temp,
                    ROUND(MAX(temperature)::numeric, 1) AS max_temp,
                    ROUND(AVG(soil_moisture)::numeric, 1) AS avg_moisture,
                    ROUND(MIN(soil_moisture)::numeric, 1) AS min_moisture,
                    ROUND(MAX(soil_moisture)::numeric, 1) AS max_moisture,
                    (array_agg(water_level ORDER BY log_id DESC))[1] AS water_level,
                    COUNT(*)::int AS sample_count
                FROM sensor_logs
                WHERE device_id = ?
                  AND created_at >= (NOW() - (? || ' hours')::interval)
                GROUP BY 1
                ORDER BY 1 ASC
            ";
            $rows = $this->db->query($sql, [$deviceId, max(1, $hours)])->getResultObject();
            foreach ($rows as $r) {
                $r->bucket_ts    = SupabaseClient::formatLocalTimestamp(isset($r->bucket_ts) ? (string) $r->bucket_ts : null);
                $r->avg_temp     = isset($r->avg_temp) ? round((float) $r->avg_temp, 1) : 0.0;
                $r->min_temp     = isset($r->min_temp) ? round((float) $r->min_temp, 1) : $r->avg_temp;
                $r->max_temp     = isset($r->max_temp) ? round((float) $r->max_temp, 1) : $r->avg_temp;
                $r->avg_moisture = isset($r->avg_moisture) ? round((float) $r->avg_moisture, 1) : 68.0;
                $r->min_moisture = isset($r->min_moisture) ? round((float) $r->min_moisture, 1) : $r->avg_moisture;
                $r->max_moisture = isset($r->max_moisture) ? round((float) $r->max_moisture, 1) : $r->avg_moisture;
                $r->sample_count = isset($r->sample_count) ? (int) $r->sample_count : 1;
            }

            return $rows;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Ambil riwayat ringkasan harian untuk grafik 1 Bulan (30 hari terakhir, urut kronologis naik).
     *
     * @return list<object>
     */
    public function getDailyHistoryLogs(string $deviceId, int $days = 30): array
    {
        if (SupabaseClient::canUseDirectDatabase()) {
            try {
                $rows = $this->db->table('sensor_daily_logs')
                    ->where('device_id', $deviceId)
                    ->orderBy('log_date', 'DESC')
                    ->limit($days)
                    ->get()
                    ->getResultObject();

                return array_reverse($rows);
            } catch (\Throwable $e) {
                return [];
            }
        }

        $client = new SupabaseClient();
        $rows   = $client->select('sensor_daily_logs', [
            'device_id' => 'eq.' . $deviceId,
            'select'    => 'id,device_id,log_date,avg_ph,min_ph,max_ph,avg_tds,avg_temp,avg_moisture,water_level,sample_count,updated_at',
            'order'     => 'log_date.desc',
            'limit'     => $days,
        ]);

        return array_reverse($rows);
    }

    /**
     * Simpan pembacaan sensor baru dari mikrokontroler ESP32 / simulator.
     *
     * @param array<string, mixed> $values
     */
    public function insertTelemetry(array $values, ?string $customToken = null): ?object
    {
        $waterLevelNorm = ucfirst(strtolower(trim((string) ($values['water_level'] ?? 'Safe'))));
        if (! in_array($waterLevelNorm, ['Safe', 'Low', 'Empty'], true)) {
            $waterLevelNorm = 'Safe';
        }

        $moisture = isset($values['soil_moisture']) ? round((float) $values['soil_moisture'], 2) : 68.0;
        $moisture = max(0.0, min(100.0, $moisture));

        $payload = [
            'device_id'     => (string) ($values['device_id'] ?? 'SG-LITE-001'),
            'ph_value'      => round((float) ($values['ph_value'] ?? 6.0), 2),
            'tds_value'     => (int) ($values['tds_value'] ?? 600),
            'temperature'   => round((float) ($values['temperature'] ?? 25.0), 2),
            'soil_moisture' => $moisture,
            'water_level'   => $waterLevelNorm,
        ];

        if (SupabaseClient::canUseDirectDatabase()) {
            $payload['created_at'] = date('Y-m-d H:i:s');
            $insertId              = $this->insert($payload, true);
            if (! $insertId) {
                return null;
            }

            return $this->normalizeRow($this->find($insertId));
        }

        $client  = new SupabaseClient($customToken);
        $created = $client->insert('sensor_logs', $payload);

        return $this->normalizeRow($created);
    }
}
