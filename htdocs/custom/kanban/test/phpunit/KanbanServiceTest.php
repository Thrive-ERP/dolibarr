<?php

require_once __DIR__.'/../../class/kanbanservice.class.php';
require_once __DIR__.'/../../class/kanbancron.class.php';
require_once DOL_DOCUMENT_ROOT.'/commande/class/commande.class.php';
require_once DOL_DOCUMENT_ROOT.'/societe/class/societe.class.php';
require_once __DIR__.'/../../class/actions_kanban.class.php';

/**
 * Minimal query result stub for linked-condition batch tests.
 */
class KanbanLinkedValuesDbStub
{
	/** @var array<int,string> */
	public $queries = array();

	/**
	 * @param string $sql Query text.
	 * @return object
	 */
	public function query($sql)
	{
		$this->queries[] = $sql;
		if (strpos($sql, 'facture') !== false) {
			$rows = array(
				(object) array('fk_order' => 101, 'fk_statut' => 2, 'paye' => 0),
				(object) array('fk_order' => 101, 'fk_statut' => 3, 'paye' => 1),
				(object) array('fk_order' => 202, 'fk_statut' => 2, 'paye' => 0),
			);
		} else {
			$rows = array(
				(object) array('fk_order' => 101, 'fk_statut' => 2),
				(object) array('fk_order' => 202, 'fk_statut' => 1),
			);
		}
		return (object) array('rows' => $rows);
	}

	/**
	 * @param object $result Query result.
	 * @return object|false
	 */
	public function fetch_object($result)
	{
		return array_shift($result->rows);
	}

	/**
	 * @param object $result Query result.
	 * @return void
	 */
	public function free($result)
	{
	}
}

/**
 * Minimal database stub for cron keyset query construction.
 */
class KanbanCronQueryDbStub
{
	/**
	 * @param int $limit Maximum rows.
	 * @param int $offset Offset.
	 * @return string
	 */
	public function plimit($limit, $offset = 0)
	{
		return ' LIMIT '.((int) $limit).' OFFSET '.((int) $offset);
	}
}

/**
 * Tests for Kanban bucket resolution.
 */
class KanbanServiceTest extends ThriveTestCase
{
	/**
	 * Lower priority number wins and unrelated condition types do not match.
	 *
	 * @return void
	 */
	public function testTcKanban001HighestPriorityStatusMatchWins(): void
	{
		$service = new KanbanService(null, 1);
		$rules = array(
			(object) array('field_name' => 'fk_statut', 'rule_operator' => '=', 'rule_value' => '3', 'priority' => 10, 'rowid' => 1, 'fk_bucket' => 30),
			(object) array('field_name' => 'fk_statut', 'rule_operator' => '=', 'rule_value' => '3', 'priority' => 2, 'rowid' => 2, 'fk_bucket' => 20),
			(object) array('field_name' => 'arbitrary_sql', 'rule_operator' => '=', 'rule_value' => '3', 'priority' => 0, 'rowid' => 3, 'fk_bucket' => 99),
		);

		$this->assertSame(20, $service->resolveStatusRule(3, $rules));
		$this->assertSame(0, $service->resolveStatusRule(1, $rules));
	}

	/**
	 * Linked invoice payment/status and shipment conditions participate in rule resolution.
	 *
	 * @return void
	 */
	public function testTcKanban004LinkedInvoiceAndShipmentConditionsMatch(): void
	{
		$service = new KanbanService(null, 1);
		$rules = array(
			(object) array('field_name' => 'invoice_paid', 'rule_operator' => '=', 'rule_value' => '1', 'priority' => 1, 'rowid' => 1, 'fk_bucket' => 20),
			(object) array('field_name' => 'shipment_status', 'rule_operator' => '=', 'rule_value' => '2', 'priority' => 2, 'rowid' => 2, 'fk_bucket' => 30),
			(object) array('field_name' => 'invoice_status', 'rule_operator' => '=', 'rule_value' => '3', 'priority' => 3, 'rowid' => 3, 'fk_bucket' => 40),
		);
		$linkedValues = array(
			'invoice_status' => array('2', '3'),
			'invoice_paid' => array('0', '1'),
			'shipment_status' => array('2'),
		);

		$this->assertSame(20, $service->resolveStatusRule(1, $rules, $linkedValues));
		$this->assertSame(30, $service->resolveStatusRule(1, array($rules[1]), $linkedValues));
		$this->assertSame(40, $service->resolveStatusRule(1, array($rules[2]), $linkedValues));
		$this->assertSame(0, $service->resolveStatusRule(1, $rules, array()));
	}

