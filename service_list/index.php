<?php
require_once "../connection.php";
ob_start();
session_start();
include "../sidebar.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$id = $_SESSION['user_id'];
// ambil data akun
$account_q = mysqli_query($connection, "SELECT * FROM account WHERE id = '$id' LIMIT 1");
$user = mysqli_fetch_assoc($account_q);

// price list default (per kg)
$price_list = [
    'Baju' => 10000,
    'Celana' => 9000,
    'Handuk' => 12000,
    'Jaket' => 15000,
    'Selimut' => 20000,
    'Karpet' => 25000,
    'Boneka' => 40000
];
$icons = [
    "Baju" => "fa-shirt",
    "Celana" => "fa-shirt", 
    "Handuk" => "fa-bed",
    "selimut" => "fa-bed",
    "Jaket" => "fa-vest",
    "Boneka" => "fa-paw",
    "karpet" => "fa-rug"
];
// fungsi generate kode order
function generateOrderCode($connection)
{
    $year = date('Y');
    $result = mysqli_query($connection, "SELECT MAX(id) AS last_id FROM orders_online");
    $data = mysqli_fetch_assoc($result);
    $next_id = ($data['last_id'] ?? 0) + 1;
    return sprintf("ONL-%s-%04d", $year, $next_id);
}

$message = '';
$success = false;
$payment_link = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ambil input
    $account_id = $_SESSION['user_id'];
    $service_type = mysqli_real_escape_string($connection, $_POST['service_type'] ?? 'Laundry Kiloan');
    $cart_json_raw = $_POST['cart_json'] ?? '';
    $payment_method = mysqli_real_escape_string($connection, $_POST['payment_method'] ?? 'cash');
    $note = mysqli_real_escape_string($connection, $_POST['note'] ?? '');

    // decode cart
    $cart = json_decode($cart_json_raw, true);
    if (!is_array($cart) || count($cart) === 0) {
        $message = "Cart kosong — tidak ada data untuk disimpan.";
    } else {
        // hitung total dan total berat (qty => kg)
// hitung total dan total berat (qty => kg)
$total_amount = 0;      // <-- WAJIB DITAMBAHKAN
$total_weight = 0;

// ======== Penambahan biaya service express ========= //
$express_extra = 0;

switch ($service_type) {
    case "express_2":
        $express_extra = 5000;
        break;
    case "express_1":
        $express_extra = 8000;
        break;
    case "express_3jam":
        $express_extra = 15000;
        break;
}

$total_amount += $express_extra;  // express fee MASUK di sini
        $total_weight = 0;
        $order_detail_arr = [];

        foreach ($cart as $item_name => $it) {
            // item may be stored as object with price and qty
            $qty = isset($it['qty']) ? intval($it['qty']) : 0;
            $price = isset($it['price']) ? floatval($it['price']) : 0;

            // simple validation: jika price tidak disediakan, coba ambil dari price_list
            global $price_list;
            if ($price <= 0 && isset($price_list[$item_name])) {
                $price = $price_list[$item_name];
            }

            $subtotal = $qty * $price;
            $total_amount += $subtotal;
            $total_weight += $qty;

            $order_detail_arr[] = [
                'item' => $item_name,
                'qty' => $qty,
                'price' => $price,
                'subtotal' => $subtotal
            ];
        }

        // siapkan data customer
        $customer_name = mysqli_real_escape_string($connection, $user['nama'] ?? '');
        $customer_phone = mysqli_real_escape_string($connection, $user['no_hp'] ?? '');
        $customer_address = mysqli_real_escape_string($connection, $user['alamat'] ?? '');

        $order_code = generateOrderCode($connection);
        $received_date = date('Y-m-d H:i:s');
        // ======== Lama waktu pengerjaan ========= //
if ($service_type === "regular") {
    $due_date = date('Y-m-d H:i:s', strtotime('+3 days'));
} elseif ($service_type === "express_2") {
    $due_date = date('Y-m-d H:i:s', strtotime('+2 days'));
} elseif ($service_type === "express_1") {
    $due_date = date('Y-m-d H:i:s', strtotime('+1 days'));
} elseif ($service_type === "express_3jam") {
    $due_date = date('Y-m-d H:i:s', strtotime('+3 hours'));
}

        $status = 'pending';
        $payment_status = 'unpaid';

        $order_detail_json = mysqli_real_escape_string($connection, json_encode($order_detail_arr));

        // insert ke DB
        $insert_sql = "
            INSERT INTO orders_online
            (order_code, account_id, received_date, due_date, status, service_type, weight, total_amount, order_detail, payment_status, payment_method, note, created_at, updated_at, customer_name, customer_phone, customer_address)
            VALUES
            ('$order_code', '$account_id', '$received_date', '$due_date', '$status', '$service_type', '$total_weight', '$total_amount', '$order_detail_json', '$payment_status', '$payment_method', '$note', NOW(), NOW(), '$customer_name', '$customer_phone', '$customer_address')
        ";

        $insert = mysqli_query($connection, $insert_sql);

        if ($insert) {
            $success = true;
            $message = "Order berhasil dibuat dengan kode: $order_code";
            $order_id = mysqli_insert_id($connection);

            // jika pembayaran QRIS atau Transfer => generate VA dan simpan
            if (in_array(strtolower($payment_method), ['qris', 'transfer'])) {
                $paymentDir = __DIR__ . '/../payment';
                $file = $paymentDir . '/data.json';

                if (!is_dir($paymentDir))
                    mkdir($paymentDir, 0777, true);
                if (!file_exists($file))
                    file_put_contents($file, '{}');

                $data = json_decode(file_get_contents($file), true) ?: [];

                $va_id = uniqid();
                $va_number = 'VA-' . strtoupper(substr(md5($va_id), 0, 6));

                $data[$va_id] = [
                    'order_id' => $order_id,
                    'va' => $va_number,
                    'amount' => $total_amount,
                    'status' => 'pending',
                    'created_at' => time()
                ];

                file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT));
                $va_safe = mysqli_real_escape_string($connection, $va_id);
                mysqli_query($connection, "UPDATE orders_online SET va_id='$va_safe' WHERE id=$order_id LIMIT 1");

                // buat link pembayaran (relatif)
                $base = ($_SERVER['REQUEST_SCHEME'] ?? 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']);
                $payment_link = "$base/../payment/pay.php?id=$va_id&order=$order_id";

                // sweetalert & redirect to payment page
                echo "
<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
<script>
    Swal.fire({
        title: 'Sedang memproses pesanan...',
        html: 'Mengalihkan ke halaman pembayaran. Mohon tunggu...',
        allowOutsideClick: false,
        showConfirmButton: false,
        willOpen: () => {
            const loader = document.createElement('div');
            loader.style.width = '48px';
            loader.style.height = '48px';
            loader.style.border = '4px solid rgba(0,0,0,0.08)';
            loader.style.borderTopColor = '#2563eb';
            loader.style.borderRadius = '50%';
            loader.style.margin = '12px auto';
            loader.style.animation = 'spin 0.8s linear infinite';
            Swal.getHtmlContainer().appendChild(loader);
            const style = document.createElement('style');
            style.innerHTML = '@keyframes spin {0%{transform:rotate(0)}100%{transform:rotate(360deg)}}';
            document.head.appendChild(style);
        }
    });
    setTimeout(() => { window.location.href = '" . addslashes($payment_link) . "'; }, 1400);
</script>
";
                exit;
            }

            // jika bukan payment_link, redirect kembali supaya tidak double submit
            header("Location: " . $_SERVER['REQUEST_URI']);
            exit;
        } else {
            $message = "Gagal menyimpan pesanan: " . mysqli_error($connection);
        }
    }
}

