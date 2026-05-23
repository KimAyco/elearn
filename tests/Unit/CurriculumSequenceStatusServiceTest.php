<?php

namespace Tests\Unit;

use App\Services\CurriculumSequenceStatusService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CurriculumSequenceStatusServiceTest extends TestCase
{
    #[Test]
    public function build_slot_order_sorts_by_year_then_term(): void
    {
        $svc = new CurriculumSequenceStatusService;
        $items = collect([
            $this->fakeItem(2, '2ND'),
            $this->fakeItem(1, '1ST'),
            $this->fakeItem(1, '2ND'),
            $this->fakeItem(2, '1ST'),
        ]);

        $order = $svc->buildSlotOrder($items);

        $this->assertSame([
            ['year_level' => 1, 'term_code' => '1ST'],
            ['year_level' => 1, 'term_code' => '2ND'],
            ['year_level' => 2, 'term_code' => '1ST'],
            ['year_level' => 2, 'term_code' => '2ND'],
        ], $order);
    }

    #[Test]
    public function resolve_status_future_term_is_not_started(): void
    {
        $svc = new CurriculumSequenceStatusService;
        $slotOrder = [
            ['year_level' => 1, 'term_code' => '1ST'],
            ['year_level' => 1, 'term_code' => '2ND'],
        ];

        $status = $svc->resolveStatus(
            $slotOrder,
            0,
            1,
            100,
            [],
            [],
            [],
            [],
            [],
        );

        $this->assertSame('not_started', $status);
    }

    #[Test]
    public function resolve_status_current_term_is_ongoing_when_officially_enrolled(): void
    {
        $svc = new CurriculumSequenceStatusService;
        $slotOrder = [
            ['year_level' => 1, 'term_code' => '1ST'],
            ['year_level' => 1, 'term_code' => '2ND'],
        ];

        $status = $svc->resolveStatus(
            $slotOrder,
            1,
            1,
            100,
            [],
            [],
            [100],
            [],
            [],
        );

        $this->assertSame('ongoing', $status);
    }

    #[Test]
    public function resolve_status_current_term_is_not_started_without_official_enrollment(): void
    {
        $svc = new CurriculumSequenceStatusService;
        $slotOrder = [
            ['year_level' => 1, 'term_code' => '1ST'],
            ['year_level' => 1, 'term_code' => '2ND'],
        ];

        $status = $svc->resolveStatus(
            $slotOrder,
            1,
            1,
            100,
            [],
            [],
            [],
            [],
            [],
        );

        $this->assertSame('not_started', $status);
    }

    #[Test]
    public function resolve_status_past_term_without_pass_is_failed(): void
    {
        $svc = new CurriculumSequenceStatusService;
        $slotOrder = [
            ['year_level' => 1, 'term_code' => '1ST'],
            ['year_level' => 1, 'term_code' => '2ND'],
        ];

        $status = $svc->resolveStatus(
            $slotOrder,
            1,
            0,
            100,
            [],
            [],
            [],
            [],
            [],
        );

        $this->assertSame('failed', $status);
    }

    #[Test]
    public function resolve_status_past_term_with_pass_is_completed(): void
    {
        $svc = new CurriculumSequenceStatusService;
        $slotOrder = [
            ['year_level' => 1, 'term_code' => '1ST'],
            ['year_level' => 1, 'term_code' => '2ND'],
        ];

        $status = $svc->resolveStatus(
            $slotOrder,
            1,
            0,
            100,
            [100],
            [],
            [],
            [],
            [],
        );

        $this->assertSame('completed', $status);
    }

    #[Test]
    public function resolve_legacy_falls_back_when_slot_unknown(): void
    {
        $svc = new CurriculumSequenceStatusService;
        $slotOrder = [['year_level' => 1, 'term_code' => '1ST']];

        $status = $svc->resolveStatus(
            $slotOrder,
            null,
            0,
            100,
            [],
            [],
            [100],
            [],
            [],
        );

        $this->assertSame('ongoing', $status);
    }

    #[Test]
    public function resolve_status_transferee_pre_placement_past_slot_is_not_started_not_failed(): void
    {
        $svc = new CurriculumSequenceStatusService;
        $slotOrder = [
            ['year_level' => 1, 'term_code' => '1ST'],
            ['year_level' => 1, 'term_code' => '2ND'],
            ['year_level' => 2, 'term_code' => '1ST'],
            ['year_level' => 3, 'term_code' => '1ST'],
        ];

        // Current slot at Year 3 / 1ST; Year 1 / 1ST is behind — without transferee rule this would be failed.
        $status = $svc->resolveStatus(
            $slotOrder,
            3,
            0,
            500,
            [],
            [],
            [],
            [],
            [],
            1,
            3,
            true,
        );

        $this->assertSame('not_started', $status);
    }

    #[Test]
    public function resolve_status_pre_placement_rule_disabled_keeps_failed(): void
    {
        $svc = new CurriculumSequenceStatusService;
        $slotOrder = [
            ['year_level' => 1, 'term_code' => '1ST'],
            ['year_level' => 3, 'term_code' => '1ST'],
        ];

        $status = $svc->resolveStatus(
            $slotOrder,
            1,
            0,
            500,
            [],
            [],
            [],
            [],
            [],
            1,
            3,
            false,
        );

        $this->assertSame('failed', $status);
    }

    private function fakeItem(int $yearLevel, string $termCode): object
    {
        return (object) [
            'year_level' => $yearLevel,
            'semester' => (object) ['term_code' => $termCode],
        ];
    }
}
