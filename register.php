<?php
require_once 'config.php'; // Zawiera już session_start()

function log_debug($message) {
    file_put_contents('debug.log', date('[Y-m-d H:i:s] ') . $message . "\n", FILE_APPEND);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $password_repeat = $_POST['password_repeat'];
    $errors = [];

    // Walidacja...
    if (empty($username)) $errors[] = 'Nazwa użytkownika jest wymagana';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Nieprawidłowy format e-mail';
    if (empty($password)) $errors[] = 'Hasło jest wymagane';
    if ($password !== $password_repeat) $errors[] = 'Hasła się nie zgadzają';

    if (empty($errors)) {
        $stmt_check = $conn->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
        $stmt_check->bind_param('ss', $username, $email);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows > 0) {
            $errors[] = 'Nazwa użytkownika lub e-mail już istnieje';
            log_debug("Rejestracja nieudana: Użytkownik {$username} lub e-mail {$email} już istnieje.");
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt_insert = $conn->prepare('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)');
            $stmt_insert->bind_param('sss', $username, $email, $password_hash);

            if ($stmt_insert->execute()) {
                $_SESSION['user_id'] = $stmt_insert->insert_id;
                log_debug("Rejestracja udana: Użytkownik {$username} został utworzony z ID: {$stmt_insert->insert_id}. Przekierowanie...");
                header('Location: index.php');
                exit;
            } else {
                $errors[] = 'Wystąpił błąd. Spróbuj ponownie później.';
                log_debug("Błąd wykonania zapytania INSERT: " . $stmt_insert->error);
            }
            $stmt_insert->close();
        }
        $stmt_check->close();
    }
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rejestracja - Kasyno Online</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white flex items-center justify-center min-h-screen">
    <div class="bg-gray-800 p-8 rounded-lg shadow-lg w-full max-w-md">
        <h1 class="text-3xl font-bold mb-6 text-center text-yellow-400">Utwórz Konto</h1>
        <?php if (!empty($errors)): ?>
            <div class="bg-red-500 text-white p-4 rounded-lg mb-6">
                <?php foreach ($errors as $error): ?><p><?php echo htmlspecialchars($error); ?></p><?php endforeach; ?>
            </div>
        <?php endif; ?>
        <form id="registerForm" action="register.php" method="POST" novalidate>
            <div class="mb-4">
                <label for="username" class="block text-sm font-bold mb-2">Nazwa użytkownika</label>
                <input type="text" id="username" name="username" required class="w-full bg-gray-700 border border-gray-600 rounded-lg py-2 px-3 focus:outline-none focus:border-yellow-400">
            </div>
            <div class="mb-4">
                <label for="email" class="block text-sm font-bold mb-2">E-mail</label>
                <input type="email" id="email" name="email" required class="w-full bg-gray-700 border border-gray-600 rounded-lg py-2 px-3 focus:outline-none focus:border-yellow-400">
            </div>
            <div class="mb-4">
                <label for="password" class="block text-sm font-bold mb-2">Hasło</label>
                <input type="password" id="password" name="password" required class="w-full bg-gray-700 border border-gray-600 rounded-lg py-2 px-3 focus:outline-none focus:border-yellow-400">
            </div>
            <div class="mb-6">
                <label for="password_repeat" class="block text-sm font-bold mb-2">Powtórz hasło</label>
                <input type="password" id="password_repeat" name="password_repeat" required class="w-full bg-gray-700 border border-gray-600 rounded-lg py-2 px-3 focus:outline-none focus:border-yellow-400">
            </div>
            <button type="submit" class="w-full bg-yellow-500 hover:bg-yellow-600 text-gray-900 font-bold py-2 px-4 rounded-lg focus:outline-none focus:shadow-outline">Zarejestruj się</button>
        </form>
        <p class="text-center mt-4">Masz już konto? <a href="login.php" class="text-yellow-400 hover:underline">Zaloguj się tutaj</a></p>
    </div>
    <script src="assets/js/register.js"></script>
</body>
</html>
