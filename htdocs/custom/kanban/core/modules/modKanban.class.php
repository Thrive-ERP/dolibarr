<?php
/* Copyright (C) 2026 Thrive ERP */

include_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';

/**
 * Descriptor for the configurable Kanban boards module.
 */
class modKanban extends DolibarrModules
{
	/**
	 * @param DoliDB $db Database handler.
	 */
	public function __construct($db)
	{
		global $conf, $langs;

		$this->db = $db;
		$this->numero = 220130;
		$this->rights_class = 'kanban';
		$this->family = 'other';
		$this->module_position = '90';
		$this->name = 'Kanban';
		$this->description = 'Configurable Kanban boards for Dolibarr records';
		$this->version = '1.0.0';
		$this->editor_name = 'Thrive ERP';
		$this->editor_url = 'https://www.thriveerp.com';
		$this->picto = 'fa-columns';
		$this->const_name = 'MAIN_MODULE_KANBAN';
		$this->module_parts = array(
			'triggers' => 1,
			'hooks' => array(
				'data' => array('orderlist'),
				'entity' => '0',
			),
			'css' => array('/kanban/css/kanban.css.php'),
			'js' => array(),
		);
		$this->dirs = array('/kanban/temp');
		$this->config_page_url = array('setup.php@kanban');
		$this->depends = array();
		$this->requiredby = array();
		$this->conflictwith = array();
		$this->langfiles = array('kanban@kanban');
		$this->phpmin = array(8, 0);
		$this->need_dolibarr_version = array(22, 0);
		$this->rights = array();
		$this->rights[0] = array(22013002, 'Move records between Kanban buckets', 'w', 0, 'board', 'write');
		$this->menu = array(
			array(
				'fk_menu' => '',
				'type' => 'top',
				'titre' => 'KanbanArea',
				'prefix' => img_picto('', $this->picto, 'class="pictofixedwidth valignmiddle"'),
				'mainmenu' => 'kanban',
				'leftmenu' => '',
				'url' => '/kanban/kanbanindex.php',
				'langs' => 'kanban@kanban',
				'position' => 1000,
				'enabled' => 'isModEnabled("kanban")',
				'perms' => '$user->hasRight("commande", "lire")',
				'target' => '',
				'user' => 2,
			),
		);
		$this->const = array(
			0 => array('KANBAN_MANUAL_ASSIGNMENT_OVERRIDE', 'chaine', '1', 'Keep manual Kanban assignments when automatic rules are re-evaluated', 1, 'current', 0),
		);
		$this->boxes = array();
		$this->cronjobs = array(
			0 => array('label' => 'KanbanRecheckJob', 'jobtype' => 'method', 'class' => '/kanban/class/kanbancron.class.php', 'objectname' => 'KanbanCron', 'method' => 'recheckAssignments', 'parameters' => '', 'comment' => 'Re-evaluate automatic Kanban assignments', 'frequency' => 15, 'unitfrequency' => 60, 'status' => 1, 'test' => 'isModEnabled("kanban")'),
		);
		$this->tabs = array();
		$this->dictionaries = array();
		$this->hidden = getDolGlobalInt('MODULE_KANBAN_DISABLED');
	}

	/**
	 * Install the module tables.
	 *
	 * @param string $options Activation options.
	 * @return int
	 */
	public function init($options = '')
	{
		$sql = array();
		$this->_load_tables('/kanban/sql/');
		return $this->_init($sql, $options);
	}

	/**
	 * Keep configured bucket and assignment data on module disable.
	 *
	 * @param string $options Deactivation options.
	 * @return int
	 */
	public function remove($options = '')
	{
		$sql = array();
		return $this->_remove($sql, $options);
	}
}
