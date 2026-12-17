<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * P1-33 (INT-15, owner decision 17 Dec): a checklist is offered at one or more sites.
 * ppm_checklists.site_id stays as the checklist's first site; checklist_site lists all of them.
 * Each existing checklist with a site gets that site. Checklists with no site get none and stay
 * visible to the super admin only until a site is chosen for them.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('checklist_site', function (Blueprint $table) {
            $table->id();
            $table->foreignId('checklist_id')->constrained('ppm_checklists')->cascadeOnDelete();
            $table->foreignId('site_id')->constrained('sites')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['checklist_id', 'site_id']);
            $table->index('site_id');
        });

        $now = now();

        DB::table('ppm_checklists')
            ->whereNotNull('site_id')
            ->orderBy('id')
            ->select(['id', 'site_id'])
            ->chunk(500, function ($rows) use ($now) {
                DB::table('checklist_site')->insertOrIgnore($rows->map(fn ($row) => [
                    'checklist_id' => $row->id,
                    'site_id' => $row->site_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all());
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('checklist_site');
    }
};
