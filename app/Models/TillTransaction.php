<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TillTransaction extends Model
{
    protected $fillable = ['shift_id', 'user_id', 'type', 'amount', 'reason'];

    protected $casts = ['amount' => 'decimal:2'];

    public function shift()
    {
        return $this->belongsTo(ClerkBalancing::class, 'shift_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
