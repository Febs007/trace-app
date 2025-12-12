<?php

namespace Database\Seeders;

// use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);

        $this->call(ChangeManagementSeeder::class);
        $this->call(RfcManagementSeeder::class);
        $this->call(RfcAdvancedStatusSeeder::class);
        $this->call(ConfigurationItemFromAriseSeeder::class);
        // $this->call(DinasSeeder::class);
        // $this->call(UnitKerjaSeeder::class);
        // $this->call(FaqBantuanSeeder::class);
        // $this->call(UserSeeder::class);
        // $this->call(SubKategoriSeeder::class);
        // $this->call(LokasiSeeder::class);
        // $this->call(VendorSeeder::class);
        // $this->call(AssetSeeder::class);
        // $this->call(AssetBarangSeeder::class);
        // $this->call(AssetSdmSeeder::class);
    }
}
