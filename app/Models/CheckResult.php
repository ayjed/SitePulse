<?php

namespace App\Models;

use App\Enums\CheckResultStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Historical check execution record persisted for each completed monitor probe.
 *
 * @property int $id
 * @property int $monitor_id
 * @property CheckResultStatus $status
 * @property int|null $status_code
 * @property int|null $latency_ms
 * @property string|null $failure_reason
 * @property string|null $error_message
 * @property int $redirects_followed
 * @property bool $body_truncated
 * @property Carbon|null $checked_at
 */
#[Fillable([
    'monitor_id',
    'status',
    'status_code',
    'latency_ms',
    'failure_reason',
    'error_message',
    'redirects_followed',
    'body_truncated',
    'checked_at',
])]
class CheckResult extends Model
{
    public $timestamps = false;

    /**
     * Get the monitor that owns this check result.
     *
     * @return BelongsTo<Monitor, $this>
     */
    public function monitor(): BelongsTo
    {
        return $this->belongsTo(Monitor::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'monitor_id' => 'integer',
            'status' => CheckResultStatus::class,
            'status_code' => 'integer',
            'latency_ms' => 'integer',
            'redirects_followed' => 'integer',
            'body_truncated' => 'boolean',
            'checked_at' => 'datetime',
        ];
    }
}
