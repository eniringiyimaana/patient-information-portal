<?php
session_start();

// Allow viewing without login - public resource
// But if user is logged in, we can track views

// Import database
include("../connection.php");

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id == 0) {
    header("location: ../index.html");
    exit;
}

// Get resource
$result = $database->query("SELECT * FROM health_resources WHERE id = $id AND status = 'Published'");
if (!$result || $result->num_rows == 0) {
    header("location: ../index.html");
    exit;
}
$row = $result->fetch_assoc();

// Update view count
$database->query("UPDATE health_resources SET views = views + 1 WHERE id = $id");

$page_title = $row['title'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($row['title']); ?> - Kiruddu</title>
    <link rel="stylesheet" href="../css/main.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 20px rgba(0,0,0,0.08);
            padding: 40px;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #4a90d9;
            text-decoration: none;
            font-weight: 600;
        }
        .back-link:hover {
            text-decoration: underline;
        }
        .resource-title {
            font-size: 28px;
            font-weight: 700;
            color: #1a3a5c;
            margin: 0 0 10px 0;
        }
        .resource-meta {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 20px;
            font-size: 14px;
            color: #6c7a8a;
        }
        .resource-meta .category {
            display: inline-block;
            padding: 2px 12px;
            background: #e8f0fe;
            border-radius: 12px;
            color: #4a90d9;
            font-weight: 600;
        }
        .resource-content {
            font-size: 16px;
            line-height: 1.8;
            color: #333;
        }
        .resource-content p {
            margin: 15px 0;
        }
        .resource-footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e9ecef;
            font-size: 14px;
            color: #6c7a8a;
        }
        .nav-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0 20px 0;
            flex-wrap: wrap;
            gap: 10px;
        }
        .nav-bar .logo {
            font-size: 24px;
            font-weight: 700;
            color: #1a3a5c;
        }
        .nav-bar .logo span { color: #4a90d9; }
        .nav-bar .nav-links a {
            text-decoration: none;
            color: #4a90d9;
            font-weight: 600;
            margin-left: 20px;
        }
        .nav-bar .nav-links a:hover {
            text-decoration: underline;
        }
        @media (max-width: 600px) {
            .container { padding: 20px; }
            .resource-title { font-size: 22px; }
            .nav-bar { flex-direction: column; align-items: flex-start; }
            .nav-bar .nav-links { margin-top: 10px; }
            .nav-bar .nav-links a { margin-left: 0; margin-right: 15px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Navigation -->
        <div class="nav-bar">
            <div class="logo">Kiruddu<span>.</span></div>
            <div class="nav-links">
                <a href="../index.html">Home</a>
                <a href="health-resources.php">Resources</a>
                <a href="../login.php">Login</a>
            </div>
        </div>

        <!-- Back Link -->
        <a href="health-resources.php" class="back-link">← Back to Resources</a>

        <!-- Resource Content -->
        <h1 class="resource-title"><?php echo htmlspecialchars($row['title']); ?></h1>
        
        <div class="resource-meta">
            <span class="category">📂 <?php echo htmlspecialchars($row['category'] ?? 'General'); ?></span>
            <?php if ($row['author']): ?>
                <span>✍️ <?php echo htmlspecialchars($row['author']); ?></span>
            <?php endif; ?>
            <span>📅 <?php echo date('M d, Y', strtotime($row['created_at'])); ?></span>
            <span>👁️ <?php echo $row['views'] + 1; ?> views</span>
        </div>

        <div class="resource-content">
            <?php echo nl2br(htmlspecialchars($row['content'])); ?>
        </div>

        <?php if ($row['file_path']): ?>
            <div style="margin-top:30px; padding:20px; background:#f8f9fa; border-radius:8px;">
                <p style="margin:0;"><strong>📎 Attachment:</strong></p>
                <a href="../<?php echo $row['file_path']; ?>" target="_blank" style="color:#4a90d9; text-decoration:underline;">Download File</a>
            </div>
        <?php endif; ?>

        <div class="resource-footer">
            <p>Kiruddu National Referral Hospital - Patient Information Portal</p>
        </div>
    </div>
</body>
</html>