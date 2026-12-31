<?php
require_once 'koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$koneksi->set_charset('utf8mb4');
$db = $koneksi;
$pesan = '';

function q($sql, $p = []) {
    global $db;
    $s = $db->prepare($sql);
    $s->execute($p ?: null);
    return $s->get_result();
}
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function rp($v) { return 'Rp ' . number_format((float)$v, 0, ',', '.'); }
function tombol($id) {
    return '<a class="btn" href="?edit=' . urlencode($id) . '">Ubah</a>
        <form method="post" style="display:inline" onsubmit="return confirm(\'Hapus?\')">
        <button class="hapus" name="hapus" value="' . e($id) . '">Hapus</button></form>';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $db->begin_transaction();
        $kode = $_POST['hapus'] ?? $_POST['id'];
        $lama = q("SELECT * FROM tbl_detail_pesanan_015 WHERE id_detail=?", [$kode])->fetch_assoc();
        $pesanan = $_POST['id_pesanan'] ?? $lama['id_pesanan'];

        if (isset($_POST['hapus'])) {
            q("DELETE FROM tbl_detail_pesanan_015 WHERE id_detail=?", [$kode]);
        } else {
            if ($_POST['jumlah'] <= 0) throw new Exception('Jumlah harus lebih dari nol.');
            $l = q("SELECT tarif FROM tbl_layanan_015 WHERE id_layanan=?", [$_POST['id_layanan']])->fetch_assoc();
            $ubah = $_POST['mode'] === 'ubah';
            // tarif lama dipertahankan jika layanannya tidak diganti
            $tarif = ($ubah && $lama && $lama['id_layanan'] === $_POST['id_layanan']) ? $lama['tarif'] : $l['tarif'];
            $d = [$pesanan, $_POST['id_layanan'], $_POST['keterangan'], $_POST['jumlah'], $tarif, $kode];
            if ($ubah)
                q("UPDATE tbl_detail_pesanan_015 SET id_pesanan=?, id_layanan=?, keterangan_desain=?, jumlah=?, tarif=? WHERE id_detail=?", $d);
            else
                q("INSERT INTO tbl_detail_pesanan_015 (id_pesanan,id_layanan,keterangan_desain,jumlah,tarif,id_detail) VALUES (?,?,?,?,?,?)", $d);
        }
        // total tagihan tidak boleh kurang dari yang sudah dibayar
        foreach ([$pesanan, $lama['id_pesanan'] ?? $pesanan] as $p) {
            $s = q("SELECT
              (SELECT COALESCE(SUM(jumlah*tarif),0) FROM tbl_detail_pesanan_015 WHERE id_pesanan=?) -
              (SELECT COALESCE(SUM(jumlah_bayar),0) FROM tbl_pembayaran_015 WHERE id_pesanan=?) AS sisa", [$p, $p])->fetch_assoc();
            if ($s['sisa'] < 0) throw new Exception('Total tagihan jadi lebih kecil dari yang sudah dibayar.');
        }
        $db->commit();
        header('Location: detail_pesanan.php'); exit;
    } catch (mysqli_sql_exception $x) {
        $db->rollback();
        $pesan = 'Gagal: ID sudah dipakai atau data tidak valid.';
    } catch (Exception $x) {
        $db->rollback();
        $pesan = $x->getMessage();
    }
}

$r = q("SELECT * FROM tbl_detail_pesanan_015 WHERE id_detail=?", [$_GET['edit'] ?? ''])->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Detail Pesanan - Bordir Kreatif</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <div class="header-container">
            <a href="index.php" class="logo">BORDIR KREATIF.</a>
            <nav>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="kategori.php">Data Kategori</a></li>
                    <li><a href="layanan.php">Data Layanan</a></li>
                    <li><a href="pelanggan.php">Data Pelanggan</a></li>
                    <li><a href="pesanan.php">Data Pesanan</a></li>
                    <li><a href="detail_pesanan.php" class="active">Data Detail Pesanan</a></li>
                    <li><a href="pembayaran.php">Data Pembayaran</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <h1>Data Detail Pesanan</h1>
        <?php if ($pesan): ?>
            <div class="alert error"><?= e($pesan) ?></div>
        <?php endif; ?>

        <form method="post" class="entry">
            <h2><?= $r ? 'Edit Data Detail Pesanan' : 'Tambah Data Detail Pesanan' ?></h2>
            <input type="hidden" name="mode" value="<?= $r ? 'ubah' : 'tambah' ?>">

            <label>ID Detail</label>
            <input name="id" maxlength="5" placeholder="DE04" required value="<?= e($r['id_detail'] ?? '') ?>" <?= $r ? 'readonly' : '' ?>>

            <label>Pesanan</label>
            <select name="id_pesanan" required>
                <?php foreach (q("SELECT * FROM tbl_pesanan_015") as $p): ?>
                    <option <?= ($r['id_pesanan'] ?? '') === $p['id_pesanan'] ? 'selected' : '' ?>><?= e($p['id_pesanan']) ?></option>
                <?php endforeach ?>
            </select>

            <label>Layanan</label>
            <select name="id_layanan" required>
                <?php foreach (q("SELECT * FROM tbl_layanan_015") as $l): ?>
                    <option value="<?= e($l['id_layanan']) ?>" <?= ($r['id_layanan'] ?? '') === $l['id_layanan'] ? 'selected' : '' ?>><?= e($l['nama_layanan']) ?></option>
                <?php endforeach ?>
            </select>

            <label>Keterangan Desain</label>
            <textarea name="keterangan" required><?= e($r['keterangan_desain'] ?? '') ?></textarea>

            <label>Jumlah</label>
            <input type="number" name="jumlah" min="1" required value="<?= e($r['jumlah'] ?? '') ?>">

            <button type="submit"><?= $r ? 'Update' : 'Tambah' ?></button>
            <?php if ($r): ?>
                <a href="detail_pesanan.php" class="btn">Batal</a>
            <?php endif; ?>
        </form>

        <div class="tabel">
            <h2>Daftar Detail Pesanan</h2>
            <table>
                <tr><th>ID</th><th>Pesanan</th><th>Layanan</th><th>Desain</th><th>Jumlah</th><th>Tarif</th><th>Subtotal</th><th>Aksi</th></tr>
                <?php foreach (q("SELECT d.*, l.nama_layanan FROM tbl_detail_pesanan_015 d JOIN tbl_layanan_015 l USING(id_layanan) ORDER BY id_detail") as $d): ?>
                    <tr>
                        <td><?= e($d['id_detail']) ?></td>
                        <td><?= e($d['id_pesanan']) ?></td>
                        <td><?= e($d['nama_layanan']) ?></td>
                        <td><?= e($d['keterangan_desain']) ?></td>
                        <td><?= e($d['jumlah']) ?></td>
                        <td><?= rp($d['tarif']) ?></td>
                        <td><?= rp($d['jumlah'] * $d['tarif']) ?></td>
                        <td><?= tombol($d['id_detail']) ?></td>
                    </tr>
                <?php endforeach ?>
            </table>
        </div>
    </main>

    <footer>
        <p>&copy; 2026 Bordir Kreatif. All rights reserved.</p>
        <p>Contact: <a href="mailto:2559201015@umko.ac.id">2559201015@umko.ac.id</a></p>
    </footer>
</body>
</html>