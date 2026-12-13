<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model
{
    protected $fillable = [
        'session_id',
        'name',
        'message',
        'is_staff',
        'is_read',
    ];

    protected function casts(): array
    {
        return [
            'is_staff' => 'boolean',
            'is_read' => 'boolean',
        ];
    }
}
