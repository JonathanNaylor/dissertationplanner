/**
 * SPDX-FileCopyrightText: 2026 Nestors Global Ltd (The Academic Papers UK)
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */
document.addEventListener('DOMContentLoaded', () => {
	const root = document.getElementById('dissertationplanner')
	const $ = (id) => document.getElementById(id)
	const text = JSON.parse(root.dataset.texts)
	const url = OC.generateUrl('/apps/dissertationplanner/plan')
	const locale = document.documentElement.dataset.locale?.replace('_', '-') || undefined
	const dates = new Intl.DateTimeFormat(locale, { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' })
	let stages = []
	let saved = false

	const local = new Date()
	const today = [local.getFullYear(), local.getMonth() + 1, local.getDate()]
		.map((n) => String(n).padStart(2, '0')).join('-')

	async function request(method, body) {
		const response = await fetch(url, {
			method,
			headers: { requesttoken: OC.requestToken, 'Content-Type': 'application/json', Accept: 'application/json' },
			body: body && JSON.stringify(body),
		})
		const data = await response.json().catch(() => ({}))
		if (!response.ok) {
			throw new Error(data.message || '')
		}
		return data
	}

	function status(message, isError = false) {
		$('dp-status').textContent = message
		$('dp-status').classList.toggle('dp-error', isError)
	}

	function show(plan) {
		$('dp-start').value = plan.start || today
		$('dp-deadline').value = plan.deadline
		stages = plan.stages
		saved = plan.saved
		render()
	}

	function changed() {
		stages.forEach((stage) => { delete stage.from })
		status(saved ? text.unsaved : '')
	}

	function button(label, symbol, disabled, action) {
		const el = document.createElement('button')
		el.type = 'button'
		el.textContent = symbol
		el.title = label
		el.setAttribute('aria-label', label)
		el.disabled = disabled
		el.addEventListener('click', action)
		return el
	}

	function input(type, label, value) {
		const el = document.createElement('input')
		el.type = type
		el.setAttribute('aria-label', label)
		if (type === 'checkbox') {
			el.checked = value
		} else {
			el.value = value
		}
		return el
	}

	function move(index, by) {
		const [stage] = stages.splice(index, 1)
		stages.splice(index + by, 0, stage)
		changed()
		render()
		const buttons = $('dp-stages').children[index + by].querySelectorAll('button')
		const wanted = buttons[by < 0 ? 0 : 1]
		;(wanted.disabled ? buttons[by < 0 ? 1 : 0] : wanted).focus()
	}

	function row(stage, index) {
		const li = document.createElement('li')
		li.classList.toggle('dp-done', stage.done)

		const done = input('checkbox', `${text.done}: ${stage.name}`, stage.done)
		done.className = 'dp-check'
		done.addEventListener('change', () => {
			stage.done = done.checked
			if (saved && stages.every((s) => s.from)) {
				save()
			} else {
				render()
			}
		})

		const name = input('text', text.name, stage.name)
		name.maxLength = 100
		name.addEventListener('input', () => {
			stage.name = name.value
			status(saved ? text.unsaved : '')
		})

		const share = input('number', text.share, stage.share)
		share.min = 1
		share.max = 100
		share.addEventListener('input', () => {
			stage.share = share.valueAsNumber
			changed()
			when.textContent = ''
		})

		const when = document.createElement('span')
		when.className = 'dp-when'
		if (stage.from) {
			when.textContent = dates.formatRange(new Date(stage.from), new Date(stage.to))
				+ ' · ' + (stage.days === 1 ? text.day : text.days.replace('{n}', stage.days))
			const label = stage.done ? '' : stage.to < today ? text.late : stage.from <= today ? text.now : ''
			if (label) {
				const badge = document.createElement('strong')
				badge.textContent = label
				badge.className = label === text.late ? 'dp-late' : 'dp-now'
				when.append(' ', badge)
			}
		}

		const tools = document.createElement('span')
		tools.className = 'dp-tools'
		tools.append(
			button(`${text.up}: ${stage.name}`, '↑', index === 0, () => move(index, -1)),
			button(`${text.down}: ${stage.name}`, '↓', index === stages.length - 1, () => move(index, 1)),
			button(`${text.remove}: ${stage.name}`, '×', stages.length === 1, () => {
				stages.splice(index, 1)
				changed()
				render()
				$('dp-add').focus()
			}),
		)
		li.append(done, name, share, tools, when)
		return li
	}

	function render() {
		$('dp-stages').replaceChildren(...stages.map(row))
		$('dp-progress').textContent = text.progress
			.replace('{done}', stages.filter((s) => s.done).length)
			.replace('{total}', stages.length)
		$('dp-ics').hidden = !saved
		$('dp-reset').hidden = !saved
		$('dp-add').disabled = stages.length >= 30
	}

	async function save() {
		try {
			show(await request('PUT', {
				start: $('dp-start').value,
				deadline: $('dp-deadline').value,
				stages: stages.map(({ name, share, done }) => ({ name, share, done })),
			}))
			status(text.saved)
		} catch (error) {
			status(error.message || text.failed, true)
		}
	}

	$('dp-form').addEventListener('submit', (event) => {
		event.preventDefault()
		save()
	})
	for (const id of ['dp-start', 'dp-deadline']) {
		$(id).addEventListener('change', () => {
			changed()
			render()
		})
	}
	$('dp-add').addEventListener('click', () => {
		stages.push({ name: text.newStage, share: 10, done: false })
		changed()
		render()
		$('dp-stages').lastElementChild.querySelector('input[type=text]').select()
	})
	$('dp-ics').href = `${url}.ics`
	$('dp-dialog-text').textContent = text.confirm
	$('dp-keep').textContent = text.cancel
	$('dp-delete').textContent = text.delete
	$('dp-reset').addEventListener('click', () => $('dp-dialog').showModal())
	$('dp-keep').addEventListener('click', () => $('dp-dialog').close())
	$('dp-delete').addEventListener('click', async () => {
		$('dp-dialog').close()
		try {
			show(await request('DELETE'))
			status('')
		} catch {
			status(text.failed, true)
		}
	})

	request('GET').then(show).catch(() => status(text.loadFailed, true))
})
