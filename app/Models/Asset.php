<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asset extends Model
{
    use HasFactory;

    protected $fillable = [
        'asset_tag',
        'item',
        'make',
        'asset_type',
        'name',
        'manufacturer',
        'model',
        'processor',
        'ram',
        'rom',
        'release_year',
        'serial_number',
        'department_id',
        'assigned_user_id',
        'user_with_designation',
        'location',
        'ip_address',
        'mac_address',
        'status',
        'purchase_date',
        'warranty_expiry',
        'repair_history',
        'repair_date',
        'remarks',
        'description',
        'notes',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'warranty_expiry' => 'date',
        'repair_date' => 'date',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'asset_id');
    }
}
