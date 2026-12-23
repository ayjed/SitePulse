<?php

namespace App\Models;

use App\Enums\IncidentNotificationType;
use App\Enums\NotificationDeliveryStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Durable notification outbox and delivery audit record for monitor outages, recoveries, and TLS warnings.
 *
 * @property int $id
 * @property int $monitor_id
 * @property int|null $incident_id
 * @property IncidentNotificationType $type
 * @property NotificationDeliveryStatus $delivery_status
 * @property int $attempts
 * @property Carbon|null $claimed_at
 * @property int $claim_version
 * @property Carbon|null $next_attempt_at
 * @property Carbon|null $sent_at
 * @property bool|null $is_success
 * @property int|null $duration_seconds
 * @property Carbon|null $tls_expires_at
 */
class IncidentNotification extends Model
{
    /**
     * @var array<int, string>
     */
    protected $guarded = ['id'];

    /**
     * Get the monitor associated with this alert notification.
     *
     * @return BelongsTo<Monitor, $this>
     */
    public function monitor(): BelongsTo
    {
        return $this->belongsTo(Monitor::class);
    }

    /**
     * Get the outage incident associated with down/recovery notifications, if any.
     *
     * @return BelongsTo<Incident, $this>
     */
    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'monitor_id' => 'integer',
            'incident_id' => 'integer',
            'type' => IncidentNotificationType::class,
            'delivery_status' => NotificationDeliveryStatus::class,
            'attempts' => 'integer',
            'claimed_at' => 'datetime',
            'claim_version' => 'integer',
            'next_attempt_at' => 'datetime',
            'sent_at' => 'datetime',
            'is_success' => 'boolean',
            'duration_seconds' => 'integer',
            'tls_expires_at' => 'datetime',
        ];
    }
}
