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
            'start_date'    => 'date',
            'end_date'      => 'date',
            'file_totals'   => 'array',
            'system_totals' => 'array',
            'differences'   => 'array',
            'verified_at'   => 'datetime',
        ];
    }

    // URLs use the batch number, e.g. /batches/RCN-20261209-K3F9A
    public function getRouteKeyName(): string
    {
        return 'batch_no';
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(BatchIssue::class);
    }
}