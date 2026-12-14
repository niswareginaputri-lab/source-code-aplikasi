<?php
require 'includes/functions.php';

$id_jadwal = (int)($_REQUEST['id_jadwal'] ?? 0);
$tanggal   = $_REQUEST['tanggal'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) { $tanggal = date('Y-m-d'); }

$jadwal = $id_jadwal ? one($conn,
    "SELECT j.*, k.nama_kelas, m.nama_mapel, g.nama_guru
     FROM jadwal j JOIN kelas k ON k.id_kelas=j.id_kelas JOIN mapel m ON m.id_mapel=j.id_mapel JOIN guru g ON g.id_guru=j.id_guru
     WHERE j.id_jadwal=?", 'i', [$id_jadwal]) : null;

// Siswa pada kelas jadwal tsb + presensi yang sudah ada pada tanggal tsb
$siswa = $jadwal ? run($conn,
    "SELECT s.id_siswa, s.nis, s.nama_siswa, p.status, p.keterangan
     FROM siswa s
     LEFT JOIN presensi p ON p.id_siswa = s.id_siswa AND p.id_jadwal = ? AND p.tanggal = ?
     WHERE s.id_kelas = ? ORDER BY s.nama_siswa", 'isi', [$id_jadwal, $tanggal, $jadwal['id_kelas']]) : [];

// ---------- SIMPAN ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $jadwal) {
    try {
        foreach ($siswa as $s) {
            $st  = $_POST['status'][$s['id_siswa']] ?? 'Hadir';
            if (!in_array($st, STATUS, true)) { $st = 'Hadir'; }
            $ket = trim($_POST['keterangan'][$s['id_siswa']] ?? '');
            run($conn,
                "INSERT INTO presensi (id_jadwal, id_siswa, tanggal, status, keterangan) VALUES (?,?,?,?,?)
                 ON DUPLICATE KEY UPDATE status = VALUES(status), keterangan = VALUES(keterangan)",
                'iisss', [$id_jadwal, $s['id_siswa'], $tanggal, $st, $ket]);
        }
        flash('Presensi tanggal ' . tgl($tanggal) . ' berhasil disimpan.');
    } catch (mysqli_sql_exception $ex) { flash(pesan_error($ex), 'danger'); }
    kembali('presensi_input.php?id_jadwal=' . $id_jadwal . '&tanggal=' . urlencode($tanggal));
}

$daftarJadwal = run($conn,
    "SELECT j.id_jadwal, CONCAT(j.hari, ' ', TIME_FORMAT(j.jam_mulai,'%H:%i'), ' | ', k.nama_kelas, ' | ', m.nama_mapel) AS label
     FROM jadwal j JOIN kelas k ON k.id_kelas=j.id_kelas JOIN mapel m ON m.id_mapel=j.id_mapel
     ORDER BY FIELD(j.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), j.jam_mulai");

$judul = 'Input Presensi'; $halaman = 'presensi_input.php';
include 'includes/header.php';
?>
<div class="card mb-4"><div class="card-body">
    <form method="get" class="row g-3 align-items-end">
        <div class="col-md-6"><label class="form-label">Pilih Jadwal</label>
            <select name="id_jadwal" class="form-select" required><option value="">- Pilih jadwal -</option>
                <?= opsi($daftarJadwal, 'id_jadwal', 'label', $id_jadwal) ?></select></div>
        <div class="col-md-3"><label class="form-label">Tanggal</label>
            <input type="date" name="tanggal" class="form-control" required value="<?= e($tanggal) ?>"></div>
        <div class="col-md-3"><button class="btn btn-primary w-100">Tampilkan Siswa</button></div>
    </form>
</div></div>

<?php if ($jadwal): ?>
<div class="card"><div class="card-body">
    <h5><?= e($jadwal['nama_mapel']) ?> &middot; <?= e($jadwal['nama_kelas']) ?></h5>
    <p class="text-muted">Guru: <?= e($jadwal['nama_guru']) ?> &middot; <?= e($jadwal['hari']) ?>, <?= jam($jadwal['jam_mulai']) ?>-<?= jam($jadwal['jam_selesai']) ?> &middot; Tanggal: <?= tgl($tanggal) ?></p>
    <form method="post">
        <input type="hidden" name="id_jadwal" value="<?= $id_jadwal ?>">
        <input type="hidden" name="tanggal" value="<?= e($tanggal) ?>">
        <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead><tr><th>No</th><th>NIS</th><th>Nama Siswa</th><th>Status</th><th>Keterangan</th></tr></thead>
            <tbody>
            <?php foreach ($siswa as $i => $s): $cur = $s['status'] ?? 'Hadir'; ?>
                <tr><td><?= $i + 1 ?></td><td><?= e($s['nis']) ?></td><td><?= e($s['nama_siswa']) ?></td>
                    <td class="text-nowrap">
                    <?php foreach (STATUS as $st): ?>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="status[<?= $s['id_siswa'] ?>]"
                                   id="s<?= $s['id_siswa'] . $st ?>" value="<?= $st ?>" <?= $cur === $st ? 'checked' : '' ?>>
                            <label class="form-check-label" for="s<?= $s['id_siswa'] . $st ?>"><?= $st ?></label>
                        </div>
                    <?php endforeach; ?>
                    </td>
                    <td><input type="text" class="form-control form-control-sm" maxlength="150"
                               name="keterangan[<?= $s['id_siswa'] ?>]" value="<?= e($s['keterangan'] ?? '') ?>"></td></tr>
            <?php endforeach; ?>
            <?php if (!$siswa): ?><tr><td colspan="5" class="text-center text-muted">Belum ada siswa di kelas ini.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
        <?php if ($siswa): ?><button class="btn btn-success">Simpan Presensi</button><?php endif; ?>
    </form>
</div></div>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
