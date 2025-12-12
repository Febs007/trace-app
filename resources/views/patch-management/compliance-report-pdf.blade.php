<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Laporan Kepatuhan Patch</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #333;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #007bff;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .header h1 {
            font-size: 20px;
            margin: 0 0 10px 0;
            color: #007bff;
        }

        .header p {
            margin: 5px 0;
            color: #666;
        }

        .section {
            margin-bottom: 25px;
            page-break-inside: avoid;
        }

        .section-title {
            font-size: 16px;
            font-weight: bold;
            color: #007bff;
            border-bottom: 1px solid #ddd;
            padding-bottom: 8px;
            margin-bottom: 15px;
        }

        .summary-grid {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .summary-item {
            text-align: center;
            flex: 1;
            margin: 0 10px;
        }

        .summary-item .label {
            font-weight: bold;
            color: #666;
            font-size: 11px;
        }

        .summary-item .value {
            font-size: 18px;
            font-weight: bold;
            color: #007bff;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 11px;
        }

        table th {
            background-color: #f8f9fa;
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
            font-weight: bold;
        }

        table td {
            border: 1px solid #ddd;
            padding: 8px;
            vertical-align: top;
        }

        .badge {
            display: inline-block;
            padding: 3px 8px;
            font-size: 10px;
            font-weight: bold;
            border-radius: 3px;
            color: white;
        }

        .badge-success {
            background-color: #28a745;
        }

        .badge-warning {
            background-color: #ffc107;
            color: #000;
        }

        .badge-danger {
            background-color: #dc3545;
        }

        .badge-info {
            background-color: #17a2b8;
        }

        .badge-secondary {
            background-color: #6c757d;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .mttp-grid {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .mttp-item {
            flex: 1;
            margin: 0 5px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background-color: #f8f9fa;
        }

        .mttp-item .title {
            font-weight: bold;
            color: #007bff;
        }

        .mttp-item .value {
            font-size: 16px;
            font-weight: bold;
            margin: 5px 0;
        }

        .mttp-item .description {
            font-size: 10px;
            color: #666;
        }

        .error-list {
            margin-bottom: 20px;
        }

        .error-item {
            padding: 8px;
            margin-bottom: 8px;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            border-radius: 3px;
        }

        .error-code {
            font-weight: bold;
            color: #721c24;
        }

        .conclusions {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #007bff;
        }

        .conclusions h4 {
            margin-top: 0;
            color: #007bff;
        }

        .conclusions ul {
            margin: 10px 0;
            padding-left: 20px;
        }

        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 15px;
        }

        .page-break {
            page-break-before: always;
        }
    </style>
</head>

