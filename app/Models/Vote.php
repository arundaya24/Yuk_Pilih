<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vote extends Model
{
    protected $fillable = [
        'user_id',
        'poll_id',
        'choice_id',
        'division_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function poll()
    {
        return $this->belongsTo(Poll::class);
    }

    public function choice()
    {
        return $this->belongsTo(Choice::class);
    }

    public function division()
    {
        return $this->belongsTo(Division::class);
    }
}
