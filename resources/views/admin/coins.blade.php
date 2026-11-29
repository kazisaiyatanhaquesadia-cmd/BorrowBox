@extends('layouts.app')

@section('content')

<div class="container py-4">

    <div class="mb-4">
        <h1>🪙 Manage Student Coins</h1>
        <p>Admin can add or deduct reward coins from students.</p>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary">
            ← Back to Dashboard
        </a>
    </div>

    {{-- Success Message --}}
    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    {{-- Error Message --}}
    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="alert alert-danger">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    {{-- Search Student --}}
    <div class="card mb-4">
        <div class="card-body">

            <h4>Search Student</h4>

            <form method="GET" action="{{ route('admin.coins.index') }}">
                <div class="d-flex gap-2">

                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        placeholder="Search by name or email"
                        value="{{ $search }}"
                    >

                    <button type="submit" class="btn btn-primary">
                        Search
                    </button>

                    <a href="{{ route('admin.coins.index') }}"
                       class="btn btn-secondary">
                        Reset
                    </a>

                </div>
            </form>

        </div>
    </div>

    {{-- Students List --}}
    <div class="card mb-4">
        <div class="card-body">

            <h4>Student Coin Wallets</h4>

            <div class="table-responsive">

                <table class="table table-bordered table-striped align-middle">

                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Email</th>
                            <th>Current Coins</th>
                            <th>Manage Coins</th>
                        </tr>
                    </thead>

                    <tbody>

                    @forelse($users as $user)

                        <tr>

                            <td>{{ $user->name }}</td>

                            <td>{{ $user->email }}</td>

                            <td>
                                <strong>
                                    🪙 {{ $user->coinWallet->balance ?? 0 }}
                                </strong>
                            </td>

                            <td>

                                <form method="POST"
                                      action="{{ route('admin.coins.update') }}">

                                    @csrf

                                    <input type="hidden"
                                           name="user_id"
                                           value="{{ $user->id }}">

                                    <div class="row g-2">

                                        <div class="col-md-3">

                                            <select name="action"
                                                    class="form-select"
                                                    required>

                                                <option value="add">
                                                    Add Coins (+)
                                                </option>

                                                <option value="deduct">
                                                    Deduct Coins (-)
                                                </option>

                                            </select>

                                        </div>

                                        <div class="col-md-2">

                                            <input type="number"
                                                   name="amount"
                                                   class="form-control"
                                                   placeholder="Amount"
                                                   min="1"
                                                   required>

                                        </div>

                                        <div class="col-md-4">

                                            <input type="text"
                                                   name="reason"
                                                   class="form-control"
                                                   placeholder="Reason"
                                                   maxlength="255"
                                                   required>

                                        </div>

                                        <div class="col-md-3">

                                            <button type="submit"
                                                    class="btn btn-primary w-100">

                                                Update Coins

                                            </button>

                                        </div>

                                    </div>

                                </form>

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="4" class="text-center">
                                No students found.
                            </td>
                        </tr>

                    @endforelse

                    </tbody>

                </table>

            </div>

            {{ $users->links() }}

        </div>
    </div>


    {{-- Transaction History --}}
    <div class="card">

        <div class="card-body">

            <h4>All Coin Transactions</h4>

            <div class="table-responsive">

                <table class="table table-bordered table-striped">

                    <thead>

                        <tr>
                            <th>Date</th>
                            <th>Student</th>
                            <th>Admin</th>
                            <th>Reason</th>
                            <th>Type</th>
                            <th>Coins</th>
                        </tr>

                    </thead>

                    <tbody>

                    @forelse($transactions as $transaction)

                        <tr>

                            <td>
                                {{ $transaction->created_at->format('d M Y, h:i A') }}
                            </td>

                            <td>
                                {{ $transaction->user->name ?? 'Unknown' }}
                            </td>

                            <td>
                                {{ $transaction->admin->name ?? 'System' }}
                            </td>

                            <td>
                                {{ $transaction->reason }}
                            </td>

                            <td>

                                @if($transaction->type === 'credit')

                                    <span class="badge bg-success">
                                        Added
                                    </span>

                                @else

                                    <span class="badge bg-danger">
                                        Deducted
                                    </span>

                                @endif

                            </td>

                            <td>

                                @if($transaction->type === 'credit')
                                    <span class="text-success">
                                        +{{ $transaction->amount }}
                                    </span>
                                @else
                                    <span class="text-danger">
                                        -{{ $transaction->amount }}
                                    </span>
                                @endif

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" class="text-center">
                                No coin transactions yet.
                            </td>
                        </tr>

                    @endforelse

                    </tbody>

                </table>

            </div>

            {{ $transactions->links() }}

        </div>

    </div>

</div>

@endsection