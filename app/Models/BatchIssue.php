<?php

namespace App\Models;

use App\Enums\IssueType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BatchIssue extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['type' => IssueType::class];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }
}