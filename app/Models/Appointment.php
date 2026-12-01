<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['title', 'description', 'start_date_time', 'end_date_time', 'is_highlighted'])]
class Appointment extends Model
{
    /** @use HasFactory<\Database\Factories\AppointmentFactory> */
    use HasFactory;
    
    protected function casts(): array
    {
        return [
            'start_date_time' => 'datetime',
            'end_date_time' => 'datetime',
            'is_highlighted' => 'boolean',
        ];
    }

    public function calendar()
    {
        return $this->belongsTo(Calendar::class);
    }

    public function members()
    {
        return $this->belongsToMany(Member::class);
    }

}
