<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Cards - Stripe Payment</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
        }
        .card-item {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .card-info {
            flex-grow: 1;
        }
        .card-brand {
            text-transform: capitalize;
            font-weight: bold;
        }
        .card-number {
            color: #666;
        }
        .default-badge {
            background: #28a745;
            color: white;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 12px;
        }
        .btn {
            padding: 8px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-left: 5px;
        }
        .btn-primary {
            background: #007bff;
            color: white;
        }
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        .btn-success {
            background: #28a745;
            color: white;
        }
        .add-card-link {
            display: inline-block;
            background: #6772e5;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .message {
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
        }
        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <h2>My Saved Cards</h2>

    <a href="/add-card" class="add-card-link">Add New Card</a>

    <div id="messages"></div>

    <div id="cards-list">
        <!-- Cards will be loaded here -->
    </div>

    <script>
        const messages = document.getElementById('messages');
        const cardsList = document.getElementById('cards-list');

        // Get auth token (adjust based on your auth system)
        const token = localStorage.getItem('token');

        async function loadCards() {
            try {
                const response = await fetch('/api/cards', {
                    headers: {
                        'Authorization': `Bearer ${token}`,
                    }
                });

                const result = await response.json();

                if (response.ok) {
                    displayCards(result.cards);
                } else {
                    throw new Error(result.error || 'Failed to load cards');
                }
            } catch (error) {
                messages.innerHTML = `<div class="message error">${error.message}</div>`;
            }
        }

        function displayCards(cards) {
            if (cards.length === 0) {
                cardsList.innerHTML = '<p>No saved cards found.</p>';
                return;
            }

            cardsList.innerHTML = cards.map(card => `
                <div class="card-item">
                    <div class="card-info">
                        <div class="card-brand">${card.brand} **** **** **** ${card.last4}</div>
                        <div class="card-number">Expires ${card.exp_month}/${card.exp_year}</div>
                        ${card.is_default ? '<span class="default-badge">Default</span>' : ''}
                    </div>
                    <div>
                        ${!card.is_default ? `<button class="btn btn-success" onclick="setDefault(${card.id})">Set Default</button>` : ''}
                        <button class="btn btn-danger" onclick="deleteCard(${card.id})">Delete</button>
                    </div>
                </div>
            `).join('');
        }

        async function setDefault(cardId) {
            try {
                const response = await fetch('/api/cards/set-default', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${token}`,
                    },
                    body: JSON.stringify({ card_id: cardId })
                });

                const result = await response.json();

                if (response.ok) {
                    messages.innerHTML = '<div class="message success">Default card updated!</div>';
                    loadCards(); // Reload cards
                } else {
                    throw new Error(result.error || 'Failed to set default card');
                }
            } catch (error) {
                messages.innerHTML = `<div class="message error">${error.message}</div>`;
            }
        }

        async function deleteCard(cardId) {
            if (!confirm('Are you sure you want to delete this card?')) return;

            try {
                const response = await fetch(`/api/cards/${cardId}`, {
                    method: 'DELETE',
                    headers: {
                        'Authorization': `Bearer ${token}`,
                    }
                });

                const result = await response.json();

                if (response.ok) {
                    messages.innerHTML = '<div class="message success">Card deleted successfully!</div>';
                    loadCards(); // Reload cards
                } else {
                    throw new Error(result.error || 'Failed to delete card');
                }
            } catch (error) {
                messages.innerHTML = `<div class="message error">${error.message}</div>`;
            }
        }

        // Load cards on page load
        loadCards();
    </script>
</body>
</html>
