<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('body_snapshots')->where('origin', 'scale_ai')->update([
            'origin' => 'manual',
        ]);
    }

    public function down(): void
    {
        //
    }
};
