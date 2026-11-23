<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sk', function (Blueprint $table) {
            $table->unsignedInteger('nomor_perubahan')->default(0)->after('jenis_sk');
        });
    }

    public function down(): void
    {
        Schema::table('sk', function (Blueprint $table) {
            $table->dropColumn('nomor_perubahan');
        });
    }
};
