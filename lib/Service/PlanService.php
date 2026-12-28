<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nestors Global Ltd (The Academic Papers UK)
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\DissertationPlanner\Service;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use OCP\IL10N;

class PlanService {
	public const ERROR_DATE = 'date';
	public const ERROR_SHORT = 'short';
	public const ERROR_LONG = 'long';
	public const ERROR_NAME = 'name';
	public const ERROR_SHARE = 'share';
	public const ERROR_COUNT = 'count';

	private const MAX_STAGES = 30;
	private const MAX_DAYS = 3660;

	/**
	 * @return list<array{name: string, share: int, done: bool}>
	 */
	public function defaultStages(IL10N $l): array {
		$stages = [
			[$l->t('Choose a topic and write the proposal'), 10],
			[$l->t('Review the literature'), 20],
			[$l->t('Design the method and get ethics approval'), 12],
			[$l->t('Collect data'), 18],
			[$l->t('Analyse the results'), 13],
			[$l->t('Write the full draft'), 15],
			[$l->t('Revise after feedback'), 8],
			[$l->t('Proofread, format and submit'), 4],
		];
		return array_map(static fn (array $s): array => ['name' => $s[0], 'share' => $s[1], 'done' => false], $stages);
	}

	/**
	 * Checks user input and returns the plan in the form it is stored.
	 *
	 * @param array<mixed> $stages
	 * @return array{start: string, deadline: string, stages: list<array{name: string, share: int, done: bool}>}
	 * @throws InvalidArgumentException with one of the ERROR_ codes
	 */
	public function normalise(string $start, string $deadline, array $stages): array {
		$days = $this->days($start, $deadline);
		if ($stages === [] || count($stages) > self::MAX_STAGES) {
			throw new InvalidArgumentException(self::ERROR_COUNT);
		}
		if ($days < count($stages)) {
			throw new InvalidArgumentException(self::ERROR_SHORT);
		}
		if ($days > self::MAX_DAYS) {
			throw new InvalidArgumentException(self::ERROR_LONG);
		}
		$clean = [];
		foreach ($stages as $stage) {
			$name = is_array($stage) && is_string($stage['name'] ?? null)
				? trim(preg_replace('/\s+/u', ' ', $stage['name']) ?? '')
				: '';
			if ($name === '' || mb_strlen($name) > 100) {
				throw new InvalidArgumentException(self::ERROR_NAME);
			}
			$share = filter_var($stage['share'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
			if ($share === false) {
				throw new InvalidArgumentException(self::ERROR_SHARE);
			}
			$clean[] = ['name' => $name, 'share' => $share, 'done' => ($stage['done'] ?? false) === true];
		}
		return ['start' => $start, 'deadline' => $deadline, 'stages' => $clean];
	}

	/**
	 * Splits the days between the stages in proportion to their shares.
	 * Every stage gets at least one day and the last one ends on the deadline.
	 *
	 * @param list<array{name: string, share: int, done: bool}> $stages
	 * @return list<array{name: string, share: int, done: bool, from: string, to: string, days: int}>
	 */
	public function schedule(string $start, string $deadline, array $stages): array {
		$first = $this->date($start);
		$spare = $this->days($start, $deadline) - count($stages);
		$total = array_sum(array_column($stages, 'share'));
		$result = [];
		$shares = 0;
		$offset = 0;
		foreach ($stages as $i => $stage) {
			$shares += $stage['share'];
			$end = $i + 1 + intdiv(2 * $spare * $shares + $total, 2 * $total);
			$result[] = $stage + [
				'from' => $first->modify("+$offset days")->format('Y-m-d'),
				'to' => $first->modify('+' . ($end - 1) . ' days')->format('Y-m-d'),
				'days' => $end - $offset,
			];
			$offset = $end;
		}
		return $result;
	}

	/**
	 * @param list<array{name: string, from: string, to: string}> $schedule
	 * @param string $title event title with %s in place of the stage name
	 */
	public function calendar(array $schedule, string $title): string {
		$stamp = gmdate('Ymd\THis\Z');
		$lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//The Academic Papers UK//Dissertation Planner//EN'];
		foreach ($schedule as $i => $stage) {
			$summary = str_replace('%s', $stage['name'], $title);
			array_push(
				$lines,
				'BEGIN:VEVENT',
				'UID:' . sha1($i . $stage['from'] . $stage['to'] . $stage['name']) . '@dissertationplanner',
				'DTSTAMP:' . $stamp,
				'DTSTART;VALUE=DATE:' . $this->date($stage['from'])->format('Ymd'),
				'DTEND;VALUE=DATE:' . $this->date($stage['to'])->modify('+1 day')->format('Ymd'),
				'SUMMARY:' . addcslashes($summary, '\\;,'),
				'TRANSP:TRANSPARENT',
				'END:VEVENT',
			);
		}
		$lines[] = 'END:VCALENDAR';
		return implode("\r\n", array_map($this->fold(...), $lines)) . "\r\n";
	}

	private function fold(string $line): string {
		$out = '';
		while (strlen($line) > 73) {
			$part = mb_strcut($line, 0, 73, 'UTF-8');
			$out .= $part . "\r\n ";
			$line = substr($line, strlen($part));
		}
		return $out . $line;
	}

	private function days(string $start, string $deadline): int {
		$from = $this->date($start);
		$to = $this->date($deadline);
		return $to < $from ? 0 : (int)$from->diff($to)->days + 1;
	}

	private function date(string $value): DateTimeImmutable {
		$date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('UTC'));
		if ($date === false || $date->format('Y-m-d') !== $value) {
			throw new InvalidArgumentException(self::ERROR_DATE);
		}
		return $date;
	}
}
