-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 08, 2026 at 04:24 AM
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
-- Database: `db_clothprinthub`
--

-- --------------------------------------------------------

--
-- Table structure for table `tb_customer`
--

CREATE TABLE `tb_customer` (
  `customer_id` int(11) NOT NULL,
  `last_name` varchar(255) NOT NULL,
  `first_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `contact_no` varchar(255) NOT NULL,
  `address` varchar(255) NOT NULL,
  `user_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tb_customer`
--

INSERT INTO `tb_customer` (`customer_id`, `last_name`, `first_name`, `email`, `contact_no`, `address`, `user_id`) VALUES
(1, 'Comida', 'Alden', 'aldencomida@gmail.com', '09817667479', 'Janiuay, Iloilo', 4),
(2, 'Porras', 'Angel', 'angel@gmail.com', '09453652213', 'Iloilo, City', 6),
(3, 'Cataluna', 'Ivana', 'ivana@gmail.com', '09636436249', 'Iloilo,City', 10),
(4, 'losaria', 'ivan', 'losaria@gmail.com', '09876543212', 'lambunao, iloilo', 12),
(5, 'Maderse', 'Jan', 'maderse@gmail.com', '09876543212', 'janiuay,iloilo', 14),
(6, 'comida', 'james', 'boi@gmail.com', '09876543212', 'lambonao', 16),
(7, 'Castor', 'Jesseca', 'castor@gmail.com', '09636436249', 'Iloilo, City', 17),
(8, 'Castor', 'Angela', 'angela@gmail.com', '09876546322', 'Wright, Tapaz, Capiz', 19);

-- --------------------------------------------------------

--
-- Table structure for table `tb_design`
--

CREATE TABLE `tb_design` (
  `design_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `approval_status` varchar(255) NOT NULL,
  `submitted_date` varchar(255) NOT NULL,
  `placement` varchar(100) DEFAULT 'Center Chest'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tb_design`
--

INSERT INTO `tb_design` (`design_id`, `order_id`, `file_path`, `approval_status`, `submitted_date`, `placement`) VALUES
(1, 1, 'uploads/designs/design_order1_1795760624.png', 'Pending', '2026-11-27 14:23:44', 'Center Chest'),
(2, 2, 'uploads/designs/1795765380_SICT_Tech_Jersey_Mockup_____Ivan_Cabrera.png', 'Pending', '2026-11-27 08:43:01', 'Center Chest'),
(3, 3, 'uploads/designs/1796105177_Untitled689_20261011203148.jpg', 'Pending', '2026-12-01 07:06:17', 'Center Chest'),
(4, 4, 'uploads/designs/1796106841_SICT_Tech_Jersey_Mockup_____Ivan_Cabrera.png', 'Pending', '2026-12-01 07:34:01', 'Center Chest'),
(5, 5, 'uploads/designs/1796114581_SICT_Esports_Jersey_Mockup.png', 'Pending', '2026-12-01 09:43:01', 'Center Chest'),
(6, 6, 'uploads/designs/1796194350_SICT_Tech_Jersey_Mockup_____Ivan_Cabrera.png', 'Pending', '2026-12-02 07:52:30', 'Center Chest'),
(7, 7, 'uploads/designs/design_order7_1796194776.jpg', 'Pending', '2026-12-02 14:59:36', 'Center Chest');

-- --------------------------------------------------------

--
-- Table structure for table `tb_details`
--

CREATE TABLE `tb_details` (
  `order_details_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `size` varchar(255) NOT NULL,
  `quantity` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tb_details`
--

INSERT INTO `tb_details` (`order_details_id`, `order_id`, `product_id`, `size`, `quantity`) VALUES
(7, 1, 5, 'XS', '3'),
(8, 1, 5, 'S', '4'),
(9, 1, 5, 'M', '3'),
(10, 1, 5, 'L', '3'),
(11, 1, 5, 'XL', '4'),
(12, 1, 5, '2XL', '1'),
(13, 2, 10, 'XS', '1'),
(14, 2, 10, 'S', '2'),
(15, 2, 10, 'M', '4'),
(18, 3, 6, 'XS', '1'),
(19, 3, 6, 'L', '1'),
(20, 3, 6, '3XL', '1'),
(21, 4, 10, 'S', '1'),
(22, 5, 12, 'XS', '100'),
(23, 5, 12, 'S', '100'),
(24, 5, 12, 'M', '100'),
(25, 5, 12, 'L', '100'),
(26, 5, 12, 'XL', '100'),
(27, 5, 12, '2XL', '100'),
(28, 5, 12, '3XL', '100'),
(29, 6, 15, 'XS', '10'),
(30, 6, 15, 'S', '5'),
(31, 6, 15, 'M', '10'),
(32, 6, 15, 'XL', '10'),
(33, 6, 15, '2XL', '10'),
(34, 7, 12, '3XL', '5'),
(40, 8, 16, 'XS', '2'),
(41, 8, 16, 'S', '5'),
(42, 8, 16, 'M', '8'),
(43, 8, 16, 'XL', '10'),
(44, 8, 16, '2XL', '20'),
(45, 8, 16, '3XL', '15');

-- --------------------------------------------------------

--
-- Table structure for table `tb_messege`
--

CREATE TABLE `tb_messege` (
  `message_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `customer_id` int(11) NOT NULL,
  `owner_id` int(11) NOT NULL,
  `store_id` int(11) DEFAULT NULL,
  `sender_type` varchar(255) NOT NULL,
  `message_content` text NOT NULL,
  `sent_at` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tb_messege`
--

INSERT INTO `tb_messege` (`message_id`, `order_id`, `customer_id`, `owner_id`, `store_id`, `sender_type`, `message_content`, `sent_at`) VALUES
(1, 1, 1, 2, 2, 'customer', 'update of may order', '2026-11-27 07:28:25'),
(2, 1, 1, 2, 2, 'owner', 'Ready for pick up ma\'am', '2026-11-27 07:29:38'),
(3, 1, 1, 2, 2, 'customer', 'thank you ma\'am', '2026-11-27 07:31:20'),
(4, 2, 3, 6, 6, 'customer', 'final design', '2026-11-27 08:43:45'),
(5, 1, 1, 2, 2, 'owner', 'accept na ang imo nga order maam', '2026-11-27 08:57:50'),
(6, 2, 3, 6, 6, 'owner', 'ok na imo nga order maam', '2026-11-27 09:05:50'),
(7, 2, 3, 6, 6, 'customer', 'yes po, thankyou', '2026-11-27 09:08:16'),
(8, 7, 6, 8, 8, 'customer', 'sir pwede kami ka change design ?', '2026-12-02 07:58:44'),
(9, 7, 6, 8, 8, 'owner', 'okie', '2026-12-02 07:59:06');

-- --------------------------------------------------------

--
-- Table structure for table `tb_order`
--

CREATE TABLE `tb_order` (
  `order_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `store_id` int(11) NOT NULL,
  `order_date` varchar(255) NOT NULL,
  `order_status` varchar(255) NOT NULL,
  `estimated_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tb_order`
--

INSERT INTO `tb_order` (`order_id`, `customer_id`, `store_id`, `order_date`, `order_status`, `estimated_date`) VALUES
(1, 1, 2, '2026-11-27 07:20:37', 'Completed', NULL),
(2, 3, 6, '2026-11-27 08:43:00', 'Completed', NULL),
(3, 1, 2, '2026-12-01 07:06:17', 'Pending', NULL),
(4, 3, 6, '2026-12-01 07:34:01', 'Pending', NULL),
(5, 5, 8, '2026-12-01 09:43:01', 'Artwork Approved', NULL),
(6, 6, 9, '2026-12-02 07:52:30', 'Completed', NULL),
(7, 6, 8, '2026-12-02 07:55:25', 'Pending', NULL),
(8, 8, 10, '2026-12-02 08:15:59', 'Pending', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tb_owner`
--

CREATE TABLE `tb_owner` (
  `owner_id` int(11) NOT NULL,
  `last_name` varchar(255) NOT NULL,
  `first_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `contact_no` varchar(255) NOT NULL,
  `status` varchar(255) NOT NULL,
  `user_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tb_owner`
--

INSERT INTO `tb_owner` (`owner_id`, `last_name`, `first_name`, `email`, `contact_no`, `status`, `user_id`) VALUES
(1, 'Comida', 'Alden', 'aldencomida703@gmail.com', '09817667479', 'Active', 2),
(2, 'Digital Solution', 'F&F', 'F&F@gmail.com', '09876543211', 'Active', 3),
(3, 'cabrera', 'ivan', 'ivan@gmail.com', '09876543211', 'Active', 5),
(4, 'tamad', 'juan', 'juan@gmail.com', '09123456789', 'Active', 7),
(5, 'Castro', 'Pedro', 'pedro@gmail.com', '091234567887', 'Active', 8),
(6, 'ong', 'ivan', 'ong@gmail.com', '09123456781', 'Active', 9),
(7, 'Castor', 'Jesseca', 'jesseca@gmail.com', '09646336249', 'Active', 11),
(8, 'Comida', 'Alden', 'comida@gmail.com', '09817667479', 'Active', 13),
(9, 'cabrera', 'ivan', 'cabrera@gmail.com', '09987654321', 'Active', 15),
(10, 'Estabillo', 'Leslie', 'leslie@gmail.com', '09876543211', 'Active', 18);

-- --------------------------------------------------------

--
-- Table structure for table `tb_product`
--

CREATE TABLE `tb_product` (
  `product_id` int(11) NOT NULL,
  `store_id` int(11) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `garment_type` varchar(255) NOT NULL,
  `printing_method` varchar(255) DEFAULT 'Direct-to-Film (DTF)',
  `description` varchar(255) NOT NULL,
  `base_price` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tb_product`
--

INSERT INTO `tb_product` (`product_id`, `store_id`, `product_name`, `garment_type`, `printing_method`, `description`, `base_price`) VALUES
(1, 1, 'Jersey', 'Jersey', 'Sublimation Printing', '', 450),
(2, 1, 'Set Jersey', 'Jersey', 'Sublimation Printing', '', 750),
(3, 1, 'Round Neck T-Shirt', 'T-Shirt', 'Embroidery', '', 400),
(4, 2, 'Polo Shirt', 'Polo Shirt', 'Sublimation Printing', '', 480),
(5, 2, 'Chinese Collar', 'Chinese Collar', 'Sublimation Printing', '', 480),
(6, 2, 'Zipper Jacket', 'Zipper Jacket', 'Embroidery', '', 550),
(7, 3, 'V-neck t-shirt', 'T-Shirt', 'Heat Press Vinyl', '', 400),
(8, 3, 'jersey', 'Jersey', 'Embroidery', '', 400),
(9, 6, 'polo shirt', 'Polo Shirt', 'Sublimation Printing', '', 400),
(10, 6, 'jersey', 'Jersey', 'Heat Press Vinyl', '', 400),
(11, 7, 'Basketball jersey', 'Jersey', 'Sublimation Printing', '', 450),
(12, 8, 'Round Neck T-Shirt', 'T-Shirt', 'Embroidery', '', 400),
(13, 8, 'Jersey', 'Jersey', 'Heat Press Vinyl', '', 400),
(14, 9, 'jersey', 'Jersey', 'Embroidery', '', 400),
(15, 9, 'polo shirt', 'Polo Shirt', 'Sublimation Printing', '', 400),
(16, 10, 'Basketball jersey', 'Jersey', 'Sublimation Printing', '', 500),
(17, 10, 'School jersey', 'Jersey', 'Sublimation Printing', '', 600);

-- --------------------------------------------------------

--
-- Table structure for table `tb_review`
--

CREATE TABLE `tb_review` (
  `review_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `strore_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `rating` varchar(255) NOT NULL,
  `comment` varchar(255) NOT NULL,
  `review_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tb_review`
--

INSERT INTO `tb_review` (`review_id`, `customer_id`, `strore_id`, `order_id`, `rating`, `comment`, `review_date`) VALUES
(1, 1, 2, 1, '5', 'Good store', '2026-11-27'),
(2, 3, 6, 2, '5', '', '2026-11-27'),
(3, 1, 2, 3, '5', '', '2026-12-01');

-- --------------------------------------------------------

--
-- Table structure for table `tb_store`
--

CREATE TABLE `tb_store` (
  `store_id` int(11) NOT NULL,
  `owner_id` int(11) NOT NULL,
  `store_name` varchar(255) NOT NULL,
  `description` varchar(500) NOT NULL,
  `location` varchar(255) NOT NULL,
  `latitude` decimal(10,7) DEFAULT 14.5995120,
  `longitude` decimal(10,7) DEFAULT 120.9842220,
  `contact_information` varchar(255) NOT NULL,
  `status` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tb_store`
--

INSERT INTO `tb_store` (`store_id`, `owner_id`, `store_name`, `description`, `location`, `latitude`, `longitude`, `contact_information`, `status`) VALUES
(1, 1, 'Comida Digital Shop', 'Custom printing and apparel shop', 'Ubian, Janiuay, Iloilo', 10.9828167, 122.4014096, '09817667479', 'Active'),
(2, 2, 'F&F DIGITAL', 'Custom printing and apparel shop', 'Lambunao,Natioanal High school', 11.0577092, 122.4800680, '09876543211', 'Active'),
(3, 3, 'ivan shop', 'Custom printing and apparel shop', 'lambunao', 11.0553435, 122.4746304, '09876543211', 'Suspended'),
(4, 4, 'Juan Cloth Printing Shop', 'Custom printing and apparel shop', 'Lambunao Plaza', 11.0553753, 122.4746036, '09123456789', 'Pending Verification'),
(5, 5, 'Pedro Shop', 'Custom printing and apparel shop', 'Lambunao,Public Market', 11.0553000, 122.4820000, '091234567887', 'Active'),
(6, 6, 'ivan shop', 'Custom printing and apparel shop', 'lambunao', 11.0553435, 122.4746304, '09123456781', 'Active'),
(7, 7, 'CASTOR CLOTH PRINT', 'Custom printing and apparel shop', 'Lambunao, Iloilo', 11.0571589, 122.4925757, '09646336249', 'Active'),
(8, 8, 'Comida Cloth Printing Shop', 'Custom printing and apparel shop', 'Lambunao,Natioanal High school', 11.0553000, 122.4820000, '09817667479', 'Active'),
(9, 9, 'james shop', 'Custom printing and apparel shop', 'lambunao', 11.0553435, 122.4746304, '09987654321', 'Active'),
(10, 10, 'LESLIE CLOTH PRINT', 'Custom printing and apparel shop', 'Cubao, Iloilo', 11.0553000, 122.4820000, '09876543211', 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `tb_tracking`
--

CREATE TABLE `tb_tracking` (
  `tracking_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `status` varchar(255) NOT NULL,
  `updated_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tb_tracking`
--

INSERT INTO `tb_tracking` (`tracking_id`, `order_id`, `status`, `updated_at`) VALUES
(1, 1, 'Order Placed - Pending Review', '2026-11-27 14:20:38'),
(2, 1, 'Order details updated by customer', '2026-11-27 14:23:44'),
(3, 1, 'Artwork Approved', '2026-11-27 14:27:03'),
(4, 1, 'In Production', '2026-11-27 14:27:10'),
(5, 1, 'Quality Checked', '2026-11-27 14:27:19'),
(6, 1, 'Ready for Pickup / Shipping', '2026-11-27 14:27:25'),
(7, 1, 'Completed', '2026-11-27 14:27:33'),
(8, 2, 'Order Placed - Pending Review', '2026-11-27 15:43:00'),
(9, 1, 'Pending', '2026-11-27 15:53:21'),
(10, 1, 'Artwork Approved', '2026-11-27 15:53:30'),
(11, 1, 'In Production', '2026-11-27 15:53:38'),
(12, 1, 'Artwork Approved', '2026-11-27 15:53:51'),
(13, 1, 'Artwork Approved', '2026-11-27 15:56:19'),
(14, 2, 'Artwork Approved', '2026-11-27 16:05:27'),
(15, 2, 'Completed', '2026-11-27 16:10:45'),
(16, 1, 'Completed', '2026-12-01 14:05:22'),
(17, 3, 'Order Placed - Pending Review', '2026-12-01 14:06:17'),
(18, 3, 'Order details updated by customer', '2026-12-01 14:09:53'),
(19, 4, 'Order Placed - Pending Review', '2026-12-01 14:34:01'),
(20, 5, 'Order Placed - Pending Review', '2026-12-01 16:43:01'),
(21, 5, 'Artwork Approved', '2026-12-01 16:48:19'),
(22, 6, 'Order Placed - Pending Review', '2026-12-02 14:52:30'),
(23, 6, 'Artwork Approved', '2026-12-02 14:53:20'),
(24, 6, 'Completed', '2026-12-02 14:54:23'),
(25, 7, 'Order Placed - Pending Review', '2026-12-02 14:55:25'),
(26, 8, 'Order Placed - Pending Review', '2026-12-02 15:15:59'),
(27, 8, 'Order details updated by customer', '2026-12-02 15:16:26');

-- --------------------------------------------------------

--
-- Table structure for table `tb_user`
--

CREATE TABLE `tb_user` (
  `user_id` int(11) NOT NULL,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tb_user`
--

INSERT INTO `tb_user` (`user_id`, `username`, `password`, `role`) VALUES
(1, 'admin', '$2a$12$FtNqWpJOK33P9UyXNNArs.Yn5iDhbhAiG5kRBsKNVp/etQPerL12a', 'admin'),
(2, 'aldencomida703@gmail.com', '$2y$10$m.cR7Scag43DMTBGnXwVPOpstZG/BYREh0dCIgNRbbyN/6JW.B4/e', 'owner'),
(3, 'F&F@gmail.com', '$2y$10$M2xoFa3VTb6iQQHgF7/MEew2U.Q2idu4mxcyVhAgiKvbHf895R/L2', 'owner'),
(4, 'aldencomida@gmail.com', '$2y$10$bXksvFEsT/Wug1BXiyPZ9.fgD2HtT1I.A1YdAXAIM715T3LGPLo7y', 'customer'),
(5, 'ivan@gmail.com', '$2y$10$a5yr.rFq7NUDkFGPKwNSru0GVPyFhKROrfV.SW7dDvch8gt99C2Ti', 'owner'),
(6, 'angel@gmail.com', '$2y$10$NSaprYRWedHWoEFBKo9HY.j1QXgs50fQOY4Wd3zoqevhfM4.x3M0i', 'customer'),
(7, 'juan@gmail.com', '$2y$10$VZNNoWApcDxdRpqENhoXWuXH9b8e7ZkQbrl03gMy7qE56L/fvWwrS', 'owner'),
(8, 'pedro@gmail.com', '$2y$10$OCZYD.ZA.NpoTdhe2ySzwu0pua.xT/5IRkPXtnCB0SLD.OCoPGnZa', 'owner'),
(9, 'ong@gmail.com', '$2y$10$K3xU13Yvvec8jelqqLeQG.ZGnLcQW.Gu86EwIxbtX3VWqGnWBg56a', 'owner'),
(10, 'ivana@gmail.com', '$2y$10$L/ezl/bgTLdKv2E24vGtxuljoNllvEeUIoIz18AeSde6rqgLwfGgq', 'customer'),
(11, 'jesseca@gmail.com', '$2y$10$wiljL2tn2mKOGvGELPlhvO8tPCCQeOvbxsHjYiaw/O5agke45CWkK', 'owner'),
(12, 'losaria@gmail.com', '$2y$10$d.GZ1fW72hx9EaHvG7EhSusWEPZm57VFMXKnr9i909sIpnQL7Q6Am', 'customer'),
(13, 'comida@gmail.com', '$2y$10$8y9ZyMJUG0AZMOXF9nIoGeQoAwyZWNEVoY70aJwgAsOIRsqlj5Hpa', 'owner'),
(14, 'maderse@gmail.com', '$2y$10$5gx/uAnJnmHQMrmGkeIVvel1Z/lDVPBVP6Omc1RuATEzheSatoTPa', 'customer'),
(15, 'cabrera@gmail.com', '$2y$10$p8BY6ig2rl1n.G3XJKU6lOq4swR2jBb3pq5i9cVOWJHzeExpCe9b.', 'owner'),
(16, 'boi@gmail.com', '$2y$10$ml4uYq2D9Bml3pu3RRpePOUEVSTF99wPTS7zdVpuQF/lkp2ufNU1u', 'customer'),
(17, 'castor@gmail.com', '$2y$10$74cWkzH8UQSqw0t4Ert.OO480unJYE9Qn7U1uGWQ9vGY/12bzsY0O', 'customer'),
(18, 'leslie@gmail.com', '$2y$10$SRZRKS0AvQ3AIOZ5dru1qO5WlfyhkGc.qfXygjmKCQAGJTy4xrVvS', 'owner'),
(19, 'angela@gmail.com', '$2y$10$xgtJdsChOES3HPbWdi3sx..Raj3PILzq8j9Plcwi/TcTok/CnL9Su', 'customer');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `tb_customer`
--
ALTER TABLE `tb_customer`
  ADD PRIMARY KEY (`customer_id`),
  ADD KEY `user` (`user_id`);

--
-- Indexes for table `tb_design`
--
ALTER TABLE `tb_design`
  ADD PRIMARY KEY (`design_id`);

--
-- Indexes for table `tb_details`
--
ALTER TABLE `tb_details`
  ADD PRIMARY KEY (`order_details_id`),
  ADD KEY `order` (`order_id`),
  ADD KEY `product` (`product_id`);

--
-- Indexes for table `tb_messege`
--
ALTER TABLE `tb_messege`
  ADD PRIMARY KEY (`message_id`),
  ADD KEY `owner` (`owner_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexes for table `tb_order`
--
ALTER TABLE `tb_order`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `customer` (`customer_id`),
  ADD KEY `store` (`store_id`);

--
-- Indexes for table `tb_owner`
--
ALTER TABLE `tb_owner`
  ADD PRIMARY KEY (`owner_id`),
  ADD KEY `user1` (`user_id`);

--
-- Indexes for table `tb_product`
--
ALTER TABLE `tb_product`
  ADD PRIMARY KEY (`product_id`),
  ADD KEY `store_id` (`store_id`);

--
-- Indexes for table `tb_review`
--
ALTER TABLE `tb_review`
  ADD PRIMARY KEY (`review_id`),
  ADD KEY `review1` (`customer_id`),
  ADD KEY `review2` (`strore_id`),
  ADD KEY `review3` (`order_id`);

--
-- Indexes for table `tb_store`
--
ALTER TABLE `tb_store`
  ADD PRIMARY KEY (`store_id`),
  ADD KEY `tb_owner` (`owner_id`);

--
-- Indexes for table `tb_tracking`
--
ALTER TABLE `tb_tracking`
  ADD PRIMARY KEY (`tracking_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `tb_user`
--
ALTER TABLE `tb_user`
  ADD PRIMARY KEY (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `tb_customer`
--
ALTER TABLE `tb_customer`
  MODIFY `customer_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `tb_design`
--
ALTER TABLE `tb_design`
  MODIFY `design_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `tb_details`
--
ALTER TABLE `tb_details`
  MODIFY `order_details_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT for table `tb_messege`
--
ALTER TABLE `tb_messege`
  MODIFY `message_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `tb_order`
--
ALTER TABLE `tb_order`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `tb_owner`
--
ALTER TABLE `tb_owner`
  MODIFY `owner_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `tb_product`
--
ALTER TABLE `tb_product`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `tb_review`
--
ALTER TABLE `tb_review`
  MODIFY `review_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `tb_store`
--
ALTER TABLE `tb_store`
  MODIFY `store_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `tb_tracking`
--
ALTER TABLE `tb_tracking`
  MODIFY `tracking_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `tb_user`
--
ALTER TABLE `tb_user`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `tb_customer`
--
ALTER TABLE `tb_customer`
  ADD CONSTRAINT `user` FOREIGN KEY (`user_id`) REFERENCES `tb_user` (`user_id`);

--
-- Constraints for table `tb_details`
--
ALTER TABLE `tb_details`
  ADD CONSTRAINT `order` FOREIGN KEY (`order_id`) REFERENCES `tb_order` (`order_id`),
  ADD CONSTRAINT `product` FOREIGN KEY (`product_id`) REFERENCES `tb_product` (`product_id`);

--
-- Constraints for table `tb_messege`
--
ALTER TABLE `tb_messege`
  ADD CONSTRAINT `owner` FOREIGN KEY (`owner_id`) REFERENCES `tb_owner` (`owner_id`),
  ADD CONSTRAINT `tb_messege_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `tb_order` (`order_id`),
  ADD CONSTRAINT `tb_messege_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `tb_customer` (`customer_id`);

--
-- Constraints for table `tb_order`
--
ALTER TABLE `tb_order`
  ADD CONSTRAINT `customer` FOREIGN KEY (`customer_id`) REFERENCES `tb_customer` (`customer_id`),
  ADD CONSTRAINT `store` FOREIGN KEY (`store_id`) REFERENCES `tb_store` (`store_id`);

--
-- Constraints for table `tb_owner`
--
ALTER TABLE `tb_owner`
  ADD CONSTRAINT `user1` FOREIGN KEY (`user_id`) REFERENCES `tb_user` (`user_id`);

--
-- Constraints for table `tb_product`
--
ALTER TABLE `tb_product`
  ADD CONSTRAINT `tb_product_ibfk_1` FOREIGN KEY (`store_id`) REFERENCES `tb_store` (`store_id`);

--
-- Constraints for table `tb_review`
--
ALTER TABLE `tb_review`
  ADD CONSTRAINT `review1` FOREIGN KEY (`customer_id`) REFERENCES `tb_customer` (`customer_id`),
  ADD CONSTRAINT `review2` FOREIGN KEY (`strore_id`) REFERENCES `tb_store` (`store_id`),
  ADD CONSTRAINT `review3` FOREIGN KEY (`order_id`) REFERENCES `tb_order` (`order_id`);

--
-- Constraints for table `tb_store`
--
ALTER TABLE `tb_store`
  ADD CONSTRAINT `tb_owner` FOREIGN KEY (`owner_id`) REFERENCES `tb_owner` (`owner_id`);

--
-- Constraints for table `tb_tracking`
--
ALTER TABLE `tb_tracking`
  ADD CONSTRAINT `tb_tracking_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `tb_order` (`order_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
