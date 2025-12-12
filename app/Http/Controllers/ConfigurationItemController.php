<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetBarang;
use App\Models\ConfigurationItem;
use App\Models\ChangeCalendarEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class ConfigurationItemController extends Controller
{
    /**
     * Display a listing of Configuration Items based on Asset Barangs
     */
    public function index(Request $request)
    {
        $q = $request->get('q');

        // Get asset_barangs with asset relation from Arise database
        $query = AssetBarang::on('arise')
            ->select([
                'asset_barang.*',
                'a.nama_asset as linked_asset_nama',
                'a.kategori as linked_asset_kategori',
            ])
            ->from('asset_barang')
            ->leftJoin('assets as a', 'asset_barang.asset_id', '=', 'a.id')
            ->where('a.status', 'aktif');

        if ($q) {
            $query->where(function ($qq) use ($q) {
                $qq->where('a.nama_asset', 'like', "%{$q}%")
                    ->orWhere('a.kategori', 'like', "%{$q}%");
            });
        }

        $assetBarangs = $query->orderBy('asset_barang.id', 'desc')->paginate(20);

        return view('configuration-items.index', compact('assetBarangs', 'q'));
    }

    /**
     * Show the details of a specific asset
     */
    public function show($assetId)
    {
        // Get asset with all relationships from Arise database
        $asset = Asset::on('arise')->with([
            'unitKerja.dinas',
            // 'lokasi'
        ])->findOrFail($assetId);

        $assetBarang = AssetBarang::on('arise')->with([
            'vendor',
            'subKategori',
            'lokasi'
        ])->where('asset_id', $assetId)->first();

        // Check if CI record exists in Trace database
        $configurationItem = ConfigurationItem::where('asset_id', $assetId)->first();

        return view('configuration-items.show', compact('asset', 'assetBarang', 'configurationItem'));
    }

    /**
     * Show the form for creating a new Configuration Item from an Asset
     */
    public function create($assetId)
    {
        // Get asset data with relationships from Arise database
        $asset = Asset::on('arise')->with([
            'unitKerja.dinas',
            // 'lokasi'
        ])->findOrFail($assetId);

        $assetBarang = AssetBarang::on('arise')->with([
            'vendor',
            'subKategori',
            'lokasi'
        ])->where('asset_id', $assetId)->first();

        // Check if CI record already exists
        $existingCI = ConfigurationItem::where('asset_id', $assetId)->first();
        if ($existingCI) {
            return redirect()->route('configuration-items.show', $assetId)
                ->with('info', 'Configuration Item sudah ada untuk asset ini.');
        }

        return view('configuration-items.create', compact('asset', 'assetBarang'));
    }

    /**
     * Store a newly created Configuration Item from Asset data
     */
    public function store(Request $request)
    {
        \Log::info('Store CI Request Data:', $request->all());

        $request->validate([
            'name' => 'nullable|string|max:255',
            'asset_id' => 'required|exists:arise.assets,id',
            'status' => 'required|in:active,standby,retired,maintenance',
            'hostname' => 'nullable|string|max:255',
            'ip_address' => 'nullable|ip',
            'mac_address' => 'nullable|string|max:17',
            'os_type' => 'nullable|in:windows,linux,other',
            'os_version' => 'nullable|string|max:255',
            'cpu' => 'nullable|string|max:255',
            'ram_gb' => 'nullable|integer|min:0',
            'storage_gb' => 'nullable|integer|min:0',
            'notes' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            // Get asset data from Arise database to validate and get dinas_id
            $asset = Asset::on('arise')->with('unitKerja')->findOrFail($request->asset_id);

            // Check if CI record already exists
            $existingCI = ConfigurationItem::where('asset_id', $request->asset_id)->first();
            if ($existingCI) {
                return redirect()->route('configuration-items.show', $request->asset_id)
                    ->with('info', 'Configuration Item sudah ada untuk asset ini.');
            }

            // Get dinas_id from asset -> unit_kerja relationship
            $dinasId = $asset->unitKerja ? $asset->unitKerja->dinas_id : null;

            // Create Configuration Item (excluding maintenance_period - akan diset saat edit)
            $configurationItem = ConfigurationItem::create([
                'name' => $request->name,
                'asset_id' => $request->asset_id,
                'dinas_id' => $dinasId,
                'status' => $request->status,
                'hostname' => $request->hostname,
                'ip_address' => $request->ip_address,
                'mac_address' => $request->mac_address,
                'os_type' => $request->os_type,
                'os_version' => $request->os_version,
                'cpu' => $request->cpu,
                'ram_gb' => $request->ram_gb,
                'storage_gb' => $request->storage_gb,
                'notes' => $request->notes,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            DB::commit();

            return redirect()->route('configuration-items.show', $request->asset_id)
                ->with('success', 'Configuration Item berhasil dibuat dari data asset.');
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal membuat Configuration Item: ' . $e->getMessage());
        }
    }

    /**
     * Show the form for editing the specified Configuration Item
     */
    public function edit($assetId)
    {
        // Get asset and CI data with relationships
        $asset = Asset::on('arise')->with([
            'unitKerja.dinas',
            // 'lokasi'
        ])->findOrFail($assetId);

        $assetBarang = AssetBarang::on('arise')->with([
            'vendor',
            'subKategori',
            'lokasi'
        ])->where('asset_id', $assetId)->first();

        $configurationItem = ConfigurationItem::where('asset_id', $assetId)->firstOrFail();

        return view('configuration-items.edit', compact('asset', 'assetBarang', 'configurationItem'));
    }

    /**
     * Update the specified Configuration Item
     */
    public function update(Request $request, $assetId)
    {
        // Debug logging
        \Log::info('Update CI Request Data:', $request->all());
        \Log::info('Asset ID:', ['asset_id' => $assetId]);

        // Debug: Check if request has data
        if (empty($request->all())) {
            return redirect()->back()->with('error', 'No data received in request');
        }

        // Validasi dasar
        $validationRules = [
            'name' => 'nullable|string|max:255',
            'status' => 'required|in:active,standby,retired,maintenance',
            'hostname' => 'nullable|string|max:255',
            'ip_address' => 'nullable|ip',
            'mac_address' => 'nullable|string|max:17',
            'os_type' => 'nullable|in:windows,linux,other',
            'os_version' => 'nullable|string|max:255',
            'cpu' => 'nullable|string|max:255',
            'ram_gb' => 'nullable|integer|min:0',
            'storage_gb' => 'nullable|integer|min:0',
            'notes' => 'nullable|string',
        ];

        // Cek jika user role OPD, baru boleh edit maintenance_period
        $user = Auth::user();
        if ($user && $user->hasRole('admin dinas')) {
            $validationRules['maintenance_period'] = 'nullable|in:weekly,monthly';
        }

        $request->validate($validationRules);

        try {
            DB::beginTransaction();

            $configurationItem = ConfigurationItem::where('asset_id', $assetId)->firstOrFail();

            // Get updated dinas_id from asset -> unit_kerja relationship
            $asset = Asset::on('arise')->with('unitKerja')->findOrFail($assetId);
            $dinasId = $asset->unitKerja ? $asset->unitKerja->dinas_id : null;

            $maintenanceDate = $configurationItem->maintenance_date;
            $newCalendarEvent = null;

            // Hanya proses maintenance_period jika user role OPD dan ada perubahan
            if (
                $user && $user->hasRole('admin dinas') && $request->has('maintenance_period') &&
                $request->maintenance_period !== $configurationItem->maintenance_period &&
                $request->maintenance_period
            ) {

                // Calculate initial maintenance_date
                $initialMaintenanceDate = match ($request->maintenance_period) {
                    'weekly' => now()->addWeeks(1),
                    'monthly' => now()->addMonths(1),
                    default => null,
                };

                if ($initialMaintenanceDate) {
                    // Cek conflict dengan schedule di change_calendar_events
                    $maintenanceDate = $this->findAvailableMaintenanceDate($initialMaintenanceDate, $dinasId, $configurationItem->id);

                    // Buat calendar event untuk maintenance ini
                    $newCalendarEvent = [
                        'ci_id' => $configurationItem->id,
                        'type' => 'maintenance',
                        'title' => 'Maintenance: ' . ($configurationItem->name ?: $configurationItem->hostname ?: 'CI #' . $configurationItem->id),
                        'description' => 'Scheduled maintenance for Configuration Item',
                        'jadwal_mulai' => $maintenanceDate->format('Y-m-d H:i:s'),
                        'jadwal_selesai' => $maintenanceDate->copy()->addHours(2)->format('Y-m-d H:i:s'), // Default 2 jam
                        'is_all_day' => false,
                        'dijadwalkan_oleh' => $user->name ?: $user->email,
                        'status' => 'scheduled',
                        'color' => '#ffc107', // Warning color untuk maintenance
                    ];
                }
            }

            // Update configuration item
            $updateData = [
                'name' => $request->name,
                'dinas_id' => $dinasId,
                'status' => $request->status,
                'hostname' => $request->hostname,
                'ip_address' => $request->ip_address,
                'mac_address' => $request->mac_address,
                'os_type' => $request->os_type,
                'os_version' => $request->os_version,
                'cpu' => $request->cpu,
                'ram_gb' => $request->ram_gb,
                'storage_gb' => $request->storage_gb,
                'notes' => $request->notes,
                'updated_by' => Auth::id(),
            ];

            // Hanya update maintenance jika user OPD
            if ($user && $user->hasRole('admin dinas') && $request->has('maintenance_period')) {
                $updateData['maintenance_period'] = $request->maintenance_period;
                if ($maintenanceDate) {
                    $updateData['maintenance_date'] = $maintenanceDate->format('Y-m-d');
                }
            }

            $configurationItem->update($updateData);

            // Insert ke change_calendar_events jika ada jadwal maintenance baru
            if ($newCalendarEvent) {
                ChangeCalendarEvent::create($newCalendarEvent);
            }

            DB::commit();

            return redirect()->route('configuration-items.show', $assetId)
                ->with('success', 'Configuration Item berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui Configuration Item: ' . $e->getMessage());
        }
    }

    /**
     * Search Configuration Items for patch management
     */
    public function search(Request $request)
    {
        $query = ConfigurationItem::query();

        // Search by name, hostname, or IP
        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('hostname', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        // Filter by type (OS type)
        if ($request->filled('type')) {
            $query->where('os_type', $request->get('type'));
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->get('status'));
        }

        $perPage = $request->get('per_page', 50);
        $configurationItems = $query->active()->paginate($perPage);

        return response()->json([
            'data' => $configurationItems->items(),
            'pagination' => [
                'current_page' => $configurationItems->currentPage(),
                'total' => $configurationItems->total(),
                'per_page' => $configurationItems->perPage(),
                'last_page' => $configurationItems->lastPage(),
            ],
        ]);
    }

    /**
     * Store maintenance record and auto-detect maintenance type
     * Periode: jika start_time sama dengan maintenance_date
     * Insidental: jika start_time berbeda dengan maintenance_date
     */
    public function maintenance(Request $request, $assetId)
    {
        $request->validate([
            'start_time' => 'required|date',
            'end_time' => 'nullable|date|after:start_time',
            'notes' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            // Get Configuration Item with asset for dinas_id
            $configurationItem = ConfigurationItem::where('asset_id', $assetId)->firstOrFail();
            $asset = Asset::on('arise')->with('unitKerja')->findOrFail($assetId);
            $dinasId = $asset->unitKerja ? $asset->unitKerja->dinas_id : null;
            $user = Auth::user();

            // Auto-detect maintenance type
            // Periode: jika start_time tanggalnya sama dengan maintenance_date
            // Insidental: jika start_time tanggalnya berbeda dengan maintenance_date
            $startDate = \Carbon\Carbon::parse($request->start_time)->format('Y-m-d');
            $maintenanceDateStr = $configurationItem->maintenance_date ? $configurationItem->maintenance_date->format('Y-m-d') : null;

            $isPeriodicMaintenance = $maintenanceDateStr && $startDate === $maintenanceDateStr;
            $maintenanceType = $isPeriodicMaintenance ? 'periode' : 'insidental';

            // Create maintenance record dengan type otomatis
            $maintenance = $configurationItem->maintenances()->create([
                'start_time' => $request->start_time,
                'end_time' => $request->end_time,
                'notes' => $request->notes,
                'type_maintenance' => $maintenanceType,
            ]);

            $newCalendarEvent = null;

            // Jika tipe maintenance adalah 'periode', update jadwal maintenance berikutnya
            if ($isPeriodicMaintenance && $configurationItem->maintenance_period) {
                // Calculate next maintenance date based on maintenance_period
                $nextMaintenanceDate = match ($configurationItem->maintenance_period) {
                    'weekly' => now()->addWeeks(1),
                    'monthly' => now()->addMonths(1),
                    default => null,
                };

                if ($nextMaintenanceDate) {
                    // Cek conflict dengan schedule di change_calendar_events
                    $maintenanceDate = $this->findAvailableMaintenanceDate($nextMaintenanceDate, $dinasId, $configurationItem->id);

                    // Buat calendar event untuk maintenance ini
                    $newCalendarEvent = [
                        'ci_id' => $configurationItem->id,
                        'type' => 'maintenance',
                        'title' => 'Maintenance: ' . ($configurationItem->name ?: $configurationItem->hostname ?: 'CI #' . $configurationItem->id),
                        'description' => 'Scheduled maintenance for Configuration Item',
                        'jadwal_mulai' => $maintenanceDate->format('Y-m-d H:i:s'),
                        'jadwal_selesai' => $maintenanceDate->copy()->addHours(2)->format('Y-m-d H:i:s'), // Default 2 jam
                        'is_all_day' => false,
                        'dijadwalkan_oleh' => $user->name ?: $user->email,
                        'status' => 'scheduled',
                        'color' => '#ffc107', // Warning color untuk maintenance
                    ];

                    // Update configuration item dengan jadwal maintenance terbaru
                    $configurationItem->update([
                        'status' => 'active',
                        'maintenance_date' => $maintenanceDate->format('Y-m-d'),
                        'updated_by' => Auth::id(),
                    ]);
                }
            } else {
                // Jika tipe maintenance adalah 'insidental', hanya ubah status kembali ke active
                $configurationItem->update([
                    'status' => 'active',
                    'updated_by' => Auth::id(),
                ]);
            }

            // Insert ke change_calendar_events jika ada jadwal maintenance baru
            if ($newCalendarEvent) {
                ChangeCalendarEvent::create($newCalendarEvent);
            }

            DB::commit();

            $message = $isPeriodicMaintenance
                ? 'Maintenance periode berhasil dicatat. Tanggal maintenance berikutnya telah diperbarui.'
                : 'Maintenance insidental berhasil dicatat.';

            return redirect()->route('configuration-items.show', $assetId)
                ->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal mencatat maintenance: ' . $e->getMessage());
        }
    }

    /**
     * Start insidental maintenance (change status to maintenance)
     */
    public function startMaintenance($assetId)
    {
        try {
            DB::beginTransaction();

            // Get Configuration Item
            $configurationItem = ConfigurationItem::where('asset_id', $assetId)->firstOrFail();

            // Check if already in maintenance
            if ($configurationItem->status === ConfigurationItem::STATUS_MAINTENANCE) {
                return redirect()->back()
                    ->with('error', 'Configuration Item sudah dalam status maintenance.');
            }

            // Update status to maintenance
            $configurationItem->update([
                'status' => ConfigurationItem::STATUS_MAINTENANCE,
                'updated_by' => Auth::id(),
            ]);

            DB::commit();

            return redirect()->route('configuration-items.show', $assetId)
                ->with('success', 'Status CI berhasil diubah ke Maintenance. Silakan catat detail maintenance.');
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()
                ->with('error', 'Gagal memulai maintenance: ' . $e->getMessage());
        }
    }

    /**
     * End maintenance (change status back to active)
     */
    public function endMaintenance($assetId)
    {
        try {
            DB::beginTransaction();

            // Get Configuration Item
            $configurationItem = ConfigurationItem::where('asset_id', $assetId)->firstOrFail();

            // Check if in maintenance
            if ($configurationItem->status !== ConfigurationItem::STATUS_MAINTENANCE) {
                return redirect()->back()
                    ->with('error', 'Configuration Item tidak dalam status maintenance.');
            }

            // Update status back to active
            $configurationItem->update([
                'status' => ConfigurationItem::STATUS_ACTIVE,
                'updated_by' => Auth::id(),
            ]);

            DB::commit();

            return redirect()->route('configuration-items.show', $assetId)
                ->with('success', 'Maintenance selesai. Status CI berhasil diubah kembali ke Active.');
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()
                ->with('error', 'Gagal mengakhiri maintenance: ' . $e->getMessage());
        }
    }

    /**
     * Find available maintenance date to avoid conflicts
     */
    private function findAvailableMaintenanceDate($initialDate, $dinasId, $ciId)
    {
        $checkDate = $initialDate->copy();
        $maxAttempts = 30; // Max 30 hari ke depan
        $attempt = 0;

        while ($attempt < $maxAttempts) {
            // Cek conflict dengan RFC atau maintenance CI dari dinas yang sama
            $hasConflict = ChangeCalendarEvent::where(function ($query) use ($checkDate, $dinasId, $ciId) {
                $query->whereDate('jadwal_mulai', $checkDate->format('Y-m-d'))
                    ->orWhereDate('jadwal_selesai', $checkDate->format('Y-m-d'));
            })
                ->where(function ($query) use ($dinasId, $ciId) {
                    // Conflict dengan RFC (change_management_id tidak null)
                    $query->whereNotNull('change_management_id')
                        // Atau conflict dengan maintenance CI dari dinas yang sama (bukan CI yang sama)
                        ->orWhere(function ($subQuery) use ($dinasId, $ciId) {
                            $subQuery->whereNotNull('ci_id')
                                ->where('ci_id', '!=', $ciId)
                                ->where('type', 'maintenance')
                                ->whereHas('configurationItem', function ($ciQuery) use ($dinasId) {
                                    $ciQuery->where('dinas_id', $dinasId);
                                });
                        });
                })
                ->exists();

            if (!$hasConflict) {
                return $checkDate;
            }

            // Jika ada conflict, coba hari berikutnya
            $checkDate->addDay();
            $attempt++;
        }

        // Jika tidak ketemu dalam 30 hari, kembalikan tanggal asli
        return $initialDate;
    }
}
