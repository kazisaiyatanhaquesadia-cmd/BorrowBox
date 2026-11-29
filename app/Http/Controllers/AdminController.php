<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use App\Models\BorrowRequest;
use App\Models\Category;
use App\Models\Item;
use App\Models\Payment;
use App\Models\Report;
use App\Models\User;
use App\Notifications\AccountStatusNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    /**
     * Admin dashboard with stats and overview.
     */
    public function dashboard()
    {
        $totalUsers = User::count();
        $totalItems = Item::count();
        $activeBorrows = BorrowRequest::where('status', 'approved')->count();
        $overdueItems = BorrowRequest::where('status', 'overdue')->count();
        $pendingReports = Report::where('status', 'pending')->count();
        $pendingPayments = Payment::where('status', 'pending')->count();
        $pendingVerifications = User::where('is_verified', false)->whereNotNull('student_id')->count();

        $recentVerifications = User::where('is_verified', false)
            ->whereNotNull('student_id')
            ->latest()
            ->take(5)
            ->get();

        $recentReports = Report::with(['reporter', 'reportedUser', 'item'])
            ->where('status', 'pending')
            ->latest()
            ->take(5)
            ->get();

        $recentBorrows = BorrowRequest::with(['item', 'borrower', 'owner'])
            ->latest()
            ->take(6)
            ->get();

        return view('admin.dashboard', compact(
            'totalUsers',
            'totalItems',
            'activeBorrows',
            'overdueItems',
            'pendingReports',
            'pendingPayments',
            'pendingVerifications',
            'recentVerifications',
            'recentReports',
            'recentBorrows'
        ));
    }

    /**
     * List and search users with report counts.
     */
    public function users(Request $request)
    {
        $search = trim($request->input('search', ''));
        $status = trim($request->input('status', ''));
        $verified = trim($request->input('verified', ''));

        $query = User::withCount('reportsReceived')->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('student_id', 'like', "%{$search}%");
            });
        }

        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($verified === 'verified') {
            $query->where('is_verified', true);
        } elseif ($verified === 'pending') {
            $query->where('is_verified', false);
        }

        $users = $query->paginate(15)->withQueryString();

        return view('admin.users', compact('users', 'search', 'status', 'verified'));
    }

    /**
     * Approve student ID verification.
     */
    public function approveVerification(User $user)
    {
        $pendingPayment = Payment::where('user_id', $user->id)
            ->where('purpose', 'registration')
            ->where('status', 'pending')
            ->exists();

        if ($pendingPayment) {
            return redirect()->route('admin.payments')
                ->with('error', "Approve {$user->name}'s registration payment before verifying their student ID.");
        }

        $user->is_verified = true;
        $user->save();

        if (class_exists(AccountStatusNotification::class)) {
            $user->notify(new AccountStatusNotification('verified'));
        }

        AdminActivityLog::record(
            'user.verified',
            "Verified student {$user->name} ({$user->student_id})",
            User::class,
            $user->id
        );

        return back()->with('success', "Student verification approved for {$user->name} ({$user->student_id}).");
    }

    /**
     * Suspend a user.
     */
    public function suspendUser(Request $request, User $user)
    {
        if ($user->isAdmin()) {
            return back()->with('error', 'Cannot suspend an administrator account.');
        }

        $reason = $request->input('reason', 'Violation of campus sharing safety terms.');

        $user->status = 'suspended';
        $user->save();

        if (class_exists(AccountStatusNotification::class)) {
            $user->notify(new AccountStatusNotification('suspended', $reason));
        }

        AdminActivityLog::record(
            'user.suspended',
            "Suspended {$user->name} ({$user->email}). Reason: {$reason}",
            User::class,
            $user->id
        );

        return back()->with('success', "User {$user->name} has been suspended.");
    }

    /**
     * Reactivate a suspended user.
     */
    public function reactivateUser(User $user)
    {
        $user->status = 'active';
        $user->save();

        if (class_exists(AccountStatusNotification::class)) {
            $user->notify(new AccountStatusNotification('reactivated'));
        }

        AdminActivityLog::record(
            'user.reactivated',
            "Reactivated {$user->name} ({$user->email})",
            User::class,
            $user->id
        );

        return back()->with('success', "User {$user->name} has been reactivated.");
    }

    /**
     * List and manage items.
     */
    public function items(Request $request)
    {
        $search = trim($request->input('search', ''));
        $status = trim($request->input('status', ''));
        $category = trim($request->input('category', ''));

        $query = Item::with(['user', 'categoryRelation'])->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('item_name', 'like', "%{$search}%")
                    ->orWhere('owner_name', 'like', "%{$search}%");
            });
        }

        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($category !== '' && $category !== 'all') {
            $query->where('category', 'like', "%{$category}%");
        }

        $items = $query->paginate(15)->withQueryString();
        $categories = Category::all();

        return view('admin.items', compact('items', 'categories', 'search', 'status', 'category'));
    }

    /**
     * Remove an item listing.
     */
    public function destroyItem(Item $item)
    {
        $title = $item->item_name;
        $item->delete();

        AdminActivityLog::record(
            'item.deleted',
            "Removed item listing '{$title}'",
            Item::class,
            $item->id
        );

        return back()->with('success', "Item '{$title}' was successfully removed by administrator.");
    }

    /**
     * Monitor borrowing activity.
     */
    public function borrowings(Request $request)
    {
        $status = trim($request->input('status', 'all'));

        $query = BorrowRequest::with(['item', 'borrower', 'owner'])->latest();

        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        $borrowings = $query->paginate(15)->withQueryString();

        return view('admin.borrowings', compact('borrowings', 'status'));
    }

    /**
     * Review reports and take actions.
     */
    public function reports(Request $request)
    {
        $status = trim($request->input('status', 'pending'));

        $query = Report::with(['reporter', 'reportedUser', 'item'])->latest();

        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        $reports = $query->paginate(15)->withQueryString();

        return view('admin.reports', compact('reports', 'status'));
    }

    /**
     * Update report status or execute action.
     */
    public function updateReport(Request $request, Report $report)
    {
        $action = $request->input('action'); // 'reviewed', 'dismiss', 'suspend_user', 'delete_item'

        if ($action === 'dismiss') {
            $report->update(['status' => 'dismissed']);
            AdminActivityLog::record('report.dismissed', "Dismissed report #{$report->id}", Report::class, $report->id);

            return back()->with('info', 'Report has been dismissed.');
        }

        if ($action === 'reviewed') {
            $report->update(['status' => 'reviewed']);
            AdminActivityLog::record('report.reviewed', "Marked report #{$report->id} as reviewed", Report::class, $report->id);

            return back()->with('success', 'Report marked as reviewed.');
        }

        if ($action === 'suspend_user' && $report->reportedUser) {
            $report->reportedUser->update(['status' => 'suspended']);
            if (class_exists(AccountStatusNotification::class)) {
                $report->reportedUser->notify(new AccountStatusNotification('suspended', 'Safety report investigation'));
            }
            $report->update(['status' => 'action_taken']);
            AdminActivityLog::record(
                'report.user_suspended',
                "Suspended {$report->reportedUser->name} from report #{$report->id}",
                User::class,
                $report->reportedUser->id
            );

            return back()->with('success', "Report action taken: User {$report->reportedUser->name} was suspended.");
        }

        if ($action === 'delete_item' && $report->item) {
            $report->item->delete();
            $report->update(['status' => 'action_taken']);
            AdminActivityLog::record(
                'report.item_deleted',
                "Deleted reported item from report #{$report->id}",
                Item::class,
                $report->item->id
            );

            return back()->with('success', 'Report action taken: Inappropriate item listing was deleted.');
        }

        return back()->with('error', 'Invalid action.');
    }

    /**
     * Review submitted registration payments.
     */
    public function payments(Request $request)
    {
        $status = trim($request->input('status', 'pending'));

        $query = Payment::with(['user', 'verifier'])->latest();

        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        $payments = $query->paginate(15)->withQueryString();

        return view('admin.payments', compact('payments', 'status'));
    }

    /**
     * Confirm a payment and verify the student who submitted it.
     */
    public function approvePayment(Payment $payment)
    {
        if ($payment->status === 'successful') {
            return back()->with('info', 'This payment has already been approved.');
        }

        DB::transaction(function () use ($payment) {
            $payment->update([
                'status' => 'successful',
                'paid_at' => $payment->paid_at ?? now(),
                'verified_by' => auth()->id(),
                'verified_at' => now(),
            ]);

            if ($payment->purpose === 'registration' && $payment->user) {
                $payment->user->update(['is_verified' => true]);
                $payment->user->notify(new AccountStatusNotification('verified'));
            }
        });

        AdminActivityLog::record(
            'payment.approved',
            "Approved registration payment #{$payment->id} for {$payment->user?->name}",
            Payment::class,
            $payment->id
        );

        return redirect()->route('admin.payments')
            ->with('success', 'Payment approved and student verification completed.');
    }

    /**
     * Reject a submitted payment.
     */
    public function rejectPayment(Payment $payment)
    {
        $payment->update([
            'status' => 'failed',
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        AdminActivityLog::record(
            'payment.rejected',
            "Rejected payment #{$payment->id} from {$payment->user?->name}",
            Payment::class,
            $payment->id
        );

        return redirect()->route('admin.payments')
            ->with('success', 'Payment has been marked as failed.');
    }

    /**
     * Create another admin. Only reachable by an authenticated admin.
     */
    public function createAdmin(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'student_id' => 'required|string|max:50|unique:users,student_id',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $admin = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'student_id' => $validated['student_id'],
            'password' => Hash::make($validated['password']),
            'role' => 'admin',
            'is_verified' => true,
            'status' => 'active',
        ]);

        AdminActivityLog::record(
            'admin.created',
            "Created admin {$admin->name} ({$admin->email})",
            User::class,
            $admin->id
        );

        return redirect()->route('admin.users')
            ->with('success', "Admin account created for {$admin->email}.");
    }

    /**
     * Show recorded admin actions.
     */
    public function activity(Request $request)
    {
        $action = trim($request->input('action', 'all'));

        $query = AdminActivityLog::with('admin')->latest();

        if ($action !== '' && $action !== 'all') {
            $query->where('action', $action);
        }

        $logs = $query->paginate(20)->withQueryString();
        $actions = AdminActivityLog::distinct()->orderBy('action')->pluck('action');

        return view('admin.activity', compact('logs', 'actions', 'action'));
    }
}
