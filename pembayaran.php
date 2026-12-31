<?php
require_once 'koneksi.php';
$pesan = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['hapus'])) {
            $s = $koneksi->prepare("DELETE FROM tbl_pembayaran_015 WHERE id_pembayaran=?");
            $s->execute([$_POST['hapus']]);
        } else {
            $ubah = $_POST['mode'] === 'ubah';
            $s = $koneksi->prepare("SELECT
                (SELECT COALESCE(SUM(jumlah*tarif),0) FROM tbl_detail_pesanan_015 WHERE id_pesanan=?) -
                (SELECT COALESCE(SUM(jumlah_bayar),0) FROM tbl_pembayaran_015 WHERE id_pesanan=? AND id_pembayaran<>?) AS sisa");
            $s->execute([$_POST['id_pesanan'], $_POST['id_pesanan'], $ubah ? $_POST['id'] : '']);
            $sisa = $s->get_result()->fetch_assoc()['sisa'];
            if ($_POST['jumlah'] <= 0 || $_POST['jumlah'] > $sisa) {
                $pesan = 'Jumlah bayar melebihi sisa tagihan atau tidak valid. Sisa: Rp ' . number_format($sisa, 0, ',', '.');
            } else {
                $sql = $ubah
                    ? "UPDATE tbl_pembayaran_015 SET id_pesanan=?, tanggal_bayar=?, metode_bayar=?, jumlah_bayar=? WHERE id_pembayaran=?"
                    : "INSERT INTO tbl_pembayaran_015 (id_pesanan,tanggal_bayar,metode_bayar,jumlah_bayar,id_pembayaran) VALUES (?,?,?,?,?)";
                $s = $koneksi->prepare($sql);
                $s->execute([$_POST['id_pesanan'], $_POST['tanggal'], $_POST['metode'], $_POST['jumlah'], $_POST['id']]);
            }
        }
        if (!$pesan) { header('Location: pembayaran.php'); exit; }
    } catch (mysqli_sql_exception $x) {
        $pesan = 'Gagal: ID sudah dipakai atau data tidak valid.';
    }
}
$s = $koneksi->prepare("SELECT * FROM tbl_pembayaran_015 WHERE id_pembayaran=?");
$s->execute([$_GET['edit'] ?? '']);
$r = $s->get_result()->fetch_assoc();
$tagihan = $koneksi->query("SELECT p.id_pesanan,
    (SELECT COALESCE(SUM(jumlah*tarif),0) FROM tbl_detail_pesanan_015 d WHERE d.id_pesanan=p.id_pesanan) AS total,
    (SELECT COALESCE(SUM(jumlah_bayar),0) FROM tbl_pembayaran_015 b WHERE b.id_pesanan=p.id_pesanan) AS bayar
    FROM tbl_pesanan_015 p ORDER BY p.id_pesanan")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Data Pembayaran</title><link rel="stylesheet" href="style.css"></head>
<body>
<header><div class="header-container">
    <a href="index.php" class="logo">BORDIR KREATIF.</a>
    <nav><ul>
        <li><a href="index.php">Home</a></li><li><a href="kategori.php">Data Kategori</a></li>
        <li><a href="layanan.php">Data Layanan</a></li><li><a href="pelanggan.php">Data Pelanggan</a></li>
        <li><a href="pesanan.php">Data Pesanan</a></li><li><a href="detail_pesanan.php">Detail Pesanan</a></li>
        <li><a href="pembayaran.php" class="active">Data Pembayaran</a></li>
    </ul></nav>
</div></header>
<main>
<h1>Data Pembayaran</h1>
<?php if ($pesan): ?><p class="alert error"><?= $pesan ?></p><?php endif; ?>
<form method="post" class="entry">
    <input type="hidden" name="mode" value="<?= $r ? 'ubah' : 'tambah' ?>">
    <label>ID Pembayaran</label>
    <input name="id" maxlength="5" required value="<?= htmlspecialchars($r['id_pembayaran'] ?? '') ?>" <?= $r ? 'readonly' : '' ?>>
    <label>ID Pesanan</label>
    <select name="id_pesanan" required>
    <?php foreach ($tagihan as $t): ?>
        <option <?= ($r['id_pesanan'] ?? '') === $t['id_pesanan'] ? 'selected' : '' ?>><?= htmlspecialchars($t['id_pesanan']) ?></option>
    <?php endforeach; ?>
    </select>
    <label>Tanggal Bayar</label>
    <input type="date" name="tanggal" required value="<?= $r['tanggal_bayar'] ?? date('Y-m-d') ?>">
    <label>Metode</label>
    <select name="metode">
    <?php foreach (['Tunai','Transfer','QRIS'] as $m): ?>
        <option <?= ($r['metode_bayar'] ?? '') === $m ? 'selected' : '' ?>><?= $m ?></option>
    <?php endforeach; ?>
    </select>
    <label>Jumlah Bayar</label>
    <input type="number" name="jumlah" min="1" required value="<?= $r['jumlah_bayar'] ?? '' ?>">
    <button>Simpan</button>
</form>
<div class="tabel"><table>
<tr><th>Pesanan</th><th>Total</th><th>Dibayar</th><th>Sisa</th><th>Status</th></tr>
<?php foreach ($tagihan as $t): $sisa = $t['total'] - $t['bayar']; ?>
<tr>
    <td><?= htmlspecialchars($t['id_pesanan']) ?></td>
    <td>Rp <?= number_format($t['total'], 0, ',', '.') ?></td>
    <td>Rp <?= number_format($t['bayar'], 0, ',', '.') ?></td>
    <td>Rp <?= number_format($sisa, 0, ',', '.') ?></td>
    <td><?= $t['total'] > 0 && $sisa <= 0 ? 'Lunas' : 'Belum lunas' ?></td>
</tr>
<?php endforeach; ?>
</table></div>
<div class="tabel"><table>
<tr><th>ID</th><th>Pesanan</th><th>Tanggal</th><th>Metode</th><th>Jumlah</th><th>Aksi</th></tr>
<?php foreach ($koneksi->query("SELECT * FROM tbl_pembayaran_015 ORDER BY id_pembayaran") as $d): ?>
<tr>
    <td><?= htmlspecialchars($d['id_pembayaran']) ?></td>
    <td><?= htmlspecialchars($d['id_pesanan']) ?></td>
    <td><?= $d['tanggal_bayar'] ?></td>
    <td><?= $d['metode_bayar'] ?></td>
    <td>Rp <?= number_format($d['jumlah_bayar'], 0, ',', '.') ?></td>
    <td><a class="btn" href="?edit=<?= urlencode($d['id_pembayaran']) ?>">Ubah</a>
        <form method="post" style="display:inline" onsubmit="return confirm('Hapus?')">
        <button class="hapus" name="hapus" value="<?= htmlspecialchars($d['id_pembayaran']) ?>">Hapus</button></form></td>
</tr>
<?php endforeach; ?>
</table></div>
</main>
</body>
</html>