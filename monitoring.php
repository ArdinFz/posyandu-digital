<?php
require_once 'config/app.php';

require_login();

$title = 'Monitoring';
$active = 'monitoring';

$id = (int) ($_GET['id'] ?? 0);

$people = $pdo->query("
    SELECT id, nama, kode, kategori
    FROM peserta
    WHERE status = 'aktif'
    ORDER BY nama
")->fetchAll();

$selected = null;
$history = [];
$chartData = [];

// =====================================================
// AMBIL DATA PESERTA DAN RIWAYAT PEMERIKSAAN
// =====================================================

if ($id) {

    $q = $pdo->prepare("
        SELECT * FROM peserta WHERE id = ?
    ");

    $q->execute([$id]);

    $selected = $q->fetch();

    if ($selected) {

        $table = $selected['kategori'] === 'balita'
            ? 'pemeriksaan_balita'
            : 'pemeriksaan_lansia';

        $q = $pdo->prepare("
            SELECT *
            FROM $table
            WHERE peserta_id = ?
            ORDER BY tanggal_periksa ASC
        ");

        $q->execute([$id]);

        $history = $q->fetchAll();

        // Siapkan data grafik berat badan
        foreach ($history as $h) {

            if (
                isset($h['berat_kg']) &&
                is_numeric($h['berat_kg']) &&
                $h['berat_kg'] > 0
            ) {

                $chartData[] = [
                    'tanggal' => $h['tanggal_periksa'],
                    'berat' => (float) $h['berat_kg']
                ];
            }
        }
    }
}


// =====================================================
// PERHITUNGAN DATA GRAFIK
// =====================================================

$chartCount = count($chartData);

$weights = [];
$latestWeight = null;
$maxWeight = null;
$minWeight = null;

if ($chartCount > 0) {

    $weights = array_column($chartData, 'berat');

    $latestWeight = end($weights);
    $maxWeight = max($weights);
    $minWeight = min($weights);
}


// =====================================================
// KOORDINAT GRAFIK SVG
// =====================================================

$chartWidth = 760;
$chartHeight = 310;

$left = 65;
$right = 25;
$top = 25;
$bottom = 55;

$plotWidth = $chartWidth - $left - $right;
$plotHeight = $chartHeight - $top - $bottom;

$points = [];
$polyline = '';
$axisRange = 1;

if ($chartCount > 0) {

    $minValue = min($weights);
    $maxValue = max($weights);

    $range = $maxValue - $minValue;

    // Berikan ruang agar garis tidak menempel di tepi
    $padding = $range > 0 ? $range * 0.25 : 1;

    $axisMin = max(0, $minValue - $padding);
    $axisMax = $maxValue + $padding;

    $axisRange = $axisMax - $axisMin;

    if ($axisRange <= 0) {
        $axisRange = 1;
    }

    foreach ($chartData as $index => $item) {

        // Posisi horizontal
        $x = $chartCount === 1
            ? $left + $plotWidth / 2
            : $left + $index / ($chartCount - 1) * $plotWidth;

        // Posisi vertikal
        $y = $top +
            (($axisMax - $item['berat']) / $axisRange)
            * $plotHeight;

        $points[] = [
            'x' => $x,
            'y' => $y,
            'berat' => $item['berat'],
            'tanggal' => $item['tanggal']
        ];
    }

    $polyline = implode(
        ' ',
        array_map(
            fn($p) => round($p['x'], 2) . ',' . round($p['y'], 2),
            $points
        )
    );
}

page_header($title, $active);

?>

<style>
    /* =====================================================
   MONITORING - GRAFIK BERAT BADAN
===================================================== */

    .monitor-chart {
        margin-top: 24px;
    }

    .monitor-chart-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 22px;
    }

    .monitor-chart-header h3 {
        margin: 0 0 6px;
        font-size: 19px;
        font-weight: 700;
    }

    .monitor-chart-header p {
        margin: 0;
        font-size: 13px;
        color: var(--muted, #8491a5);
    }

    .monitor-chart-info {
        display: flex;
        gap: 8px;
        align-items: center;
        font-size: 12px;
        color: var(--muted, #8491a5);
    }

    .monitor-chart-info span {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background: #2878e5;
        display: inline-block;
    }

    .monitor-summary {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 22px;
    }

    .monitor-stat {
        padding: 17px;
        border: 1px solid var(--border, #e7ebf1);
        border-radius: 12px;
        background: var(--surface, #fff);
    }

    .monitor-stat-label {
        font-size: 12px;
        color: var(--muted, #8491a5);
        margin-bottom: 9px;
    }

    .monitor-stat-value {
        font-size: 23px;
        font-weight: 750;
        color: var(--text, #243047);
        letter-spacing: -0.5px;
    }

    .monitor-stat-unit {
        font-size: 12px;
        font-weight: 500;
        color: var(--muted, #8491a5);
    }

    .monitor-chart-container {
        width: 100%;
        overflow-x: auto;
        padding: 10px 0 4px;
    }

    .monitor-chart-svg {
        display: block;
        width: 100%;
        min-width: 520px;
        height: auto;
        overflow: visible;
    }

    .monitor-chart-svg .grid-line {
        stroke: var(--border, #e7ebf1);
        stroke-width: 1;
        stroke-dasharray: 4 5;
    }

    .monitor-chart-svg .axis-label {
        fill: var(--muted, #8491a5);
        font-size: 11px;
    }

    .monitor-chart-svg .chart-line {
        fill: none;
        stroke: #2878e5;
        stroke-width: 3;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .monitor-chart-svg .chart-area {
        fill: url(#monitorGradient);
    }

    .monitor-chart-svg .chart-point {
        fill: #2878e5;
        stroke: var(--surface, #fff);
        stroke-width: 3;
    }

    .monitor-chart-svg .chart-value {
        fill: var(--text, #243047);
        font-size: 11px;
        font-weight: 700;
    }

    .monitor-chart-svg .chart-date {
        fill: var(--muted, #8491a5);
        font-size: 10px;
    }

    .monitor-chart-note {
        border-top: 1px solid var(--border, #e7ebf1);
        padding-top: 14px;
        margin-top: 12px;
        font-size: 12px;
        color: var(--muted, #8491a5);
        line-height: 1.6;
    }

    .monitor-empty-chart {
        text-align: center;
        padding: 40px 20px;
        border: 1px dashed var(--border, #dce2ea);
        border-radius: 12px;
        background: var(--surface, #fff);
    }

    .monitor-empty-chart h4 {
        margin: 12px 0 6px;
        font-size: 15px;
    }

    .monitor-empty-chart p {
        margin: 0;
        color: var(--muted, #8491a5);
        font-size: 13px;
    }

    @media (max-width: 600px) {

        .monitor-summary {
            grid-template-columns: 1fr;
            gap: 9px;
        }

        .monitor-stat {
            padding: 13px;
        }

        .monitor-stat-value {
            font-size: 20px;
        }
    }
</style>


<!-- =====================================================
     HEADER HALAMAN
===================================================== -->

<div class="section-head">

    <div>
        <h2>Riwayat perkembangan peserta</h2>

        <p>
            Pilih peserta untuk melihat tren hasil pemeriksaan
            yang tercatat.
        </p>
    </div>

</div>


<!-- =====================================================
     PILIH PESERTA
===================================================== -->

<div class="panel" style="margin-bottom:18px">

    <form method="GET">

        <div class="field">

            <label>Pilih peserta</label>

            <select
                name="id"
                onchange="this.form.submit()">

                <option value="">
                    Pilih nama peserta...
                </option>

                <?php foreach ($people as $p): ?>

                    <option
                        value="<?= (int) $p['id'] ?>"
                        <?= $id === (int) $p['id'] ? 'selected' : '' ?>>

                        <?= e($p['nama']) ?>
                        —
                        <?= e(ucfirst($p['kategori'])) ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </div>

    </form>

</div>


<!-- =====================================================
     DETAIL DAN MONITORING PESERTA
===================================================== -->

<?php if ($selected): ?>

    <div class="panel">

        <h3>

            <?= e($selected['nama']) ?>

            <span class="pill">
                <?= e(ucfirst($selected['kategori'])) ?>
            </span>

        </h3>

        <p class="panel-sub">

            Kode peserta:
            <?= e($selected['kode']) ?>

            ·

            <?= count($history) ?> catatan pemeriksaan

        </p>


        <!-- =================================================
         TABEL RIWAYAT PEMERIKSAAN
    ================================================== -->

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>

                        <th>TANGGAL</th>

                        <th>BERAT (KG)</th>

                        <?php if ($selected['kategori'] === 'balita'): ?>

                            <th>TINGGI (CM)</th>

                            <th>LINGKAR KEPALA</th>

                            <th>LILA</th>

                        <?php else: ?>

                            <th>SISTOLIK</th>

                            <th>DIASTOLIK</th>

                            <th>GULA DARAH</th>

                            <th>KELUHAN</th>

                        <?php endif; ?>

                    </tr>

                </thead>


                <tbody>

                    <?php foreach ($history as $h): ?>

                        <tr>

                            <td>
                                <?= e(date(
                                    'd M Y',
                                    strtotime($h['tanggal_periksa'])
                                )) ?>
                            </td>

                            <td>
                                <?= e($h['berat_kg'] ?? '—') ?>
                            </td>


                            <?php if ($selected['kategori'] === 'balita'): ?>

                                <td>
                                    <?= e($h['tinggi_cm'] ?? '—') ?>
                                </td>

                                <td>
                                    <?= e($h['lingkar_kepala_cm'] ?? '—') ?>
                                </td>

                                <td>
                                    <?= e($h['lila_cm'] ?? '—') ?>
                                </td>

                            <?php else: ?>

                                <td>
                                    <?= e($h['tekanan_sistolik'] ?? '—') ?>
                                </td>

                                <td>
                                    <?= e($h['tekanan_diastolik'] ?? '—') ?>
                                </td>

                                <td>
                                    <?= e($h['gula_darah'] ?? '—') ?>
                                </td>

                                <td>
                                    <?= e($h['keluhan'] ?? '—') ?>
                                </td>

                            <?php endif; ?>

                        </tr>

                    <?php endforeach; ?>


                    <?php if (!$history): ?>

                        <tr>

                            <td colspan="7" class="empty">
                                Belum ada pemeriksaan untuk peserta ini.
                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>


        <!-- =================================================
         GRAFIK BERAT BADAN
    ================================================== -->

        <div class="monitor-chart">

            <div class="monitor-chart-header">

                <div>

                    <h3>Grafik perkembangan berat badan</h3>

                    <p>
                        Perbandingan berat badan berdasarkan
                        tanggal pemeriksaan.
                    </p>

                </div>

                <div class="monitor-chart-info">

                    <span></span>

                    Berat badan (kg)

                </div>

            </div>


            <?php if ($chartCount > 0): ?>


                <!-- RINGKASAN BERAT BADAN -->

                <div class="monitor-summary">

                    <div class="monitor-stat">

                        <div class="monitor-stat-label">
                            Berat badan terakhir
                        </div>

                        <div class="monitor-stat-value">

                            <?= e(number_format(
                                $latestWeight,
                                1,
                                ',',
                                '.'
                            )) ?>

                            <span class="monitor-stat-unit">
                                kg
                            </span>

                        </div>

                    </div>


                    <div class="monitor-stat">

                        <div class="monitor-stat-label">
                            Berat badan tertinggi
                        </div>

                        <div class="monitor-stat-value">

                            <?= e(number_format(
                                $maxWeight,
                                1,
                                ',',
                                '.'
                            )) ?>

                            <span class="monitor-stat-unit">
                                kg
                            </span>

                        </div>

                    </div>


                    <div class="monitor-stat">

                        <div class="monitor-stat-label">
                            Jumlah data grafik
                        </div>

                        <div class="monitor-stat-value">

                            <?= $chartCount ?>

                            <span class="monitor-stat-unit">
                                pemeriksaan
                            </span>

                        </div>

                    </div>

                </div>


                <!-- VISUALISASI SVG -->

                <div class="monitor-chart-container">

                    <svg
                        class="monitor-chart-svg"
                        viewBox="0 0 <?= $chartWidth ?> <?= $chartHeight ?>"
                        xmlns="http://www.w3.org/2000/svg"
                        role="img"
                        aria-label="Grafik perkembangan berat badan peserta">

                        <defs>

                            <linearGradient
                                id="monitorGradient"
                                x1="0"
                                y1="0"
                                x2="0"
                                y2="1">

                                <stop
                                    offset="0%"
                                    stop-color="#2878e5"
                                    stop-opacity="0.22" />

                                <stop
                                    offset="100%"
                                    stop-color="#2878e5"
                                    stop-opacity="0.01" />

                            </linearGradient>

                        </defs>


                        <!-- GARIS BANTU DAN LABEL SUMBU Y -->

                        <?php for ($i = 0; $i <= 4; $i++): ?>

                            <?php

                            $gridY = $top + $plotHeight * $i / 4;

                            $gridValue = $axisMax -
                                $axisRange * $i / 4;

                            ?>

                            <line
                                class="grid-line"
                                x1="<?= $left ?>"
                                y1="<?= $gridY ?>"
                                x2="<?= $chartWidth - $right ?>"
                                y2="<?= $gridY ?>" />

                            <text
                                class="axis-label"
                                x="<?= $left - 12 ?>"
                                y="<?= $gridY + 4 ?>"
                                text-anchor="end">

                                <?= e(number_format(
                                    $gridValue,
                                    1,
                                    ',',
                                    '.'
                                )) ?>

                            </text>

                        <?php endfor; ?>


                        <!-- AREA GRAFIK -->

                        <?php

                        $areaPath = '';

                        if ($chartCount > 1) {

                            $areaPath = 'M '
                                . $points[0]['x'] . ' '
                                . $top + $plotHeight
                                . ' L ';

                            foreach ($points as $point) {

                                $areaPath .=
                                    $point['x'] . ' '
                                    . $point['y'] . ' ';
                            }

                            $lastPoint = end($points);

                            $areaPath .=
                                'L ' . $lastPoint['x'] . ' '
                                . $top + $plotHeight
                                . ' Z';
                        }

                        ?>


                        <?php if ($chartCount > 1): ?>

                            <path
                                class="chart-area"
                                d="<?= e($areaPath) ?>" />

                        <?php endif; ?>


                        <!-- GARIS GRAFIK -->

                        <?php if ($chartCount > 1): ?>

                            <polyline
                                class="chart-line"
                                points="<?= e($polyline) ?>" />

                        <?php endif; ?>


                        <!-- TITIK DATA DAN LABEL -->

                        <?php foreach ($points as $index => $point): ?>

                            <?php

                            $dateLabel = date(
                                'd M y',
                                strtotime($point['tanggal'])
                            );

                            $labelY = $point['y'] - 13;

                            if ($labelY < $top + 12) {
                                $labelY = $point['y'] + 20;
                            }

                            ?>

                            <circle
                                class="chart-point"
                                cx="<?= $point['x'] ?>"
                                cy="<?= $point['y'] ?>"
                                r="5">

                                <title>
                                    <?= e($dateLabel) ?>:
                                    <?= e($point['berat']) ?> kg
                                </title>

                            </circle>


                            <text
                                class="chart-value"
                                x="<?= $point['x'] ?>"
                                y="<?= $labelY ?>"
                                text-anchor="middle">

                                <?= e(number_format(
                                    $point['berat'],
                                    1,
                                    ',',
                                    '.'
                                )) ?>

                            </text>


                            <!-- LABEL TANGGAL -->

                            <text
                                class="chart-date"
                                x="<?= $point['x'] ?>"
                                y="<?= $top + $plotHeight + 25 ?>"
                                text-anchor="middle">

                                <?= e($dateLabel) ?>

                            </text>

                        <?php endforeach; ?>


                        <!-- LABEL SUMBU X -->

                        <text
                            class="axis-label"
                            x="<?= $left + $plotWidth / 2 ?>"
                            y="<?= $chartHeight - 5 ?>"
                            text-anchor="middle">

                            Tanggal pemeriksaan

                        </text>

                    </svg>

                </div>


                <div class="monitor-chart-note">

                    <strong>Informasi:</strong>

                    Grafik menampilkan data berat badan yang
                    tersimpan dalam riwayat pemeriksaan peserta.

                    Setiap titik menunjukkan satu hasil pemeriksaan.
                    Grafik ini merupakan visualisasi data dan
                    bukan penilaian diagnosis medis.

                </div>


            <?php else: ?>


                <!-- JIKA BELUM ADA DATA BERAT BADAN -->

                <div class="monitor-empty-chart">

                    <h4>Belum ada data grafik</h4>

                    <p>
                        Data berat badan belum tersedia.
                        Silakan tambahkan hasil pemeriksaan
                        untuk menampilkan grafik perkembangan.
                    </p>

                </div>


            <?php endif; ?>

        </div>

    </div>


<?php else: ?>


    <!-- JIKA PESERTA BELUM DIPILIH -->

    <div class="panel monitor-empty-chart">

        <h4>Pilih peserta terlebih dahulu</h4>

        <p>
            Pilih nama peserta pada daftar di atas
            untuk melihat riwayat dan grafik perkembangannya.
        </p>

    </div>


<?php endif; ?>


<?php require 'includes/footer.php'; ?>