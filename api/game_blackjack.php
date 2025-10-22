<?php
header('Content-Type: application/json');
require_once '../config.php'; // Zawiera już session_start() i połączenie $conn

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Musisz być zalogowany, aby grać.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

// --- Funkcje Pomocnicze ---
// (Funkcje createDeck, getCardValue, calculateHandValue pozostają bez zmian)
function createDeck() { $suits=['♥','♦','♣','♠']; $ranks=['2','3','4','5','6','7','8','9','10','J','Q','K','A']; $deck=[]; foreach($suits as $suit){foreach($ranks as $rank){$deck[]=['rank'=>$rank,'suit'=>$suit];}} shuffle($deck); return $deck; }
function getCardValue($card){$rank=$card['rank']; if(is_numeric($rank)){return (int)$rank;} if(in_array($rank,['J','Q','K'])){return 10;} if($rank==='A'){return 11;} return 0;}
function calculateHandValue($hand){$value=0; $numAces=0; foreach($hand as $card){$value+=getCardValue($card); if($card['rank']==='A') $numAces++;} while($value>21 && $numAces>0){$value-=10; $numAces--;} return $value;}

try {
    if ($action === 'deal') {
        $bet = floatval($data['bet']);
        $conn->begin_transaction();

        $stmt = $conn->prepare('SELECT balance FROM users WHERE id = ? FOR UPDATE');
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($bet <= 0 || $bet > $user['balance']) throw new Exception('Nieprawidłowa kwota zakładu.');

        $newBalance = $user['balance'] - $bet;
        $stmt_update = $conn->prepare('UPDATE users SET balance = ? WHERE id = ?');
        $stmt_update->bind_param('di', $newBalance, $user_id);
        $stmt_update->execute();

        $deck = createDeck();
        $_SESSION['blackjack_game'] = ['deck' => $deck, 'playerHand' => [array_pop($deck), array_pop($deck)], 'dealerHand' => [array_pop($deck), array_pop($deck)], 'bet' => $bet];
        $conn->commit();

        $game = $_SESSION['blackjack_game'];
        echo json_encode(['success'=>true, 'gameState'=>['playerHand'=>$game['playerHand'], 'dealerHand'=>[$game['dealerHand'][0],['rank'=>'?','suit'=>'?']], 'playerValue'=>calculateHandValue($game['playerHand'])], 'newBalance'=>$newBalance]);
        exit;
    }

    $game = $_SESSION['blackjack_game'] ?? null;
    if (!$game) throw new Exception('Nie znaleziono aktywnej gry.');

    if ($action === 'hit') {
        $game['playerHand'][] = array_pop($game['deck']);
        $_SESSION['blackjack_game'] = $game;
        $playerValue = calculateHandValue($game['playerHand']);

        if ($playerValue > 21) {
            unset($_SESSION['blackjack_game']);
            echo json_encode(['success'=>true, 'gameState'=>['playerHand'=>$game['playerHand'], 'dealerHand'=>$game['dealerHand'], 'playerValue'=>$playerValue, 'dealerValue'=>calculateHandValue($game['dealerHand'])], 'message'=>'Przegrana! Przekroczyłeś 21.']);
        } else {
            echo json_encode(['success'=>true, 'gameState'=>['playerHand'=>$game['playerHand'], 'dealerHand'=>[$game['dealerHand'][0],['rank'=>'?','suit'=>'?']], 'playerValue'=>$playerValue]]);
        }
        exit;
    }

    if ($action === 'stand') {
        while (calculateHandValue($game['dealerHand']) < 17) $game['dealerHand'][] = array_pop($game['deck']);

        $playerValue = calculateHandValue($game['playerHand']);
        $dealerValue = calculateHandValue($game['dealerHand']);
        $bet = $game['bet'];
        $winnings = 0;

        if ($dealerValue > 21 || $playerValue > $dealerValue) { $winnings = $bet * 2; $message = 'Wygrałeś!'; }
        elseif ($playerValue < $dealerValue) { $message = 'Krupier wygrywa.'; }
        else { $winnings = $bet; $message = 'Remis!'; }

        $newBalance = null;
        if ($winnings > 0) {
            $conn->begin_transaction();
            $stmt = $conn->prepare('UPDATE users SET balance = balance + ? WHERE id = ?');
            $stmt->bind_param('di', $winnings, $user_id);
            $stmt->execute();

            $stmt_bal = $conn->prepare('SELECT balance FROM users WHERE id = ?');
            $stmt_bal->bind_param('i', $user_id);
            $stmt_bal->execute();
            $newBalance = $stmt_bal->get_result()->fetch_assoc()['balance'];
            $conn->commit();
        }

        unset($_SESSION['blackjack_game']);
        echo json_encode(['success'=>true, 'gameState'=>['playerHand'=>$game['playerHand'], 'dealerHand'=>$game['dealerHand'], 'playerValue'=>$playerValue, 'dealerValue'=>$dealerValue], 'newBalance'=>$newBalance, 'message'=>$message]);
        exit;
    }

    throw new Exception('Nieprawidłowa akcja.');

} catch (Exception $e) {
    if ($conn->in_transaction) $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} finally {
    if (isset($stmt)) $stmt->close();
    if (isset($stmt_update)) $stmt_update->close();
    if (isset($stmt_bal)) $stmt_bal->close();
    $conn->close();
}
?>
