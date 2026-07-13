<?php
session_start();
require_once '../config/database.php';
header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    echo json_encode(['ok' => false, 'msg' => 'Silakan login terlebih dahulu']);
    exit;
}

$my_id = intval($_SESSION['user_id']);
$action = $_GET['action'] ?? '';

if ($action === 'send') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['ok' => false, 'msg' => 'Metode request tidak valid']);
        exit;
    }
    
    $penerima_id = intval($_POST['penerima_id'] ?? 0);
    $pesan       = trim($_POST['pesan'] ?? '');
    
    if (!$penerima_id || $pesan === '') {
        echo json_encode(['ok' => false, 'msg' => 'Pesan atau penerima tidak boleh kosong']);
        exit;
    }
    
    // Cek apakah penerima ada di database
    $check_user = $conn->query("SELECT id FROM tb_pengguna WHERE id = $penerima_id")->fetch_assoc();
    if (!$check_user) {
        echo json_encode(['ok' => false, 'msg' => 'Penerima tidak ditemukan']);
        exit;
    }
    
    $pesan_esc = mysqli_real_escape_string($conn, $pesan);
    $q = $conn->query("INSERT INTO tb_chat (id_pengirim, id_penerima, pesan) VALUES ($my_id, $penerima_id, '$pesan_esc')");
    
    if ($q) {
        echo json_encode(['ok' => true, 'msg' => 'Pesan terkirim']);
    } else {
        echo json_encode(['ok' => false, 'msg' => 'Gagal menyimpan pesan: ' . $conn->error]);
    }
    exit;
} 

elseif ($action === 'get') {
    $contact_id = intval($_GET['contact_id'] ?? 0);
    if (!$contact_id) {
        echo json_encode(['ok' => false, 'msg' => 'Contact ID tidak valid']);
        exit;
    }
    
    // Tandai pesan dari contact_id ke saya sebagai sudah dibaca (is_read=1)
    $conn->query("UPDATE tb_chat SET is_read = 1 WHERE id_pengirim = $contact_id AND id_penerima = $my_id AND is_read = 0");
    
    // Tarik semua history chat pengirim-penerima
    $chats = $conn->query("
        SELECT c.*, p.nama pengirim_nama
        FROM tb_chat c
        LEFT JOIN tb_pengguna p ON c.id_pengirim = p.id
        WHERE (c.id_pengirim = $my_id AND c.id_penerima = $contact_id)
           OR (c.id_pengirim = $contact_id AND c.id_penerima = $my_id)
        ORDER BY c.created_at ASC
    ")->fetch_all(MYSQLI_ASSOC);
    
    $formatted = [];
    foreach ($chats as $ch) {
        $formatted[] = [
            'id'          => intval($ch['id']),
            'is_me'       => intval($ch['id_pengirim']) === $my_id,
            'pesan'       => htmlspecialchars($ch['pesan']),
            'waktu'       => date('H:i', strtotime($ch['created_at'])),
            'tgl_indo'    => tglIndo($ch['created_at'])
        ];
    }
    
    echo json_encode(['ok' => true, 'data' => $formatted]);
    exit;
}

else {
    echo json_encode(['ok' => false, 'msg' => 'Aksi tidak dikenal']);
    exit;
}
