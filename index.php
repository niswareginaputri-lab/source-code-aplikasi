<?php
require 'includes/functions.php';

$total = [
    'Siswa' => one($conn, "SELECT COUNT(*) n FROM siswa")['n'],
    'Kelas' => one($conn, "SELECT COUNT(*) n FROM kelas")['n'],
    'Guru'  => one($conn, "SELECT COUNT(*) n FROM guru")['n'],
    'Mapel' => one($conn, "SELECT COUNT(*) n FROM mapel")['n'],
];

// Tanggal presensi terakhir yang tercatat
$tglTerakhir = one($conn, "SELECT MAX(tanggal) t FROM presensi")['t'] ?? null;
$statusTerakhir = run($conn,
    "SELECT status, COUNT(*) jumlah FROM presensi WHERE tanggal = ? GROUP BY status", 's', [(string)$tglTerakhir]);
$map = array_fill_keys(STATUS, 0);
foreach ($statusTerakhir as $r) { $map[$r['status']] = (int)$r['jumlah']; }

// Persentase kehadiran per kelas
$perKelas = run($conn,
    "SELECT k.nama_kelas, COUNT(p.id_presensi) AS total, SUM(p.status = 'Hadir') AS hadir,
            ROUND(100 * SUM(p.status = 'Hadir') / COUNT(p.id_presensi), 1) AS persen
     FROM kelas k
     JOIN siswa s ON s.id_kelas = k.id_kelas
     JOIN presensi p ON p.id_siswa = s.id_siswa
     GROUP BY k.id_kelas, k.nama_kelas
     ORDER BY persen DESC");

// Siswa dengan Alpha terbanyak
$topAlpha = run($conn,
    "SELECT s.nis, s.nama_siswa, k.nama_kelas, COUNT(*) AS jumlah_alpha
     FROM presensi p
     JOIN siswa s ON s.id_siswa = p.id_siswa
     JOIN kelas k ON k.id_kelas = s.id_kelas
     WHERE p.status = 'Alpha'
     GROUP BY s.id_siswa, s.nis, s.nama_siswa, k.nama_kelas
     ORDER BY jumlah_alpha DESC, s.nama_siswa LIMIT 5");

// Jadwal hari ini
$jadwalHariIni = run($conn,
    "SELECT j.id_jadwal, j.jam_mulai, j.jam_selesai, k.nama_kelas, m.nama_mapel, g.nama_guru
     FROM jadwal j
     JOIN kelas k ON k.id_kelas = j.id_kelas
     JOIN mapel m ON m.id_mapel = j.id_mapel
     JOIN guru g ON g.id_guru = j.id_guru
     WHERE j.hari = ? ORDER BY j.jam_mulai", 's', [hari_ini()]);

$judul = 'Dashboard'; $halaman = 'index.php';
include 'includes/header.php';
?>
<div class="row g-3 mb-4">
    <?php foreach ($total as $nama => $n): ?>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="card-body">
        <div class="text-muted">Total <?= $nama ?></div><div class="angka"><?= $n ?></div></div></div></div>
    <?php endforeach; ?>
</div>

<div class="card mb-4"><div class="card-body">
    <h5>Rekap Presensi Terakhir <small class="text-muted">(<?= tgl($tglTerakhir) ?>)</small></h5>
    <div class="row text-center g-3 mt-1">
        <?php foreach ($map as $st => $n): ?>
            <div class="col-6 col-md-3"><?= badge($st) ?><div class="fs-3 fw-bold"><?= $n ?></div></div>
        <?php endforeach; ?>
    </div>
</div></div>

<div class="row g-4">
    <div class="col-lg-6"><div class="card h-100"><div class="card-body">
        <h5>Persentase Kehadiran per Kelas</h5>
        <table class="table table-sm align-middle">
            <thead><tr><th>Kelas</th><th>Hadir / Total</th><th style="width:40%">Persentase</th></tr></thead>
            <tbody>
            <?php foreach ($perKelas as $r): ?>
                <tr><td><?= e($r['nama_kelas']) ?></td><td><?= $r['hadir'] ?> / <?= $r['total'] ?></td>
                    <td><div class="progress"><div class="progress-bar" style="width: <?= $r['persen'] ?>%"><?= $r['persen'] ?>%</div></div></td></tr>
            <?php endforeach; ?>
            <?php if (!$perKelas): ?><tr><td colspan="3" class="text-muted text-center">Belum ada data presensi.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div></div></div>

    <div class="col-lg-6"><div class="card h-100"><div class="card-body">
        <h5>5 Siswa dengan Alpha Terbanyak</h5>
        <table class="table table-sm">
            <thead><tr><th>NIS</th><th>Nama</th><th>Kelas</th><th>Alpha</th></tr></thead>
            <tbody>
            <?php foreach ($topAlpha as $r): ?>
                <tr><td><?= e($r['nis']) ?></td><td><?= e($r['nama_siswa']) ?></td><td><?= e($r['nama_kelas']) ?></td>
                    <td><span class="badge text-bg-danger"><?= $r['jumlah_alpha'] ?></span></td></tr>
            <?php endforeach; ?>
            <?php if (!$topAlpha): ?><tr><td colspan="4" class="text-muted text-center">Tidak ada data Alpha.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div></div></div>

    <div class="col-12"><div class="card"><div class="card-body">
        <h5>Jadwal Hari Ini (<?= hari_ini() ?>)</h5>
        <table class="table table-sm align-middle">
            <thead><tr><th>Jam</th><th>Kelas</th><th>Mata Pelajaran</th><th>Guru</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($jadwalHariIni as $r): ?>
                <tr><td><?= jam($r['jam_mulai']) ?> - <?= jam($r['jam_selesai']) ?></td><td><?= e($r['nama_kelas']) ?></td>
                    <td><?= e($r['nama_mapel']) ?></td><td><?= e($r['nama_guru']) ?></td>
                    <td class="text-end"><a class="btn btn-sm btn-primary" href="presensi_input.php?id_jadwal=<?= $r['id_jadwal'] ?>">Isi Presensi</a></td></tr>
            <?php endforeach; ?>
            <?php if (!$jadwalHariIni): ?><tr><td colspan="5" class="text-muted text-center">Tidak ada jadwal hari ini.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div></div></div>
</div>
<?php include 'includes/footer.php'; ?>
