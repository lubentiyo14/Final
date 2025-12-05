<?php
require_once "../connection.php";
header('Content-Type: application/json');

if (!isset($_POST['id']) || !isset($_POST['status']) || !isset($_POST['source'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid request"
    ]);
    exit;
}

$id = intval($_POST['id']);
$status = $_POST['status'];
$source = $_POST['source'];

// Tentukan tabel berdasarkan source
$table = ($source === "offline") ? "orders_offline" : "orders_online";

// Gunakan prepared statement agar aman
$stmt = $connection->prepare("UPDATE $table SET status=? WHERE id=?");
$stmt->bind_param("si", $status, $id);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Status berhasil diperbarui!"
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Gagal memperbarui status"
    ]);
}

$stmt->close();
