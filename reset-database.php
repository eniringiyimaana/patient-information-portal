<?php
// reset-database.php
// WARNING: This script will DELETE ALL data except admin user
// Use only for development/testing purposes

error_reporting(E_ALL);
ini_set('display_errors', 1);

include("connection.php");

// Security check - make sure admin exists before proceeding
$admin_check = $database->query("SELECT * FROM admin WHERE aemail = 'admin@edoc.com'");
if ($admin_check->num_rows == 0) {
    die("Admin account not found. Please set up admin first.");
}

echo "<!DOCTYPE html>
<html>
<head>
    <title>Database Reset</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 30px;
            background: #f5f7fa;
            border-radius: 12px;
            box-shadow: 0 5px 30px rgba(0,0,0,0.1);
        }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .warning { color: #ffc107; }
        .box {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            margin: 10px 0;
            border-left: 4px solid #4a90d9;
        }
        h1 { color: #1a3a5c; }
        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: #4a90d9;
            color: #fff;
            text-decoration: none;
            border-radius: 25px;
            margin-top: 20px;
            border: none;
            cursor: pointer;
        }
        .btn:hover { background: #357abd; }
        .btn-danger {
            background: #dc3545;
        }
        .btn-danger:hover {
            background: #c82333;
        }
        .btn-success {
            background: #28a745;
        }
        .btn-success:hover {
            background: #218838;
        }
        .log {
            background: #1a1a2e;
            color: #00ff88;
            padding: 15px;
            border-radius: 8px;
            font-family: monospace;
            font-size: 14px;
            max-height: 400px;
            overflow-y: auto;
            margin: 15px 0;
        }
        .log-item {
            padding: 3px 0;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        .log-item.success { color: #00ff88; }
        .log-item.error { color: #ff6b6b; }
    </style>
</head>
<body>";

echo "<h1>🔄 Database Reset Script</h1>";
echo "<p class='warning'><strong>⚠️ WARNING:</strong> This will delete all patient, doctor, and appointment data. Only the admin account will be preserved.</p>";

// Only execute if confirmation is provided
if (isset($_POST['confirm']) && $_POST['confirm'] === 'yes') {
    
    $logs = [];
    $errors = [];
    
    try {
        // Begin transaction
        $database->begin_transaction();
        
        // 1. Delete appointments
        $logs[] = "📋 Dropping appointment table...";
        if ($database->query("DROP TABLE IF EXISTS appointment")) {
            $logs[] = "✅ appointment table dropped successfully";
        } else {
            $errors[] = "❌ Failed to drop appointment table: " . $database->error;
        }
        
        // 2. Delete patients (but keep admin if in this table)
        $logs[] = "📋 Dropping patient table...";
        if ($database->query("DROP TABLE IF EXISTS patient")) {
            $logs[] = "✅ patient table dropped successfully";
        } else {
            $errors[] = "❌ Failed to drop patient table: " . $database->error;
        }
        
        // 3. Delete doctors (but keep admin if in this table)
        $logs[] = "📋 Dropping doctor table...";
        if ($database->query("DROP TABLE IF EXISTS doctor")) {
            $logs[] = "✅ doctor table dropped successfully";
        } else {
            $errors[] = "❌ Failed to drop doctor table: " . $database->error;
        }
        
        // 4. Delete schedule
        $logs[] = "📋 Dropping schedule table...";
        if ($database->query("DROP TABLE IF EXISTS schedule")) {
            $logs[] = "✅ schedule table dropped successfully";
        } else {
            $errors[] = "❌ Failed to drop schedule table: " . $database->error;
        }
        
        // 5. Delete webuser entries except admin
        $logs[] = "📋 Removing non-admin users from webuser table...";
        if ($database->query("DELETE FROM webuser WHERE usertype != 'a'")) {
            $logs[] = "✅ Non-admin users removed from webuser";
        } else {
            $errors[] = "❌ Failed to remove users from webuser: " . $database->error;
        }
        
        // 6. Recreate tables with fresh structure
        $logs[] = "📋 Recreating tables...";
        
        // Recreate patient table
        $create_patient = "CREATE TABLE IF NOT EXISTS patient (
            pid INT(11) NOT NULL AUTO_INCREMENT,
            pemail VARCHAR(255) DEFAULT NULL,
            pname VARCHAR(255) DEFAULT NULL,
            ppassword VARCHAR(255) DEFAULT NULL,
            paddress VARCHAR(255) DEFAULT NULL,
            pnic VARCHAR(15) DEFAULT NULL,
            pdob DATE DEFAULT NULL,
            ptel VARCHAR(15) DEFAULT NULL,
            PRIMARY KEY (pid)
        ) ENGINE=MyISAM AUTO_INCREMENT=1 DEFAULT CHARSET=latin1";
        
        if ($database->query($create_patient)) {
            $logs[] = "✅ patient table recreated";
        } else {
            $errors[] = "❌ Failed to recreate patient table: " . $database->error;
        }
        
        // Recreate doctor table
        $create_doctor = "CREATE TABLE IF NOT EXISTS doctor (
            docid INT(11) NOT NULL AUTO_INCREMENT,
            docemail VARCHAR(255) DEFAULT NULL,
            docname VARCHAR(255) DEFAULT NULL,
            docpassword VARCHAR(255) DEFAULT NULL,
            docnic VARCHAR(15) DEFAULT NULL,
            doctel VARCHAR(15) DEFAULT NULL,
            specialties INT(2) DEFAULT NULL,
            PRIMARY KEY (docid),
            KEY specialties (specialties)
        ) ENGINE=MyISAM AUTO_INCREMENT=1 DEFAULT CHARSET=latin1";
        
        if ($database->query($create_doctor)) {
            $logs[] = "✅ doctor table recreated";
        } else {
            $errors[] = "❌ Failed to recreate doctor table: " . $database->error;
        }
        
        // Recreate schedule table
        $create_schedule = "CREATE TABLE IF NOT EXISTS schedule (
            scheduleid INT(11) NOT NULL AUTO_INCREMENT,
            docid VARCHAR(255) DEFAULT NULL,
            title VARCHAR(255) DEFAULT NULL,
            scheduledate DATE DEFAULT NULL,
            scheduletime TIME DEFAULT NULL,
            nop INT(4) DEFAULT NULL,
            PRIMARY KEY (scheduleid),
            KEY docid (docid)
        ) ENGINE=MyISAM AUTO_INCREMENT=1 DEFAULT CHARSET=latin1";
        
        if ($database->query($create_schedule)) {
            $logs[] = "✅ schedule table recreated";
        } else {
            $errors[] = "❌ Failed to recreate schedule table: " . $database->error;
        }
        
        // Recreate appointment table
        $create_appointment = "CREATE TABLE IF NOT EXISTS appointment (
            appoid INT(11) NOT NULL AUTO_INCREMENT,
            pid INT(10) DEFAULT NULL,
            apponum INT(3) DEFAULT NULL,
            scheduleid INT(10) DEFAULT NULL,
            appodate DATE DEFAULT NULL,
            PRIMARY KEY (appoid),
            KEY pid (pid),
            KEY scheduleid (scheduleid)
        ) ENGINE=MyISAM AUTO_INCREMENT=1 DEFAULT CHARSET=latin1";
        
        if ($database->query($create_appointment)) {
            $logs[] = "✅ appointment table recreated";
        } else {
            $errors[] = "❌ Failed to recreate appointment table: " . $database->error;
        }
        
        // 7. Verify admin still exists
        $admin_check2 = $database->query("SELECT * FROM admin WHERE aemail = 'admin@edoc.com'");
        if ($admin_check2->num_rows > 0) {
            $logs[] = "✅ Admin account preserved: admin@edoc.com";
        } else {
            // Re-insert admin if missing
            $admin_restore = "INSERT INTO admin (aemail, apassword) VALUES ('admin@edoc.com', '123')";
            if ($database->query($admin_restore)) {
                $logs[] = "✅ Admin account restored: admin@edoc.com / 123";
            } else {
                $errors[] = "❌ Failed to restore admin account";
            }
        }
        
        // Commit transaction if no errors
        if (empty($errors)) {
            $database->commit();
            $logs[] = "🎉 Database reset completed successfully!";
        } else {
            $database->rollback();
            $logs[] = "❌ Errors occurred. Changes rolled back.";
        }
        
    } catch (Exception $e) {
        $database->rollback();
        $errors[] = "Exception: " . $e->getMessage();
        $logs[] = "❌ Database reset failed. Changes rolled back.";
    }
    
    // Display logs
    echo "<div class='log'>";
    foreach ($logs as $log) {
        $class = (strpos($log, '❌') !== false || strpos($log, 'Failed') !== false) ? 'error' : 'success';
        echo "<div class='log-item $class'>" . htmlspecialchars($log) . "</div>";
    }
    if (!empty($errors)) {
        echo "<div class='log-item error'>--- ERRORS ---</div>";
        foreach ($errors as $error) {
            echo "<div class='log-item error'>" . htmlspecialchars($error) . "</div>";
        }
    }
    echo "</div>";
    
    if (empty($errors)) {
        echo "<div class='box' style='border-left-color: #28a745;'>";
        echo "<h3 style='color: #28a745;'>✅ Reset Complete!</h3>";
        echo "<p>All data has been cleared. Only the admin account remains.</p>";
        echo "<p><strong>Admin Login:</strong> admin@edoc.com / 123</p>";
        echo "<a href='login.php' class='btn btn-success'>Go to Login</a>";
        echo "</div>";
    } else {
        echo "<div class='box' style='border-left-color: #dc3545;'>";
        echo "<h3 style='color: #dc3545;'>❌ Reset Failed</h3>";
        echo "<p>Please check the errors above and try again.</p>";
        echo "<a href='reset-database.php' class='btn btn-danger'>Try Again</a>";
        echo "</div>";
    }
    
} else {
    // Show confirmation form
    echo "<div class='box' style='border-left-color: #ffc107;'>";
    echo "<h3>⚠️ Confirm Database Reset</h3>";
    echo "<p>This action will permanently delete:</p>";
    echo "<ul>";
    echo "<li>All patient records</li>";
    echo "<li>All doctor records (except admin)</li>";
    echo "<li>All appointments</li>";
    echo "<li>All scheduled sessions</li>";
    echo "<li>All non-admin user accounts</li>";
    echo "</ul>";
    echo "<p><strong>Only the admin account will remain.</strong></p>";
    echo "<hr>";
    echo "<p><strong>Admin account:</strong> admin@edoc.com / 123</p>";
    echo "</div>";
    
    echo "<form method='POST' onsubmit='return confirm(\"Are you sure you want to delete all data? This cannot be undone!\");'>";
    echo "<input type='hidden' name='confirm' value='yes'>";
    echo "<button type='submit' class='btn btn-danger' style='margin-right:10px;'>🗑️ Yes, Reset Everything</button>";
    echo "<a href='login.php' class='btn'>Cancel</a>";
    echo "</form>";
}

echo "</body></html>";
?>