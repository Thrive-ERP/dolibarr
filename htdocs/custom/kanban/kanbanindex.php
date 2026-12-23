<?php
/* Copyright (C) 2026 Thrive ERP */

$res = @include '../../main.inc.php';
if (!$res) {
	die('Unable to load Dolibarr');
}

require_once __DIR__.'/class/kanbanservice.class.php';

/**
 * @var DoliDB $db
 * @var Translate $langs
 * @var User $user
 * @var Conf $conf
 */
$langs->loadLangs(array('orders', 'companies', 'kanban@kanban'));
if (!$user->hasRight('commande', 'lire')) {
	accessforbidden();
}
if (!isModEnabled('kanban')) {
	accessforbidden($langs->trans('KanbanModuleDisabled'));
}

$service = new KanbanService($db, $conf->entity);
$buckets = $service->fetchBuckets('commande');
$rules = $service->fetchRules();
$searchRef = GETPOST('search_ref', 'alphanohtml');
$page = max(0, GETPOSTINT('page'));
$limit = 200;
$socid = (int) $user->socid;
$orders = $service->fetchOrders($limit, $page * $limit, $searchRef, $socid);
$canMove = $user->hasRight('kanban', 'board', 'write') && $user->hasRight('commande', 'creer');

$bucketColumns = array();
foreach ($buckets as $bucket) {
	$bucketColumns[(int) $bucket->rowid] = array('bucket' => $bucket, 'orders' => array(), 'total' => 0.0);
}
$bucketColumns[0] = array('bucket' => null, 'orders' => array(), 'total' => 0.0);
$orderStatusLabels = array(
	0 => $langs->trans('KanbanStatus0'),
	1 => $langs->trans('KanbanStatus1'),
	2 => $langs->trans('KanbanStatus2'),
	3 => $langs->trans('KanbanStatus3'),
	4 => $langs->trans('KanbanStatus4'),
	5 => $langs->trans('KanbanStatus5'),
	6 => $langs->trans('KanbanStatus6'),
);
foreach ($orders as $order) {
	$bucketId = 0;
	if ($order->bucket_source === 'manual' && isset($bucketColumns[(int) $order->manual_bucket_id])) {
		$bucketId = (int) $order->manual_bucket_id;
	} else {
		$bucketId = $service->resolveStatusRule((int) $order->fk_statut, $rules);
		if (!isset($bucketColumns[$bucketId])) {
			$bucketId = 0;
		}
	}
	$bucketColumns[$bucketId]['orders'][] = $order;
	$bucketColumns[$bucketId]['total'] += (float) $order->total_ht;
}

$title = $langs->trans('KanbanArea');
llxHeader('', $title);
print load_fiche_titre($title, '', 'title_generic');
print '<div class="kanban-board" data-move-url="'.dol_escape_htmltag(dol_buildpath('/kanban/ajax/move.php', 1)).'" data-token="'.dol_escape_htmltag(newToken()).'">';
print '<div class="kanban-toolbar">';
print '<a class="butAction" href="'.dol_escape_htmltag(dol_buildpath('/commande/list.php', 1)).'">'.$langs->trans('KanbanListView').'</a>';
if ($user->admin) {
	print ' <a class="butAction" href="'.dol_escape_htmltag(dol_buildpath('/kanban/admin/setup.php', 1)).'">'.$langs->trans('KanbanConfigure').'</a>';
}
print '</div>';

