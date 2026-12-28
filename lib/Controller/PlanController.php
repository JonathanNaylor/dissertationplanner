<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nestors Global Ltd (The Academic Papers UK)
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\DissertationPlanner\Controller;

use InvalidArgumentException;
use OCA\DissertationPlanner\AppInfo\Application;
use OCA\DissertationPlanner\Service\PlanService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\DataDownloadResponse;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\NotFoundResponse;
use OCP\Config\IUserConfig;
use OCP\IL10N;
use OCP\IRequest;

class PlanController extends Controller {
	private const KEY = 'plan';

	public function __construct(
		IRequest $request,
		private IUserConfig $config,
		private PlanService $service,
		private IL10N $l,
		private string $userId,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'GET', url: '/plan')]
	public function show(): JSONResponse {
		$plan = $this->load();
		if ($plan === []) {
			return new JSONResponse([
				'start' => '',
				'deadline' => '',
				'stages' => $this->service->defaultStages($this->l),
				'saved' => false,
			]);
		}
		return new JSONResponse($this->withDates($plan));
	}

	/**
	 * @param array<mixed> $stages
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'PUT', url: '/plan')]
	public function save(string $start = '', string $deadline = '', array $stages = []): JSONResponse {
		try {
			$plan = $this->service->normalise($start, $deadline, $stages);
		} catch (InvalidArgumentException $e) {
			return new JSONResponse(['message' => $this->message($e->getMessage())], Http::STATUS_BAD_REQUEST);
		}
		$this->config->setValueArray($this->userId, Application::APP_ID, self::KEY, $plan);
		return new JSONResponse($this->withDates($plan));
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'DELETE', url: '/plan')]
	public function delete(): JSONResponse {
		$this->config->deleteUserConfig($this->userId, Application::APP_ID, self::KEY);
		return $this->show();
	}

	#[NoAdminRequired]
	#[NoCSRFRequired]
	#[FrontpageRoute(verb: 'GET', url: '/plan.ics')]
	public function calendar(): DataDownloadResponse|NotFoundResponse {
		$plan = $this->load();
		if ($plan === []) {
			return new NotFoundResponse();
		}
		$ics = $this->service->calendar(
			$this->service->schedule($plan['start'], $plan['deadline'], $plan['stages']),
			$this->l->t('Dissertation: %s', ['%s']),
		);
		return new DataDownloadResponse($ics, 'dissertation-plan.ics', 'text/calendar; charset=utf-8');
	}

	/**
	 * @return array<mixed>
	 */
	private function load(): array {
		return $this->config->getValueArray($this->userId, Application::APP_ID, self::KEY);
	}

	/**
	 * @param array<mixed> $plan
	 * @return array<mixed>
	 */
	private function withDates(array $plan): array {
		$plan['stages'] = $this->service->schedule($plan['start'], $plan['deadline'], $plan['stages']);
		$plan['saved'] = true;
		return $plan;
	}

	private function message(string $code): string {
		return match ($code) {
			PlanService::ERROR_DATE => $this->l->t('Enter a start date and a submission date.'),
			PlanService::ERROR_SHORT => $this->l->t('Allow at least one day for each stage.'),
			PlanService::ERROR_LONG => $this->l->t('The plan can cover up to ten years.'),
			PlanService::ERROR_NAME => $this->l->t('Give every stage a name of up to 100 characters.'),
			PlanService::ERROR_SHARE => $this->l->t('Each share must be a whole number from 1 to 100.'),
			default => $this->l->t('Use between 1 and 30 stages.'),
		};
	}
}
