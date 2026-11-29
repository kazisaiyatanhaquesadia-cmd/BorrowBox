<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Coins - BorrowBox</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 30px;
            color: #222;
        }

        .container {
            max-width: 1000px;
            margin: auto;
        }

        .header {
            margin-bottom: 25px;
        }

        .header h1 {
            margin-bottom: 8px;
        }

        .wallet {
            background: #222;
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }

        .wallet p {
            color: #ddd;
            margin-bottom: 12px;
        }

        .balance {
            font-size: 40px;
            font-weight: bold;
        }

        .wallet-actions {
            margin-top: 25px;
        }

        .withdraw-btn {
            display: inline-block;
            background: white;
            color: #222;
            padding: 12px 22px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
        }

        .withdraw-btn:hover {
            background: #eaeaea;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .card h2 {
            margin-bottom: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th, td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background: #f8f8f8;
        }

        .credit {
            color: green;
            font-weight: bold;
        }

        .debit {
            color: red;
            font-weight: bold;
        }

        .status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
            display: inline-block;
        }

        .pending {
            background: #fff3cd;
            color: #856404;
        }

        .paid {
            background: #d4edda;
            color: #155724;
        }

        .rejected {
            background: #f8d7da;
            color: #721c24;
        }

        .empty {
            text-align: center;
            padding: 30px;
            color: #777;
        }

        a {
            text-decoration: none;
            color: #222;
        }

        .back {
            display: inline-block;
            margin-bottom: 20px;
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .success {
            background: #d4edda;
            color: #155724;
        }

        .error {
            background: #f8d7da;
            color: #721c24;
        }

        .conversion {
            color: #666;
            margin-top: 12px;
        }

        @media(max-width: 700px) {
            body {
                padding: 15px;
            }

            table {
                font-size: 13px;
            }

            th, td {
                padding: 8px;
            }

            .balance {
                font-size: 30px;
            }

            .card {
                overflow-x: auto;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <a href="{{ route('dashboard') }}" class="back">
        ← Back to Dashboard
    </a>

    <div class="header">
        <h1>My Coin Wallet</h1>
        <p>View your reward coins and transaction history.</p>
    </div>

    {{-- Success Message --}}
    @if(session('success'))
        <div class="alert success">
            {{ session('success') }}
        </div>
    @endif

    {{-- Error Message --}}
    @if(session('error'))
        <div class="alert error">
            {{ session('error') }}
        </div>
    @endif

    {{-- Wallet Balance --}}
    <div class="wallet">

        <p>Available Balance</p>

        <div class="balance">
            🪙 {{ number_format($wallet->balance) }} Coins
        </div>

        <p class="conversion">
            10 Coins = ৳1
        </p>

        <div class="wallet-actions">

            <a href="{{ route('coins.withdraw') }}" class="withdraw-btn">
                Withdraw Money
            </a>

        </div>

    </div>


    {{-- Coin Transaction History --}}
    <div class="card">

        <h2>Coin Transaction History</h2>

        <p>All coins earned and spent.</p>

        <table>

            <thead>
                <tr>
                    <th>Date</th>
                    <th>Reason</th>
                    <th>Type</th>
                    <th>Coins</th>
                </tr>
            </thead>

            <tbody>

                @forelse($transactions as $transaction)

                    <tr>

                        <td>
                            {{ $transaction->created_at->format('d M Y') }}
                        </td>

                        <td>
                            {{ $transaction->reason }}
                        </td>

                        <td>
                            @if($transaction->type === 'credit')
                                <span class="credit">Credit</span>
                            @else
                                <span class="debit">Debit</span>
                            @endif
                        </td>

                        <td>
                            @if($transaction->type === 'credit')
                                <span class="credit">
                                    +{{ number_format($transaction->amount) }}
                                </span>
                            @else
                                <span class="debit">
                                    -{{ number_format($transaction->amount) }}
                                </span>
                            @endif
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="4" class="empty">
                            No coin transactions yet.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

        <div style="margin-top: 20px;">
            {{ $transactions->links() }}
        </div>

    </div>


    {{-- Withdrawal History --}}
    <div class="card">

        <h2>Withdrawal History</h2>

        <p>Track your money withdrawal requests.</p>

        <table>

            <thead>
                <tr>
                    <th>Date</th>
                    <th>Method</th>
                    <th>Amount</th>
                    <th>Coins</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

                @forelse($withdrawals as $withdrawal)

                    <tr>

                        <td>
                            {{ $withdrawal->created_at->format('d M Y') }}
                        </td>

                        <td>
                            {{ ucfirst($withdrawal->payment_method) }}
                        </td>

                        <td>
                            ৳{{ number_format($withdrawal->amount, 2) }}
                        </td>

                        <td>
                            {{ number_format($withdrawal->coins) }}
                        </td>

                        <td>

                            <span class="status {{ $withdrawal->status }}">
                                {{ ucfirst($withdrawal->status) }}
                            </span>

                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="5" class="empty">
                            No withdrawal requests yet.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

        <div style="margin-top: 20px;">
            {{ $withdrawals->links() }}
        </div>

    </div>

</div>

</body>
</html>