<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('undian_category_modes', function (Blueprint $table) {
            $table->string('kategori')->primary();
            $table->string('mode', 16);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('undian_category_modes');
    }
};
