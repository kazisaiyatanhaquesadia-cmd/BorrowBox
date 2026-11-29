@extends('layouts.app')

@section('title', 'Manage Reports - Admin | BorrowBox')

@section('content')
<div class="container container-wide">

    <div class="page-header">
        <div>
            <a href="{{ route('admin.dashboard') }}"
               style="color: #27845a; font-size: 13px; font-weight: bold; text-decoration: none; display: inline-block; margin-bottom: 6px;">
                &larr; Back to Admin Dashboard
            </a>

            <h1 class="page-title">Manage Reports</h1>

            <p class="page-subtitle">
                Review reports submitted by students and take necessary actions.
            </p>
        </div>
    </div>

    {{-- Status Filter --}}
    <form action="{{ route('admin.reports') }}" method="GET"
          style="background: white; border: 1px solid #e5ebe7; border-radius: 12px; padding: 16px; margin-bottom: 22px;">

        <div style="display: flex; gap: 12px; align-items: end; flex-wrap: wrap;">

            <div>
                <label style="font-size: 13px;">Filter by Status</label>

                <select name="status">
                    <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="reviewed" {{ $status === 'reviewed' ? 'selected' : '' }}>Reviewed</option>
                    <option value="dismissed" {{ $status === 'dismissed' ? 'selected' : '' }}>Dismissed</option>
                    <option value="action_taken" {{ $status === 'action_taken' ? 'selected' : '' }}>Action Taken</option>
                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All Reports</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">
                Filter Reports
            </button>

        </div>
    </form>

    {{-- Success/Error Messages --}}
    @if(session('success'))
        <div style="background: #d1fae5; color: #065f46; padding: 12px; border-radius: 8px; margin-bottom: 15px;">
            {{ session('success') }}
        </div>
    @endif

    @if(session('info'))
        <div style="background: #dbeafe; color: #1e40af; padding: 12px; border-radius: 8px; margin-bottom: 15px;">
            {{ session('info') }}
        </div>
    @endif

    @if(session('error'))
        <div style="background: #fee2e2; color: #991b1b; padding: 12px; border-radius: 8px; margin-bottom: 15px;">
            {{ session('error') }}
        </div>
    @endif

    {{-- Reports Table --}}
    <div style="background: white; border: 1px solid #e5ebe7; border-radius: 12px; padding: 16px; overflow-x: auto;">

        @if($reports->count() > 0)

            <table style="width: 100%; border-collapse: collapse; min-width: 1000px;">

                <thead>
                    <tr style="background: #f8fafc; text-align: left;">
                        <th style="padding: 12px;">ID</th>
                        <th style="padding: 12px;">Reporter</th>
                        <th style="padding: 12px;">Reported User</th>
                        <th style="padding: 12px;">Item</th>
                        <th style="padding: 12px;">Reason</th>
                        <th style="padding: 12px;">Details</th>
                        <th style="padding: 12px;">Status</th>
                        <th style="padding: 12px;">Actions</th>
                    </tr>
                </thead>

                <tbody>

                    @foreach($reports as $report)

                        <tr style="border-bottom: 1px solid #e5ebe7;">

                            <td style="padding: 12px;">
                                #{{ $report->id }}
                            </td>

                            <td style="padding: 12px;">
                                {{ $report->reporter?->name ?? 'Unknown' }}
                            </td>

                            <td style="padding: 12px;">
                                {{ $report->reportedUser?->name ?? 'N/A' }}
                            </td>

                            <td style="padding: 12px;">
                                {{ $report->item?->item_name ?? 'Deleted / Not specified' }}
                            </td>

                            <td style="padding: 12px;">
                                {{ $report->reason ?? 'N/A' }}
                            </td>

                            <td style="padding: 12px; max-width: 220px;">
                                {{ $report->details ?? 'No additional details' }}
                            </td>

                            <td style="padding: 12px;">
                                <span style="
                                    display: inline-block;
                                    padding: 5px 10px;
                                    border-radius: 20px;
                                    font-size: 12px;
                                    background: {{ $report->status === 'pending' ? '#fff3cd' : ($report->status === 'action_taken' ? '#d1fae5' : '#e5e7eb') }};
                                    color: {{ $report->status === 'pending' ? '#856404' : ($report->status === 'action_taken' ? '#065f46' : '#374151') }};
                                ">
                                    {{ ucfirst(str_replace('_', ' ', $report->status)) }}
                                </span>
                            </td>

                            <td style="padding: 12px; min-width: 150px;">

                                {{-- Mark Reviewed --}}
                                @if($report->status === 'pending')

                                    <form method="POST"
                                          action="{{ route('admin.reports.update', $report) }}"
                                          style="margin-bottom: 6px;">
                                        @csrf

                                        <input type="hidden" name="action" value="reviewed">

                                        <button type="submit"
                                                class="btn btn-primary"
                                                style="width: 100%;">
                                            Mark Reviewed
                                        </button>
                                    </form>

                                    {{-- Dismiss --}}
                                    <form method="POST"
                                          action="{{ route('admin.reports.update', $report) }}"
                                          style="margin-bottom: 6px;">
                                        @csrf

                                        <input type="hidden" name="action" value="dismiss">

                                        <button type="submit"
                                                class="btn"
                                                style="width: 100%; background: #6b7280; color: white;"
                                                onclick="return confirm('Dismiss this report?')">
                                            Dismiss
                                        </button>
                                    </form>

                                @endif

                                {{-- Suspend Reported User --}}
                                @if($report->reportedUser && $report->reportedUser->status !== 'suspended')

                                    <form method="POST"
                                          action="{{ route('admin.reports.update', $report) }}"
                                          style="margin-bottom: 6px;">
                                        @csrf

                                        <input type="hidden" name="action" value="suspend_user">

                                        <button type="submit"
                                                class="btn"
                                                style="width: 100%; background: #dc2626; color: white;"
                                                onclick="return confirm('Are you sure you want to suspend this user?')">
                                            Suspend User
                                        </button>
                                    </form>

                                @endif

                                {{-- Delete Reported Item --}}
                                @if($report->item)

                                    <form method="POST"
                                          action="{{ route('admin.reports.update', $report) }}">
                                        @csrf

                                        <input type="hidden" name="action" value="delete_item">

                                        <button type="submit"
                                                class="btn"
                                                style="width: 100%; background: #991b1b; color: white;"
                                                onclick="return confirm('Are you sure you want to delete this item?')">
                                            Delete Item
                                        </button>
                                    </form>

                                @endif

                                @if($report->status !== 'pending')
                                    <small style="color: #777;">Status updated</small>
                                @endif

                            </td>

                        </tr>

                    @endforeach

                </tbody>

            </table>

            <div style="margin-top: 20px;">
                {{ $reports->links() }}
            </div>

        @else

            <div style="text-align: center; padding: 40px; color: #777;">
                <h3>No reports found.</h3>
                <p>There are no reports matching the selected status.</p>
            </div>

        @endif

    </div>

</div>
@endsection
