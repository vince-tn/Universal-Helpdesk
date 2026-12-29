<?php

use App\Controllers\ReportsController;
use CodeIgniter\Test\CIUnitTestCase;

final class ReportsPeopleTest extends CIUnitTestCase
{
    public function testDurationsFallIntoTheRightBucket(): void
    {
        $this->assertSame('Under 1 hr', ReportsController::durationBucket(0));
        $this->assertSame('Under 1 hr', ReportsController::durationBucket(59.9));
        $this->assertSame('1-4 hrs', ReportsController::durationBucket(60));
        $this->assertSame('4-24 hrs', ReportsController::durationBucket(240));
        $this->assertSame('1-3 days', ReportsController::durationBucket(1440));
        $this->assertSame('3+ days', ReportsController::durationBucket(4320));
    }

    public function testPeopleAreRankedByCountThenSpeed(): void
    {
        $person = static fn (string $name, int $resolved, array $res) => [
            'name' => $name, 'sub' => 'HR', 'tickets' => $resolved, 'open' => 0, 'resolved' => $resolved,
            'res' => $res, 'met' => 1, 'breached' => 1,
        ];

        $rows = ReportsController::rankPeople([
            $person('Slow', 3, [600, 600, 600]),
            $person('Fast', 3, [30, 30, 30]),
            $person('Most', 5, [100]),
            $person('Nobody', 0, []),
        ], 'resolved');

        $this->assertSame(['Most', 'Fast', 'Slow'], array_column($rows, 'name'));
        $this->assertSame(30.0, (float) $rows[1]['avgRes']);
        $this->assertSame(50.0, $rows[0]['slaMet']);
    }
}
