<?php
require 'includes/functions.php';

// ---------- PROSES SIMPAN / HAPUS ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['hapus'])) {
            run($conn, "DELETE FROM siswa WHERE id_siswa=?", 'i', [(int)$_POST['hapus']]);
            flash('Data siswa berhasil dihapus.');
        } else {
            $p = [trim($_POST['nis']), trim($_POST['nama_siswa']), $_POST['jenis_kelamin'],
                  $_POST['tanggal_lahir'], trim($_POST['alamat']), (int)$_POST['id_kelas']];
            if ($_POST['id_siswa'] !== '') {
                $p[] = (int)$_POST['id_siswa'];
                run($conn, "UPDATE siswa SET nis=?, nama_siswa=?, jenis_kelamin=?, tanggal_lahir=?, alamat=?, id_kelas=? WHERE id_siswa=?", 'sssssii', $p);
                flash('Data siswa berhasil diperbarui.');
            } else {
                run($conn, "INSERT INTO siswa (nis, nama_siswa, jenis_kelamin, tanggal_lahir, alamat, id_kelas) VALUES (?,?,?,?,?,?)", 'sssssi', $p);
                flash('Data siswa berhasil ditambahkan.');
            }
        }
    } catch (mysqli_sql_exception $ex) { flash(pesan_error($ex), 'danger'); }
    kembali('siswa.php');
}

// ---------- DATA TAMPIL ----------
$q        = trim($_GET['q'] ?? '');
$f_kelas  = (int)($_GET['kelas'] ?? 0);
$kelas    = run($conn, "SELECT id_kelas, nama_kelas FROM kelas ORDER BY nama_kelas");
$edit     = isset($_GET['edit']) ? one($conn, "SELECT * FROM siswa WHERE id_siswa=?", 'i', [(int)$_GET['edit']]) : null;
$form     = isset($_GET['tambah']) || $edit;
$v        = fn($k) => e($edit[$k] ?? '');

$data = run($conn,
    "SELECT s.*, k.nama_kelas
     FROM siswa s JOIN kelas k ON k.id_kelas = s.id_kelas
     WHERE (s.nama_siswa LIKE ? OR s.nis LIKE ?) AND (? = 0 OR s.id_kelas = ?)
     ORDER BY k.nama_kelas, s.nama_siswa",
    'ssii', ["%$q%", "%$q%", $f_kelas, $f_kelas]);

$judul = 'Data Siswa'; $halaman = 'siswa.php';
include 'includes/header.php';
?>
<?php if ($form): ?>
<div class="card mb-4"><div class="card-body">
    <h5><?= $edit ? 'Edit' : 'Tambah' ?> Siswa</h5>
    <form method="post" class="row g-3">
        <input type="hidden" name="id_siswa" value="<?= $v('id_siswa') ?>">
        <div class="col-md-3"><label class="form-label">NIS</label>
            <input type="text" name="nis" class="form-control" required maxlength="15" value="<?= $v('nis') ?>"></div>
        <div class="col-md-5"><label class="form-label">Nama Siswa</label>
            <input type="text" name="nama_siswa" class="form-control" required maxlength="100" value="<?= $v('nama_siswa') ?>"></div>
        <div class="col-md-4"><label class="form-label">Kelas</label>
            <select name="id_kelas" class="form-select" required><option value="">- Pilih -</option>
                <?= opsi($kelas, 'id_kelas', 'nama_kelas', $edit['id_kelas'] ?? '') ?></select></div>
        <div class="col-md-3"><label class="form-label">Jenis Kelamin</label>
            <select name="jenis_kelamin" class="form-select" required>
                <option value="L" <?= ($edit['jenis_kelamin'] ?? '') === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                <option value="P" <?= ($edit['jenis_kelamin'] ?? '') === 'P' ? 'selected' : '' ?>>Perempuan</option></select></div>
        <div class="col-md-3"><label class="form-label">Tanggal Lahir</label>
            <input type="date" name="tanggal_lahir" class="form-control" required value="<?= $v('tanggal_lahir') ?>"></div>
        <div class="col-md-6"><label class="form-label">Alamat</label>
            <input type="text" name="alamat" class="form-control" maxlength="200" value="<?= $v('alamat') ?>"></div>
        <div class="col-12">
            <button class="btn btn-primary">Simpan</button>
            <a href="siswa.php" class="btn btn-secondary">Batal</a></div>
    </form>
</div></div>
<?php endif; ?>

<div class="card"><div class="card-body">
    <form method="get" class="row g-2 mb-3">
        <div class="col-md-4"><input type="text" name="q" class="form-control" placeholder="Cari nama / NIS..." value="<?= e($q) ?>"></div>
        <div class="col-md-3"><select name="kelas" class="form-select"><option value="0">Semua Kelas</option>
            <?= opsi($kelas, 'id_kelas', 'nama_kelas', $f_kelas) ?></select></div>
        <div class="col-md-5">
            <button class="btn btn-outline-primary">Cari</button>
            <a href="siswa.php" class="btn btn-outline-secondary">Reset</a>
            <a href="siswa.php?tambah=1" class="btn btn-success float-end">+ Tambah Siswa</a></div>
    </form>
    <div class="table-responsive">
    <table class="table table-striped table-hover align-middle">
        <thead><tr><th>No</th><th>NIS</th><th>Nama</th><th>L/P</th><th>Tgl Lahir</th><th>Kelas</th><th>Alamat</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($data as $i => $r): ?>
            <tr>
                <td><?= $i + 1 ?></td><td><?= e($r['nis']) ?></td><td><?= e($r['nama_siswa']) ?></td>
                <td><?= e($r['jenis_kelamin']) ?></td><td><?= tgl($r['tanggal_lahir']) ?></td>
                <td><?= e($r['nama_kelas']) ?></td><td><?= e($r['alamat']) ?></td>
                <td class="text-end text-nowrap">
                    <a href="siswa.php?edit=<?= $r['id_siswa'] ?>" class="btn btn-sm btn-warning">Edit</a>
                    <form method="post" class="d-inline" onsubmit="return confirm('Hapus siswa ini? Data presensinya ikut terhapus.')">
                        <input type="hidden" name="hapus" value="<?= $r['id_siswa'] ?>">
                        <button class="btn btn-sm btn-danger">Hapus</button></form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$data): ?><tr><td colspan="8" class="text-center text-muted">Data tidak ditemukan.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <small class="text-muted">Total: <?= count($data) ?> siswa</small>
</div></div>
<?php include 'includes/footer.php'; ?>
