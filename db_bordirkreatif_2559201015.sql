-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 28, 2026 at 02:13 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_bordirkreatif_2559201015`
--

-- --------------------------------------------------------

--
-- Table structure for table `tbl_detail_pesanan_015`
--

CREATE TABLE `tbl_detail_pesanan_015` (
  `id_detail` varchar(5) NOT NULL,
  `id_pesanan` varchar(5) NOT NULL,
  `id_layanan` varchar(5) NOT NULL,
  `keterangan_desain` text DEFAULT NULL,
  `jumlah` int(11) NOT NULL CHECK (`jumlah` > 0),
  `tarif` int(11) NOT NULL CHECK (`tarif` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_detail_pesanan_015`
--

INSERT INTO `tbl_detail_pesanan_015` (`id_detail`, `id_pesanan`, `id_layanan`, `keterangan_desain`, `jumlah`, `tarif`) VALUES
('DE01', 'PS001', 'LAY01', 'Nama di atas saku', 9, 20000),
('DE02', 'PS001', 'LAY02', 'Logo di bagian punggung', 8, 30000),
('DE03', 'PS002', 'LAY03', 'Inisial di sisi kanan peci', 7, 12000);

-- --------------------------------------------------------

--
-- Table structure for table `tbl_kategori_015`
--

CREATE TABLE `tbl_kategori_015` (
  `id_kategori` varchar(5) NOT NULL,
  `nama_kategori` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_kategori_015`
--

INSERT INTO `tbl_kategori_015` (`id_kategori`, `nama_kategori`) VALUES
('KAT01', 'Pakaian'),
('KAT02', 'Aksesori'),
('KAT03', 'Perlengkapan rumah');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_layanan_015`
--

CREATE TABLE `tbl_layanan_015` (
  `id_layanan` varchar(5) NOT NULL,
  `id_kategori` varchar(5) NOT NULL,
  `nama_layanan` varchar(100) NOT NULL,
  `tarif` int(11) NOT NULL CHECK (`tarif` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_layanan_015`
--

INSERT INTO `tbl_layanan_015` (`id_layanan`, `id_kategori`, `nama_layanan`, `tarif`) VALUES
('LAY01', 'KAT01', 'Bordir kemeja PDH', 20000),
('LAY02', 'KAT01', 'Bordir jaket', 30000),
('LAY03', 'KAT02', 'Bordir peci', 12000),
('LAY04', 'KAT02', 'Bordir pouch', 15000),
('LAY05', 'KAT03', 'Bordir handuk', 18000),
('LAY06', 'KAT03', 'Bordir sarung bantal', 25000);

-- --------------------------------------------------------

--
-- Table structure for table `tbl_pelanggan_015`
--

CREATE TABLE `tbl_pelanggan_015` (
  `id_pelanggan` varchar(5) NOT NULL,
  `nama_pelanggan` varchar(100) NOT NULL,
  `alamat` text NOT NULL,
  `no_hp` varchar(15) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_pelanggan_015`
--

INSERT INTO `tbl_pelanggan_015` (`id_pelanggan`, `nama_pelanggan`, `alamat`, `no_hp`) VALUES
('PEL01', 'Salwa', 'Kotabumi', '085768458075'),
('PEL02', 'Hanning', 'Way Kanan', '085267157621');

-- --------------------------------------------------------

--
-- Table structure for table `tbl_pembayaran_015`
--

CREATE TABLE `tbl_pembayaran_015` (
  `id_pembayaran` varchar(5) NOT NULL,
  `id_pesanan` varchar(5) NOT NULL,
  `tanggal_bayar` date NOT NULL,
  `metode_bayar` enum('Tunai','Transfer','QRIS') NOT NULL,
  `jumlah_bayar` int(11) NOT NULL CHECK (`jumlah_bayar` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_pembayaran_015`
--

INSERT INTO `tbl_pembayaran_015` (`id_pembayaran`, `id_pesanan`, `tanggal_bayar`, `metode_bayar`, `jumlah_bayar`) VALUES
('B001', 'PS001', '2026-12-01', 'Tunai', 210000),
('B002', 'PS001', '2026-12-05', 'QRIS', 210000),
('B003', 'PS002', '2026-12-10', 'Transfer', 40000);

-- --------------------------------------------------------

--
-- Table structure for table `tbl_pesanan_015`
--

CREATE TABLE `tbl_pesanan_015` (
  `id_pesanan` varchar(5) NOT NULL,
  `id_pelanggan` varchar(5) NOT NULL,
  `tanggal_pesanan` date NOT NULL,
  `tanggal_selesai` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tbl_pesanan_015`
--

INSERT INTO `tbl_pesanan_015` (`id_pesanan`, `id_pelanggan`, `tanggal_pesanan`, `tanggal_selesai`) VALUES
('PS001', 'PEL01', '2026-12-01', '2026-12-05'),
('PS002', 'PEL02', '2026-12-10', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `tbl_detail_pesanan_015`
--
ALTER TABLE `tbl_detail_pesanan_015`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `id_pesanan` (`id_pesanan`),
  ADD KEY `id_layanan` (`id_layanan`);

--
-- Indexes for table `tbl_kategori_015`
--
ALTER TABLE `tbl_kategori_015`
  ADD PRIMARY KEY (`id_kategori`);

--
-- Indexes for table `tbl_layanan_015`
--
ALTER TABLE `tbl_layanan_015`
  ADD PRIMARY KEY (`id_layanan`),
  ADD KEY `id_kategori` (`id_kategori`);

--
-- Indexes for table `tbl_pelanggan_015`
--
ALTER TABLE `tbl_pelanggan_015`
  ADD PRIMARY KEY (`id_pelanggan`);

--
-- Indexes for table `tbl_pembayaran_015`
--
ALTER TABLE `tbl_pembayaran_015`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD KEY `id_pesanan` (`id_pesanan`);

--
-- Indexes for table `tbl_pesanan_015`
--
ALTER TABLE `tbl_pesanan_015`
  ADD PRIMARY KEY (`id_pesanan`),
  ADD KEY `id_pelanggan` (`id_pelanggan`);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `tbl_detail_pesanan_015`
--
ALTER TABLE `tbl_detail_pesanan_015`
  ADD CONSTRAINT `tbl_detail_pesanan_015_ibfk_1` FOREIGN KEY (`id_pesanan`) REFERENCES `tbl_pesanan_015` (`id_pesanan`),
  ADD CONSTRAINT `tbl_detail_pesanan_015_ibfk_2` FOREIGN KEY (`id_layanan`) REFERENCES `tbl_layanan_015` (`id_layanan`);

--
-- Constraints for table `tbl_layanan_015`
--
ALTER TABLE `tbl_layanan_015`
  ADD CONSTRAINT `tbl_layanan_015_ibfk_1` FOREIGN KEY (`id_kategori`) REFERENCES `tbl_kategori_015` (`id_kategori`);

--
-- Constraints for table `tbl_pembayaran_015`
--
ALTER TABLE `tbl_pembayaran_015`
  ADD CONSTRAINT `tbl_pembayaran_015_ibfk_1` FOREIGN KEY (`id_pesanan`) REFERENCES `tbl_pesanan_015` (`id_pesanan`);

--
-- Constraints for table `tbl_pesanan_015`
--
ALTER TABLE `tbl_pesanan_015`
  ADD CONSTRAINT `tbl_pesanan_015_ibfk_1` FOREIGN KEY (`id_pelanggan`) REFERENCES `tbl_pelanggan_015` (`id_pelanggan`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
