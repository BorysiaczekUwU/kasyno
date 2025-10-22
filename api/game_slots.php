<?php
header('Content-Type: application/json');
require_once '../config.php'; // Zawiera już session_start() i połączenie $conn

// Zabezpieczenie i weryfikacja danych wejściowych
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Musisz być zalogowany, aby grać.']);
    exit;
}
$user_id = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);
$bet = isset($data['bet']) ? floatval($data['bet']) : 0;

if ($bet <= 0) {
    echo json_encode(['success' => false, 'message' => 'Nieprawidłowa kwota zakładu.']);
    exit;
}

try {
    $conn->begin_transaction();

    // Pobranie i zablokowanie rekordu użytkownika
    $stmt = $conn->prepare('SELECT balance FROM users WHERE id = ? FOR UPDATE');
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if (!$user || $user['balance'] < $bet) {
        throw new Exception('Niewystarczające saldo.');
    }

    // Odjęcie stawki
    $new_balance = $user['balance'] - $bet;
    $stmt_update = $conn->prepare('UPDATE users SET balance = ? WHERE id = ?');
    $stmt_update->bind_param('di', $new_balance, $user_id);
    $stmt_update->execute();

    // Logika gry
    $symbols = ['🍒', '🔔', 'BAR', '🍋', '🍊', '🍉'];
    $reels = [$symbols[array_rand($symbols)], $symbols[array_rand($symbols)], $symbols[array_rand($symbols)]];

    $winnings = 0;
    if ($reels[0] === $reels[1] && $reels[1] === $reels[2]) {
        $winnings = match ($reels[0]) {
            '🍒' => $bet * 5,
            '🔔' => $bet * 10,
            'BAR' => $bet * 20,
            '🍋', '🍊', '🍉' => $bet * 3,
            default => 0,
        };
    }

    $message = 'Przegrałeś!';
    if ($winnings > 0) {
        $new_balance += $winnings;
        $stmt_win = $conn->prepare('UPDATE users SET balance = ? WHERE id = ?');
        $stmt_win->bind_param('di', $new_balance, $user_id);
        $stmt_win->execute();
        $message = "Wygrałeś " . number_format($winnings, 2) . "!";
    }

    $conn->commit();

    echo json_encode([
        'success' => true,
        'reels' => $reels,
        'newBalance' => $new_balance,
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
