document.addEventListener('DOMContentLoaded', function () {
    const dealButton = document.getElementById('dealButton');
    const hitButton = document.getElementById('hitButton');
    const standButton = document.getElementById('standButton');
    const betAmountInput = document.getElementById('betAmount');
    const balanceElement = document.getElementById('balance');
    const playerHandElement = document.querySelector('#playerHand .cards');
    const dealerHandElement = document.querySelector('#dealerHand .cards');
    const messageElement = document.getElementById('message');
    const bettingControls = document.getElementById('betting-controls');
    const actionControls = document.getElementById('action-controls');

    const renderCard = (card) => {
        const cardDiv = document.createElement('div');
        cardDiv.className = 'bg-white text-black rounded-lg w-16 h-24 flex items-center justify-center text-2xl font-bold';
        cardDiv.textContent = `${card.rank}${card.suit}`;
        return cardDiv;
    };

    const updateUI = (data) => {
        if (data.newBalance !== undefined) {
            balanceElement.textContent = data.newBalance.toFixed(2);
        }

        if (data.gameState) {
            playerHandElement.innerHTML = '';
            data.gameState.playerHand.forEach(card => playerHandElement.appendChild(renderCard(card)));

            dealerHandElement.innerHTML = '';
            data.gameState.dealerHand.forEach(card => dealerHandElement.appendChild(renderCard(card)));
        }

        if (data.message) {
            messageElement.textContent = data.message;
            bettingControls.style.display = 'block';
            actionControls.classList.add('hidden');
        }
    };

    const sendGameRequest = async (action, bet = null) => {
        const body = { action };
        if (bet) {
            body.bet = bet;
        }

        try {
            const response = await fetch('../api/game_blackjack.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(body)
            });
            const data = await response.json();

            if (data.success) {
                updateUI(data);
            } else {
                messageElement.textContent = data.message;
            }
        } catch (error) {
            console.error('Error:', error);
            messageElement.textContent = 'An error occurred.';
        }
    };

    dealButton.addEventListener('click', () => {
        const bet = parseFloat(betAmountInput.value);
        if (isNaN(bet) || bet <= 0) {
            messageElement.textContent = 'Invalid bet amount.';
            return;
        }
        messageElement.textContent = '';
        bettingControls.style.display = 'none';
        actionControls.classList.remove('hidden');
        sendGameRequest('deal', bet);
    });

    hitButton.addEventListener('click', () => sendGameRequest('hit'));
    standButton.addEventListener('click', () => sendGameRequest('stand'));
});
