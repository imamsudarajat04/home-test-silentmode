<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Enums\Table;
use App\Enums\FileDownloadStatus;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create(Table::FILE_DOWNLOAD_JOBS->value, function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('job_id')->unique();
            $table->foreignUuid('client_id')
                ->constrained(Table::CLIENTS->value)
                ->restrictOnUpdate()
                ->restrictOnDelete();
            $table->string('file_path', 500);
            $table->enum('status', [
                FileDownloadStatus::PENDING->name,
                FileDownloadStatus::PROCESSING->name,
                FileDownloadStatus::COMPLETED->name,
                FileDownloadStatus::FAILED->name,
                FileDownloadStatus::CANCELLED->name
            ])->default(FileDownloadStatus::PENDING->name);
            $table->unsignedBigInteger('file_size')->nullable();
            $table->unsignedBigInteger('downloaded_size')->default(0);
            $table->string('stored_path', 500)->nullable();
            $table->unsignedInteger('chunks_total')->nullable();
            $table->unsignedInteger('chunks_received')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index('job_id');
            $table->index('status');
            $table->index(['client_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists(Table::FILE_DOWNLOAD_JOBS->value);
    }
};
