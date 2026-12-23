# Test cases

## Quick reference

| ID | Behaviour | Automated test |
|---|---|---|
| TC-KANBAN-001 | First matching status rule wins in priority order; non-status rules are ignored. | `testTcKanban001HighestPriorityStatusMatchWins` |
| TC-KANBAN-002 | The Sales Order Kanban page renders for a logged-in user. | `test_tc_kanban_002_board_page_renders` |
| TC-KANBAN-003 | Setup is restricted to administrators. | `test_tc_kanban_003_setup_is_admin_only` |
| TC-CORE-001 | A manual move changes only the Kanban assignment, not the Dolibarr order status. | `testTcCore001ManualMoveDoesNotChangeOrderStatus` |
| TC-CORE-002 | Status rules assign orders automatically, and their assignments can be cleared. | `testTcCore002BucketRuleAndOrderQueries` |
| TC-CORE-003 | The order-list hook ignores contexts other than the Sales Order list. | `testTcCore003OrderListHookIgnoresOtherContexts` |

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

