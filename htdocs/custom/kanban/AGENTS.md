# Kanban module agent instructions

## First step

Read `agent-docs/MODULE_CONTEXT.md` before changing module code.

## Scope and standards

This is an external Dolibarr module; do not modify Dolibarr core. Follow the [shared Thrive rules](../../../../_ai-development/AGENTS.md) and [development standards](../../../../_ai-development/docs/DEVELOPMENT_STANDARDS.md). Keep all database reads and writes in the Dolibarr DB abstraction, scope data by entity, escape output, and include CSRF tokens in write forms and AJAX requests.

## Verification

Update the module context and test cases with behaviour changes. Run PHP lint, JavaScript syntax checks, module PHPUnit and browser tests where the environment supports them, and the shared documentation validator before delivery.
