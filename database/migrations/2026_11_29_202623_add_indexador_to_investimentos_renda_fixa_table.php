<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('investimentos_renda_fixa', function (Blueprint $table) {
            $table->string('indexador')->default('prefixado');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('investimentos_renda_fixa', function (Blueprint $table) {
            $table->dropColumn('indexador');
        });
    }
};
