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
    header("location: prescriptions.php");
    exit;
}

$sql = "SELECT p.*, 
               u_p.first_name as patient_first, u_p.last_name as patient_last,
               u_p.email as patient_email, u_p.phone as patient_phone,
               u_d.first_name as doctor_first, u_d.last_name as doctor_last,
               u_d.email as doctor_email,
               d.doctor_number
        FROM prescriptions p
        JOIN patients pat ON p.patient_id = pat.id
        JOIN users u_p ON pat.user_id = u_p.id
        JOIN doctors doc ON p.doctor_id = doc.id
        JOIN users u_d ON doc.user_id = u_d.id
        WHERE p.id = $id";

$result = $database->query($sql);
if (!$result || $result->num_rows == 0) {
    header("location: prescriptions.php");
    exit;
}
$row = $result->fetch_assoc();

$patient_name = $row['patient_first'] . ' ' . $row['patient_last'];
$doctor_name = $row['doctor_first'] . ' ' . $row['doctor_last'];
$status_class = strtolower($row['status']);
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
    <title>View Prescription - Kiruddu</title>
    <style>
        .view-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        .view-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #f0f4f8;
            padding-bottom: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .view-header h1 { margin: 0; color: #1a3a5c; }
        .view-header .status {
            padding: 6px 20px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 14px;
        }
        .view-header .status.active { background: #d4edda; color: #155724; }
        .view-header .status.completed { background: #cce5ff; color: #004085; }
        .view-header .status.cancelled { background: #f8d7da; color: #721c24; }
        .view-header .status.expired { background: #e2e3e5; color: #383d41; }
        .detail-row {
            display: flex;
            padding: 10px 0;
            border-bottom: 1px solid #f0f4f8;
        }
        .detail-label {
            font-weight: 600;
            color: #333;
            width: 160px;
            flex-shrink: 0;
        }
        .detail-value { color: #555; }
        .section-title {
            font-size: 16px;
            font-weight: 600;
            color: #1a3a5c;
            margin: 20px 0 10px 0;
        }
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
        .prescription-box {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin: 15px 0;
            border-left: 4px solid #4a90d9;
        }
        .prescription-box .medication {
            font-size: 20px;
            font-weight: 700;
            color: #1a3a5c;
        }
        .prescription-box .details {
            font-size: 15px;
            color: #555;
            margin: 5px 0;
        }
        .action-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .action-buttons a { text-decoration: none; }
        .btn-delete {
            padding: 10px 25px;
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            display: inline-block;
        }
        .btn-delete:hover { background: #c82333; }
    </style>
</head>
<body>
    <div class="container">
        <div class="menu">
            <table class="menu-container" border="0">
                <tr>
                    <td style="padding:10px" colspan="2">
                        <table border="0" class="profile-container">
                            <tr>
                                <td width="30%" style="padding-left:20px" >
                                    <img src="../img/user.png" alt="" width="100%" style="border-radius:50%">
                                </td>
                                <td style="padding:0px;margin:0px;">
                                    <p class="profile-title">Administrator</p>
                                    <p class="profile-subtitle"><?php echo htmlspecialchars($_SESSION['email'] ?? 'admin@edoc.com'); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="2">
                                    <a href="../logout.php"><input type="button" value="Log out" class="logout-btn btn-primary-soft btn"></a>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr class="menu-row" >
                    <td class="menu-btn menu-icon-dashbord">
                        <a href="index.php" class="non-style-link-menu"><div><p class="menu-text">Dashboard</p></div></a>
                    </td>
                </tr>
                <tr class="menu-row">
                    <td class="menu-btn menu-icon-doctor">
                        <a href="doctors.php" class="non-style-link-menu"><div><p class="menu-text">Doctors</p></div></a>
                    </td>
                </tr>
                <tr class="menu-row" >
                    <td class="menu-btn menu-icon-schedule">
                        <a href="schedule.php" class="non-style-link-menu"><div><p class="menu-text">Schedule</p></div></a>
                    </td>
                </tr>
                <tr class="menu-row">
                    <td class="menu-btn menu-icon-appoinment">
                        <a href="appointment.php" class="non-style-link-menu"><div><p class="menu-text">Appointment</p></div></a>
                    </td>
                </tr>
                <tr class="menu-row" >
                    <td class="menu-btn menu-icon-patient">
                        <a href="patient.php" class="non-style-link-menu"><div><p class="menu-text">Patients</p></div></a>
                    </td>
                </tr>
                <tr class="menu-row">
                    <td class="menu-btn menu-icon-lab">
                        <a href="lab-results.php" class="non-style-link-menu"><div><p class="menu-text">🔬 Lab Results</p></div></a>
                    </td>
                </tr>
                <tr class="menu-row">
                    <td class="menu-btn menu-icon-resource">
                        <a href="health-resources.php" class="non-style-link-menu"><div><p class="menu-text">📚 Resources</p></div></a>
                    </td>
                </tr>
                <tr class="menu-row">
                    <td class="menu-btn menu-icon-users">
                        <a href="users.php" class="non-style-link-menu"><div><p class="menu-text">👥 Users</p></div></a>
                    </td>
                </tr>
                <tr class="menu-row">
                    <td class="menu-btn menu-icon-audit">
                        <a href="audit-logs.php" class="non-style-link-menu"><div><p class="menu-text">📋 Audit Logs</p></div></a>
                    </td>
                </tr>
                <tr class="menu-row">
                    <td class="menu-btn menu-icon-reports">
                        <a href="reports.php" class="non-style-link-menu"><div><p class="menu-text">📊 Reports</p></div></a>
                    </td>
                </tr>
                <tr class="menu-row" style="background: #4a90d9; border-radius: 8px;">
                    <td class="menu-btn menu-icon-prescriptions menu-active" style="background: #4a90d9; border-radius: 8px;">
                        <a href="prescriptions.php" class="non-style-link-menu" style="color:white;"><div><p class="menu-text" style="color:white;">💊 Prescriptions</p></div></a>
                    </td>
                </tr>
            </table>
        </div>
        <div class="dash-body">
            <div class="view-container">
                <div class="view-header">
                    <div>
                        <h1>💊 Prescription Details</h1>
                        <p style="color:#6c7a8a; margin:0;">#<?php echo htmlspecialchars($row['prescription_number'] ?? 'N/A'); ?></p>
                    </div>
                    <span class="status <?php echo $status_class; ?>"><?php echo $row['status']; ?></span>
                </div>
                
                <!-- Prescription Card -->
                <div class="prescription-box">
                    <div class="medication">💊 <?php echo htmlspecialchars($row['medication_name']); ?></div>
                    <div class="details">
                        <strong>Dosage:</strong> <?php echo htmlspecialchars($row['dosage']); ?>
                        <span style="margin-left:15px;"><strong>Frequency:</strong> <?php echo htmlspecialchars($row['frequency']); ?></span>
                        <span style="margin-left:15px;"><strong>Duration:</strong> <?php echo htmlspecialchars($row['duration']); ?></span>
                    </div>
                    <?php if ($row['quantity']): ?>
                        <div class="details"><strong>Quantity:</strong> <?php echo $row['quantity']; ?> units</div>
                    <?php endif; ?>
                </div>
                
                <!-- Patient Info -->
                <div class="section-title">👤 Patient Information</div>
                <div class="detail-row">
                    <div class="detail-label">Name</div>
                    <div class="detail-value"><strong><?php echo htmlspecialchars($patient_name); ?></strong></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Email</div>
                    <div class="detail-value"><?php echo htmlspecialchars($row['patient_email']); ?></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Phone</div>
                    <div class="detail-value"><?php echo htmlspecialchars($row['patient_phone'] ?? 'N/A'); ?></div>
                </div>
                
                <!-- Doctor Info -->
                <div class="section-title">👨‍⚕️ Prescribing Doctor</div>
                <div class="detail-row">
                    <div class="detail-label">Name</div>
                    <div class="detail-value"><strong><?php echo htmlspecialchars($doctor_name); ?></strong></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Email</div>
                    <div class="detail-value"><?php echo htmlspecialchars($row['doctor_email']); ?></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Doctor #</div>
                    <div class="detail-value"><?php echo htmlspecialchars($row['doctor_number']); ?></div>
                </div>
                
                <!-- Prescription Details -->
                <div class="section-title">📋 Prescription Details</div>
                <div class="detail-row">
                    <div class="detail-label">Prescription Date</div>
                    <div class="detail-value"><?php echo $row['prescription_date']; ?></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Status</div>
                    <div class="detail-value">
                        <span class="status <?php echo $status_class; ?>"><?php echo $row['status']; ?></span>
                    </div>
                </div>
                <?php if ($row['instructions']): ?>
                    <div class="detail-row">
                        <div class="detail-label">Instructions</div>
                        <div class="detail-value"><?php echo nl2br(htmlspecialchars($row['instructions'])); ?></div>
                    </div>
                <?php endif; ?>
                <div class="detail-row">
                    <div class="detail-label">Created</div>
                    <div class="detail-value"><?php echo $row['created_at']; ?></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Last Updated</div>
                    <div class="detail-value"><?php echo $row['updated_at']; ?></div>
                </div>
                
                <!-- Action Buttons -->
                <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:25px;">
                    <a href="prescriptions.php" class="btn-back">← Back</a>
                    <a href="edit-prescription.php?id=<?php echo $row['id']; ?>" class="btn-edit">✏️ Edit</a>
                    <a href="delete-prescription.php?id=<?php echo $row['id']; ?>" onclick="return confirm('Delete this prescription?')" class="btn-delete">🗑️ Delete</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>