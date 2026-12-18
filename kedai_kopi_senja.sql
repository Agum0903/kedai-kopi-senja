-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 18, 2026 at 02:21 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `kedai_kopi_senja`
--

-- --------------------------------------------------------

--
-- Table structure for table `detail_transaksis`
--

CREATE TABLE `detail_transaksis` (
  `id` int(11) NOT NULL,
  `transaksi_id` int(11) NOT NULL,
  `menu_id` int(11) NOT NULL,
  `harga_satuan` int(11) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `subtotal` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `detail_transaksis`
--

INSERT INTO `detail_transaksis` (`id`, `transaksi_id`, `menu_id`, `harga_satuan`, `jumlah`, `subtotal`) VALUES
(1, 1, 4, 20000, 1, 20000);

-- --------------------------------------------------------

--
-- Table structure for table `menus`
--

CREATE TABLE `menus` (
  `id` int(11) NOT NULL,
  `nama_menu` varchar(100) NOT NULL,
  `kategori` enum('Kopi','Non-Kopi','Makanan') NOT NULL,
  `harga` int(11) NOT NULL,
  `stok` int(11) NOT NULL DEFAULT 0,
  `gambar` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `menus`
--

INSERT INTO `menus` (`id`, `nama_menu`, `kategori`, `harga`, `stok`, `gambar`, `created_at`) VALUES
(1, 'Kopi Senja', 'Kopi', 18000, 30, 'https://tse4.mm.bing.net/th/id/OIP.GovNnlUTL11K_nIOh8FMngHaE8?r=0&pid=Api&h=220&P=0', '2026-12-16 12:24:16'),
(2, 'Americano', 'Kopi', 15000, 25, '7fbb14f9d3ae83a2.jpg', '2026-12-16 12:24:16'),
(3, 'Matcha Latte', 'Non-Kopi', 22000, 20, 'https://tse1.mm.bing.net/th/id/OIP.EVFp20cDpt3_X_VMIUW9IAHaJQ?r=0&pid=Api&h=220&P=0', '2026-12-16 12:24:16'),
(4, 'Cokelat Hangat', 'Non-Kopi', 20000, 17, 'https://tse1.mm.bing.net/th/id/OIP.pWgvblviPw0Y8BEytElM6wHaE4?r=0&pid=Api&h=220&P=0', '2026-12-16 12:24:16'),
(5, 'Roti Bakar', 'Makanan', 16000, 15, 'https://tse1.mm.bing.net/th/id/OIP.xXfqqaS8x7KPSgZR9IhPpAHaEU?r=0&pid=Api&h=220&P=0', '2026-12-16 12:24:16'),
(6, 'Taro Latte', 'Non-Kopi', 20000, 20, 'https://tse3.mm.bing.net/th/id/OIP.A6u-iL5is2JQI5iFxoKGcgHaHa?r=0&pid=Api&h=220&P=0', '2026-12-18 13:13:21'),
(7, 'Kentang Goreng', 'Makanan', 15000, 20, 'https://tse3.mm.bing.net/th/id/OIP.vVGgr_eRgg8uCrSrRDws8AHaE8?r=0&pid=Api&h=220&P=0', '2026-12-18 13:14:42'),
(8, 'Sandwich', 'Makanan', 22000, 50, 'https://tse1.mm.bing.net/th/id/OIP.bYTAomsKnirEPwdhGahhvgHaE8?r=0&pid=Api&h=220&P=0', '2026-12-18 13:15:23'),
(9, 'Cappuccino', 'Kopi', 20000, 30, 'https://tse2.mm.bing.net/th/id/OIP.N13wNf8AyURKWQd-8ZnlygHaF6?r=0&pid=Api&h=220&P=0', '2026-12-18 13:16:53');

-- --------------------------------------------------------

--
-- Table structure for table `stock_logs`
--

CREATE TABLE `stock_logs` (
  `id` int(11) NOT NULL,
  `menu_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `perubahan` int(11) NOT NULL,
  `stok_sebelum` int(11) NOT NULL,
  `stok_sesudah` int(11) NOT NULL,
  `keterangan` varchar(150) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stock_logs`
--

INSERT INTO `stock_logs` (`id`, `menu_id`, `user_id`, `perubahan`, `stok_sebelum`, `stok_sesudah`, `keterangan`, `created_at`) VALUES
(1, 4, 3, -1, 18, 17, 'Penjualan TRX-20261218-380934', '2026-12-18 13:01:22');

-- --------------------------------------------------------

--
-- Table structure for table `transaksis`
--

CREATE TABLE `transaksis` (
  `id` int(11) NOT NULL,
  `kode_transaksi` varchar(20) NOT NULL,
  `nama_pelanggan` varchar(100) NOT NULL,
  `user_id` int(11) NOT NULL,
  `total_bayar` int(11) NOT NULL,
  `tanggal_transaksi` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transaksis`
--

INSERT INTO `transaksis` (`id`, `kode_transaksi`, `nama_pelanggan`, `user_id`, `total_bayar`, `tanggal_transaksi`) VALUES
(1, 'TRX-20261218-380934', 'samsul', 3, 20000, '2026-12-18 20:01:22');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Owner','Admin','Kasir') NOT NULL DEFAULT 'Kasir',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama`, `username`, `password`, `role`, `created_at`) VALUES
(1, 'Pemilik Kedai', 'owner', '$2y$10$qR6RjEkaXzr9HJfKnY430uc8ImJu9yq4jXsKWc027U8iTwtCqyrj6', 'Owner', '2026-12-16 12:24:16'),
(2, 'Administrator', 'admin', '$2y$10$qR6RjEkaXzr9HJfKnY430uc8ImJu9yq4jXsKWc027U8iTwtCqyrj6', 'Admin', '2026-12-16 12:24:16'),
(3, 'Kasir Utama', 'kasir', '$2y$10$qR6RjEkaXzr9HJfKnY430uc8ImJu9yq4jXsKWc027U8iTwtCqyrj6', 'Kasir', '2026-12-16 12:24:16');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `detail_transaksis`
--
ALTER TABLE `detail_transaksis`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_detail_transaksi` (`transaksi_id`),
  ADD KEY `fk_detail_menu` (`menu_id`);

--
-- Indexes for table `menus`
--
ALTER TABLE `menus`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `stock_logs`
--
ALTER TABLE `stock_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_stock_menu` (`menu_id`),
  ADD KEY `fk_stock_user` (`user_id`);

--
-- Indexes for table `transaksis`
--
ALTER TABLE `transaksis`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_transaksi` (`kode_transaksi`),
  ADD KEY `fk_transaksi_user` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `detail_transaksis`
--
ALTER TABLE `detail_transaksis`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `menus`
--
ALTER TABLE `menus`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `stock_logs`
--
ALTER TABLE `stock_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `transaksis`
--
ALTER TABLE `transaksis`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detail_transaksis`
--
ALTER TABLE `detail_transaksis`
  ADD CONSTRAINT `fk_detail_menu` FOREIGN KEY (`menu_id`) REFERENCES `menus` (`id`),
  ADD CONSTRAINT `fk_detail_transaksi` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksis` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `stock_logs`
--
ALTER TABLE `stock_logs`
  ADD CONSTRAINT `fk_stock_menu` FOREIGN KEY (`menu_id`) REFERENCES `menus` (`id`),
  ADD CONSTRAINT `fk_stock_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `transaksis`
--
ALTER TABLE `transaksis`
  ADD CONSTRAINT `fk_transaksi_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
