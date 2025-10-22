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
$action = $data['action'] ?? '';

// --- Helper Functions ---

function createDeck() {
    $suits = ['♥', '♦', '♣', '♠'];
    $ranks = ['2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K', 'A'];
    $deck = [];
    foreach ($suits as $suit) {
        foreach ($ranks as $rank) {
            $deck[] = ['rank' => $rank, 'suit' => $suit];
        }
    }
    shuffle($deck);
    return $deck;
}

function getCardValue($card) {
    $rank = $card['rank'];
    if (is_numeric($rank)) {
        return (int)$rank;
    }
    if (in_array($rank, ['J', 'Q', 'K'])) {
        return 10;
    }
    if ($rank === 'A') {
        return 11; // Initially treat Ace as 11
    }
    return 0;
}

function calculateHandValue($hand) {
    $value = 0;
    $numAces = 0;
    foreach ($hand as $card) {
        $value += getCardValue($card);
        if ($card['rank'] === 'A') {
            $numAces++;
        }
    }
    // Adjust for Aces if value is over 21
    while ($value > 21 && $numAces > 0) {
        $value -= 10;
        $numAces--;
    }
    return $value;
}

// --- Game Logic ---

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT balance FROM users WHERE id = ?');
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if ($action === 'deal') {
        $bet = floatval($data['bet']);
        if ($bet <= 0 || $bet > $user['balance']) {
            echo json_encode(['success' => false, 'message' => 'Invalid bet amount.']);
            $pdo->rollBack();
            exit;
        }

        // Start a new game
        $deck = createDeck();
        $playerHand = [array_pop($deck), array_pop($deck)];
        $dealerHand = [array_pop($deck), array_pop($deck)];

        $_SESSION['blackjack_game'] = [
            'deck' => $deck,
            'playerHand' => $playerHand,
            'dealerHand' => $dealerHand,
            'bet' => $bet
        ];

        // Deduct bet
        $newBalance = $user['balance'] - $bet;
        $stmt = $pdo->prepare('UPDATE users SET balance = ? WHERE id = ?');
        $stmt->execute([$newBalance, $user_id]);

        $pdo->commit();
        echo json_encode([
            'success' => true,
            'gameState' => [
                'playerHand' => $playerHand,
                'dealerHand' => [$dealerHand[0], ['rank' => '?', 'suit' => '?']], // Hide one dealer card
                'playerValue' => calculateHandValue($playerHand),
                'dealerValue' => '?'
            ],
            'newBalance' => $newBalance
        ]);
        exit;
    }

    // For 'hit' and 'stand', retrieve game from session
    $game = $_SESSION['blackjack_game'] ?? null;
    if (!$game) {
        echo json_encode(['success' => false, 'message' => 'No active game found.']);
        $pdo->rollBack();
        exit;
    }

    if ($action === 'hit') {
        $game['playerHand'][] = array_pop($game['deck']);
        $playerValue = calculateHandValue($game['playerHand']);

        $_SESSION['blackjack_game'] = $game;

        if ($playerValue > 21) {
            // Player busts, game over
            unset($_SESSION['blackjack_game']);
            $pdo->commit();
            echo json_encode([
                'success' => true,
                'gameState' => [
                    'playerHand' => $game['playerHand'],
                    'dealerHand' => $game['dealerHand'],
                    'playerValue' => $playerValue,
                    'dealerValue' => calculateHandValue($game['dealerHand'])
                ],
                'message' => 'Bust! You lose.'
            ]);
        } else {
            // Game continues
            $pdo->commit();
            echo json_encode([
                'success' => true,
                'gameState' => [
                    'playerHand' => $game['playerHand'],
                    'dealerHand' => [$game['dealerHand'][0], ['rank' => '?', 'suit' => '?']],
                    'playerValue' => $playerValue,
                    'dealerValue' => '?'
                ]
            ]);
        }
        exit;
    }

    if ($action === 'stand') {
        // Dealer's turn
        while (calculateHandValue($game['dealerHand']) < 17) {
            $game['dealerHand'][] = array_pop($game['deck']);
        }

        $playerValue = calculateHandValue($game['playerHand']);
        $dealerValue = calculateHandValue($game['dealerHand']);
        $bet = $game['bet'];
        $winnings = 0;
        $message = '';

        if ($dealerValue > 21 || $playerValue > $dealerValue) {
            $winnings = $bet * 2;
            $message = 'You win!';
        } elseif ($playerValue < $dealerValue) {
            $message = 'Dealer wins.';
        } else {
            $winnings = $bet; // Push
            $message = 'Push!';
        }

        if ($winnings > 0) {
            $newBalance = $user['balance'] + $winnings;
            $stmt = $pdo->prepare('UPDATE users SET balance = ? WHERE id = ?');
            $stmt->execute([$newBalance, $user_id]);
        } else {
            $newBalance = $user['balance'];
        }

        unset($_SESSION['blackjack_game']);
        $pdo->commit();

        echo json_encode([
            'success' => true,
            'gameState' => [
                'playerHand' => $game['playerHand'],
                'dealerHand' => $game['dealerHand'],
                'playerValue' => $playerValue,
                'dealerValue' => $dealerValue
            ],
            'newBalance' => $newBalance,
            'message' => $message
        ]);
        exit;
    }

    // If no valid action, rollback
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Invalid action.']);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'An error occurred. ' . $e->getMessage()]);
}
