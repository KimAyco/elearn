<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassDayProfile;
use App\Models\ClassGroup;
use App\Models\College;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\LmsQuiz;
use App\Models\LmsQuizAttempt;
use App\Models\Program;
use App\Models\Role;
use App\Models\School;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\SubjectOffering;
use App\Models\SubjectOfferingGradeScheme;
use App\Models\User;
use App\Models\UserRole;
use App\Services\GradeSchemeService;
use App\Services\GradeWorkflowService;
use App\Services\LmsGradeComponentSyncService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class GradeSchemeWorkflowTest extends TestCase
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
     * @return array{
     *     school: School,
     *     teacher: User,
     *     student: User,
     *     subject: Subject,
     *     semester: Semester,
     *     offering: SubjectOffering,
     *     section: Section,
     *     enrollment: Enrollment,
     * }
     */
    private function seedOfferingWithEnrollment(): array
    {
        $this->seed(RbacSeeder::class);

        $school = School::query()->create([
            'school_code' => 'SCHEME-U',
            'name' => 'Scheme University',
            'short_description' => 'Grade scheme tests',
            'status' => 'active',
            'subscription_state' => 'active',
        ]);

        $teacher = User::query()->create([
            'full_name' => 'Teacher Scheme',
            'email' => 'teacher-scheme@example.com',
            'password_hash' => Hash::make('password123'),
            'status' => 'active',
        ]);
        $student = User::query()->create([
            'full_name' => 'Student Scheme',
            'email' => 'student-scheme@example.com',
            'password_hash' => Hash::make('password123'),
            'status' => 'active',
        ]);

        $teacherRoleId = (int) Role::query()->where('code', 'teacher')->value('id');
        $studentRoleId = (int) Role::query()->where('code', 'student')->value('id');

        foreach ([
            [$teacher->id, $teacherRoleId],
            [$student->id, $studentRoleId],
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
            'code' => 'C',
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
            'code' => 'GS101',
            'title' => 'Grade Scheme Subject',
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

        return compact('school', 'teacher', 'student', 'subject', 'semester', 'offering', 'section', 'enrollment');
    }

    public function test_assert_weights_must_sum_to_100(): void
    {
        $svc = app(GradeSchemeService::class);
        $this->expectException(\InvalidArgumentException::class);
        $svc->assertWeightsSumToFull(collect([
            ['weight_percent' => 40],
            ['weight_percent' => 50],
        ]));
    }

    public function test_recompute_final_matches_weighted_formula(): void
    {
        $ctx = $this->seedOfferingWithEnrollment();
        $scheme = SubjectOfferingGradeScheme::query()->create([
            'school_id' => (int) $ctx['school']->id,
            'subject_offering_id' => (int) $ctx['offering']->id,
        ]);
        $a = $scheme->items()->create([
            'sort_order' => 1,
            'label' => 'A',
            'kind' => 'quiz',
            'weight_percent' => 50,
            'lms_quiz_id' => null,
        ]);
        $b = $scheme->items()->create([
            'sort_order' => 2,
            'label' => 'B',
            'kind' => 'exam',
            'weight_percent' => 50,
            'lms_quiz_id' => null,
        ]);

        $grade = Grade::query()->create([
            'school_id' => (int) $ctx['school']->id,
            'enrollment_id' => (int) $ctx['enrollment']->id,
            'student_user_id' => (int) $ctx['student']->id,
            'subject_offering_id' => (int) $ctx['offering']->id,
            'section_id' => (int) $ctx['section']->id,
            'grade_value' => null,
            'midterm_grade' => null,
            'finals_grade' => null,
            'status' => 'draft',
            'teacher_user_id' => (int) $ctx['teacher']->id,
        ]);

        $svc = app(GradeSchemeService::class);
        $svc->upsertComponentScores($grade, [
            (int) $a->id => ['score' => 40, 'max_score' => 50],
            (int) $b->id => ['score' => 30, 'max_score' => 50],
        ]);

        $grade->refresh();
        $this->assertSame('70.00', (string) $grade->grade_value);
    }

    public function test_offering_without_scheme_uses_legacy_midterm_finals_average(): void
    {
        $ctx = $this->seedOfferingWithEnrollment();
        $workflow = app(GradeWorkflowService::class);
        $g = $workflow->upsertDraft(
            schoolId: (int) $ctx['school']->id,
            enrollmentId: (int) $ctx['enrollment']->id,
            teacherUserId: (int) $ctx['teacher']->id,
            gradeValue: null,
            midtermGrade: 80.0,
            finalsGrade: 90.0,
            submittedRemarks: null,
            componentScores: null,
        );
        $this->assertSame('85.00', (string) $g->grade_value);
        $this->assertSame('80.00', (string) $g->midterm_grade);
        $this->assertSame('90.00', (string) $g->finals_grade);
    }

    public function test_draft_api_accepts_component_scores(): void
    {
        $ctx = $this->seedOfferingWithEnrollment();
        $scheme = SubjectOfferingGradeScheme::query()->create([
            'school_id' => (int) $ctx['school']->id,
            'subject_offering_id' => (int) $ctx['offering']->id,
        ]);
        $item = $scheme->items()->create([
            'sort_order' => 1,
            'label' => 'Quiz 1',
            'kind' => 'quiz',
            'weight_percent' => 100,
            'lms_quiz_id' => null,
        ]);

        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);

        $response = $this->withSession([
            'user_id' => (int) $ctx['teacher']->id,
            'active_school_id' => (int) $ctx['school']->id,
        ])->postJson('/api/tenant/grades/draft', [
            'enrollment_id' => (int) $ctx['enrollment']->id,
            'submitted_remarks' => null,
            'component_scores' => [
                (string) $item->id => ['score' => 9, 'max_score' => 10],
            ],
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.grade_value', '90.00');
    }

    public function test_lms_sync_writes_best_graded_attempt(): void
    {
        $ctx = $this->seedOfferingWithEnrollment();

        $program = Program::query()->create([
            'school_id' => (int) $ctx['school']->id,
            'department_id' => (int) $ctx['subject']->department_id,
            'code' => 'BSP',
            'name' => 'Program',
            'degree_level' => 'bachelor',
            'max_units_per_semester' => 24.0,
            'status' => 'active',
        ]);

        $profile = ClassDayProfile::query()->create([
            'school_id' => (int) $ctx['school']->id,
            'name' => 'DP',
            'class_start_time' => '08:00:00',
            'class_end_time' => '17:00:00',
            'slot_minutes' => 60,
            'days_mask' => null,
        ]);

        $classGroup = ClassGroup::query()->create([
            'school_id' => (int) $ctx['school']->id,
            'program_id' => (int) $program->id,
            'semester_id' => (int) $ctx['semester']->id,
            'year_level' => 1,
            'name' => 'Block A',
            'day_profile_id' => (int) $profile->id,
            'status' => 'published',
        ]);

        $quiz = LmsQuiz::query()->create([
            'school_id' => (int) $ctx['school']->id,
            'class_group_id' => (int) $classGroup->id,
            'subject_id' => (int) $ctx['subject']->id,
            'lesson_id' => null,
            'created_by_user_id' => (int) $ctx['teacher']->id,
            'title' => 'Linked quiz',
            'description' => null,
            'time_limit_minutes' => null,
            'due_date' => null,
            'is_published' => true,
        ]);

        $scheme = SubjectOfferingGradeScheme::query()->create([
            'school_id' => (int) $ctx['school']->id,
            'subject_offering_id' => (int) $ctx['offering']->id,
        ]);
        $item = $scheme->items()->create([
            'sort_order' => 1,
            'label' => 'From LMS',
            'kind' => 'quiz',
            'weight_percent' => 100,
            'lms_quiz_id' => (int) $quiz->id,
        ]);

        LmsQuizAttempt::query()->create([
            'quiz_id' => (int) $quiz->id,
            'student_user_id' => (int) $ctx['student']->id,
            'score' => 6,
            'max_score' => 10,
            'status' => 'graded',
            'started_at' => now(),
            'submitted_at' => now(),
        ]);
        LmsQuizAttempt::query()->create([
            'quiz_id' => (int) $quiz->id,
            'student_user_id' => (int) $ctx['student']->id,
            'score' => 9,
            'max_score' => 10,
            'status' => 'graded',
            'started_at' => now(),
            'submitted_at' => now(),
        ]);

        $grade = Grade::query()->create([
            'school_id' => (int) $ctx['school']->id,
            'enrollment_id' => (int) $ctx['enrollment']->id,
            'student_user_id' => (int) $ctx['student']->id,
            'subject_offering_id' => (int) $ctx['offering']->id,
            'section_id' => (int) $ctx['section']->id,
            'grade_value' => null,
            'status' => 'draft',
            'teacher_user_id' => (int) $ctx['teacher']->id,
        ]);

        $sync = app(LmsGradeComponentSyncService::class);
        $sync->syncItem($grade->fresh(), (int) $item->id);

        $grade->refresh();
        $this->assertSame('90.00', (string) $grade->grade_value);
    }
}
