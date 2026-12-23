<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Candidate extends Model
{
    use HasFactory;

    protected $table = 'candidates';

    protected $fillable = [
        'full_name',
        'email',
        'phone',
    ];

    public function applications()
    {
        return $this->hasMany(Application::class, 'candidate_id');
    }
}
