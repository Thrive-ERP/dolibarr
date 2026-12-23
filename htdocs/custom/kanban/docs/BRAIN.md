# kanban — module brain

## Purpose

Provides a custom Kanban workflow layer for operations and sales teams, initially on customer Sales Orders. Buckets are separate from Dolibarr statuses; administrators configure columns and simple status rules, while users with the relevant write rights may manually pin an order in a bucket.

## Architecture & durable decisions

- Store bucket definitions, status rules, and current assignments in separate entity-scoped tables; these are custom relationships and must not add fields to core order tables.
- Use a small service class, an order-list hook, order/linked-document triggers, and a scheduled fallback without copying core pages. Use the existing `Commande` list/card routes and core action-communication class for agenda logging.
- Rule priorities are ascending. The supported Sales Order rule sources are direct order status, linked invoice status/payment state, and linked shipment status; each source is allowlisted and no SQL expression is stored.
- The board and current bucket administration remain intentionally Sales-Order-only; other element adapters need separate, tested extensions.

## Requirements log

### 2026-12-23 — configurable Sales Order Kanban

- **Demand:** Add a reusable custom Kanban module with configurable buckets, automatic placement rules, and manual moves, starting with Sales Orders.
- **Persona / flow:** Sales, production, and operations users review the order pipeline and move orders between operational stages without changing Dolibarr order status.
- **Decision:** Custom module `kanban` with entity-scoped bucket/rule/assignment tables; `orderlist` hook adds the view toggle; separate board page preserves standard order cards; AJAX write checks module and Sales Order rights and CSRF; ActionComm logs manual moves. Use core DB, entity, escaping, pricing, and action-communication APIs.
- **Scenarios handled:** Multiple buckets; unique code per entity and order type; order and linked-object status rules; lifecycle trigger re-evaluation and scheduled fallback; order-delete cleanup; inactive buckets; WIP warnings; no-bucket guidance; configurable manual pinning; cross-entity scoping; external-user third-party scoping; concurrent moves serialize on the order; moving records before bucket deletion; drag-to-reorder; supported Sales Order list filters; tablet selector; move and agenda event share transaction outcome.
- **Deferred (initial increment):** Scheduled re-evaluation; AND/OR rule groups; all existing list filters and export columns; board counters across all rows rather than the current page; group-based bucket permissions; final-bucket aging; module adapters beyond Sales Orders; REST endpoints and view preference persistence.
- **Out of scope:** Changing Dolibarr order status, so operational buckets remain an independent workflow layer.
- **Status:** Review-round code built; PHP and JavaScript syntax checks pass. PHPUnit/browser tests and live DB/UI/cron/trigger behavior could not be exercised in this environment.
- **Follow-ups:** Add additional native list adapters and per-module view persistence only after confirming the supported-module scope; filters outside the implemented order-list allowlist remain open.

## Known gaps

- This first increment remains Sales-Order-only; no per-user/per-module view preference or other native list adapter is implemented.
- The Sales Order board supports reference, global search, record ID, customer, project reference, status, sales representative, billed flag, and order-date filters; filters outside this allowlist (for example delivery date, warehouse, categories, and extrafields) are not yet propagated.
- No local browser/DB flow has confirmed module activation, table installation, trigger re-evaluation, AJAX moves, or agenda events.

## Review round 1 (2026-12-23)

- Existing English translations already define every key cited by FILE-18; keep the verified file rather than duplicating keys.
- Rule sources include linked invoice status, invoice paid state, and linked shipment status. Related `BILL_*` and `SHIPPING_*` events now re-evaluate linked orders; a scheduled current-entity job repairs missed event processing.
- Preserve manual placements only when the module's manual-override setting is enabled; persist bucket reordering and carry list filters to the board.
- A manual move and its required agenda event must succeed or fail together. Reuse Dolibarr transactions and `ActionComm`.
- Generated archives, temporary files, dependencies, and upload data are build/runtime output, not source deliverables.
- Added allowlisted `invoice_status`, `invoice_paid`, and `shipment_status` rule sources, evaluated against linked invoices and shipments during order re-evaluation; legacy `fk_statut` rules remain supported.
- The board now batch-loads linked invoice status/payment and shipment status for each visible order, then applies the same status-rule resolver without an N+1 query.
- Date filters use the native Dolibarr `Form::selectDate()` widgets and retain their day/month/year filter parameters.
- Rule input uses the no-HTML request filter and a strict `=` / `!=` allowlist before persistence.
- Scheduled rechecks use a per-entity rowid cursor and a maximum 200-order batch; the cursor wraps after the final batch and does not advance when any order recheck fails.
- F1–F34 and F50–F56 are false positives: every cited key is present in `langs/en_US/kanban.lang`. F35–F36 are false positives: the cited packaging script/config are tracked source, while generated archives/dependencies/uploads are intentionally not committed. F40 is a false positive: line 51 is the CSS `@media` rule, not PHP error suppression; the main include remains unsuppressed.
- **Status:** F57–F61 are built; changed PHP files pass syntax checks and isolated PHP smoke checks pass for linked-value batching, operator allowlisting, and bounded cron query construction. Focused PHPUnit tests were added, but the PHPUnit run is blocked by the missing shared Thrive bootstrap; browser/live DB/UI/cron behavior remains unverified. F45 remains open: the board is Sales-Order-only and per-module view preference is not persisted.
- **Open:** Confirm native/custom adapter scope before implementing cross-module list links, per-user view selection, and object-specific permissions. Non-order filters such as delivery date, warehouse, categories, and extrafields remain unsupported.
