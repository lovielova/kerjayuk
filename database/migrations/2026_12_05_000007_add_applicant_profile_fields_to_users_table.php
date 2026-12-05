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
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('role');
            $table->string('kota')->nullable()->after('phone');
            $table->string('kampus')->nullable()->after('kota');
            $table->string('jurusan')->nullable()->after('kampus');
            $table->unsignedSmallInteger('tahun_lulus')->nullable()->after('jurusan');
            $table->text('bio')->nullable()->after('tahun_lulus');
            $table->string('portfolio_url')->nullable()->after('bio');
            $table->string('linkedin_url')->nullable()->after('portfolio_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone',
                'kota',
                'kampus',
                'jurusan',
                'tahun_lulus',
                'bio',
                'portfolio_url',
                'linkedin_url',
            ]);
        });
    }
};
