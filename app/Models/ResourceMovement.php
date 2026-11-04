<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ResourceMovement extends Model
{
    protected $table = 'resource_movements';

    public $timestamps = false;

    protected $fillable = [
        'resource_id',
        'user_id',
        'type',
        'quantity',
        'old_quantity',
        'new_quantity',
        'withdrawal_id',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'old_quantity' => 'integer',
        'new_quantity' => 'integer',
        'created_at' => 'datetime',
    ];

    public function resource(): BelongsTo
    {
        return $this->belongsTo(Resource::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function withdrawal(): BelongsTo
    {
        return $this->belongsTo(
            ResourceWithdrawal::class,
            'withdrawal_id'
        );
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(
            ResourceAllocation::class,
            'resource_movement_id'
        );
    }
}
