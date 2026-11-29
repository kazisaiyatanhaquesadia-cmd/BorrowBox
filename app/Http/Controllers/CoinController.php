<?php

namespace App\Http\Controllers;

use App\Models\CoinWallet;
use App\Models\CoinTransaction;
use App\Models\WithdrawalRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CoinController extends Controller
{
    // My Coin Wallet
    public function index()
    {
        $user = Auth::user();

        $wallet = CoinWallet::firstOrCreate(
            ['user_id' => $user->id],
            ['balance' => 0]
        );

        $transactions = CoinTransaction::where('user_id', $user->id)
            ->latest()
            ->paginate(10);

        $withdrawals = WithdrawalRequest::where('user_id', $user->id)
            ->latest()
            ->paginate(10, ['*'], 'withdraw_page');

        return view('coins.index', compact(
            'wallet',
            'transactions',
            'withdrawals'
        ));
    }

    // Withdraw Page
    public function withdraw()
    {
        $user = Auth::user();

        $wallet = CoinWallet::firstOrCreate(
            ['user_id' => $user->id],
            ['balance' => 0]
        );

        return view('coins.withdraw', compact('wallet'));
    }

    // Submit Withdrawal Request
    public function submitWithdrawal(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|integer|min:300',
            'payment_method' => 'required|in:bkash,nagad',
            'payment_number' => 'required|string|regex:/^01[3-9]\d{8}$/',
            'account_name' => 'required|string|max:100',
        ], [
            'amount.min' => 'Minimum withdrawal amount is ৳300.',
            'payment_number.regex' => 'Enter a valid Bangladesh mobile number.',
        ]);

        $coins = $validated['amount'] * 10;

        try {
            DB::transaction(function () use ($validated, $coins) {

                $wallet = CoinWallet::where('user_id', Auth::id())
                    ->lockForUpdate()
                    ->first();

                if (!$wallet) {
                    throw new \RuntimeException('Wallet not found.');
                }

                if ($wallet->balance < $coins) {
                    throw new \RuntimeException(
                        'Insufficient coins! You need ' . $coins . ' coins.'
                    );
                }

                // Deduct coins from wallet
                $wallet->balance -= $coins;
                $wallet->save();

                // Save coin transaction
                CoinTransaction::create([
                    'user_id' => Auth::id(),
                    'amount' => $coins,
                    'type' => 'debit',
                    'reason' => 'Withdrawal request for ৳' . $validated['amount'],
                    'admin_id' => null,
                ]);

                // Create withdrawal request
                WithdrawalRequest::create([
                    'user_id' => Auth::id(),
                    'coins' => $coins,
                    'amount' => $validated['amount'],
                    'payment_method' => $validated['payment_method'],
                    'payment_number' => $validated['payment_number'],
                    'account_name' => $validated['account_name'],
                    'status' => 'pending',
                ]);
            });

        } catch (\RuntimeException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());

        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Withdrawal request failed. Please try again.');
        }

        return redirect()
            ->route('coins.index')
            ->with('success', 'Withdrawal request submitted successfully!');
    }
}