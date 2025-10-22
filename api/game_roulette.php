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
$bets = $data['bets'] ?? [];
$totalBet = 0;

if (empty($bets)) {
    echo json_encode(['success' => false, 'message' => 'No bets placed.']);
    exit;
}

foreach ($bets as $betType => $amount) {
    if (!is_numeric($amount) || $amount <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid bet amount for ' . $betType]);
        exit;
    }
    $totalBet += $amount;
}


try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT balance FROM users WHERE id = ?');
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if ($user['balance'] < $totalBet) {
        echo json_encode(['success' => false, 'message' => 'Insufficient balance.']);
        $pdo->rollBack();
        exit;
    }

    // Deduct total bet
    $newBalance = $user['balance'] - $totalBet;
    $stmt = $pdo->prepare('UPDATE users SET balance = ? WHERE id = ?');
    $stmt->execute([$newBalance, $user_id]);

    // Spin the wheel
    $winningNumber = rand(0, 36);
    $redNumbers = [1, 3, 5, 7, 9, 12, 14, 16, 18, 19, 21, 23, 25, 27, 30, 32, 34, 36];
    $winningColor = ($winningNumber == 0) ? 'green' : (in_array($winningNumber, $redNumbers) ? 'red' : 'black');

    $winnings = 0;

    foreach ($bets as $betType => $amount) {
        $betParts = explode('_', $betType);
        $type = $betParts[0];
        $value = $betParts[1] ?? null;

        if ($type === 'number' && $winningNumber == $value) {
            $winnings += $amount * 36;
        }
        if ($type === 'red' && $winningColor === 'red') {
            $winnings += $amount * 2;
        }
        if ($type === 'black' && $winningColor === 'black') {
            $winnings += $amount * 2;
        }
        if ($type === 'even' && $winningNumber != 0 && $winningNumber % 2 == 0) {
            $winnings += $amount * 2;
        }
        if ($type === 'odd' && $winningNumber % 2 != 0) {
            $winnings += $amount * 2;
        }
        // Other bet types (dozens, columns, etc.) can be added here
    }

    $message = "The winning number is {$winningNumber} ({$winningColor}).";
    if ($winnings > 0) {
        $newBalance += $winnings;
        $stmt = $pdo->prepare('UPDATE users SET balance = ? WHERE id = ?');
        $stmt->execute([$newBalance, $user_id]);
        $message .= " You won " . number_format($winnings, 2) . "!";
    } else {
        $message .= " You lost.";
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'winningNumber' => $winningNumber,
        'newBalance' => $newBalance,
        'message' => $message
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'An error occurred.']);
}
