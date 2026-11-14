<?php
// hash-generator.php - Generate password hashes

echo "<!DOCTYPE html>
<html>
<head>
    <title>Password Hash Generator</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 600px; margin: 50px auto; padding: 20px; }
        .box { background: #f5f7fa; padding: 20px; border-radius: 8px; margin: 10px 0; }
        .hash { background: #1a1a2e; color: #00ff88; padding: 10px; border-radius: 5px; font-family: monospace; word-break: break-all; }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #4a90d9; color: white; }
        .btn { display: inline-block; padding: 10px 20px; background: #4a90d9; color: white; text-decoration: none; border-radius: 5px; border: none; cursor: pointer; }
        .btn:hover { background: #357abd; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        input, textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; box-sizing: border-box; margin: 5px 0; font-size: 14px; }
        .match-found { background: #d4edda; padding: 15px; border-radius: 5px; border: 1px solid #c3e6cb; }
        .match-not-found { background: #f8d7da; padding: 15px; border-radius: 5px; border: 1px solid #f5c6cb; }
    </style>
</head>
<body>
    <h1>🔐 Password Hash Generator</h1>
    
    <div class='box'>
        <h3>Generate Single Password Hash</h3>
        <form method='POST'>
            <label>Enter Password:</label>
            <input type='text' name='password' placeholder='Enter password to hash' required>
            <button type='submit' name='generate' class='btn'>Generate Hash</button>
        </form>";

if (isset($_POST['generate']) && !empty($_POST['password'])) {
    $password = $_POST['password'];
    $hash = password_hash($password, PASSWORD_DEFAULT);
    
    echo "
        <div style='margin-top:15px;padding:15px;background:#e8f0fe;border-radius:8px;'>
            <p><strong>Password:</strong> " . htmlspecialchars($password) . "</p>
            <p><strong>Hash:</strong></p>
            <div class='hash'>" . htmlspecialchars($hash) . "</div>
            <p style='margin-top:10px;'>
                <strong>SQL to update:</strong><br>
                <code style='background:#f8f9fa;padding:10px;display:block;border:1px solid #ddd;'>
                UPDATE users SET password = '" . htmlspecialchars($hash) . "' WHERE email = 'your_email@example.com';
                </code>
            </p>
        </div>
    ";
}

echo "
    </div>
    
    <div class='box'>
        <h3>🔍 Hash Lookup & Verification</h3>
        <form method='POST'>
            <label>Enter Hash to verify:</label>
            <input type='text' name='hash_to_check' placeholder='$2y$10$...' style='font-family:monospace;'>
            <button type='submit' name='verify_hash' class='btn'>Verify Hash</button>
        </form>";

if (isset($_POST['verify_hash']) && !empty($_POST['hash_to_check'])) {
    $hash_to_check = trim($_POST['hash_to_check']);
    
    echo "<div style='margin-top:15px;'>";
    
    // Check if it's a valid hash format
    if (password_get_info($hash_to_check)['algo'] === 0) {
        echo "<div class='match-not-found'>
            <strong>❌ Invalid Hash Format</strong><br>
            The provided string does not appear to be a valid password hash.
        </div>";
    } else {
        echo "<h4>Hash Verification Options:</h4>";
        
        // Option 1: Manual password entry for verification
        echo "
        <form method='POST' style='margin-top:10px;'>
            <input type='hidden' name='hash_to_check' value='" . htmlspecialchars($hash_to_check) . "'>
            <label>Enter password to test against this hash:</label>
            <input type='text' name='test_password' placeholder='Enter password to test'>
            <button type='submit' name='test_hash' class='btn'>Test Password</button>
        </form>";
        
        // Option 2: Try common passwords
        echo "<p style='margin-top:15px;'><strong>Or try common passwords:</strong></p>";
        $common_passwords = ['123', '123456', 'password', 'admin', 'admin123', 'password123', 'letmein', 'welcome'];
        $found_match = false;
        
        echo "<div style='display:flex;flex-wrap:wrap;gap:5px;margin-top:5px;'>";
        foreach ($common_passwords as $pwd) {
            if (password_verify($pwd, $hash_to_check)) {
                echo "<div class='match-found' style='padding:5px 10px;border-radius:3px;'>
                    ✅ <strong>" . htmlspecialchars($pwd) . "</strong>
                </div>";
                $found_match = true;
            } else {
                echo "<div style='background:#f8f9fa;padding:5px 10px;border-radius:3px;border:1px solid #ddd;'>
                    " . htmlspecialchars($pwd) . "
                </div>";
            }
        }
        echo "</div>";
        
        if ($found_match) {
            echo "<div class='match-found' style='margin-top:10px;'>
                ✅ <strong>Match found!</strong> One of the common passwords matches this hash.
            </div>";
        } else {
            echo "<div class='match-not-found' style='margin-top:10px;'>
                ❌ <strong>No common passwords matched.</strong> This hash may be from a unique password.
            </div>";
        }
    }
    echo "</div>";
}

// Handle password test against hash
if (isset($_POST['test_hash']) && !empty($_POST['hash_to_check']) && isset($_POST['test_password'])) {
    $hash_to_check = trim($_POST['hash_to_check']);
    $test_password = $_POST['test_password'];
    
    echo "<div style='margin-top:15px;padding:15px;border-radius:8px;'>";
    if (password_verify($test_password, $hash_to_check)) {
        echo "<div class='match-found'>
            ✅ <strong>Password Verified!</strong><br>
            The password '<strong>" . htmlspecialchars($test_password) . "</strong>' matches this hash.
        </div>";
    } else {
        echo "<div class='match-not-found'>
            ❌ <strong>Password Does NOT Match</strong><br>
            The password '<strong>" . htmlspecialchars($test_password) . "</strong>' does NOT match this hash.
        </div>";
    }
    echo "</div>";
}

echo "
    </div>
    
    <div class='box'>
        <h3>Generate Multiple Password Hashes</h3>
        <form method='POST'>
            <label>Enter passwords (one per line):</label>
            <textarea name='passwords' rows='5' placeholder='password1&#10;password2&#10;password3'></textarea>
            <button type='submit' name='generate_multiple' class='btn'>Generate Hashes</button>
        </form>
    ";

if (isset($_POST['generate_multiple']) && !empty($_POST['passwords'])) {
    $passwords = explode("\n", trim($_POST['passwords']));
    
    echo "
        <div style='margin-top:15px;'>
            <h4>Generated Hashes:</h4>
            <table>
                <tr><th>Password</th><th>Hash</th></tr>
    ";
    
    foreach ($passwords as $pwd) {
        $pwd = trim($pwd);
        if (!empty($pwd)) {
            $hash = password_hash($pwd, PASSWORD_DEFAULT);
            echo "
                <tr>
                    <td><strong>" . htmlspecialchars($pwd) . "</strong></td>
                    <td><code style='font-size:12px;'>" . htmlspecialchars($hash) . "</code></td>
                </tr>
            ";
        }
    }
    
    echo "
            </table>
            <p><strong>SQL to update all:</strong></p>
            <code style='background:#f8f9fa;padding:10px;display:block;border:1px solid #ddd;font-size:12px;word-break:break-all;'>
    ";
    
    foreach ($passwords as $pwd) {
        $pwd = trim($pwd);
        if (!empty($pwd)) {
            $hash = password_hash($pwd, PASSWORD_DEFAULT);
            echo "UPDATE users SET password = '" . htmlspecialchars($hash) . "' WHERE email = 'user@example.com';\n";
        }
    }
    
    echo "
            </code>
        </div>
    ";
}

echo "
    </div>
    
    <div class='box'>
        <h3>Common Passwords with Hashes</h3>
        <table>
            <tr><th>Password</th><th>Hash (PASSWORD_DEFAULT)</th></tr>
    ";

$common_passwords = ['123', '123456', 'password', 'admin', 'admin123', 'password123', 'letmein', 'welcome'];

foreach ($common_passwords as $pwd) {
    $hash = password_hash($pwd, PASSWORD_DEFAULT);
    echo "
        <tr>
            <td><strong>" . htmlspecialchars($pwd) . "</strong></td>
            <td><code style='font-size:11px;'>" . htmlspecialchars($hash) . "</code></td>
        </tr>
    ";
}

echo "
        </table>
    </div>
    
    <div class='box'>
        <h3>SQL Ready Hashes</h3>
        <p>Copy and paste these directly into your SQL:</p>
        <code style='background:#f8f9fa;padding:10px;display:block;border:1px solid #ddd;font-size:12px;word-break:break-all;'>
    ";

foreach ($common_passwords as $pwd) {
    $hash = password_hash($pwd, PASSWORD_DEFAULT);
    echo "-- Password: " . htmlspecialchars($pwd) . "\n";
    echo "UPDATE users SET password = '" . htmlspecialchars($hash) . "' WHERE email = 'user@example.com';\n\n";
}

echo "
        </code>
    </div>
</body>
</html>
";
?>