<?php
/* Copyright (C) 2026 Thrive ERP */

require '../../../main.inc.php';
header('Content-Type: text/css');
?>
.kanban-columns {
	display: grid;
	grid-template-columns: repeat(auto-fit, minmax(17rem, 1fr));
	gap: 1rem;
	align-items: start;
}
.kanban-column {
	border-top: 0.25rem solid #5b6b7a;
	background: var(--colorbackbody, #fff);
	padding: 0.75rem;
	min-width: 0;
}
.kanban-blue { border-color: #3478c8; }
.kanban-green { border-color: #32936f; }
.kanban-orange { border-color: #df8b22; }
.kanban-red { border-color: #bf4d4d; }
.kanban-purple { border-color: #8357a5; }
.kanban-slate { border-color: #5b6b7a; }
.kanban-column-header {
	display: block;
	margin-bottom: 0.75rem;
}
.kanban-total { margin-top: 0.35rem; }
.kanban-dropzone { min-height: 3rem; }
.kanban-card {
	border: 1px solid var(--colorbackline, #ddd);
	background: var(--colorbackbody, #fff);
	padding: 0.75rem;
	margin-bottom: 0.65rem;
	overflow-wrap: anywhere;
}
.kanban-card[draggable="true"] { cursor: move; }
.kanban-card-ref { font-weight: bold; }
.kanban-card-thirdparty, .kanban-card-status { margin-top: 0.35rem; }
.kanban-move-label { display: block; margin-top: 0.5rem; }
.kanban-move-label select { display: block; max-width: 100%; }
.kanban-empty { padding: 0.75rem 0; }
.kanban-toolbar, .kanban-filter, .kanban-pagination { margin: 0.75rem 0; }
.kanban-setup label { margin-right: 0.5rem; }
.kanban-inline-form { display: inline-block; margin: 0.35rem 0.75rem 0.35rem 0; }
.kanban-view-toggle { display: inline-flex; gap: 0.4rem; }
.kanban-bucket-row { cursor: grab; }
.kanban-bucket-row:active { cursor: grabbing; }
.kanban-sort-handle { display: inline-block; cursor: grab; padding: 0 0.35rem; }
@media (max-width: 600px) {
	.kanban-columns { grid-template-columns: minmax(0, 1fr); }
	.kanban-inline-form { display: block; }
}
