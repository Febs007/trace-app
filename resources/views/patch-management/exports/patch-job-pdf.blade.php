<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Patch Job Report - {{ $patchJob->patch_name }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #333;
            margin: 20px;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #007bff;
            padding-bottom: 15px;
        }

        .header h1 {
            color: #007bff;
            margin: 0;
            font-size: 24px;
        }

        .header h2 {
            color: #666;
            margin: 5px 0 0 0;
            font-size: 16px;
            font-weight: normal;
        }

        .info-section {
            margin-bottom: 25px;
        }

        .section-title {
            background-color: #f8f9fa;
            padding: 8px 12px;
            margin: 0 0 10px 0;
            font-weight: bold;
            color: #007bff;
            border-left: 4px solid #007bff;
        }

        .info-grid {
            display: table;
            width: 100%;
            margin-bottom: 15px;
        }

        .info-row {
            display: table-row;
        }

        .info-label {
            display: table-cell;
            width: 30%;
            padding: 5px 10px 5px 0;
            font-weight: bold;
            vertical-align: top;
        }

        .info-value {
            display: table-cell;
            padding: 5px 0;
            vertical-align: top;
        }

        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .badge-security {
            background-color: #dc3545;
            color: white;
        }

        .badge-critical {
            background-color: #ffc107;
            color: #212529;
        }

        .badge-maintenance {
            background-color: #28a745;
            color: white;
        }

        .badge-success {
            background-color: #28a745;
            color: white;
        }

        .badge-warning {
            background-color: #ffc107;
            color: #212529;
        }

        .badge-danger {
            background-color: #dc3545;
            color: white;
        }

        .badge-secondary {
            background-color: #6c757d;
            color: white;
        }

        .targets-table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
            font-size: 10px;
        }

        .targets-table th,
        .targets-table td {
            border: 1px solid #ddd;
            padding: 6px 8px;
            text-align: left;
        }

        .targets-table th {
            background-color: #f8f9fa;
            font-weight: bold;
        }

        .checklist {
            margin: 10px 0;
        }

        .checklist ul {
            margin: 0;
            padding-left: 20px;
        }

        .checklist li {
            margin: 3px 0;
        }

        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #ddd;
            font-size: 10px;
            color: #666;
            text-align: center;
        }

        .status-summary {
            background-color: #f8f9fa;
            padding: 15px;
            margin: 15px 0;
            border: 1px solid #dee2e6;
            border-radius: 5px;
        }

        .status-grid {
            display: table;
            width: 100%;
        }

        .status-item {
            display: table-cell;
            text-align: center;
            padding: 0 10px;
        }

        .status-number {
            font-size: 18px;
            font-weight: bold;
            display: block;
        }

        .status-label {
            font-size: 10px;
            color: #666;
            text-transform: uppercase;
        }
    </style>
</head>

