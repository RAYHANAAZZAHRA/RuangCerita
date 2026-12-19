<?php
require_once 'config.php';

// Wajib login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id   = (int) $_SESSION['user_id'];
$role      = $_SESSION['role'] ?? 'penyampai_lara';
$cerita_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($cerita_id <= 0) {
    header("Location: index.php");
    exit;
}

// Admin boleh hapus cerita siapa saja; Penyampai Lara hanya boleh hapus ceritanya sendiri
if ($role === 'admin') {
    $stmt = $conn->prepare("DELETE FROM cerita WHERE id = ?");
    $stmt->bind_param("i", $cerita_id);
} else {
    $stmt = $conn->prepare("DELETE FROM cerita WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $cerita_id, $user_id);
}

$stmt->execute();
$stmt->close();

header("Location: index.php");
exit;