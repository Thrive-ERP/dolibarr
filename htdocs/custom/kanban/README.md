# Thrive Kanban for Dolibarr

Thrive Kanban adds configurable workflow buckets to Sales Orders without changing Dolibarr order statuses. Administrators define ordered, coloured buckets, optional work-in-progress limits, and status-based automatic placement rules. Users with order read access can view the board; users with order creation rights and the Kanban move right can manually move orders by drag-and-drop or the touch-friendly bucket selector. Manual moves are pinned and recorded as agenda events; automatic status rules are checked on order lifecycle triggers and when the board is viewed.

The first release supports customer Sales Orders. The storage and service layer are entity-scoped; adapters for proposals, supplier orders, projects, tickets, interventions, invoices, third parties, and custom objects are follow-up work.

## Installation

Install the module in `htdocs/custom/kanban`, then go to **Home → Setup → Modules** and enable **Kanban**. Activation creates the bucket, rule, and record-bucket tables. Module deactivation preserves this configuration and assignment data.

## Permissions / setup

An administrator configures Sales Order buckets and status rules at **Setup → Modules → Kanban → Setup**. Grant the **Move records between Kanban buckets** right and the standard Sales Order create right to users who may drag or manually move records. The board requires the standard Sales Order read right. Configure at least one active bucket before using the Kanban view.

## Current scope

Automatic rules currently match Sales Order status values. Priority is ascending (lower number wins); a manual bucket assignment overrides automatic rules. Linked invoice/shipment rules, scheduled re-evaluation, arbitrary AND/OR rule groups, list-export integration, group-based bucket permissions, final-bucket aging, saved view preferences, and other object adapters are not included yet.
