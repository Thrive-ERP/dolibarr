# Test cases

## Quick reference

| ID | Behaviour | Automated test |
|---|---|---|
| TC-KANBAN-001 | First matching status rule wins in priority order; unsupported rules are ignored. | `testTcKanban001HighestPriorityStatusMatchWins` |
| TC-KANBAN-004 | Linked invoice state/payment and shipment state conditions resolve to buckets. | `testTcKanban004LinkedInvoiceAndShipmentConditionsMatch` |
| TC-KANBAN-005 | Record ID, status, and order-date filters apply to board results. | `testTcKanban005OrderListFiltersApplyToBoardQuery` |
| TC-KANBAN-006 | Search-all applies to board results. | `testTcKanban006SearchAllFilterAppliesToBoardQuery` |
| TC-KANBAN-007 | Drag order updates bucket sort positions. | `testTcKanban007BucketOrderCanBeRearranged` |
| TC-KANBAN-008 | Scheduled reevaluation follows the Dolibarr cron success convention. | `testTcKanban008ScheduledReevaluationReturnsSuccess` |
| TC-KANBAN-009 | Invoice/payment and shipment changes re-evaluate linked orders; cron repairs missed events. | Manual runtime check (live cron unavailable) |
| TC-KANBAN-002 | The Sales Order Kanban page renders for a logged-in user. | `test_tc_kanban_002_board_page_renders` |
| TC-KANBAN-003 | Setup is restricted to administrators. | `test_tc_kanban_003_setup_is_admin_only` |
| TC-CORE-001 | A manual move changes only the Kanban assignment, not the Dolibarr order status. | `testTcCore001ManualMoveDoesNotChangeOrderStatus` |
| TC-CORE-002 | Status rules assign orders automatically, and their assignments can be cleared. | `testTcCore002BucketRuleAndOrderQueries` |
| TC-CORE-003 | The order-list hook ignores contexts other than supported lists. | `testTcCore003OrderListHookIgnoresOtherContexts` |

## TC-KANBAN-001 — Status rule priority

**Steps:**
1. Provide multiple status rules with the same matching status and different priorities.
2. Resolve a record with that status.
**Expected:** the matching bucket with the lowest numeric priority wins; unsupported fields are ignored.

## TC-KANBAN-002 — Board page

**Steps:**
1. Sign in as a user with Sales Order read access and open the Kanban board.
**Expected:** the translated Sales Order Kanban title and either configured buckets or the no-bucket guidance are visible.

## TC-KANBAN-003 — Setup requires administrator rights

**Steps:**
1. Sign in as a non-administrator and open the Kanban setup page.
**Expected:** Dolibarr denies access.

## TC-CORE-001 — Manual assignment is separate from order status

**Steps:**
1. Create a customer order and an active Kanban bucket.
2. Move the order to that bucket.
**Expected:** the assignment is manual and the Dolibarr order status is unchanged.

## TC-CORE-002 — Automatic status assignment and cleanup

**Steps:**
1. Create a bucket and a status rule for the draft status.
2. Resolve a draft order and read orders filtered by its reference; re-evaluate the order's status.
**Expected:** the matching automatic assignment is stored, then the rule and assignment are removed before deleting the bucket.

## TC-CORE-003 — Hook context guard

**Steps:**
1. Call the order-list hook with an unrelated list/card context.
**Expected:** the hook returns zero and emits no HTML.

## TC-KANBAN-008 — Scheduled reevaluation

**Steps:**
1. Run `KanbanCron::recheckAssignments()` with the Kanban module enabled.
**Expected:** all current-entity Sales Orders are re-evaluated, and the method returns zero for Dolibarr cron success.

## TC-KANBAN-009 — Related-object triggers and cron repair

**Steps:**
1. Configure a Sales Order bucket rule for linked invoice paid state or linked shipment state.
2. Link a validated Sales Order to an invoice/shipment, then change payment or shipment lifecycle state.
3. Confirm the related trigger updates the assignment, then run the registered Kanban re-evaluation cron job.
**Expected:** assignments reflect the linked state; missed trigger processing is repaired by the cron job. Re-activate Kanban after installing the descriptor change so the cron job is registered.

