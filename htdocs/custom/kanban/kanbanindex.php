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
$langs->loadLangs(array('orders', 'companies', 'commercial', 'bills', 'projects', 'kanban@kanban'));
require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
$form = new Form($db);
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
$searchAll = trim(GETPOST('search_all', 'alphanohtml'));
$searchId = GETPOSTINT('search_id');
$searchRefCustomer = trim(GETPOST('search_ref_customer', 'alphanohtml'));
$searchCompany = trim(GETPOST('search_company', 'alphanohtml'));
$searchProjectRef = trim(GETPOST('search_project_ref', 'alphanohtml'));
$searchStatus = GETPOST('search_status', 'intcomma');
$searchSale = GETPOST('search_sale', 'intcomma');
$searchBilled = GETPOST('search_billed', 'intcomma');
$parseBoardDate = static function ($value, $endOfDay) {
	if (!preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/', $value, $dateParts)
		|| !checkdate((int) $dateParts[2], (int) $dateParts[3], (int) $dateParts[1])) {
		return 0;
	}
	return dol_mktime($endOfDay ? 23 : 0, $endOfDay ? 59 : 0, $endOfDay ? 59 : 0, (int) $dateParts[2], (int) $dateParts[3], (int) $dateParts[1]);
};
$dateStart = $parseBoardDate(GETPOST('search_dateorder_start', 'alphanohtml'), false);
$dateEnd = $parseBoardDate(GETPOST('search_dateorder_end', 'alphanohtml'), true);
if (!$dateStart) {
	$day = GETPOSTINT('search_dateorder_start_day');
	$month = GETPOSTINT('search_dateorder_start_month');
	$year = GETPOSTINT('search_dateorder_start_year');
	if (checkdate($month, $day, $year)) {
		$dateStart = dol_mktime(0, 0, 0, $month, $day, $year);
	}
}
if (!$dateEnd) {
	$day = GETPOSTINT('search_dateorder_end_day');
	$month = GETPOSTINT('search_dateorder_end_month');
	$year = GETPOSTINT('search_dateorder_end_year');
	if (checkdate($month, $day, $year)) {
		$dateEnd = dol_mktime(23, 59, 59, $month, $day, $year);
	}
}
$filters = array(
	'search_id' => $searchId,
	'search_all' => $searchAll,
	'search_ref_customer' => $searchRefCustomer,
	'search_company' => $searchCompany,
	'search_project_ref' => $searchProjectRef,
	'search_status' => in_array($searchStatus, array('-3', '-2', '-1', '0', '1', '2', '3', '4', '5', '6'), true) ? $searchStatus : '',
	'search_sale' => (preg_match('/^-?[0-9]+$/', $searchSale) && ((int) $searchSale > 0 || (int) $searchSale === -2)) ? (int) $searchSale : 0,
	'search_billed' => in_array($searchBilled, array('0', '1'), true) ? $searchBilled : '',
	'date_start' => $dateStart,
	'date_end' => $dateEnd,
);
$page = max(0, GETPOSTINT('page'));
$limit = 200;
$socid = (int) $user->socid;
$orders = $service->fetchOrders($limit, $page * $limit, $searchRef, $socid, $filters);
$linkedValuesByOrder = $service->fetchLinkedConditionValuesForOrders($orders);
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
	if ($order->bucket_source === 'manual' && getDolGlobalInt('KANBAN_MANUAL_ASSIGNMENT_OVERRIDE', 1) && isset($bucketColumns[(int) $order->manual_bucket_id])) {
		$bucketId = (int) $order->manual_bucket_id;
	} else {
		$linkedValues = isset($linkedValuesByOrder[(int) $order->rowid]) ? $linkedValuesByOrder[(int) $order->rowid] : array();
		$bucketId = $service->resolveStatusRule((int) $order->fk_statut, $rules, $linkedValues);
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
	print '<label>'.$langs->trans('Ref').'<input class="minwidth150" name="search_ref" value="'.dol_escape_htmltag($searchRef).'"></label> ';
	print ' <label>'.$langs->trans('KanbanSearchAll').'<input class="minwidth150" name="search_all" value="'.dol_escape_htmltag($searchAll).'"></label>';
	print ' <label>'.$langs->trans('KanbanOrderId').'<input class="minwidth75" type="number" min="1" name="search_id" value="'.($searchId > 0 ? $searchId : '').'"></label>';
	print ' <label>'.$langs->trans('RefCustomerOrder').'<input class="minwidth150" name="search_ref_customer" value="'.dol_escape_htmltag($searchRefCustomer).'"></label>';
	print ' <label>'.$langs->trans('ThirdParty').'<input class="minwidth150" name="search_company" value="'.dol_escape_htmltag($searchCompany).'"></label>';
	print ' <label>'.$langs->trans('ProjectRef').' <input class="minwidth100" name="search_project_ref" value="'.dol_escape_htmltag($searchProjectRef).'"></label>';
	print ' <label>'.$langs->trans('Status').'<select name="search_status"><option value="">-</option>';
	foreach (array('-3' => 'KanbanValidatedInProgressShipped', '-2' => 'KanbanValidatedInProgress', '-1' => 'Canceled', '0' => 'KanbanStatus0', '1' => 'KanbanStatus1', '2' => 'KanbanStatus2', '3' => 'KanbanStatus3', '4' => 'KanbanStatus4', '5' => 'KanbanStatus5', '6' => 'KanbanStatus6') as $statusValue => $statusLabel) {
		print '<option value="'.dol_escape_htmltag($statusValue).'"'.($filters['search_status'] === $statusValue ? ' selected' : '').'>'.$langs->trans($statusLabel).'</option>';
	}
	print '</select></label>';
	print ' <label>'.$langs->trans('SalesRepresentative').'<input class="minwidth75" type="number" name="search_sale" value="'.dol_escape_htmltag((string) $filters['search_sale']).'" placeholder="-2"></label>';
	print ' <label>'.$langs->trans('Billed').'<select name="search_billed"><option value="">-</option><option value="0"'.($filters['search_billed'] === '0' ? ' selected' : '').'>'.$langs->trans('No').'</option><option value="1"'.($filters['search_billed'] === '1' ? ' selected' : '').'>'.$langs->trans('Yes').'</option></select></label>';
	print ' <label>'.$langs->trans('OrderDateShort').' '.$langs->trans('From').' '.$form->selectDate($dateStart ? $dateStart : -1, 'search_dateorder_start_', 0, 0, 1, '', 1, 0, 0, '', '', '', '', 1).'</label>';
	print ' <label>'.$langs->trans('To').' '.$form->selectDate($dateEnd ? $dateEnd : -1, 'search_dateorder_end_', 0, 0, 1, '', 1, 0, 0, '', '', '', '', 1).'</label>';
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
	$urlFilters = array_filter(array(
		'search_ref' => $searchRef,
		'search_all' => $searchAll,
		'search_id' => $filters['search_id'] ?: '',
		'search_ref_customer' => $searchRefCustomer,
		'search_company' => $searchCompany,
		'search_project_ref' => $searchProjectRef,
		'search_status' => $filters['search_status'],
		'search_sale' => $filters['search_sale'] ?: '',
		'search_billed' => $filters['search_billed'],
		'search_dateorder_start' => GETPOST('search_dateorder_start', 'alphanohtml'),
		'search_dateorder_end' => GETPOST('search_dateorder_end', 'alphanohtml'),
		'search_dateorder_start_day' => GETPOSTINT('search_dateorder_start_day') ?: '',
		'search_dateorder_start_month' => GETPOSTINT('search_dateorder_start_month') ?: '',
		'search_dateorder_start_year' => GETPOSTINT('search_dateorder_start_year') ?: '',
		'search_dateorder_end_day' => GETPOSTINT('search_dateorder_end_day') ?: '',
		'search_dateorder_end_month' => GETPOSTINT('search_dateorder_end_month') ?: '',
		'search_dateorder_end_year' => GETPOSTINT('search_dateorder_end_year') ?: '',
	), function ($value) {
		return $value !== '';
	});
	$filterQuery = http_build_query($urlFilters);
	if ($page > 0) {
		print '<a class="butAction" href="'.dol_escape_htmltag($_SERVER['PHP_SELF'].'?'.($filterQuery ? $filterQuery.'&' : '').'page='.($page - 1)).'">'.$langs->trans('Previous').'</a>';
	}
	if (count($orders) === $limit) {
		print ' <a class="butAction" href="'.dol_escape_htmltag($_SERVER['PHP_SELF'].'?'.($filterQuery ? $filterQuery.'&' : '').'page='.($page + 1)).'">'.$langs->trans('Next').'</a>';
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
