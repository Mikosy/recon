<?php

namespace App\Models;

use App\Enums\BatchStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Batch extends Model
{
    protected $guarded = [];

    protected $hidden = ['stored_path'];

    protected function casts(): array
    {
        return [
            'status'        => BatchStatus::class,
            'start_date'    => 'date:Y-m-d',
            'end_date'      => 'date:Y-m-d',
            'system_totals' => 'array', // the totals sent by the settlement engine
            'file_totals'   => 'array', // the totals of the uploaded file
            'differences'   => 'array',
            'verified_at'   => 'datetime',
            'received_at'   => 'datetime',
            'reviewed_at'   => 'datetime',
        ];
    }

    // URLs use the batch number, e.g. /batches/10
    public function getRouteKeyName(): string
    {
        return 'batch_no';
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(BatchEvent::class);
    }

    public function isReviewed(): bool
    {
        return $this->reviewed_at !== null;
    }

    /** How many of the totals did not match. */
    public function failedChecks(): int
    {
        return collect($this->differences ?? [])->where('ok', false)->count();
    }
}