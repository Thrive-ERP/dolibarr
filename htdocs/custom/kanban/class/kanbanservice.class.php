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
	 * Persist a complete, validated reorder of the current entity's buckets.
	 *
	 * @param array<int,int|string> $bucketIds Bucket ids in the requested order.
	 * @return int
	 */
	public function reorderBuckets($bucketIds)
	{
		if (!is_array($bucketIds)) {
			return -1;
		}
		$bucketIds = array_map('intval', $bucketIds);
		if (count($bucketIds) !== count(array_unique($bucketIds)) || in_array(0, $bucketIds, true)) {
			return -1;
		}

		$sql = "SELECT rowid FROM ".MAIN_DB_PREFIX."kanban_bucket WHERE entity = ".$this->entity;
		$sql .= " AND element_type = 'commande' ORDER BY sort_order ASC, rowid ASC";
		$result = $this->db->query($sql);
		if (!$result) {
			return -1;
		}
		$currentIds = array();
		while ($row = $this->db->fetch_object($result)) {
			$currentIds[] = (int) $row->rowid;
		}
		$this->db->free($result);
		$expected = $currentIds;
		$submitted = $bucketIds;
		sort($expected);
		sort($submitted);
		if ($expected !== $submitted) {
			return -1;
		}

		$this->db->begin();
		foreach ($bucketIds as $position => $bucketId) {
			$sql = "UPDATE ".MAIN_DB_PREFIX."kanban_bucket SET sort_order = ".((int) $position * 10);
			$sql .= " WHERE rowid = ".((int) $bucketId)." AND entity = ".((int) $this->entity)." AND element_type = 'commande'";
			if (!$this->db->query($sql)) {
				$this->db->rollback();
				return -1;
			}
		}
		$this->db->commit();
		return 1;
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
		return $this->saveRule($bucketId, 'fk_statut', '=', (string) $status, $priority);
	}

	/**
	 * Keep only comparison operators supported by Kanban rules.
	 *
	 * @param string $operator Submitted operator.
	 * @return string
	 */
	public static function filterRuleOperator($operator)
	{
		return in_array($operator, array('=', '!='), true) ? $operator : '';
	}

	/**
	 * Store one allowlisted automatic rule for a Sales Order.
	 *
	 * @param int $bucketId Bucket id.
	 * @param string $fieldName Supported rule source.
	 * @param string $operator Comparison operator.
	 * @param string $value Expected value.
	 * @param int $priority Lower values are evaluated first.
	 * @return int
	 */
	public function saveRule($bucketId, $fieldName, $operator, $value, $priority)
	{
		$allowedValues = array(
			'fk_statut' => array('0', '1', '2', '3', '4', '5', '6'),
			'invoice_status' => array('0', '1', '2', '3'),
			'invoice_paid' => array('0', '1'),
			'shipment_status' => array('0', '1', '2'),
		);
		if (!isset($allowedValues[$fieldName]) || !in_array((string) $value, $allowedValues[$fieldName], true)
			|| !in_array($operator, array('=', '!='), true) || $priority < 0) {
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
		$sql .= " VALUES (".$this->entity.", ".((int) $bucketId).", ".((int) $priority).", '".$this->db->escape($fieldName)."', '".$this->db->escape($operator)."',";
		$sql .= " '".$this->db->escape((string) $value)."', 1, '".$this->db->idate(dol_now())."')";
		return $this->db->query($sql) ? 1 : -2;
	}

	/**
	 * Load all active order status rules in one query, grouped by bucket.
	 *
	 * @return array<int,array<int,object>>
	 */
	public function fetchAllBucketRules()
	{
		$sql = "SELECT rowid, fk_bucket, priority, field_name, rule_operator, rule_value FROM ".MAIN_DB_PREFIX."kanban_rule";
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
	public function fetchOrders($limit, $offset, $searchRef = '', $socId = 0, $filters = array())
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
		if (!empty($filters['search_ref_customer'])) {
			$sql .= " AND c.ref_client LIKE '%".$this->db->escape($this->db->escapeforlike($filters['search_ref_customer']))."%'";
		}
		if ($socId > 0) {
			$sql .= " AND c.fk_soc = ".((int) $socId);
		}
		if (!empty($filters['socid'])) {
			$sql .= " AND c.fk_soc = ".((int) $filters['socid']);
		}
		if (!empty($filters['search_id'])) {
			$sql .= " AND c.rowid = ".((int) $filters['search_id']);
		}
		if (!empty($filters['search_all'])) {
			$searchAll = $this->db->escape($this->db->escapeforlike($filters['search_all']));
			$sql .= " AND (c.ref LIKE '%".$searchAll."%' OR c.ref_client LIKE '%".$searchAll."%' OR s.nom LIKE '%".$searchAll."%')";
		}
		if (!empty($filters['search_company'])) {
			$sql .= " AND s.nom LIKE '%".$this->db->escape($this->db->escapeforlike($filters['search_company']))."%'";
		}
		if (!empty($filters['search_project_ref'])) {
			$sql .= " AND EXISTS (SELECT 1 FROM ".MAIN_DB_PREFIX."projet p WHERE p.rowid = c.fk_projet AND p.entity IN (0, ".$this->entity.") AND p.ref LIKE '%".$this->db->escape($this->db->escapeforlike($filters['search_project_ref']))."%')";
		}
		if (isset($filters['search_status']) && $filters['search_status'] !== '') {
			$status = (int) $filters['search_status'];
			if ($status === -2) {
				$sql .= " AND c.fk_statut IN (1, 2)";
			} elseif ($status === -3) {
				$sql .= " AND c.fk_statut IN (1, 2, 3)";
			} elseif ($status >= -1 && $status <= 6) {
				$sql .= " AND c.fk_statut = ".$status;
			}
		}
		if (!empty($filters['search_sale'])) {
			$saleId = (int) $filters['search_sale'];
			if ($saleId === -2) {
				$sql .= " AND NOT EXISTS (SELECT 1 FROM ".MAIN_DB_PREFIX."societe_commerciaux sc WHERE sc.fk_soc = c.fk_soc)";
			} elseif ($saleId > 0) {
				$sql .= " AND EXISTS (SELECT 1 FROM ".MAIN_DB_PREFIX."societe_commerciaux sc WHERE sc.fk_soc = c.fk_soc AND sc.fk_user = ".$saleId.")";
			}
		}
		if (isset($filters['search_billed']) && in_array((string) $filters['search_billed'], array('0', '1'), true)) {
			$sql .= " AND c.facture = ".((int) $filters['search_billed']);
		}
		if (!empty($filters['date_start'])) {
			$sql .= " AND c.date_commande >= '".$this->db->idate((int) $filters['date_start'])."'";
		}
		if (!empty($filters['date_end'])) {
			$sql .= " AND c.date_commande <= '".$this->db->idate((int) $filters['date_end'])."'";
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
	 * @param array<string,array<int,string>> $linkedValues Values from linked invoices and shipments.
	 * @return int
	 */
	public function resolveStatusRule($status, $rules, $linkedValues = array())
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
			$fieldName = isset($rule->field_name) ? $rule->field_name : 'fk_statut';
			if (!in_array($fieldName, array('fk_statut', 'invoice_status', 'invoice_paid', 'shipment_status'), true)
				|| !in_array($rule->rule_operator, array('=', '!='), true)) {
				continue;
			}
			$values = ($fieldName === 'fk_statut' ? array((string) $status) : (isset($linkedValues[$fieldName]) ? $linkedValues[$fieldName] : array()));
			if ($fieldName !== 'fk_statut' && !$values) {
				continue;
			}
			$matches = in_array((string) $rule->rule_value, $values, true);
			if (($rule->rule_operator === '=' && $matches) || ($rule->rule_operator === '!=' && !$matches)) {
				return (int) $rule->fk_bucket;
			}
		}
		return 0;
	}

	/**
	 * Read linked invoice and shipment conditions for a set of orders in two queries.
	 *
	 * @param array<int,object> $orders Sales Orders with rowid properties.
	 * @return array<int,array<string,array<int,string>>>
	 */
	public function fetchLinkedConditionValuesForOrders($orders)
	{
		$valuesByOrder = array();
		$orderIds = array();
		foreach ($orders as $order) {
			$orderId = isset($order->rowid) ? (int) $order->rowid : 0;
			if ($orderId > 0) {
				$orderIds[$orderId] = $orderId;
				$valuesByOrder[$orderId] = array(
					'invoice_status' => array(),
					'invoice_paid' => array(),
					'shipment_status' => array(),
				);
			}
		}
		if (!$orderIds) {
			return $valuesByOrder;
		}
		$orderIdList = implode(',', $orderIds);

		$sql = "SELECT CASE WHEN ee.sourcetype = 'commande' THEN ee.fk_source ELSE ee.fk_target END AS fk_order, f.fk_statut, f.paye";
		$sql .= " FROM ".MAIN_DB_PREFIX."element_element ee";
		$sql .= " INNER JOIN ".MAIN_DB_PREFIX."facture f";
		$sql .= " ON f.rowid = CASE WHEN ee.sourcetype = 'commande' THEN ee.fk_target ELSE ee.fk_source END";
		$sql .= " INNER JOIN ".MAIN_DB_PREFIX."commande c";
		$sql .= " ON c.rowid = CASE WHEN ee.sourcetype = 'commande' THEN ee.fk_source ELSE ee.fk_target END";
		$sql .= " WHERE ((ee.fk_source IN (".$orderIdList.") AND ee.sourcetype = 'commande' AND ee.targettype = 'facture')";
		$sql .= " OR (ee.fk_target IN (".$orderIdList.") AND ee.targettype = 'commande' AND ee.sourcetype = 'facture'))";
		$sql .= " AND c.entity = ".$this->entity." AND f.entity IN (0, ".$this->entity.")";
		$result = $this->db->query($sql);
		if ($result) {
			while ($row = $this->db->fetch_object($result)) {
				$orderId = (int) $row->fk_order;
				if (isset($valuesByOrder[$orderId])) {
					$valuesByOrder[$orderId]['invoice_status'][] = (string) ((int) $row->fk_statut);
					$valuesByOrder[$orderId]['invoice_paid'][] = (string) ((int) $row->paye);
				}
			}
			$this->db->free($result);
		}

		$sql = "SELECT ee.fk_source AS fk_order, e.fk_statut FROM ".MAIN_DB_PREFIX."element_element ee";
		$sql .= " INNER JOIN ".MAIN_DB_PREFIX."expedition e ON e.rowid = ee.fk_target";
		$sql .= " WHERE ee.fk_source IN (".$orderIdList.") AND ee.targettype = 'shipping' AND ee.sourcetype = 'commande'";
		$sql .= " AND e.entity IN (0, ".$this->entity.")";
		$result = $this->db->query($sql);
		if ($result) {
			while ($row = $this->db->fetch_object($result)) {
				$orderId = (int) $row->fk_order;
				if (isset($valuesByOrder[$orderId])) {
					$valuesByOrder[$orderId]['shipment_status'][] = (string) ((int) $row->fk_statut);
				}
			}
			$this->db->free($result);
		}
		return $valuesByOrder;
	}

	/**
	 * Read linked condition values for one order.
	 *
	 * @param int $orderId Sales Order id.
	 * @return array<string,array<int,string>>
	 */
	private function fetchLinkedConditionValues($orderId)
	{
		$valuesByOrder = $this->fetchLinkedConditionValuesForOrders(array((object) array('rowid' => (int) $orderId)));
		return isset($valuesByOrder[(int) $orderId]) ? $valuesByOrder[(int) $orderId] : array(
			'invoice_status' => array(),
			'invoice_paid' => array(),
			'shipment_status' => array(),
		);
	}

	/**
	 * Re-evaluate orders linked to a changed invoice or shipment.
	 *
	 * @param string $sourceType Linked object type.
	 * @param int $sourceId Linked object id.
	 * @return int 1 when any linked orders were processed, 0 when none, -1 on query failure.
	 */
	public function recheckLinkedOrders($sourceType, $sourceId)
	{
		if (!in_array($sourceType, array('facture', 'shipping'), true) || $sourceId <= 0) {
			return -1;
		}
		if ($sourceType === 'facture') {
			$sql = "SELECT DISTINCT c.rowid FROM ".MAIN_DB_PREFIX."commande c";
			$sql .= " INNER JOIN ".MAIN_DB_PREFIX."element_element ee";
			$sql .= " ON ((ee.fk_source = c.rowid AND ee.sourcetype = 'commande' AND ee.fk_target = ".((int) $sourceId)." AND ee.targettype = 'facture')";
			$sql .= " OR (ee.fk_target = c.rowid AND ee.targettype = 'commande' AND ee.fk_source = ".((int) $sourceId)." AND ee.sourcetype = 'facture'))";
			$sql .= " WHERE c.entity = ".$this->entity;
		} else {
			$sql = "SELECT DISTINCT c.rowid FROM ".MAIN_DB_PREFIX."commande c";
			$sql .= " INNER JOIN ".MAIN_DB_PREFIX."element_element ee";
			$sql .= " ON ((ee.fk_source = c.rowid AND ee.sourcetype = 'commande' AND ee.fk_target = ".((int) $sourceId)." AND ee.targettype = 'shipping')";
			$sql .= " OR (ee.fk_target = c.rowid AND ee.targettype = 'commande' AND ee.fk_source = ".((int) $sourceId)." AND ee.sourcetype = 'shipping'))";
			$sql .= " WHERE c.entity = ".$this->entity;
		}
		$result = $this->db->query($sql);
		if (!$result) {
			return -1;
		}
		$found = false;
		while ($row = $this->db->fetch_object($result)) {
			$found = true;
			if ($this->recheckOrderStatus((int) $row->rowid) < 0) {
				$this->db->free($result);
				return -1;
			}
		}
		$this->db->free($result);
		return $found ? 1 : 0;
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
		if ($assignment && $assignment->source === 'manual' && getDolGlobalInt('KANBAN_MANUAL_ASSIGNMENT_OVERRIDE', 1)) {
			return 0;
		}

		$bucketId = $this->resolveStatusRule((int) $order->fk_statut, $this->fetchRules(), $this->fetchLinkedConditionValues($orderId));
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
		$sourceLabel = ($previous && !empty($previous->label) ? $previous->label : 'Unassigned');
		if ($this->logMove($order, $userId, $sourceLabel, $target->label) < 0) {
			$this->db->rollback();
			return -5;
		}
		$this->db->commit();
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
	 * @return int 1 on success, -1 if the required agenda event could not be created.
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
			return -1;
		}
		return 1;
	}
}
