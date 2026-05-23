<?php

namespace Tests\Unit;

use App\Models\Grade;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tests\TestCase;

#[CoversNothing]
class GradeSubjectCreditStatusesTest extends TestCase
{
    public function test_institutional_credit_statuses_include_post_dean_workflow(): void
    {
        $statuses = Grade::STATUSES_COUNTING_TOWARD_SUBJECT_CREDIT;

        $this->assertSame(
            ['dean_approved', 'registrar_finalized', 'released'],
            $statuses,
        );
        $this->assertNotContains('submitted', $statuses);
        $this->assertNotContains('draft', $statuses);
    }
}
