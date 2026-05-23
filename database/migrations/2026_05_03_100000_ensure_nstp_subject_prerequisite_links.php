<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ensure NSTP2 → NSTP1 exists in subject_prerequisites for every school that has both subjects
     * (explicit row complements code-based inference in EnrollmentWorkflowService).
     */
    public function up(): void
    {
        if (! Schema::hasTable('subject_prerequisites') || ! Schema::hasTable('subjects') || ! Schema::hasTable('schools')) {
            return;
        }

        $schoolIds = DB::table('schools')->pluck('id')->map(fn ($id): int => (int) $id)->all();
        foreach ($schoolIds as $schoolId) {
            $nstp1Id = DB::table('subjects')
                ->where('school_id', $schoolId)
                ->whereRaw('UPPER(TRIM(code)) = ?', ['NSTP1'])
                ->value('id');
            $nstp2Id = DB::table('subjects')
                ->where('school_id', $schoolId)
                ->whereRaw('UPPER(TRIM(code)) = ?', ['NSTP2'])
                ->value('id');
            if ($nstp1Id === null || $nstp2Id === null) {
                continue;
            }
            $nstp1Id = (int) $nstp1Id;
            $nstp2Id = (int) $nstp2Id;
            if ($nstp1Id === $nstp2Id) {
                continue;
            }

            DB::table('subject_prerequisites')->updateOrInsert(
                [
                    'school_id' => $schoolId,
                    'subject_id' => $nstp2Id,
                    'prerequisite_subject_id' => $nstp1Id,
                ],
                []
            );
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('subject_prerequisites') || ! Schema::hasTable('subjects') || ! Schema::hasTable('schools')) {
            return;
        }

        $schoolIds = DB::table('schools')->pluck('id')->map(fn ($id): int => (int) $id)->all();
        foreach ($schoolIds as $schoolId) {
            $nstp1Id = DB::table('subjects')
                ->where('school_id', $schoolId)
                ->whereRaw('UPPER(TRIM(code)) = ?', ['NSTP1'])
                ->value('id');
            $nstp2Id = DB::table('subjects')
                ->where('school_id', $schoolId)
                ->whereRaw('UPPER(TRIM(code)) = ?', ['NSTP2'])
                ->value('id');
            if ($nstp1Id === null || $nstp2Id === null) {
                continue;
            }

            DB::table('subject_prerequisites')
                ->where('school_id', $schoolId)
                ->where('subject_id', (int) $nstp2Id)
                ->where('prerequisite_subject_id', (int) $nstp1Id)
                ->delete();
        }
    }
};
