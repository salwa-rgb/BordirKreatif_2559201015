<?php
session_start();
require_once 'koneksi.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$koneksi->set_charset("utf8mb4");

function aman($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$mode = "create";
$form = ['id_layanan' => '', 'id_kategori' => '', 'nama_layanan' => '', 'tarif' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Permintaan tidak valid.");
    }
    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'delete') {
            $id = trim($_POST['id_layanan'] ?? '');
            $stmt = $koneksi->prepare("DELETE FROM tbl_layanan_015 WHERE id_layanan = ?");
            $stmt->bind_param("s", $id);
            $stmt->execute();
            $stmt->close();
            header("Location: layanan.php?success=3");
            exit();
        }

        if ($aksi === 'create' || $aksi === 'update') {
            $mode = $aksi;
            foreach ($form as $k => $v) {
                $form[$k] = trim($_POST[$k] ?? '');
            }

            if (in_array('', $form, true)) {
                $message = "Semua field wajib diisi!";
            } elseif (strlen($form['id_layanan']) > 5) {
                $message = "Panjang ID melebihi batas kolom!";
            } elseif (!preg_match('/^[1-9]\d{0,8}$/', $form['tarif'])) {
                $message = "Tarif harus berupa angka lebih dari nol!";
            } else {
                if ($aksi === 'create') {
                    $stmt = $koneksi->prepare(
                        "INSERT INTO tbl_layanan_015 (id_layanan, id_kategori, nama_layanan, tarif) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("sssi", $form['id_layanan'], $form['id_kategori'], $form['nama_layanan'], $form['tarif']);
                    $kode = 1;
                } else {
                    $stmt = $koneksi->prepare(
                        "UPDATE tbl_layanan_015 SET id_kategori = ?, nama_layanan = ?, tarif = ? WHERE id_layanan = ?");
                    $stmt->bind_param("ssis", $form['id_kategori'], $form['nama_layanan'], $form['tarif'], $form['id_layanan']);
                    $kode = 2;
                }
                $stmt->execute();
                $stmt->close();
                header("Location: layanan.php?success=$kode");
                exit();
            }
        }
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1451) {
            $message = "Data tidak dapat dihapus karena digunakan pada tabel lain.";
        } elseif ($e->getCode() == 1062) {
            $message = "ID Layanan sudah terdaftar!";
        } else {
            error_log($e->getMessage());
            $message = "Operasi database gagal. Periksa koneksi dan struktur tabel.";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
    $id = trim($_GET['edit']);
    $stmt = $koneksi->prepare("SELECT * FROM tbl_layanan_015 WHERE id_layanan = ?");
    $stmt->bind_param("s", $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($row) {
        $mode = 'update';
        $form = array_map(fn($v) => (string)$v, $row);
    } else {
        $message = "Data layanan tidak ditemukan!";
    }
}

$kategori = $koneksi->query("SELECT * FROM tbl_kategori_015 ORDER BY id_kategori");
$result = $koneksi->query(
    "SELECT l.*, k.nama_kategori FROM tbl_layanan_015 l
     JOIN tbl_kategori_015 k ON k.id_kategori = l.id_kategori
     ORDER BY l.id_layanan ASC");
$pesan_sukses = [
    '1' => 'Data layanan berhasil ditambahkan!',
    '2' => 'Data layanan berhasil diperbarui!',
    '3' => 'Data layanan berhasil dihapus!',
];
$success = $_GET['success'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Layanan - Bordir Kreatif</title>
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
                    <li><a href="layanan.php" class="active">Data Layanan</a></li>
                    <li><a href="pelanggan.php">Data Pelanggan</a></li>
                    <li><a href="pesanan.php">Data Pesanan</a></li>
                    <li><a href="detail_pesanan.php">Detail Pesanan</a></li>
                    <li><a href="pembayaran.php">Data Pembayaran</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <h1>Data Layanan</h1>

        <?php if ($message !== ''): ?>
            <div class="alert error"><?= aman($message); ?></div>
        <?php endif; ?>
        <?php if (isset($pesan_sukses[$success])): ?>
            <div class="alert success"><?= aman($pesan_sukses[$success]); ?></div>
        <?php endif; ?>

        <form method="POST" action="layanan.php" class="entry">
            <h2><?= $mode === 'update' ? "Edit Data Layanan" : "Tambah Data Layanan"; ?></h2>
            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']); ?>">
            <input type="hidden" name="aksi" value="<?= $mode; ?>">

            <label>ID Layanan:</label>
            <input type="text" name="id_layanan" maxlength="5" placeholder="Contoh: LAY07"
                   value="<?= aman($form['id_layanan']); ?>" <?= $mode === 'update' ? 'readonly' : ''; ?> required>

            <label>Kategori:</label>
            <select name="id_kategori" required>
                <option value="">-- Pilih Kategori --</option>
                <?php while ($k = $kategori->fetch_assoc()): ?>
                    <option value="<?= aman($k['id_kategori']); ?>" <?= $form['id_kategori'] === $k['id_kategori'] ? 'selected' : ''; ?>><?= aman($k['nama_kategori']); ?></option>
                <?php endwhile; ?>
            </select>

            <label>Nama Layanan:</label>
            <input type="text" name="nama_layanan" maxlength="100" value="<?= aman($form['nama_layanan']); ?>" required>

            <label>Tarif (Rp):</label>
            <input type="number" name="tarif" min="1" value="<?= aman($form['tarif']); ?>" required>

            <button type="submit"><?= $mode === 'update' ? 'Update' : 'Tambah'; ?></button>
            <?php if ($mode === 'update'): ?>
                <a href="layanan.php" class="btn">Batal</a>
            <?php endif; ?>
        </form>

        <div class="tabel">
            <h2>Daftar Layanan</h2>
            <table>
                <thead>
                    <tr><th>ID</th><th>Kategori</th><th>Nama Layanan</th><th>Tarif</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= aman($row['id_layanan']); ?></td>
                            <td><?= aman($row['nama_kategori']); ?></td>
                            <td><?= aman($row['nama_layanan']); ?></td>
                            <td>Rp <?= number_format((float)$row['tarif'], 0, ',', '.'); ?></td>
                            <td>
                                <a href="layanan.php?edit=<?= urlencode($row['id_layanan']); ?>" class="btn">Edit</a>
                                <form method="POST" action="layanan.php" style="display:inline"
                                      onsubmit="return confirm('Yakin ingin menghapus data layanan ini?');">
                                    <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']); ?>">
                                    <input type="hidden" name="aksi" value="delete">
                                    <input type="hidden" name="id_layanan" value="<?= aman($row['id_layanan']); ?>">
                                    <button type="submit" class="hapus">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5">Belum ada data layanan.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <footer>
        <p>&copy; 2026 Bordir Kreatif. All rights reserved.</p>
        <p>Contact: <a href="mailto:2559201015@umko.ac.id">2559201015@umko.ac.id</a></p>
    </footer>
</body>
</html>