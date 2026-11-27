<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Job extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'number',
        'customer_id',
        'technician_id',
        'asset_id',
        'tipo',
        'prioridade',
        'status',
        'description',
        'notes',
        'valor',
        'scheduled_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'valor'        => 'decimal:2',
            'scheduled_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(Technician::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(JobItem::class);
    }

    /**
     * Recalculate valor from items (parts + labor) and persist.
     */
    public function recalculateValor(): void
    {
        $total = $this->items()->get()->sum(
            fn (JobItem $item) => (float) $item->quantity * (float) $item->unit_price
        );

        $this->valor = $total;
        $this->saveQuietly();
    }
}
