<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Expired = 'expired';
    // Money arrived after the hold expired and the tickets were already gone.
    case RefundNeeded = 'refund_needed';
}
