<?php
session_start();

// Check if logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("location: ../login.php");
    exit;
}

// Import database
include("../connection.php");

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id == 0) {
    header("location: lab-results.php");
    exit;
}

$sql = "SELECT l.*, u.first_name, u.last_name, u.email, u.phone 
        FROM laboratory_results l
        JOIN patients p ON l.patient_id = p.id
        JOIN users u ON p.user_id = u.id
        WHERE l.id = $id";

$result = $database->query($sql);
if (!$result || $result->num_rows == 0) {
    header("location: lab-results.php");
    exit;
}

$row = $result->fetch_assoc();
$full_name = $row['first_name'] . ' ' . $row['last_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Lab Result Details - Kiruddu</title>
    <link rel="stylesheet" href="../css/admin.css">
    <style>
        .details-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        .detail-row {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }
        .detail-label {
            font-weight: 600;
            color: #333;
            width: 200px;
            flex-shrink: 0;
        }
        .detail-value {
            color: #555;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 15px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 14px;
        }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-processing { background: #cce5ff; color: #004085; }
        .status-completed { background: #d4edda; color: #155724; }
        .status-verified { background: #c3e6cb; color: #0b5e1e; }
        .btn-back {
            display: inline-block;
            padding: 10px 25px;
            background: #6c7a8a;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 20px;
        }
        .btn-back:hover { background: #5a6a7a; }
        .btn-edit {
            display: inline-block;
            padding: 10px 25px;
            background: #4a90d9;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 20px;
            margin-left: 10px;
        }
        .btn-edit:hover { background: #357abd; }
        .file-link {
            color: #4a90d9;
            text-decoration: none;
        }
        .file-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <div class="dash-body">
            <div class="details-container">
                <h1 style="margin-bottom:5px;">🔬 Lab Result Details</h1>
                <p style="color:#6c7a8a; margin-bottom:20px;">Result ID: #<?php echo $row['id']; ?></p>
                
                <div class="detail-row">
                    <div class="detail-label">👤 Patient</div>
                    <div class="detail-value"><strong><?php echo htmlspecialchars($full_name); ?></strong></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">📧 Email</div>
                    <div class="detail-value"><?php echo htmlspecialchars($row['email']); ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">📞 Phone</div>
                    <div class="detail-value"><?php echo htmlspecialchars($row['phone'] ?? 'N/A'); ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">🧪 Test Name</div>
                    <div class="detail-value"><strong><?php echo htmlspecialchars($row['test_name']); ?></strong></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">📂 Category</div>
                    <div class="detail-value"><?php echo htmlspecialchars($row['test_category'] ?? 'N/A'); ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">💉 Sample Type</div>
                    <div class="detail-value"><?php echo htmlspecialchars($row['sample_type'] ?? 'N/A'); ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">📊 Status</div>
                    <div class="detail-value">
                        <span class="status-badge status-<?php echo strtolower($row['status']); ?>">
                            <?php echo $row['status']; ?>
                        </span>
                    </div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">📅 Collection Date</div>
                    <div class="detail-value"><?php echo $row['collection_date'] ?? 'N/A'; ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">📅 Result Date</div>
                    <div class="detail-value"><?php echo $row['result_date'] ?? 'Pending'; ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">📊 Result Value</div>
                    <div class="detail-value"><strong><?php echo htmlspecialchars($row['result_value'] ?? 'Pending'); ?></strong></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">📏 Reference Range</div>
                    <div class="detail-value"><?php echo htmlspecialchars($row['reference_range'] ?? 'N/A'); ?></div>
                </div>
                
                <div class="detail-row">
                    <div class="detail-label">📝 Interpretation</div>
                    <div class="detail-value"><?php echo nl2br(htmlspecialchars($row['interpretation'] ?? 'N/A')); ?></div>
                </div>
                
                <?php if ($row['file_path']): ?>
                <div class="detail-row">
                    <div class="detail-label">📎 Attachment</div>
                    <div class="detail-value">
                        <a href="../<?php echo $row['file_path']; ?>" target="_blank" class="file-link">
                            📄 View File
                        </a>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="detail-row">
                    <div class="detail-label">📅 Uploaded</div>
                    <div class="detail-value"><?php echo $row['created_at']; ?></div>
                </div>
                
                <div style="display:flex; flex-wrap:wrap;">
                    <a href="lab-results.php" class="btn-back">← Back to Results</a>
                    <a href="edit-lab-result.php?id=<?php echo $row['id']; ?>" class="btn-edit">✏️ Edit Result</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>