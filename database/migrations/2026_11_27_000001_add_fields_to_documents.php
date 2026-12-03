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
        Schema::table('documents', function (Blueprint $table) {
            // New optional fields for Add Document page
            $table->string('type')->nullable()->after('title');
            $table->date('date')->nullable()->after('type');
            $table->string('category')->nullable()->after('content');
            $table->string('physical_location')->nullable()->after('rack');
            $table->string('revision')->nullable()->after('physical_location');
            $table->string('file_path')->nullable()->after('revision');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn([
                'type',
                'date',
                'category',
                'physical_location',
                'revision',
                'file_path',
            ]);
        });
    }
};
