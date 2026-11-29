
<?php

use App\Http\Controllers\AdminCoinController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminWithdrawalController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BorrowRequestController;
use App\Http\Controllers\CoinController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Models\Item;
use App\Models\Payment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// =========================
// Homepage
// =========================

Route::get('/', function () {

    $search = trim(request('search', ''));
    $category = trim(request('category', ''));

    $query = Item::query();

    // Category filter
    if ($category !== '' && strtolower($category) !== 'all') {
        $query->where('category', 'like', "%{$category}%");
    }

    // Smart Multi-Token Search
    if ($search !== '') {

        $words = preg_split('/\s+/', strtolower($search), -1, PREG_SPLIT_NO_EMPTY);

        $synonymsMap = [
            'laptop' => ['leptop', 'notebook', 'macbook'],
            'leptop' => ['laptop', 'notebook', 'macbook'],
            'calc' => ['calculator', 'scientific', 'fx-991ex'],
            'calculator' => ['calc', 'scientific'],
            'chem' => ['chemistry', 'chemical'],
            'chemistry' => ['chem', 'chemical'],
            'bio' => ['biology'],
            'book' => ['books', 'textbook'],
            'books' => ['book', 'textbook'],
            'racket' => ['racquet', 'badminton'],
            'badminton' => ['racket', 'shuttlecock'],
        ];

        $expandedWords = $words;

        foreach ($words as $w) {
            if (isset($synonymsMap[$w])) {
                $expandedWords = array_unique(
                    array_merge($expandedWords, $synonymsMap[$w])
                );
            }
        }

        $query->where(function ($q) use ($words, $expandedWords, $search) {

            // Exact phrase match
            $q->where(function ($phraseQ) use ($search) {
                $phraseQ->where('item_name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('owner_name', 'like', "%{$search}%")
                    ->orWhere('condition', 'like', "%{$search}%");
            });

            // All words must match
            if (count($words) > 1) {
                $q->orWhere(function ($allWordsQ) use ($words) {

                    foreach ($words as $word) {
                        $allWordsQ->where(function ($subQ) use ($word) {
                            $subQ->where('item_name', 'like', "%{$word}%")
                                ->orWhere('description', 'like', "%{$word}%")
                                ->orWhere('category', 'like', "%{$word}%")
                                ->orWhere('owner_name', 'like', "%{$word}%")
                                ->orWhere('condition', 'like', "%{$word}%");
                        });
                    }
                });
            }

            // Synonym matches
            foreach ($expandedWords as $syn) {
                $q->orWhere('item_name', 'like', "%{$syn}%")
                    ->orWhere('description', 'like', "%{$syn}%")
                    ->orWhere('category', 'like', "%{$syn}%");
            }
        });
    }

    $items = $query->latest()->get();

    return view('welcome', compact('items', 'search', 'category'));

})->name('home');

// =========================
// Public Item Routes
// =========================

Route::get('/items', [ItemController::class, 'index'])
    ->name('items.index');

// =========================
// Protected Item Routes
// Verified Students Only
// =========================

Route::middleware(['auth', 'verified.student'])->group(function () {

    Route::get('/items/create', [ItemController::class, 'create'])
        ->name('items.create');

    Route::post('/items', [ItemController::class, 'store'])
        ->name('items.store');

    Route::get('/items/{item}/edit', [ItemController::class, 'edit'])
        ->name('items.edit');

    Route::put('/items/{item}', [ItemController::class, 'update'])
        ->name('items.update');

    Route::delete('/items/{item}', [ItemController::class, 'destroy'])
        ->name('items.destroy');

});

// Item Details
Route::get('/items/{item}', [ItemController::class, 'show'])
    ->name('items.show');

// =========================
// Authentication Routes
// =========================

Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->name('login.submit');

Route::get('/admin/login', [AuthController::class, 'showAdminLogin'])
    ->name('admin.login');

Route::post('/admin/login', [AuthController::class, 'adminLogin'])
    ->name('admin.login.submit');

Route::get('/register', [AuthController::class, 'showRegister'])
    ->name('register');

Route::post('/register', [AuthController::class, 'register'])
    ->name('register.submit');

Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout');

// =========================
// Registration Payment
// =========================

Route::middleware('auth')->group(function () {

    // Registration Payment Page
    Route::get('/onboarding', function () {

        $u = Auth::user();

        $payment = Payment::where('user_id', $u->id)
            ->where('purpose', 'registration')
            ->latest()
            ->first();

        return view('onboarding', compact('u', 'payment'));

    })->name('onboarding');

    // Submit bKash Payment
    Route::post('/payment/submit', [PaymentController::class, 'pay'])
        ->name('payment.submit');

});

// =========================
// User Profile & Dashboard
// =========================

Route::middleware('auth')->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::get('/history', [DashboardController::class, 'history'])
        ->name('history');

    Route::get('/profile', [ProfileController::class, 'show'])
        ->name('profile.show');

    Route::put('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');

    Route::match(['get', 'post'], '/notifications/{id}/read', [NotificationController::class, 'markAsRead'])
        ->name('notifications.read');

    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])
        ->name('notifications.read-all');

    // Reviews
    Route::get('/reviews/create', [ReviewController::class, 'create'])
        ->name('reviews.create');

    Route::post('/reviews', [ReviewController::class, 'store'])
        ->name('reviews.store');

    // Reports
    Route::get('/reports/create', [ReportController::class, 'create'])
        ->name('reports.create');

    Route::post('/reports', [ReportController::class, 'store'])
        ->name('reports.store');

});

