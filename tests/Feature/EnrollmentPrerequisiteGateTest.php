<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\College;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\School;
use App\Models\Section;
use App\Models\Semester;
use App\Models\StudentCourseStatusOverride;
use App\Models\Subject;
use App\Models\SubjectOffering;
use App\Models\User;
use App\Services\EnrollmentWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EnrollmentPrerequisiteGateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        if (env('DB_CONNECTION', 'sqlite') === 'sqlite') {
            $this->markTestSkipped(
                'Enrollment prerequisite integration tests require MySQL (migrations use ALTER TABLE ... MODIFY). Set DB_CONNECTION=mysql to run.'
            );
        }
        parent::setUp();
    }

    public function test_sequential_code_inference_blocks_when_prior_course_not_passed(): void
    {
        $school = School::query()->create([
            'school_code' => 'EG-U',
            'name' => 'Enrollment Gate School',
            'short_description' => 'Test',
            'status' => 'active',
            'subscription_state' => 'active',
        ]);

        $college = College::query()->create([
            'school_id' => (int) $school->id,
            'code' => 'C',
            'name' => 'College',
            'status' => 'active',
        ]);
        $dept = Department::query()->create([
            'school_id' => (int) $school->id,
            'college_id' => (int) $college->id,
            'code' => 'GEN',
            'name' => 'General',
            'status' => 'active',
        ]);

        Subject::query()->create([
            'school_id' => (int) $school->id,
            'department_id' => (int) $dept->id,
            'code' => 'NSTP1',
            'title' => 'NSTP 1',
            'units' => 3,
            'weekly_hours' => 3,
            'duration_weeks' => 18,
            'status' => 'active',
        ]);

        $nstp2 = Subject::query()->create([
            'school_id' => (int) $school->id,
            'department_id' => (int) $dept->id,
            'code' => 'NSTP2',
            'title' => 'NSTP 2',
            'units' => 3,
            'weekly_hours' => 3,
            'duration_weeks' => 18,
            'status' => 'active',
        ]);

        $student = User::query()->create([
            'full_name' => 'Student',
            'email' => 'student-gate@example.com',
            'password_hash' => 'x',
            'status' => 'active',
        ]);

        $service = app(EnrollmentWorkflowService::class);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('NSTP1');

        $service->assertPrerequisitesMetForSubject((int) $school->id, (int) $student->id, (int) $nstp2->id);
    }

    public function test_failed_registrar_override_blocks_even_without_grade(): void
    {
        $school = School::query()->create([
            'school_code' => 'EG-U2',
            'name' => 'Enrollment Gate School 2',
            'short_description' => 'Test',
            'status' => 'active',
            'subscription_state' => 'active',
        ]);

        $college = College::query()->create([
            'school_id' => (int) $school->id,
            'code' => 'C2',
            'name' => 'College',
            'status' => 'active',
        ]);
        $dept = Department::query()->create([
            'school_id' => (int) $school->id,
            'college_id' => (int) $college->id,
            'code' => 'GEN',
            'name' => 'General',
            'status' => 'active',
        ]);

        $intro = Subject::query()->create([
            'school_id' => (int) $school->id,
            'department_id' => (int) $dept->id,
            'code' => 'LAB1',
            'title' => 'Lab 1',
            'units' => 1,
            'weekly_hours' => 3,
            'duration_weeks' => 18,
            'status' => 'active',
        ]);

        $advanced = Subject::query()->create([
            'school_id' => (int) $school->id,
            'department_id' => (int) $dept->id,
            'code' => 'LAB2',
            'title' => 'Lab 2',
            'units' => 1,
            'weekly_hours' => 3,
            'duration_weeks' => 18,
            'status' => 'active',
        ]);

        $student = User::query()->create([
            'full_name' => 'Student Two',
            'email' => 'student-gate2@example.com',
            'password_hash' => 'x',
            'status' => 'active',
        ]);

        StudentCourseStatusOverride::query()->create([
            'school_id' => (int) $school->id,
            'student_user_id' => (int) $student->id,
            'subject_id' => (int) $intro->id,
            'status' => 'failed',
            'set_by_user_id' => null,
        ]);

        $service = app(EnrollmentWorkflowService::class);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('LAB1');

        $service->assertPrerequisitesMetForSubject((int) $school->id, (int) $student->id, (int) $advanced->id);
    }

    public function test_dean_approved_passing_grade_satisfies_explicit_prerequisite(): void
    {
        $school = School::query()->create([
            'school_code' => 'EG-U3',
            'name' => 'Enrollment Gate School 3',
            'short_description' => 'Test',
            'status' => 'active',
            'subscription_state' => 'active',
        ]);

        $college = College::query()->create([
            'school_id' => (int) $school->id,
            'code' => 'C3',
            'name' => 'College',
            'status' => 'active',
        ]);
        $dept = Department::query()->create([
            'school_id' => (int) $school->id,
            'college_id' => (int) $college->id,
            'code' => 'GEN',
            'name' => 'General',
            'status' => 'active',
        ]);

        $it111 = Subject::query()->create([
            'school_id' => (int) $school->id,
            'department_id' => (int) $dept->id,
            'code' => 'IT111',
            'title' => 'Intro to Computing',
            'units' => 3,
            'weekly_hours' => 3,
            'duration_weeks' => 18,
            'status' => 'active',
        ]);

        $cs212 = Subject::query()->create([
            'school_id' => (int) $school->id,
            'department_id' => (int) $dept->id,
            'code' => 'CS212',
            'title' => 'Computer Networks',
            'units' => 3,
            'weekly_hours' => 3,
            'duration_weeks' => 18,
            'status' => 'active',
        ]);

        DB::table('subject_prerequisites')->insert([
            'school_id' => (int) $school->id,
            'subject_id' => (int) $cs212->id,
            'prerequisite_subject_id' => (int) $it111->id,
        ]);

        $teacher = User::query()->create([
            'full_name' => 'Teacher Gate',
            'email' => 'teacher-gate3@example.com',
            'password_hash' => 'x',
            'status' => 'active',
        ]);
        $student = User::query()->create([
            'full_name' => 'Student Three',
            'email' => 'student-gate3@example.com',
            'password_hash' => 'x',
            'status' => 'active',
        ]);

        $academicYear = AcademicYear::query()->create([
            'school_id' => (int) $school->id,
            'name' => '2026-2027',
            'start_date' => '2026-06-01',
            'end_date' => '2027-05-31',
            'status' => 'active',
        ]);
        $semester = Semester::query()->create([
            'school_id' => (int) $school->id,
            'academic_year_id' => (int) $academicYear->id,
            'term_code' => '1ST',
            'name' => 'First',
            'start_date' => '2026-06-01',
            'end_date' => '2026-10-31',
            'status' => 'planned',
        ]);

        $offering = SubjectOffering::query()->create([
            'school_id' => (int) $school->id,
            'subject_id' => (int) $it111->id,
            'semester_id' => (int) $semester->id,
            'assigned_teacher_user_id' => (int) $teacher->id,
            'schedule_summary' => null,
            'status' => 'open',
            'created_by_user_id' => (int) $teacher->id,
        ]);

        $section = Section::query()->create([
            'school_id' => (int) $school->id,
            'subject_offering_id' => (int) $offering->id,
            'identifier' => 'IT111-A',
            'max_capacity' => 40,
            'status' => 'open',
        ]);

        $enrollment = Enrollment::query()->create([
            'school_id' => (int) $school->id,
            'semester_id' => (int) $semester->id,
            'student_user_id' => (int) $student->id,
            'subject_offering_id' => (int) $offering->id,
            'section_id' => (int) $section->id,
            'status' => 'enrolled',
        ]);

        Grade::query()->create([
            'school_id' => (int) $school->id,
            'enrollment_id' => (int) $enrollment->id,
            'student_user_id' => (int) $student->id,
            'subject_offering_id' => (int) $offering->id,
            'section_id' => (int) $section->id,
            'grade_value' => '1.75',
            'status' => 'dean_approved',
            'teacher_user_id' => (int) $teacher->id,
        ]);

        $service = app(EnrollmentWorkflowService::class);
        $this->expectNotToPerformAssertions();
        $service->assertPrerequisitesMetForSubject((int) $school->id, (int) $student->id, (int) $cs212->id);
    }

    public function test_passed_registrar_override_satisfies_prerequisite_like_completed(): void
    {
        $school = School::query()->create([
            'school_code' => 'EG-U4',
            'name' => 'Enrollment Gate School 4',
            'short_description' => 'Test',
            'status' => 'active',
            'subscription_state' => 'active',
        ]);

        $college = College::query()->create([
            'school_id' => (int) $school->id,
            'code' => 'C4',
            'name' => 'College',
            'status' => 'active',
        ]);
        $dept = Department::query()->create([
            'school_id' => (int) $school->id,
            'college_id' => (int) $college->id,
            'code' => 'GEN',
            'name' => 'General',
            'status' => 'active',
        ]);

        $intro = Subject::query()->create([
            'school_id' => (int) $school->id,
            'department_id' => (int) $dept->id,
            'code' => 'LABX',
            'title' => 'Lab X',
            'units' => 1,
            'weekly_hours' => 3,
            'duration_weeks' => 18,
            'status' => 'active',
        ]);

        $advanced = Subject::query()->create([
            'school_id' => (int) $school->id,
            'department_id' => (int) $dept->id,
            'code' => 'LABY',
            'title' => 'Lab Y',
            'units' => 1,
            'weekly_hours' => 3,
            'duration_weeks' => 18,
            'status' => 'active',
        ]);

        DB::table('subject_prerequisites')->insert([
            'school_id' => (int) $school->id,
            'subject_id' => (int) $advanced->id,
            'prerequisite_subject_id' => (int) $intro->id,
        ]);

        $student = User::query()->create([
            'full_name' => 'Student Four',
            'email' => 'student-gate4@example.com',
            'password_hash' => 'x',
            'status' => 'active',
        ]);

        StudentCourseStatusOverride::query()->create([
            'school_id' => (int) $school->id,
            'student_user_id' => (int) $student->id,
            'subject_id' => (int) $intro->id,
            'status' => 'passed',
            'set_by_user_id' => null,
        ]);

        $service = app(EnrollmentWorkflowService::class);
        $this->expectNotToPerformAssertions();
        $service->assertPrerequisitesMetForSubject((int) $school->id, (int) $student->id, (int) $advanced->id);
    }
}
