<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "../connection.php";

// Ambil data user dari session
$id = $_SESSION['user_id'] ?? null;
$role = $_SESSION['role'] ?? 'user';
$current = basename($_SERVER['PHP_SELF']);

$user = null;
if ($id) {
    $q = mysqli_query($connection, "SELECT * FROM account WHERE id='$id' LIMIT 1");
    $user = mysqli_fetch_assoc($q);
}
?>
<body class="role-<?= htmlspecialchars($role) ?>">

<div class="sidebar">

    <!-- LOGO -->
    <div class="logo">
        <a href="../dashboard/index.php" class="menu-item" title="Dashboard">
            <i class="fa-solid fa-circle-nodes"></i>
        </a>
    </div>

    <!-- MENU UTAMA -->
    <div class="menu">

        <?php if ($role === 'admin'): ?>

            <a href="../Statistik/index.php" 
               class="menu-item <?= strpos($_SERVER['PHP_SELF'], 'Statistik') ? 'active' : '' ?>" 
               title="Statistic">
                <i class="fa-solid fa-chart-simple"></i>
                <span>Statistic</span>
            </a>

            <a href="../users/index.php" 
               class="menu-item <?= strpos($_SERVER['PHP_SELF'], 'users') ? 'active' : '' ?>" 
               title="User Management">
                <i class="fa-solid fa-users"></i>
                <span>User Management</span>
            </a>

            <a href="../list_order/index.php" 
               class="menu-item <?= strpos($_SERVER['PHP_SELF'], 'list_order') ? 'active' : '' ?>" 
               title="List Order">
                <i class="fa-solid fa-layer-group"></i>
                <span>List Order</span>
            </a>
            <?php endif; ?>
<?php if ($role === 'user'): ?>
            <a href="../home/index.php" 
               class="menu-item <?= strpos($_SERVER['PHP_SELF'], 'home') ? 'active' : '' ?>" 
               title="Home">
                <i class="fa-solid fa-house"></i>
                <span>Home</span>
            </a>

            <a href="../service_list/index.php" 
               class="menu-item <?= strpos($_SERVER['PHP_SELF'], 'service_list')?>" 
               title="Service List">
                <i class="fa-solid fa-cart-shopping"></i>
                <span>Service List</span>
            </a>

        <?php endif; ?>

    </div>

    <!-- MENU BAWAH -->
    <div class="logout">

        <!-- Profile -->
        <a href="../profile/profile.php" class="menu-item photo" title="Profile">
            <?php if (!empty($user['photo'])): ?>
                <img src="/uploads/profile/<?= $user['photo'] ?>" class="profile-icon">
            <?php else: ?>
                <i class="fa-solid fa-circle-user profile-icon-default"></i>
            <?php endif; ?>
            <span>Profile</span>
        </a>

        <!-- Setting -->
        <a href="../settings/index.php" 
           class="menu-item <?= strpos($_SERVER['PHP_SELF'], 'settings') ? 'active' : '' ?>" 
           title="Setting">
            <i class="fa-solid fa-cog"></i>
            <span>Setting</span>
        </a>

        <!-- Logout -->
        <a href="../login.php" class="menu-item" title="Logout">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Logout</span>
        </a>

    </div>

</div>
</body>

<style>
.sidebar {
    width: 70px;
    height: 100vh;
    background: #fff;
    display: flex;
    flex-direction: column;
    padding: 20px 10px;
    overflow: hidden;
    transition: width 0.35s ease, box-shadow 0.3s ease;
}

/* Hover expand */
.role-admin .sidebar:hover {
    width: 230px;
    box-shadow: 4px 0 12px rgba(0,0,0,0.1);
}

.role-user .sidebar:hover {
    width: 200px;
    box-shadow: 2px 0 8px rgba(0,0,0,0.08);
}

/* Menu */
.menu {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin: auto 0;
    align-items: center;
}

.menu-item {
    color: #2c79ff;
    font-size: 18px;
    display: flex;
    align-items: center;
    padding: 10px 14px;
    width: 100%;
    gap: 12px;
    border-radius: 12px;
    border: 2px solid transparent;
    text-decoration: none;
    transition: background 0.25s ease, border-color 0.25s ease, transform 0.2s ease;
}

/* Hover lembut — tidak terlalu besar */
.menu-item:hover {
    color: #007bff;
    border-color: #007bff;
    background: rgba(0,123,255,0.08);
    transform: translateX(4px);
}

/* Active stabil (tidak goyang saat sidebar hover) */
.menu-item.active {
    color: #fff;
    background: #2c79ff;
    border-color: #2c79ff;
    transform: none !important;
}

/* Text hidden fully when sidebar collapsed */
.menu-item span {
    opacity: 0;
    white-space: nowrap;           /* ✨ anti pecah baris */
    width: 0;                      /* ✨ tidak makan space */
    overflow: hidden;              /* ✨ supaya tidak muncul */
    transform: translateX(-6px);
    transition: 
        opacity 0.28s ease,
        transform 0.28s ease,
        width 0.28s ease;
}

/* Saat sidebar melebar → text muncul full tanpa geser ikon */
.sidebar:hover .menu-item span,
.menu-item.active span {
    opacity: 1;
    width: auto;                   /* ✨ auto follow-content */
    transform: translateX(0);
}

/* Bagian bawah */
.logout {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

/* Foto tetap rapi */
.profile-icon {
    width: 26px;
    height: 26px;
    border-radius: 50%;
    object-fit: cover;
    margin-right: 8px;
}

.profile-icon-default {
    font-size: 26px;
    color: #ccc;
    margin-right: 8px;
}

</style>
