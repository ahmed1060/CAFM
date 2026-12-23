<?php

namespace Database\Seeders;

use App\Enums\MediaTypeEnum;
use App\Models\Asset;
use App\Models\AssetMedia;
use App\Models\User;

class AssetMediaSeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->ensureNotProduction();

        $pump = Asset::where('serial_number', 'PUMP-4101')->first();
        $elevator = Asset::where('serial_number', 'ELV-2202')->first();
        $extinguisher = Asset::where('serial_number', 'FIR-3305')->first();

        if (! $pump && ! $elevator && ! $extinguisher) {
            $this->command->warn('No assets found. Please run AssetSeeder first.');

            return;
        }

        $uploader = User::first();

        AssetMedia::create([
            'asset_id' => $pump?->id ?? $elevator?->id ?? $extinguisher?->id,
            'media_type' => MediaTypeEnum::IMAGE,
            'file_url' => 'https://example.com/assets/pump-4101.jpg',
            'file_name' => 'pump-4101.jpg',
            'file_size' => 384_120,
            'uploaded_by' => $uploader?->id,
            'uploaded_at' => now(),
        ]);

        AssetMedia::create([
            'asset_id' => $pump?->id ?? $elevator?->id ?? $extinguisher?->id,
            'media_type' => MediaTypeEnum::DOCUMENT,
            'file_url' => 'https://example.com/assets/pump-4101-maintenance.pdf',
            'file_name' => 'pump-4101-maintenance.pdf',
            'file_size' => 1_812_640,
            'uploaded_by' => $uploader?->id,
            'uploaded_at' => now(),
        ]);

        AssetMedia::create([
            'asset_id' => $elevator?->id ?? $pump?->id ?? $extinguisher?->id,
            'media_type' => MediaTypeEnum::IMAGE,
            'file_url' => 'https://example.com/assets/elv-2202-panel.jpg',
            'file_name' => 'elv-2202-panel.jpg',
            'file_size' => 512_480,
            'uploaded_by' => $uploader?->id,
            'uploaded_at' => now(),
        ]);

        AssetMedia::create([
            'asset_id' => $elevator?->id ?? $pump?->id ?? $extinguisher?->id,
            'media_type' => MediaTypeEnum::VIDEO,
            'file_url' => 'https://example.com/assets/elv-2202-test-run.mp4',
            'file_name' => 'elv-2202-test-run.mp4',
            'file_size' => 18_240_000,
            'uploaded_by' => $uploader?->id,
            'uploaded_at' => now(),
        ]);

        AssetMedia::create([
            'asset_id' => $extinguisher?->id ?? $pump?->id ?? $elevator?->id,
            'media_type' => MediaTypeEnum::DOCUMENT,
            'file_url' => 'https://example.com/assets/fir-3305-inspection.pdf',
            'file_name' => 'fir-3305-inspection.pdf',
            'file_size' => 420_512,
            'uploaded_by' => $uploader?->id,
            'uploaded_at' => now(),
        ]);

        $this->command->info('Sample asset media created successfully!');
    }
}