// =======================
// ambil riwayat orders_online user
// =======================
$order_query = mysqli_query($connection, "
    SELECT 
        id,
        order_code,
        va_id,
        account_id,
        received_date,
        due_date,
        status,
        service_type,
        weight,
        total_amount,
        order_detail,
        payment_status,
        payment_method,
        note,
        created_at,
        updated_at,
        customer_name,
        customer_phone,
        customer_address
    FROM orders_online
    WHERE account_id = '$id'
    ORDER BY created_at DESC
");

ob_end_flush();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Create Order Laundry</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg: #f5f7ff;
            --primary: #1a73e8;
            --card: #ffffff;
            --muted: #6b7280;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Poppins', sans-serif
        }

        body {
            background: var(--bg);
            display: flex;
            min-height: 100vh;
            color: #111
        }

        /* page layout */
        .page {
            flex: 1;
            padding: 40px;
            overflow-y: auto;
        }

        .layout {
            display: flex;
            gap: 22px;
            align-items: flex-start;
        }

        /* left column (form) */
        .form-box {
            width: 420px;
            background: var(--card);
            padding: 20px;
            border-radius: 14px;
            box-shadow: 0 8px 24px rgba(2, 6, 23, 0.06);
        }

        .form-box h2 {
            color: var(--primary);
            font-size: 20px;
            margin-bottom: 12px
        }

        label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            color: #334155
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 10px 12px;
            border-radius: 10px;
            border: 1px solid #e6eefc;
            background: #fbfdff;
            margin-bottom: 12px;
            font-size: 14px;
        }

        button.primary {
            background: var(--primary);
            color: #fff;
            border: none;
            padding: 11px 14px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 700;
            width: 100%;
        }

        /* right column (catalog + cart) */
        .right {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .category-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
            gap: 12px;
        }

        .category-item {
            background: #fff;
            border-radius: 12px;
            padding: 12px;
            text-align: center;
            box-shadow: 0 6px 18px rgba(2, 6, 23, 0.04);
            cursor: pointer;
            transition: transform .15s ease;
        }

        .category-item:hover {
            transform: translateY(-6px)
        }

        .category-item i {
            font-size: 28px;
            color: var(--primary);
            margin-bottom: 8px;
            display: block
        }

        .category-item .price {
            display: block;
            color: var(--muted);
            font-weight: 600;
            margin-top: 6px
        }

        .order-box {
            background: #fff;
            padding: 14px;
            border-radius: 12px;
            box-shadow: 0 6px 18px rgba(2, 6, 23, 0.04);
        }

        .order-box h3 {
            font-size: 16px;
            margin-bottom: 10px;
            color: #0f172a
        }

        .order-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px dashed #f1f5f9
        }

        .order-row:last-child {
            border-bottom: none
        }

        .qty {
            display: flex;
            align-items: center;
            gap: 8px
        }

        .qty button {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            border: none;
            background: #eef2ff;
            cursor: pointer
        }

        .total {
            margin-top: 12px;
            font-weight: 800;
            font-size: 16px
        }

        /* order history full width block */
        .history {
            margin-top: 18px;
        }

        .history .card {
            background: #fff;
            padding: 18px;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(2, 6, 23, 0.06)
        }

        .history h2 {
            font-size: 18px;
            margin-bottom: 12px;
            color: #0f172a
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px
        }

        th,
        td {
            padding: 10px 12px;
            border-bottom: 1px solid #f1f5f9;
            text-align: left
        }

        th {
            background: linear-gradient(180deg, #dbeafe, #bfdbfe);
            color: #042b6b;
            font-weight: 700
        }

        .status-badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 10px;
            font-weight: 700;
            text-transform: capitalize
        }

        .status-badge.unpaid {
            background: #fff0f0;
            color: #b22222
        }

        .status-badge.paid {
            background: #ecfdf5;
            color: #047857
        }

        .status-badge.pending {
            background: #fffbeb;
            color: #7c4d0a
        }

        .clickable-badge {
            cursor: pointer;
            text-decoration: none;
            color: inherit
        }

        /* responsive */
        @media (max-width: 980px) {
            .layout {
                flex-direction: column
            }

            .form-box {
                width: 100%
            }
        }
    </style>
