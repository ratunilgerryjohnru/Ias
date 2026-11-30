<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Registration extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id', 'full_name', 'email', 'phone', 'address', 'status', 'reference',
    ];

    protected function casts(): array
    {
        return [
            'phone' => 'encrypted',
            'address' => 'encrypted',
        ];
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }
}
