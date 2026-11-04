<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResourceAllocation extends Model
{
    protected $table = 'resource_allocations';

    public $timestamps = false;

    protected $fillable = [
        'resource_movement_id',
        'cost_center_id',
        'quantity',
        'assigned_by',
        'assigned_at',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'assigned_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function movement(): BelongsTo
    {
        return $this->belongsTo(
            ResourceMovement::class,
            'resource_movement_id'
        );
    }

    public function costCenter(): BelongsTo
    {
        return $this->belongsTo(CostCenter::class, 'cost_center_id');
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
