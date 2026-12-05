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
        Schema::table('companies', function (Blueprint $table) {
            $table->string('industri')->nullable()->after('lokasi');
            $table->string('website')->nullable()->after('industri');
            $table->string('ukuran')->nullable()->after('website');
            $table->string('kontak')->nullable()->after('ukuran');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['industri', 'website', 'ukuran', 'kontak']);
        });
    }
};
