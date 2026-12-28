<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nestors Global Ltd (The Academic Papers UK)
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\DissertationPlanner\Tests\Unit;

use InvalidArgumentException;
use OCA\DissertationPlanner\Service\PlanService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PlanServiceTest extends TestCase {
	private PlanService $service;

	protected function setUp(): void {
		$this->service = new PlanService();
	}

	private static function stages(int ...$shares): array {
		return array_map(static fn (int $s): array => ['name' => "Stage $s", 'share' => $s, 'done' => false], $shares);
	}

	public function testStagesCoverEveryDayOnce(): void {
		foreach ([[1, 100, 1], [10, 20, 12, 18, 13, 15, 8, 4], [7, 7, 7]] as $shares) {
			foreach (['2027-01-10', '2027-05-28', '2028-12-31'] as $deadline) {
				$plan = $this->service->schedule('2027-01-01', $deadline, self::stages(...$shares));
				$this->assertSame('2027-01-01', $plan[0]['from']);
				$this->assertSame($deadline, end($plan)['to']);
				foreach ($plan as $i => $stage) {
					$this->assertGreaterThanOrEqual(1, $stage['days']);
					if ($i > 0) {
						$next = (new \DateTimeImmutable($plan[$i - 1]['to']))->modify('+1 day')->format('Y-m-d');
						$this->assertSame($next, $stage['from']);
					}
				}
			}
		}
	}

	public function testTimeFollowsShares(): void {
		$plan = $this->service->schedule('2027-01-01', '2027-04-10', self::stages(75, 25));
		$this->assertSame([75, 25], array_column($plan, 'days'));
	}

	public static function invalid(): array {
		$one = self::stages(1);
		return [
			['', '2027-01-01', $one, PlanService::ERROR_DATE],
			['2027-02-30', '2027-03-01', $one, PlanService::ERROR_DATE],
			['2027-01-02', '2027-01-01', $one, PlanService::ERROR_SHORT],
			['2027-01-01', '2027-01-02', self::stages(1, 1, 1), PlanService::ERROR_SHORT],
			['2027-01-01', '2047-01-01', $one, PlanService::ERROR_LONG],
			['2027-01-01', '2027-02-01', [], PlanService::ERROR_COUNT],
			['2027-01-01', '2027-12-01', self::stages(...array_fill(0, 31, 1)), PlanService::ERROR_COUNT],
			['2027-01-01', '2027-02-01', [['name' => ' ', 'share' => 1]], PlanService::ERROR_NAME],
			['2027-01-01', '2027-02-01', ['text'], PlanService::ERROR_NAME],
			['2027-01-01', '2027-02-01', [['name' => 'A', 'share' => 0]], PlanService::ERROR_SHARE],
			['2027-01-01', '2027-02-01', [['name' => 'A', 'share' => 1.5]], PlanService::ERROR_SHARE],
		];
	}

	#[DataProvider('invalid')]
	public function testRejectsInvalidInput(string $start, string $deadline, array $stages, string $code): void {
		$this->expectException(InvalidArgumentException::class);
		$this->expectExceptionMessage($code);
		$this->service->normalise($start, $deadline, $stages);
	}

	public function testDropsUnknownFields(): void {
		$plan = $this->service->normalise('2027-01-01', '2027-02-01', [['name' => " A\n b ", 'share' => 5, 'done' => 'yes', 'x' => 1]]);
		$this->assertSame([['name' => 'A b', 'share' => 5, 'done' => false]], $plan['stages']);
	}

	public function testCalendarEscapesAndFolds(): void {
		$schedule = $this->service->schedule('2027-01-01', '2027-01-31', [['name' => str_repeat('é', 60) . '; a, b', 'share' => 1, 'done' => false]]);
		$ics = $this->service->calendar($schedule, 'Dissertation: %s');
		$this->assertStringContainsString("DTSTART;VALUE=DATE:20270101\r\nDTEND;VALUE=DATE:20270201\r\n", $ics);
		$this->assertStringContainsString('\; a\, b', str_replace("\r\n ", '', $ics));
		foreach (explode("\r\n", $ics) as $line) {
			$this->assertLessThanOrEqual(75, strlen($line));
			$this->assertTrue(mb_check_encoding($line, 'UTF-8'));
		}
	}
}
