<?php
/* Copyright (C) 2026 Thrive ERP */

require_once DOL_DOCUMENT_ROOT.'/core/triggers/dolibarrtriggers.class.php';
require_once __DIR__.'/../../class/kanbanservice.class.php';

/**
 * Keep automatic order status buckets current and remove links on order deletion.
 */
class InterfaceKanban extends DolibarrTriggers
{
	/**
	 * Process supported customer-order lifecycle events.
	 *
	 * @param string $action Trigger code.
	 * @param CommonObject $object Triggered object.
	 * @param User $user Current user.
	 * @param Translate $langs Language handler.
	 * @param Conf $conf Configuration.
	 * @return int
	 */
	public function runTrigger($action, $object, User $user, Translate $langs, Conf $conf)
	{
		if (!isModEnabled('kanban')) {
			return 0;
		}

		$orderEvents = array(
			'ORDER_CREATE',
			'ORDER_MODIFY',
			'ORDER_VALIDATE',
			'ORDER_UNVALIDATE',
			'ORDER_CANCEL',
			'ORDER_CLOSE',
			'ORDER_REOPEN',
		);
		if (!in_array($action, $orderEvents, true) && $action !== 'ORDER_DELETE') {
			return 0;
		}
		if (empty($object->id)) {
			return 0;
		}

		$service = new KanbanService($this->db, $conf->entity);
		if ($action === 'ORDER_DELETE') {
			return $service->deleteOrderAssignment((int) $object->id);
		}
		return $service->recheckOrderStatus((int) $object->id);
	}
}
