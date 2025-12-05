<?php
session_start();
require_once "../connection.php";
include "../sidebar.php";

<<<<<<< HEAD
// ------------------------------
// CHECK LOGIN
// ------------------------------
=======
>>>>>>> fd52becc26225563b7670173509c1d827fe58e9b
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

<<<<<<< HEAD
// ------------------------------
// GET LOGIN USER DATA
// ------------------------------
$id = $_SESSION['user_id'];
$stmt = $connection->prepare("SELECT * FROM account WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// ------------------------------
// FETCH ALL ORDER LIST (OFFLINE + ONLINE)
// ------------------------------
$query = "
    SELECT 
        id,
        order_code,
        customer_name,
        service_type,
        weight,
        total_amount,
        order_detail,
        status,
        payment_status,
        payment_method,
        received_date,
        due_date,
        created_at,
        'OFFLINE' AS source
    FROM orders_offline
    
    UNION ALL
    
    SELECT 
        id,
        order_code,
        customer_name,
        service_type,
        weight,
        total_amount,
        order_detail,
        status,
        payment_status,
        payment_method,
        received_date,
        due_date,
        created_at,
        'ONLINE' AS source
    FROM orders_online

    ORDER BY created_at DESC
";

$result = mysqli_query($connection, $query);
$orders = mysqli_fetch_all($result, MYSQLI_ASSOC);
=======
$id = $_SESSION['user_id'];
$query = mysqli_query($connection, "SELECT * FROM account WHERE id='$id'");
$user = mysqli_fetch_assoc($query);

// FILTER
$search = $_GET['search'] ?? "";
$from = $_GET['from'] ?? "";
$to = $_GET['to'] ?? "";

// MAIN QUERY
$sql = "SELECT * FROM orders WHERE 1";

if ($search != "") {
    $s = mysqli_real_escape_string($connection, $search);
    $sql .= " AND (order_code LIKE '%$s%' OR service_type LIKE '%$s%' OR payment_status LIKE '%$s%')";
}

if ($from != "" && $to != "") {
    $sql .= " AND DATE(created_at) BETWEEN '$from' AND '$to'";
}

$sql .= " ORDER BY created_at DESC";
$orders = mysqli_query($connection, $sql);

// TOTAL INCOME
$incomeQuery = "SELECT SUM(total_amount) AS total FROM orders WHERE payment_status='paid'";
if ($from != "" && $to != "") {
    $incomeQuery .= " AND DATE(created_at) BETWEEN '$from' AND '$to'";
}
$income = mysqli_fetch_assoc(mysqli_query($connection, $incomeQuery))['total'] ?? 0;

// CHART DATA
$chartQuery = "
    SELECT DATE(created_at) AS day, SUM(total_amount) AS total
    FROM orders 
    WHERE payment_status='paid'
    GROUP BY DATE(created_at)
    ORDER BY DATE(created_at)
";
$chart = mysqli_query($connection, $chartQuery);
$labels = [];
$values = [];
while ($row = mysqli_fetch_assoc($chart)) {
    $labels[] = $row['day'];
    $values[] = $row['total'];
}
>>>>>>> fd52becc26225563b7670173509c1d827fe58e9b
?>
<!DOCTYPE html>
<html lang="en">
<head>
<<<<<<< HEAD
  <meta charset="UTF-8">
  <title>Order Management</title>

  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/izitoast/dist/css/iziToast.min.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">

  <style>
    * { margin:0; padding:0; box-sizing:border-box; font-family:'Poppins',sans-serif; }
    body { display:flex; height:100vh; background:#f5f7ff; }
    .main { flex:1; padding:30px 40px; overflow-y:auto; }

    .top-bar {
      display:flex; justify-content:space-between; align-items:center;
      margin-bottom:20px;
    }

    .content {
      background:white; padding:20px; border-radius:15px;
      box-shadow:0 4px 12px rgba(0,0,0,0.05);
    }

    table { width:100%; border-collapse:collapse; margin-top:15px; }
    th, td { padding:13px; font-size:14px; }
    th { background:#007bff; color:white; position:sticky; top:0; }

    tr:nth-child(even){ background:#f3f6ff; }
    tr:hover{ background:#e7ecff; }

    .action-btn {
      border:none; padding:6px 10px; border-radius:7px; cursor:pointer;
      color:white; font-size:13px;
    }

    .edit { background:#ffc107; }
    .delete { background:#dc3545; }
    .detail { background:#0d6efd; }

    .status-select {
      padding:6px 10px;
      border-radius:8px;
      border:1px solid #ccc;
      font-size:13px;
    }

    .pending { background:#fff3cd; color:#856404; }
    .process { background:#cce5ff; color:#004085; }
    .done { background:#d4edda; color:#155724; }
    .taken { background:#6f42c1; color:#fff; }
    .cancelled { background:#f8d7da; color:#721c24; }
  </style>
=======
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
    height:150px;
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

/* FILTER MODIFIED */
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

.filter-group {
    display: flex;
    flex-direction: column; /* Input dan label disusun vertikal */
    gap: 5px; /* Jarak antara label dan input */
}

.filter-group label {
    font-size: 12px;
    font-weight: 500;
    color: #555;
    margin-bottom: -5px; /* Mengurangi jarak antara label dan input */
}

.filter-card input {
    padding:10px;
    border-radius:10px;
    border:1px solid #ccc;
}

.filter-search {
    width:1000px; /* 🔥 Search tidak terlalu panjang */
    /* Tambahkan margin-top agar sejajar dengan input tanggal */
    margin-top: auto; 
}

.filter-card button {
    padding:10px 18px;
    border:none;
    background:#0066ff;
    color:white;
    border-radius:10px;
    font-weight:600;
    cursor:pointer;
    /* Tambahkan margin-top agar sejajar */
    margin-top: auto; 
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
>>>>>>> fd52becc26225563b7670173509c1d827fe58e9b
</head>

<body>

<<<<<<< HEAD
<?php if (isset($_SESSION['info'])): ?>
<script>
iziToast.<?= $_SESSION['info']['status'] ?>({
    title: "<?= $_SESSION['info']['status'] === 'success' ? 'Sukses' : 'Gagal' ?>",
    message: "<?= $_SESSION['info']['message'] ?>",
    position: "topCenter",
    timeout: 3000
});
</script>
<?php unset($_SESSION['info']); endif; ?>

<div class="main">
  <div class="top-bar">
    <h1>Order Management</h1>
    <span>Hi, <?= htmlspecialchars($user['nama']); ?></span>
  </div>

  <div class="content">
    <h3 style="margin-bottom:15px;">Daftar Order Laundry</h3>

    <button class="action-btn" style="background:#28a745; margin-bottom:10px;"
            onclick="window.location.href='insert.php'">
      <i class="fa fa-plus"></i> New Order
    </button>
    <input type="text" id="searchInput" placeholder="Cari order..." 
style="
    width: 100%;
    padding: 10px 14px;
    margin-bottom: 15px;
    border-radius: 8px;
    border: 1px solid #ccc;
    font-size: 14px;
">

    <table>
      <thead>
        <tr>
          <th>No</th>
          <th>Kode</th>
          <th>Customer</th>
          <th>Source</th>
          <th>Order Details</th>
          <th>Layanan</th>
          <th>Berat</th>
          <th>Total</th>
          <th>Status</th>
          <th>Bayar</th>
          <th>Metode</th>
          <th>Diterima</th>
          <th>Estimasi</th>
          <th>Aksi</th>
        </tr>
      </thead>

      <tbody>
      <?php if (!empty($orders)): $no=1; foreach($orders as $o): ?>
        <tr>
          <td><?= $no++; ?></td>
          <td><?= $o['order_code']; ?></td>
          <td><?= $o['customer_name']; ?></td>

          <td>
            <span style="
              padding:4px 10px;
              border-radius:5px;
              font-size:11px;
              color:#fff;
              background:<?= $o['source']=='OFFLINE'?'#6f42c1':'#198754'; ?>;
            ">
              <?= $o['source']; ?>
            </span>
<td>
<?php  
if (!empty($o['order_detail'])) {
    $details = json_decode($o['order_detail'], true);
    if (is_array($details)) {
        foreach ($details as $d) {
            echo htmlspecialchars($d['qty']) . " × " .
                 htmlspecialchars($d['item']) . 
                 " (Rp " . number_format($d['price'], 0, ',', '.') . ")<br>";
        }
    } else {
        echo "-";
    }
} else {
    echo "-";
}
?>
</td>

          <td><?= ucfirst($o['service_type']); ?></td>
          <td><?= number_format($o['weight'], 2); ?> Kg</td>
          <td>Rp <?= number_format($o['total_amount'],0,',','.'); ?></td>

          <td>
            <select class="status-select <?= $o['status']; ?>"
    data-id="<?= $o['id']; ?>"
    data-source="<?= strtolower($o['source']); ?>"
    <?= $o['payment_status']=='unpaid' ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : '' ?>>

                <option value="pending"   <?= $o['status']=='pending'?'selected':''; ?>>Pending</option>
                <option value="process"   <?= $o['status']=='process'?'selected':''; ?>>Process</option>
                <option value="done"      <?= $o['status']=='done'?'selected':''; ?>>Done</option>
                <option value="taken"     <?= $o['status']=='taken'?'selected':''; ?>>Taken</option>
                <option value="cancelled" <?= $o['status']=='cancelled'?'selected':''; ?>>Cancelled</option>
            </select>
          </td>

          <td style="font-weight:bold; color:<?= $o['payment_status']=='unpaid'?'#d9534f':'#155724'; ?>">
            <?= ucfirst($o['payment_status']); ?>
          </td>

          <td><?= ucfirst($o['payment_method']); ?></td>
          <td><?= $o['received_date']; ?></td>
          <td><?= $o['due_date']; ?></td>

          <td>
            <button class="action-btn detail" data-id="<?= $o['id']; ?>"><i class="fa fa-eye"></i></button>
            <button class="action-btn edit" data-id="<?= $o['id']; ?>"><i class="fa fa-pen"></i></button>
            <button class="action-btn delete" data-id="<?= $o['id']; ?>"><i class="fa fa-trash"></i></button>
          </td>
        </tr>
      <?php endforeach; else: ?>
        <tr><td colspan="13" style="text-align:center; padding:20px;">Belum ada order.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/izitoast/dist/js/iziToast.min.js"></script>

<script>
// ==========================
// STATUS COLOR UPDATE
// ==========================
function applyColor(sel) {
    sel.className = "status-select " + sel.value;
}

document.querySelectorAll(".status-select").forEach(select => {
    applyColor(select);
    select.addEventListener("change", function () {
        applyColor(this);
        let fd = new FormData();
fd.append("id", this.dataset.id);
fd.append("source", this.dataset.source);
fd.append("status", this.value);


        fetch("update_status.php", { method:"POST", body:fd })
        .then(r=>r.json())
        .then(r=>{
            iziToast[r.status]({
                title:r.status==="success"?"Sukses":"Gagal",
                message:r.message,
                position:"topCenter"
            });
        });
    });
});

// ==========================
// DELETE BUTTON
// ==========================
document.querySelectorAll(".delete").forEach(btn=>{
    btn.addEventListener("click", function(){
        const id = this.dataset.id;

        Swal.fire({
            title: "Hapus Order?",
            text: "Data akan dihapus permanen!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Hapus",
            cancelButtonText: "Batal",
        }).then(res=>{
            if(res.isConfirmed){
                window.location="delete.php?id="+id;
            }
        });
    });
});

// ==========================
// EDIT + DETAIL
// ==========================
document.querySelectorAll(".edit").forEach(btn=>{
    btn.addEventListener("click", ()=> window.location="update.php?id="+btn.dataset.id );
});

document.querySelectorAll(".detail").forEach(btn=>{
    btn.addEventListener("click", ()=> window.location="../details_order/index.php?id="+btn.dataset.id );
});
</script>
<script>
// ==========================
// LIVE SEARCH
// ==========================
document.getElementById("searchInput").addEventListener("keyup", function () {
    let keyword = this.value.toLowerCase();
    let rows = document.querySelectorAll("tbody tr");

    rows.forEach(row => {
        let text = row.innerText.toLowerCase();
        row.style.display = text.includes(keyword) ? "" : "none";
    });
=======
<div class="main">
    <h1>Order Statistics</h1>

    <div class="top-stats">
        <div class="chart-box">
            <canvas id="incomeChart"></canvas>
        </div>

        <div class="income-card">
            <h3>Total Income</h3>
            <p>Rp <?= number_format($income, 0, ',', '.') ?></p>
        </div>
    </div>

    <form class="filter-card" method="GET">
        <div class="filter-group">
            <label for="from">Dari</label>
            <input type="date" name="from" id="from" value="<?= $from ?>">
        </div>
        <div class="filter-group">
            <label for="to">Hingga</label>
            <input type="date" name="to" id="to" value="<?= $to ?>">
        </div>
        <input type="text" name="search" class="filter-search" placeholder="Search..." value="<?= $search ?>">
        <button type="submit">Filter</button>
    </form>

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
            label: "Income",
            data: <?= json_encode($values) ?>,
            borderWidth: 2,
            tension: 0.3,
            fill: false
        }]
    },
    options: {
        plugins: { legend: { display:false }},
        scales: {
            x: { display:true, ticks:{ font:{ size:10 }}},
            y: { display:true, ticks:{ font:{ size:10 }}}
        },
        responsive: true,
        maintainAspectRatio: false
    }
>>>>>>> fd52becc26225563b7670173509c1d827fe58e9b
});
</script>

</body>
</html>