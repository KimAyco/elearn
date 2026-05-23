<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentCourseStatusOverride extends Model
{
    protected $table = 'student_course_status_overrides';

    protected $fillable = [
        'school_id',
        'student_user_id',
        'subject_id',
        'status',
        'set_by_user_id',
    ];
}