<body>
    <!-- Header -->
    <div class="header">
        <h1>PATCH JOB REPORT</h1>
        <h2>{{ $patchJob->patch_name }}</h2>
        <p>Generated on {{ now()->format('d F Y, H:i:s') }}</p>
    </div>

    <!-- Patch Information -->
    <div class="info-section">
        <div class="section-title">Patch Information</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Patch Name:</div>
                <div class="info-value">{{ $patchJob->patch_name }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Patch Category:</div>
                <div class="info-value">
                    <span
                        class="badge badge-{{ $patchJob->patch_category === 'security' ? 'security' : ($patchJob->patch_category === 'critical' ? 'critical' : 'maintenance') }}">
                        {{ ucfirst($patchJob->patch_category) }} Patch
                    </span>
                </div>
            </div>
            <div class="info-row">
                <div class="info-label">Vendor:</div>
                <div class="info-value">{{ ucfirst($patchJob->vendor) }}</div>
            </div>
            @if ($patchJob->patch_version)
                <div class="info-row">
                    <div class="info-label">Patch Version / KB:</div>
                    <div class="info-value">{{ $patchJob->patch_version }}</div>
                </div>
            @endif
            @if ($patchJob->release_note)
                <div class="info-row">
                    <div class="info-label">Release Note Link:</div>
                    <div class="info-value">{{ $patchJob->release_note }}</div>
                </div>
            @endif
            <div class="info-row">
                <div class="info-label">Environment:</div>
                <div class="info-value">{{ ucfirst($patchJob->environment) }}</div>
            </div>
            @if ($patchJob->prerequisitePatch)
                <div class="info-row">
                    <div class="info-label">Prerequisite Patch:</div>
                    <div class="info-value">{{ $patchJob->prerequisitePatch->patch_name }}</div>
                </div>
            @endif
        </div>
    </div>

    <!-- Target Device Group -->
    <div class="info-section">
        <div class="section-title">Target Device Group</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Total Targets:</div>
                <div class="info-value">{{ $patchJob->targets->count() }} devices</div>
            </div>
            <div class="info-row">
                <div class="info-label">Target Categories:</div>
                <div class="info-value">
                    @php
                        $categories = $patchJob->targets->pluck('ci.os_version')->filter()->unique();
                    @endphp
                    {{ $categories->implode(', ') ?: 'Various OS versions' }}
                </div>
            </div>
        </div>

        @if ($patchJob->targets->count() > 0)
            <table class="targets-table">
                <thead>
                    <tr>
                        <th>CI Name</th>
                        <th>Hostname</th>
                        <th>IP Address</th>
                        <th>OS Version</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($patchJob->targets->take(20) as $target)
                        <tr>
                            <td>{{ $target->ci->name ?? 'N/A' }}</td>
                            <td>{{ $target->ci->hostname ?? 'N/A' }}</td>
                            <td>{{ $target->ci->ip_address ?? 'N/A' }}</td>
                            <td>{{ $target->ci->os_version ?? 'N/A' }}</td>
                            <td>
                                <span
                                    class="badge badge-{{ $target->status === 'succeeded' ? 'success' : ($target->status === 'failed' ? 'danger' : 'secondary') }}">
                                    {{ $target->status_label }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                    @if ($patchJob->targets->count() > 20)
                        <tr>
                            <td colspan="5" style="text-align: center; font-style: italic;">
                                ... and {{ $patchJob->targets->count() - 20 }} more targets
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        @endif
    </div>

    <!-- Maintenance Window -->
    <div class="info-section">
        <div class="section-title">Maintenance Window</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Start:</div>
                <div class="info-value">{{ $patchJob->start_time->format('d M Y, H:i') }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">End:</div>
                <div class="info-value">{{ $patchJob->end_time->format('d M Y, H:i') }}</div>
            </div>
            @if ($patchJob->estimated_duration)
                <div class="info-row">
                    <div class="info-label">Est. Duration:</div>
                    <div class="info-value">{{ $patchJob->formatted_duration }}</div>
                </div>
            @endif
            <div class="info-row">
                <div class="info-label">Downtime Allowed:</div>
                <div class="info-value">
                    <span class="badge badge-{{ $patchJob->allowed_downtime ? 'success' : 'secondary' }}">
                        {{ $patchJob->allowed_downtime ? 'Ya' : 'Tidak' }}
                    </span>
                    @if ($patchJob->estimated_downtime && $patchJob->allowed_downtime)
                        (estimasi {{ $patchJob->estimated_downtime }} per endpoint)
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Deployment Configuration -->
    <div class="info-section">
        <div class="section-title">Deployment Configuration</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Rollout Method:</div>
                <div class="info-value">{{ $patchJob->rollout_method === 'staged' ? 'Staged' : 'Full Deployment' }}
                </div>
            </div>
            @if ($patchJob->rollout_method === 'staged' && $patchJob->batch_size)
                <div class="info-row">
                    <div class="info-label">Batch size:</div>
                    <div class="info-value">{{ $patchJob->batch_size }} endpoints</div>
                </div>
            @endif
            <div class="info-row">
                <div class="info-label">Auto-retry:</div>
                <div class="info-value">
                    <span class="badge badge-{{ $patchJob->auto_retry ? 'success' : 'secondary' }}">
                        {{ $patchJob->auto_retry ? 'YES' : 'NO' }}
                    </span>
                    @if ($patchJob->auto_retry)
                        (retry up to 2x per endpoint)
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Current Status -->
    <div class="info-section">
        <div class="section-title">Current Status</div>
        <div class="status-summary">
            <div class="status-grid">
                <div class="status-item">
                    <span class="status-number">{{ $targetStats['total'] }}</span>
                    <span class="status-label">Total</span>
                </div>
                <div class="status-item">
                    <span class="status-number">{{ $targetStats['succeeded'] }}</span>
                    <span class="status-label">Berhasil</span>
                </div>
                <div class="status-item">
                    <span class="status-number">{{ $targetStats['failed'] }}</span>
                    <span class="status-label">Gagal</span>
                </div>
                <div class="status-item">
                    <span class="status-number">{{ $targetStats['deploying'] }}</span>
                    <span class="status-label">Deploy</span>
                </div>
                <div class="status-item">
                    <span class="status-number">{{ $targetStats['staged'] }}</span>
                    <span class="status-label">Menunggu</span>
                </div>
            </div>
        </div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Overall Status:</div>
                <div class="info-value">
                    <span
                        class="badge badge-{{ $patchJob->overall_status === 'completed_success' ? 'success' : ($patchJob->overall_status === 'in_progress' ? 'warning' : 'secondary') }}">
                        {{ $patchJob->overall_status === 'completed_success' ? 'Completed Successfully' : ($patchJob->overall_status === 'in_progress' ? 'In Progress' : 'Pending') }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Pre-Patch Checklist -->
    @if ($patchJob->pre_patch_checklist)
        <div class="info-section">
            <div class="section-title">Pre-Patch Checklist</div>
            <div class="checklist">
                {!! nl2br(e($patchJob->pre_patch_checklist)) !!}
            </div>
        </div>
    @endif

    <!-- Post-Patch Checklist -->
    @if ($patchJob->post_patch_checklist)
        <div class="info-section">
            <div class="section-title">Post-Patch Checklist</div>
            <div class="checklist">
                {!! nl2br(e($patchJob->post_patch_checklist)) !!}
            </div>
        </div>
    @endif

    <!-- Rollback Plan -->
    @if ($patchJob->rollback_plan)
        <div class="info-section">
            <div class="section-title">Rollback Plan</div>
            <div class="checklist">
                {!! nl2br(e($patchJob->rollback_plan)) !!}
            </div>
        </div>
    @endif

    <!-- Additional Notes -->
    @if ($patchJob->additional_notes)
        <div class="info-section">
            <div class="section-title">Additional Notes</div>
            <div class="checklist">
                {!! nl2br(e($patchJob->additional_notes)) !!}
            </div>
        </div>
    @endif

    <!-- Footer -->
    <div class="footer">
        <p>
            This report was generated automatically by Patch Management System<br>
            Generated by: {{ auth()->user()->name ?? 'System' }} |
            Date: {{ now()->format('d F Y, H:i:s') }}
        </p>
    </div>
</body>

</html>
