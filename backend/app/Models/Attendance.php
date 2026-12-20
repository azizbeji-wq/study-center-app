<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCenter;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use HasFactory, BelongsToCenter;
    protected $fillable = [
        'center_id',
        'student_id',
        'teacher_id',
        'group_name',
        'subject_name',
        'session_date',
        'status', // 'present', 'absent', 'excused', 'late'
        'notes'
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }
}
