<?php
require_once 'config.php'; // Zawiera już session_start()

// Zabezpieczenie przed niezalogowanymi użytkownikami
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$bonus_message = '';

// Pobranie danych użytkownika
$stmt = $conn->prepare('SELECT username, balance, last_daily_bonus FROM users WHERE id = ?');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if ($user) {
    // Logika codziennego bonusu
    $today = date('Y-m-d');
    if ($user['last_daily_bonus'] === null || $user['last_daily_bonus'] < $today) {
        $new_balance = $user['balance'] + 50.00;

        $stmt_update = $conn->prepare('UPDATE users SET balance = ?, last_daily_bonus = ? WHERE id = ?');
        $stmt_update->bind_param('dsi', $new_balance, $today, $user_id);

        if ($stmt_update->execute()) {
            $user['balance'] = $new_balance; // Zaktualizuj saldo w bieżącym widoku
            $bonus_message = 'Gratulacje! Otrzymałeś codzienny bonus w wysokości 50.00!';
        }
        $stmt_update->close();
    }
} else {
    // Jeśli z jakiegoś powodu nie można znaleźć użytkownika, wyloguj
    header('Location: logout.php');
    exit;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Główny - Kasyno Online</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white">
    <nav class="bg-gray-800 p-4 flex justify-between items-center">
        <h1 class="text-2xl font-bold text-yellow-400">Kasyno Online</h1>
        <div>
            <span class="mr-4">Witaj, <?php echo htmlspecialchars($user['username']); ?>!</span>
            <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white font-bold py-2 px-4 rounded-lg">Wyloguj</a>
        </div>
    </nav>

    <div class="container mx-auto p-8">
        <div class="bg-gray-800 p-6 rounded-lg shadow-lg mb-8">
            <h2 class="text-xl font-bold mb-2">Twoje Saldo</h2>
            <p class="text-3xl text-yellow-400"><?php echo number_format($user['balance'], 2); ?></p>
        </div>

        <?php if (!empty($bonus_message)): ?>
            <div class="bg-green-500 text-white p-4 rounded-lg mb-8">
                <p><?php echo $bonus_message; ?></p>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <a href="games/slots.php" class="bg-gray-800 p-6 rounded-lg shadow-lg text-center hover:bg-gray-700 transition">
                <h3 class="text-2xl font-bold mb-2">Jednoręki Bandyta</h3>
                <p>Zakręć bębnami i wygraj!</p>
            </a>
            <a href="games/blackjack.php" class="bg-gray-800 p-6 rounded-lg shadow-lg text-center hover:bg-gray-700 transition">
                <h3 class="text-2xl font-bold mb-2">Blackjack</h3>
                <p>Pokonaj krupiera, nie przekraczając 21.</p>
            </a>
            <a href="games/roulette.php" class="bg-gray-800 p-6 rounded-lg shadow-lg text-center hover:bg-gray-700 transition">
                <h3 class="text-2xl font-bold mb-2">Ruletka</h3>
                <p>Obstaw zakłady i zakręć kołem.</p>
            </a>
        </div>

        <div class="mt-8 text-center">
            <a href="ranking.php" class="text-yellow-400 hover:underline">Zobacz Ranking Graczy</a>
        </div>
    </div>
</body>
</html>
