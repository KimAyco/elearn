<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\School;
use App\Models\User;
use App\Models\UserRole;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentClassPageCurrentTermTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        $driver = $_ENV['DB_CONNECTION'] ?? $_SERVER['DB_CONNECTION'] ?? getenv('DB_CONNECTION') ?: '';
        if ($driver === 'sqlite') {
            $this->markTestSkipped('Project migrations use MySQL-specific ALTER; run this test against MySQL to exercise it.');
        }
        parent::setUp();
    }

    public function test_class_page_does_not_show_prior_term_when_current_term_resolved_and_empty(): void
    {
        $this->seed(RbacSeeder::class);

        $school = School::query()->create([
            'school_code' => 'CLAS-T1',
            'name' => 'Class Term Test School',
            'short_description' => 'Test',
            'status' => 'active',
            'subscription_state' => 'active',
        ]);

        $student = User::query()->create([
            'full_name' => 'Student Class Test',
            'email' => 'student.class.term@example.com',
            'password_hash' => Hash::make('secret123'),
            'status' => 'active',
        ]);

        $teacher = User::query()->create([
            'full_name' => 'Teacher Class Test',
            'email' => 'teacher.class.term@example.com',
            'password_hash' => Hash::make('secret123'),
            'status' => 'active',
        ]);

        $studentRoleId = (int) Role::query()->where('code', 'student')->value('id');
        $teacherRoleId = (int) Role::query()->where('code', 'teacher')->value('id');
        UserRole::query()->create([
            'user_id' => $student->id,
            'school_id' => $school->id,
            'role_id' => $studentRoleId,
            'is_active' => true,
            'assigned_at' => now(),
        ]);
        UserRole::query()->create([
            'user_id' => $teacher->id,
            'school_id' => $school->id,
            'role_id' => $teacherRoleId,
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

        $semester1stId = DB::table('semesters')->insertGetId([
            'school_id' => $school->id,
            'academic_year_id' => $academicYearId,
            'term_code' => '1ST',
            'name' => 'First Semester',
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonths(2)->toDateString(),
            'status' => 'in_progress',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $semester2ndId = DB::table('semesters')->insertGetId([
            'school_id' => $school->id,
            'academic_year_id' => $academicYearId,
            'term_code' => '2ND',
            'name' => 'Second Semester',
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addMonths(5)->toDateString(),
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

        $subjectCode = 'ZZTERM101';
        $subjectId = DB::table('subjects')->insertGetId([
            'school_id' => $school->id,
            'department_id' => $departmentId,
            'code' => $subjectCode,
            'title' => 'Prior Term Only Subject',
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
            'semester_id' => $semester1stId,
            'year_level' => 1,
            'name' => 'A',
            'day_profile_id' => $dayProfileId,
            'status' => 'published',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $offeringId = DB::table('subject_offerings')->insertGetId([
            'school_id' => $school->id,
            'subject_id' => $subjectId,
            'semester_id' => $semester1stId,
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
            'semester_id' => $semester1stId,
            'student_user_id' => $student->id,
            'subject_offering_id' => $offeringId,
            'section_id' => $sectionId,
            'status' => 'enrolled',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withSession([
            'user_id' => (int) $student->id,
            'active_school_id' => (int) $school->id,
            'tenant_current_term_code' => '2ND',
        ]);

        $response = $this->get('/tenant/class');
        $response->assertOk();
        $response->assertSee('Go to Enrollments', false);
        $response->assertDontSee($subjectCode, false);
        $this->assertStringContainsString('Second Semester', (string) $response->getContent());
    }
}
