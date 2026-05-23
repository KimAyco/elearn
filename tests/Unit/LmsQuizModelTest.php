<?php

namespace Tests\Unit;

use App\Models\LmsQuiz;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LmsQuizModelTest extends TestCase
{
    #[Test]
    public function is_accessible_by_student_respects_publish_and_time_window(): void
    {
        $open = Carbon::parse('2026-01-10 12:00:00');
        Carbon::setTestNow($open->copy()->addHours(1));

        $q = new LmsQuiz([
            'is_published' => true,
            'opens_at' => $open->copy()->subHour(),
            'closes_at' => $open->copy()->addDay(),
        ]);
        $this->assertTrue($q->isAccessibleByStudentNow());

        $q->is_published = false;
        $this->assertFalse($q->isAccessibleByStudentNow());

        $q->is_published = true;
        $q->opens_at = $open->copy()->addHours(2);
        $this->assertFalse($q->isAccessibleByStudentNow());

        $q->opens_at = null;
        $q->closes_at = $open->copy()->subMinute();
        $this->assertFalse($q->isAccessibleByStudentNow());

        $q->closes_at = null;
        $q->opens_at = null;
        $this->assertTrue($q->isAccessibleByStudentNow());

        Carbon::setTestNow();
    }
}
