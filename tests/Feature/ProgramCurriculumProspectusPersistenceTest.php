<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\College;
use App\Models\Department;
use App\Models\Program;
use App\Models\ProgramCurriculumItem;
use App\Models\ProgramProspectus;
use App\Models\Role;
use App\Models\School;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use App\Models\UserRole;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ProgramCurriculumProspectusPersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_saved_curriculum_preserves_year_count_and_can_be_loaded_back_into_working_plan(): void
    {
        config(['app.url' => 'http://localhost']);
        URL::forceRootUrl('http://localhost');
        URL::forceScheme('http');
        $this->seed(RbacSeeder::class);

        [$school, $adminUser, $program, $firstSemester, $secondSemester, $introSubject, $advancedSubject] = $this->bootstrapCurriculumFixture();

        ProgramCurriculumItem::query()->create([
            'school_id' => (int) $school->id,
            'program_id' => (int) $program->id,
            'semester_id' => (int) $firstSemester->id,
            'subject_id' => (int) $introSubject->id,
            'year_level' => 1,
            'status' => 'active',
            'created_by_user_id' => (int) $adminUser->id,
        ]);

        ProgramCurriculumItem::query()->create([
            'school_id' => (int) $school->id,
            'program_id' => (int) $program->id,
            'semester_id' => (int) $secondSemester->id,
            'subject_id' => (int) $advancedSubject->id,
            'year_level' => 2,
            'status' => 'active',
            'created_by_user_id' => (int) $adminUser->id,
        ]);

        $session = [
            'user_id' => (int) $adminUser->id,
            'active_school_id' => (int) $school->id,
        ];

        $this->withSession($session)->post('/tenant/admin/program-prospectuses', [
            'program_id' => (int) $program->id,
            'prospectus_name' => 'BSIT 2026 Official',
            'year_count' => 5,
        ])->assertSessionHasNoErrors();

        $prospectus = ProgramProspectus::query()->firstOrFail();

        $this->assertDatabaseHas('program_prospectuses', [
            'id' => (int) $prospectus->id,
            'program_id' => (int) $program->id,
            'name' => 'BSIT 2026 Official',
            'year_count' => 5,
        ]);

        $this->assertDatabaseHas('programs', [
            'id' => (int) $program->id,
            'curriculum_year_count' => 5,
        ]);

        $this->withSession($session)->post('/tenant/admin/programs/'.$program->id.'/curriculum-settings', [
            'curriculum_year_count' => 2,
        ])->assertSessionHasNoErrors();

        ProgramCurriculumItem::query()
            ->where('school_id', (int) $school->id)
            ->where('program_id', (int) $program->id)
            ->delete();

        $this->withSession($session)->post('/tenant/admin/program-prospectuses/load', [
            'program_prospectus_id' => (int) $prospectus->id,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('programs', [
            'id' => (int) $program->id,
            'curriculum_year_count' => 5,
        ]);

        $this->assertDatabaseHas('program_curriculum_items', [
            'school_id' => (int) $school->id,
            'program_id' => (int) $program->id,
            'semester_id' => (int) $firstSemester->id,
            'subject_id' => (int) $introSubject->id,
            'year_level' => 1,
        ]);

        $this->assertDatabaseHas('program_curriculum_items', [
            'school_id' => (int) $school->id,
            'program_id' => (int) $program->id,
            'semester_id' => (int) $secondSemester->id,
            'subject_id' => (int) $advancedSubject->id,
            'year_level' => 2,
        ]);
    }

    private function bootstrapCurriculumFixture(): array
    {
        $school = School::query()->create([
            'school_code' => 'PERSIST-U',
            'name' => 'Persistence University',
            'short_description' => 'Curriculum persistence test school',
            'status' => 'active',
            'subscription_state' => 'active',
        ]);

        $adminUser = User::query()->create([
            'full_name' => 'School Admin',
            'email' => 'curriculum-admin@example.com',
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
            'code' => 'CCS',
            'name' => 'College of Computing',
            'status' => 'active',
        ]);

        $department = Department::query()->create([
            'school_id' => (int) $school->id,
            'college_id' => (int) $college->id,
            'code' => 'IT',
            'name' => 'Information Technology',
            'status' => 'active',
        ]);

        $program = Program::query()->create([
            'school_id' => (int) $school->id,
            'department_id' => (int) $department->id,
            'code' => 'BSIT',
            'name' => 'Bachelor of Science in Information Technology',
            'degree_level' => 'bachelor',
            'curriculum_year_count' => 4,
            'max_units_per_semester' => 24.0,
            'status' => 'active',
        ]);

        $academicYear = AcademicYear::query()->create([
            'school_id' => (int) $school->id,
            'name' => '2026-2027',
            'start_date' => '2026-06-01',
            'end_date' => '2027-05-31',
            'status' => 'active',
        ]);

        $firstSemester = Semester::query()->create([
            'school_id' => (int) $school->id,
            'academic_year_id' => (int) $academicYear->id,
            'term_code' => '1ST',
            'name' => 'First Semester',
            'start_date' => '2026-06-01',
            'end_date' => '2026-10-31',
            'status' => 'planned',
        ]);

        $secondSemester = Semester::query()->create([
            'school_id' => (int) $school->id,
            'academic_year_id' => (int) $academicYear->id,
            'term_code' => '2ND',
            'name' => 'Second Semester',
            'start_date' => '2026-11-01',
            'end_date' => '2027-03-31',
            'status' => 'planned',
        ]);

        $introSubject = Subject::query()->create([
            'school_id' => (int) $school->id,
            'department_id' => (int) $department->id,
            'code' => 'IT101',
            'title' => 'Introduction to IT',
            'units' => 3,
            'weekly_hours' => 3,
            'duration_weeks' => 18,
            'status' => 'active',
        ]);

        $advancedSubject = Subject::query()->create([
            'school_id' => (int) $school->id,
            'department_id' => (int) $department->id,
            'code' => 'IT201',
            'title' => 'Systems Analysis',
            'units' => 3,
            'weekly_hours' => 3,
            'duration_weeks' => 18,
            'status' => 'active',
        ]);

        return [$school, $adminUser, $program, $firstSemester, $secondSemester, $introSubject, $advancedSubject];
    }
}
