<?php

namespace Tests\Feature;

use App\Models\LmsAttendanceEntry;
use App\Models\LmsAttendanceSession;
use App\Models\LmsClassroomMeeting;
use App\Models\Role;
use App\Models\School;
use App\Models\User;
use App\Models\UserRole;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TeacherAttendanceFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_open_attendance_capped_by_schedule_end(): void
    {
        $ctx = $this->seedAttendanceFixture();
        $this->actingAsTenant($ctx['teacher_id'], $ctx['school_id']);

        $response = $this->post("/tenant/lms/classes/{$ctx['class_group_id']}/{$ctx['subject_id']}/attendance/open", [
            'duration_minutes' => 40,
        ]);

        $response->assertRedirect();
        $session = LmsAttendanceSession::query()->first();
        $this->assertNotNull($session);
        $this->assertSame('open', $session->status);
        $this->assertTrue($session->effective_close_at->lessThanOrEqualTo($ctx['meeting']->scheduled_end));
    }

    public function test_student_can_mark_only_once_when_attendance_is_open(): void
    {
        $ctx = $this->seedAttendanceFixture();

        $this->actingAsTenant($ctx['teacher_id'], $ctx['school_id']);
        $this->post("/tenant/lms/classes/{$ctx['class_group_id']}/{$ctx['subject_id']}/attendance/open", [
            'duration_minutes' => 20,
        ])->assertRedirect();

        $this->actingAsTenant($ctx['student_id'], $ctx['school_id']);
        $markPath = "/tenant/classes/{$ctx['class_group_id']}/{$ctx['subject_id']}/attendance/mark";
        $this->post($markPath)->assertRedirect();
        $this->post($markPath)->assertRedirect();

        $this->assertSame(1, LmsAttendanceEntry::query()->count());
    }

    public function test_manual_close_blocks_further_student_marking(): void
    {
        $ctx = $this->seedAttendanceFixture();

        $this->actingAsTenant($ctx['teacher_id'], $ctx['school_id']);
        $this->post("/tenant/lms/classes/{$ctx['class_group_id']}/{$ctx['subject_id']}/attendance/open", [
            'duration_minutes' => 10,
        ])->assertRedirect();
        $this->post("/tenant/lms/classes/{$ctx['class_group_id']}/{$ctx['subject_id']}/attendance/close")->assertRedirect();

        $this->actingAsTenant($ctx['student_id'], $ctx['school_id']);
        $this->post("/tenant/classes/{$ctx['class_group_id']}/{$ctx['subject_id']}/attendance/mark")
            ->assertRedirect();

        $this->assertSame(0, LmsAttendanceEntry::query()->count());
    }

    public function test_student_cannot_open_attendance_due_to_permission(): void
    {
        $ctx = $this->seedAttendanceFixture();
        $this->actingAsTenant($ctx['student_id'], $ctx['school_id']);

        $this->postJson("/tenant/lms/classes/{$ctx['class_group_id']}/{$ctx['subject_id']}/attendance/open", [
            'duration_minutes' => 10,
        ])->assertStatus(403);
    }

    private function actingAsTenant(int $userId, int $schoolId): void
    {
        $this->withSession([
            'user_id' => $userId,
            'active_school_id' => $schoolId,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function seedAttendanceFixture(): array
    {
        $this->seed(RbacSeeder::class);

        $school = School::query()->create([
            'school_code' => 'ATT-U',
            'name' => 'Attendance University',
            'short_description' => 'Attendance tests',
            'status' => 'active',
            'subscription_state' => 'active',
        ]);

        $teacher = User::query()->create([
            'full_name' => 'Teacher User',
            'email' => 'teacher.attendance@example.com',
            'password_hash' => Hash::make('secret123'),
            'status' => 'active',
        ]);
        $student = User::query()->create([
            'full_name' => 'Student User',
            'email' => 'student.attendance@example.com',
            'password_hash' => Hash::make('secret123'),
            'status' => 'active',
        ]);

        $teacherRoleId = (int) Role::query()->where('code', 'teacher')->value('id');
        $studentRoleId = (int) Role::query()->where('code', 'student')->value('id');
        UserRole::query()->create([
            'user_id' => $teacher->id,
            'school_id' => $school->id,
            'role_id' => $teacherRoleId,
            'is_active' => true,
            'assigned_at' => now(),
        ]);
        UserRole::query()->create([
            'user_id' => $student->id,
            'school_id' => $school->id,
            'role_id' => $studentRoleId,
            'is_active' => true,
            'assigned_at' => now(),
        ]);

        $academicYearId = DB::table('academic_years')->insertGetId([
            'school_id' => $school->id,
            'name' => '2026-2027',
            'start_date' => now()->subMonths(2)->toDateString(),
            'end_date' => now()->addMonths(6)->toDateString(),
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $semesterId = DB::table('semesters')->insertGetId([
            'school_id' => $school->id,
            'academic_year_id' => $academicYearId,
            'term_code' => '1ST',
            'name' => '1st Semester',
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonths(4)->toDateString(),
            'status' => 'in_progress',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $collegeId = DB::table('colleges')->insertGetId([
            'school_id' => $school->id,
            'code' => 'COE',
            'name' => 'College of Engineering',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $departmentId = DB::table('departments')->insertGetId([
            'school_id' => $school->id,
            'college_id' => $collegeId,
            'code' => 'CSE',
            'name' => 'Computer Studies',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $programId = DB::table('programs')->insertGetId([
            'school_id' => $school->id,
            'department_id' => $departmentId,
            'code' => 'BSCS',
            'name' => 'BS Computer Science',
            'degree_level' => 'bachelor',
            'max_units_per_semester' => 24.0,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $subjectId = DB::table('subjects')->insertGetId([
            'school_id' => $school->id,
            'department_id' => $departmentId,
            'code' => 'CS101',
            'title' => 'Intro to CS',
            'units' => 3.0,
            'weekly_hours' => 3.0,
            'duration_weeks' => 18,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $dayProfileId = DB::table('class_day_profiles')->insertGetId([
            'school_id' => $school->id,
            'name' => 'Regular Day',
            'class_start_time' => '07:00:00',
            'class_end_time' => '19:00:00',
            'slot_minutes' => 60,
            'days_mask' => json_encode([1, 2, 3, 4, 5]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $classGroupId = DB::table('class_groups')->insertGetId([
            'school_id' => $school->id,
            'program_id' => $programId,
            'semester_id' => $semesterId,
            'year_level' => 1,
            'name' => 'A',
            'day_profile_id' => $dayProfileId,
            'status' => 'published',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('class_sessions')->insert([
            'school_id' => $school->id,
            'class_group_id' => $classGroupId,
            'subject_id' => $subjectId,
            'session_type' => 'lecture',
            'duration_minutes' => 60,
            'day_of_week' => 1,
            'start_time' => '08:00:00',
            'end_time' => '09:00:00',
            'teacher_user_id' => $teacher->id,
            'status' => 'locked',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $offeringId = DB::table('subject_offerings')->insertGetId([
            'school_id' => $school->id,
            'subject_id' => $subjectId,
            'semester_id' => $semesterId,
            'assigned_teacher_user_id' => $teacher->id,
            'schedule_summary' => 'Mon 8-9',
            'status' => 'open',
            'created_by_user_id' => $teacher->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $sectionId = DB::table('sections')->insertGetId([
            'school_id' => $school->id,
            'subject_offering_id' => $offeringId,
            'identifier' => 'CG-'.$classGroupId,
            'max_capacity' => 45,
            'status' => 'open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('enrollments')->insert([
            'school_id' => $school->id,
            'semester_id' => $semesterId,
            'student_user_id' => $student->id,
            'subject_offering_id' => $offeringId,
            'section_id' => $sectionId,
            'status' => 'enrolled',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $meeting = LmsClassroomMeeting::query()->create([
            'school_id' => $school->id,
            'class_group_id' => $classGroupId,
            'subject_id' => $subjectId,
            'title' => 'CS101 Meet',
            'description' => 'Attendance test meeting',
            'meet_link' => 'https://meet.google.com/test-abc-def',
            'scheduled_start' => now()->subMinutes(5),
            'scheduled_end' => now()->addMinutes(15),
            'created_by_user_id' => $teacher->id,
        ]);

        return [
            'school_id' => (int) $school->id,
            'teacher_id' => (int) $teacher->id,
            'student_id' => (int) $student->id,
            'class_group_id' => (int) $classGroupId,
            'subject_id' => (int) $subjectId,
            'meeting' => $meeting,
        ];
    }
}
