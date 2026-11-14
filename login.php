<?php
session_start();

// Clear session
$_SESSION = array();

// Set timezone
date_default_timezone_set('Africa/Kampala');

// Import database
include("connection.php");

$error = '';

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Get email - supports both 'email' and 'useremail'
    $email = '';
    if (isset($_POST['email']) && !empty($_POST['email'])) {
        $email = trim($_POST['email']);
    } elseif (isset($_POST['useremail']) && !empty($_POST['useremail'])) {
        $email = trim($_POST['useremail']);
    }
    
    // Get password - supports both 'password' and 'userpassword'
    $password = '';
    if (isset($_POST['password']) && !empty($_POST['password'])) {
        $password = $_POST['password'];
    } elseif (isset($_POST['userpassword']) && !empty($_POST['userpassword'])) {
        $password = $_POST['userpassword'];
    }
    
    if (!empty($email) && !empty($password)) {
        
        // Sanitize email
        $email = filter_var($email, FILTER_SANITIZE_EMAIL);
        
        // Check user in database
        $stmt = $database->prepare("
            SELECT u.*, r.role_name 
            FROM users u 
            JOIN roles r ON u.role_id = r.id 
            WHERE u.email = ? AND u.is_active = 1
        ");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Debug - Uncomment to see what's happening
            // echo "Password from DB: " . $user['password'] . "<br>";
            // echo "Password entered: " . $password . "<br>";
            // echo "Verify result: " . (password_verify($password, $user['password']) ? 'true' : 'false');
            // exit;
            
            if (password_verify($password, $user['password'])) {
                
                // Set session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role_name'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name'] = $user['last_name'];
                $_SESSION['full_name'] = $user['first_name'] . ' ' . $user['last_name'];
                
                // Update last login
                $update_stmt = $database->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $update_stmt->bind_param("i", $user['id']);
                $update_stmt->execute();
                
                // Redirect based on role
                switch($user['role_name']) {
                    case 'admin':
                        header('Location: admin/index.php');
                        break;
                    case 'doctor':
                        header('Location: doctor/index.php');
                        break;
                    case 'nurse':
                        header('Location: nurse/index.php');
                        break;
                    case 'records_officer':
                        header('Location: records/index.php');
                        break;
                    case 'lab_technician':
                        header('Location: laboratory/index.php');
                        break;
                    case 'pharmacist':
                        header('Location: pharmacy/index.php');
                        break;
                    default:
                        header('Location: patient/index.php');
                }
                exit;
                
            } else {
                $error = 'Invalid email or password';
            }
        } else {
            $error = 'Account not found. Please check your email.';
        }
        
    } else {
        $error = 'Please enter both email and password';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Kiruddu Patient Portal</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #e8edf5 0%, #d4e0f0 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .login-container {
            background: white;
            padding: 45px 40px;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
            width: 100%;
            max-width: 400px;
        }
        .logo {
            text-align: center;
            font-size: 32px;
            font-weight: 700;
            color: #1a3a5c;
            margin-bottom: 5px;
        }
        .logo span { color: #4a90d9; }
        .logo-sub {
            text-align: center;
            font-size: 13px;
            color: #6c7a8a;
            margin-bottom: 25px;
        }
        h1 {
            text-align: center;
            color: #1a3a5c;
            font-size: 22px;
            margin-bottom: 5px;
        }
        .sub-text {
            text-align: center;
            color: #6c7a8a;
            margin-bottom: 25px;
            font-size: 14px;
        }
        .form-group {
            margin-bottom: 18px;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
            font-size: 14px;
        }
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 15px;
            box-sizing: border-box;
            transition: border-color 0.3s;
        }
        .form-group input:focus {
            border-color: #4a90d9;
            outline: none;
            box-shadow: 0 0 0 3px rgba(74,144,217,0.1);
        }
        .btn-login {
            width: 100%;
            padding: 14px;
            background: #4a90d9;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
        }
        .btn-login:hover {
            background: #357abd;
        }
        .error-message {
            background: #f8d7da;
            color: #dc3545;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
            text-align: center;
            font-size: 14px;
        }
        .signup-link {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
            color: #6c7a8a;
        }
        .signup-link a {
            color: #4a90d9;
            text-decoration: none;
            font-weight: 600;
        }
        .signup-link a:hover {
            text-decoration: underline;
        }
        .test-creds {
            background: #e8f0fe;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
            font-size: 13px;
            border: 1px solid #d4e0f0;
        }
        .test-creds strong {
            display: block;
            margin-bottom: 5px;
            color: #1a3a5c;
            font-size: 13px;
        }
        .test-creds .row {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
            border-bottom: 1px solid #d4e0f0;
        }
        .test-creds .row:last-child {
            border-bottom: none;
        }
        .test-creds .label {
            color: #6c7a8a;
        }
        .test-creds .value {
            font-weight: 600;
            color: #1a3a5c;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo">Kiruddu<span>.</span></div>
        <div class="logo-sub">National Referral Hospital</div>
        
        <h1>Welcome Back!</h1>
        <p class="sub-text">Login to access your patient information</p>
        
        <?php if(!empty($error)): ?>
            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" name="email" id="email" placeholder="Enter your email" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" name="password" id="password" placeholder="Enter your password" required>
            </div>
            
            <button type="submit" class="btn-login">Login</button>
        </form>
        
        <div class="signup-link">
            Don't have an account? <a href="signup.php">Sign Up</a>
        </div>
        
        <div class="test-creds">
            <strong>🔑 Test Credentials:</strong>
            <div class="row">
                <span class="label">Email:</span>
                <span class="value">admin@edoc.com</span>
            </div>
            <div class="row">
                <span class="label">Password:</span>
                <span class="value">123</span>
            </div>
        </div>
    </div>
</body>
</html>