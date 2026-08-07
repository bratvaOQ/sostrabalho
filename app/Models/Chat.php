<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Chat extends Model
{
    protected $fillable = ['vacancy_id', 'sender_id', 'receiver_id', 'message', 'read'];

    public function vacancy()
    {
        return $this->belongsTo(Vacancy::class);
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }
}