</head>

<body>
    <div class="page">
        <div class="layout">
            <!-- FORM / CHECKOUT LEFT -->
            <div class="form-box">
                <h2><i class="fa-solid fa-basket-shopping"></i> Buat Order Laundry</h2>

                <form id="orderForm" method="POST" action="">
<input type="hidden" name="express_fee" id="express_fee">
<input type="hidden" name="total_amount" id="total_amount">

<label>Customer Name</label>
<input type="text" name="customer_name" 
       value="<?php echo htmlspecialchars($user['nama'] ?? ''); ?>" readonly>

<label>No Telepon</label>
<input type="text" name="customer_phone" 
       value="<?php echo htmlspecialchars($user['no_hp'] ?? ''); ?>" readonly>

<label>Alamat</label>
<input type="text" name="customer_address" 
       value="<?php echo htmlspecialchars($user['alamat'] ?? ''); ?>" readonly>

<label>Service</label>
<select name="service_type" id="service_type" required onchange="updateServiceType()">
    <option value="">-- Pilih Jenis Service --</option>
    <option value="regular">Regular (3 hari)</option>
    <option value="express_2">Express 2 hari (+5000)</option>
    <option value="express_1">Express 1 hari (+8000)</option>
    <option value="express_3jam">Express 3 Jam (+15000)</option>
