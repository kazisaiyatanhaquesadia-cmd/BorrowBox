<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Withdraw Coins - BorrowBox</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            color: #222;
            padding: 30px;
        }

        .container {
            max-width: 650px;
            margin: auto;
        }

        .back {
            display: inline-block;
            margin-bottom: 20px;
            text-decoration: none;
            color: #333;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        h1 {
            margin-bottom: 10px;
        }

        .subtitle {
            color: #666;
            margin-bottom: 25px;
        }

        .balance-box {
            background: #222;
            color: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .balance-box p {
            color: #ddd;
            margin-bottom: 10px;
        }

        .balance {
            font-size: 32px;
            font-weight: bold;
        }

        .conversion {
            background: #f1f5f9;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
            line-height: 1.7;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        input, select {
            width: 100%;
            padding: 13px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 15px;
        }

        input:focus, select:focus {
            outline: none;
            border-color: #444;
        }

        .amount-info {
            margin-top: 8px;
            color: #666;
            font-size: 14px;
        }

        .calculation {
            background: #f8f8f8;
            border: 1px solid #eee;
            padding: 18px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .calculation p {
            margin-bottom: 8px;
        }

        .calculation strong {
            font-size: 18px;
        }

        .alert {
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .error {
            background: #ffe5e5;
            color: #b00020;
        }

        .success {
            background: #e5ffe9;
            color: #16752c;
        }

        .btn {
            width: 100%;
            padding: 15px;
            background: #222;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
        }

        .btn:hover {
            background: #444;
        }

        .note {
            margin-top: 20px;
            font-size: 14px;
            color: #666;
            line-height: 1.6;
        }

        @media(max-width: 600px) {
            body {
                padding: 15px;
            }

            .card {
                padding: 20px;
            }

            .balance {
                font-size: 27px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <a href="{{ route('coins.index') }}" class="back">
        ← Back to My Wallet
    </a>

    <div class="card">

        <h1>Withdraw Money</h1>

        <p class="subtitle">
            Convert your reward coins into cash.
        </p>

        <div class="balance-box">
            <p>Available Coin Balance</p>

            <div class="balance">
                🪙 {{ number_format($wallet->balance) }} Coins
            </div>
        </div>

        <div class="conversion">
            <strong>Conversion Rate</strong><br>
            10 Coins = ৳1<br>
            Minimum Withdrawal = ৳300<br>
            Required Coins = 3,000
        </div>

        @if(session('error'))
            <div class="alert error">
                {{ session('error') }}
            </div>
        @endif

        @if(session('success'))
            <div class="alert success">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert error">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('coins.withdraw.submit') }}" method="POST">

            @csrf

            <div class="form-group">

                <label for="amount">Withdrawal Amount (৳)</label>

                <input
                    type="number"
                    id="amount"
                    name="amount"
                    min="300"
                    step="1"
                    value="{{ old('amount', 300) }}"
                    required
                >

                <p class="amount-info">
                    Minimum withdrawal amount is ৳300.
                </p>

            </div>

            <div class="calculation">

                <p>Coins Required:</p>

                <strong id="coinsRequired">3,000 Coins</strong>

                <p style="margin-top: 10px;">
                    Remaining Coins:
                </p>

                <strong id="remainingCoins">
                    {{ number_format($wallet->balance - 3000) }} Coins
                </strong>

            </div>

            <div class="form-group">

                <label for="payment_method">Payment Method</label>

                <select
                    name="payment_method"
                    id="payment_method"
                    required
                >
                    <option value="">Select Payment Method</option>

                    <option value="bkash"
                        {{ old('payment_method') == 'bkash' ? 'selected' : '' }}>
                        bKash
                    </option>

                    <option value="nagad"
                        {{ old('payment_method') == 'nagad' ? 'selected' : '' }}>
                        Nagad
                    </option>

                </select>

            </div>

            <div class="form-group">

                <label for="payment_number">Mobile Number</label>

                <input
                    type="text"
                    id="payment_number"
                    name="payment_number"
                    placeholder="01XXXXXXXXX"
                    value="{{ old('payment_number') }}"
                    maxlength="11"
                    required
                >

            </div>

            <div class="form-group">

                <label for="account_name">Account Holder Name</label>

                <input
                    type="text"
                    id="account_name"
                    name="account_name"
                    placeholder="Enter account holder name"
                    value="{{ old('account_name') }}"
                    required
                >

            </div>

            <button type="submit" class="btn">
                Submit Withdrawal Request
            </button>

        </form>

        <div class="note">
            <strong>Important:</strong> Your coins will be deducted after submitting the request.
            The administrator will review your request and send the money to your selected
            payment account. If your request is rejected, your coins will be refunded.
        </div>

    </div>

</div>

<script>

    const amountInput = document.getElementById('amount');

    const balance = {{ $wallet->balance }};

    const coinsRequired = document.getElementById('coinsRequired');

    const remainingCoins = document.getElementById('remainingCoins');

    function updateCalculation() {

        let amount = parseInt(amountInput.value) || 0;

        let coins = amount * 10;

        let remaining = balance - coins;

        coinsRequired.innerText =
            coins.toLocaleString() + ' Coins';

        remainingCoins.innerText =
            remaining.toLocaleString() + ' Coins';

        if (remaining < 0) {
            remainingCoins.style.color = 'red';
        } else {
            remainingCoins.style.color = 'green';
        }
    }

    amountInput.addEventListener('input', updateCalculation);

    updateCalculation();

</script>

</body>
</html>