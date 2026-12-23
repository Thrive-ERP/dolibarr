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

		$filters = array(
			'search_ref' => GETPOST('search_ref', 'alpha'),
			'search_ref_customer' => GETPOST('search_ref_customer', 'alpha'),
			'search_all' => GETPOST('search_all', 'alphanohtml'),
			'search_id' => GETPOSTINT('search_id'),
			'search_company' => GETPOST('search_company', 'alpha'),
			'search_project_ref' => GETPOST('search_project_ref', 'alpha'),
			'search_status' => GETPOST('search_status', 'intcomma'),
			'search_sale' => GETPOST('search_sale', 'intcomma'),
			'search_billed' => GETPOST('search_billed', 'intcomma'),
			'search_dateorder_start' => GETPOST('search_dateorder_start', 'alphanohtml'),
			'search_dateorder_end' => GETPOST('search_dateorder_end', 'alphanohtml'),
			'search_dateorder_start_day' => GETPOSTINT('search_dateorder_start_day'),
			'search_dateorder_start_month' => GETPOSTINT('search_dateorder_start_month'),
			'search_dateorder_start_year' => GETPOSTINT('search_dateorder_start_year'),
			'search_dateorder_end_day' => GETPOSTINT('search_dateorder_end_day'),
			'search_dateorder_end_month' => GETPOSTINT('search_dateorder_end_month'),
			'search_dateorder_end_year' => GETPOSTINT('search_dateorder_end_year'),
			'socid' => GETPOSTINT('socid'),
		);
		$filters = array_filter($filters, function ($value) {
			return $value !== '' && $value !== 0;
		});
		$filterQuery = http_build_query($filters);
		$listUrl = dol_buildpath('/commande/list.php', 1).($filterQuery ? '?'.$filterQuery : '');
		$boardUrl = dol_buildpath('/kanban/kanbanindex.php', 1).($filterQuery ? '?'.$filterQuery : '');

		$this->resprints = '<div class="kanban-view-toggle">';
		$this->resprints .= '<a class="butAction" href="'.dol_escape_htmltag($listUrl).'">'.$langs->trans('KanbanListView').'</a> ';
		$this->resprints .= '<a class="butAction" href="'.dol_escape_htmltag($boardUrl).'">'.$langs->trans('KanbanBoardView').'</a>';
		$this->resprints .= '</div>';
		return 0;
	}
}
