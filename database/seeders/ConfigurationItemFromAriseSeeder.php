<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\AssetBarang;
use App\Models\Asset;
use App\Models\ConfigurationItem;
use Illuminate\Support\Facades\DB;

class ConfigurationItemFromAriseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Build source query from Arise
        $query = AssetBarang::on('arise')
            ->select(['asset_barang.*', 'a.nama_asset as nama_asset'])
            ->from('asset_barang')
            ->leftJoin('assets as a', 'asset_barang.asset_id', '=', 'a.id')
            ->where('a.status', 'aktif')
            ->where('a.kategori', 'ti');

        // Fetch candidates (take a reasonable window, we'll insert up to 20)
        $rows = $query->orderBy('asset_barang.id', 'desc')->limit(200)->get();

        $inserted = 0;

        DB::beginTransaction();
        try {
            foreach ($rows as $row) {
                // Skip if no asset_id or already exists in CI table
                if (empty($row->asset_id)) {
                    continue;
                }

                if (ConfigurationItem::where('asset_id', $row->asset_id)->exists()) {
                    continue;
                }

                // Load Arise asset to derive dinas_id when available
                $asset = Asset::on('arise')->with('unitKerja')->find($row->asset_id);
                $dinasId = ($asset && $asset->unitKerja) ? $asset->unitKerja->dinas_id : null;

                // Random OS type
                $osOptions = ['windows', 'linux', 'other'];
                $osType = $osOptions[array_rand($osOptions)];

                // Create CI
                ConfigurationItem::create([
                    'asset_id' => $row->asset_id,
                    'dinas_id' => $dinasId,
                    'status' => ConfigurationItem::STATUS_ACTIVE,
                    'name' => $row->nama_asset,
                    'hostname' => $row->nama_asset,
                    'os_type' => $osType,
                    'created_by' => 1,
                    'updated_by' => 1,
                ]);

                $inserted++;
                if ($inserted >= 20) {
                    break;
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
