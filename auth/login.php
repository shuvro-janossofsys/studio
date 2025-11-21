<?php
include '../config/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $phone = sanitize_input($_POST['phone']);
    $password = $_POST['password'];

    $query = "SELECT * FROM users WHERE phone = ? AND status = 'active'";
    $stmt = $db->prepare($query);
    $stmt->execute([$phone]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];
        
        // Redirect based on role
        switch($user['role']) {
            case 'admin':
                header("Location: ../admin/dashboard.php");
                break;
            case 'hr':
                header("Location: ../dashboard/hr_dashboard.php");
                break;
            case 'editor':
                header("Location: ../dashboard/editor_dashboard.php");
                break;
            default:
                header("Location: ../dashboard/user_dashboard.php");
        }
        exit;
    } else {
        $error = "Invalid phone number or password!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Studio89</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .auth-container {
            min-height: 100vh;
            background: linear-gradient(135deg, #000000 0%, #1a1a1a 100%);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .auth-card {
            background: rgba(26, 26, 26, 0.9);
            backdrop-filter: blur(15px);
            border: 1px solid #C0C0C0;
            border-radius: 20px;
            padding: 2rem;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5);
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <h2 class="text-white text-center mb-4">Login to Studio89</h2>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="mb-3">
                    <input type="tel" class="form-control" name="phone" placeholder="Phone Number" required>
                </div>
                <div class="mb-3">
                    <input type="password" class="form-control" name="password" placeholder="Password" required>
                </div>
                <button type="submit" class="btn btn-light w-100">Login</button>
            </form>
            
            <div class="text-center mt-3">
                <a href="register.php" class="text-light">Don't have an account? Register</a>
            </div>
        </div>
    </div>
</body>
</html>