<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'user_prompt',
        'ai_response',
        'model',
        'tokens_used',
        'raw_response',
        'file_path',
        'status',
    ];

    protected $casts = [
        'raw_response' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(\App\Models\Api::class, 'user_id'); // link to API users table
    }
}
