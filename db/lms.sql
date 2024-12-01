-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 30 Nov 2024 pada 16.36
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `lms`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `add_books`
--

CREATE TABLE `add_books` (
  `id` int(3) NOT NULL,
  `book_name` varchar(500) NOT NULL,
  `book_image` varchar(500) NOT NULL,
  `book_author_name` varchar(50) NOT NULL,
  `book_publisher_name` varchar(50) NOT NULL,
  `book_qty` varchar(20) NOT NULL,
  `available_qty` varchar(20) NOT NULL,
  `librarian_username` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `add_books`
--

INSERT INTO `add_books` (`id`, `book_name`, `book_image`, `book_author_name`, `book_publisher_name`, `book_qty`, `available_qty`, `librarian_username`) VALUES
(1, 'The Lord of The Rings', './books_image/1854a7ba301f580c16b33a1d5d42fa14lordoftherings.jpg', 'J. R. R. Tolkien', 'Houghton Mifflin', '2', '1', 'admin'),
(2, 'Harry Potter and the Chamber of Secrets', './books_image/d323fd70b6f0d218006672b5d718014charrypotter.jpg', 'J. K. Rowling', 'Bloomsbury', '3', '2', 'admin');

-- --------------------------------------------------------

--
-- Struktur dari tabel `issue_books`
--

CREATE TABLE `issue_books` (
  `id` int(5) NOT NULL,
  `student_name` varchar(100) NOT NULL,
  `student_email` varchar(100) NOT NULL,
  `book_name` varchar(100) NOT NULL,
  `book_issue_date` varchar(20) NOT NULL,
  `book_return_date` varchar(20) NOT NULL,
  `student_username` varchar(50) NOT NULL,
  `returned` varchar(3) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `issue_books`
--

INSERT INTO `issue_books` (`id`, `student_name`, `student_email`, `book_name`, `book_issue_date`, `book_return_date`, `student_username`, `returned`) VALUES
(4, 'Naufal Izzuddin', 'naufal@gmail.com', 'The Lord of The Rings', '2024-11-30', '2024-12-05', 'naufal', 'yes'),
(5, 'test test', 'test@gmail.com', 'Harry Potter and the Chamber of Secrets', '2024-11-30', '2024-12-03', 'test', 'no'),
(8, 'Naufal Izzuddin', 'naufal@gmail.com', 'The Lord of The Rings', '2024-11-30', '2024-12-06', 'naufal', 'no');

-- --------------------------------------------------------

--
-- Struktur dari tabel `librarian_registration`
--

CREATE TABLE `librarian_registration` (
  `id` int(5) NOT NULL,
  `firstname` varchar(50) NOT NULL,
  `lastname` varchar(50) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(50) NOT NULL,
  `email` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `librarian_registration`
--

INSERT INTO `librarian_registration` (`id`, `firstname`, `lastname`, `username`, `password`, `email`) VALUES
(1, 'Izzuddin', 'Taufik', 'admin', 'admin', 'izzuddin@gmail.com');

-- --------------------------------------------------------

--
-- Struktur dari tabel `messages`
--

CREATE TABLE `messages` (
  `id` int(5) NOT NULL,
  `src_username` varchar(50) NOT NULL,
  `dst_username` varchar(50) NOT NULL,
  `title` varchar(50) NOT NULL,
  `msg` varchar(1000) NOT NULL,
  `read_msg` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `messages`
--

INSERT INTO `messages` (`id`, `src_username`, `dst_username`, `title`, `msg`, `read_msg`) VALUES
(5, 'admin', 'naufal', 'Your borrow period due', 'Its been 2 days since deadline passed, please return the book immediately', 'no');

-- --------------------------------------------------------

--
-- Struktur dari tabel `student_registration`
--

CREATE TABLE `student_registration` (
  `id` int(5) NOT NULL,
  `firstname` varchar(50) NOT NULL,
  `lastname` varchar(50) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(50) NOT NULL,
  `email` varchar(50) NOT NULL,
  `status` varchar(3) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `student_registration`
--

INSERT INTO `student_registration` (`id`, `firstname`, `lastname`, `username`, `password`, `email`, `status`) VALUES
(3, 'Naufal', 'Izzuddin', 'naufal', 'naufal', 'naufal@gmail.com', 'yes'),
(5, 'test', 'test', 'test', 'test', 'test@gmail.com', 'yes');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `add_books`
--
ALTER TABLE `add_books`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `issue_books`
--
ALTER TABLE `issue_books`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `librarian_registration`
--
ALTER TABLE `librarian_registration`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `student_registration`
--
ALTER TABLE `student_registration`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `add_books`
--
ALTER TABLE `add_books`
  MODIFY `id` int(3) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `issue_books`
--
ALTER TABLE `issue_books`
  MODIFY `id` int(5) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `librarian_registration`
--
ALTER TABLE `librarian_registration`
  MODIFY `id` int(5) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(5) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `student_registration`
--
ALTER TABLE `student_registration`
  MODIFY `id` int(5) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
