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
            $table->string('uuid', 36)->nullable(false)->change();

            $table->string('status', 30)->default('pending')->change();

            $table->string('document_type', 50)->default('invoice')->after('user_id');

            $table->string('processing_type', 50)->default('extraction')->after('document_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn([
                'document_type',
                'processing_type',
            ]);

            $table->string('status', 255)->default('pending')->change();

            $table->string('uuid', 36)->nullable()->change();
        });
    }
};
