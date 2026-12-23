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
		$invoiceEvents = array('BILL_CREATE', 'BILL_MODIFY', 'BILL_VALIDATE', 'BILL_UNVALIDATE', 'BILL_CANCEL', 'BILL_PAYED', 'BILL_UNPAYED', 'BILL_DELETE');
		$shipmentEvents = array('SHIPPING_CREATE', 'SHIPPING_MODIFY', 'SHIPPING_VALIDATE', 'SHIPPING_CANCEL', 'SHIPPING_CLOSED', 'SHIPPING_REOPEN', 'SHIPPING_BILLED', 'SHIPPING_DELETE');
		if (!in_array($action, $orderEvents, true) && $action !== 'ORDER_DELETE'
			&& !in_array($action, $invoiceEvents, true) && !in_array($action, $shipmentEvents, true)) {
			return 0;
		}
		if (empty($object->id)) {
			return 0;
		}

		$service = new KanbanService($this->db, $conf->entity);
		if ($action === 'ORDER_DELETE') {
			return $service->deleteOrderAssignment((int) $object->id);
		}
		if (in_array($action, $invoiceEvents, true)) {
			return $service->recheckLinkedOrders('facture', (int) $object->id);
		}
		if (in_array($action, $shipmentEvents, true)) {
			return $service->recheckLinkedOrders('shipping', (int) $object->id);
		}
		return $service->recheckOrderStatus((int) $object->id);
	}
}
