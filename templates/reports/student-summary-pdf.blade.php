<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>OJT Progress Summary — {{ $student->user?->name }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color: #1e293b; margin: 24px; }
        .header { border-bottom: 3px solid #f59e0b; padding-bottom: 12px; margin-bottom: 18px; }
        .brand { font-size: 20px; font-weight: bold; color: #0e1011; letter-spacing: 1px; }
        .subtitle { color: #64748b; font-size: 11px; }
        h2 { font-size: 14px; color: #0e1011; border-left: 4px solid #f59e0b; padding-left: 8px; margin: 18px 0 8px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background-color: #f8fafc; font-weight: bold; font-size: 11px; }
        .kpi-table td { text-align: center; width: 25%; padding: 10px; background: #fffbeb; }
        .kpi-value { font-size: 18px; font-weight: bold; color: #0e1011; }
        .kpi-label { font-size: 10px; color: #64748b; text-transform: uppercase; }
        .badge { display: inline-block; padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: bold; }
        .badge-approved { background: #dcfce7; color: #166534; }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .badge-rejected { background: #fee2e2; color: #991b1b; }
        .footer { margin-top: 24px; border-top: 1px solid #e2e8f0; padding-top: 8px; font-size: 10px; color: #64748b; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">INTERNITY — OJT Progress &amp; Attendance Summary</div>
        <div class="subtitle">Automated Internship &amp; Capstone Tracking System &middot; Generated {{ $generatedAt->format('M d, Y h:i A') }}</div>
    </div>

    <h2>Student &amp; Placement Details</h2>
    <table>
        <tr>
            <th>Full Name</th>
            <td>{{ $student->user?->name }}</td>
            <th>Student Number</th>
            <td>{{ $student->student_number }}</td>
        </tr>
        <tr>
            <th>Program / Year</th>
            <td>{{ $student->program }} (Year {{ $student->year_level }})</td>
            <th>Email</th>
            <td>{{ $student->user?->email }}</td>
        </tr>
        <tr>
            <th>Partner Company</th>
            <td>{{ $placement?->company?->company_name ?? 'Unassigned' }}</td>
            <th>Placement Status</th>
            <td>{{ ucfirst($placement?->status ?? 'N/A') }}</td>
        </tr>
        <tr>
            <th>Internship Dates</th>
            <td colspan="3">
                {{ $placement?->start_date?->format('M d, Y') ?? '—' }}
                to
                {{ $placement?->end_date?->format('M d, Y') ?? 'Ongoing' }}
            </td>
        </tr>
    </table>

    <h2>OJT Hour Completion</h2>
    <table class="kpi-table">
        <tr>
            <td>
                <div class="kpi-value">{{ number_format($progress['percentage'], 1) }}%</div>
                <div class="kpi-label">Completion</div>
            </td>
            <td>
                <div class="kpi-value">{{ number_format($progress['approved_hours'], 2) }} hrs</div>
                <div class="kpi-label">Approved Hours</div>
            </td>
            <td>
                <div class="kpi-value">{{ number_format($progress['required_hours'], 0) }} hrs</div>
                <div class="kpi-label">Required Hours</div>
            </td>
            <td>
                <div class="kpi-value">{{ number_format($progress['remaining_hours'], 2) }} hrs</div>
                <div class="kpi-label">Remaining Hours</div>
            </td>
        </tr>
    </table>

    <h2>Attendance Session History (Latest 50)</h2>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Clock In</th>
                <th>Clock Out</th>
                <th>Duration</th>
                <th>Status</th>
                <th>Reviewed By</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($sessions as $session)
                <tr>
                    <td>{{ $session->clock_in?->format('M d, Y') }}</td>
                    <td>{{ $session->clock_in?->format('h:i A') }}</td>
                    <td>{{ $session->clock_out?->format('h:i A') ?? 'Active' }}</td>
                    <td>{{ $session->formattedDuration() }}</td>
                    <td>
                        <span class="badge badge-{{ $session->status }}">
                            {{ ucfirst($session->status) }}
                        </span>
                    </td>
                    <td>{{ $session->approver?->name ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center; color: #64748b;">No attendance sessions recorded yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Generated by {{ $generatedBy }} via Internity Automated Reporting Engine. Only approved attendance sessions are included in official rendered OJT hours.
    </div>
</body>
</html>
