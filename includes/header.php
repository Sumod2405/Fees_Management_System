<?php
/**
 * Header Include — Sidebar + Top Bar
 * Fees Management System (2024)
 */
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Fees Management System 2024 — Admin Dashboard for managing fee records across departments">
    <title><?php echo $page_title ?? 'Dashboard'; ?> — Fees Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>

<!-- Toast Container -->
<div class="toast-container" id="toastContainer"></div>

<div class="app-wrapper">
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="s-logo">💰</div>
            <h2>FMS <span>Fees Management 2024</span></h2>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-label">Main</div>
            <a href="index.php" class="nav-item <?php echo $current_page === 'index' ? 'active' : ''; ?>">
                <span class="nav-icon"><i class="fas fa-chart-pie"></i></span>
                Dashboard
            </a>

            <div class="nav-label">Management</div>
            <a href="departments.php" class="nav-item <?php echo $current_page === 'departments' ? 'active' : ''; ?>">
                <span class="nav-icon"><i class="fas fa-building"></i></span>
                Departments
            </a>
            <a href="students.php" class="nav-item <?php echo $current_page === 'students' ? 'active' : ''; ?>">
                <span class="nav-icon"><i class="fas fa-user-graduate"></i></span>
                Students
            </a>
            <a href="fee_structure.php" class="nav-item <?php echo $current_page === 'fee_structure' ? 'active' : ''; ?>">
                <span class="nav-icon"><i class="fas fa-file-invoice-dollar"></i></span>
                Fee Structure
            </a>

            <div class="nav-label">Transactions</div>
            <a href="payments.php" class="nav-item <?php echo $current_page === 'payments' ? 'active' : ''; ?>">
                <span class="nav-icon"><i class="fas fa-credit-card"></i></span>
                Fee Collection
            </a>

            <div class="nav-label">Analytics</div>
            <a href="reports.php" class="nav-item <?php echo $current_page === 'reports' ? 'active' : ''; ?>">
                <span class="nav-icon"><i class="fas fa-chart-bar"></i></span>
                Reports
            </a>
        </nav>

        <div class="sidebar-footer">
            <a href="logout.php" class="nav-item">
                <span class="nav-icon"><i class="fas fa-sign-out-alt"></i></span>
                Logout
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Bar -->
        <header class="topbar">
            <div class="topbar-left">
                <button class="hamburger" id="hamburgerBtn" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <div>
                    <h1><?php echo $page_title ?? 'Dashboard'; ?></h1>
                    <div class="breadcrumb">Home / <?php echo $page_title ?? 'Dashboard'; ?></div>
                </div>
            </div>
            <div class="topbar-right">
                <div class="admin-badge">
                    <div class="avatar">A</div>
                    <span><?php echo $_SESSION['admin_name'] ?? 'Admin'; ?></span>
                </div>
            </div>
        </header>

        <div class="page-content">
