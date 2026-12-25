<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Admin login check
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$adminName = $_SESSION['admin_name'] ?? 'Admin';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>TechStudy Admin Panel</title>

    <!-- Bootstrap CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            background: #f5f7fb;
            font-family: Arial, sans-serif;
        }

        /* SIDEBAR */

        .sidebar {
            position: fixed;
            left: 0;
            top: 0;

            width: 250px;
            height: 100vh;

            background: #111827;

            padding: 20px;

            overflow-y: auto;
        }

        .logo {
            text-align: center;
            color: white;
            margin-bottom: 30px;
        }

        .logo h3 {
            margin: 0;
            font-size: 24px;
        }

        .logo p {
            margin: 5px 0 0;
            color: #9ca3af;
            font-size: 13px;
        }

        .sidebar a {
            display: block;

            text-decoration: none;

            color: #d1d5db;

            padding: 12px 15px;

            margin-bottom: 6px;

            border-radius: 8px;

            transition: 0.2s;
        }

        .sidebar a:hover {
            background: #2563eb;
            color: white;
        }

        .sidebar hr {
            border: 0;
            border-top: 1px solid #374151;
            margin: 20px 0;
        }

        /* MAIN */

        .main {
            margin-left: 250px;
            min-height: 100vh;
        }

        /* TOPBAR */

        .topbar {
            height: 70px;

            background: white;

            border-bottom: 1px solid #e5e7eb;

            display: flex;

            align-items: center;

            justify-content: space-between;

            padding: 0 30px;
        }

        .topbar-title {
            font-size: 20px;
            font-weight: bold;
            color: #111827;
        }

        .admin-name {
            font-weight: bold;
            color: #374151;
        }

        /* CONTENT */

        .content {
            padding: 30px;
        }

        /* MOBILE */

        @media (max-width: 768px) {

            .sidebar {
                width: 200px;
            }

            .main {
                margin-left: 200px;
            }

            .content {
                padding: 15px;
            }

            .topbar {
                padding: 0 15px;
            }

        }

    </style>

</head>

<body>


<!-- SIDEBAR -->

<div class="sidebar">

    <div class="logo">

        <h3>🎓 TechStudy</h3>

        <p>Admin Panel</p>

    </div>


    <a href="dashboard.php">
        📊 Dashboard
    </a>


    <a href="students.php">
        👨‍🎓 Students
    </a>


    <a href="courses.php">
        📚 Courses
    </a>


    <a href="batches.php">
        👥 Batches
    </a>


    <a href="lectures.php">
        🎥 Lectures
    </a>


    <a href="enrollments.php">
        📝 Enrollments
    </a>


    <a href="payments.php">
        💳 Payments
    </a>


    <a href="certificates.php">
        🏆 Certificates
    </a>


    <a href="reports.php">
        📈 Reports
    </a>


    <hr>


    <a href="../index.php" target="_blank">
        🌐 Website
    </a>


    <a href="logout.php">
        🚪 Logout
    </a>

</div>


<!-- MAIN -->

<div class="main">


    <!-- TOPBAR -->

    <div class="topbar">

        <div class="topbar-title">
            TechStudy Admin Panel
        </div>


        <div class="admin-name">

            👤 <?= htmlspecialchars($adminName); ?>

        </div>

    </div>


    <!-- CONTENT -->

    <div class="content">