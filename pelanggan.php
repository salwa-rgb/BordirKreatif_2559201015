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
$form = ['id_pelanggan' => '', 'nama_pelanggan' => '', 'alamat' => '', 'no_hp' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Permintaan tidak valid.");
    }
    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'delete') {
            $id = trim($_POST['id_pelanggan'] ?? '');
            $stmt = $koneksi->prepare("DELETE FROM tbl_pelanggan_015 WHERE id_pelanggan = ?");
            $stmt->bind_param("s", $id);
            $stmt->execute();
            $stmt->close();
            header("Location: pelanggan.php?success=3");
            exit();
        }

        if ($aksi === 'create' || $aksi === 'update') {
            $mode = $aksi;
            foreach ($form as $k => $v) {
                $form[$k] = trim($_POST[$k] ?? '');
            }

            if (in_array('', $form, true)) {
                $message = "Semua field wajib diisi!";
            } elseif (strlen($form['id_pelanggan']) > 5) {
                $message = "Panjang ID melebihi batas kolom!";
            } elseif (strlen($form['nama_pelanggan']) > 100) {
                $message = "Nama pelanggan terlalu panjang!";
            } elseif (!preg_match('/^\d{10,15}$/', $form['no_hp'])) {
                $message = "No HP harus berupa 10 sampai 15 angka!";
            } else {
                if ($aksi === 'create') {
                    $stmt = $koneksi->prepare(
                        "INSERT INTO tbl_pelanggan_015 (id_pelanggan, nama_pelanggan, alamat, no_hp) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("ssss", $form['id_pelanggan'], $form['nama_pelanggan'], $form['alamat'], $form['no_hp']);
                    $kode = 1;
                } else {
                    $stmt = $koneksi->prepare(
                        "UPDATE tbl_pelanggan_015 SET nama_pelanggan = ?, alamat = ?, no_hp = ? WHERE id_pelanggan = ?");
                    $stmt->bind_param("ssss", $form['nama_pelanggan'], $form['alamat'], $form['no_hp'], $form['id_pelanggan']);
                    $kode = 2;
                }
                $stmt->execute();
                $stmt->close();
                header("Location: pelanggan.php?success=$kode");
                exit();
            }
        }
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1451) {
            $message = "Data tidak dapat dihapus karena digunakan pada tabel lain.";
        } elseif ($e->getCode() == 1062) {
            $message = "ID Pelanggan sudah terdaftar!";
        } else {
            error_log($e->getMessage());
            $message = "Operasi database gagal. Periksa koneksi dan struktur tabel.";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
    $id = trim($_GET['edit']);
    $stmt = $koneksi->prepare("SELECT * FROM tbl_pelanggan_015 WHERE id_pelanggan = ?");
    $stmt->bind_param("s", $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($row) {
        $mode = 'update';
        $form = array_map(fn($v) => (string)$v, $row);
    } else {
        $message = "Data pelanggan tidak ditemukan!";
    }
}

$result = $koneksi->query("SELECT * FROM tbl_pelanggan_015 ORDER BY id_pelanggan ASC");
$pesan_sukses = [
    '1' => 'Data pelanggan berhasil ditambahkan!',
    '2' => 'Data pelanggan berhasil diperbarui!',
    '3' => 'Data pelanggan berhasil dihapus!',
];
$success = $_GET['success'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pelanggan - Bordir Kreatif</title>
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
                    <li><a href="pelanggan.php" class="active">Data Pelanggan</a></li>
                    <li><a href="pesanan.php">Data Pesanan</a></li>
                    <li><a href="detail_pesanan.php">Detail Pesanan</a></li>
                    <li><a href="pembayaran.php">Data Pembayaran</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <h1>Data Pelanggan</h1>

        <?php if ($message !== ''): ?>
            <div class="alert error"><?= aman($message); ?></div>
        <?php endif; ?>
        <?php if (isset($pesan_sukses[$success])): ?>
            <div class="alert success"><?= aman($pesan_sukses[$success]); ?></div>
        <?php endif; ?>

        <form method="POST" action="pelanggan.php" class="entry">
            <h2><?= $mode === 'update' ? "Edit Data Pelanggan" : "Tambah Data Pelanggan"; ?></h2>
            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']); ?>">
            <input type="hidden" name="aksi" value="<?= $mode; ?>">

            <label>ID Pelanggan:</label>
            <input type="text" name="id_pelanggan" maxlength="5" placeholder="Contoh: PEL03"
                   value="<?= aman($form['id_pelanggan']); ?>" <?= $mode === 'update' ? 'readonly' : ''; ?> required>

            <label>Nama Pelanggan:</label>
            <input type="text" name="nama_pelanggan" maxlength="100" value="<?= aman($form['nama_pelanggan']); ?>" required>

            <label>Alamat:</label>
            <textarea name="alamat" required><?= aman($form['alamat']); ?></textarea>

            <label>No HP:</label>
            <input type="text" name="no_hp" maxlength="15" placeholder="Contoh: 081234567890"
                   value="<?= aman($form['no_hp']); ?>" required>

            <button type="submit"><?= $mode === 'update' ? 'Update' : 'Tambah'; ?></button>
            <?php if ($mode === 'update'): ?>
                <a href="pelanggan.php" class="btn">Batal</a>
            <?php endif; ?>
        </form>

        <div class="tabel">
            <h2>Daftar Pelanggan</h2>
            <table>
                <thead>
                    <tr><th>ID</th><th>Nama</th><th>Alamat</th><th>No HP</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= aman($row['id_pelanggan']); ?></td>
                            <td><?= aman($row['nama_pelanggan']); ?></td>
                            <td><?= aman($row['alamat']); ?></td>
                            <td><?= aman($row['no_hp']); ?></td>
                            <td>
                                <a href="pelanggan.php?edit=<?= urlencode($row['id_pelanggan']); ?>" class="btn">Edit</a>
                                <form method="POST" action="pelanggan.php" style="display:inline"
                                      onsubmit="return confirm('Yakin ingin menghapus data pelanggan ini?');">
                                    <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']); ?>">
                                    <input type="hidden" name="aksi" value="delete">
                                    <input type="hidden" name="id_pelanggan" value="<?= aman($row['id_pelanggan']); ?>">
                                    <button type="submit" class="hapus">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5">Belum ada data pelanggan.</td></tr>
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