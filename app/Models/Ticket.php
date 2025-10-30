<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'code',
        'title',
        'description',
        'status',
        'prority',
        'complated_at'
    ];

    // ✅ hanya load user, jangan load hasMany
    protected $with = ['user'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function ticketReplies()
    {
        return $this->hasMany(TicketReply::class, 'ticket_id'); // pastikan foreign key-nya benar
    }
}
