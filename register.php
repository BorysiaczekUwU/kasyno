<?php
session_start();
require_once 'config.php';

function log_message($message) {
    file_put_contents('debug.log', date('[Y-m-d H:i:s] ') . $message . "\n", FILE_APPEND);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    log_message('POST request received.');
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $password_repeat = $_POST['password_repeat'];
    $errors = [];

    if (empty($username)) {
        $errors[] = 'Username is required';
    }
    if (empty($email)) {
        $errors[] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }
    if (empty($password)) {
        $errors[] = 'Password is required';
    }
    if ($password !== $password_repeat) {
        $errors[] = 'Passwords do not match';
    }

    if (empty($errors)) {
        log_message('Validation passed.');
        try {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                $errors[] = 'Username or email already exists';
                log_message('User already exists.');
            } else {
                log_message('User does not exist. Creating new user.');
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)');
                if ($stmt->execute([$username, $email, $password_hash])) {
                    log_message('User created successfully.');
                    $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ?');
                    $stmt->execute([$username]);
                    $user = $stmt->fetch();
                    $_SESSION['user_id'] = $user['id'];
                    log_message('User ID ' . $user['id'] . ' stored in session. Redirecting...');
                    header('Location: index.php');
                    die();
                } else {
                    $errors[] = 'Something went wrong. Please try again later.';
                    log_message('Failed to create user.');
                }
            }
        } catch (PDOException $e) {
            log_message('Database error: ' . $e->getMessage());
            $errors[] = 'Database error. Please try again later.';
        }
    } else {
        log_message('Validation failed: ' . implode(', ', $errors));
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Online Casino</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white flex items-center justify-center min-h-screen">
    <div class="bg-gray-800 p-8 rounded-lg shadow-lg w-full max-w-md">
        <h1 class="text-3xl font-bold mb-6 text-center text-yellow-400">Create an Account</h1>
        <?php if (!empty($errors)): ?>
            <div class="bg-red-500 text-white p-4 rounded-lg mb-6">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <form id="registerForm" action="register.php" method="POST" novalidate>
            <div class="mb-4">
                <label for="username" class="block text-sm font-bold mb-2">Username</label>
                <input type="text" id="username" name="username" required class="w-full bg-gray-700 border border-gray-600 rounded-lg py-2 px-3 focus:outline-none focus:border-yellow-400">
                <p class="text-red-500 text-xs italic mt-1 hidden" id="usernameError">Username is required.</p>
            </div>
            <div class="mb-4">
                <label for="email" class="block text-sm font-bold mb-2">Email</label>
                <input type="email" id="email" name="email" required class="w-full bg-gray-700 border border-gray-600 rounded-lg py-2 px-3 focus:outline-none focus:border-yellow-400">
                 <p class="text-red-500 text-xs italic mt-1 hidden" id="emailError">Please enter a valid email.</p>
            </div>
            <div class="mb-4">
                <label for="password" class="block text-sm font-bold mb-2">Password</label>
                <input type="password" id="password" name="password" required class="w-full bg-gray-700 border border-gray-600 rounded-lg py-2 px-3 focus:outline-none focus:border-yellow-400">
                <p class="text-red-500 text-xs italic mt-1 hidden" id="passwordError">Password is required.</p>
            </div>
            <div class="mb-6">
                <label for="password_repeat" class="block text-sm font-bold mb-2">Repeat Password</label>
                <input type="password" id="password_repeat" name="password_repeat" required class="w-full bg-gray-700 border border-gray-600 rounded-lg py-2 px-3 focus:outline-none focus:border-yellow-400">
                <p class="text-red-500 text-xs italic mt-1 hidden" id="passwordRepeatError">Passwords do not match.</p>
            </div>
            <button type="submit" class="w-full bg-yellow-500 hover:bg-yellow-600 text-gray-900 font-bold py-2 px-4 rounded-lg focus:outline-none focus:shadow-outline">Register</button>
        </form>
        <p class="text-center mt-4">
            Already have an account? <a href="login.php" class="text-yellow-400 hover:underline">Login here</a>
        </p>
    </div>

    <script src="assets/js/register.js"></script>
</body>
</html>