<body>
    <!-- Header -->
    <div class="header">
        <h1>📄 Laporan Kepatuhan Patch</h1>
        <p><strong>Periode:</strong> {{ $period }}</p>
        <p><strong>Dibuat pada:</strong> {{ $generated_at }}</p>
    </div>

    <!-- I. Ringkasan Umum -->
    <div class="section">
        <div class="section-title">I. Ringkasan Umum</div>

        <div class="summary-grid">
            <div class="summary-item">
                <div class="label">Patch Compliance</div>
                <div class="value">{{ $overallSummary['compliance_rate'] }}%</div>
            </div>
            <div class="summary-item">
                <div class="label">Total Perangkat</div>
                <div class="value">{{ number_format($overallSummary['total_devices']) }}</div>
            </div>
            <div class="summary-item">
                <div class="label">Berhasil Dipatch</div>
                <div class="value">{{ number_format($overallSummary['succeeded_devices']) }}</div>
            </div>
            <div class="summary-item">
                <div class="label">Perangkat Gagal</div>
                <div class="value">{{ number_format($overallSummary['failed_devices']) }}</div>
            </div>
            <div class="summary-item">
                <div class="label">Out-of-date</div>
                <div class="value">{{ number_format($overallSummary['out_of_date_devices']) }}</div>
            </div>
        </div>

        @if (count($mttpBySeverity) > 0)
            <div class="mttp-grid">
                @foreach ($mttpBySeverity as $severity => $mttp)
                    <div class="mttp-item">
                        <div class="title">MTTP ({{ ucfirst($severity) }})</div>
                        <div class="value">{{ $mttp['days'] }} hari</div>
                        <div class="description">{{ $mttp['description'] }}</div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- II. Ringkasan Per OPD -->
    <div class="section">
        <div class="section-title">II. Ringkasan Per OPD</div>

        <table>
            <thead>
                <tr>
                    <th>OPD</th>
                    <th>Total Perangkat</th>
                    <th>Compliance Rate</th>
                    <th>Device Bermasalah</th>
                    <th>Patch Severity Belum Terpasang</th>
                </tr>
            </thead>
            <tbody>
                @forelse($compliancePerDinas as $dinas)
                    <tr>
                        <td>{{ $dinas['dinas_name'] }}</td>
                        <td class="text-center">{{ $dinas['total_devices'] }}</td>
                        <td class="text-center">
                            @if ($dinas['compliance_rate'] >= 80)
                                <span class="badge badge-success">{{ $dinas['compliance_rate'] }}%</span>
                            @elseif($dinas['compliance_rate'] >= 60)
                                <span class="badge badge-warning">{{ $dinas['compliance_rate'] }}%</span>
                            @else
                                <span class="badge badge-danger">{{ $dinas['compliance_rate'] }}%</span>
                            @endif
                        </td>
                        <td class="text-center">{{ $dinas['problem_devices'] }} perangkat</td>
                        <td>
                            @if ($dinas['failed_devices'] > 0)
                                {{ $dinas['failed_devices'] }} Critical,
                            @endif
                            @if ($dinas['partial_devices'] > 0)
                                {{ $dinas['partial_devices'] }} Security
                            @endif
                            @if ($dinas['failed_devices'] == 0 && $dinas['partial_devices'] == 0)
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center">Tidak ada data untuk periode ini</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- III. Daftar Perangkat Out-of-date -->
    @if (count($outOfDateDevices) > 0)
        <div class="section">
            <div class="section-title">III. Daftar Perangkat Out-of-date</div>

            <table>
                <thead>
                    <tr>
                        <th>Hostname</th>
                        <th>OPD</th>
                        <th>Patch Required</th>
                        <th>Last Update</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($outOfDateDevices->take(10) as $device)
                        <tr>
                            <td>{{ $device['hostname'] }}</td>
                            <td>{{ $device['dinas_name'] }}</td>
                            <td>{{ $device['patch_required'] }}</td>
                            <td>{{ $device['last_update'] }}</td>
                            <td><span class="badge badge-warning">{{ $device['status'] }}</span></td>
                        </tr>
                    @endforeach
                    @if (count($outOfDateDevices) > 10)
                        <tr>
                            <td colspan="5" class="text-center"><em>... dan {{ count($outOfDateDevices) - 10 }}
                                    perangkat lainnya</em></td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    @endif

    <!-- IV. Error Log -->
    @if (count($errorLogs) > 0)
        <div class="section">
            <div class="section-title">IV. Error Log (Per Patch Job)</div>

            <div class="error-list">
                @foreach ($errorLogs as $errorCode => $description)
                    <div class="error-item">
                        <span class="error-code">Code {{ $errorCode }}:</span> {{ $description }}
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="page-break"></div>

    <!-- V. Patch Compliance Summary -->
    <div class="section">
        <div class="section-title">📊 Patch Compliance Report</div>

        <h4>1. Patch Compliance Summary</h4>

        <table>
            <thead>
                <tr>
                    <th>Kategori</th>
                    <th>Jumlah</th>
                    <th>Persentase</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Succeeded</td>
                    <td class="text-center">{{ number_format($overallSummary['succeeded_devices']) }}</td>
                    <td class="text-center">
                        {{ $overallSummary['total_devices'] > 0 ? round(($overallSummary['succeeded_devices'] / $overallSummary['total_devices']) * 100, 1) : 0 }}%
                    </td>
                </tr>
                <tr>
                    <td>Partially Failed</td>
                    <td class="text-center">{{ number_format($overallSummary['partially_failed_devices']) }}</td>
                    <td class="text-center">
                        {{ $overallSummary['total_devices'] > 0 ? round(($overallSummary['partially_failed_devices'] / $overallSummary['total_devices']) * 100, 1) : 0 }}%
                    </td>
                </tr>
                <tr>
                    <td>Failed</td>
                    <td class="text-center">{{ number_format($overallSummary['failed_devices']) }}</td>
                    <td class="text-center">
                        {{ $overallSummary['total_devices'] > 0 ? round(($overallSummary['failed_devices'] / $overallSummary['total_devices']) * 100, 1) : 0 }}%
                    </td>
                </tr>
                <tr>
                    <td>Out-of-date / Not Supported</td>
                    <td class="text-center">{{ number_format($overallSummary['out_of_date_devices']) }}</td>
                    <td class="text-center">
                        {{ $overallSummary['total_devices'] > 0 ? round(($overallSummary['out_of_date_devices'] / $overallSummary['total_devices']) * 100, 1) : 0 }}%
                    </td>
                </tr>
                <tr style="font-weight: bold; background-color: #f8f9fa;">
                    <td><strong>Total Endpoint</strong></td>
                    <td class="text-center"><strong>{{ number_format($overallSummary['total_devices']) }}</strong></td>
                    <td class="text-center"><strong>100%</strong></td>
                </tr>
            </tbody>
        </table>

        <div style="margin: 15px 0; padding: 10px; background-color: #e7f3ff; border-left: 4px solid #007bff;">
            <strong>Compliance Rate Keseluruhan: {{ $overallSummary['compliance_rate'] }}%</strong><br>
            <em>(Definisi: perangkat dengan status Succeeded ÷ total endpoint × 100%)</em>
        </div>
    </div>

    <!-- VI. Daftar Perangkat Gagal Patch -->
    @if (count($failedDevices) > 0)
        <div class="section">
            <div class="section-title">Daftar Perangkat Gagal Patch</div>

            <table>
                <thead>
                    <tr>
                        <th>Hostname</th>
                        <th>OPD</th>
                        <th>Patch Severity</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($failedDevices->take(15) as $device)
                        <tr>
                            <td>{{ $device['hostname'] }}</td>
                            <td>{{ $device['dinas_name'] }}</td>
                            <td>
                                @if ($device['patch_severity'] == 'Critical')
                                    <span class="badge badge-danger">{{ $device['patch_severity'] }}</span>
                                @elseif($device['patch_severity'] == 'Security')
                                    <span class="badge badge-warning">{{ $device['patch_severity'] }}</span>
                                @else
                                    <span class="badge badge-info">{{ $device['patch_severity'] }}</span>
                                @endif
                            </td>
                            <td><span class="badge badge-danger">{{ $device['status'] }}</span></td>
                        </tr>
                    @endforeach
                    @if (count($failedDevices) > 15)
                        <tr>
                            <td colspan="4" class="text-center"><em>... dan {{ count($failedDevices) - 15 }}
                                    perangkat lainnya</em></td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    @endif

    <!-- VII. Audit Trail -->
    @if (count($auditTrail) > 0)
        <div class="section">
            <div class="section-title">5. Audit Trail Patch</div>

            @foreach ($auditTrail->take(3) as $audit)
                <div style="margin-bottom: 20px; padding: 15px; border: 1px solid #ddd; border-radius: 5px;">
                    <h4>Patch Job: {{ $audit['patch_name'] }}</h4>

                    <table style="margin-bottom: 10px;">
                        <tr>
                            <td style="width: 30%; font-weight: bold;">Dibuat pada</td>
                            <td>{{ $audit['created_at'] }}</td>
                        </tr>
                        <tr>
                            <td style="font-weight: bold;">Maintenance Window</td>
                            <td>{{ $audit['start_time'] }}</td>
                        </tr>
                        <tr>
                            <td style="font-weight: bold;">Rollout Method</td>
                            <td>{{ $audit['rollout_method'] }}</td>
                        </tr>
                        <tr>
                            <td style="font-weight: bold;">Target Devices</td>
                            <td>{{ $audit['target_count'] }} devices</td>
                        </tr>
                        <tr>
                            <td style="font-weight: bold;">Status Summary</td>
                            <td>{{ $audit['succeeded_count'] }} Succeeded, {{ $audit['failed_count'] }} Failed</td>
                        </tr>
                    </table>
                </div>
            @endforeach
        </div>
    @endif

    <!-- VIII. Kesimpulan & Rekomendasi -->
    <div class="section">
        <div class="section-title">📌 Kesimpulan</div>

        <div class="conclusions">
            <h4>📊 Kesimpulan</h4>
            <ul>
                <li>Compliance rate <strong>{{ $overallSummary['compliance_rate'] }}%</strong>,
                    @if ($overallSummary['compliance_rate'] >= 85)
                        sudah mencapai target 85%
                    @else
                        masih di bawah target 85%
                    @endif
                </li>
                <li>Masalah utama:
                    <ul>
                        <li>{{ number_format($overallSummary['failed_devices']) }} perangkat gagal patch</li>
                        <li>{{ number_format($overallSummary['out_of_date_devices']) }} perangkat out-of-date</li>
                        <li>{{ number_format($overallSummary['partially_failed_devices']) }} perangkat partially failed
                        </li>
                    </ul>
                </li>
            </ul>

            <h4>📌 Rekomendasi & Rencana Tindak Lanjut</h4>
            <ul>
                <li>Remediasi perangkat failed</li>
                <li>Notifikasi otomatis ke OPD</li>
                <li>Repatch perangkat gagal</li>
                <li>Jadwalkan Feature Update mayor</li>
                <li>Evaluasi kebijakan patch untuk siklus berikutnya</li>
            </ul>
        </div>
    </div>

    <!-- Footer -->
    <div class="footer">
        <p>Laporan ini dibuat secara otomatis oleh Sistem Patch Management</p>
        <p>Dibuat pada: {{ $generated_at }} | Periode: {{ $period }}</p>
    </div>
</body>

</html>
