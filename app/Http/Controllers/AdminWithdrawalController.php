<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use App\Models\CoinTransaction;
use App\Models\CoinWallet;
use App\Models\WithdrawalRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminWithdrawalController extends Controller
{
    // Withdrawal Requests List
    public function index(Request $request)
    {
        $status = $request->input('status');

        $withdrawals = WithdrawalRequest::with(['user', 'admin'])
            ->when($status, function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $pendingCount = WithdrawalRequest::where('status', 'pending')->count();

        $approvedCount = WithdrawalRequest::where('status', 'approved')->count();

        $paidCount = WithdrawalRequest::where('status', 'paid')->count();

        $rejectedCount = WithdrawalRequest::where('status', 'rejected')->count();

        return view('admin.withdrawals', compact(
            'withdrawals',
            'status',
            'pendingCount',
            'approvedCount',
            'paidCount',
            'rejectedCount'
        ));
    }

    // Approve Withdrawal Request
    public function approve($id)
    {
        $withdrawal = WithdrawalRequest::findOrFail($id);

        if ($withdrawal->status !== 'pending') {
            return back()->with('error', 'Only pending requests can be approved.');
        }

        $withdrawal->update([
            'status' => 'approved',
            'admin_id' => auth()->id(),
            'admin_note' => 'Withdrawal request approved.',
        ]);

        AdminActivityLog::record(
            'withdrawal.approved',
            "Approved withdrawal #{$withdrawal->id} for {$withdrawal->coins} coins",
            WithdrawalRequest::class,
            (string) $withdrawal->id
        );

        return back()->with('success', 'Withdrawal request approved successfully!');
    }

    // Mark Withdrawal as Paid
    public function markPaid($id)
    {
        DB::transaction(function () use ($id) {

            $withdrawal = WithdrawalRequest::where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($withdrawal->status !== 'approved') {
                throw new \RuntimeException(
                    'Only approved requests can be marked as paid.'
                );
            }

            $withdrawal->update([
                'status' => 'paid',
                'admin_id' => auth()->id(),
                'paid_at' => now(),
                'admin_note' => 'Payment completed.',
            ]);
        });

        AdminActivityLog::record(
            'withdrawal.paid',
            "Marked withdrawal #{$id} as paid",
            WithdrawalRequest::class,
            (string) $id
        );

        return back()->with('success', 'Withdrawal marked as paid!');
    }

    // Reject Withdrawal & Refund Coins
    public function reject(Request $request, $id)
    {
        $validated = $request->validate([
            'admin_note' => 'nullable|string|max:500',
        ]);

        try {

            DB::transaction(function () use ($id, $validated) {

                $withdrawal = WithdrawalRequest::where('id', $id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! in_array($withdrawal->status, ['pending', 'approved'])) {
                    throw new \RuntimeException(
                        'This request cannot be rejected.'
                    );
                }

                // Find and lock student wallet
                $wallet = CoinWallet::where('user_id', $withdrawal->user_id)
                    ->lockForUpdate()
                    ->first();

                if (! $wallet) {
                    $wallet = CoinWallet::create([
                        'user_id' => $withdrawal->user_id,
                        'balance' => 0,
                    ]);
                }

                // Refund deducted coins
                $wallet->balance += $withdrawal->coins;
                $wallet->save();

                // Save refund transaction
                CoinTransaction::create([
                    'user_id' => $withdrawal->user_id,
                    'amount' => $withdrawal->coins,
                    'type' => 'credit',
                    'reason' => 'Withdrawal rejected - coins refunded',
                    'admin_id' => auth()->id(),
                ]);

                // Update withdrawal status
                $withdrawal->update([
                    'status' => 'rejected',
                    'admin_id' => auth()->id(),
                    'admin_note' => $validated['admin_note']
                        ?? 'Withdrawal request rejected.',
                ]);
            });

        } catch (\RuntimeException $e) {

            return back()->with('error', $e->getMessage());

        } catch (\Exception $e) {

            return back()->with(
                'error',
                'Failed to reject withdrawal. Please try again.'
            );
        }

        AdminActivityLog::record(
            'withdrawal.rejected',
            "Rejected withdrawal #{$id} and refunded coins",
            WithdrawalRequest::class,
            (string) $id
        );

        return back()->with(
            'success',
            'Request rejected and coins refunded successfully!'
        );
    }
}
