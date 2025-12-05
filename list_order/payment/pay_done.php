<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once "../../connection.php";

// Default values agar HTML tidak error
$autoPay = false;
$order = [
    "order_code" => "-",
    "total_amount" => 0
];


// Ambil parameter
$method = strtolower($_GET['method'] ?? '');
$id     = $_GET['id'] ?? null;
$paid   = intval($_GET['paid'] ?? 0);

// Validasi metode
if (!in_array($method, ['cash', 'qris', 'transfer'])) {
    $error = "Metode pembayaran tidak valid";
    goto RENDER;
}

if ($paid !== 1) {
    $error = "Pembayaran belum dikonfirmasi";
    goto RENDER;
}



// -----------------------------
// CASE 1 → CASH (ID = order_id)
// -----------------------------
// -----------------------------
// CASE 1 → CASH (ID = order_id)
// -----------------------------
if ($method === 'cash') {

    if (!is_numeric($id)) {
        $error = "ID order harus berupa angka";
        goto RENDER;
    }

    $order_id = intval($id);

    $q = mysqli_query($connection, "
        SELECT * FROM orders_offline 
        WHERE id = $order_id LIMIT 1
    ");

    if (mysqli_num_rows($q) === 0) {
        $error = "Order tidak ditemukan";
        goto RENDER;
    }

    $order = mysqli_fetch_assoc($q);

    // Jika total_amount kosong → hitung ulang dari order_items
    if (empty($order['total_amount']) || $order['total_amount'] == 0) {

        $items = mysqli_query($connection, "
            SELECT SUM(qty * price) AS total
            FROM order_items
            WHERE order_id = $order_id
        ");

        $row = mysqli_fetch_assoc($items);
        $order['total_amount'] = intval($row['total'] ?? 0);

        // update total + status paid
        mysqli_query($connection, "
            UPDATE orders_offline SET
                total_amount = {$order['total_amount']},
                payment_status = 'paid',
                status = 'pending',
                updated_at = NOW()
            WHERE id = $order_id
        ");

    } else {

        // Kalau total sudah ada → tetap update payment_status = 1
        mysqli_query($connection, "
            UPDATE orders_offline SET
                payment_status = 'paid',
                status = 'pending',
                updated_at = NOW()
            WHERE id = $order_id
        ");
    }

    $autoPay = true;
    goto RENDER;
}




// -------------------------------------------------
// CASE 2 → QRIS / TRANSFER (ID = va_id)
// -------------------------------------------------
$va_id = $id;

$q = mysqli_query($connection, "
    SELECT * FROM orders_offline 
    WHERE va_id = '$va_id' LIMIT 1
");

if (mysqli_num_rows($q) === 0) {
    $error = "Order QRIS tidak ditemukan";
    goto RENDER;
}

$order = mysqli_fetch_assoc($q);

// Update pembayaran sukses
mysqli_query($connection, "
    UPDATE orders_offline SET
        payment_status = 'paid',
        status = 'pending',
        updated_at = NOW()
    WHERE va_id = '$va_id'
");

$autoPay = true;



// ================================
// RENDER HTML DI BAWAH
// ================================
RENDER:
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title><?= isset($error) ? "Pembayaran Gagal" : ($autoPay ? "Pembayaran Berhasil" : "Pembayaran Ditunda") ?></title>

<script>
setTimeout(() => { window.location.href = "../index.php"; }, 2500);
</script>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">

<style>
    body {
      font-family: 'Poppins', sans-serif;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      background: <?= $autoPay ? "linear-gradient(135deg, #00b09b, #96c93d)" : "linear-gradient(135deg, #b5b5b5, #e0e0e0)" ?>;
      color: white;
      text-align: center;
      flex-direction: column;
      animation: fadeIn 0.5s ease-in-out;
    }
    .icon {
      font-size: 80px;
      margin-bottom: 20px;
      animation: pop 0.5s ease;
      opacity: 0.9;
    }
    h1 { margin: 0; font-size: 28px; }
    p { font-size: 16px; margin-top: 8px; opacity: 0.9; }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }
    @keyframes pop {
      0% { transform: scale(0); }
      80% { transform: scale(1.2); }
    }
</style>
</head>

<body>

<div class="card">

    <?php if (isset($error)) : ?>
        <div class="icon">❌</div>
        <h1>Pembayaran Gagal</h1>
        <p><?= $error ?></p>

    <?php elseif ($autoPay) : ?>
        <div class="icon">✅</div>
        <h1>Pembayaran Berhasil!</h1>
        <p>Order ID: <b><?= $order['order_code'] ?></b></p>
        <p>Total: <b>Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></b></p>

    <?php else : ?>
        <div class="icon">⏳</div>
        <h1>Menunggu Pembayaran</h1>
        <p>Order ID: <b><?= $order['order_code'] ?></b></p>
        <p>Total: <b>Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></b></p>
    <?php endif; ?>

    <p>Anda akan diarahkan...</p>

</div>

</body>
</html>
