<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Enums\ClientStatus;

/**
 * @property string id
 * @property string name
 * @property string location
 * @property string|ClientStatus status
 * @property datetime last_seen_at
 * @property array metadata
 */
class Client extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'id',
        'name',
        'location',
        'status',
        'last_seen_at',
        'metadata',
    ];

    protected $casts = [
        'last_seen_at' => 'datetime',
        'metadata' => 'array',
    ];

    /**
     * Get all download jobs for this client.
     */
    public function downloadJobs(): HasMany
    {
        return $this->hasMany(FileDownloadJob::class, 'client_id', 'id');
    }

    /**
     * Mark client as online.
     */
    public function markOnline(): void
    {
        $this->update([
            'status' => ClientStatus::ONLINE->name,
            'last_seen_at' => now(),
        ]);
    }

    /**
     * Mark client as offline.
     */
    public function markOffline(): void
    {
        $this->update([
            'status' => ClientStatus::OFFLINE->name,
            'last_seen_at' => now(),
        ]);
    }

    /**
     * Update last seen timestamp.
     */
    public function updateLastSeen(): void
    {
        $this->update([
            'last_seen_at' => now(),
        ]);
    }

    /**
     * Check if client is online.
     */
    public function isOnline(): bool
    {
        return $this->status === ClientStatus::ONLINE->name;
    }
}
