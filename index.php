<?php
// index.php – Entry point utama JalanAnku
session_start();
require_once 'config/database.php';

if (isLoggedIn()) {
    $r = $_SESSION['role'];
    header("Location: " . BASE_URL . "/$r/index.php");
} else {
    header("Location: " . BASE_URL . "/auth/login.php");
}
exit;
