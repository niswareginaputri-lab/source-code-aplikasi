<?php
require 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['hapus'])) {
            run($conn, "DELETE FROM mapel WHERE id_mapel=?", 'i', [(int)$_POST['hapus']]);
            flash('Data mata pelajaran berhasil dihapus.');
        } else {
            $p = [trim($_POST['kode_mapel']), trim($_POST['nama_mapel'])];
            if ($_POST['id_mapel'] !== '') {
                $p[] = (int)$_POST['id_mapel'];
                run($conn, "UPDATE mapel SET kode_mapel=?, nama_mapel=? WHERE id_mapel=?", 'ssi', $p);
                flash('Data mata pelajaran berhasil diperbarui.');
            } else {
                run($conn, "INSERT INTO mapel (kode_mapel, nama_mapel) VALUES (?,?)", 'ss', $p);
                flash('Data mata pelajaran berhasil ditambahkan.');
            }
        }
    } catch (mysqli_sql_exception $ex) { flash(pesan_error($ex), 'danger'); }
    kembali('mapel.php');
}

$q    = trim($_GET['q'] ?? '');
$edit = isset($_GET['edit']) ? one($conn, "SELECT * FROM mapel WHERE id_mapel=?", 'i', [(int)$_GET['edit']]) : null;
$form = isset($_GET['tambah']) || $edit;
$v    = fn($k) => e($edit[$k] ?? '');

$data = run($conn,
    "SELECT m.*, (SELECT COUNT(*) FROM jadwal j WHERE j.id_mapel = m.id_mapel) AS jumlah_jadwal
     FROM mapel m WHERE m.nama_mapel LIKE ? OR m.kode_mapel LIKE ? ORDER BY m.kode_mapel", 'ss', ["%$q%", "%$q%"]);

$judul = 'Data Mata Pelajaran'; $halaman = 'mapel.php';
include 'includes/header.php';
?>
<?php if ($form): ?>
<div class="card mb-4"><div class="card-body">
    <h5><?= $edit ? 'Edit' : 'Tambah' ?> Mata Pelajaran</h5>
    <form method="post" class="row g-3">
        <input type="hidden" name="id_mapel" value="<?= $v('id_mapel') ?>">
        <div class="col-md-3"><label class="form-label">Kode Mapel</label>
            <input type="text" name="kode_mapel" class="form-control" required maxlength="10" value="<?= $v('kode_mapel') ?>"></div>
        <div class="col-md-6"><label class="form-label">Nama Mata Pelajaran</label>
            <input type="text" name="nama_mapel" class="form-control" required maxlength="80" value="<?= $v('nama_mapel') ?>"></div>
        <div class="col-12"><button class="btn btn-primary">Simpan</button> <a href="mapel.php" class="btn btn-secondary">Batal</a></div>
    </form>
</div></div>
<?php endif; ?>

<div class="card"><div class="card-body">
    <form method="get" class="row g-2 mb-3">
        <div class="col-md-5"><input type="text" name="q" class="form-control" placeholder="Cari kode / nama mapel..." value="<?= e($q) ?>"></div>
        <div class="col-md-7">
            <button class="btn btn-outline-primary">Cari</button>
            <a href="mapel.php" class="btn btn-outline-secondary">Reset</a>
            <a href="mapel.php?tambah=1" class="btn btn-success float-end">+ Tambah Mapel</a></div>
    </form>
    <div class="table-responsive">
    <table class="table table-striped table-hover align-middle">
        <thead><tr><th>No</th><th>Kode</th><th>Nama Mata Pelajaran</th><th>Jml Jadwal</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($data as $i => $r): ?>
            <tr><td><?= $i + 1 ?></td><td><?= e($r['kode_mapel']) ?></td><td><?= e($r['nama_mapel']) ?></td><td><?= $r['jumlah_jadwal'] ?></td>
                <td class="text-end text-nowrap">
                    <a href="mapel.php?edit=<?= $r['id_mapel'] ?>" class="btn btn-sm btn-warning">Edit</a>
                    <form method="post" class="d-inline" onsubmit="return confirm('Hapus mata pelajaran ini?')">
                        <input type="hidden" name="hapus" value="<?= $r['id_mapel'] ?>">
                        <button class="btn btn-sm btn-danger">Hapus</button></form></td></tr>
        <?php endforeach; ?>
        <?php if (!$data): ?><tr><td colspan="5" class="text-center text-muted">Data tidak ditemukan.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div></div>
<?php include 'includes/footer.php'; ?>