if (!$buckets) {
	print '<div class="info">'.$langs->trans('KanbanNoBuckets').'</div>';
	if ($user->admin) {
		print '<a class="butAction" href="'.dol_escape_htmltag(dol_buildpath('/kanban/admin/setup.php', 1)).'">'.$langs->trans('KanbanConfigure').'</a>';
	}
} else {
	print '<form method="get" class="kanban-filter" action="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'">';
	print '<label>'.$langs->trans('Ref').'<input class="minwidth200" name="search_ref" value="'.dol_escape_htmltag($searchRef).'"></label> ';
	print '<button class="butAction" type="submit">'.$langs->trans('Search').'</button></form>';
	print '<div class="kanban-columns">';
	foreach ($bucketColumns as $columnId => $column) {
		$bucket = $column['bucket'];
		$label = $bucket ? $bucket->label : $langs->trans('KanbanUnassigned');
		$colorClass = '';
		if ($bucket) {
			$colorClass = array(
				'#3478c8' => 'kanban-blue',
				'#32936f' => 'kanban-green',
				'#df8b22' => 'kanban-orange',
				'#bf4d4d' => 'kanban-red',
				'#8357a5' => 'kanban-purple',
				'#5b6b7a' => 'kanban-slate',
			);
			$colorClass = isset($colorClass[$bucket->color]) ? $colorClass[$bucket->color] : 'kanban-slate';
		}
		print '<section class="kanban-column '.$colorClass.'" data-bucket-id="'.((int) $columnId).'">';
		print '<header class="kanban-column-header"><strong>'.dol_escape_htmltag($label).'</strong>';
		print '<span class="badge">'.count($column['orders']).'</span>';
		if ($bucket && (int) $bucket->wip_limit > 0 && count($column['orders']) > (int) $bucket->wip_limit) {
			print ' <span class="badge badge-warning">'.$langs->trans('KanbanWipLimitWarning').'</span>';
		}
		print '<div class="kanban-total">'.price($column['total'], 0, $langs, 0, -1, -1, $conf->currency).' '.$langs->trans('HT').'</div></header>';
		print '<div class="kanban-dropzone" data-bucket-id="'.((int) $columnId).'">';
		foreach ($column['orders'] as $order) {
			$cardUrl = dol_buildpath('/commande/card.php', 1).'?id='.(int) $order->rowid;
			$statusCode = (int) $order->fk_statut;
			$statusLabel = isset($orderStatusLabels[$statusCode]) ? $orderStatusLabels[$statusCode] : (string) $statusCode;
			print '<article class="kanban-card"'.($canMove ? ' draggable="true"' : '').' data-record-id="'.((int) $order->rowid).'" data-bucket-id="'.((int) $columnId).'">';
			print '<a class="kanban-card-ref" href="'.dol_escape_htmltag($cardUrl).'">'.dol_escape_htmltag($order->ref).'</a>';
			print '<div class="kanban-card-thirdparty">'.dol_escape_htmltag($order->thirdparty_name).'</div>';
			print '<div class="kanban-card-amount">'.price($order->total_ht, 0, $langs, 0, -1, -1, $conf->currency).' '.$langs->trans('HT').'</div>';
			print '<div class="kanban-card-status">'.dol_escape_htmltag($statusLabel).'</div>';
			if ($canMove) {
				print '<label class="kanban-move-label">'.$langs->trans('KanbanMoveTo');
				print '<select class="kanban-move-select" aria-label="'.dol_escape_htmltag($langs->trans('KanbanMoveTo')).'">';
				foreach ($buckets as $targetBucket) {
					print '<option value="'.((int) $targetBucket->rowid).'"'.((int) $columnId === (int) $targetBucket->rowid ? ' selected' : '').'>'.dol_escape_htmltag($targetBucket->label).'</option>';
				}
				print '</select></label> <button class="butAction kanban-move-button" type="button">'.$langs->trans('Move').'</button>';
			}
			print '</article>';
		}
		if (!$column['orders']) {
			print '<div class="opacitymedium kanban-empty">'.$langs->trans('KanbanNoRecords').'</div>';
		}
		print '</div></section>';
	}
	print '</div>';
	print '<nav class="kanban-pagination">';
	if ($page > 0) {
		print '<a class="butAction" href="'.dol_escape_htmltag($_SERVER['PHP_SELF'].'?page='.($page - 1).'&search_ref='.urlencode($searchRef)).'">'.$langs->trans('Previous').'</a>';
	}
	if (count($orders) === $limit) {
		print ' <a class="butAction" href="'.dol_escape_htmltag($_SERVER['PHP_SELF'].'?page='.($page + 1).'&search_ref='.urlencode($searchRef)).'">'.$langs->trans('Next').'</a>';
	}
	print '</nav>';
	if ($canMove) {
		print '<p class="opacitymedium">'.$langs->trans('KanbanDragHelp').'</p>';
	}
}
print '</div>';
print '<script src="'.dol_escape_htmltag(dol_buildpath('/kanban/js/kanban.js', 1)).'"></script>';
llxFooter();
$db->close();
