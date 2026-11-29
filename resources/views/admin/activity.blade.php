@extends('layouts.app')

@section('title', 'Admin Activity Log - BorrowBox')

@section('content')
<div class="container container-wide">
    <div class="page-header">
        <div>
            <a href="{{ route('admin.dashboard') }}" style="color: #27845a; font-size: 13px; font-weight: bold; text-decoration: none; display: inline-block; margin-bottom: 6px;">
                &larr; Back to Admin Dashboard
            </a>
            <h1 class="page-title">Admin Activity Log</h1>
            <p class="page-subtitle">Important administrator actions are recorded here</p>
        </div>
    </div>

    <form action="{{ route('admin.activity') }}" method="GET" style="background: white; border: 1px solid #e5ebe7; border-radius: 12px; padding: 16px; margin-bottom: 22px;">
        <div style="display: flex; gap: 12px; align-items: end; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 240px;">
                <label style="margin-top: 0; font-size: 13px;">Action</label>
                <select name="action">
                    <option value="all">All actions</option>
                    @foreach ($actions as $availableAction)
                        <option value="{{ $availableAction }}" {{ $action === $availableAction ? 'selected' : '' }}>
                            {{ $availableAction }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <button type="submit" class="btn" style="padding: 11px 18px;">Filter</button>
            </div>
        </div>
    </form>

    <div style="background: white; border: 1px solid #e5ebe7; border-radius: 12px; padding: 20px;">
        @if ($logs->isEmpty())
            <p style="color: #667085; text-align: center; padding: 30px;">No activity recorded yet.</p>
        @else
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Admin</th>
                            <th>Action</th>
                            <th>Details</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td style="white-space: nowrap;">{{ $log->created_at->format('M d, Y H:i') }}</td>
                                <td>{{ $log->admin_name ?? ($log->admin?->name ?? 'System') }}</td>
                                <td><span class="badge">{{ $log->action }}</span></td>
                                <td>{{ $log->description }}</td>
                                <td style="white-space: nowrap;">{{ $log->ip_address ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 18px;">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
