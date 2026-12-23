<?php

namespace App\Models;

use App\Enums\LiveClassStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiveClassTransition extends Model
{
    const UPDATED_AT = null;

    protected $fillable = ['live_class_id', 'from_status', 'to_status', 'reason', 'changed_by', 'created_at'];

    protected function casts(): array
    {
        return ['from_status' => LiveClassStatus::class, 'to_status' => LiveClassStatus::class];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
