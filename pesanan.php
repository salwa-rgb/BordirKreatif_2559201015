<?php
session_start();
date_default_timezone_set('Asia/Jakarta');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once 'koneksi.php';
$koneksi->set_charset('utf8mb4');

function aman($v)
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function rp($v)
{
    return 'Rp ' . number_format((float)$v, 0, ',', '.');
}

function satu($db, $sql, $id)
{
    $s = $db->prepare($sql);
    $s->bind_param('s', $id);
    $s->execute();
    $r = $s->get_result()->fetch_assoc();
    $s->close();
    return $r;
}

function tanggal_valid($v)
{
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    return $d && $d->format('Y-m-d') === $v;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$edit = false;
$input = [
    'id_pesanan' => '',
    'id_pelanggan' => '',
    'tanggal_pesanan' => date('Y-m-d'),
    'tanggal_selesai' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('Permintaan tidak valid.');
    }

    $aksi = $_POST['aksi'] ?? '';
    $id = trim((string)($_POST['id_pesanan'] ?? ''));

    try {
        if (!in_array($aksi, ['create', 'update', 'delete'], true) || $id === '' || strlen($id) > 5) {
            throw new RuntimeException('ID atau aksi tidak valid.');
        }
        $edit = $aksi === 'update';

        if ($aksi !== 'create' && !satu($koneksi, 'SELECT id_pesanan FROM tbl_pesanan_015 WHERE id_pesanan=?', $id)) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }

        if ($aksi === 'delete') {
            $s = $koneksi->prepare('DELETE FROM tbl_pesanan_015 WHERE id_pesanan=?');
            $s->bind_param('s', $id);
        } else {
            foreach ($input as $key => $v) {
                $input[$key] = trim((string)($_POST[$key] ?? ''));
            }
            $pelanggan = $input['id_pelanggan'];
            $masuk = $input['tanggal_pesanan'];
            $selesai = $input['tanggal_selesai'] === '' ? null : $input['tanggal_selesai'];

            if ($pelanggan === '' || !tanggal_valid($masuk) || ($selesai !== null && !tanggal_valid($selesai))) {
                throw new RuntimeException('Lengkapi data pesanan dengan benar.');
            }
            if ($selesai !== null && $selesai < $masuk) {
                throw new RuntimeException('Tanggal selesai tidak boleh sebelum tanggal pesanan.');
            }

            if ($aksi === 'create') {
                $s = $koneksi->prepare(
                    'INSERT INTO tbl_pesanan_015 (id_pesanan, id_pelanggan, tanggal_pesanan, tanggal_selesai)
                     VALUES (?, ?, ?, ?)'
                );
                $s->bind_param('ssss', $id, $pelanggan, $masuk, $selesai);
            } else {
                $s = $koneksi->prepare(
                    'UPDATE tbl_pesanan_015
                     SET id_pelanggan=?, tanggal_pesanan=?, tanggal_selesai=?
                     WHERE id_pesanan=?'
                );
                $s->bind_param('ssss', $pelanggan, $masuk, $selesai, $id);
            }
        }

        $s->execute();
        $s->close();
        header('Location: pesanan.php?success=' . ($aksi === 'delete' ? '3' : ($edit ? '2' : '1')));
        exit;
    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
        $pesan_db = [
            1062 => 'ID pesanan sudah terdaftar!',
            1452 => 'Data pelanggan tidak valid.',
            1451 => 'Pesanan tidak dapat dihapus karena sudah punya detail atau pembayaran.',
        ];
        $message = $pesan_db[$e->getCode()] ?? 'Operasi database gagal. Periksa struktur tabel.';
    } catch (RuntimeException $e) {
        $message = $e->getMessage();
    }
}

