<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Backfill site_memberships from users.current_site_id
        DB::table('users')
            ->whereNotNull('current_site_id')
            ->orderBy('id')
            ->chunkById(500, function ($users) {
                foreach ($users as $user) {
                    $userId = $user->id;
                    $siteId = $user->current_site_id;

                    // Clear existing primary flags for this user
                    DB::table('site_memberships')
                        ->where('user_id', $userId)
                        ->update(['is_primary' => false]);

                    $membership = DB::table('site_memberships')
                        ->where('user_id', $userId)
                        ->where('site_id', $siteId)
                        ->first();

                    $joinedAt = $membership->joined_at
                        ?? $membership->created_at
                        ?? $user->created_at
                        ?? now();

                    if ($membership) {
                        DB::table('site_memberships')
                            ->where('id', $membership->id)
                            ->update([
                                'is_primary' => true,
                                'joined_at' => $joinedAt,
                            ]);
                    } else {
                        DB::table('site_memberships')->insert([
                            'user_id' => $userId,
                            'site_id' => $siteId,
                            'is_primary' => true,
                            'joined_at' => $joinedAt,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op: we do not remove migrated data on rollback.
    }
};
