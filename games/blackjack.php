<?php
require_once '../config.php'; // Zawiera już session_start() i połączenie $conn

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$stmt = $conn->prepare('SELECT username, balance FROM users WHERE id = ?');
$stmt->bind_param('i', $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blackjack - Kasyno Online</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-gray-900 text-white">
    <nav class="bg-gray-800 p-4 flex justify-between items-center">
        <a href="../index.php" class="text-2xl font-bold text-yellow-400">Kasyno Online</a>
        <div>
            <span class="mr-4">Saldo: <span id="balance" class="text-yellow-400 font-bold"><?php echo number_format($user['balance'], 2); ?></span></span>
            <a href="../logout.php" class="bg-red-500 hover:bg-red-600 text-white font-bold py-2 px-4 rounded-lg">Wyloguj</a>
        </div>
    </nav>

    <div class="container mx-auto p-8 text-center">
        <h1 class="text-4xl font-bold mb-6 text-yellow-400">Blackjack</h1>

        <div class="bg-green-800 p-6 rounded-lg shadow-lg max-w-4xl mx-auto">
            <div id="dealerHand" class="mb-8">
                <h2 class="text-2xl font-bold mb-2">Ręka Krupiera</h2>
                <div class="cards flex justify-center space-x-2 h-24"></div>
            </div>
            <div id="playerHand" class="mb-8">
                <h2 class="text-2xl font-bold mb-2">Twoja Ręka</h2>
                <div class="cards flex justify-center space-x-2 h-24"></div>
            </div>
        </div>

        <div id="game-controls" class="mt-8">
            <div id="betting-controls">
                <input type="number" id="betAmount" value="10" min="1" class="bg-gray-700 border border-gray-600 rounded-lg py-2 px-3 text-center w-48 focus:outline-none focus:border-yellow-400">
                <button id="dealButton" class="bg-yellow-500 hover:bg-yellow-600 text-gray-900 font-bold py-2 px-6 rounded-lg ml-4">Rozdaj</button>
            </div>
            <div id="action-controls" class="hidden">
                <button id="hitButton" class="bg-blue-500 hover:bg-blue-600 text-white font-bold py-2 px-6 rounded-lg">Dobierz</button>
                <button id="standButton" class="bg-red-500 hover:bg-red-600 text-white font-bold py-2 px-6 rounded-lg ml-4">Stój</button>
            </div>
        </div>

        <div id="message" class="mt-6 text-xl h-8"></div>
    </div>

    <script src="../assets/js/blackjack.js"></script>
</body>
</html>
