document.addEventListener('DOMContentLoaded', function () {
    const bettingBoard = document.getElementById('bettingBoard');
    const spinButton = document.getElementById('spinButton');
    const betAmountInput = document.getElementById('betAmount');
    const balanceElement = document.getElementById('balance');
    const messageElement = document.getElementById('message');
    const betsList = document.getElementById('betsList');
    const rouletteWheel = document.getElementById('rouletteWheel');

    let currentBets = {};
    const numbers = [
        { n: 0, c: 'zero' }, { n: 3, c: 'red' }, { n: 6, c: 'black' }, { n: 9, c: 'red' }, { n: 12, c: 'red' },
        { n: 15, c: 'black' }, { n: 18, c: 'red' }, { n: 21, c: 'red' }, { n: 24, c: 'black' }, { n: 27, c: 'red' },
        { n: 30, c: 'red' }, { n: 33, c: 'black' }, { n: 36, c: 'red' }, { n: 2, c: 'black' }, { n: 5, c: 'red' },
        { n: 8, c: 'black' }, { n: 11, c: 'black' }, { n: 14, c: 'red' }, { n: 17, c: 'black' }, { n: 20, c: 'black' },
        { n: 23, c: 'red' }, { n: 26, c: 'black' }, { n: 29, c: 'black' }, { n: 32, c: 'red' }, { n: 35, c: 'black' },
        { n: 1, c: 'red' }, { n: 4, c: 'black' }, { n: 7, c: 'red' }, { n: 10, c: 'black' }, { n: 13, c: 'black' },
        { n: 16, c: 'red' }, { n: 19, c: 'red' }, { n: 22, c: 'black' }, { n: 25, c: 'red' }, { n: 28, c: 'black' },
        { n: 31, c: 'black' }, { n: 34, c: 'red' }
    ];

    // Create Betting Board
    bettingBoard.innerHTML = '<div class="bet-spot zero" data-bet="number_0">0</div>';
    for (let i = 1; i <= 36; i++) {
        const color = numbers.find(num => num.n === i).c;
        bettingBoard.innerHTML += `<div class="bet-spot ${color}" data-bet="number_${i}">${i}</div>`;
    }
    bettingBoard.innerHTML += '<div class="bet-spot red" data-bet="red">RED</div>';
    bettingBoard.innerHTML += '<div class="bet-spot black" data-bet="black">BLACK</div>';
    bettingBoard.innerHTML += '<div class="bet-spot" data-bet="even">EVEN</div>';
    bettingBoard.innerHTML += '<div class="bet-spot" data-bet="odd">ODD</div>';

    // Create Wheel
    numbers.forEach((num, i) => {
        const angle = (360 / numbers.length) * i;
        const wheelNumber = document.createElement('div');
        wheelNumber.className = 'wheel-number';
        wheelNumber.style.transform = `rotate(${angle}deg)`;
        wheelNumber.innerHTML = `<span style="display:block; transform: rotate(-90deg);">${num.n}</span>`;
        rouletteWheel.appendChild(wheelNumber);
    });

    bettingBoard.addEventListener('click', function (e) {
        if (e.target.classList.contains('bet-spot')) {
            const betType = e.target.dataset.bet;
            const betAmount = parseFloat(betAmountInput.value);
            if (isNaN(betAmount) || betAmount <= 0) {
                messageElement.textContent = "Please enter a valid bet amount first.";
                return;
            }
            currentBets[betType] = (currentBets[betType] || 0) + betAmount;
            updateBetsList();
        }
    });

    function updateBetsList() {
        betsList.innerHTML = '';
        for (const bet in currentBets) {
            const li = document.createElement('li');
            li.textContent = `${bet.replace('_', ' ')}: ${currentBets[bet].toFixed(2)}`;
            betsList.appendChild(li);
        }
    }

    spinButton.addEventListener('click', async function () {
        if (Object.keys(currentBets).length === 0) {
            messageElement.textContent = "Please place a bet.";
            return;
        }

        spinButton.disabled = true;
        messageElement.textContent = "Spinning...";

        try {
            const response = await fetch('../api/game_roulette.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ bets: currentBets })
            });
            const data = await response.json();

            if (data.success) {
                const winningIndex = numbers.findIndex(n => n.n === data.winningNumber);
                const baseAngle = 360 * 5; // Spin 5 times
                const finalAngle = baseAngle - (360 / numbers.length) * winningIndex;
                rouletteWheel.style.transform = `rotate(${finalAngle}deg)`;

                setTimeout(() => {
                    balanceElement.textContent = data.newBalance.toFixed(2);
                    messageElement.textContent = data.message;
                    spinButton.disabled = false;
                    currentBets = {};
                    updateBetsList();
                }, 4000); // Wait for animation to finish
            } else {
                messageElement.textContent = data.message;
                spinButton.disabled = false;
            }
        } catch (error) {
            console.error('Error:', error);
            messageElement.textContent = "An error occurred.";
            spinButton.disabled = false;
        }
    });
});
