<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "../connection.php";

$id = $_SESSION['user_id'] ?? null;
$role = $_SESSION['role'] ?? 'user';
$current = basename($_SERVER['PHP_SELF']);

$user = null;
if ($id) {
    $query = mysqli_query($connection, "SELECT * FROM account WHERE id='$id' LIMIT 1");
    $user = mysqli_fetch_assoc($query);
}
?>

<body class="role-<?= htmlspecialchars($role) ?>">

<div class="sidebar" id="sidebar">
    <button class="toggle-btn" onclick="toggleSidebar()">
        <i class="fa-solid fa-bars"></i>
    </button>

    <!-- LOGO -->
    <div class="logo">
        <a href="../dashboard/index.php"
           class="menu-item <?= $current == 'index.php' ? 'active' : '' ?>" title="Dashboard">
            <i class="fa-solid fa-circle-nodes"></i>
            <span>Dashboard</span>
        </a>
    </div>

    <!-- MENU -->
    <div class="menu">
        <?php if ($role === 'admin'): ?>
            <a href="../Statistik/index.php"
               class="menu-item <?= strpos($_SERVER['PHP_SELF'],'statistic') ? 'active' : '' ?>">
                <i class="fa-solid fa-chart-simple"></i>
                <span>Statistic</span>
            </a>
            <a href="../users/index.php"
               class="menu-item <?= strpos($_SERVER['PHP_SELF'],'users') ? 'active' : '' ?>">
                <i class="fa-solid fa-users"></i>
                <span>User Management</span>
            </a>
            <a href="../list_order/index.php"
               class="menu-item <?= strpos($_SERVER['PHP_SELF'],'list_order') ? 'active' : '' ?>">
                <i class="fa-solid fa-layer-group"></i>
                <span>List Order</span>
            </a>
        <?php endif; ?>

        <?php if ($role === 'user'): ?>
            <a href="../home/index.php"
               class="menu-item <?= strpos($_SERVER['PHP_SELF'],'home') ? 'active' : '' ?>">
                <i class="fa-solid fa-house"></i>
                <span>Home</span>
            </a>
            <a href="../service_list/index.php"
               class="menu-item <?= strpos($_SERVER['PHP_SELF'],'service_list') ? 'active' : '' ?>">
                <i class="fa-solid fa-cart-shopping"></i>
                <span>Service List</span>
            </a>
        <?php endif; ?>
    </div>

    <!-- BOTTOM MENU -->
    <div class="logout-section">
        <a href="../profile/profile.php" class="menu-item">
            <?php if ($user && $user['photo']): ?>
                <img src="../uploads/profile/<?= $user['photo']; ?>" class="profile-icon">
            <?php else: ?>
                <i class="fa-solid fa-circle-user"></i>
            <?php endif; ?>
            <span>Profile</span>
        </a>

        <a href="../login.php" class="menu-item">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Logout</span>
        </a>
    </div>
</div>

<script>
function toggleSidebar() {
    document.getElementById("sidebar").classList.toggle("open");
}
</script>

<style>
.sidebar {
    width: 70px;
    height: 100vh;
    background: #fff;
    display: flex;
    flex-direction: column;
    padding: 15px 10px;
    overflow: hidden;
    transition: width 0.4s ease;
    border-right: 2px solid #eee;
}

.sidebar.open { width: 230px; }
.toggle-btn { background:none; border:none; color:#007bff; font-size:22px; margin-bottom:15px; cursor:pointer; }

.menu, .logout-section {
    display:flex;
    flex-direction:column;
    gap:10px;
}

.menu-item {
    text-decoration:none;
    color:#2c79ff;
    padding:10px;
    border-radius:10px;
    display:flex;
    align-items:center;
    gap:12px;
    white-space:nowrap;
}

.menu-item:hover { background:#f0f8ff; }
.menu-item.active { background:#e0f0ff; border:2px solid #007bff; }

.menu-item span { opacity:0; transition:opacity 0.3s ease; }
.sidebar.open .menu-item span { opacity:1; }

.profile-icon { width:28px; height:28px; border-radius:50%; object-fit:cover; }
.logout-section { margin-top:auto; }
</style>

</body>
