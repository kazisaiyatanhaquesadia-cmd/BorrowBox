
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>BorrowBox - Registration Payment</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f6f9;
            min-height: 100vh;
            padding: 30px 15px;
        }

        .container {
            max-width: 550px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 14px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
        }

        .logo {
            text-align: center;
            font-size: 27px;
            font-weight: bold;
            color: #2563eb;
            margin-bottom: 10px;
        }

        h2 {
            text-align: center;
            margin-bottom: 10px;
            color: #222;
        }

        .subtitle {
            text-align: center;
            color: #777;
            margin-bottom: 25px;
        }

        .fee-box {
            background: #eff6ff;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 22px;
        }

        .fee-box h3 {
            color: #2563eb;
            font-size: 15px;
        }

        .fee {
            font-size: 35px;
            font-weight: bold;
            margin-top: 8px;
            color: #1e40af;
        }

        .instructions {
            background: #fff7ed;
            border-left: 4px solid #f59e0b;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 22px;
        }

        .instructions h3 {
            margin-bottom: 10px;
            color: #92400e;
        }

        .instructions p {
            margin-bottom: 7px;
            font-size: 14px;
            line-height: 1.6;
        }

        .bkash-number {
            font-weight: bold;
            color: #d61f69;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
            color: #333;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 7px;
            outline: none;
        }

        input:focus {
            border-color: #2563eb;
        }

        .error {
            color: red;
            font-size: 13px;
            margin-top: 5px;
        }

        .success {
            background: #dcfce7;
            color: #166534;
            padding: 13px;
            border-radius: 7px;
            margin-bottom: 18px;
        }

        .pending {
            background: #fef3c7;
            color: #92400e;
            padding: 13px;
            border-radius: 7px;
            margin-bottom: 18px;
        }

        .submit-btn {
            width: 100%;
            background: #2563eb;
            color: white;
            padding: 14px;
            border: none;
            border-radius: 7px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .submit-btn:hover {
            background: #1d4ed8;
        }

        .login-link {
            text-align: center;
            margin-top: 22px;
            font-size: 14px;
        }

        .login-link a {
            color: #2563eb;
            text-decoration: none;
            font-weight: bold;
        }

        .footer {
            text-align: center;
            color: #888;
            margin-top: 22px;
            font-size: 12px;
        }
    </style>
</head>

<body>

<div class="container">

    <div class="logo">BorrowBox</div>

    <h2>Registration Payment</h2>

    <p class="subtitle">
        Complete your registration by submitting your payment.
    </p>

    <div class="fee-box">
        <h3>Registration Fee</h3>
        <div class="fee">৳ 1,000</div>
    </div>

    @if(session('success'))
        <div class="success">
            {{ session('success') }}
        </div>
    @endif

    @if($payment && $payment->status === 'pending' && $payment->transaction_id)
        <div class="pending">
            Your payment has been submitted and is waiting for admin verification.
        </div>
    @endif

    <div class="instructions">

        <h3>bKash Payment Instructions</h3>

        <p>1. Open your bKash app.</p>

        <p>2. Select Send Money or use the payment method instructed by the administrator.</p>

        <p>3. Send ৳1,000 to the official BorrowBox payment number.</p>

        <p>
            <strong>bKash Number:</strong>
            <span class="bkash-number">{{ config('services.borrowbox.bkash_number') }}</span>
        </p>

        <p>4. Enter the Transaction ID below.</p>

        <p>5. Submit your payment information for verification.</p>

    </div>

    <form action="{{ route('payment.submit') }}"
          method="POST"
          enctype="multipart/form-data">

        @csrf

        <div class="form-group">

            <label for="sender_number">
                bKash Sender Number
            </label>

            <input
                type="text"
                id="sender_number"
                name="sender_number"
                placeholder="01XXXXXXXXX"
                value="{{ old('sender_number') }}"
                required
            >

            @error('sender_number')
                <div class="error">{{ $message }}</div>
            @enderror

        </div>

        <div class="form-group">

            <label for="transaction_id">
                Transaction ID (TrxID)
            </label>

            <input
                type="text"
                id="transaction_id"
                name="transaction_id"
                placeholder="Enter your transaction ID"
                value="{{ old('transaction_id') }}"
                required
            >

            @error('transaction_id')
                <div class="error">{{ $message }}</div>
            @enderror

        </div>

        <div class="form-group">

            <label for="screenshot">
                Payment Screenshot (Optional)
            </label>

            <input
                type="file"
                id="screenshot"
                name="screenshot"
                accept=".jpg,.jpeg,.png"
            >

            <small>
                JPG or PNG. Maximum file size 2MB.
            </small>

            @error('screenshot')
                <div class="error">{{ $message }}</div>
            @enderror

        </div>

        <button type="submit" class="submit-btn">
            Submit Payment
        </button>

    </form>

    <div class="login-link">
        Already registered?
        <a href="{{ route('login') }}">Login here</a>
    </div>

    <div class="footer">
        BorrowBox - Campus Item Sharing Platform
    </div>

</div>

</body>
</html>
