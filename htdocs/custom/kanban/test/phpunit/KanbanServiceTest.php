<?php

require_once __DIR__.'/../../class/kanbanservice.class.php';
require_once DOL_DOCUMENT_ROOT.'/commande/class/commande.class.php';
require_once DOL_DOCUMENT_ROOT.'/societe/class/societe.class.php';
require_once __DIR__.'/../../class/actions_kanban.class.php';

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
