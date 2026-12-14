<?php
require 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['hapus'])) {
            run($conn, "DELETE FROM jadwal WHERE id_jadwal=?", 'i', [(int)$_POST['hapus']]);
            flash('Data jadwal berhasil dihapus.');
        } elseif ($_POST['jam_selesai'] <= $_POST['jam_mulai']) {
            flash('Jam selesai harus lebih besar dari jam mulai.', 'danger');
        } else {
            $p = [(int)$_POST['id_kelas'], (int)$_POST['id_mapel'], (int)$_POST['id_guru'],
                  $_POST['hari'], $_POST['jam_mulai'], $_POST['jam_selesai']];
            if ($_POST['id_jadwal'] !== '') {
                $p[] = (int)$_POST['id_jadwal'];
                run($conn, "UPDATE jadwal SET id_kelas=?, id_mapel=?, id_guru=?, hari=?, jam_mulai=?, jam_selesai=? WHERE id_jadwal=?", 'iiisssi', $p);
                flash('Data jadwal berhasil diperbarui.');
            } else {
                run($conn, "INSERT INTO jadwal (id_kelas, id_mapel, id_guru, hari, jam_mulai, jam_selesai) VALUES (?,?,?,?,?,?)", 'iiisss', $p);
                flash('Data jadwal berhasil ditambahkan.');
            }
        }
    } catch (mysqli_sql_exception $ex) { flash(pesan_error($ex), 'danger'); }
    kembali('jadwal.php');
}

$f_kelas = (int)($_GET['kelas'] ?? 0);
$f_hari  = $_GET['hari'] ?? '';
$kelas   = run($conn, "SELECT id_kelas, nama_kelas FROM kelas ORDER BY nama_kelas");
$mapel   = run($conn, "SELECT id_mapel, nama_mapel FROM mapel ORDER BY nama_mapel");
$guru    = run($conn, "SELECT id_guru, nama_guru FROM guru ORDER BY nama_guru");
$edit    = isset($_GET['edit']) ? one($conn, "SELECT * FROM jadwal WHERE id_jadwal=?", 'i', [(int)$_GET['edit']]) : null;
$form    = isset($_GET['tambah']) || $edit;
$v       = fn($k) => e($edit[$k] ?? '');

$data = run($conn,
    "SELECT j.*, k.nama_kelas, m.nama_mapel, g.nama_guru
     FROM jadwal j
     JOIN kelas k ON k.id_kelas = j.id_kelas
     JOIN mapel m ON m.id_mapel = j.id_mapel
     JOIN guru  g ON g.id_guru  = j.id_guru
     WHERE (? = 0 OR j.id_kelas = ?) AND (? = '' OR j.hari = ?)
     ORDER BY FIELD(j.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), j.jam_mulai, k.nama_kelas",
    'iiss', [$f_kelas, $f_kelas, $f_hari, $f_hari]);

$judul = 'Jadwal Pelajaran'; $halaman = 'jadwal.php';
include 'includes/header.php';
?>
<?php if ($form): ?>
<div class="card mb-4"><div class="card-body">
    <h5><?= $edit ? 'Edit' : 'Tambah' ?> Jadwal</h5>
    <form method="post" class="row g-3">
        <input type="hidden" name="id_jadwal" value="<?= $v('id_jadwal') ?>">
        <div class="col-md-3"><label class="form-label">Kelas</label>
            <select name="id_kelas" class="form-select" required><option value="">- Pilih -</option>
                <?= opsi($kelas, 'id_kelas', 'nama_kelas', $edit['id_kelas'] ?? '') ?></select></div>
        <div class="col-md-5"><label class="form-label">Mata Pelajaran</label>
            <select name="id_mapel" class="form-select" required><option value="">- Pilih -</option>
                <?= opsi($mapel, 'id_mapel', 'nama_mapel', $edit['id_mapel'] ?? '') ?></select></div>
        <div class="col-md-4"><label class="form-label">Guru Pengajar</label>
            <select name="id_guru" class="form-select" required><option value="">- Pilih -</option>
                <?= opsi($guru, 'id_guru', 'nama_guru', $edit['id_guru'] ?? '') ?></select></div>
        <div class="col-md-3"><label class="form-label">Hari</label>
            <select name="hari" class="form-select" required>
                <?php foreach (HARI as $h): ?><option <?= ($edit['hari'] ?? '') === $h ? 'selected' : '' ?>><?= $h ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3"><label class="form-label">Jam Mulai</label>
            <input type="time" name="jam_mulai" class="form-control" required value="<?= $edit ? jam($edit['jam_mulai']) : '' ?>"></div>
        <div class="col-md-3"><label class="form-label">Jam Selesai</label>
            <input type="time" name="jam_selesai" class="form-control" required value="<?= $edit ? jam($edit['jam_selesai']) : '' ?>"></div>
        <div class="col-12"><button class="btn btn-primary">Simpan</button> <a href="jadwal.php" class="btn btn-secondary">Batal</a></div>
    </form>
</div></div>
<?php endif; ?>

<div class="card"><div class="card-body">
    <form method="get" class="row g-2 mb-3">
        <div class="col-md-3"><select name="kelas" class="form-select"><option value="0">Semua Kelas</option>
            <?= opsi($kelas, 'id_kelas', 'nama_kelas', $f_kelas) ?></select></div>
        <div class="col-md-3"><select name="hari" class="form-select"><option value="">Semua Hari</option>
            <?php foreach (HARI as $h): ?><option <?= $f_hari === $h ? 'selected' : '' ?>><?= $h ?></option><?php endforeach; ?></select></div>
        <div class="col-md-6">
            <button class="btn btn-outline-primary">Filter</button>
            <a href="jadwal.php" class="btn btn-outline-secondary">Reset</a>
            <a href="jadwal.php?tambah=1" class="btn btn-success float-end">+ Tambah Jadwal</a></div>
    </form>
    <div class="table-responsive">
    <table class="table table-striped table-hover align-middle">
        <thead><tr><th>No</th><th>Hari</th><th>Jam</th><th>Kelas</th><th>Mata Pelajaran</th><th>Guru</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($data as $i => $r): ?>
            <tr><td><?= $i + 1 ?></td><td><?= e($r['hari']) ?></td><td><?= jam($r['jam_mulai']) ?> - <?= jam($r['jam_selesai']) ?></td>
                <td><?= e($r['nama_kelas']) ?></td><td><?= e($r['nama_mapel']) ?></td><td><?= e($r['nama_guru']) ?></td>
                <td class="text-end text-nowrap">
                    <a href="presensi_input.php?id_jadwal=<?= $r['id_jadwal'] ?>" class="btn btn-sm btn-primary">Presensi</a>
                    <a href="jadwal.php?edit=<?= $r['id_jadwal'] ?>" class="btn btn-sm btn-warning">Edit</a>
                    <form method="post" class="d-inline" onsubmit="return confirm('Hapus jadwal ini? Data presensinya ikut terhapus.')">
                        <input type="hidden" name="hapus" value="<?= $r['id_jadwal'] ?>">
                        <button class="btn btn-sm btn-danger">Hapus</button></form></td></tr>
        <?php endforeach; ?>
        <?php if (!$data): ?><tr><td colspan="7" class="text-center text-muted">Data tidak ditemukan.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div></div>
<?php include 'includes/footer.php'; ?>
