<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Money in that the owner writes down himself (the daily book): cash, transfers, WhatsApp sales. */
class Income extends Model
{
    /** Offered in the admin; any other category can be typed. */
    public const CATEGORIES = ['Nağd satış', 'Kartla köçürmə', 'WhatsApp sifarişi', 'Korporativ', 'Digər'];

    protected $fillable = ['received_on', 'category', 'amount', 'note', 'user_id'];

    protected function casts(): array
    {
        return ['received_on' => 'date', 'amount' => 'float'];
    }
}
