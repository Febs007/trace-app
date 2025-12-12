<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetBarang;
use App\Models\AssetSdm;
use App\Models\UnitKerja;
use App\Models\Dinas;
use App\Models\Lokasi;
use App\Models\SubKategori;
use App\Models\Vendor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Exception;

class InventarisasiAsetController extends Controller
{
    /**
     * Display a listing of assets
     */
    public function index(Request $request): View
    {
        $query = Asset::with([
            'unitKerja',
            'assetBarang.vendor',
            'assetBarang.subKategori',
            'assetBarang.lokasi',
            // 'assetSdm'
        ]);

        $user = Auth::user();
        $userRole = $user->role->nama ?? null;

        // Role-based filtering
        // Diskominfo & Auditor: can see all assets from any dinas
        // Admin OPD, OPD Dinas, Verifikator: can only see assets from their dinas
        if (in_array($userRole, ['admin dinas', 'opd', 'verifikator']) && $user->dinas_id) {
            // Filter by unit_kerja that belongs to user's dinas
            $query->whereHas('unitKerja', function ($q) use ($user) {
                // Add dinas filtering if needed based on your unit_kerja structure
            });
        }

        // Exclude statuses not meant to be displayed in the list (e.g. pending disposal flows)
        $query->whereNotIn('status', ['pending', 'pending_disposal', 'ditolak']);

        // Only show items of type 'barang' in the listing
        $query->where('jenis', 'barang');

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('nama_asset', 'like', "%{$search}%")
                    ->orWhere('kode_bmd', 'like', "%{$search}%")
                    ->orWhere('nomor_seri', 'like', "%{$search}%");
            });
        }

        // Filter by kategori
        if ($request->filled('kategori')) {
            $query->where('kategori', $request->get('kategori'));
        }

        // Filter by jenis
        // if ($request->filled('jenis')) {
        //     $query->where('jenis', $request->get('jenis'));
        // }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->get('status'));
        }

        // Sorting functionality
        $sortField = $request->get('sort', 'created_at');
        $sortOrder = $request->get('order', 'desc');

        // Define allowed sort fields with their actual column names
        $allowedSorts = [
            'kode_bmd' => 'kode_bmd',
            'nama_asset' => 'nama_asset',
            'kategori' => 'kategori',
            'jenis' => 'jenis',
            'status' => 'status',
            'created_at' => 'created_at'
        ];

        // Validate sort field
        if (array_key_exists($sortField, $allowedSorts)) {
            $actualSortField = $allowedSorts[$sortField];
            $query->orderBy($actualSortField, $sortOrder);
        } else {
            $query->latest();
        }

        $assets = $query->paginate(10)->appends($request->except('page'));

        return view('inventarisasi-aset.index', compact('assets'));
    }

    /**
     * Display the specified asset
     */
    public function show(Asset $asset): View
    {
        $asset->load([
            'unitKerja',
            'assetBarang.vendor',
            'assetBarang.subKategori',
            'assetBarang.lokasi',
            'assetBarang.parent',
            'assetBarang.children',
            // 'assetSdm'
        ]);

        return view('inventarisasi-aset.show', compact('asset'));
    }

    /**
     * Show the form for editing the specified asset
     */
    public function edit(Asset $asset): View
    {
        $asset->load(['assetBarang']);

        $user = Auth::user();
        $userRole = $user->role->nama ?? null;

        // Get unit kerja based on role
        $unitKerjas = UnitKerja::all();

        $lokasi = Lokasi::all();
        $subKategoris = SubKategori::all();
        $vendors = Vendor::all();

        // Get users for penanggung jawab (exclude diskominfo and auditor roles)
        $users = User::whereHas('role', function ($query) {
            $query->whereNotIn('nama', ['diskominfo', 'auditor']);
        })->get();

        // Get parent assets (exclude current)
        $parentAssets = Asset::where('id', '!=', $asset->id)->get();

        return view('inventarisasi-aset.edit', compact(
            'asset',
            'unitKerjas',
            'lokasi',
            'subKategoris',
            'vendors',
            'users',
            'parentAssets',
            'userRole'
        ));
    }

    /**
     * Update the specified asset in storage
     */
    public function update(Request $request, Asset $asset): RedirectResponse
    {
        // dd($request->all());
        $request->validate([
            'nama_asset' => 'required|string|max:255',
            'kode_bmd' => 'nullable|string|max:255|unique:arise.assets,kode_bmd,' . $asset->id,
            'nomor_seri' => 'nullable|string|max:255',
            'kategori' => 'required|in:ti,non-ti',
            'penanggung_jawab' => 'nullable|string|max:255',

            // AssetBarang specific fields
            'sub_kategori_id' => 'nullable|exists:arise.sub_kategori,id',
            'vendor_id' => 'nullable|exists:arise.vendor,id',
            'lokasi_id' => 'nullable|exists:arise.lokasi,id',
            'nilai_perolehan' => 'nullable|string|min:0',
            'tanggal_perolehan' => 'nullable|date',
            'kondisi' => 'nullable|string|max:255',
            'keterangan' => 'nullable|string',
        ]);

        try {
            // Update main asset data
            $asset->update([
                'nama_asset' => $request->nama_asset,
                'kode_bmd' => $request->kode_bmd,
                'nomor_seri' => $request->nomor_seri,
                'kategori' => $request->kategori,
                'penanggung_jawab' => $request->penanggung_jawab,
            ]);

            // Update AssetBarang data if exists
            if ($asset->assetBarang) {
                $asset->assetBarang->update([
                    'sub_kategori_id' => $request->sub_kategori_id,
                    'vendor_id' => $request->vendor_id,
                    'lokasi_id' => $request->lokasi_id,
                    'nilai_perolehan' => $request->has('nilai_perolehan') ? (int) $request->nilai_perolehan : null,
                    'tanggal_perolehan' => $request->tanggal_perolehan,
                    'kondisi' => $request->kondisi,
                    'keterangan' => $request->keterangan,
                ]);
            }

            return redirect()
                ->route('inventarisasi-aset.show', $asset)
                ->with('success', 'Asset berhasil diperbarui.');
        } catch (Exception $e) {
            Log::error('Error updating asset: ' . $e->getMessage());
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui asset. Silakan coba lagi.');
        }
    }
}
