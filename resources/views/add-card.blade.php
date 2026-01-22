<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Card - Stripe Payment</title>
    <script src="https://js.stripe.com/v3/"></script>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 400px;
            margin: 50px auto;
            padding: 20px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
        }
        input {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        button {
            background: #6772e5;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            width: 100%;
        }
        button:hover {
            background: #5469d4;
        }
        .message {
            margin-top: 15px;
            padding: 10px;
            border-radius: 4px;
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
    <h2>Add New Card</h2>

    <form id="card-form">
        <div class="form-group">
            <label for="card-number">Card Number</label>
            <div id="card-number" class="StripeElement"></div>
        </div>

        <div class="form-group">
            <label for="card-expiry">Expiry Date</label>
            <div id="card-expiry" class="StripeElement"></div>
        </div>

        <div class="form-group">
            <label for="card-cvc">CVC</label>
            <div id="card-cvc" class="StripeElement"></div>
        </div>

        <button type="submit" id="submit-button">Add Card</button>
    </form>

    <div id="messages"></div>

    <script>
        // Initialize Stripe
        const stripe = Stripe('{{ config("services.stripe.key") }}'); // Replace with your publishable key
        const elements = stripe.elements();

        // Create card elements
        const cardNumber = elements.create('cardNumber');
        const cardExpiry = elements.create('cardExpiry');
        const cardCvc = elements.create('cardCvc');

        // Mount elements
        cardNumber.mount('#card-number');
        cardExpiry.mount('#card-expiry');
        cardCvc.mount('#card-cvc');

        // Handle form submission
        const form = document.getElementById('card-form');
        const submitButton = document.getElementById('submit-button');
        const messages = document.getElementById('messages');

        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            submitButton.disabled = true;
            submitButton.textContent = 'Adding Card...';
            messages.innerHTML = '';

            try {
                // Create token
                const {token, error} = await stripe.createToken(cardNumber);

                if (error) {
                    throw error;
                }

                // Send token to server
                const response = await fetch('/api/cards/add', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${localStorage.getItem('token')}`, // Adjust based on your auth
                    },
                    body: JSON.stringify({
                        token: token.id
                    })
                });

                const result = await response.json();

                if (response.ok) {
                    messages.innerHTML = '<div class="message success">Card added successfully!</div>';
                    form.reset();
                    // Optionally redirect or refresh card list
                } else {
                    throw new Error(result.error || 'Failed to add card');
                }

            } catch (error) {
                messages.innerHTML = `<div class="message error">${error.message}</div>`;
            } finally {
                submitButton.disabled = false;
                submitButton.textContent = 'Add Card';
            }
        });
    </script>
</body>
</html>
