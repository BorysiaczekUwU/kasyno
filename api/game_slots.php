<?php
session_start();
header('Content-Type: application/json');
require_once '../config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'You must be logged in to play.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);
$bet = isset($data['bet']) ? floatval($data['bet']) : 0;

if ($bet <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid bet amount.']);
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT balance FROM users WHERE id = ?');
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if ($user['balance'] < $bet) {
        echo json_encode(['success' => false, 'message' => 'Insufficient balance.']);
        $pdo->rollBack();
        exit;
    }

    $new_balance = $user['balance'] - $bet;
    $stmt = $pdo->prepare('UPDATE users SET balance = ? WHERE id = ?');
    $stmt->execute([$new_balance, $user_id]);

    $symbols = ['🍒', '🔔', ' BAR', '🍋', '🍊', '🍉'];
    $reels = [
        $symbols[array_rand($symbols)],
        $symbols[array_rand($symbols)],
        $symbols[array_rand($symbols)]
    ];

    $winnings = 0;
    if ($reels[0] === $reels[1] && $reels[1] === $reels[2]) {
        if ($reels[0] === '🍒') $winnings = $bet * 5;
        elseif ($reels[0] === '🔔') $winnings = $bet * 10;
        elseif ($reels[0] === ' BAR') $winnings = $bet * 20;
        elseif ($reels[0] === '🍋') $winnings = $bet * 3;
        elseif ($reels[0] === '🍊') $winnings = $bet * 3;
        elseif ($reels[0] === '🍉') $winnings = $bet * 3;
    }

    $message = 'You lost!';
    if ($winnings > 0) {
        $new_balance += $winnings;
        $stmt = $pdo->prepare('UPDATE users SET balance = ? WHERE id = ?');
        $stmt->execute([$new_balance, $user_id]);
        $message = "You won " . number_format($winnings, 2) . "!";
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'reels' => $reels,
        'newBalance' => $new_balance,
        'message' => $message
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
}