	/**
	 * Linked condition values for all visible orders are loaded in a fixed number of queries.
	 *
	 * @return void
	 */
	public function testTcKanban010LinkedConditionsAreBatchLoadedForBoardOrders(): void
	{
		$db = new KanbanLinkedValuesDbStub();
		$service = new KanbanService($db, 7);
		$valuesByOrder = $service->fetchLinkedConditionValuesForOrders(array(
			(object) array('rowid' => 101),
			(object) array('rowid' => 202),
		));

		$this->assertCount(2, $db->queries);
		$this->assertStringContainsString('IN (101,202)', $db->queries[0]);
		$this->assertStringContainsString('IN (101,202)', $db->queries[1]);
		$this->assertSame(array('2', '3'), $valuesByOrder[101]['invoice_status']);
		$this->assertSame(array('0', '1'), $valuesByOrder[101]['invoice_paid']);
		$this->assertSame(array('2'), $valuesByOrder[101]['shipment_status']);
		$this->assertSame(array('2'), $valuesByOrder[202]['invoice_status']);
		$this->assertSame(array('1'), $valuesByOrder[202]['shipment_status']);
		$rules = array((object) array(
			'field_name' => 'invoice_paid',
			'rule_operator' => '=',
			'rule_value' => '1',
			'priority' => 1,
			'rowid' => 1,
			'fk_bucket' => 20,
		));
		$this->assertSame(20, $service->resolveStatusRule(1, $rules, $valuesByOrder[101]));
	}

	/**
	 * Only supported comparison operators pass the rule operator allowlist.
	 *
	 * @return void
	 */
	public function testTcKanban011RuleOperatorFilterPreservesSupportedOperators(): void
	{
		$this->assertSame('!=', KanbanService::filterRuleOperator('!='));
		$this->assertSame('=', KanbanService::filterRuleOperator('='));
		$this->assertSame('', KanbanService::filterRuleOperator('<>'));
	}

	/**
	 * Cron keyset queries are entity-scoped and capped to one fixed-size batch.
	 *
	 * @return void
	 */
	public function testTcKanban012ScheduledReevaluationQueryIsBounded(): void
	{
		$cron = new KanbanCron(new KanbanCronQueryDbStub());
		$sql = $cron->buildOrderBatchQuery(7, 123);

		$this->assertStringContainsString('entity = 7', $sql);
		$this->assertStringContainsString('rowid > 123', $sql);
		$this->assertStringContainsString('LIMIT 200', $sql);
	}

	/**
	 * The Kanban board query applies the same status, record, and date filters as the order list.
	 *
	 * @return void
	 */
	public function testTcKanban005OrderListFiltersApplyToBoardQuery(): void
	{
		global $db, $user, $conf;
		$this->requireModule('kanban');
		$order = $this->createTestOrder($db, $user);
		$service = new KanbanService($db, $conf->entity);
		$orders = $service->fetchOrders(20, 0, '', 0, array(
			'search_id' => $order->id,
			'search_status' => '0',
			'date_start' => $order->date_commande - 60,
			'date_end' => $order->date_commande + 60,
		));

		$this->assertCount(1, $orders);
		$this->assertSame((int) $order->id, (int) $orders[0]->rowid);
	}

