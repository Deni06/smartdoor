<?php $current_page = basename($_SERVER['PHP_SELF'], ".php"); ?>
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <i class="bi bi-lock-fill"></i> Smart Door AES
    </div>
    <nav class="nav flex-column mt-3">
        <a class="nav-link <?= ($current_page == 'dashboard') ? 'active' : ''; ?>" href="dashboard">
            <i class="bi bi-speedometer2"></i> Dashboard Pintu
        </a>
        <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1) { ?>
            <a class="nav-link <?= ($current_page == 'users') ? 'active' : ''; ?>" href="users">
                <i class="bi bi-person"></i> Manajemen User
            </a>
            <a class="nav-link <?= ($current_page == 'doors') ? 'active' : ''; ?>" href="doors">
                <i class="bi bi-door-open"></i> Manajemen Pintu
            </a>
        <?php } ?>        
        <hr class="mx-3 my-2" style="border-color: rgba(255,255,255,0.1)">
        <a class="nav-link text-danger" href="logout" onclick="return confirm('Apakah Anda yakin ingin keluar?')">
            <i class="bi bi-box-arrow-right"></i> Logout
        </a>
    </nav>
    
    <div class="user-profile-bottom">
        <div class="avatar-circle">TA</div>
        <div class="small">
            <div class="fw-bold"><?=$_SESSION['name']?></div>
            <div class="text-muted" style="font-size: 0.75rem; color: #94a3b8 !important;"><?=$_SESSION['email']?></div>
        </div>
    </div>
</div>