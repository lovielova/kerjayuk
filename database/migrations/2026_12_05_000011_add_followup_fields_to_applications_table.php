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
        Schema::table('applications', function (Blueprint $table) {
            $table->string('followup_type')->nullable()->after('pesan');
            $table->dateTime('followup_at')->nullable()->after('followup_type');
            $table->string('followup_location')->nullable()->after('followup_at');
            $table->string('followup_pic')->nullable()->after('followup_location');
            $table->text('followup_notes')->nullable()->after('followup_pic');
            $table->string('followup_response')->nullable()->after('followup_notes');
            $table->dateTime('followup_responded_at')->nullable()->after('followup_response');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn([
                'followup_type',
                'followup_at',
                'followup_location',
                'followup_pic',
                'followup_notes',
                'followup_response',
                'followup_responded_at',
            ]);
        });
    }
};
