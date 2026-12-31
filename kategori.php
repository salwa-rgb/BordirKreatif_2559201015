<?php
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once 'koneksi.php';
$koneksi->set_charset('utf8mb4');

function aman($v)
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function cari($db, $id)
{
    $s = $db->prepare('SELECT * FROM tbl_kategori_015 WHERE id_kategori=?');
    $s->bind_param('s', $id);
    $s->execute();
    $r = $s->get_result()->fetch_assoc();
    $s->close();
    return $r;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$edit = false;
$input = ['id_kategori' => '', 'nama_kategori' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('Permintaan tidak valid.');
    }

    $aksi = $_POST['aksi'] ?? '';
    $id = trim((string)($_POST['id_kategori'] ?? ''));
    $nama = trim((string)($_POST['nama_kategori'] ?? ''));

    try {
        if (!in_array($aksi, ['create', 'update', 'delete'], true) || $id === '' || strlen($id) > 5) {
            throw new RuntimeException('ID atau aksi tidak valid.');
        }
        $edit = $aksi === 'update';

        if ($aksi !== 'create' && !cari($koneksi, $id)) {
            throw new RuntimeException('Kategori tidak ditemukan.');
        }

        if ($aksi === 'delete') {
            $s = $koneksi->prepare('DELETE FROM tbl_kategori_015 WHERE id_kategori=?');
            $s->bind_param('s', $id);
        } else {
            $input = ['id_kategori' => $id, 'nama_kategori' => $nama];
            if ($nama === '' || strlen($nama) > 50) {
                throw new RuntimeException('Nama kategori wajib diisi, maksimal 50 karakter.');
            }

            if ($aksi === 'create') {
                $s = $koneksi->prepare('INSERT INTO tbl_kategori_015 (id_kategori, nama_kategori) VALUES (?, ?)');
                $s->bind_param('ss', $id, $nama);
            } else {
                $s = $koneksi->prepare('UPDATE tbl_kategori_015 SET nama_kategori=? WHERE id_kategori=?');
                $s->bind_param('ss', $nama, $id);
            }
        }

        $s->execute();
        $s->close();
        header('Location: kategori.php?success=' . ($aksi === 'delete' ? '3' : ($edit ? '2' : '1')));
        exit;
    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
        $pesan_db = [
            1062 => 'ID kategori sudah terdaftar!',
            1451 => 'Kategori tidak dapat dihapus karena masih dipakai layanan.',
        ];
        $message = $pesan_db[$e->getCode()] ?? 'Operasi database gagal. Periksa struktur tabel.';
    } catch (RuntimeException $e) {
        $message = $e->getMessage();
    }
}

if (isset($_GET['edit']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $data = cari($koneksi, (string)$_GET['edit']);
    if ($data) {
        $input = $data;
        $edit = true;
    } else {
        $message = 'Data kategori tidak ditemukan.';
    }
}

$kategori = $koneksi->query(
    'SELECT k.id_kategori, k.nama_kategori,
            COUNT(l.id_layanan) AS jumlah_layanan,
            GROUP_CONCAT(l.nama_layanan ORDER BY l.id_layanan SEPARATOR ", ") AS daftar_layanan
     FROM tbl_kategori_015 k
     LEFT JOIN tbl_layanan_015 l ON l.id_kategori = k.id_kategori
     GROUP BY k.id_kategori, k.nama_kategori
     ORDER BY k.id_kategori'
)->fetch_all(MYSQLI_ASSOC);

$pesan_sukses = [
    '1' => 'Kategori berhasil ditambahkan!',
    '2' => 'Kategori berhasil diperbarui!',
    '3' => 'Kategori berhasil dihapus!',
];
$success = (string)($_GET['success'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Kategori - Bordir Kreatif</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
        <header>
        <div class="header-container">
            <a href="index.php" class="logo">BORDIR KREATIF.</a>
            <nav>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="kategori.php" class="active">Data Kategori</a></li>
                    <li><a href="layanan.php">Data Layanan</a></li>
                    <li><a href="pelanggan.php">Data Pelanggan</a></li>
                    <li><a href="pesanan.php">Data Pesanan</a></li>
                    <li><a href="detail_pesanan.php">Detail Pesanan</a></li>
                    <li><a href="pembayaran.php">Data Pembayaran</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <h1>Data kategori</h1>

        <?php if ($message !== ''): ?>
            <div class="alert error"><?= aman($message); ?></div>
        <?php endif; ?>
        <?php if (isset($pesan_sukses[$success])): ?>
            <div class="alert success"><?= aman($pesan_sukses[$success]); ?></div>
        <?php endif; ?>

        <form class="entry" method="POST" action="kategori.php">
            <h2><?= $edit ? 'Edit kategori' : 'Tambah kategori'; ?></h2>
            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']); ?>">
            <input type="hidden" name="aksi" value="<?= $edit ? 'update' : 'create'; ?>">

            <label for="id_kategori">ID Kategori</label>
            <input id="id_kategori" name="id_kategori" maxlength="5" placeholder="KAT04"
                   value="<?= aman($input['id_kategori']); ?>" <?= $edit ? 'readonly' : ''; ?> required>

            <label for="nama_kategori">Nama Kategori</label>
            <input id="nama_kategori" name="nama_kategori" maxlength="50"
                   value="<?= aman($input['nama_kategori']); ?>" required>

            <button type="submit"><?= $edit ? 'Simpan perubahan' : 'Tambah kategori'; ?></button>
            <?php if ($edit): ?>
                <a class="btn hapus" href="kategori.php">Batal</a>
            <?php endif; ?>
        </form>

        <section class="tabel">
            <h2>Daftar kategori</h2>
            <table>
                <tr><th>ID</th><th>Nama Kategori</th><th>Jumlah Layanan</th><th>Layanan</th><th>Aksi</th></tr>
                <?php if (!$kategori): ?>
                    <tr><td colspan="5">Belum ada data kategori.</td></tr>
                <?php endif; ?>
                <?php foreach ($kategori as $k): ?>
                    <tr>
                        <td><?= aman($k['id_kategori']); ?></td>
                        <td><?= aman($k['nama_kategori']); ?></td>
                        <td><?= aman($k['jumlah_layanan']); ?></td>
                        <td><?= aman($k['daftar_layanan'] ?? '-'); ?></td>
                        <td>
                            <a class="btn" href="kategori.php?edit=<?= urlencode($k['id_kategori']); ?>">Edit</a>
                            <form method="POST" action="kategori.php" style="display:inline"
                                  onsubmit="return confirm('Yakin ingin menghapus kategori ini?');">
                                <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="aksi" value="delete">
                                <input type="hidden" name="id_kategori" value="<?= aman($k['id_kategori']); ?>">
                                <button type="submit" class="hapus">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </section>
    </main>

    <footer>
        <p>&copy; 2026 Bordir Kreatif. All rights reserved.</p>
        <p>
            <a href="https://www.instagram.com/salwahanning?igsh=eXQ4OGFvejlybm9q" target="_blank">Instagram</a>
            <a href="https://www.tiktok.com/@random.salwa?_r=1&_t=ZS-979Bhj3TxcC" target="_blank">Tiktok</a>
        </p>
        <p>Contact: <a href="mailto:2559201015@umko.ac.id">2559201015@umko.ac.id</a></p>
    </footer>
</body>
</html>