<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maklumat', function (Blueprint $table) {
            $table->string('pangkat_penjabat', 150)->nullable();
            $table->dateTime('disetujui_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('maklumat', function (Blueprint $table) {
            $table->dropColumn(['pangkat_penjabat', 'disetujui_pada']);
        });
    }
};
