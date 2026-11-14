<?php
session_start();

// Allow viewing without login - public resources

// Import database
include("../connection.php");

$page_title = 'Health Resources';

// Build query with filters
$where = array("status = 'Published'");
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = $database->real_escape_string($_GET['search']);
    $where[] = "(title LIKE '%$search%' OR content LIKE '%$search%' OR category LIKE '%$search%')";
}
if (isset($_GET['category']) && !empty($_GET['category'])) {
    $category = $database->real_escape_string($_GET['category']);
    $where[] = "category = '$category'";
}
$where_clause = "WHERE " . implode(" AND ", $where);

$sql = "SELECT * FROM health_resources $where_clause ORDER BY created_at DESC";
$result = $database->query($sql);

// Get categories for filter
$categories = $database->query("SELECT DISTINCT category FROM health_resources WHERE status = 'Published' AND category IS NOT NULL AND category != ''");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Health Resources - Kiruddu</title>
    <link rel="stylesheet" href="../css/main.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 1100px;
            margin: 0 auto;
        }
        .header {
            background: white;
            padding: 20px 30px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }
        .header h1 {
            margin: 0;
            color: #1a3a5c;
        }
        .header p {
            margin: 5px 0 0 0;
            color: #6c7a8a;
        }
        .filter-bar {
            background: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        .filter-bar form {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }
        .filter-bar input, .filter-bar select {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            flex: 1;
            min-width: 150px;
        }
        .filter-bar button {
            padding: 10px 20px;
            background: #4a90d9;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .filter-bar a {
            padding: 10px 20px;
            background: #6c7a8a;
            color: white;
            text-decoration: none;
            border-radius: 5px;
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
        .nav-bar .nav-links a:hover { text-decoration: underline; }
        .resource-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        .resource-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            overflow: hidden;
            transition: transform 0.3s, box-shadow 0.3s;
            border-top: 4px solid #4a90d9;
        }
        .resource-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.12);
        }
        .resource-card .content {
            padding: 20px;
        }
        .resource-card .category {
            font-size: 12px;
            color: #4a90d9;
            font-weight: 600;
            text-transform: uppercase;
        }
        .resource-card h3 {
            margin: 10px 0;
            color: #1a3a5c;
            font-size: 18px;
        }
        .resource-card p {
            color: #555;
            font-size: 14px;
            line-height: 1.6;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            max-height: 72px;
        }
        .resource-card .footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            padding-top: 10px;
            border-top: 1px solid #f0f4f8;
        }
        .resource-card .footer span {
            font-size: 12px;
            color: #6c7a8a;
        }
        .resource-card .footer a {
            padding: 6px 15px;
            background: #4a90d9;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 13px;
        }
        .resource-card .footer a:hover { background: #357abd; }
        @media (max-width: 600px) {
            .nav-bar { flex-direction: column; align-items: flex-start; }
            .nav-bar .nav-links a { margin-left: 0; margin-right: 15px; }
            .resource-grid { grid-template-columns: 1fr; }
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

        <!-- Header -->
        <div class="header">
            <h1>📚 Health Education Resources</h1>
            <p>Access health information, articles, and educational materials</p>
        </div>

        <!-- Filter -->
        <div class="filter-bar">
            <form action="" method="get">
                <input type="text" name="search" placeholder="Search resources..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                <select name="category">
                    <option value="">All Categories</option>
                    <?php while ($cat = $categories->fetch_assoc()): ?>
                        <option value="<?php echo htmlspecialchars($cat['category']); ?>" <?php echo (isset($_GET['category']) && $_GET['category'] == $cat['category']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['category']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <button type="submit">🔍 Search</button>
                <a href="health-resources.php">Clear</a>
            </form>
        </div>

        <!-- Resources -->
        <div class="resource-grid">
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <div class="resource-card" style="border-top-color: <?php echo $row['category'] == 'Emergency' ? '#dc3545' : '#4a90d9'; ?>;">
                        <div class="content">
                            <div class="category"><?php echo htmlspecialchars($row['category'] ?? 'General'); ?></div>
                            <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                            <p><?php echo strip_tags(substr(htmlspecialchars($row['content']), 0, 200)); ?>...</p>
                            <div class="footer">
                                <span>👁️ <?php echo $row['views']; ?> views</span>
                                <a href="view-resource.php?id=<?php echo $row['id']; ?>">Read More</a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="grid-column:1/-1; text-align:center; padding:50px 0; color:#6c7a8a;">
                    <p>No health resources found.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>