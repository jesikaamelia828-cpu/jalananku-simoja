<?php session_start(); require_once '../config/database.php'; requireRole('petugas');
header('Location: index.php'); exit;
