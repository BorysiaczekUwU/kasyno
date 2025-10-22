<?php
require_once 'config.php'; // Zawiera już session_start()

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $errors = [];

    // Walidacja danych wejściowych
    if (empty($username)) $errors[] = 'Nazwa użytkownika jest wymagana';
    if (empty($password)) $errors[] = 'Hasło jest wymagane';

    if (empty($errors)) {
        // Wyszukanie użytkownika w bazie danych
        $stmt = $conn->prepare('SELECT id, password_hash FROM users WHERE username = ?');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {
            // Weryfikacja hasła
            if (password_verify($password, $user['password_hash'])) {
                // Poprawne logowanie -> zapisanie ID do sesji
                $_SESSION['user_id'] = $user['id'];
                header('Location: index.php');
                exit;
            } else {
                $errors[] = 'Nieprawidłowa nazwa użytkownika lub hasło';
            }
        } else {
            $errors[] = 'Nieprawidłowa nazwa użytkownika lub hasło';
        }
        $stmt->close();
    }
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logowanie - Kasyno Online</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white flex items-center justify-center min-h-screen">
    <div class="bg-gray-800 p-8 rounded-lg shadow-lg w-full max-w-md">
        <h1 class="text-3xl font-bold mb-6 text-center text-yellow-400">Logowanie</h1>
        <?php if (!empty($errors)): ?>
            <div class="bg-red-500 text-white p-4 rounded-lg mb-6">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <form action="login.php" method="POST">
            <div class="mb-4">
                <label for="username" class="block text-sm font-bold mb-2">Nazwa użytkownika</label>
                <input type="text" id="username" name="username" required class="w-full bg-gray-700 border border-gray-600 rounded-lg py-2 px-3 focus:outline-none focus:border-yellow-400">
            </div>
            <div class="mb-6">
                <label for="password" class="block text-sm font-bold mb-2">Hasło</label>
                <input type="password" id="password" name="password" required class="w-full bg-gray-700 border border-gray-600 rounded-lg py-2 px-3 focus:outline-none focus:border-yellow-400">
            </div>
            <button type="submit" class="w-full bg-yellow-500 hover:bg-yellow-600 text-gray-900 font-bold py-2 px-4 rounded-lg focus:outline-none focus:shadow-outline">Zaloguj się</button>
        </form>
        <p class="text-center mt-4">
            Nie masz konta? <a href="register.php" class="text-yellow-400 hover:underline">Zarejestruj się tutaj</a>
        </p>
    </div>
</body>
</html>
