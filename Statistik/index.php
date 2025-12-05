<?php
session_start();
require_once "../connection.php";
include "../sidebar.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$id = $_SESSION['user_id'];
// Menggunakan Prepared Statement untuk keamanan
$stmt_user = mysqli_prepare($connection, "SELECT * FROM account WHERE id=?");
mysqli_stmt_bind_param($stmt_user, "i", $id);
mysqli_stmt_execute($stmt_user);
$query_user_result = mysqli_stmt_get_result($stmt_user);
$user = mysqli_fetch_assoc($query_user_result);
mysqli_stmt_close($stmt_user);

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

$params = [];
$types = "";

if ($search != "") {
<<<<<<< HEAD
    $s = mysqli_real_escape_string($connection, $search);
    $sql .= "
        AND (
            order_code LIKE '%$s%' 
            OR service_type LIKE '%$s%' 
            OR payment_status LIKE '%$s%'
        )
    ";
=======
    $s_safe = "%" . mysqli_real_escape_string($connection, $search) . "%";
    $sql .= " AND (order_code LIKE ? OR service_type LIKE ? OR payment_status LIKE ?)";
    $params[] = $s_safe;
    $params[] = $s_safe;
    $params[] = $s_safe;
    $types .= "sss";
>>>>>>> fd52becc26225563b7670173509c1d827fe58e9b
}

if ($from != "" && $to != "") {
    $sql .= " AND DATE(created_at) BETWEEN ? AND ?";
    $params[] = $from;
    $params[] = $to;
    $types .= "ss";
}

$sql .= " ORDER BY created_at DESC";

<<<<<<< HEAD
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

=======
$stmt_orders = mysqli_prepare($connection, $sql);
if (!empty($params)) {
    $bind_names = array_merge([$stmt_orders, $types], $params);
    $refs = [];
    foreach($bind_names as $key => $value) {
        $refs[$key] = &$bind_names[$key];
    }
    call_user_func_array('mysqli_stmt_bind_param', $refs);
}
mysqli_stmt_execute($stmt_orders);
$orders = mysqli_stmt_get_result($stmt_orders);

// TOTAL INCOME
$incomeQuery = "SELECT SUM(total_amount) AS total FROM orders WHERE payment_status='paid'";
$income_params = [];
$income_types = "";
>>>>>>> fd52becc26225563b7670173509c1d827fe58e9b
if ($from != "" && $to != "") {
    $incomeQuery .= " AND DATE(created_at) BETWEEN ? AND ?";
    $income_params[] = $from;
    $income_params[] = $to;
    $income_types .= "ss";
}
<<<<<<< HEAD
=======

$stmt_income = mysqli_prepare($connection, $incomeQuery);
if (!empty($income_params)) {
    $bind_names = array_merge([$stmt_income, $income_types], $income_params);
    $refs = [];
    foreach($bind_names as $key => $value) {
        $refs[$key] = &$bind_names[$key];
    }
    call_user_func_array('mysqli_stmt_bind_param', $refs);
}
mysqli_stmt_execute($stmt_income);
$income = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_income))['total'] ?? 0;
mysqli_stmt_close($stmt_income);
>>>>>>> fd52becc26225563b7670173509c1d827fe58e9b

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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Statistics</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">

<style>
/* --- BASE STYLES --- */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Poppins', sans-serif;
}
body {
    display: flex;
    background: #f5f7ff;
    min-height: 100vh;
}
/* Assuming .sidebar.php adds a sidebar */
.main {
    flex: 1;
    padding: 20px;
    overflow-y: auto;
}
h1 {
    font-size: 24px;
    font-weight: 600;
    margin-bottom: 20px;
    color: #222;
}

/* --- TOP SECTION (Chart + Income) --- */
.top-stats {
    display: flex;
    gap: 20px;
    margin-bottom: 20px;
    flex-wrap: wrap; 
}

.chart-box {
<<<<<<< HEAD
    width:1000px;
    height:200px; /* lebih aman */
    background:white;
    padding:15px;
    border-radius:15px;
    box-shadow:0 2px 8px rgba(0,0,0,0.08);
=======
    flex: 1;
    min-width: 300px;
    background: white;
    padding: 15px;
    border-radius: 15px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    height: 300px;
>>>>>>> fd52becc26225563b7670173509c1d827fe58e9b
}

.income-card {
    flex-basis: 220px;
    background: white;
    padding: 20px;
    border-radius: 15px;
    /* ====== PERUBAHAN UTAMA UNTUK CENTERING ====== */
    display: flex;
    flex-direction: column;
    justify-content: center; /* Center Vertikal */
    align-items: center; /* Center Horizontal */
    /* ============================================ */
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}
.income-card h3 {
    color: #007bff;
    font-size: 16px;
    margin-bottom: 5px; /* Jarak antara judul dan nilai */
}
.income-card p {
    font-size: 28px;
    font-weight: 600;
    margin-top: 5px;
}

