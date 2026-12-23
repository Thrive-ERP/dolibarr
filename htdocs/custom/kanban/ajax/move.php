<?php
/* Copyright (C) 2026 Thrive ERP */

$res = @include '../../../main.inc.php';
if (!$res) {
	die('Unable to load Dolibarr');
}

require_once __DIR__.'/../class/kanbanservice.class.php';
top_httphead('application/json');

/**
 * @var DoliDB $db
 * @var User $user
 * @var Conf $conf
 * @var Translate $langs
 */
$langs->load('kanban@kanban');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	http_response_code(405);
	print json_encode(array('success' => false, 'message' => $langs->trans('KanbanMoveError')));
	exit;
}
if (!$user->hasRight('kanban', 'board', 'write') || !$user->hasRight('commande', 'creer')) {
	http_response_code(403);
	print json_encode(array('success' => false, 'message' => $langs->trans('ErrorForbidden')));
	exit;
}

$orderId = GETPOSTINT('record_id');
$bucketId = GETPOSTINT('bucket_id');
$service = new KanbanService($db, $conf->entity);
$result = $service->moveOrder($orderId, $bucketId, $user->id, (int) $user->socid);
if (is_array($result)) {
	print json_encode(array(
		'success' => true,
		'message' => $langs->trans('KanbanMoveConfirmed', $result['from'], $result['to']),
	));
	exit;
}

http_response_code(400);
print json_encode(array('success' => false, 'message' => $langs->trans('KanbanMoveError')));