</select>


                    <label>Metode Pembayaran</label>
                    <select name="payment_method" required>
                        <option value="qris">QRIS</option>
                        <option value="transfer">Transfer</option>
                    </select>

                    <label>Catatan (optional)</label>
                    <textarea name="note" rows="3" placeholder="Contoh: Jemput jam 09.00"></textarea>

                    <!-- hidden cart json -->
                    <input type="hidden" name="cart_json" id="cart_json">


                    <div style="margin-top:8px">
                        <button type="button" class="primary" onclick="submitOrder()">Checkout & Simpan</button>
                    </div>
                </form>

                <?php if ($message): ?>
                    <p style="margin-top:12px;color:<?php echo $success ? '#0a7f3a' : '#b22222' ?>">
                        <?php echo htmlspecialchars($message) ?></p>
                <?php endif; ?>
            </div>

            <!-- RIGHT: CATALOG + CART -->
            <div class="right">
                <div>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
                        <h3 style="margin:0">Pilih Item</h3>
                        <div style="color:var(--muted);font-weight:700">Harga per Kg</div>
                    </div>

<div class="category-grid">
    <?php foreach ($price_list as $name => $p): 
        $icon = $icons[$name] ?? "fa-box"; // default ikon kalau tidak ada
    ?>
        <div class="category-item"
            onclick="addItem('<?php echo addslashes($name) ?>', <?php echo (int) $p ?>)">
            
            <i class="fa-solid <?php echo $icon ?>"></i>

            <div style="font-weight:700"><?php echo htmlspecialchars($name) ?></div>
            <div class="price">Rp <?php echo number_format($p, 0, ',', '.') ?>/kg</div>
        </div>
    <?php endforeach; ?>
</div>
                </div>

                <div class="order-box" style="margin-top:6px">
                    <h3>Keranjang</h3>
                    <div id="orderList"></div>
                    <div>Total Barang: <span id="totalHarga">Rp 0</span></div>
