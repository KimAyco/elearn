<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\College;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Role;
use App\Models\School;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\SubjectGradeApprovalChainStep;
use App\Models\SubjectGradeWorkflowSetting;
use App\Models\SubjectOffering;
use App\Models\User;
use App\Models\UserRole;
use App\Services\GradeWorkflowService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class GradeChainWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
        URL::forceRootUrl('http://localhost');
        URL::forceScheme('http');
    }

    /**
     * @return array{school: School, teacher: User, student: User, approver: User, other: User, subject: Subject, grade: Grade}
     */
    private function seedSchoolWithGradeChain(bool $skipDean): array
    {
        $this->seed(RbacSeeder::class);

        $school = School::query()->create([
            'school_code' => 'CHAIN-U',
            'name' => 'Chain University',
            'short_description' => 'Grade chain test',
            'status' => 'active',
            'subscription_state' => 'active',
        ]);

        $teacher = User::query()->create([
            'full_name' => 'Teacher One',
            'email' => 'teacher-chain@example.com',
            'password_hash' => Hash::make('password123'),
            'status' => 'active',
        ]);
        $student = User::query()->create([
            'full_name' => 'Student One',
            'email' => 'student-chain@example.com',
            'password_hash' => Hash::make('password123'),
            'status' => 'active',
        ]);
        $approver = User::query()->create([
            'full_name' => 'Approver One',
            'email' => 'approver-chain@example.com',
            'password_hash' => Hash::make('password123'),
            'status' => 'active',
        ]);
        $other = User::query()->create([
            'full_name' => 'Other Staff',
            'email' => 'other-chain@example.com',
            'password_hash' => Hash::make('password123'),
            'status' => 'active',
        ]);

        $teacherRoleId = (int) Role::query()->where('code', 'teacher')->value('id');
        $studentRoleId = (int) Role::query()->where('code', 'student')->value('id');
        $registrarStaffRoleId = (int) Role::query()->where('code', 'registrar_staff')->value('id');

        foreach ([
            [$teacher->id, $teacherRoleId],
            [$student->id, $studentRoleId],
            [$approver->id, $registrarStaffRoleId],
            [$other->id, $teacherRoleId],
        ] as [$uid, $rid]) {
            UserRole::query()->create([
                'user_id' => $uid,
                'school_id' => $school->id,
                'role_id' => $rid,
                'is_active' => true,
                'assigned_at' => now(),
            ]);
        }

        $college = College::query()->create([
            'school_id' => (int) $school->id,
            'code' => 'CC',
            'name' => 'College',
            'status' => 'active',
        ]);
        $department = Department::query()->create([
            'school_id' => (int) $school->id,
            'college_id' => (int) $college->id,
            'code' => 'D',
            'name' => 'Dept',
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

        $subject = Subject::query()->create([
            'school_id' => (int) $school->id,
            'department_id' => (int) $department->id,
            'code' => 'CS999',
            'title' => 'Chain Subject',
            'units' => 3,
            'weekly_hours' => 3,
            'duration_weeks' => 18,
            'status' => 'active',
        ]);

        $offering = SubjectOffering::query()->create([
            'school_id' => (int) $school->id,
            'subject_id' => (int) $subject->id,
            'semester_id' => (int) $semester->id,
            'assigned_teacher_user_id' => (int) $teacher->id,
            'schedule_summary' => null,
            'status' => 'open',
            'created_by_user_id' => (int) $teacher->id,
        ]);

        $section = Section::query()->create([
            'school_id' => (int) $school->id,
            'subject_offering_id' => (int) $offering->id,
            'identifier' => 'SEC-A',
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

        SubjectGradeWorkflowSetting::query()->create([
            'school_id' => (int) $school->id,
            'subject_id' => (int) $subject->id,
            'mode' => 'custom_chain',
            'after_chain' => $skipDean ? 'skip_dean_to_registrar' : 'require_dean',
        ]);

        SubjectGradeApprovalChainStep::query()->create([
            'school_id' => (int) $school->id,
            'subject_id' => (int) $subject->id,
            'teacher_user_id' => null,
            'step_order' => 1,
            'approver_user_id' => (int) $approver->id,
        ]);

        $grade = Grade::query()->create([
            'school_id' => (int) $school->id,
            'enrollment_id' => (int) $enrollment->id,
            'student_user_id' => (int) $student->id,
            'subject_offering_id' => (int) $offering->id,
            'section_id' => (int) $section->id,
            'grade_value' => '85.00',
            'midterm_grade' => 80,
            'finals_grade' => 90,
            'status' => 'draft',
            'teacher_user_id' => (int) $teacher->id,
        ]);

        return [
            'school' => $school,
            'teacher' => $teacher,
            'student' => $student,
            'approver' => $approver,
            'other' => $other,
            'subject' => $subject,
            'grade' => $grade,
        ];
    }

    public function test_teacher_submit_goes_to_pending_custom_approval_and_skip_dean_ends_at_dean_approved(): void
    {
        $ctx = $this->seedSchoolWithGradeChain(skipDean: true);
        $service = app(GradeWorkflowService::class);

        $g = $service->submitByTeacher($ctx['grade']->fresh(), (int) $ctx['teacher']->id, null);
        $this->assertSame('pending_custom_approval', $g->status);
        $this->assertSame((int) $ctx['approver']->id, (int) $g->pending_approver_user_id);

        $g2 = $service->approveCustomChainStep($g->fresh(), (int) $ctx['approver']->id);
        $this->assertSame('dean_approved', $g2->status);

        $released = $service->releaseByRegistrar($g2->fresh(), (int) $ctx['approver']->id);
        $this->assertSame('released', $released->status);
    }

    public function test_wrong_user_cannot_approve_custom_chain_step(): void
    {
        $ctx = $this->seedSchoolWithGradeChain(skipDean: true);
        $service = app(GradeWorkflowService::class);

        $g = $service->submitByTeacher($ctx['grade']->fresh(), (int) $ctx['teacher']->id, null);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('not the designated approver');
        $service->approveCustomChainStep($g->fresh(), (int) $ctx['other']->id);
    }

    public function test_after_chain_require_dean_sets_submitted(): void
    {
        $ctx = $this->seedSchoolWithGradeChain(skipDean: false);
        $service = app(GradeWorkflowService::class);

        $g = $service->submitByTeacher($ctx['grade']->fresh(), (int) $ctx['teacher']->id, null);
        $g2 = $service->approveCustomChainStep($g->fresh(), (int) $ctx['approver']->id);
        $this->assertSame('submitted', $g2->status);
    }

    public function test_student_released_grades_api_excludes_non_released_statuses(): void
    {
        $ctx = $this->seedSchoolWithGradeChain(skipDean: true);
        $service = app(GradeWorkflowService::class);
        $g = $service->submitByTeacher($ctx['grade']->fresh(), (int) $ctx['teacher']->id, null);
        $this->assertSame('pending_custom_approval', $g->status);

        $response = $this->withSession([
            'user_id' => (int) $ctx['student']->id,
            'active_school_id' => (int) $ctx['school']->id,
        ])->getJson(url('/api/tenant/grades/mine/released'));

        $response->assertOk();
        $payload = $response->json('data');
        $this->assertIsArray($payload);
        $this->assertCount(0, $payload);
    }

    public function test_chain_decision_http_approves_for_designated_user(): void
    {
        $ctx = $this->seedSchoolWithGradeChain(skipDean: true);
        $service = app(GradeWorkflowService::class);
        $g = $service->submitByTeacher($ctx['grade']->fresh(), (int) $ctx['teacher']->id, null);

        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);

        $this->withSession([
            'user_id' => (int) $ctx['approver']->id,
            'active_school_id' => (int) $ctx['school']->id,
        ])->post(url('/tenant/grades/'.$g->id.'/chain-decision'), [
            'decision' => 'approve',
        ])->assertRedirect();

        $this->assertSame('dean_approved', $g->fresh()->status);
    }
}
