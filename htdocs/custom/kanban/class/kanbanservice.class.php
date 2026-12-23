<?php
/* Copyright (C) 2026 Thrive ERP */

/**
 * Read and write Kanban configuration and order bucket assignments.
 */
class KanbanService
{
	/** @var DoliDB Database handler. */
	private $db;
	/** @var int Current entity. */
	private $entity;

	/**
	 * @param DoliDB $db Database handler.
	 * @param int $entity Current entity.
	 */
	public function __construct($db, $entity)
	{
		$this->db = $db;
		$this->entity = (int) $entity;
	}

	/**
	 * Return active buckets for an object type.
	 *
	 * @param string $elementType Supported Dolibarr element name.
	 * @return array<int,object>
	 */
	public function fetchBuckets($elementType)
	{
		$sql = "SELECT rowid, code, label, sort_order AS position, color, wip_limit, final_days";
		$sql .= " FROM ".MAIN_DB_PREFIX."kanban_bucket";
		$sql .= " WHERE entity = ".$this->entity;
		$sql .= " AND element_type = '".$this->db->escape($elementType)."' AND active = 1";
		$sql .= " ORDER BY position ASC, rowid ASC";
		$result = $this->db->query($sql);
		if (!$result) {
			return array();
		}

		$buckets = array();
		while ($row = $this->db->fetch_object($result)) {
			$buckets[] = $row;
		}
		$this->db->free($result);
		return $buckets;
	}

	/**
	 * Return active and inactive buckets for the setup screen.
	 *
	 * @return array<int,object>
	 */
	public function fetchAllBuckets()
	{
		$sql = "SELECT rowid, element_type, code, label, sort_order AS position, color, active, wip_limit, final_days";
		$sql .= " FROM ".MAIN_DB_PREFIX."kanban_bucket WHERE entity = ".$this->entity;
		$sql .= " AND element_type = 'commande' ORDER BY sort_order ASC, rowid ASC";
		$result = $this->db->query($sql);
		if (!$result) {
			return array();
		}
		$buckets = array();
		while ($row = $this->db->fetch_object($result)) {
			$buckets[] = $row;
		}
		$this->db->free($result);
		return $buckets;
	}

