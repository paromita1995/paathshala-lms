<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceEvent extends Model
{
    const UPDATED_AT = null;

    const LINK_OPENED = 'link_opened';

    const JOINED = 'joined';

    const LEFT = 'left';

    protected $fillable = [
        'live_class_id', 'student_id', 'type', 'source', 'provider', 'provider_event_id', 'connection_id', 'occurred_at',
    ];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }
}
