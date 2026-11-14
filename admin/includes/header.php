<?php
// admin/includes/header.php - Admin Page Header
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/animations.css">  
    <link rel="stylesheet" href="../css/main.css">  
    <link rel="stylesheet" href="../css/admin.css">
    <title><?php echo $page_title ?? 'Admin Panel'; ?> - Kiruddu</title>
    <style>
        /* Admin Layout Styles */
        .admin-container {
            display: flex;
            min-height: 100vh;
        }
        .admin-sidebar {
            width: 250px;
            background: white;
            box-shadow: 2px 0 10px rgba(0,0,0,0.05);
            flex-shrink: 0;
            overflow-y: auto;
            position: sticky;
            top: 0;
            height: 100vh;
        }
        .admin-content {
            flex: 1;
            padding: 20px 25px 30px 25px;
            background: #f5f7fa;
            overflow-y: auto;
        }
        .admin-content .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .admin-content .page-header h1 {
            margin: 0;
            color: #1a3a5c;
            font-size: 24px;
        }
        .admin-content .page-header .header-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .admin-content .page-header .header-actions .btn {
            padding: 8px 20px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
        }
        .admin-content .page-header .header-actions .btn-primary {
            background: #4a90d9;
            color: white;
        }
        .admin-content .page-header .header-actions .btn-primary:hover {
            background: #357abd;
        }
        .admin-content .page-header .header-actions .btn-success {
            background: #28a745;
            color: white;
        }
        .admin-content .page-header .header-actions .btn-success:hover {
            background: #218838;
        }
        .admin-content .page-header .header-actions .btn-danger {
            background: #dc3545;
            color: white;
        }
        .admin-content .page-header .header-actions .btn-danger:hover {
            background: #c82333;
        }
        .admin-content .page-header .header-actions .btn-warning {
            background: #ffc107;
            color: #333;
        }
        .admin-content .page-header .header-actions .btn-warning:hover {
            background: #e0a800;
        }
        @media (max-width: 768px) {
            .admin-container {
                flex-direction: column;
            }
            .admin-sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            .admin-content {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
<div class="admin-container">
    <div class="admin-sidebar">
        <?php include('sidebar.php'); ?>
    </div>
    <div class="admin-content">