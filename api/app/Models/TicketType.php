<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketType extends Model
{
    protected $fillable = ['name', 'price', 'quantity', 'max_per_order'];

    protected $attributes = ['reserved' => 0, 'max_per_order' => 4];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function available(): int
    {
        return max(0, $this->quantity - $this->reserved);
    }
}
