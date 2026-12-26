# Contributing

## PHPStan baseline

`core/components/tickets3/phpstan-baseline.neon` records existing level-5 findings so CI stays green.

If a pull request changes a file that appears in the baseline, remove the baseline entries for that file when the change closes those findings. Do not leave a fixed error ignored.

After the cleanup, `composer phpstan` in `core/components/tickets3` must stay green. `reportUnmatchedIgnoredErrors` is on, so a leftover ignore for a finding that no longer exists fails the check.

Do not regenerate the whole baseline to hide a new error. Fix the code, or add a targeted ignore only when the finding is a known stub gap.
