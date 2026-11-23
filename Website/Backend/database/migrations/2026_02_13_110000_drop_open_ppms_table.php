<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::dropIfExists('open_ppms');
    }

    public function down(): void
    {
        // Table was removed; rollback would require re-creating open_ppms (see original migration).
    }
};
