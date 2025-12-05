<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once "../../connection.php";

// Ambil parameter
$method   = strtolower(trim($_GET['method'] ?? ''));
$order_id = isset($_GET['order']) ? intval($_GET['order']) : 0;

if (!in_array($method, ['qris', 'transfer'])) {
    die("❌ Metode pembayaran tidak valid (qris/transfer saja)");
}

if ($order_id <= 0) {
    die("❌ ID order tidak valid");
}

// Ambil order
$order_id_esc = intval($order_id);
$q = mysqli_query($connection, "SELECT * FROM orders_offline WHERE id = $order_id_esc LIMIT 1");

if (mysqli_num_rows($q) == 0) {
    die("❌ Order tidak ditemukan");
}

$order = mysqli_fetch_assoc($q);

// Generate VA jika belum ada
if (empty($order['va_id'])) {
    $new_va = "VA-" . strtoupper(substr(md5(uniqid()), 0, 10));
    $esc_va = mysqli_real_escape_string($connection, $new_va);

    mysqli_query($connection,"
        UPDATE orders_offline SET
        va_id = '$esc_va',
        updated_at = NOW()
        WHERE id = $order_id_esc
    ");

    $order['va_id'] = $new_va;
}

// Link QR (auto paid)
$qrLink = "http://laundryin.test/list_order/payment/pay_done.php?"
        . "method={$method}&id={$order['va_id']}&paid=1";

$qrUrl = "https://api.qrserver.com/v1/create-qr-code/?data=" . urlencode($qrLink) . "&size=250x250";
$qrBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($qrUrl));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Pembayaran Laundry</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <style>
body {
  font-family: 'Poppins', sans-serif;
  background: linear-gradient(135deg, #007bff, #00c6ff);
  display: flex;
  align-items: center;
  justify-content: center;
  height: 100vh;
  margin: 0;
  padding: 15px;
}

.card {
  background: #fff;
  border-radius: 20px;
  padding: 30px;
  width: 360px;
  max-width: 100%;
  text-align: center;
  box-shadow: 0 8px 25px rgba(0,0,0,0.1);
  animation: fadeIn 0.6s ease;
}

h2 { color: #333; font-weight: 600; margin-bottom: 10px; }

.va {
  font-size: 18px;
  font-weight: 700;
  color: #007bff;
  letter-spacing: 1px;
  margin-bottom: 10px;
}

.amount {
  font-size: 22px;
  color: #28a745;
  font-weight: 700;
  margin-bottom: 25px;
}

img {
  margin: 15px 0;
  border-radius: 10px;
  background: #fff;
  padding: 10px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
  width: 200px;
  height: 200px;
  object-fit: contain;
}

.status { margin-top: 15px; font-weight: 500; color: #666; }
.paid { color: #28a745; font-weight: 700; }

button {
  background: #007bff;
  color: #fff;
  border: none;
  padding: 12px 25px;
  border-radius: 10px;
  font-weight: 600;
  font-size: 15px;
  cursor: pointer;
  transition: all .3s;
  width: 100%;
  max-width: 250px;
}
button:hover { background: #0056b3; transform: scale(1.05); }

a.btn-later {
  display:block;
  margin-top:15px;
  padding:10px 20px;
  background:#6c757d;
  color:white;
  border-radius:10px;
  font-weight:600;
  text-decoration:none;
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(20px); }
  to { opacity: 1; transform: translateY(0); }
}

  </style>
</head>
<body>

  <div class="card">
    <h2>Pembayaran Laundry</h2>

    <div class="va">Nomor VA: <?= htmlspecialchars($order['va_id']) ?></div>

    <div class="amount">Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></div>

    <img src="<?= $qrBase64 ?>" alt="QR Code">

    <div class="status">Status: <span>Belum Dibayar</span></div>

    <form method="POST" action="pay_done.php?method=<?= $method ?>&id=<?= $order['va_id'] ?>&paid=1">
      <button type="submit">Bayar Manual</button>
    </form>

    <a class="btn-later" href="pay_done.php?method=<?= $method ?>&id=<?= $order['va_id'] ?>&paid=0">
      Bayar Nanti
    </a>
  </div>

</body>
</html>
