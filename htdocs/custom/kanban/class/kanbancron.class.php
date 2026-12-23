<?php
/* Copyright (C) 2026 Thrive ERP */

require_once __DIR__.'/kanbanservice.class.php';

/**
 * Repair automatic Kanban placements that may have missed an object trigger.
 */
class KanbanCron
{
	private const RECHECK_BATCH_SIZE = 200;

	/** @var DoliDB Database handler. */
	private $db;
	/** @var int Entity selected by the scheduler. */
	public $entity = 0;

	/**
	 * @param DoliDB $db Database handler.
	 */
	public function __construct($db)
	{
		$this->db = $db;
	}

	/**
	 * Re-evaluate current-entity Sales Orders against all active rules.
	 *
	 * @return int Zero on success, -1 on failure (Dolibarr cron convention).
	 */
	public function recheckAssignments()
	{
		global $conf;

		if (!isModEnabled('kanban')) {
			return 0;
		}
		$entity = ($this->entity > 0 ? (int) $this->entity : (int) $conf->entity);
		$cursor = getDolGlobalInt('KANBAN_CRON_LAST_ORDER_ID', 0);
		$sql = $this->buildOrderBatchQuery($entity, $cursor);
		$result = $this->db->query($sql);
		if (!$result) {
			return -1;
		}
		$service = new KanbanService($this->db, $entity);
		$orderIds = array();
		while ($row = $this->db->fetch_object($result)) {
			$orderIds[] = (int) $row->rowid;
		}
		$this->db->free($result);
		if (!$orderIds) {
			return ($cursor > 0 ? $this->saveCursor(0, $entity) : 0);
		}
		foreach ($orderIds as $orderId) {
			if ($service->recheckOrderStatus($orderId) < 0) {
				return -1;
			}
		}
		$nextCursor = (count($orderIds) < self::RECHECK_BATCH_SIZE ? 0 : end($orderIds));
		if ($nextCursor !== $cursor && $this->saveCursor($nextCursor, $entity) < 0) {
			return -1;
		}
		return 0;
	}

	/**
	 * Build one bounded keyset batch query.
	 *
	 * @param int $entity Entity to process.
	 * @param int $afterOrderId Last successfully processed Sales Order id.
	 * @return string
	 */
	public function buildOrderBatchQuery($entity, $afterOrderId)
	{
		$sql = "SELECT rowid FROM ".MAIN_DB_PREFIX."commande WHERE entity = ".((int) $entity);
		$sql .= " AND rowid > ".((int) $afterOrderId)." ORDER BY rowid ASC";
		$sql .= $this->db->plimit(self::RECHECK_BATCH_SIZE);
		return $sql;
	}

	/**
	 * Persist the entity-specific keyset cursor.
	 *
	 * @param int $cursor Last processed row id, or zero to restart the cycle.
	 * @param int $entity Current entity.
	 * @return int
	 */
	private function saveCursor($cursor, $entity)
	{
		require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
		return dolibarr_set_const($this->db, 'KANBAN_CRON_LAST_ORDER_ID', (string) ((int) $cursor), 'chaine', 0, '', (int) $entity);
	}
}
