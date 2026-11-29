<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use App\Models\CoinTransaction;
use App\Models\CoinWallet;
use App\Models\User;
use App\Notifications\CoinRewardNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminCoinController extends Controller
{
    // Admin Manage Coins page
    public function index(Request $request)
    {
        $search = $request->input('search', '');

        $users = User::query()
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->with('coinWallet')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $transactions = CoinTransaction::with(['user', 'admin'])
            ->latest()
            ->paginate(10);

        return view('admin.coins', compact(
            'users',
            'transactions',
            'search'
        ));
    }

    // Add or deduct student coins
    public function update(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'amount' => 'required|integer|min:1',
            'action' => 'required|in:add,deduct',
            'reason' => 'required|string|max:255',
        ]);

        try {
            DB::transaction(function () use ($validated) {

                $wallet = CoinWallet::firstOrCreate(
                    ['user_id' => $validated['user_id']],
                    ['balance' => 0]
                );

                $wallet = CoinWallet::where('id', $wallet->id)
                    ->lockForUpdate()
                    ->first();

                if ($validated['action'] === 'add') {

                    // Add coins to student's wallet
                    $wallet->balance += $validated['amount'];
                    $wallet->save();

                    // Save coin transaction
                    CoinTransaction::create([
                        'user_id' => $validated['user_id'],
                        'amount' => $validated['amount'],
                        'type' => 'credit',
                        'reason' => $validated['reason'],
                        'admin_id' => auth()->id(),
                    ]);

                    // Send notification to student
                    $student = User::findOrFail(
                        $validated['user_id']
                    );

                    $student->notify(
                        new CoinRewardNotification(
                            $validated['amount'],
                            $validated['reason']
                        )
                    );

                } else {

                    // Check available balance
                    if ($wallet->balance < $validated['amount']) {
                        throw new \RuntimeException(
                            'Insufficient coin balance!'
                        );
                    }

                    // Deduct coins
                    $wallet->balance -= $validated['amount'];
                    $wallet->save();

                    // Save deduction transaction
                    CoinTransaction::create([
                        'user_id' => $validated['user_id'],
                        'amount' => $validated['amount'],
                        'type' => 'debit',
                        'reason' => $validated['reason'],
                        'admin_id' => auth()->id(),
                    ]);
                }
            });

        } catch (\RuntimeException $e) {

            return back()->with('error', $e->getMessage());

        } catch (\Exception $e) {

            return back()->with(
                'error',
                'Coin update failed. Please try again.'
            );
        }

        AdminActivityLog::record(
            'coin.'.$validated['action'],
            ucfirst($validated['action'])." {$validated['amount']} coins for user #{$validated['user_id']}. Reason: {$validated['reason']}",
            User::class,
            (string) $validated['user_id']
        );

        return redirect()
            ->route('admin.coins.index')
            ->with('success', 'Coins successfully updated!');
    }
}
