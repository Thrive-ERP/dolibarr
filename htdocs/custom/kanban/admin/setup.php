<?php
/* Copyright (C) 2026 Thrive ERP */

$res = @include '../../../main.inc.php';
if (!$res) {
	die('Unable to load Dolibarr');
}

require_once __DIR__.'/../class/kanbanservice.class.php';

/**
 * @var DoliDB $db
 * @var Translate $langs
 * @var User $user
 * @var Conf $conf
 */
$langs->loadLangs(array('admin', 'orders', 'kanban@kanban'));
if (!$user->admin) {
	accessforbidden();
}

$service = new KanbanService($db, $conf->entity);
$rulesByBucket = $service->fetchAllBucketRules();
$action = GETPOST('action', 'aZ09');
$bucketId = GETPOSTINT('bucket_id');

/* Actions */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'savebucket') {
	$label = GETPOST('label', 'alphanohtml');
	$code = GETPOST('code', 'alphanohtml');
	$color = GETPOST('color', 'alphanohtml');
	$position = GETPOSTINT('position');
	$wipLimit = GETPOSTINT('wip_limit');
	$active = GETPOSTINT('active');
	$result = $service->saveBucket($bucketId, $code, $label, $color, $position, $wipLimit, $active);
	setEventMessages($result > 0 ? $langs->trans('KanbanSaved') : $langs->trans('KanbanSaveError'), null, $result > 0 ? 'mesgs' : 'errors');
	header('Location: '.$_SERVER['PHP_SELF']);
	exit;
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'saverule') {
	$result = $service->saveStatusRule($bucketId, GETPOSTINT('status'), GETPOSTINT('priority'));
	setEventMessages($result > 0 ? $langs->trans('KanbanRuleSaved') : $langs->trans('KanbanRuleError'), null, $result > 0 ? 'mesgs' : 'errors');
	header('Location: '.$_SERVER['PHP_SELF']);
	exit;
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'deleterule') {
	$result = $service->deleteRule(GETPOSTINT('rule_id'));
	setEventMessages($result > 0 ? $langs->trans('KanbanRuleDeleted') : $langs->trans('KanbanRuleError'), null, $result > 0 ? 'mesgs' : 'errors');
	header('Location: '.$_SERVER['PHP_SELF']);
	exit;
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'deletebucket') {
	$result = $service->deleteBucket($bucketId, GETPOSTINT('move_to'));
	$message = ($result === -3 ? $langs->trans('KanbanChooseMoveTarget') : ($result > 0 ? $langs->trans('KanbanBucketDeleted') : $langs->trans('KanbanSaveError')));
	setEventMessages($message, null, $result > 0 ? 'mesgs' : 'errors');
	header('Location: '.$_SERVER['PHP_SELF']);
	exit;
}

/* Views */
$buckets = $service->fetchAllBuckets();
$colors = array(
	'#3478c8' => 'KanbanColorBlue',
	'#32936f' => 'KanbanColorGreen',
	'#df8b22' => 'KanbanColorOrange',
	'#bf4d4d' => 'KanbanColorRed',
	'#8357a5' => 'KanbanColorPurple',
	'#5b6b7a' => 'KanbanColorSlate',
);
$title = $langs->trans('KanbanSetup');
llxHeader('', $title);
print load_fiche_titre($title, '', 'title_setup');
print '<div class="info">'.$langs->trans('KanbanOrdersOnly').'</div>';

