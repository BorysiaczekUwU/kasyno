<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT username, balance, last_daily_bonus FROM users WHERE id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$bonus_message = '';
$today = date('Y-m-d');
if ($user['last_daily_bonus'] === null || $user['last_daily_bonus'] < $today) {
    $new_balance = $user['balance'] + 50.00;
    $stmt = $pdo->prepare('UPDATE users SET balance = ?, last_daily_bonus = ? WHERE id = ?');
    if ($stmt->execute([$new_balance, $today, $user_id])) {
        $user['balance'] = $new_balance;
        $bonus_message = 'Congratulations! You have received your daily bonus of 50.00!';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Online Casino</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white">
    <nav class="bg-gray-800 p-4 flex justify-between items-center">
        <h1 class="text-2xl font-bold text-yellow-400">Online Casino</h1>
        <div>
            <span class="mr-4">Welcome, <?php echo htmlspecialchars($user['username']); ?>!</span>
            <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white font-bold py-2 px-4 rounded-lg">Logout</a>
        </div>
    </nav>

    <div class="container mx-auto p-8">
        <div class="bg-gray-800 p-6 rounded-lg shadow-lg mb-8">
            <h2 class="text-xl font-bold mb-2">Your Balance</h2>
            <p class="text-3xl text-yellow-400"><?php echo number_format($user['balance'], 2); ?></p>
        </div>

        <?php if (!empty($bonus_message)): ?>
            <div class="bg-green-500 text-white p-4 rounded-lg mb-8">
                <p><?php echo $bonus_message; ?></p>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <a href="games/slots.php" class="bg-gray-800 p-6 rounded-lg shadow-lg text-center hover:bg-gray-700 transition">
                <h3 class="text-2xl font-bold mb-2">Slot Machine</h3>
                <p>Spin the reels and win big!</p>
            </a>
            <a href="games/blackjack.php" class="bg-gray-800 p-6 rounded-lg shadow-lg text-center hover:bg-gray-700 transition">
                <h3 class="text-2xl font-bold mb-2">Blackjack</h3>
                <p>Beat the dealer without going over 21.</p>
            </a>
            <a href="games/roulette.php" class="bg-gray-800 p-6 rounded-lg shadow-lg text-center hover:bg-gray-700 transition">
                <h3 class="text-2xl font-bold mb-2">Roulette</h3>
                <p>Place your bets and spin the wheel.</p>
            </a>
        </div>

        <div class="mt-8 text-center">
            <a href="ranking.php" class="text-yellow-400 hover:underline">View Player Rankings</a>
        </div>
    </div>
</body>
</html>
