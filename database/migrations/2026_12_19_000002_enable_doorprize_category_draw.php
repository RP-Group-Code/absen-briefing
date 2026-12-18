<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // The previous admin form saved the single-draw default for every listed category.
        DB::table('undian_category_modes')
            ->whereIn('kategori', ['doorprize', 'door prize'])
            ->where('mode', 'single')
            ->update(['mode' => 'category']);
    }

    public function down(): void
    {
        // Do not overwrite later admin choices or pre-existing category draws.
    }
};
