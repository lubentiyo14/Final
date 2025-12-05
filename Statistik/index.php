<?php
session_start();
require_once "../connection.php";
include "../sidebar.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$id = $_SESSION['user_id'];
$query = mysqli_query($connection, "SELECT * FROM account WHERE id='$id'");
$user = mysqli_fetch_assoc($query);

// ===================== FILTER ==========================
$search = $_GET['search'] ?? "";
$from   = $_GET['from'] ?? "";
$to     = $_GET['to'] ?? "";

// ===================== MAIN TABLE QUERY ==========================
$sql = "
    SELECT * FROM (
        SELECT 
            order_code, created_at, service_type, weight, total_amount, payment_status
        FROM orders_offline

        UNION ALL

        SELECT 
            order_code, created_at, service_type, weight, total_amount, payment_status
        FROM orders_online
    ) AS all_orders
    WHERE 1
";

if ($search != "") {
    $s = mysqli_real_escape_string($connection, $search);
    $sql .= "
        AND (
            order_code LIKE '%$s%' 
            OR service_type LIKE '%$s%' 
            OR payment_status LIKE '%$s%'
        )
    ";
}

if ($from != "" && $to != "") {
    $sql .= " AND DATE(created_at) BETWEEN '$from' AND '$to'";
}

$sql .= " ORDER BY created_at DESC";

$orders = mysqli_query($connection, $sql);

// ===================== TOTAL INCOME ==========================
$incomeQuery = "
    SELECT SUM(total_amount) AS total
    FROM (
        SELECT total_amount, created_at, payment_status
        FROM orders_offline
        WHERE payment_status='paid'

        UNION ALL

        SELECT total_amount, created_at, payment_status
        FROM orders_online
        WHERE payment_status='paid'
    ) AS all_orders
    WHERE 1
";

if ($from != "" && $to != "") {
    $incomeQuery .= " AND DATE(created_at) BETWEEN '$from' AND '$to'";
}

$incomeRow = mysqli_query($connection, $incomeQuery);
$income = mysqli_fetch_assoc($incomeRow)['total'] ?? 0;

// ===================== CHART QUERY (FULL FIX) ==========================
$chartQuery = "
    SELECT day, SUM(total) AS total
    FROM (
        SELECT 
            DATE(created_at) AS day, 
            total_amount AS total,
            payment_status
        FROM orders_offline

        UNION ALL

        SELECT 
            DATE(created_at) AS day, 
            total_amount AS total,
            payment_status
        FROM orders_online
    ) AS combined
    WHERE payment_status = 'paid'
";

if ($from != "" && $to != "") {
    $chartQuery .= " AND day BETWEEN '$from' AND '$to'";
}

$chartQuery .= " GROUP BY day ORDER BY day ASC";

$chart = mysqli_query($connection, $chartQuery);

// ===================== DATA UNTUK CHART ==========================
$labels = [];
$values = [];

while ($row = mysqli_fetch_assoc($chart)) {
    $labels[] = $row['day'];
    $values[] = $row['total'];
}

// Jika tidak ada data
if (empty($labels)) {
    $labels = ["No Data"];
    $values = [0];
}

?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Order Statistics</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">

<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:'Poppins',sans-serif; }
body { display:flex; background:#f5f7ff; }

.main { flex:1; padding:30px 40px; overflow-y:auto; }
h1 { font-size:24px; font-weight:600; margin-bottom:25px; color:#222; }

/* CHART + INCOME SECTION */
.top-stats {
    display:flex;
    gap:20px;
    margin-bottom:25px;
}

.chart-box {
    width:1000px;
    height:200px; /* lebih aman */
    background:white;
    padding:15px;
    border-radius:15px;
    box-shadow:0 2px 8px rgba(0,0,0,0.08);
}

.income-card {
    width:230px;
    background:white;
    padding:20px;
    border-radius:15px;
    text-align:center;
    box-shadow:0 2px 8px rgba(0,0,0,0.08);
}
.income-card h3 { color:#007bff; font-size:16px; }
.income-card p { font-size:28px; font-weight:600; margin-top:5px; }

/* FILTER */
.filter-card {
    width:1250px;
    display:flex;
    gap:10px;
    padding:15px;
    background:white;
    border-radius:15px;
    margin-bottom:25px;
    box-shadow:0 2px 8px rgba(0,0,0,0.08);
}

.filter-card input {
    padding:10px;
    border-radius:10px;
    border:1px solid #ccc;
}

.filter-search {
    width:1000px; /* 🔥 Search tidak terlalu panjang */
}

.filter-card button {
    padding:10px 18px;
    border:none;
    background:#0066ff;
    color:white;
    border-radius:10px;
    font-weight:600;
    cursor:pointer;
}

/* TABLE */
.card {
    background:white;
    padding:20px;
    border-radius:15px;
    box-shadow:0 4px 12px rgba(0,0,0,0.05);
    margin-bottom:20px;
}

table { width:100%; border-collapse:collapse; }
th, td { padding:12px; font-size:14px; border-bottom:1px solid #eee; }
th { background:#eef4ff; color:#007bff; font-weight:600; }

.paid { color:green; font-weight:600; }
.unpaid { color:red; font-weight:600; }
</style>
</head>

<body>

<div class="main">
    <h1>Order Statistics</h1>

    <!-- ==================== TOP SECTION ===================== -->
    <div class="top-stats">
        <div class="chart-box">
            <canvas id="incomeChart" style="height:150px !important;"></canvas>

        </div>

        <div class="income-card">
            <h3>Total Income</h3>
            <p>Rp <?= number_format($income, 0, ',', '.') ?></p>
        </div>
    </div>

    <!-- ==================== FILTER BOX ===================== -->
    <form class="filter-card" method="GET">
        <input type="date" name="from" value="<?= $from ?>">
        <input type="date" name="to" value="<?= $to ?>">
        <input type="text" name="search" class="filter-search" placeholder="Search..." value="<?= $search ?>">
        <button type="submit">Filter</button>
    </form>

    <!-- ==================== TABLE ===================== -->
    <div class="card">
        <h3 style="color:#007bff; margin-bottom:15px;">Order List</h3>

        <table>
            <tr>
                <th>Order Code</th>
                <th>Date</th>
                <th>Service</th>
                <th>Weight</th>
                <th>Amount</th>
                <th>Payment</th>
            </tr>

            <?php while($o = mysqli_fetch_assoc($orders)): ?>
            <tr>
                <td><?= $o['order_code'] ?></td>
                <td><?= $o['created_at'] ?></td>
                <td><?= $o['service_type'] ?></td>
                <td><?= $o['weight'] ?> Kg</td>
                <td>Rp <?= number_format($o['total_amount'],0,',','.') ?></td>
                <td class="<?= $o['payment_status']=='paid'?'paid':'unpaid' ?>">
                    <?= ucfirst($o['payment_status']) ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

</div>

<script>
const ctx = document.getElementById('incomeChart').getContext('2d');

new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?= json_encode($labels) ?>,
        datasets: [{
            label: "Total Income",
            data: <?= json_encode($values) ?>,
            borderColor: "blue",
            borderWidth: 2,
            pointRadius: 4,
            tension: 0.3,
            fill: false
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            x: { title: { display: true, text: "Date" }},
            y: { title: { display: true, text: "Income" }}
        }
    }
});
</script>


</body>
</html>
