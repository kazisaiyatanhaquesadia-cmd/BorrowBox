<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Borrowings | BorrowBox Admin</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 25px;
            color: #333;
        }

        .container {
            max-width: 1250px;
            margin: auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
        }

        h1 { margin: 0; }

        .filter {
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        select, button {
            padding: 9px 12px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }

        button {
            cursor: pointer;
            background: #2563eb;
            color: white;
            border: none;
        }

        .table-box {
            background: white;
            padding: 15px;
            border-radius: 8px;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th, td {
            padding: 13px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        th { background: #f8fafc; }

        .badge {
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 12px;
            background: #eee;
        }

        .pending { background: #fff3cd; color: #856404; }
        .approved { background: #d1fae5; color: #065f46; }
        .returned { background: #dbeafe; color: #1e40af; }
        .rejected { background: #fee2e2; color: #991b1b; }
        .overdue { background: #fecaca; color: #991b1b; }
        .cancelled { background: #e5e7eb; color: #374151; }

        .empty {
            text-align: center;
            padding: 35px;
            color: #777;
        }

        .pagination {
            margin-top: 20px;
        }

        a { color: #2563eb; }
    </style>
</head>

<body>
<div class="container">

    <div class="header">
        <h1>Manage Borrowings</h1>
        <a href="{{ route('admin.dashboard') }}">← Back to Dashboard</a>
    </div>

    <form method="GET" action="{{ route('admin.borrowings') }}" class="filter">
        <label for="status"><strong>Filter by status:</strong></label>

        <select name="status" id="status">
            <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All Borrowings</option>
            <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
            <option value="approved" {{ $status === 'approved' ? 'selected' : '' }}>Approved</option>
            <option value="rejected" {{ $status === 'rejected' ? 'selected' : '' }}>Rejected</option>
            <option value="returned" {{ $status === 'returned' ? 'selected' : '' }}>Returned</option>
            <option value="overdue" {{ $status === 'overdue' ? 'selected' : '' }}>Overdue</option>
            <option value="cancelled" {{ $status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
        </select>

        <button type="submit">Filter</button>
    </form>

    <div class="table-box">

        @if($borrowings->count() > 0)

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Item</th>
                        <th>Borrower</th>
                        <th>Owner</th>
                        <th>Start Date</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Request Message</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($borrowings as $borrowing)
                        <tr>
                            <td>#{{ $borrowing->id }}</td>

                            <td>
                                {{ $borrowing->item?->item_name ?? 'Item unavailable' }}
                            </td>

                            <td>
                                {{ $borrowing->borrower?->name ?? 'Unknown' }}
                            </td>

                            <td>
                                {{ $borrowing->owner?->name ?? 'Unknown' }}
                            </td>

                            <td>
                                {{ $borrowing->start_date?->format('d M Y') ?? '-' }}
                            </td>

                            <td>
                                {{ $borrowing->due_date?->format('d M Y') ?? '-' }}
                            </td>

                            <td>
                                <span class="badge {{ strtolower($borrowing->status) }}">
                                    {{ ucfirst($borrowing->status) }}
                                </span>
                            </td>

                            <td>
                                {{ $borrowing->message ?: 'No message' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="pagination">
                {{ $borrowings->links() }}
            </div>

        @else

            <div class="empty">
                <h3>No borrowing records found.</h3>
                <p>Borrowing requests will appear here when students request items.</p>
            </div>

        @endif

    </div>
</div>
</body>
</html>