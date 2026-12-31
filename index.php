<?php
require_once 'koneksi.php';


$foto = [
    'LAY01' => 'poto_pdh.webp',  
    'LAY02' => 'LAY2.webp',      
    'LAY03' => 'LAY4.webp',      
    'LAY04' => 'LAY5.webp',     
    'LAY05' => 'LAY6.webp',      
    'LAY06' => 'LAY7.webp',      
];

$layanan = $koneksi->query(
    'SELECT l.id_layanan, l.nama_layanan, l.tarif, k.nama_kategori
     FROM tbl_layanan_015 l
     JOIN tbl_kategori_015 k ON k.id_kategori = l.id_kategori
     ORDER BY l.id_layanan'
)->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda - Bordir Kreatif</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
        <header>
        <div class="header-container">
            <a href="index.php" class="logo">BORDIR KREATIF.</a>
            <nav>
                <ul>
                    <li><a href="index.php" class="active">Home</a></li>
                    <li><a href="kategori.php">Kategori</a></li>
                    <li><a href="layanan.php">Layanan</a></li>
                    <li><a href="pelanggan.php">Pelanggan</a></li>
                    <li><a href="pesanan.php">Pesanan</a></li>
                    <li><a href="detail_pesanan.php">Detail Pesanan</a></li>
                    <li><a href="pembayaran.php">Pembayaran</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main style="max-width:none; padding:0">
        <section id="rumah">
            <div class="hero-container">
                <div class="hero-text">
                    <h1>Hallo, Sobat Sal Craft 👋</h1>
                    <h2>Wujudkan desain kompak favoritmu lewat bordir pada pakaian, aksesori, dan perlengkapan rumah.</h2>
                    <p>Silakan jelajahi menu di atas dan pilih data yang kamu butuhkan.</p>
                    <a href="#tentang" class="btn-hero">Profile</a>
                    <a href="#foto" class="btn-hero">Layanan</a>
                </div>
                <div class="hero-image"><img src="asset/poto1.jpg" alt="Foto utama"></div>
            </div>
        </section>

        <section id="tentang">
            <div class="about-container">
                <div class="about-image" style="flex: 0 0 380px;"><img src="asset/poto2.webp" alt="Foto profil" style="width: 380px;"></div>
                <div class="about-text">
                    <h2>Sal Craft</h2>
                    <p>Jasa bordir kreatif yang membantu mewujudkan nama, logo, dan inisial sesuai desain keinginanmu. Kami melayani bordir pada kemeja PDH, jaket, peci, pouch, handuk, hingga sarung bantal. Cocok untuk seragam organisasi, hadiah spesial, maupun koleksi pribadi. Setiap jahitan kami kerjakan dengan teliti agar karyamu tampil rapi, berkarakter, dan berkesan.</p>
                </div>
            </div>
        </section>

        <section id="foto">
            <div class="foto-header">
                <h2>Layanan Bordir</h2>
            </div>
            <ul class="foto-grid">
                <?php foreach ($layanan as $l): ?>
                    <li class="foto-card">
                        <div class="foto-wrapper">
                            <img src="asset/<?= $foto[$l['id_layanan']] ?? ''; ?>" alt="<?= htmlspecialchars($l['nama_layanan']); ?>">
                        </div>
                        <h3><?= htmlspecialchars($l['nama_layanan']); ?></h3>
                        <p><?= htmlspecialchars($l['nama_kategori']); ?></p>
                        <p>Rp <?= number_format($l['tarif'], 0, ',', '.'); ?></p>
                    </li>
                <?php endforeach; ?>
            </ul>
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