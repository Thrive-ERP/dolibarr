# kanban — module brain

## Purpose

Provides a custom Kanban workflow layer for operations and sales teams, initially on customer Sales Orders. Buckets are separate from Dolibarr statuses; administrators configure columns and simple status rules, while users with the relevant write rights may manually pin an order in a bucket.

## Architecture & durable decisions

- Store bucket definitions, status rules, and current assignments in separate entity-scoped tables; these are custom relationships and must not add fields to core order tables.
- Use a small service class, an order-list hook, and order lifecycle triggers without copying core pages. Use the existing `Commande` list/card routes and core action-communication class for agenda logging.
- Manual assignments override configured status rules. Rule priorities are ascending and only the allowlisted order status field is evaluated.
- Initial implementation is intentionally Sales-Order-only; other element adapters and linked-document rules need separate, tested extensions.

## Requirements log

### 2026-12-23 — configurable Sales Order Kanban

- **Demand:** Add a reusable custom Kanban module with configurable buckets, automatic placement rules, and manual moves, starting with Sales Orders.
- **Persona / flow:** Sales, production, and operations users review the order pipeline and move orders between operational stages without changing Dolibarr order status.
- **Decision:** Custom module `kanban` with entity-scoped bucket/rule/assignment tables; `orderlist` hook adds the view toggle; separate board page preserves standard order cards; AJAX write checks module and Sales Order rights and CSRF; ActionComm logs manual moves. Use core DB, entity, escaping, pricing, and action-communication APIs.
- **Scenarios handled:** Multiple buckets; unique code per entity and order type; order status priority rules; order lifecycle trigger re-evaluation; order-delete cleanup; inactive buckets; WIP warnings; no-bucket guidance; manual pinning; cross-entity scoping; external-user third-party scoping; concurrent moves serialize on the order; moving records before bucket deletion; tablet selector as an alternative to drag.
- **Deferred:** Linked invoice/payment/shipment rules; scheduled re-evaluation; AND/OR rule groups; all existing list filters and export columns; board counters across all rows rather than the current page; group-based bucket permissions; final-bucket aging; module adapters beyond Sales Orders; REST endpoints and view preference persistence.
- **Out of scope:** Changing Dolibarr order status, so operational buckets remain an independent workflow layer.
- **Status:** Built; PHP lint, JavaScript/Python syntax checks, documentation validation, and the security/dead-code audits passed. PHPUnit and browser tests could not run because PHPUnit, pytest, and Playwright are unavailable; live DB/UI behavior remains unverified.
- **Follow-ups:** Verify the agenda action type and module runtime; decide which linked-object rule types and object adapters to implement next.

## Known gaps

- This first increment is not the complete multi-module workflow; it establishes Sales Order buckets and direct status rules only.
- Current list-to-board transfer supports a reference filter; Dolibarr's remaining list filters are not yet propagated.
- No local browser/DB flow has confirmed module activation, table installation, trigger re-evaluation, AJAX moves, or agenda events.
