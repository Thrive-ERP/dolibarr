# Thrive Kanban module context

Last verified: 2026-12-23

Implementation decisions, requirement status, and known gaps are recorded in [the module brain](../docs/BRAIN.md).

## File map

- `core/modules/modKanban.class.php`: module descriptor, permissions, list-hook registration, cron registration, settings and table installation.
- `core/triggers/interface_99_modKanban_Kanban.class.php`: reevaluates rules on Sales Order, linked invoice/payment and shipment lifecycle events; clears assignments on order deletion.
- `class/kanbancron.class.php`: scheduled current-entity Sales Order rule re-evaluation fallback.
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

`KANBAN_MANUAL_ASSIGNMENT_OVERRIDE` controls whether manual assignments remain pinned during automatic re-evaluation; its default is enabled for compatibility. Administrators configure bucket labels, codes, order, palette colour, active state, WIP limit, override behavior, and status rules in `admin/setup.php`. Sales Order rules may match the order's direct status, linked invoice status/payment state, or linked shipment status. The board batch-loads linked invoice and shipment conditions for the current page before resolving columns. The board remains Sales-Order-only. `ORDER_*`, `BILL_*`, and `SHIPPING_*` lifecycle events re-evaluate linked assignments, and the registered cron job provides a bounded, cursor-based scheduled fallback. Re-activate the module to register the new cron job and seed the setting.
