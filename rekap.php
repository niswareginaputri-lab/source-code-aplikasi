<?php
require 'includes/functions.php';

$f_kelas = (int)($_GET['kelas'] ?? 0);
$bulan   = $_GET['bulan'] ?? '';            // format YYYY-MM
$kelas   = run($conn, "SELECT id_kelas, nama_kelas FROM kelas ORDER BY nama_kelas");

// Rekap kehadiran per siswa (JOIN + GROUP BY + fungsi agregat)
$rekap = run($conn,
    "SELECT s.nis, s.nama_siswa, k.nama_kelas,
            IFNULL(SUM(p.status = 'Hadir'), 0) AS hadir,
            IFNULL(SUM(p.status = 'Izin'), 0)  AS izin,
            IFNULL(SUM(p.status = 'Sakit'), 0) AS sakit,
            IFNULL(SUM(p.status = 'Alpha'), 0) AS alpha,
            COUNT(p.id_presensi) AS total,
            ROUND(100 * SUM(p.status = 'Hadir') / NULLIF(COUNT(p.id_presensi), 0), 1) AS persen
     FROM siswa s
     JOIN kelas k ON k.id_kelas = s.id_kelas
     LEFT JOIN presensi p ON p.id_siswa = s.id_siswa AND (? = '' OR DATE_FORMAT(p.tanggal, '%Y-%m') = ?)
     WHERE (? = 0 OR s.id_kelas = ?)
     GROUP BY s.id_siswa, s.nis, s.nama_siswa, k.nama_kelas
     ORDER BY k.nama_kelas, s.nama_siswa",
    'ssii', [$bulan, $bulan, $f_kelas, $f_kelas]);

// Rekap per mata pelajaran (COUNT, MIN, MAX, AVG)
$perMapel = run($conn,
    "SELECT m.nama_mapel, k.nama_kelas, COUNT(p.id_presensi) AS total,
            SUM(p.status = 'Hadir') AS hadir,
            ROUND(AVG(p.status = 'Hadir') * 100, 1) AS persen,
            MIN(p.tanggal) AS tgl_awal, MAX(p.tanggal) AS tgl_akhir
     FROM presensi p
     JOIN jadwal j ON j.id_jadwal = p.id_jadwal
     JOIN mapel m ON m.id_mapel = j.id_mapel
     JOIN kelas k ON k.id_kelas = j.id_kelas
     WHERE (? = '' OR DATE_FORMAT(p.tanggal, '%Y-%m') = ?) AND (? = 0 OR j.id_kelas = ?)
     GROUP BY m.id_mapel, m.nama_mapel, k.id_kelas, k.nama_kelas
     ORDER BY persen DESC",
    'ssii', [$bulan, $bulan, $f_kelas, $f_kelas]);

$judul = 'Rekapitulasi Kehadiran'; $halaman = 'rekap.php';
include 'includes/header.php';
?>
<div class="card mb-4 no-print"><div class="card-body">
    <form method="get" class="row g-2">
        <div class="col-md-4"><select name="kelas" class="form-select"><option value="0">Semua Kelas</option>
            <?= opsi($kelas, 'id_kelas', 'nama_kelas', $f_kelas) ?></select></div>
        <div class="col-md-3"><input type="month" name="bulan" class="form-control" value="<?= e($bulan) ?>" title="Kosongkan untuk semua bulan"></div>
        <div class="col-md-5">
            <button class="btn btn-primary">Tampilkan</button>
            <a href="rekap.php" class="btn btn-outline-secondary">Reset</a>
            <button type="button" class="btn btn-success float-end" onclick="window.print()">Cetak Laporan</button></div>
    </form>
</div></div>

<div class="card mb-4"><div class="card-body">
    <h5>Rekap Kehadiran per Siswa</h5>
    <p class="text-muted small mb-2">Kelas: <?= $f_kelas ? e(array_column($kelas, 'nama_kelas', 'id_kelas')[$f_kelas] ?? '-') : 'Semua' ?> &middot; Periode: <?= $bulan ? e($bulan) : 'Semua waktu' ?></p>
    <div class="table-responsive">
    <table class="table table-bordered table-sm align-middle">
        <thead class="table-light"><tr><th>No</th><th>NIS</th><th>Nama</th><th>Kelas</th>
            <th class="text-center">Hadir</th><th class="text-center">Izin</th><th class="text-center">Sakit</th><th class="text-center">Alpha</th>
            <th class="text-center">Total</th><th class="text-center">% Hadir</th></tr></thead>
        <tbody>
        <?php foreach ($rekap as $i => $r): ?>
            <tr><td><?= $i + 1 ?></td><td><?= e($r['nis']) ?></td><td><?= e($r['nama_siswa']) ?></td><td><?= e($r['nama_kelas']) ?></td>
                <td class="text-center"><?= $r['hadir'] ?></td><td class="text-center"><?= $r['izin'] ?></td>
                <td class="text-center"><?= $r['sakit'] ?></td><td class="text-center"><?= $r['alpha'] ?></td>
                <td class="text-center"><?= $r['total'] ?></td>
                <td class="text-center"><?= $r['persen'] === null ? '-' : $r['persen'] . '%' ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div></div>

<div class="card"><div class="card-body">
    <h5>Rekap Kehadiran per Mata Pelajaran</h5>
    <div class="table-responsive">
    <table class="table table-bordered table-sm align-middle">
        <thead class="table-light"><tr><th>Mata Pelajaran</th><th>Kelas</th><th class="text-center">Total Presensi</th>
            <th class="text-center">Hadir</th><th class="text-center">% Hadir</th><th>Tgl Awal</th><th>Tgl Akhir</th></tr></thead>
        <tbody>
        <?php foreach ($perMapel as $r): ?>
            <tr><td><?= e($r['nama_mapel']) ?></td><td><?= e($r['nama_kelas']) ?></td><td class="text-center"><?= $r['total'] ?></td>
                <td class="text-center"><?= $r['hadir'] ?></td><td class="text-center"><?= $r['persen'] ?>%</td>
                <td><?= tgl($r['tgl_awal']) ?></td><td><?= tgl($r['tgl_akhir']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$perMapel): ?><tr><td colspan="7" class="text-center text-muted">Belum ada data.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div></div>
<?php include 'includes/footer.php'; ?>