	/**
	 * Search-all on the board searches both the native order reference and linked customer name.
	 *
	 * @return void
	 */
	public function testTcKanban006SearchAllFilterAppliesToBoardQuery(): void
	{
		global $db, $user, $conf;
		$this->requireModule('kanban');
		$order = $this->createTestOrder($db, $user);
		$service = new KanbanService($db, $conf->entity);
		$orders = $service->fetchOrders(20, 0, '', 0, array('search_all' => $order->ref));

		$this->assertNotEmpty($orders);
		$this->assertSame((int) $order->id, (int) $orders[0]->rowid);
	}

	/**
	 * Bucket drag order is persisted and reflected by the setup query.
	 *
	 * @return void
	 */
	public function testTcKanban007BucketOrderCanBeRearranged(): void
	{
		global $db, $conf;
		$this->requireModule('kanban');
		$service = new KanbanService($db, $conf->entity);
		$codeA = 'sorta_'.bin2hex(random_bytes(4));
		$codeB = 'sortb_'.bin2hex(random_bytes(4));
		$this->assertGreaterThan(0, $service->saveBucket(0, $codeA, 'Sort A', '#3478c8', 10, 0, 1));
		$this->assertGreaterThan(0, $service->saveBucket(0, $codeB, 'Sort B', '#32936f', 20, 0, 1));
		$buckets = $service->fetchAllBuckets();
		$originalOrder = array_map(function ($bucket) {
			return (int) $bucket->rowid;
		}, $buckets);
		$idA = $this->findBucketId($buckets, $codeA);
		$idB = $this->findBucketId($buckets, $codeB);
		$newOrder = array_values(array_filter($originalOrder, function ($id) use ($idA, $idB) {
			return $id !== $idA && $id !== $idB;
		}));
		$newOrder[] = $idB;
		$newOrder[] = $idA;

		$this->assertSame(1, $service->reorderBuckets($newOrder));
		$reordered = $service->fetchAllBuckets();
		$positionByCode = array();
		foreach ($reordered as $position => $bucket) {
			$positionByCode[$bucket->code] = $position;
		}
		$this->assertLessThan($positionByCode[$codeA], $positionByCode[$codeB]);
		$this->assertSame(1, $service->reorderBuckets($originalOrder));
		$this->assertGreaterThan(0, $service->deleteBucket($idA, 0));
		$this->assertGreaterThan(0, $service->deleteBucket($idB, 0));
	}

	/**
	 * The scheduled reevaluation method follows Dolibarr's zero-on-success cron convention.
	 *
	 * @return void
	 */
	public function testTcKanban008ScheduledReevaluationReturnsSuccess(): void
	{
		global $db;
		$this->requireModule('kanban');
		$cron = new KanbanCron($db);

		$this->assertSame(0, $cron->recheckAssignments());
	}

	/**
	 * Moving an order stores a manual assignment without changing its Dolibarr status.
	 *
	 * @return void
	 */
	public function testTcCore001ManualMoveDoesNotChangeOrderStatus(): void
	{
		global $db, $user, $conf;
		$this->requireModule('kanban');
		$order = $this->createTestOrder($db, $user);
		$service = new KanbanService($db, $conf->entity);
		$code = 'move_'.bin2hex(random_bytes(4));
		$this->assertGreaterThan(0, $service->saveBucket(0, $code, 'Manual move test', '#3478c8', 10, 0, 1));

		$bucketId = $this->findBucketId($service->fetchAllBuckets(), $code);
		$this->assertGreaterThan(0, $bucketId);
		$this->assertIsArray($service->moveOrder($order->id, $bucketId, $user->id));
		$assignment = $service->fetchAssignment($order->id);
		$this->assertSame($bucketId, (int) $assignment->fk_bucket);
		$this->assertSame('manual', $assignment->source);
		$this->assertGreaterThan(0, $order->fetch($order->id));
		$this->assertSame(0, (int) $order->statut);
		$sql = "SELECT rowid FROM ".MAIN_DB_PREFIX."actioncomm WHERE fk_element = ".((int) $order->id);
		$sql .= " AND elementtype = 'order' AND label LIKE 'Kanban moved from%' AND entity = ".((int) $conf->entity);
		$result = $db->query($sql);
		$this->assertNotFalse($result);
		$this->assertGreaterThan(0, $db->num_rows($result), 'A successful move must persist its required agenda event');
		$db->free($result);
	}