// =========================
// User Profiles
// =========================

Route::get('/users/{user}', [ProfileController::class, 'showUser'])
    ->name('users.show');

// =========================
// Borrow Request Routes
// =========================

Route::middleware(['auth', 'verified.student'])->group(function () {

    Route::post('/borrow-requests', [BorrowRequestController::class, 'store'])
        ->name('borrow-requests.store');

    Route::post('/borrow-requests/{borrowRequest}/cancel', [BorrowRequestController::class, 'cancel'])
        ->name('borrow-requests.cancel');

    Route::post('/borrow-requests/{borrowRequest}/approve', [BorrowRequestController::class, 'approve'])
        ->name('borrow-requests.approve');

    Route::post('/borrow-requests/{borrowRequest}/reject', [BorrowRequestController::class, 'reject'])
        ->name('borrow-requests.reject');

    Route::post('/borrow-requests/{borrowRequest}/return', [BorrowRequestController::class, 'returnConfirm'])
        ->name('borrow-requests.return');

});

// =========================
// My Coins Route
// =========================

Route::middleware('auth')->group(function () {

    // My Coin Wallet
    Route::get('/my-coins', [CoinController::class, 'index'])
        ->name('coins.index');

    // Withdraw Page
    Route::get('/withdraw', [CoinController::class, 'withdraw'])
        ->name('coins.withdraw');

    // Submit Withdrawal Request
    Route::post('/withdraw', [CoinController::class, 'submitWithdrawal'])
        ->name('coins.withdraw.submit');

});

// =========================
// Admin Panel Routes
// =========================

Route::middleware('admin')
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Admin Dashboard
        Route::get('/', [AdminController::class, 'dashboard'])
            ->name('dashboard');

        // Manage Users
        Route::get('/users', [AdminController::class, 'users'])
            ->name('users');

        Route::post('/users/{user}/verify', [AdminController::class, 'approveVerification'])
            ->name('users.verify');

        Route::post('/users/{user}/suspend', [AdminController::class, 'suspendUser'])
            ->name('users.suspend');

        Route::post('/users/{user}/reactivate', [AdminController::class, 'reactivateUser'])
            ->name('users.reactivate');

        Route::post('/admins', [AdminController::class, 'createAdmin'])
            ->name('admins.store');

        Route::get('/activity', [AdminController::class, 'activity'])
            ->name('activity');

        // Registration Payments
        Route::get('/payments', [AdminController::class, 'payments'])
            ->name('payments');

        Route::post('/payments/{payment}/approve', [AdminController::class, 'approvePayment'])
            ->name('payments.approve');

        Route::post('/payments/{payment}/reject', [AdminController::class, 'rejectPayment'])
            ->name('payments.reject');

        // Manage Items
        Route::get('/items', [AdminController::class, 'items'])
            ->name('items');

        Route::delete('/items/{item}', [AdminController::class, 'destroyItem'])
            ->name('items.destroy');

        // Borrowings
        Route::get('/borrowings', [AdminController::class, 'borrowings'])
            ->name('borrowings');

        // Reports
        Route::get('/reports', [AdminController::class, 'reports'])
            ->name('reports');

        Route::post('/reports/{report}/update', [AdminController::class, 'updateReport'])
            ->name('reports.update');

        // =========================
        // Manage Coins
        // =========================

        Route::get('/coins', [AdminCoinController::class, 'index'])
            ->name('coins.index');

        Route::post('/coins/update', [AdminCoinController::class, 'update'])
            ->name('coins.update');

        // Coin Withdrawal Management
        Route::get('/withdraw', [AdminWithdrawalController::class, 'index'])
            ->name('withdraw.index');
        Route::post('/withdraw/{id}/approve', [AdminWithdrawalController::class, 'approve'])
            ->name('withdraw.approve');

        Route::post('/withdraw/{id}/paid', [AdminWithdrawalController::class, 'markPaid'])
            ->name('withdraw.paid');

        Route::post('/withdraw/{id}/reject', [AdminWithdrawalController::class, 'reject'])
            ->name('withdraw.reject');
    });
