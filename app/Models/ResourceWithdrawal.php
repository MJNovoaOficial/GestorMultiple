<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ResourceWithdrawal extends Model
{
    protected $table = 'resource_withdrawals';

    public $timestamps = false;

    protected $fillable = [
        'withdrawn_by',
        'withdrawn_at',
        'assigned_by',
        'assigned_at',
        'status',
        'notes',
    ];

    protected $casts = [
        'withdrawn_at' => 'datetime',
        'assigned_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function withdrawer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'withdrawn_by');
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(ResourceMovement::class, 'withdrawal_id');
    }
}
