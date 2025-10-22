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
    <title>Ruletka - Kasyno Online</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .roulette-wheel { width: 300px; height: 300px; border-radius: 50%; border: 10px solid #8B4513; position: relative; margin: 2rem auto; transition: transform 4s ease-out; }
        .wheel-number { position: absolute; width: 100%; height: 100%; text-align: center; font-size: 14px; font-weight: bold; }
        .betting-board { display: grid; grid-template-columns: repeat(13, 1fr); gap: 2px; max-width: 800px; margin: 2rem auto; }
        .bet-spot { background-color: #065f46; padding: 1rem; text-align: center; cursor: pointer; border: 1px solid #047857; }
        .bet-spot:hover { background-color: #047857; }
        .bet-spot.red { background-color: #dc2626; } .bet-spot.black { background-color: #171717; } .bet-spot.zero { background-color: #16a34a; }
    </style>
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
        <h1 class="text-4xl font-bold mb-6 text-yellow-400">Ruletka</h1>
        <div id="rouletteWheel" class="roulette-wheel"></div>
        <div class="betting-board" id="bettingBoard"></div>
        <div id="controls" class="mt-8">
            <input type="number" id="betAmount" value="10" min="1" class="bg-gray-700 border border-gray-600 rounded-lg py-2 px-3 text-center w-48 focus:outline-none focus:border-yellow-400">
            <button id="spinButton" class="bg-yellow-500 hover:bg-yellow-600 text-gray-900 font-bold py-2 px-6 rounded-lg ml-4">Zakręć</button>
        </div>
        <div id="message" class="mt-6 text-xl h-8"></div>
        <div id="currentBets" class="mt-4">
             <h3 class="text-lg font-bold">Twoje Zakłady:</h3>
             <ul id="betsList" class="list-disc list-inside"></ul>
        </div>
    </div>

    <script src="../assets/js/roulette.js"></script>
</body>
</html>
