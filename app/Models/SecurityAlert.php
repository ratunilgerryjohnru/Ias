<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SecurityAlert extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'email', 'type', 'message', 'ip_address', 'resolved',
    ];

    protected function casts(): array
    {
        return ['resolved' => 'boolean'];
    }
}
