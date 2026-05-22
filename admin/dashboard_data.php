<?php
require_once '../config/koneksi.php';
require_admin();

header('Content-Type: application/json; charset=utf-8');

function fetch_count_json($koneksi, $sql) {
    $result = mysqli_query($koneksi, $sql);
    $row = $result ? mysqli_fetch_assoc($result) : ['total' => 0];
    return (int)($row['total'] ?? 0);
}

$data = [
    'counts' => [
        'users' => fetch_count_json($koneksi, "SELECT COUNT(*) AS total FROM users WHERE role = 'user'"),
        'booking' => fetch_count_json($koneksi, "SELECT COUNT(*) AS total FROM reservations"),
        'pending' => fetch_count_json($koneksi, "SELECT COUNT(*) AS total FROM reservations WHERE status = 'Menunggu'"),
        'paid' => fetch_count_json($koneksi, "SELECT COUNT(*) AS total FROM reservations WHERE status_bayar = 'Lunas'")
    ],
    'latest' => []
];

$result = mysqli_query($koneksi, "SELECT r.id, r.invoice_code, r.nama_pemesan, r.status, r.status_bayar, r.total_harga, r.created_at, m.nama AS motor_nama FROM reservations r INNER JOIN motor m ON m.id = r.motor_id ORDER BY r.created_at DESC LIMIT 8");
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $row['total_harga'] = rupiah($row['total_harga']);
        $data['latest'][] = $row;
    }
}

echo json_encode($data);
