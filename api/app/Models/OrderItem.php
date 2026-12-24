<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['ticket_type_id', 'quantity', 'unit_price'];

    public function ticketType(): BelongsTo
    {
        return $this->belongsTo(TicketType::class);
    }
}
