<?php
header('Content-Type: application/json');
require_once '../config.php'; // Zawiera już session_start() i połączenie $conn

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Musisz być zalogowany, aby grać.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);
$bets = $data['bets'] ?? [];
$totalBet = 0;

if (empty($bets)) {
    echo json_encode(['success' => false, 'message' => 'Nie postawiono żadnych zakładów.']);
    exit;
}

foreach ($bets as $betType => $amount) {
    if (!is_numeric($amount) || $amount <= 0) {
        echo json_encode(['success' => false, 'message' => 'Nieprawidłowa kwota zakładu dla ' . htmlspecialchars($betType)]);
        exit;
    }
    $totalBet += $amount;
}

try {
    $conn->begin_transaction();

    // Pobranie i zablokowanie rekordu użytkownika
    $stmt = $conn->prepare('SELECT balance FROM users WHERE id = ? FOR UPDATE');
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if (!$user || $user['balance'] < $totalBet) {
        throw new Exception('Niewystarczające saldo.');
    }

    // Odjęcie całkowitej stawki
    $newBalance = $user['balance'] - $totalBet;
    $stmt_update = $conn->prepare('UPDATE users SET balance = ? WHERE id = ?');
    $stmt_update->bind_param('di', $newBalance, $user_id);
    $stmt_update->execute();

    // Logika losowania
    $winningNumber = rand(0, 36);
    $redNumbers = [1, 3, 5, 7, 9, 12, 14, 16, 18, 19, 21, 23, 25, 27, 30, 32, 34, 36];
    $winningColor = ($winningNumber == 0) ? 'green' : (in_array($winningNumber, $redNumbers) ? 'red' : 'black');

    $winnings = 0;
    foreach ($bets as $betType => $amount) {
        $parts = explode('_', $betType);
        $type = $parts[0];
        $value = $parts[1] ?? null;

        if ($type === 'number' && $winningNumber == $value) $winnings += $amount * 35; // Payout 35 to 1
        if ($type === 'red' && $winningColor === 'red') $winnings += $amount * 2;
        if ($type === 'black' && $winningColor === 'black') $winnings += $amount * 2;
        if ($type === 'even' && $winningNumber != 0 && $winningNumber % 2 == 0) $winnings += $amount * 2;
        if ($type === 'odd' && $winningNumber % 2 != 0) $winnings += $amount * 2;
    }

    $message = "Wygrywający numer to {$winningNumber} ({$winningColor}).";
    if ($winnings > 0) {
        $newBalance += $winnings;
        $stmt_win = $conn->prepare('UPDATE users SET balance = ? WHERE id = ?');
        $stmt_win->bind_param('di', $newBalance, $user_id);
        $stmt_win->execute();
        $message .= " Wygrałeś " . number_format($winnings, 2) . "!";
    } else {
        $message .= " Przegrałeś.";
    }

    $conn->commit();

    echo json_encode([
        'success' => true,
        'winningNumber' => $winningNumber,
        'newBalance' => $newBalance,
        'message' => $message
    ]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} finally {
    if (isset($stmt)) $stmt->close();
    if (isset($stmt_update)) $stmt_update->close();
    if (isset($stmt_win)) $stmt_win->close();
    $conn->close();
}
?>
