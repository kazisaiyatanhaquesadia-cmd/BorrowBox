@extends('layouts.app')

@section('title', 'Registration Payments - Admin | BorrowBox')

@section('content')
<div class="container container-wide">
    <div class="page-header">
        <div>
            <a href="{{ route('admin.dashboard') }}" style="color: #27845a; font-size: 13px; font-weight: bold; text-decoration: none; display: inline-block; margin-bottom: 6px;">
                &larr; Back to Admin Dashboard
            </a>
            <h1 class="page-title">Registration Payments</h1>
            <p class="page-subtitle">Verify bKash submissions and activate student accounts</p>
        </div>
    </div>

    <form action="{{ route('admin.payments') }}" method="GET" style="background: white; border: 1px solid #e5ebe7; border-radius: 12px; padding: 16px; margin-bottom: 22px;">
        <div style="display: flex; gap: 12px; align-items: end; flex-wrap: wrap;">
            <div>
                <label style="margin-top: 0; font-size: 13px;">Status</label>
                <select name="status">
                    <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="successful" {{ $status === 'successful' ? 'selected' : '' }}>Approved</option>
                    <option value="failed" {{ $status === 'failed' ? 'selected' : '' }}>Failed</option>
                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All</option>
                </select>
            </div>
            <div>
                <button type="submit" class="btn" style="padding: 11px 18px;">Filter</button>
            </div>
        </div>
    </form>

    <div style="background: white; border: 1px solid #e5ebe7; border-radius: 12px; padding: 20px;">
        @if ($payments->isEmpty())
            <div style="text-align: center; padding: 40px; color: #667085;">
                <p>No payments match the selected status.</p>
            </div>
        @else
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Student</th>
                            <th>Purpose</th>
                            <th>Amount</th>
                            <th>TrxID / Sender</th>
                            <th>Proof</th>
                            <th>Status</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($payments as $payment)
                            <tr>
                                <td>#{{ $payment->id }}</td>
                                <td>
                                    <strong>{{ $payment->user?->name ?? 'Deleted user' }}</strong><br>
                                    <small style="color: #667085;">{{ $payment->user?->student_id ?? 'N/A' }}</small>
                                </td>
                                <td>{{ ucfirst($payment->purpose) }}</td>
                                <td>৳{{ number_format($payment->amount, 2) }}</td>
                                <td>
                                    {{ $payment->transaction_id ?? 'Not submitted' }}<br>
                                    <small style="color: #667085;">{{ $payment->sender_number ?? 'N/A' }}</small>
                                </td>
                                <td>
                                    @if ($payment->screenshot_path)
                                        <a href="{{ asset('storage/' . $payment->screenshot_path) }}" target="_blank" style="color: #27845a; font-weight: bold; font-size: 12px;">
                                            🔍 View
                                        </a>
                                    @else
                                        <span style="color: #999; font-size: 12px;">None</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($payment->status === 'successful')
                                        <span class="badge badge-verified">Approved</span>
                                    @elseif ($payment->status === 'failed')
                                        <span class="badge badge-suspended">Failed</span>
                                    @else
                                        <span class="badge badge-pending">Pending</span>
                                    @endif
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    @if ($payment->status === 'pending')
                                        <form action="{{ route('admin.payments.approve', $payment) }}" method="POST" style="display:inline;">
                                            @csrf
                                            <button type="submit" class="btn btn-sm">Approve</button>
                                        </form>
                                        <form action="{{ route('admin.payments.reject', $payment) }}" method="POST" style="display:inline;" onsubmit="return confirm('Mark this payment as failed?');">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-secondary" style="color: #c62828;">Reject</button>
                                        </form>
                                    @else
                                        <span style="color: #667085; font-size: 12px;">
                                            {{ $payment->verified_at?->format('M d, Y') ?? '—' }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 20px;">
                {{ $payments->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