	/**
	 * Entity-owned buckets, rules, and assignments can be created, read, and removed.
	 *
	 * @return void
	 */
	public function testTcCore002BucketRuleAndOrderQueries(): void
	{
		global $db, $user, $conf;
		$this->requireModule('kanban');
		$order = $this->createTestOrder($db, $user);
		$service = new KanbanService($db, $conf->entity);
		$code = 'rule_'.bin2hex(random_bytes(4));
		$this->assertGreaterThan(0, $service->saveBucket(0, $code, 'Rule test', '#32936f', 20, 3, 1));
		$bucketId = $this->findBucketId($service->fetchBuckets('commande'), $code);
		$this->assertGreaterThan(0, $bucketId);
		$this->assertGreaterThan(0, $service->saveStatusRule($bucketId, 0, 1));
		$rules = $service->fetchRules();
		$this->assertSame($bucketId, $service->resolveStatusRule(0, $rules));
		$this->assertArrayHasKey($bucketId, $service->fetchAllBucketRules());
		$this->assertNotEmpty($service->fetchOrders(20, 0, $order->ref));
		$this->assertSame(1, $service->recheckOrderStatus($order->id));
		$this->assertSame('auto', $service->fetchAssignment($order->id)->source);

		$groupedRules = $service->fetchAllBucketRules();
		$this->assertGreaterThan(0, $service->deleteRule($groupedRules[$bucketId][0]->rowid));
		$this->assertGreaterThan(0, $service->deleteOrderAssignment($order->id));
		$this->assertGreaterThan(0, $service->deleteBucket($bucketId, 0));
	}

	/**
	 * The order-list hook ignores contexts other than the Sales Order list.
	 *
	 * @return void
	 */
	public function testTcCore003OrderListHookIgnoresOtherContexts(): void
	{
		$hook = new ActionsKanban();
		$parameters = array('currentcontext' => 'invoicecard');
		$object = new stdClass();
		$action = '';

		$this->assertSame(0, $hook->printFieldPreListTitle($parameters, $object, $action, null));
		$this->assertSame('', $hook->resprints);
	}

	/**
	 * Create a persisted customer order using Dolibarr's own classes.
	 *
	 * @param DoliDB $db Database handler.
	 * @param User $user Current test user.
	 * @return Commande
	 */
	private function createTestOrder($db, $user)
	{
		$company = new Societe($db);
		$company->name = 'Kanban PHPUnit '.bin2hex(random_bytes(4));
		$company->client = 1;
		$company->code_client = 'KB'.strtoupper(bin2hex(random_bytes(5)));
		$companyId = $company->create($user);
		$this->assertGreaterThan(0, $companyId, $company->error);

		$order = new Commande($db);
		$order->socid = $companyId;
		$order->date_commande = dol_now();
		$order->date = dol_now();
		$orderId = $order->create($user);
		$this->assertGreaterThan(0, $orderId, $order->error);
		return $order;
	}

	/**
	 * Find a bucket from public service output, avoiding direct test SQL.
	 *
	 * @param array<int,object> $buckets Buckets returned by the service.
	 * @param string $code Unique code.
	 * @return int
	 */
	private function findBucketId($buckets, $code)
	{
		foreach ($buckets as $bucket) {
			if ($bucket->code === $code) {
				return (int) $bucket->rowid;
			}
		}
		return 0;
	}
}
