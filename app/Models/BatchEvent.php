<?php

namespace App\Models;

use App\Enums\BatchEventType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BatchEvent extends Model
{
    // Only created_at: an event never changes
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => BatchEventType::class,
            'data' => 'array',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The sentence shown in the activity log. */
    public function describe(): string
    {
        $d = $this->data ?? [];

        return match ($this->type) {
            BatchEventType::Received => 'Received from the settlement engine. Batch created.',
            BatchEventType::Updated  => $this->describeUpdate($d),
            BatchEventType::Uploaded => $this->describeUpload($d),
            BatchEventType::Reviewed => 'Marked as reviewed: ' . ($d['note'] ?? ''),
            BatchEventType::Reopened => 'Review removed. The batch is open again.',
        };
    }

    private function describeUpdate(array $d): string
    {
        $text    = 'Sent again by the settlement engine (revision ' . ($d['revision'] ?? '?') . ').';
        $changes = $d['changes'] ?? [];

        if (! $changes) {
            return $text . ' Nothing changed.';
        }

        $parts = array_map(
            fn ($c) => $c['label'] . ': ' . $this->value($c['key'], $c['from']) . ' → ' . $this->value($c['key'], $c['to']),
            $changes
        );
        $text .= ' Changed: ' . implode('; ', $parts) . '.';

        if (! empty($d['status'])) {
            $text .= ' Re-checked against the uploaded file: ' . ucfirst($d['status']) . '.';
        }
        if (! empty($d['review_cleared'])) {
            $text .= ' The earlier review was removed.';
        }

        return $text;
    }

    private function describeUpload(array $d): string
    {
        $text = 'Uploaded ' . ($d['filename'] ?? 'a file') . ': ' . ucfirst($d['status'] ?? '') . '.';

        if (! empty($d['differing'])) {
            $parts = array_map(
                fn ($x) => $x['label'] . ' ' . $this->signed($x['key'], $x['difference']),
                $d['differing']
            );
            $text .= ' Differs: ' . implode(', ', $parts) . '.';
        }
        if (! empty($d['review_cleared'])) {
            $text .= ' The earlier review was removed.';
        }

        return $text;
    }

    private function value(string $key, mixed $v): string
    {
        if ($key === 'period' || ! is_numeric($v)) {
            return (string) $v;
        }

        return config("recon.fields.{$key}.type") === 'count' ? number_format($v) : number_format($v, 2);
    }

    private function signed(string $key, mixed $v): string
    {
        return ($v > 0 ? '+' : '') . $this->value($key, $v);
    }
}