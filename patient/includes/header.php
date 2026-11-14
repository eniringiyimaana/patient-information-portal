<?php
// patient/includes/header.php - Patient Page Header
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
    <title><?php echo $page_title ?? 'Patient Portal'; ?> - Kiruddu</title>
    <style>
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
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .page-header h1 {
            margin: 0;
            color: #1a3a5c;
            font-size: 24px;
        }
        .page-header .header-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .page-header .header-actions .btn {
            padding: 8px 20px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
        }
        .page-header .header-actions .btn-primary {
            background: #4a90d9;
            color: white;
        }
        .page-header .header-actions .btn-primary:hover {
            background: #357abd;
        }
        .page-header .header-actions .btn-success {
            background: #28a745;
            color: white;
        }
        .page-header .header-actions .btn-success:hover {
            background: #218838;
        }
        .page-header .header-actions .btn-danger {
            background: #dc3545;
            color: white;
        }
        .page-header .header-actions .btn-danger:hover {
            background: #c82333;
        }
        .page-header .header-actions .btn-secondary {
            background: #6c7a8a;
            color: white;
        }
        .page-header .header-actions .btn-secondary:hover {
            background: #5a6a7a;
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
        /* Status badges */
        .status-badge {
            display: inline-block;
            padding: 2px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-scheduled { background: #cce5ff; color: #004085; }
        .status-confirmed { background: #d4edda; color: #155724; }
        .status-completed { background: #c3e6cb; color: #0b5e1e; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        .status-no_show { background: #fff3cd; color: #856404; }
        .status-active { background: #d4edda; color: #155724; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-verified { background: #c3e6cb; color: #0b5e1e; }
        .status-completed { background: #cce5ff; color: #004085; }
    </style>
</head>
<body>
<div class="admin-container">
    <div class="admin-sidebar">
        <?php include('includes/sidebar.php'); ?>
    </div>
    <div class="admin-content">