	/**
	 * Create or update one sales-order bucket.
	 *
	 * @param int $id Bucket id, or zero to create.
	 * @param string $code Stable bucket code.
	 * @param string $label Display label.
	 * @param string $color Hex colour.
	 * @param int $position Display order.
	 * @param int $wipLimit Optional maximum card count.
	 * @param int $active Active flag.
	 * @return int
	 */
	public function saveBucket($id, $code, $label, $color, $position, $wipLimit, $active)
	{
		if (!preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $code) || trim($label) === '' || !preg_match('/^#[0-9a-fA-F]{6}$/', $color) || $position < 0 || $wipLimit < 0 || !in_array((int) $active, array(0, 1), true)) {
			return -1;
		}
		$escapedCode = $this->db->escape($code);
		$escapedLabel = $this->db->escape(trim($label));
		$escapedColor = $this->db->escape($color);
		if ($id > 0) {
			$sql = "UPDATE ".MAIN_DB_PREFIX."kanban_bucket SET code = '".$escapedCode."', label = '".$escapedLabel."'";
			$sql .= ", color = '".$escapedColor."', sort_order = ".((int) $position).", wip_limit = ".((int) $wipLimit);
			$sql .= ", active = ".((int) $active)." WHERE rowid = ".((int) $id)." AND entity = ".$this->entity;
			$sql .= " AND element_type = 'commande'";
		} else {
			$sql = "INSERT INTO ".MAIN_DB_PREFIX."kanban_bucket";
			$sql .= " (entity, element_type, code, label, sort_order, color, active, wip_limit, final_days, datec)";
			$sql .= " VALUES (".$this->entity.", 'commande', '".$escapedCode."', '".$escapedLabel."', ".((int) $position);
			$sql .= ", '".$escapedColor."', ".((int) $active).", ".((int) $wipLimit).", 0, '".$this->db->idate(dol_now())."')";
		}
		return $this->db->query($sql) ? 1 : -2;
	}

	/**
	 * Store one automatic sales-order status rule.
	 *
	 * @param int $bucketId Bucket id.
	 * @param int $status Dolibarr order status.
	 * @param int $priority Lower values are evaluated first.
	 * @return int
	 */
	public function saveStatusRule($bucketId, $status, $priority)
	{
		if (!in_array((int) $status, array(0, 1, 2, 3, 4, 5, 6), true) || $priority < 0) {
			return -1;
		}
		$sql = "SELECT rowid FROM ".MAIN_DB_PREFIX."kanban_bucket";
		$sql .= " WHERE rowid = ".((int) $bucketId)." AND entity = ".$this->entity." AND element_type = 'commande'";
		$result = $this->db->query($sql);
		if (!$result || !$this->db->fetch_object($result)) {
			return -1;
		}
		$this->db->free($result);
		$sql = "INSERT INTO ".MAIN_DB_PREFIX."kanban_rule";
		$sql .= " (entity, fk_bucket, priority, field_name, rule_operator, rule_value, active, datec)";
		$sql .= " VALUES (".$this->entity.", ".((int) $bucketId).", ".((int) $priority).", 'fk_statut', '=',";
		$sql .= " '".((int) $status)."', 1, '".$this->db->idate(dol_now())."')";
		return $this->db->query($sql) ? 1 : -2;
	}

	/**
	 * Load all active order status rules in one query, grouped by bucket.
	 *
	 * @return array<int,array<int,object>>
	 */
	public function fetchAllBucketRules()
	{
		$sql = "SELECT rowid, fk_bucket, priority, rule_value FROM ".MAIN_DB_PREFIX."kanban_rule";
		$sql .= " WHERE entity = ".$this->entity." AND active = 1 ORDER BY priority ASC, rowid ASC";
		$result = $this->db->query($sql);
		if (!$result) {
			return array();
		}
		$rules = array();
		while ($row = $this->db->fetch_object($result)) {
			$rules[(int) $row->fk_bucket][] = $row;
		}
		$this->db->free($result);
		return $rules;
	}

	/**
	 * Delete an automatic rule owned by the current entity.
	 *
	 * @param int $ruleId Rule id.
	 * @return int
	 */
	public function deleteRule($ruleId)
	{
		$sql = "DELETE FROM ".MAIN_DB_PREFIX."kanban_rule";
		$sql .= " WHERE rowid = ".((int) $ruleId)." AND entity = ".$this->entity;
		return $this->db->query($sql) ? 1 : -1;
	}

	/**
	 * Delete a bucket, relocating its assignments first when requested.
	 *
	 * @param int $bucketId Bucket being removed.
	 * @param int $targetBucketId Destination for existing assignments, or zero.
	 * @return int
	 */
	public function deleteBucket($bucketId, $targetBucketId)
	{
		$sql = "SELECT rowid FROM ".MAIN_DB_PREFIX."kanban_bucket";
		$sql .= " WHERE rowid = ".((int) $bucketId)." AND entity = ".$this->entity." AND element_type = 'commande'";
		$result = $this->db->query($sql);
		if (!$result || !$this->db->fetch_object($result)) {
			return -1;
		}
		$this->db->free($result);

		$sql = "SELECT rowid FROM ".MAIN_DB_PREFIX."kanban_record_bucket";
		$sql .= " WHERE entity = ".$this->entity." AND element_type = 'commande' AND fk_bucket = ".((int) $bucketId);
		$result = $this->db->query($sql);
		if (!$result) {
			return -2;
		}
		$hasRecords = ($this->db->num_rows($result) > 0);
		$this->db->free($result);
		if ($hasRecords && $targetBucketId <= 0) {
			return -3;
		}
		if ($hasRecords) {
			$sql = "SELECT rowid FROM ".MAIN_DB_PREFIX."kanban_bucket";
			$sql .= " WHERE rowid = ".((int) $targetBucketId)." AND rowid <> ".((int) $bucketId);
			$sql .= " AND entity = ".$this->entity." AND element_type = 'commande' AND active = 1";
			$result = $this->db->query($sql);
			if (!$result || !$this->db->fetch_object($result)) {
				return -7;
			}
			$this->db->free($result);
		}

		$this->db->begin();
		if ($hasRecords) {
			$sql = "UPDATE ".MAIN_DB_PREFIX."kanban_record_bucket SET fk_bucket = ".((int) $targetBucketId);
			$sql .= " WHERE entity = ".$this->entity." AND element_type = 'commande' AND fk_bucket = ".((int) $bucketId);
			if (!$this->db->query($sql)) {
				$this->db->rollback();
				return -4;
			}
		}
		$sql = "DELETE FROM ".MAIN_DB_PREFIX."kanban_rule WHERE entity = ".$this->entity." AND fk_bucket = ".((int) $bucketId);
		if (!$this->db->query($sql)) {
			$this->db->rollback();
			return -5;
		}
		$sql = "DELETE FROM ".MAIN_DB_PREFIX."kanban_bucket WHERE entity = ".$this->entity." AND rowid = ".((int) $bucketId);
		if (!$this->db->query($sql)) {
			$this->db->rollback();
			return -6;
		}
		$this->db->commit();
		return 1;
	}

	/**
	 * Load sales orders for the first supported board, including manual assignments.
	 *
	 * @param int $limit Maximum rows.
	 * @param int $offset First row.
	 * @param string $searchRef Optional reference substring.
	 * @return array<int,object>
	 */
	public function fetchOrders($limit, $offset, $searchRef = '', $socId = 0)
	{
		$sql = "SELECT c.rowid, c.ref, c.fk_soc, c.fk_statut, c.total_ht, c.date_commande,";
		$sql .= " s.nom AS thirdparty_name, rb.fk_bucket AS manual_bucket_id, rb.source AS bucket_source";
		$sql .= " FROM ".MAIN_DB_PREFIX."commande c";
		$sql .= " INNER JOIN ".MAIN_DB_PREFIX."societe s ON s.rowid = c.fk_soc";
		$sql .= " LEFT JOIN ".MAIN_DB_PREFIX."kanban_record_bucket rb";
		$sql .= " ON rb.fk_record = c.rowid AND rb.element_type = 'commande' AND rb.entity = ".$this->entity;
		$sql .= " WHERE c.entity = ".$this->entity;
		if ($searchRef !== '') {
			$sql .= " AND c.ref LIKE '%".$this->db->escape($this->db->escapeforlike($searchRef))."%'";
		}
		if ($socId > 0) {
			$sql .= " AND c.fk_soc = ".((int) $socId);
		}
		$sql .= " ORDER BY c.date_commande DESC, c.rowid DESC";
		$sql .= $this->db->plimit(max(1, min(500, $limit)), max(0, $offset));
		$result = $this->db->query($sql);
		if (!$result) {
			return array();
		}

		$orders = array();
		while ($row = $this->db->fetch_object($result)) {
			$orders[] = $row;
		}
		$this->db->free($result);
		return $orders;
	}

	/**
	 * Load active rules for enabled buckets, sorted by priority.
	 *
	 * @return array<int,object>
	 */
	public function fetchRules()
	{
		$sql = "SELECT r.rowid, r.fk_bucket, r.priority, r.field_name, r.rule_operator, r.rule_value";
		$sql .= " FROM ".MAIN_DB_PREFIX."kanban_rule r";
		$sql .= " INNER JOIN ".MAIN_DB_PREFIX."kanban_bucket b ON b.rowid = r.fk_bucket AND b.entity = r.entity";
		$sql .= " WHERE r.entity = ".$this->entity." AND r.active = 1 AND b.active = 1";
		$sql .= " AND b.element_type = 'commande'";
		$sql .= " ORDER BY r.priority ASC, r.rowid ASC";
		$result = $this->db->query($sql);
		if (!$result) {
			return array();
		}

		$rules = array();
		while ($row = $this->db->fetch_object($result)) {
			$rules[] = $row;
		}
		$this->db->free($result);
		return $rules;
	}

	/**
	 * Return first status rule match. Manual assignments are resolved by the caller first.
	 *
	 * @param int $status Current order status.
	 * @param array<int,object> $rules Rules ordered by priority.
	 * @return int
	 */
	public function resolveStatusRule($status, $rules)
	{
		usort($rules, function ($left, $right) {
			$leftPriority = isset($left->priority) ? (int) $left->priority : 0;
			$rightPriority = isset($right->priority) ? (int) $right->priority : 0;
			$priorityComparison = ($leftPriority <=> $rightPriority);
			if ($priorityComparison !== 0) {
				return $priorityComparison;
			}
			$leftId = isset($left->rowid) ? (int) $left->rowid : 0;
			$rightId = isset($right->rowid) ? (int) $right->rowid : 0;
			return ($leftId <=> $rightId);
		});
		foreach ($rules as $rule) {
			if ($rule->field_name !== 'fk_statut' || !in_array($rule->rule_operator, array('=', '!='), true)) {
				continue;
			}
			$matches = ((int) $status === (int) $rule->rule_value);
			if (($rule->rule_operator === '=' && $matches) || ($rule->rule_operator === '!=' && !$matches)) {
				return (int) $rule->fk_bucket;
			}
		}
		return 0;
	}

	/**
	 * Re-evaluate one order after a native order lifecycle event.
	 *
	 * @param int $orderId Order id.
	 * @return int
	 */
	public function recheckOrderStatus($orderId)
	{
		$sql = "SELECT rowid, fk_statut FROM ".MAIN_DB_PREFIX."commande";
		$sql .= " WHERE rowid = ".((int) $orderId)." AND entity = ".$this->entity.$this->db->forupdate;
		$result = $this->db->query($sql);
		if (!$result) {
			return -1;
		}
		$order = $this->db->fetch_object($result);
		$this->db->free($result);
		if (!$order) {
			return 0;
		}

		$sql = "SELECT rowid, source FROM ".MAIN_DB_PREFIX."kanban_record_bucket";
		$sql .= " WHERE entity = ".$this->entity." AND element_type = 'commande' AND fk_record = ".((int) $orderId);
		$sql .= $this->db->forupdate;
		$result = $this->db->query($sql);
		if (!$result) {
			return -1;
		}
		$assignment = $this->db->fetch_object($result);
		$this->db->free($result);
		if ($assignment && $assignment->source === 'manual') {
			return 0;
		}

		$bucketId = $this->resolveStatusRule((int) $order->fk_statut, $this->fetchRules());
		if ($bucketId > 0) {
			if ($assignment) {
				$sql = "UPDATE ".MAIN_DB_PREFIX."kanban_record_bucket";
				$sql .= " SET fk_bucket = ".((int) $bucketId).", source = 'auto', fk_user = 0";
				$sql .= ", date_moved = '".$this->db->idate(dol_now())."' WHERE rowid = ".((int) $assignment->rowid);
			} else {
				$sql = "INSERT INTO ".MAIN_DB_PREFIX."kanban_record_bucket";
				$sql .= " (entity, element_type, fk_record, fk_bucket, source, fk_user, date_moved)";
				$sql .= " VALUES (".$this->entity.", 'commande', ".((int) $orderId).", ".((int) $bucketId);
				$sql .= ", 'auto', 0, '".$this->db->idate(dol_now())."')";
			}
			return $this->db->query($sql) ? 1 : -1;
		}

		if ($assignment) {
			$sql = "DELETE FROM ".MAIN_DB_PREFIX."kanban_record_bucket";
			$sql .= " WHERE rowid = ".((int) $assignment->rowid)." AND entity = ".$this->entity;
			return $this->db->query($sql) ? 1 : -1;
		}
		return 0;
	}

	/**
	 * Remove an order assignment before Dolibarr deletes the order.
	 *
	 * @param int $orderId Order id.
	 * @return int
	 */
	public function deleteOrderAssignment($orderId)
	{
		$sql = "DELETE FROM ".MAIN_DB_PREFIX."kanban_record_bucket";
		$sql .= " WHERE entity = ".$this->entity." AND element_type = 'commande' AND fk_record = ".((int) $orderId);
		return $this->db->query($sql) ? 1 : -1;
	}

	/**
	 * Move an order to a bucket and record the manual assignment.
	 *
	 * @param int $orderId Order id.
	 * @param int $bucketId Destination bucket id.
	 * @param int $userId User performing the move.
	 * @return array<string,mixed>|int Error code or move information.
	 */
	public function moveOrder($orderId, $bucketId, $userId, $socId = 0)
	{
		$this->db->begin();
		// Lock the parent order so two first-time moves serialize even before an assignment row exists.
		$sql = "SELECT rowid, fk_soc FROM ".MAIN_DB_PREFIX."commande";
		$sql .= " WHERE rowid = ".((int) $orderId)." AND entity = ".$this->entity;
		if ($socId > 0) {
			$sql .= " AND fk_soc = ".((int) $socId);
		}
		$sql .= $this->db->forupdate;
		$result = $this->db->query($sql);
		if (!$result || !($order = $this->db->fetch_object($result))) {
			$this->db->rollback();
			return -1;
		}
		$this->db->free($result);

		$sql = "SELECT rowid, label FROM ".MAIN_DB_PREFIX."kanban_bucket";
		$sql .= " WHERE rowid = ".((int) $bucketId)." AND entity = ".$this->entity;
		$sql .= " AND element_type = 'commande' AND active = 1";
		$result = $this->db->query($sql);
		if (!$result || !($target = $this->db->fetch_object($result))) {
			$this->db->rollback();
			return -2;
		}
		$this->db->free($result);

		$previous = $this->fetchAssignment($orderId);
		$sql = "SELECT rowid FROM ".MAIN_DB_PREFIX."kanban_record_bucket";
		$sql .= " WHERE entity = ".$this->entity." AND element_type = 'commande' AND fk_record = ".((int) $orderId);
		$sql .= $this->db->forupdate;
		$result = $this->db->query($sql);
		if (!$result) {
			$this->db->rollback();
			return -3;
		}
		$current = $this->db->fetch_object($result);
		$this->db->free($result);
		if ($current) {
			$sql = "UPDATE ".MAIN_DB_PREFIX."kanban_record_bucket";
			$sql .= " SET fk_bucket = ".((int) $bucketId).", source = 'manual', fk_user = ".((int) $userId);
			$sql .= ", date_moved = '".$this->db->idate(dol_now())."' WHERE rowid = ".((int) $current->rowid);
		} else {
			$sql = "INSERT INTO ".MAIN_DB_PREFIX."kanban_record_bucket";
			$sql .= " (entity, element_type, fk_record, fk_bucket, source, fk_user, date_moved)";
			$sql .= " VALUES (".$this->entity.", 'commande', ".((int) $orderId).", ".((int) $bucketId);
			$sql .= ", 'manual', ".((int) $userId).", '".$this->db->idate(dol_now())."')";
		}
		if (!$this->db->query($sql)) {
			$this->db->rollback();
			return -4;
		}
		$this->db->commit();

		$sourceLabel = ($previous && !empty($previous->label) ? $previous->label : 'Unassigned');
		$this->logMove($order, $userId, $sourceLabel, $target->label);
		return array('from' => $sourceLabel, 'to' => $target->label);
	}

	/**
	 * Find a current assignment and its bucket label.
	 *
	 * @param int $orderId Order id.
	 * @return ?object
	 */
	public function fetchAssignment($orderId)
	{
		$sql = "SELECT rb.fk_bucket, rb.source, b.label";
		$sql .= " FROM ".MAIN_DB_PREFIX."kanban_record_bucket rb";
		$sql .= " LEFT JOIN ".MAIN_DB_PREFIX."kanban_bucket b ON b.rowid = rb.fk_bucket AND b.entity = rb.entity";
		$sql .= " WHERE rb.entity = ".$this->entity." AND rb.element_type = 'commande' AND rb.fk_record = ".((int) $orderId);
		$result = $this->db->query($sql);
		if (!$result) {
			return null;
		}
		$assignment = $this->db->fetch_object($result);
		$this->db->free($result);
		return $assignment ?: null;
	}

	/**
	 * Add an agenda event after a successful manual move.
	 *
	 * @param object $order Order data.
	 * @param int $userId Current user id.
	 * @param string $from Source bucket label.
	 * @param string $to Destination bucket label.
	 * @return void
	 */
	private function logMove($order, $userId, $from, $to)
	{
		global $user;

		require_once DOL_DOCUMENT_ROOT.'/comm/action/class/actioncomm.class.php';
		$event = new ActionComm($this->db);
		$event->type_code = 'AC_OTH';
		$event->label = dol_trunc('Kanban moved from '.$from.' to '.$to.' by user #'.((int) $userId), 128);
		$event->datep = dol_now();
		$event->userownerid = (int) $userId;
		$event->userassigned = array((int) $userId => array('id' => (int) $userId));
		$event->elementid = (int) $order->rowid;
		$event->elementtype = 'order';
		$event->socid = (int) $order->fk_soc;
		if ($event->create($user) < 0) {
			dol_syslog(__METHOD__.' failed to log a Kanban move: '.$event->error, LOG_WARNING);
		}
	}
}
