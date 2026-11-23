<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedTinyInteger('type'); // CompanyTypeEnum numeric (1=CORPORATION, 2=LLC, etc.)
            $table->unsignedTinyInteger('industry')->nullable(); // CompanyIndustryEnum numeric (1=MANUFACTURING_LOGISTICS, 2=SUPPLY_CHAIN_WAREHOUSING, etc.)
            $table->text('headquarters')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();

            // Company Settings
            $table->boolean('enable_multi_site_management')->default(false);
            $table->boolean('require_sla_configuration')->default(false);
            $table->boolean('enable_procurement_integration')->default(false);

            // Company Limitations
            $table->integer('max_sites')->nullable();
            $table->integer('max_assets')->nullable();
            $table->integer('max_users')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
