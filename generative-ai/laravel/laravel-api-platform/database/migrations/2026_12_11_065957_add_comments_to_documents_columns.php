
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->string('document_type', 50)
                ->nullable(false)
                ->default('invoice')
                ->comment('Allowed values: invoice, contract, form, general')
                ->change();

            $table->string('processing_type', 50)
                ->nullable(false)
                ->default('extraction')
                ->comment('Allowed values: extraction, summarization, classification, question_answering')
                ->change();

            $table->string('status', 30)
                ->nullable(false)
                ->default('pending')
                ->comment('Allowed values: pending, processing, completed, failed')
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->string('document_type', 50)
                ->nullable(false)
                ->default('invoice')
                ->comment('')
                ->change();

            $table->string('processing_type', 50)
                ->nullable(false)
                ->default('extraction')
                ->comment('')
                ->change();

            $table->string('status', 30)
                ->nullable(false)
                ->default('pending')
                ->comment('')
                ->change();
        });
    }
};
