# Dissertation Planner

A Nextcloud app that turns a start date and a submission date into a stage-by-stage timetable for a dissertation or thesis.

![The planner showing eight stages with dates](img/screenshot.png)

- Starts from eight common stages that you can rename, reorder, add to or remove
- Shares the days between stages in proportion to a number you choose for each
- Marks the stage that is due now and any that are overdue
- Exports the timetable as an `.ics` file for Nextcloud Calendar or another calendar app

Each person's plan is private, stored in their user settings on your server, and never sent elsewhere. The suggested shares are a starting point: check your own department's deadlines.

## Requirements

Nextcloud 33 to 35. Tested on 35.0.4. There is no build step and there are no dependencies.

## Install from source

Place this folder in your server's `apps` or `custom_apps` directory as `dissertationplanner`, then run:

```
php occ app:enable dissertationplanner
```

## Tests

The unit tests cover the date calculation, input checks and calendar export. From a Nextcloud development checkout:

```
phpunit --bootstrap tests/bootstrap.php apps/dissertationplanner/tests/unit
```

## AI assistance

This app was written with help from an AI coding assistant.

## Author and licence

Jonathan Naylor, [The Academic Papers UK](https://www.theacademicpapers.co.uk/). Licensed under AGPL-3.0-or-later.
