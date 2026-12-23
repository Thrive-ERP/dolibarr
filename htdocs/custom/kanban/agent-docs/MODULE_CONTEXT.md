# Thrive Kanban module context

Last verified: 2026-12-23

Implementation decisions, requirement status, and known gaps are recorded in [the module brain](../docs/BRAIN.md).

## File map

- `core/modules/modKanban.class.php`: module descriptor, permissions, order-list hook registration and table installation.
- `core/triggers/interface_99_modKanban_Kanban.class.php`: reevaluates status rules on Sales Order lifecycle events and clears assignments on deletion.
- `class/kanbanservice.class.php`: entity-scoped bucket/rule/assignment queries and move logging.
- `class/actions_kanban.class.php`: adds the List / Kanban toggle to the Sales Order list.
- `kanbanindex.php`: paginated Sales Order board.
- `admin/setup.php`: administrator bucket and status-rule configuration.
- `ajax/move.php`: CSRF-protected manual move endpoint.
- `sql/llx_kanban_*.sql`: bucket, rule and record assignment schema, plus indexes.
- `js/kanban.js`, `css/kanban.css.php`: drag/touch interactions and responsive board presentation.

## Database

`llx_kanban_bucket` stores entity-scoped bucket definitions. `llx_kanban_rule` stores status equality rules and priority. `llx_kanban_record_bucket` stores current automatic/manual assignments and the actor/time; its unique key permits one current bucket per entity, element type and record. Module activation installs the tables; deactivation intentionally keeps data.

## Permissions

Board viewing uses the standard `commande:lire` right. Manual moves require `commande:creer` and the module `kanban:board:write` right. Bucket/rule administration is restricted to Dolibarr administrators. External users are restricted to their own third party's orders.

## Config

There are no module constants. Administrators configure bucket labels, codes, order, palette colour, active state, WIP limit, and status match rules in `admin/setup.php`. The supported type is `commande` (Sales Order). `ORDER_CREATE`, `ORDER_MODIFY`, `ORDER_VALIDATE`, `ORDER_UNVALIDATE`, `ORDER_CANCEL`, `ORDER_CLOSE`, and `ORDER_REOPEN` re-evaluate automatic rules; `ORDER_DELETE` removes the record-bucket row.
