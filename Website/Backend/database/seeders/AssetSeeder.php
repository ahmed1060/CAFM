<?php

namespace Database\Seeders;

use App\Enums\AssetStatusEnum;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Site;

class AssetSeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->ensureNotProduction();

        $site = Site::first();

        if (! $site) {
            $this->command->warn('No site found. Please run SiteSeeder first.');

            return;
        }

        $boosterPumps = AssetCategory::where('name->en', 'Booster Pumps')
            ->first();
        $passengerElevators = AssetCategory::where('name->en', 'Passenger Elevators')
            ->first();
        $co2Extinguishers = AssetCategory::where('name->en', 'CO2 Extinguishers')
            ->first();

        $fallbackCategory = AssetCategory::whereNotNull('parent_id')
            ->doesntHave('children')
            ->first();

        $boosterPumps ??= $fallbackCategory;
        $passengerElevators ??= $fallbackCategory;
        $co2Extinguishers ??= $fallbackCategory;

        if (! $fallbackCategory) {
            $this->command->warn('No asset categories found. Please run AssetCategorySeeder first.');

            return;
        }

        Asset::create([
            'serial_number' => 'PUMP-4101',
            'name' => [
                'en' => 'Booster Pump A',
                'ar' => 'مضخة تعزيز A',
            ],
            'category_id' => $boosterPumps->id,
            'manufacturer' => 'Grundfos',
            'model' => 'CR 10-4',
            'site_id' => $site->id,
            'location_details' => 'Basement pump room - line 1',
            'qr_code_url' => 'https://example.com/qr/pump-4101',
            'installation_date' => '2024-03-18',
            'warranty_expiry' => '2026-03-18',
            'last_maintenance_date' => '2026-01-05',
            'next_maintenance_date' => '2026-04-05',
            'specifications' => [
                'capacity_m3_h' => 18,
                'head_m' => 55,
                'motor_kw' => 3.0,
            ],
            'status' => AssetStatusEnum::OPERATIONAL,
        ]);

        Asset::create([
            'serial_number' => 'ELV-2202',
            'name' => [
                'en' => 'Passenger Elevator 2',
                'ar' => 'مصعد ركاب 2',
            ],
            'category_id' => $passengerElevators->id,
            'manufacturer' => 'KONE',
            'model' => 'MonoSpace 700',
            'site_id' => $site->id,
            'location_details' => 'Tower B - core lobby',
            'qr_code_url' => 'https://example.com/qr/elv-2202',
            'installation_date' => '2023-09-02',
            'warranty_expiry' => '2028-09-02',
            'last_maintenance_date' => '2026-01-28',
            'next_maintenance_date' => '2026-02-28',
            'specifications' => [
                'capacity_kg' => 1000,
                'speed_m_s' => 1.75,
                'stops' => 12,
            ],
            'status' => AssetStatusEnum::OPERATIONAL,
        ]);

        Asset::create([
            'serial_number' => 'FIR-3305',
            'name' => [
                'en' => 'CO2 Extinguisher - Lobby',
                'ar' => 'طفاية ثاني أكسيد الكربون - اللوبي',
            ],
            'category_id' => $co2Extinguishers->id,
            'manufacturer' => 'Kidde',
            'model' => 'Pro 10',
            'site_id' => $site->id,
            'location_details' => 'Main lobby - near exit A',
            'qr_code_url' => 'https://example.com/qr/fir-3305',
            'installation_date' => '2025-02-10',
            'warranty_expiry' => '2027-02-10',
            'last_maintenance_date' => '2026-01-12',
            'next_maintenance_date' => '2026-07-12',
            'specifications' => [
                'capacity_kg' => 4.5,
                'rating' => '34B',
            ],
            'status' => AssetStatusEnum::OPERATIONAL,
        ]);

        $this->command->info('Sample assets created successfully!');
    }
}
