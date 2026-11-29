@extends('layouts.app')

@section('content')

<div class="container py-4">

    {{-- Header --}}
    <div class="mb-4">
        <h1>💰 Coin Withdraw Requests</h1>
        <p>Manage student withdrawal requests and payments.</p>

        <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary">
            ← Back to Dashboard
        </a>
    </div>

    {{-- Success --}}
    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    {{-- Error --}}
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


    {{-- Statistics --}}
    <div class="row g-3 mb-4">

        <div class="col-md-3">
            <div class="card border-warning">
                <div class="card-body">
                    <h6>Pending</h6>
                    <h3>{{ $pendingCount }}</h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-primary">
                <div class="card-body">
                    <h6>Approved</h6>
                    <h3>{{ $approvedCount }}</h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-success">
                <div class="card-body">
                    <h6>Paid</h6>
                    <h3>{{ $paidCount }}</h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-danger">
                <div class="card-body">
                    <h6>Rejected</h6>
                    <h3>{{ $rejectedCount }}</h3>
                </div>
            </div>
        </div>

    </div>


    {{-- Status Filter --}}
    <div class="card mb-4">

        <div class="card-body">

            <h5>Filter Requests</h5>

            <form method="GET" action="{{ route('admin.withdraw.index') }}">

                <div class="d-flex gap-2">

                    <select name="status" class="form-select">

                        <option value="">All Requests</option>

                        <option value="pending"
                            {{ $status === 'pending' ? 'selected' : '' }}>
                            Pending
                        </option>

                        <option value="approved"
                            {{ $status === 'approved' ? 'selected' : '' }}>
                            Approved
                        </option>

                        <option value="paid"
                            {{ $status === 'paid' ? 'selected' : '' }}>
                            Paid
                        </option>

                        <option value="rejected"
                            {{ $status === 'rejected' ? 'selected' : '' }}>
                            Rejected
                        </option>

                    </select>

                    <button type="submit" class="btn btn-primary">
                        Filter
                    </button>

                    <a href="{{ route('admin.withdraw.index') }}"
                       class="btn btn-secondary">
                        Reset
                    </a>

                </div>

            </form>

        </div>

    </div>


    {{-- Withdrawal Requests Table --}}
    <div class="card">

        <div class="card-body">

            <h4>Withdrawal Requests</h4>

            <div class="table-responsive">

                <table class="table table-bordered table-striped align-middle">

                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Student</th>
                            <th>Student ID</th>
                            <th>Coins</th>
                            <th>Amount</th>
                            <th>Payment</th>
                            <th>Number</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    @forelse($withdrawals as $withdrawal)

                        <tr>

                            {{-- Date --}}
                            <td>
                                {{ $withdrawal->created_at->format('d M Y, h:i A') }}
                            </td>

                            {{-- Student Name --}}
                            <td>
                                {{ $withdrawal->user->name ?? 'Unknown' }}
                            </td>

                            {{-- Student ID --}}
                            <td>
                                {{ $withdrawal->user->student_id ?? $withdrawal->user_id }}
                            </td>

                            {{-- Coins --}}
                            <td>
                                🪙 {{ number_format($withdrawal->coins) }}
                            </td>

                            {{-- Amount --}}
                            <td>
                                <strong>
                                    ৳{{ number_format($withdrawal->amount, 2) }}
                                </strong>
                            </td>

                            {{-- Payment Method --}}
                            <td>
                                {{ strtoupper($withdrawal->payment_method) }}
                            </td>

                            {{-- Payment Number --}}
                            <td>
                                {{ $withdrawal->payment_number }}
                            </td>

                            {{-- Status --}}
                            <td>

                                @if($withdrawal->status === 'pending')

                                    <span class="badge bg-warning text-dark">
                                        Pending
                                    </span>

                                @elseif($withdrawal->status === 'approved')

                                    <span class="badge bg-primary">
                                        Approved
                                    </span>

                                @elseif($withdrawal->status === 'paid')

                                    <span class="badge bg-success">
                                        Paid
                                    </span>

                                @elseif($withdrawal->status === 'rejected')

                                    <span class="badge bg-danger">
                                        Rejected
                                    </span>

                                @endif

                            </td>

                            {{-- Actions --}}
                            <td>

                                <div class="d-flex flex-column gap-2">

                                    {{-- View Details --}}
                                    <details>
                                        <summary class="btn btn-sm btn-info text-white">
                                            View Details
                                        </summary>

                                        <div class="border rounded p-3 mt-2">

                                            <p>
                                                <strong>Account Name:</strong>
                                                {{ $withdrawal->account_name }}
                                            </p>

                                            <p>
                                                <strong>Payment Number:</strong>
                                                {{ $withdrawal->payment_number }}
                                            </p>

                                            <p>
                                                <strong>Requested Coins:</strong>
                                                {{ number_format($withdrawal->coins) }}
                                            </p>

                                            <p>
                                                <strong>Withdrawal Amount:</strong>
                                                ৳{{ number_format($withdrawal->amount, 2) }}
                                            </p>

                                            <p>
                                                <strong>Admin Note:</strong>
                                                {{ $withdrawal->admin_note ?? 'No note' }}
                                            </p>

                                            @if($withdrawal->paid_at)
                                                <p>
                                                    <strong>Paid At:</strong>
                                                    {{ $withdrawal->paid_at->format('d M Y, h:i A') }}
                                                </p>
                                            @endif

                                        </div>

                                    </details>


                                    {{-- Approve --}}
                                    @if($withdrawal->status === 'pending')

                                        <form method="POST"
                                              action="{{ route('admin.withdraw.approve', $withdrawal->id) }}">

                                            @csrf

                                            <button type="submit"
                                                    class="btn btn-primary btn-sm w-100"
                                                    onclick="return confirm('Approve this withdrawal request?')">

                                                Approve

                                            </button>

                                        </form>

                                    @endif


                                    {{-- Mark as Paid --}}
                                    @if($withdrawal->status === 'approved')

                                        <form method="POST"
                                              action="{{ route('admin.withdraw.paid', $withdrawal->id) }}">

                                            @csrf

                                            <button type="submit"
                                                    class="btn btn-success btn-sm w-100"
                                                    onclick="return confirm('Have you sent the money? Mark as paid?')">

                                                Mark as Paid

                                            </button>

                                        </form>

                                    @endif


                                    {{-- Reject --}}
                                    @if(in_array($withdrawal->status, ['pending', 'approved']))

                                        <form method="POST"
                                              action="{{ route('admin.withdraw.reject', $withdrawal->id) }}">

                                            @csrf

                                            <input type="text"
                                                   name="admin_note"
                                                   class="form-control form-control-sm mb-1"
                                                   placeholder="Rejection reason (optional)">

                                            <button type="submit"
                                                    class="btn btn-danger btn-sm w-100"
                                                    onclick="return confirm('Reject request and refund coins to student?')">

                                                Reject & Refund

                                            </button>

                                        </form>

                                    @endif

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="9" class="text-center py-4">
                                No withdrawal requests found.
                            </td>
                        </tr>

                    @endforelse

                    </tbody>

                </table>

            </div>

            {{-- Pagination --}}
            {{ $withdrawals->links() }}

        </div>

    </div>

</div>

@endsection