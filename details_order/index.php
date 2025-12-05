<?php
require_once "../connection.php";
session_start();
include "../sidebar.php";

// Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$order_id = $_GET['id'] ?? 0;

// QUERY gabungan offline + online
$orderQuery = mysqli_query($connection,
    "(
        SELECT 
            o.id,
            o.order_code,
            o.va_id,
            o.account_id,
            o.created_at,
            o.updated_at,
            o.status,
            o.payment_method,
            o.payment_status,
            o.order_detail AS detail_json,
            o.total_amount AS total_price,
            o.weight AS total_weight,
            a.nama AS acc_nama,
            a.alamat AS acc_alamat,
            a.no_hp AS acc_hp,
            o.customer_name,
            o.customer_phone,
            o.customer_address,
            'online' AS source
        FROM orders_online o
        JOIN account a ON o.account_id = a.id
        WHERE o.id = '$order_id'
    )
    UNION
    (
        SELECT 
            o.id,
            o.order_code,
            o.va_id,
            o.account_id,
            o.created_at,
            o.updated_at,
            o.status,
            o.payment_method,
            o.payment_status,
            o.order_detail AS detail_json,
            o.total_amount AS total_price,
            o.weight AS total_weight,
            a.nama AS acc_nama,
            a.alamat AS acc_alamat,
            a.no_hp AS acc_hp,
            o.customer_name,
            o.customer_phone,
            o.customer_address,
            'offline' AS source
        FROM orders_offline o
        JOIN account a ON o.account_id = a.id
        WHERE o.id = '$order_id'
    )
    LIMIT 1"
);

$order = mysqli_fetch_assoc($orderQuery);

if (!$order) {
    die("<h2 style='color:red;margin:30px;'>Order tidak ditemukan!</h2>");
}

// Detail item (JSON)
$items = json_decode($order['detail_json'], true);
if (!is_array($items)) {
    $items = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Detail</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">

    <style>
        body {
            display: flex;
            background: #f3f4f6;
        }
        .content-wrapper {
            padding: 20px;
            min-height: 100vh;
            justify-content: left;
        }
    </style>
</head>

<body>

<div class="content-wrapper">

    <div class="max-w-5xl mx-auto bg-white shadow-xl rounded-2xl p-8">

        <h1 class="text-3xl font-bold text-blue-600 mb-6">
            Order Details #<?= htmlspecialchars($order['order_code']) ?>
        </h1>

        <!-- GRID INFO -->
        <div class="grid grid-cols-2 gap-6 mb-6">

            <!-- CUSTOMER -->
            <div class="p-5 bg-gray-50 rounded-xl border">
                <h2 class="text-lg font-semibold text-gray-700">Customer Info</h2>
                <p class="mt-2 text-gray-600"><b>Name:</b> <?= htmlspecialchars($order['customer_name']) ?></p>
                <p class="text-gray-600"><b>Phone:</b> <?= htmlspecialchars($order['customer_phone']) ?></p>
                <p class="text-gray-600"><b>Address:</b> <?= htmlspecialchars($order['customer_address']) ?></p>
            </div>

            <!-- ORDER -->
            <div class="p-5 bg-gray-50 rounded-xl border">
                <h2 class="text-lg font-semibold text-gray-700">Order Info</h2>
                <p class="mt-2 text-gray-600"><b>ID:</b> <?= $order['id'] ?></p>
                <p class="text-gray-600"><b>Created:</b> <?= $order['created_at'] ?></p>
                <p class="text-gray-600">
                    <b>Status:</b>
                    <span class="font-semibold text-green-600"><?= htmlspecialchars($order['status']) ?></span>
                </p>
                <p class="text-gray-600"><b>Source:</b> <?= strtoupper($order['source']) ?></p>
            </div>

        </div>

        <!-- ITEMS TABLE -->
        <h2 class="text-xl font-semibold text-gray-700 mb-3">Items</h2>

        <table class="w-full text-left border-collapse rounded-xl shadow overflow-hidden">
            <thead class="bg-blue-600 text-white">
                <tr>
                    <th class="p-3">Item</th>
                    <th class="p-3 text-center">Qty</th>
                    <th class="p-3 text-center">Price</th>
                    <th class="p-3 text-center">Subtotal</th>
                </tr>
            </thead>

            <tbody>
            <?php if (count($items)): ?>
                <?php foreach ($items as $i): ?>
                    <tr class="border-b">
                        <td class="p-3"><?= htmlspecialchars($i['item']) ?></td>
                        <td class="p-3 text-center"><?= $i['qty'] ?></td>
                        <td class="p-3 text-center">Rp <?= number_format($i['price'], 0, ',', '.') ?></td>
                        <td class="p-3 text-center font-bold">
                            Rp <?= number_format($i['subtotal'], 0, ',', '.') ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" class="p-4 text-center text-gray-500">No items found.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>

        <!-- TOTAL BOX -->
        <div class="mt-6 p-5 bg-gray-50 rounded-xl border text-right">
            <p class="text-lg text-gray-700"><b>Total Weight:</b> <?= $order['total_weight'] ?> kg</p>
            <p class="text-2xl font-bold text-blue-600">
                Rp <?= number_format($order['total_price'], 0, ',', '.') ?>
            </p>
        </div>

        <!-- PAYMENT -->
        <div class="mt-8 p-6 bg-white border rounded-2xl shadow">
            <h2 class="text-2xl font-semibold text-gray-800">Payment</h2>
            <p class="text-gray-600 mt-2"><b>Method:</b> <?= htmlspecialchars($order['payment_method']) ?></p>
            <p class="text-gray-600">
                <b>Status:</b>
                <span class="font-bold text-green-600"><?= htmlspecialchars($order['payment_status']) ?></span>
            </p>

            <?php if (!empty($order['va_id'])): ?>
                <p class="text-gray-600"><b>VA ID:</b> <?= $order['va_id'] ?></p>
            <?php endif; ?>

            <a href="../list_order/index.php" class="mt-4 inline-block px-5 py-3 bg-blue-600 text-white rounded-xl hover:bg-blue-700">
                Back to Orders
            </a>
        </div>

    </div>

</div>

</body>
</html>
