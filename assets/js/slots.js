document.addEventListener('DOMContentLoaded', function () {
    const spinButton = document.getElementById('spinButton');
    const betAmountInput = document.getElementById('betAmount');
    const balanceElement = document.getElementById('balance');
    const reelsElements = document.querySelectorAll('.reel');
    const messageElement = document.getElementById('message');

    spinButton.addEventListener('click', async function () {
        const bet = parseFloat(betAmountInput.value);
        if (isNaN(bet) || bet <= 0) {
            messageElement.textContent = 'Please enter a valid bet amount.';
            return;
        }

        spinButton.disabled = true;
        messageElement.textContent = 'Spinning...';
        reelsElements.forEach(reel => reel.textContent = '?');

        try {
            console.log('Sending API request...');
            const response = await fetch('../api/game_slots.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ bet: bet })
            });
            console.log('API response received.');

            const data = await response.json();
            console.log('API data:', data);

            if (data.success) {
                balanceElement.textContent = data.newBalance.toFixed(2);
                messageElement.textContent = data.message;
                data.reels.forEach((symbol, index) => {
                    reelsElements[index].textContent = symbol;
                });
            } else {
                messageElement.textContent = data.message;
            }
        } catch (error) {
            console.error('Error:', error);
            messageElement.textContent = 'An error occurred. Please try again.';
        } finally {
            spinButton.disabled = false;
        }
    });
});
