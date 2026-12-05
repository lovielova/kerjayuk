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
            $table->string('nib', 20)->nullable()->unique()->after('nama');
            $table->text('alamat')->nullable()->after('lokasi');
            $table->string('linkedin_url')->nullable()->after('website');
            $table->string('pic_nama')->nullable()->after('kontak');
            $table->string('pic_jabatan')->nullable()->after('pic_nama');
            $table->string('pic_phone', 40)->nullable()->after('pic_jabatan');
            $table->text('admin_internal_notes')->nullable()->after('rejection_reason');
            $table->enum('verification_status', ['pending', 'verified', 'rejected', 'revision'])
                ->default('pending')
                ->change();
        });

        Schema::create('company_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('original_name');
            $table->string('path');
            $table->unsignedBigInteger('size');
            $table->string('mime_type', 100);
            $table->timestamp('uploaded_at');
            $table->timestamps();
        });

        Schema::create('company_verification_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_verification_events');
        Schema::dropIfExists('company_documents');

        Schema::table('companies', function (Blueprint $table) {
            $table->dropUnique(['nib']);
            $table->dropColumn([
                'nib',
                'alamat',
                'linkedin_url',
                'pic_nama',
                'pic_jabatan',
                'pic_phone',
                'admin_internal_notes',
            ]);
            $table->enum('verification_status', ['pending', 'verified', 'rejected'])
                ->default('pending')
                ->change();
        });
    }
};
