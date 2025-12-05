<?php
session_start();
include "../sidebar.php"; 
require "../connection.php";

// Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$id = $_SESSION['user_id'];
$query = mysqli_query($connection, "SELECT * FROM account WHERE id='$id'");
$user = mysqli_fetch_assoc($query);
?>

<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Profile Saya</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/izitoast/dist/css/iziToast.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />

<style>
/* --- (SEMUA STYLE ORIGINAL TANPA DIUBAH) --- */
* { margin:0; padding:0; box-sizing:border-box; font-family:"Poppins", sans-serif; }
body { display:flex; min-height:100vh; background:#f5f7ff; }
.main { flex:1; padding:30px 40px; overflow:hidden; }

.content {
    position:relative; width:100%; min-height:calc(100vh - 40px);
    padding:0; display:flex; justify-content:center; align-items:center; overflow:hidden;
}

.role-user .sidebar:hover ~ .content { padding-left:230px; }
.role-admin .sidebar:hover ~ .content { padding-left:260px; }
.sidebar { position:fixed; top:0; left:0; z-index:999; }

.profile-card {
    width:900px; background:rgba(255,255,255,0.9); padding:35px;
    border-radius:24px; backdrop-filter:blur(10px); border:1px solid rgba(255,255,255,0.4);
    box-shadow:0 14px 40px rgba(0,0,0,0.12); animation:slideUp .5s ease-in-out;
}

@keyframes slideUp { from{opacity:0; transform:translateY(20px);} to{opacity:1; transform:translateY(0);} }

.profile-top { text-align:center; margin-bottom:10px; }
.profile-card img {
    width:135px; height:135px; border-radius:50%; object-fit:cover;
    box-shadow:0 6px 20px rgba(0,0,0,0.2); border:4px solid #fff; margin-bottom:10px;
}

.photo-icon-default2 {
    width:135px; height:135px; background:#fff; border-radius:50%;
    border:4px solid #fff; box-shadow:0 6px 20px rgba(0,0,0,0.2);
    display:flex; justify-content:center; align-items:center; margin:0 auto 10px auto;
}
.photo-icon-default2 i { font-size:110px; color:#bbb; }

.profile-card h2 { font-size:24px; font-weight:600; margin-bottom:5px; }
.subtitle { font-size:13px; color:#666; margin-bottom:25px; }

.profile-card form { display:grid; grid-template-columns:1fr 1fr; gap:18px; }

.input-box label { font-weight:600; font-size:14px; color:#333; display:block; margin-bottom:5px; }
.input-box input {
    width:100%; padding:12px; border-radius:12px; border:1px solid #dcdcdc;
    font-size:14px; transition:.2s; background:#fafafa;
}

.input-box input:focus {
    border-color:#4B8CFF; background:#fff; outline:none;
    box-shadow:0 0 0 4px rgba(75,140,255,0.15);
}

button {
    width:100%; padding:14px; border:none; background:linear-gradient(135deg,#4B8CFF,#0066FF);
    color:#fff; border-radius:14px; font-weight:600; font-size:15px; cursor:pointer;
    box-shadow:0 8px 20px rgba(0,100,255,0.25); transition:.2s; grid-column:span 2;
}

button:hover { transform:translateY(-2px); box-shadow:0 12px 25px rgba(0,100,255,0.3); }

.input-file-modern {
    padding:10px; border:2px dashed #4e73df; border-radius:12px; width:100%; cursor:pointer;
    transition:0.2s; background:#f8f9fc; font-family:Arial;
}
.input-file-modern:hover { border-color:#3653b8; background:#eef1ff; }
.input-file-modern::-webkit-file-upload-button {
    background:#4e73df; border:none; padding:8px 14px; border-radius:8px; color:white; cursor:pointer;
}

/* Responsive skip to save space… */
</style>

</head>
<body class="role-<?= $_SESSION['role'] ?>">

<div class="main">
<div class="content">

<div class="profile-card">
    <div class="profile-top">
        <?php if (!empty($user['photo']) && $user['photo'] != "default"): ?>
            <img src="../uploads/profile/<?= $user['photo']; ?>" class="profile-foto">
        <?php else: ?>
            <div class="photo-icon-default2">
                <i class="fa-solid fa-circle-user"></i>
            </div>
        <?php endif; ?>
        <h2><?= $user['username']; ?></h2>
        <p class="subtitle">Kelola profil & informasi akun Anda</p>
    </div>

    <form action="profile_update.php" method="POST" enctype="multipart/form-data">
        <div class="input-box"><label>Nama Lengkap</label><input type="text" name="nama" value="<?= $user['nama']; ?>"></div>
        <div class="input-box"><label>No Telpon</label><input type="text" name="no_hp" value="<?= $user['no_hp']; ?>"></div>
        <div class="input-box"><label>Alamat</label><input type="text" name="alamat" value="<?= $user['alamat']; ?>"></div>
        <div class="input-box"><label>Username</label><input type="text" name="username" value="<?= $user['username']; ?>"></div>
        <div class="input-box"><label>Password Baru</label><input type="password" name="password" placeholder="Kosongkan jika tidak diganti"></div>
        <div class="input-box"><label>Foto Profil</label><input type="file" name="photo" class="input-file-modern"></div>
        <button type="submit"><i class="fa-solid fa-save"></i> &nbsp; Update Profile</button>
    </form>
</div>

</div>
</div>
</body>
</html>