if (isset($_GET['edit']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $data = satu($koneksi, 'SELECT * FROM tbl_pesanan_015 WHERE id_pesanan=?', (string)$_GET['edit']);
    if ($data) {
        $input = $data;
        $edit = true;
    } else {
        $message = 'Data pesanan tidak ditemukan.';
    }
}

$pelanggan_list = $koneksi->query(
    'SELECT * FROM tbl_pelanggan_015 ORDER BY id_pelanggan'
)->fetch_all(MYSQLI_ASSOC);

// Total dan pembayaran dijumlahkan terpisah agar tidak terhitung ganda
$pesanan = $koneksi->query(
    "SELECT
        p.*,
        pl.nama_pelanggan,
        d.rincian,
        COALESCE(d.total, 0) AS total,
        COALESCE(b.dibayar, 0) AS dibayar
     FROM tbl_pesanan_015 p
     JOIN tbl_pelanggan_015 pl ON pl.id_pelanggan = p.id_pelanggan
     LEFT JOIN (
         SELECT dp.id_pesanan,
                SUM(dp.jumlah * dp.tarif) AS total,
                GROUP_CONCAT(CONCAT(l.nama_layanan, ' (', dp.jumlah, ')') ORDER BY dp.id_detail SEPARATOR ', ') AS rincian
         FROM tbl_detail_pesanan_015 dp
         JOIN tbl_layanan_015 l ON l.id_layanan = dp.id_layanan
         GROUP BY dp.id_pesanan
     ) d ON d.id_pesanan = p.id_pesanan
     LEFT JOIN (
         SELECT id_pesanan, SUM(jumlah_bayar) AS dibayar
         FROM tbl_pembayaran_015
         GROUP BY id_pesanan
     ) b ON b.id_pesanan = p.id_pesanan
     ORDER BY p.tanggal_pesanan DESC, p.id_pesanan DESC"
)->fetch_all(MYSQLI_ASSOC);

// Ringkasan untuk pesanan yang sedang diedit
$asal = ['total' => 0, 'dibayar' => 0];
if ($edit) {
    foreach ($pesanan as $p) {
        if ($p['id_pesanan'] === $input['id_pesanan']) {
            $asal = $p;
        }
    }
}

$pesan_sukses = [
    '1' => 'Pesanan berhasil ditambahkan!',
    '2' => 'Pesanan berhasil diperbarui!',
    '3' => 'Pesanan berhasil dihapus!',
];
$success = (string)($_GET['success'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pesanan - Bordir Kreatif</title>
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
                    <li><a href="pesanan.php" class="active">Data Pesanan</a></li>
                    <li><a href="detail_pesanan.php">Detail Pesanan</a></li>
                    <li><a href="pembayaran.php">Data Pembayaran</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <h1>Data pesanan</h1>

        <?php if ($message !== ''): ?>
            <div class="alert error"><?= aman($message); ?></div>
        <?php endif; ?>
        <?php if (isset($pesan_sukses[$success])): ?>
            <div class="alert success"><?= aman($pesan_sukses[$success]); ?></div>
        <?php endif; ?>

        <form class="entry" method="POST" action="pesanan.php">
            <h2><?= $edit ? 'Edit pesanan' : 'Tambah pesanan'; ?></h2>
            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']); ?>">
            <input type="hidden" name="aksi" value="<?= $edit ? 'update' : 'create'; ?>">

            <label for="id_pesanan">ID Pesanan</label>
            <input id="id_pesanan" name="id_pesanan" maxlength="5" placeholder="PS003"
                   value="<?= aman($input['id_pesanan']); ?>" <?= $edit ? 'readonly' : ''; ?> required>

            <label for="id_pelanggan">Pelanggan</label>
            <select id="id_pelanggan" name="id_pelanggan" required>
                <option value="">-- Pilih Pelanggan --</option>
                <?php foreach ($pelanggan_list as $pl): ?>
                    <option value="<?= aman($pl['id_pelanggan']); ?>"
                            data-alamat="<?= aman($pl['alamat']); ?>"
                            data-hp="<?= aman($pl['no_hp']); ?>"
                            <?= $input['id_pelanggan'] === $pl['id_pelanggan'] ? 'selected' : ''; ?>>
                        <?= aman($pl['id_pelanggan'] . ' - ' . $pl['nama_pelanggan']); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="alamat">Alamat</label><input id="alamat" readonly>
            <label for="hp">No. HP</label><input id="hp" readonly>

            <label for="tanggal_pesanan">Tanggal Pesanan</label>
            <input type="date" id="tanggal_pesanan" name="tanggal_pesanan" value="<?= aman($input['tanggal_pesanan']); ?>" required>

            <label for="tanggal_selesai">Tanggal Selesai (kosongkan jika belum selesai)</label>
            <input type="date" id="tanggal_selesai" name="tanggal_selesai" value="<?= aman($input['tanggal_selesai']); ?>">

            <?php if ($edit): ?>
                <label>Total Tagihan</label><input value="<?= aman(rp($asal['total'])); ?>" readonly>
                <label>Sudah Dibayar</label><input value="<?= aman(rp($asal['dibayar'])); ?>" readonly>
            <?php endif; ?>

            <button type="submit"><?= $edit ? 'Simpan perubahan' : 'Tambah pesanan'; ?></button>
            <?php if ($edit): ?>
                <a class="btn hapus" href="pesanan.php">Batal</a>
            <?php endif; ?>
        </form>

        <section class="tabel">
            <h2>Daftar pesanan</h2>
            <table>
                <tr>
                    <th>ID</th><th>Pelanggan</th><th>Layanan (jumlah)</th><th>Tgl Pesan</th><th>Tgl Selesai</th>
                    <th>Total</th><th>Dibayar</th><th>Sisa</th><th>Status Bayar</th><th>Aksi</th>
                </tr>
                <?php if (!$pesanan): ?>
                    <tr><td colspan="10">Belum ada data pesanan.</td></tr>
                <?php endif; ?>
                <?php foreach ($pesanan as $r):
                    $sisa = max(0, $r['total'] - $r['dibayar']);
                    if ($r['total'] == 0) {
                        $status = 'Belum ada detail';
                    } elseif ($sisa == 0) {
                        $status = 'Lunas';
                    } else {
                        $status = $r['dibayar'] > 0 ? 'Belum lunas' : 'Belum bayar';
                    }
                ?>
                    <tr>
                        <td><?= aman($r['id_pesanan']); ?></td>
                        <td><?= aman($r['nama_pelanggan']); ?></td>
                        <td><?= aman($r['rincian'] ?? '-'); ?></td>
                        <td><?= aman(date('d-m-Y', strtotime($r['tanggal_pesanan']))); ?></td>
                        <td><?= $r['tanggal_selesai'] ? aman(date('d-m-Y', strtotime($r['tanggal_selesai']))) : 'Diproses'; ?></td>
                        <td><?= aman(rp($r['total'])); ?></td>
                        <td><?= aman(rp($r['dibayar'])); ?></td>
                        <td><?= aman(rp($sisa)); ?></td>
                        <td><?= aman($status); ?></td>
                        <td>
                            <a class="btn" href="pesanan.php?edit=<?= urlencode($r['id_pesanan']); ?>">Edit</a>
                            <form method="POST" action="pesanan.php" style="display:inline"
                                  onsubmit="return confirm('Yakin ingin menghapus pesanan ini?');">
                                <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="aksi" value="delete">
                                <input type="hidden" name="id_pesanan" value="<?= aman($r['id_pesanan']); ?>">
                                <button type="submit" class="hapus">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </section>
    </main>

    <script>
        const pel = document.getElementById('id_pelanggan');

        function isiPelanggan() {
            const d = pel.selectedOptions[0]?.dataset || {};
            document.getElementById('alamat').value = d.alamat || '-';
            document.getElementById('hp').value = d.hp || '-';
        }

        pel.addEventListener('change', isiPelanggan);
        isiPelanggan();
    </script>
</body>
</html>