print '<section class="kanban-setup">';
print load_fiche_titre($langs->trans('KanbanBuckets'), '', '');
print '<table class="noborder centpercent">';
print '<tr class="liste_titre"><td>'.$langs->trans('Label').'</td><td>'.$langs->trans('Code').'</td><td>'.$langs->trans('Position').'</td><td>'.$langs->trans('KanbanWipLimit').'</td><td>'.$langs->trans('Status').'</td><td>'.$langs->trans('KanbanRules').'</td><td></td></tr>';
foreach ($buckets as $bucket) {
	print '<tr class="oddeven"><td>'.dol_escape_htmltag($bucket->label).'</td>';
	print '<td>'.dol_escape_htmltag($bucket->code).'</td><td>'.((int) $bucket->position).'</td>';
	print '<td>'.((int) $bucket->wip_limit).'</td><td>'.($bucket->active ? $langs->trans('Enabled') : $langs->trans('Disabled')).'</td><td>';
	foreach ((isset($rulesByBucket[(int) $bucket->rowid]) ? $rulesByBucket[(int) $bucket->rowid] : array()) as $rule) {
		print '<form method="post" class="inline-block" action="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'">';
		print '<input type="hidden" name="token" value="'.newToken().'"><input type="hidden" name="action" value="deleterule">';
		print '<input type="hidden" name="rule_id" value="'.((int) $rule->rowid).'">';
		print dol_escape_htmltag($langs->trans('KanbanOrderStatus')).' '.((int) $rule->rule_value).' ';
		print '<button class="butActionDelete" type="submit">'.$langs->trans('Delete').'</button></form> ';
	}
	print '</td><td>';
	print '<form method="post" action="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'">';
	print '<input type="hidden" name="token" value="'.newToken().'"><input type="hidden" name="action" value="deletebucket">';
	print '<input type="hidden" name="bucket_id" value="'.((int) $bucket->rowid).'">';
	print '<label>'.$langs->trans('KanbanMoveAssignedTo').'<select name="move_to"><option value="0">'.$langs->trans('KanbanSelectTarget').'</option>';
	foreach ($buckets as $target) {
		if ((int) $target->rowid !== (int) $bucket->rowid && $target->active) {
			print '<option value="'.((int) $target->rowid).'">'.dol_escape_htmltag($target->label).'</option>';
		}
	}
	print '</select></label> <button class="butActionDelete" type="submit">'.$langs->trans('Delete').'</button></form>';
	print '</td></tr>';
	print '<tr class="oddeven"><td colspan="7">';
	print '<form method="post" action="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'" class="kanban-inline-form">';
	print '<input type="hidden" name="token" value="'.newToken().'"><input type="hidden" name="action" value="savebucket">';
	print '<input type="hidden" name="bucket_id" value="'.((int) $bucket->rowid).'">';
	print '<label>'.$langs->trans('Label').'<input class="minwidth200" name="label" maxlength="128" required value="'.dol_escape_htmltag($bucket->label).'"></label> ';
	print '<label>'.$langs->trans('Code').'<input class="minwidth100" name="code" maxlength="64" required value="'.dol_escape_htmltag($bucket->code).'"></label> ';
	print '<label>'.$langs->trans('KanbanColour').'<select name="color">';
	foreach ($colors as $value => $name) {
		print '<option value="'.dol_escape_htmltag($value).'"'.($bucket->color === $value ? ' selected' : '').'>'.$langs->trans($name).'</option>';
	}
	print '</select></label> <label>'.$langs->trans('Position').'<input class="minwidth50" type="number" min="0" name="position" value="'.((int) $bucket->position).'"></label>';
	print ' <label>'.$langs->trans('KanbanWipLimit').'<input class="minwidth50" type="number" min="0" name="wip_limit" value="'.((int) $bucket->wip_limit).'"></label>';
	print ' <label>'.$langs->trans('Status').'<select name="active"><option value="1"'.($bucket->active ? ' selected' : '').'>'.$langs->trans('Enabled').'</option><option value="0"'.(!$bucket->active ? ' selected' : '').'>'.$langs->trans('Disabled').'</option></select></label>';
	print ' <button class="butAction" type="submit">'.$langs->trans('Save').'</button></form>';
	print '<form method="post" action="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'" class="kanban-inline-form">';
	print '<input type="hidden" name="token" value="'.newToken().'"><input type="hidden" name="action" value="saverule">';
	print '<input type="hidden" name="bucket_id" value="'.((int) $bucket->rowid).'">';
	print '<label>'.$langs->trans('KanbanOrderStatus').'<select name="status">';
	foreach (array(0 => 'KanbanStatus0', 1 => 'KanbanStatus1', 2 => 'KanbanStatus2', 3 => 'KanbanStatus3', 4 => 'KanbanStatus4', 5 => 'KanbanStatus5', 6 => 'KanbanStatus6') as $status => $labelKey) {
		print '<option value="'.$status.'">'.$langs->trans($labelKey).'</option>';
	}
	print '</select></label> <label>'.$langs->trans('KanbanPriority').'<input class="minwidth50" type="number" name="priority" value="10"></label>';
	print ' <button class="butAction" type="submit">'.$langs->trans('KanbanAddRule').'</button></form>';
	print '</td></tr>';
}
print '</table>';

print load_fiche_titre($langs->trans('KanbanAddBucket'), '', '');
print '<form method="post" action="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'">';
print '<input type="hidden" name="token" value="'.newToken().'"><input type="hidden" name="action" value="savebucket">';
print '<input type="hidden" name="active" value="1">';
print '<label>'.$langs->trans('Label').'<input class="minwidth200" name="label" maxlength="128" required></label> ';
print '<label>'.$langs->trans('Code').'<input class="minwidth100" name="code" maxlength="64" required></label> ';
print '<label>'.$langs->trans('KanbanColour').'<select name="color">';
foreach ($colors as $value => $name) {
	print '<option value="'.dol_escape_htmltag($value).'">'.$langs->trans($name).'</option>';
}
print '</select></label> <label>'.$langs->trans('Position').'<input class="minwidth50" type="number" min="0" name="position" value="'.(count($buckets) * 10).'"></label>';
print ' <label>'.$langs->trans('KanbanWipLimit').'<input class="minwidth50" type="number" min="0" name="wip_limit" value="0"></label>';
print ' <button class="butAction" type="submit">'.$langs->trans('KanbanAddBucket').'</button></form>';
print '</section>';

llxFooter();
$db->close();
