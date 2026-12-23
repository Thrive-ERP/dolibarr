# Contributing

## Documentation

Keep `MODULE_CONTEXT.md`, `TEST_CASES.md`, and this guide in sync with behaviour, permissions, schema, and configuration changes. Do not remove or renumber existing `TC-*` identifiers.

## Test

Run the module's shared PHPUnit and Playwright checks with `bash ../_ai-development/scripts/run-tests.sh` from the module root. PHP files must pass `php -l`; JavaScript must pass `node --check`. Tests create records with Dolibarr classes and must not rely on seed-data files.