/* --- FILTER --- */
.filter-card {
    width: 100%;
    display: flex;
    flex-wrap: wrap; 
    gap: 10px;
    padding: 15px;
    background: white;
    border-radius: 15px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}

.filter-card input,
.filter-card button {
    padding: 10px;
    border-radius: 10px;
    border: 1px solid #ccc;
}

.filter-search {
    flex: 2;
    min-width: 200px;
}
.filter-card input[type="date"] {
    flex: 1;
    min-width: 120px;
}

.filter-card button {
    flex-grow: 0;
    padding: 10px 18px;
    border: none;
    background: #0066ff;
    color: white;
    font-weight: 600;
    cursor: pointer;
}

/* --- TABLE --- */
.card {
    background: white;
    padding: 20px;
    border-radius: 15px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    margin-bottom: 20px;
    overflow-x: auto; 
}

table {
    width: 100%;
    min-width: 600px;
    border-collapse: collapse;
}
th,
td {
    padding: 12px;
    font-size: 14px;
    border-bottom: 1px solid #eee;
    white-space: nowrap; 
}
th {
    background: #eef4ff;
    color: #007bff;
    font-weight: 600;
}
.paid {
    color: green;
    font-weight: 600;
}
.unpaid {
    color: red;
    font-weight: 600;
}

/* --- MEDIA QUERIES (Small Screens) --- */
@media (max-width: 768px) {
    .main {
        padding: 15px;
    }
    h1 {
        font-size: 20px;
        margin-bottom: 15px;
    }
    .top-stats {
        flex-direction: column;
    }
    .chart-box,
    .income-card {
        width: 100%;
        flex-basis: auto;
    }
    .chart-box {
        height: 250px;
    }

    .filter-card {
        gap: 8px;
    }
    .filter-search {
        flex: 1 1 100%; 
        order: 1; 
    }
    .filter-card input[type="date"] {
        flex: 1 1 40%; 
        order: 2;
    }
    .filter-card button {
        flex: 1 1 100%; 
        order: 3;
    }
}
</style>
</head>

<body>

<div class="main">
    <h1>Order Statistics</h1>

    <div class="top-stats">
        <div class="chart-box">
            <canvas id="incomeChart" style="height:150px !important;"></canvas>

        </div>

        <div class="income-card">
            <h3>Total Income</h3>
            <p>Rp <?= number_format($income, 0, ',', '.') ?></p>
        </div>
    </div>

    <form class="filter-card" method="GET">
        <input type="date" name="from" value="<?= $from ?>">
        <input type="date" name="to" value="<?= $to ?>">
        <input type="text" name="search" class="filter-search" placeholder="Search..." value="<?= $search ?>">
        <button type="submit">Filter</button>
    </form>

    <div class="card">
        <h3 style="color:#007bff; margin-bottom:15px;">Order List</h3>

        <table>
            <thead>
                <tr>
                    <th>Order Code</th>
                    <th>Date</th>
                    <th>Service</th>
                    <th>Weight</th>
                    <th>Amount</th>
                    <th>Payment</th>
                </tr>
            </thead>
            <tbody>
                <?php while($o = mysqli_fetch_assoc($orders)): ?>
                <tr>
                    <td><?= $o['order_code'] ?></td>
                    <td><?= date('Y-m-d', strtotime($o['created_at'])) ?></td>
                    <td><?= $o['service_type'] ?></td>
                    <td><?= $o['weight'] ?> Kg</td>
                    <td>Rp <?= number_format($o['total_amount'],0,',','.') ?></td>
                    <td class="<?= $o['payment_status']=='paid'?'paid':'unpaid' ?>">
                        <?= ucfirst($o['payment_status']) ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php mysqli_stmt_close($stmt_orders); ?>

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
            fill: false,
            borderColor: '#007bff',
            backgroundColor: 'rgba(0, 123, 255, 0.1)',
            pointRadius: 3,
            pointBackgroundColor: '#007bff'
        }]
    },
    options: {
<<<<<<< HEAD
=======
        plugins: { 
            legend: { display:false },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        let label = context.dataset.label || '';
                        if (label) {
                            label += ': ';
                        }
                        if (context.parsed.y !== null) {
                            label += 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                        }
                        return label;
                    }
                }
            }
        },
        scales: {
            x: { 
                display:true, 
                grid: { display: false },
                ticks:{ font:{ size:10 }}
            },
            y: { 
                display:true, 
                ticks:{ 
                    font:{ size:10 },
                    callback: function(value, index, values) {
                        if (value >= 1000000) {
                            return (value/1000000).toLocaleString('id-ID') + ' Jt';
                        }
                        if (value >= 1000) {
                            return (value/1000).toLocaleString('id-ID') + 'k';
                        }
                        return value.toLocaleString('id-ID');
                    }
                }
            }
        },
>>>>>>> fd52becc26225563b7670173509c1d827fe58e9b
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