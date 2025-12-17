<?php
// Skrip logout sederhana kita
include 'includes/db_connect.php'; // Ini juga memanggil session_start()
include 'includes/functions.php';

// Hapus semua variabel sesi
$_SESSION = array();

// Hancurkan sesi
session_destroy();

// Alihkan ke halaman login
redirect('login.php');
?>
