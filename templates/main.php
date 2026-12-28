<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nestors Global Ltd (The Academic Papers UK)
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

/** @var \OCP\IL10N $l */
$texts = [
	'name' => $l->t('Stage name'),
	'share' => $l->t('Share of time'),
	'done' => $l->t('Done'),
	'up' => $l->t('Move up'),
	'down' => $l->t('Move down'),
	'remove' => $l->t('Remove'),
	'now' => $l->t('Due now'),
	'late' => $l->t('Overdue'),
	'day' => $l->t('1 day'),
	'days' => $l->t('{n} days'),
	'saved' => $l->t('Plan saved.'),
	'failed' => $l->t('The plan could not be saved. Check your connection and try again.'),
	'loadFailed' => $l->t('The plan could not be loaded. Reload the page to try again.'),
	'unsaved' => $l->t('Save the plan to update the dates.'),
	'progress' => $l->t('{done} of {total} stages done'),
	'confirm' => $l->t('Delete this plan and start again? This cannot be undone.'),
	'cancel' => $l->t('Keep plan'),
	'delete' => $l->t('Delete plan'),
	'newStage' => $l->t('New stage'),
];
?>
<div id="app-content">
	<div id="dissertationplanner" data-texts="<?php p(json_encode($texts, JSON_THROW_ON_ERROR)); ?>">
		<h2><?php p($l->t('Dissertation planner')); ?></h2>
		<p class="dp-intro"><?php p($l->t('Enter your dates and the planner shares the time between the stages. Change the number beside a stage to give it a bigger or smaller share.')); ?></p>
		<form id="dp-form" novalidate>
			<div class="dp-dates">
				<label><?php p($l->t('Start date')); ?> <input type="date" id="dp-start" required></label>
				<label><?php p($l->t('Submission date')); ?> <input type="date" id="dp-deadline" required></label>
			</div>
			<p id="dp-progress" class="dp-muted"></p>
			<ol id="dp-stages"></ol>
			<div class="dp-actions">
				<button type="button" id="dp-add"><?php p($l->t('Add a stage')); ?></button>
				<button type="submit" class="primary"><?php p($l->t('Save plan')); ?></button>
				<a id="dp-ics" class="button" hidden><?php p($l->t('Download calendar file')); ?></a>
				<button type="button" id="dp-reset" hidden><?php p($l->t('Start again')); ?></button>
			</div>
			<p id="dp-status" role="status"></p>
		</form>
		<dialog id="dp-dialog" aria-labelledby="dp-dialog-text">
			<p id="dp-dialog-text"></p>
			<div class="dp-actions">
				<button type="button" id="dp-keep"></button>
				<button type="button" id="dp-delete" class="error"></button>
			</div>
		</dialog>
	</div>
</div>
