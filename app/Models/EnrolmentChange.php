<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnrolmentChange extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'enrolment_id', 'type', 'from_batch_id', 'to_batch_id', 'from_status', 'to_status', 'reason', 'changed_by',
    ];

    public function fromBatch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'from_batch_id');
    }

    public function toBatch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'to_batch_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
