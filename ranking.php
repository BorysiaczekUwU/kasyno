<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$stmt = $pdo->query('SELECT username, balance FROM users ORDER BY balance DESC LIMIT 100');
$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Player Rankings - Online Casino</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white">
    <nav class="bg-gray-800 p-4 flex justify-between items-center">
        <a href="index.php" class="text-2xl font-bold text-yellow-400">Online Casino</a>
        <div>
            <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white font-bold py-2 px-4 rounded-lg">Logout</a>
        </div>
    </nav>

    <div class="container mx-auto p-8">
        <h1 class="text-3xl font-bold mb-6 text-center text-yellow-400">Player Rankings</h1>
        <div class="bg-gray-800 p-6 rounded-lg shadow-lg">
            <table class="w-full text-left">
                <thead>
                    <tr class="border-b border-gray-700">
                        <th class="p-4">Rank</th>
                        <th class="p-4">Username</th>
                        <th class="p-4 text-right">Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $index => $user): ?>
                        <tr class="border-b border-gray-700">
                            <td class="p-4"><?php echo $index + 1; ?></td>
                            <td class="p-4"><?php echo htmlspecialchars($user['username']); ?></td>
                            <td class="p-4 text-right text-yellow-400"><?php echo number_format($user['balance'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
