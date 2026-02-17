<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use App\Enums\FileDownloadStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

/**
 * @property string id
 * @property string job_id
 * @property string client_id
 * @property string file_path
 * @property string|FileDownloadStatus status
 * @property number file_size
 * 
 */
class FileDownloadJob extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'job_id',
        'client_id',
        'file_path',
        'status',
        'file_size',
        'downloaded_size',
        'stored_path',
        'chunks_total',
        'chunks_received',
        'error_message',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($job) {
            if (empty($job->job_id)) {
                $job->job_id = 'job-' . Str::random(12);
            }
        });
    }

    /**
     * Get the client that owns this download job.
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id', 'id');
    }

    /**
     * Mark job as processing.
     */
    public function markProcessing(int $fileSize, int $chunksTotal): void
    {
        $this->update([
            'status' => FileDownloadStatus::PROCESSING->name,
            'file_size' => $fileSize,
            'chunks_total' => $chunksTotal,
            'started_at' => now(),
        ]);
    }

    /**
     * Update chunk progress.
     */
    public function updateProgress(int $chunkSize): void
    {
        $this->increment('chunks_received');
        $this->increment('downloaded_size', $chunkSize);
    }

    /**
     * Mark job as completed.
     */
    public function markCompleted(string $storedPath): void
    {
        $this->update([
            'status' => FileDownloadStatus::COMPLETED->name,
            'stored_path' => $storedPath,
            'completed_at' => now(),
        ]);
    }

    /**
     * Mark job as failed.
     */
    public function markFailed(string $errorMessage): void
    {
        $this->update([
            'status' => FileDownloadStatus::FAILED->name,
            'error_message' => $errorMessage,
            'completed_at' => now(),
        ]);
    }

    /**
     * Mark job as cancelled.
     */
    public function markCancelled(string $reason = 'Cancelled by user'): void
    {
        $this->update([
            'status' => FileDownloadStatus::CANCELLED->name,
            'error_message' => $reason,
            'completed_at' => now(),
        ]);
    }

    /**
     * Get download progress percentage.
     */
    public function getProgressAttribute(): float
    {
        if (!$this->chunks_total || $this->chunks_total === 0) {
            return 0;
        }

        return round(($this->chunks_received / $this->chunks_total) * 100, 2);
    }

    /**
     * Check if job is pending.
     */
    public function isPending(): bool
    {
        return $this->status === FileDownloadStatus::PENDING->name;
    }

    /**
     * Check if job is processing.
     */
    public function isProcessing(): bool
    {
        return $this->status === FileDownloadStatus::PROCESSING->name;
    }

    /**
     * Check if job is completed.
     */
    public function isCompleted(): bool
    {
        return $this->status === FileDownloadStatus::COMPLETED->name;
    }

    /**
     * Check if job is failed.
     */
    public function isFailed(): bool
    {
        return $this->status === FileDownloadStatus::FAILED->name;
    }
}
