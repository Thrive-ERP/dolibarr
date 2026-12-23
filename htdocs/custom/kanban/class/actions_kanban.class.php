<?php
/* Copyright (C) 2026 Thrive ERP */

require_once __DIR__.'/kanbanservice.class.php';

/**
 * Add a Kanban toggle to the supported sales-order list.
 */
class ActionsKanban
{
	/** @var string Hook output buffer. */
	public $resprints = '';
	/** @var array<int,string> Hook errors. */
	public $errors = array();

	/**
	 * Render the board switch in the existing order list filter toolbar.
	 *
	 * @param array<string,mixed> $parameters Hook arguments.
	 * @param object $object Current list object.
	 * @param string $action Current action.
	 * @param HookManager $hookmanager Hook manager.
	 * @return int
	 */
	public function printFieldPreListTitle($parameters, &$object, &$action, $hookmanager)
	{
		global $db, $conf, $user, $langs;

		if (empty($parameters['currentcontext']) || $parameters['currentcontext'] !== 'orderlist') {
			return 0;
		}
		if (!$user->hasRight('commande', 'lire')) {
			return 0;
		}
		$service = new KanbanService($db, $conf->entity);
		if (!$service->fetchBuckets('commande')) {
			return 0;
		}

		$this->resprints = '<div class="kanban-view-toggle">';
		$this->resprints .= '<a class="butAction" href="'.dol_escape_htmltag(dol_buildpath('/commande/list.php', 1)).'">'.$langs->trans('KanbanListView').'</a> ';
		$this->resprints .= '<a class="butAction" href="'.dol_escape_htmltag(dol_buildpath('/kanban/kanbanindex.php', 1)).'">'.$langs->trans('KanbanBoardView').'</a>';
		$this->resprints .= '</div>';
		return 0;
	}
}
