<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $fillable = [
        'expense_date', 'category', 'description', 'amount',
        'payment_method', 'paid_from_till', 'shift_id', 'user_id',
    ];

    protected $casts = [
        'expense_date'   => 'date',
        'amount'         => 'decimal:2',
        'paid_from_till' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function shift()
    {
        return $this->belongsTo(ClerkBalancing::class, 'shift_id');
    }
}
