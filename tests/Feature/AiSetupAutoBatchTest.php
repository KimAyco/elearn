<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\College;
use App\Models\Department;
use App\Models\Program;
use App\Models\ProgramCurriculumItem;
use App\Models\Role;
use App\Models\School;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use App\Models\UserRole;
use App\Services\GroqAcademicSetupService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AiSetupAutoBatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_auto_generate_chains_programs_then_subjects_and_commit_batch_persists_in_order(): void
    {
        $this->seed(RbacSeeder::class);

        $school = School::query()->create([
            'school_code' => 'AISETUP-U',
            'name' => 'AI Setup University',
            'short_description' => 'AI setup batch test',
            'status' => 'active',
            'subscription_state' => 'active',
        ]);

        $adminUser = User::query()->create([
            'full_name' => 'School Admin',
            'email' => 'aisetup-admin@example.com',
            'password_hash' => Hash::make('password123'),
            'status' => 'active',
        ]);

        $schoolAdminRoleId = (int) Role::query()->where('code', 'school_admin')->value('id');
        UserRole::query()->create([
            'user_id' => (int) $adminUser->id,
            'school_id' => (int) $school->id,
            'role_id' => $schoolAdminRoleId,
            'is_active' => true,
            'assigned_at' => now(),
        ]);

        $college = College::query()->create([
            'school_id' => (int) $school->id,
            'code' => 'COE',
            'name' => 'College of Education',
            'status' => 'active',
        ]);

        Department::query()->create([
            'school_id' => (int) $school->id,
            'college_id' => (int) $college->id,
            'code' => 'EDUC',
            'name' => 'Teacher Education',
            'status' => 'active',
        ]);

        $academicYear = AcademicYear::query()->create([
            'school_id' => (int) $school->id,
            'name' => '2026-2027',
            'start_date' => '2026-06-01',
            'end_date' => '2027-05-31',
            'status' => 'active',
        ]);

        Semester::query()->create([
            'school_id' => (int) $school->id,
            'academic_year_id' => (int) $academicYear->id,
            'term_code' => '1ST',
            'name' => 'First Semester',
            'start_date' => '2026-06-01',
            'end_date' => '2026-10-31',
            'status' => 'planned',
        ]);

        $session = [
            'user_id' => (int) $adminUser->id,
            'active_school_id' => (int) $school->id,
        ];

        $mock = $this->mock(GroqAcademicSetupService::class);
        $mock->shouldReceive('isConfigured')->andReturn(true);
        $mock->shouldReceive('inferGenerationPlan')->once()->andReturn([
            'ok' => true,
            'scopes' => ['programs', 'subjects'],
            'rationale' => 'User asked for a program and subjects.',
            'message' => '',
        ]);
        $mock->shouldReceive('generatePrograms')->once()->andReturn([
            'ok' => true,
            'items' => [
                [
                    'department_code' => 'EDUC',
                    'code' => 'BSMATH',
                    'name' => 'Bachelor of Science in Mathematics',
                    'degree_level' => 'bachelor',
                ],
            ],
            'message' => '',
        ]);
        $mock->shouldReceive('generateSubjects')->once()->andReturn([
            'ok' => true,
            'items' => [
                [
                    'code' => 'MATH101',
                    'title' => 'College Algebra',
                    'units' => 3,
                    'weekly_hours' => 3,
                    'duration_weeks' => 18,
                    'program_codes' => ['BSMATH'],
                    'year_level' => 1,
                    'term_index' => 1,
                ],
            ],
            'message' => '',
        ]);

        $gen = $this->withSession($session)->postJson('/tenant/admin/ai-setup/generate', [
            'scope' => 'auto',
            'notes' => 'Create BSMATH program and add subjects under it',
        ]);

        $gen->assertOk();
        $gen->assertJsonPath('ok', true);
        $gen->assertJsonPath('mode', 'multi');
        $gen->assertJsonPath('inferred_scopes', ['programs', 'subjects']);
        $gen->assertJsonCount(2, 'phases');

        $phases = $gen->json('phases');
        $this->assertIsArray($phases);
        $this->assertSame('programs', $phases[0]['scope']);
        $this->assertSame('subjects', $phases[1]['scope']);

        $commit = $this->withSession($session)->postJson('/tenant/admin/ai-setup/commit-batch', [
            'phases' => $phases,
        ]);

        $commit->assertOk();
        $commit->assertJsonPath('ok', true);

        $this->assertDatabaseHas('programs', [
            'school_id' => (int) $school->id,
            'code' => 'BSMATH',
        ]);

        $this->assertDatabaseHas('subjects', [
            'school_id' => (int) $school->id,
            'code' => 'MATH101',
        ]);

        $programId = (int) Program::query()->where('school_id', $school->id)->where('code', 'BSMATH')->value('id');
        $subjectId = (int) Subject::query()->where('school_id', $school->id)->where('code', 'MATH101')->value('id');
        $this->assertGreaterThan(0, $programId);
        $this->assertGreaterThan(0, $subjectId);

        $this->assertTrue(
            ProgramCurriculumItem::query()
                ->where('school_id', (int) $school->id)
                ->where('program_id', $programId)
                ->where('subject_id', $subjectId)
                ->where('year_level', 1)
                ->exists()
        );
    }
}
