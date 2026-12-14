<?php
require 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['hapus'])) {
            run($conn, "DELETE FROM presensi WHERE id_presensi=?", 'i', [(int)$_POST['hapus']]);
            flash('Data presensi berhasil dihapus.');
        } else {
            $st = in_array($_POST['status'], STATUS, true) ? $_POST['status'] : 'Hadir';
            run($conn, "UPDATE presensi SET tanggal=?, status=?, keterangan=? WHERE id_presensi=?",
                'sssi', [$_POST['tanggal'], $st, trim($_POST['keterangan']), (int)$_POST['id_presensi']]);
            flash('Data presensi berhasil diperbarui.');
        }
    } catch (mysqli_sql_exception $ex) { flash(pesan_error($ex), 'danger'); }
    kembali('presensi.php');
}

$q       = trim($_GET['q'] ?? '');
$f_kelas = (int)($_GET['kelas'] ?? 0);
$f_status = $_GET['status'] ?? '';
$dari    = $_GET['dari'] ?? '';
$sampai  = $_GET['sampai'] ?? '';
$kelas   = run($conn, "SELECT id_kelas, nama_kelas FROM kelas ORDER BY nama_kelas");

$edit = isset($_GET['edit']) ? one($conn,
    "SELECT p.*, s.nama_siswa FROM presensi p JOIN siswa s ON s.id_siswa=p.id_siswa WHERE p.id_presensi=?", 'i', [(int)$_GET['edit']]) : null;

$data = run($conn,
    "SELECT p.id_presensi, p.tanggal, p.status, p.keterangan, s.nis, s.nama_siswa, k.nama_kelas, m.nama_mapel
     FROM presensi p
     JOIN siswa s ON s.id_siswa = p.id_siswa
     JOIN kelas k ON k.id_kelas = s.id_kelas
     JOIN jadwal j ON j.id_jadwal = p.id_jadwal
     JOIN mapel m ON m.id_mapel = j.id_mapel
     WHERE (s.nama_siswa LIKE ? OR s.nis LIKE ?)
       AND (? = 0 OR s.id_kelas = ?)
       AND (? = '' OR p.status = ?)
       AND (? = '' OR p.tanggal >= ?)
       AND (? = '' OR p.tanggal <= ?)
     ORDER BY p.tanggal DESC, k.nama_kelas, s.nama_siswa
     LIMIT 300",
    'ssiissssss', ["%$q%", "%$q%", $f_kelas, $f_kelas, $f_status, $f_status, $dari, $dari, $sampai, $sampai]);

$judul = 'Data Presensi'; $halaman = 'presensi.php';
include 'includes/header.php';
?>
<?php if ($edit): ?>
<div class="card mb-4"><div class="card-body">
    <h5>Edit Presensi: <?= e($edit['nama_siswa']) ?></h5>
    <form method="post" class="row g-3">
        <input type="hidden" name="id_presensi" value="<?= $edit['id_presensi'] ?>">
        <div class="col-md-3"><label class="form-label">Tanggal</label>
            <input type="date" name="tanggal" class="form-control" required value="<?= e($edit['tanggal']) ?>"></div>
        <div class="col-md-3"><label class="form-label">Status</label>
            <select name="status" class="form-select">
                <?php foreach (STATUS as $st): ?><option <?= $edit['status'] === $st ? 'selected' : '' ?>><?= $st ?></option><?php endforeach; ?></select></div>
        <div class="col-md-6"><label class="form-label">Keterangan</label>
            <input type="text" name="keterangan" class="form-control" maxlength="150" value="<?= e($edit['keterangan']) ?>"></div>
        <div class="col-12"><button class="btn btn-primary">Simpan</button> <a href="presensi.php" class="btn btn-secondary">Batal</a></div>
    </form>
</div></div>
<?php endif; ?>

<div class="card"><div class="card-body">
    <form method="get" class="row g-2 mb-3">
        <div class="col-md-3"><input type="text" name="q" class="form-control" placeholder="Cari nama / NIS..." value="<?= e($q) ?>"></div>
        <div class="col-md-2"><select name="kelas" class="form-select"><option value="0">Semua Kelas</option>
            <?= opsi($kelas, 'id_kelas', 'nama_kelas', $f_kelas) ?></select></div>
        <div class="col-md-2"><select name="status" class="form-select"><option value="">Semua Status</option>
            <?php foreach (STATUS as $st): ?><option <?= $f_status === $st ? 'selected' : '' ?>><?= $st ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><input type="date" name="dari" class="form-control" title="Dari tanggal" value="<?= e($dari) ?>"></div>
        <div class="col-md-2"><input type="date" name="sampai" class="form-control" title="Sampai tanggal" value="<?= e($sampai) ?>"></div>
        <div class="col-md-1"><button class="btn btn-outline-primary w-100">Cari</button></div>
    </form>
    <div class="table-responsive">
    <table class="table table-striped table-hover align-middle">
        <thead><tr><th>No</th><th>Tanggal</th><th>NIS</th><th>Nama</th><th>Kelas</th><th>Mapel</th><th>Status</th><th>Keterangan</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($data as $i => $r): ?>
            <tr><td><?= $i + 1 ?></td><td><?= tgl($r['tanggal']) ?></td><td><?= e($r['nis']) ?></td><td><?= e($r['nama_siswa']) ?></td>
                <td><?= e($r['nama_kelas']) ?></td><td><?= e($r['nama_mapel']) ?></td><td><?= badge($r['status']) ?></td><td><?= e($r['keterangan']) ?></td>
                <td class="text-end text-nowrap">
                    <a href="presensi.php?edit=<?= $r['id_presensi'] ?>" class="btn btn-sm btn-warning">Edit</a>
                    <form method="post" class="d-inline" onsubmit="return confirm('Hapus data presensi ini?')">
                        <input type="hidden" name="hapus" value="<?= $r['id_presensi'] ?>">
                        <button class="btn btn-sm btn-danger">Hapus</button></form></td></tr>
        <?php endforeach; ?>
        <?php if (!$data): ?><tr><td colspan="9" class="text-center text-muted">Data tidak ditemukan.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <small class="text-muted">Menampilkan <?= count($data) ?> data (maks. 300 terbaru).</small>
</div></div>
<?php include 'includes/footer.php'; ?>
