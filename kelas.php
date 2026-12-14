<?php
require 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['hapus'])) {
            run($conn, "DELETE FROM kelas WHERE id_kelas=?", 'i', [(int)$_POST['hapus']]);
            flash('Data kelas berhasil dihapus.');
        } else {
            $wali = $_POST['id_wali'] !== '' ? (int)$_POST['id_wali'] : null;
            $p = [trim($_POST['nama_kelas']), trim($_POST['tahun_ajaran']), $wali];
            if ($_POST['id_kelas'] !== '') {
                $p[] = (int)$_POST['id_kelas'];
                run($conn, "UPDATE kelas SET nama_kelas=?, tahun_ajaran=?, id_wali=? WHERE id_kelas=?", 'ssii', $p);
                flash('Data kelas berhasil diperbarui.');
            } else {
                run($conn, "INSERT INTO kelas (nama_kelas, tahun_ajaran, id_wali) VALUES (?,?,?)", 'ssi', $p);
                flash('Data kelas berhasil ditambahkan.');
            }
        }
    } catch (mysqli_sql_exception $ex) { flash(pesan_error($ex), 'danger'); }
    kembali('kelas.php');
}

$q    = trim($_GET['q'] ?? '');
$guru = run($conn, "SELECT id_guru, nama_guru FROM guru ORDER BY nama_guru");
$edit = isset($_GET['edit']) ? one($conn, "SELECT * FROM kelas WHERE id_kelas=?", 'i', [(int)$_GET['edit']]) : null;
$form = isset($_GET['tambah']) || $edit;
$v    = fn($k) => e($edit[$k] ?? '');

$data = run($conn,
    "SELECT k.*, g.nama_guru AS wali_kelas,
            (SELECT COUNT(*) FROM siswa s WHERE s.id_kelas = k.id_kelas) AS jumlah_siswa
     FROM kelas k LEFT JOIN guru g ON g.id_guru = k.id_wali
     WHERE k.nama_kelas LIKE ? ORDER BY k.nama_kelas", 's', ["%$q%"]);

$judul = 'Data Kelas'; $halaman = 'kelas.php';
include 'includes/header.php';
?>
<?php if ($form): ?>
<div class="card mb-4"><div class="card-body">
    <h5><?= $edit ? 'Edit' : 'Tambah' ?> Kelas</h5>
    <form method="post" class="row g-3">
        <input type="hidden" name="id_kelas" value="<?= $v('id_kelas') ?>">
        <div class="col-md-4"><label class="form-label">Nama Kelas</label>
            <input type="text" name="nama_kelas" class="form-control" required maxlength="30" value="<?= $v('nama_kelas') ?>"></div>
        <div class="col-md-3"><label class="form-label">Tahun Ajaran</label>
            <input type="text" name="tahun_ajaran" class="form-control" required maxlength="9" placeholder="2026/2027" value="<?= $v('tahun_ajaran') ?>"></div>
        <div class="col-md-5"><label class="form-label">Wali Kelas</label>
            <select name="id_wali" class="form-select"><option value="">- Belum ada -</option>
                <?= opsi($guru, 'id_guru', 'nama_guru', $edit['id_wali'] ?? '') ?></select></div>
        <div class="col-12"><button class="btn btn-primary">Simpan</button> <a href="kelas.php" class="btn btn-secondary">Batal</a></div>
    </form>
</div></div>
<?php endif; ?>

<div class="card"><div class="card-body">
    <form method="get" class="row g-2 mb-3">
        <div class="col-md-5"><input type="text" name="q" class="form-control" placeholder="Cari nama kelas..." value="<?= e($q) ?>"></div>
        <div class="col-md-7">
            <button class="btn btn-outline-primary">Cari</button>
            <a href="kelas.php" class="btn btn-outline-secondary">Reset</a>
            <a href="kelas.php?tambah=1" class="btn btn-success float-end">+ Tambah Kelas</a></div>
    </form>
    <div class="table-responsive">
    <table class="table table-striped table-hover align-middle">
        <thead><tr><th>No</th><th>Nama Kelas</th><th>Tahun Ajaran</th><th>Wali Kelas</th><th>Jml Siswa</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($data as $i => $r): ?>
            <tr><td><?= $i + 1 ?></td><td><?= e($r['nama_kelas']) ?></td><td><?= e($r['tahun_ajaran']) ?></td>
                <td><?= e($r['wali_kelas'] ?? '-') ?></td><td><?= $r['jumlah_siswa'] ?></td>
                <td class="text-end text-nowrap">
                    <a href="kelas.php?edit=<?= $r['id_kelas'] ?>" class="btn btn-sm btn-warning">Edit</a>
                    <form method="post" class="d-inline" onsubmit="return confirm('Hapus kelas ini?')">
                        <input type="hidden" name="hapus" value="<?= $r['id_kelas'] ?>">
                        <button class="btn btn-sm btn-danger">Hapus</button></form></td></tr>
        <?php endforeach; ?>
        <?php if (!$data): ?><tr><td colspan="6" class="text-center text-muted">Data tidak ditemukan.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div></div>
<?php include 'includes/footer.php'; ?>
