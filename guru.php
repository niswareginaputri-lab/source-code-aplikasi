<?php
require 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['hapus'])) {
            run($conn, "DELETE FROM guru WHERE id_guru=?", 'i', [(int)$_POST['hapus']]);
            flash('Data guru berhasil dihapus.');
        } else {
            $p = [trim($_POST['nip']), trim($_POST['nama_guru']), trim($_POST['email']), trim($_POST['telepon'])];
            if ($_POST['id_guru'] !== '') {
                $p[] = (int)$_POST['id_guru'];
                run($conn, "UPDATE guru SET nip=?, nama_guru=?, email=?, telepon=? WHERE id_guru=?", 'ssssi', $p);
                flash('Data guru berhasil diperbarui.');
            } else {
                run($conn, "INSERT INTO guru (nip, nama_guru, email, telepon) VALUES (?,?,?,?)", 'ssss', $p);
                flash('Data guru berhasil ditambahkan.');
            }
        }
    } catch (mysqli_sql_exception $ex) { flash(pesan_error($ex), 'danger'); }
    kembali('guru.php');
}

$q    = trim($_GET['q'] ?? '');
$edit = isset($_GET['edit']) ? one($conn, "SELECT * FROM guru WHERE id_guru=?", 'i', [(int)$_GET['edit']]) : null;
$form = isset($_GET['tambah']) || $edit;
$v    = fn($k) => e($edit[$k] ?? '');

$data = run($conn,
    "SELECT g.*, (SELECT COUNT(*) FROM jadwal j WHERE j.id_guru = g.id_guru) AS jumlah_jadwal
     FROM guru g WHERE g.nama_guru LIKE ? OR g.nip LIKE ? ORDER BY g.nama_guru", 'ss', ["%$q%", "%$q%"]);

$judul = 'Data Guru'; $halaman = 'guru.php';
include 'includes/header.php';
?>
<?php if ($form): ?>
<div class="card mb-4"><div class="card-body">
    <h5><?= $edit ? 'Edit' : 'Tambah' ?> Guru</h5>
    <form method="post" class="row g-3">
        <input type="hidden" name="id_guru" value="<?= $v('id_guru') ?>">
        <div class="col-md-3"><label class="form-label">NIP</label>
            <input type="text" name="nip" class="form-control" required maxlength="20" value="<?= $v('nip') ?>"></div>
        <div class="col-md-5"><label class="form-label">Nama Guru</label>
            <input type="text" name="nama_guru" class="form-control" required maxlength="100" value="<?= $v('nama_guru') ?>"></div>
        <div class="col-md-4"><label class="form-label">Telepon</label>
            <input type="text" name="telepon" class="form-control" maxlength="15" value="<?= $v('telepon') ?>"></div>
        <div class="col-md-6"><label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" maxlength="100" value="<?= $v('email') ?>"></div>
        <div class="col-12"><button class="btn btn-primary">Simpan</button> <a href="guru.php" class="btn btn-secondary">Batal</a></div>
    </form>
</div></div>
<?php endif; ?>

<div class="card"><div class="card-body">
    <form method="get" class="row g-2 mb-3">
        <div class="col-md-5"><input type="text" name="q" class="form-control" placeholder="Cari nama / NIP..." value="<?= e($q) ?>"></div>
        <div class="col-md-7">
            <button class="btn btn-outline-primary">Cari</button>
            <a href="guru.php" class="btn btn-outline-secondary">Reset</a>
            <a href="guru.php?tambah=1" class="btn btn-success float-end">+ Tambah Guru</a></div>
    </form>
    <div class="table-responsive">
    <table class="table table-striped table-hover align-middle">
        <thead><tr><th>No</th><th>NIP</th><th>Nama</th><th>Email</th><th>Telepon</th><th>Jml Jadwal</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($data as $i => $r): ?>
            <tr><td><?= $i + 1 ?></td><td><?= e($r['nip']) ?></td><td><?= e($r['nama_guru']) ?></td>
                <td><?= e($r['email']) ?></td><td><?= e($r['telepon']) ?></td><td><?= $r['jumlah_jadwal'] ?></td>
                <td class="text-end text-nowrap">
                    <a href="guru.php?edit=<?= $r['id_guru'] ?>" class="btn btn-sm btn-warning">Edit</a>
                    <form method="post" class="d-inline" onsubmit="return confirm('Hapus guru ini?')">
                        <input type="hidden" name="hapus" value="<?= $r['id_guru'] ?>">
                        <button class="btn btn-sm btn-danger">Hapus</button></form></td></tr>
        <?php endforeach; ?>
        <?php if (!$data): ?><tr><td colspan="7" class="text-center text-muted">Data tidak ditemukan.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div></div>
<?php include 'includes/footer.php'; ?>