<div>Biaya Express: <span id="expressFeeText">Rp 0</span></div>
<hr>
<div style="font-weight:bold">Total Akhir: <span id="finalTotalText">Rp 0</span></div>
                </div>
            </div>
        </div>

        <!-- HISTORY -->
        <div class="history">
            <div class="card">
                <h2><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Order Anda</h2>

                <?php if (mysqli_num_rows($order_query) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Layanan</th>
                                <th>Items (detail)</th>
                                <th>Berat (Kg)</th>
                                <th>Total (Rp)</th>
                                <th>Status</th>
                                <th>Pembayaran</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($order_query)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['order_code']) ?></td>
                                    <td><?php echo htmlspecialchars($row['service_type']) ?></td>
                                    <td>
                                        <?php
                                        $details = json_decode($row['order_detail'], true);
                                        if (is_array($details)):
                                            foreach ($details as $d) {
                                                echo htmlspecialchars($d['qty']) . "kg × " . htmlspecialchars($d['item']) . " (Rp " . number_format($d['price'], 0, ',', '.') . ")<br>";
                                            }
                                        else:
                                            echo '-';
                                        endif;
                                        ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['weight']) ?></td>
                                    <td>Rp <?php echo number_format($row['total_amount'], 0, ',', '.') ?></td>
                                    <td><span
                                            class="status-badge <?php echo strtolower($row['status']) ?>"><?php echo htmlspecialchars($row['status']) ?></span>
                                    </td>
                                    <td>
                                        <?php if ($row['payment_status'] === 'unpaid'): ?>
                                            <a class="clickable-badge status-badge unpaid"
                                                href="../payment/pay.php?id=<?php echo urlencode($row['va_id']) ?>&order=<?php echo $row['id'] ?>"
                                                style="text-decoration:none">unpaid</a>
                                        <?php else: ?>
                                            <span class="status-badge paid">paid</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['created_at']) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="color:#6b7280">Belum ada orderan yang dibuat.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // cart structure: { "Baju": {qty:2, price:10000}, ... }
    let expressFee = 0;
    let cart = {};

    function addItem(name, price) {
        if (!cart[name]) cart[name] = { qty: 1, price: price };
        else cart[name].qty += 1;
        renderCart();
    }

    function changeQty(name, diff) {
        if (!cart[name]) return;
        cart[name].qty += diff;
        if (cart[name].qty <= 0) delete cart[name];
        renderCart();
    }

    // -----------------------------
    // EXPRESS HANDLER
    // -----------------------------
    function updateServiceType() {
        const value = document.getElementById("service_type").value;

        if (value === "regular") expressFee = 0;
        else if (value === "express_2") expressFee = 5000;
        else if (value === "express_1") expressFee = 8000;
        else if (value === "express_3jam") expressFee = 15000;

        renderCart(); // update total
    }

    // -----------------------------
    // RENDER CART + TOTAL EXPRESS
    // -----------------------------
    function renderCart() {
        const list = document.getElementById('orderList');
        list.innerHTML = '';
        let total = 0;

        if (Object.keys(cart).length === 0) {
            list.innerHTML = '<div style="color:#6b7280">Keranjang kosong</div>';
            document.getElementById('totalHarga').innerText = '0';
            document.getElementById('expressFeeText').innerText = "Rp 0";
            document.getElementById('finalTotalText').innerText = "Rp 0";
            return;
        }

        for (const name in cart) {
            const it = cart[name];
            const subtotal = it.qty * it.price;
            total += subtotal;

            const row = document.createElement('div');
            row.className = 'order-row';
            row.innerHTML = `
                <div>
                    <div style="font-weight:700">${name}</div>
                    <div style="font-size:13px;color:#6b7280">
                        Rp ${numberWithDot(it.price)} /kg 
                        — subtotal Rp ${numberWithDot(subtotal)}
                    </div>
                </div>
                <div class="qty">
                    <button onclick="changeQty('${escapeJs(name)}', -1)">-</button>
                    <div style="min-width:26px;text-align:center">${it.qty}</div>
                    <button onclick="changeQty('${escapeJs(name)}', 1)">+</button>
                </div>
            `;
            list.appendChild(row);
        }

        // Total barang saja
        document.getElementById('totalHarga').innerText = "Rp " + numberWithDot(total);

        // Tampilkan biaya express
        document.getElementById('expressFeeText').innerText = "Rp " + numberWithDot(expressFee);

        // Final total = barang + express
        const finalTotal = total + expressFee;
        document.getElementById('finalTotalText').innerText = "Rp " + numberWithDot(finalTotal);
    }

    // -----------------------------
    // UTIL
    // -----------------------------
    function numberWithDot(x) {
        return x.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    }

    function escapeJs(s) {
        return s.replace(/'/g, "\\'").replace(/"/g, '\"');
    }

    // -----------------------------
    // SUBMIT ORDER → BACKEND
    // -----------------------------

function submitOrder() {
    if (Object.keys(cart).length === 0) {
        Swal.fire({
            icon: 'error',
            title: 'Keranjang Kosong',
            text: 'Tambahkan item terlebih dahulu sebelum checkout.'
        });
        return;
    }

    // hitung total barang
    let totalBarang = 0;
    for (const name in cart) {
        totalBarang += cart[name].qty * cart[name].price;
    }
    let finalTotal = totalBarang + expressFee;

    document.getElementById("cart_json").value = JSON.stringify(cart);
    document.getElementById("express_fee").value = expressFee;
    document.getElementById("total_amount").value = finalTotal;

    Swal.fire({
        title: "Konfirmasi Checkout",
        html: `
            Total Barang: <b>Rp ${numberWithDot(totalBarang)}</b><br>
            Biaya Express: <b>Rp ${numberWithDot(expressFee)}</b><br>
            <hr>
            Total Akhir: <b style="font-size:18px">Rp ${numberWithDot(finalTotal)}</b>
        `,
        icon: "question",
        showCancelButton: true,
        confirmButtonColor: "#2563eb",
        cancelButtonColor: "#6b7280",
        confirmButtonText: "Ya, Checkout!"
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById("orderForm").submit();
        }
    });
}
    // init
    renderCart();
</script>

</body>

</html>