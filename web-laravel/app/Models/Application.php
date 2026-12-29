<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Application extends Model
{
    use HasFactory;

    protected $table = 'applications';

    protected $fillable = [
        'job_id',
        'candidate_id',
        'uploaded_by',
        'original_filename',
        'cv_file_path',
        'cv_language',
        'raw_text',
        'parsed_json',
        'skill_score',
        'semantic_score',
        'exp_score',
        'match_score',
        'ai_summary',
        'status',
        'review_status',
        'email_sent_at',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'parsed_json' => 'array',
        ];
    }

    public function job()
    {
        return $this->belongsTo(Job::class, 'job_id');
    }

    public function candidate()
    {
        return $this->belongsTo(Candidate::class, 'candidate_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
