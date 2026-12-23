<?php
/* Copyright (C) 2026 Thrive ERP */

require_once __DIR__.'/kanbanservice.class.php';

/**
 * Repair automatic Kanban placements that may have missed an object trigger.
 */
class KanbanCron
{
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
		$sql = "SELECT rowid FROM ".MAIN_DB_PREFIX."commande WHERE entity = ".$entity;
		$sql .= " ORDER BY rowid ASC";
		$result = $this->db->query($sql);
		if (!$result) {
			return -1;
		}
		$service = new KanbanService($this->db, $entity);
		while ($row = $this->db->fetch_object($result)) {
			if ($service->recheckOrderStatus((int) $row->rowid) < 0) {
				$this->db->free($result);
				return -1;
			}
		}
		$this->db->free($result);
		return 0;
	}
}
