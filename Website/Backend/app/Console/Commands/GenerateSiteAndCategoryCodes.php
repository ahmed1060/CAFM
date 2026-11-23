<?php

namespace App\Console\Commands;

use App\Models\AssetCategory;
use App\Models\Site;
use Illuminate\Console\Command;

class GenerateSiteAndCategoryCodes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tameer:generate-site-and-category-codes';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate unique 4-5 letter codes for sites and asset categories based on English name';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Generating/updating site_code for all sites...');

        $sites = Site::all();
        $updatedSites = 0;
        foreach ($sites as $site) {
            $name = $site->name;

            if (is_array($name)) {
                $englishName = $name['en'] ?? reset($name) ?? '';
            } else {
                $englishName = (string) $name;
            }

            // Keep only letters and take up to 5 characters
            $lettersOnly = preg_replace('/[^A-Za-z]/', '', $englishName) ?? '';
            $baseCode = strtoupper(substr($lettersOnly, 0, 5));

            // Ensure we have a base code of at least 4 characters, pad if needed
            if (strlen($baseCode) < 4) {
                $baseCode = str_pad($baseCode, 4, 'X');
            }

            // Check for uniqueness and append suffix if duplicate exists
            $siteCode = $baseCode;
            $counter = 1;
            while (Site::where('id', '!=', $site->id)->where('site_code', $siteCode)->exists()) {
                // Append counter to ensure uniqueness (e.g., SITE1, SITE2)
                $suffix = (string) $counter;
                $siteCode = substr($baseCode, 0, 5 - strlen($suffix)) . $suffix;
                $counter++;
            }

            $site->site_code = $siteCode;
            $site->save();
            $updatedSites++;
        }

        $this->info("Updated {$updatedSites} sites.");

        $this->info('Generating/updating code for all asset categories...');

        $categories = AssetCategory::all();
        $updatedCategories = 0;
        foreach ($categories as $category) {
            $name = $category->name;

            if (is_array($name)) {
                $englishName = $name['en'] ?? reset($name) ?? '';
            } else {
                $englishName = (string) $name;
            }

            // Keep only letters and take up to 5 characters
            $lettersOnly = preg_replace('/[^A-Za-z]/', '', $englishName) ?? '';
            $baseCode = strtoupper(substr($lettersOnly, 0, 5));

            // Ensure we have a base code of at least 4 characters, pad if needed
            if (strlen($baseCode) < 4) {
                $baseCode = str_pad($baseCode, 4, 'X');
            }

            // Check for uniqueness and append suffix if duplicate exists
            $code = $baseCode;
            $counter = 1;
            while (AssetCategory::where('id', '!=', $category->id)->where('code', $code)->exists()) {
                // Append counter to ensure uniqueness (e.g., ELEC1, ELEC2)
                $suffix = (string) $counter;
                $code = substr($baseCode, 0, 5 - strlen($suffix)) . $suffix;
                $counter++;
            }

            $category->code = $code;
            $category->save();
            $updatedCategories++;
        }

        $this->info("Updated {$updatedCategories} asset categories.");

        $this->info('Done.');

        return self::SUCCESS;
    }
}
