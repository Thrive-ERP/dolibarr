(function () {
	'use strict';

	var script = document.currentScript;
	var table = document.getElementById('kanban-bucket-table');
	if (!script || !table) {
		return;
	}

	var token = script.getAttribute('data-token');
	var url = script.getAttribute('data-url');
	var tbody = table.tBodies.length ? table.tBodies[0] : table;
	var draggedId = null;

	function bucketIds() {
		return Array.prototype.map.call(tbody.querySelectorAll('tr.kanban-bucket-row'), function (row) {
			return row.getAttribute('data-bucket-id');
		});
	}

	function reorderRows(sourceId, targetId) {
		var ids = bucketIds();
		var sourceIndex = ids.indexOf(sourceId);
		var targetIndex = ids.indexOf(targetId);
		if (sourceIndex < 0 || targetIndex < 0 || sourceIndex === targetIndex) {
			return false;
		}
		ids.splice(sourceIndex, 1);
		if (sourceIndex < targetIndex) {
			targetIndex--;
		}
		ids.splice(targetIndex, 0, sourceId);
		ids.forEach(function (id) {
			var row = tbody.querySelector('tr.kanban-bucket-row[data-bucket-id="' + id + '"]');
			var editRow = tbody.querySelector('tr.kanban-bucket-edit-row[data-bucket-edit-id="' + id + '"]');
			if (row && editRow) {
				tbody.appendChild(row);
				tbody.appendChild(editRow);
			}
		});
		return true;
	}

	function saveOrder() {
		var payload = new URLSearchParams();
		payload.set('token', token);
		payload.set('action', 'saveorder');
		bucketIds().forEach(function (id) {
			payload.append('bucket_ids[]', id);
		});
		return fetch(url, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: payload.toString()
		}).then(function (response) {
			if (!response.ok) {
				throw new Error('Unable to save bucket order');
			}
			return response.json();
		}).then(function (result) {
			if (!result.success) {
				throw new Error('Unable to save bucket order');
			}
			window.location.reload();
		}).catch(function () {
			window.location.reload();
		});
	}

	table.addEventListener('dragstart', function (event) {
		var row = event.target.closest('tr.kanban-bucket-row');
		if (row) {
			draggedId = row.getAttribute('data-bucket-id');
			event.dataTransfer.effectAllowed = 'move';
		}
	});

	table.addEventListener('dragover', function (event) {
		if (draggedId && event.target.closest('tr.kanban-bucket-row')) {
			event.preventDefault();
			event.dataTransfer.dropEffect = 'move';
		}
	});

	table.addEventListener('drop', function (event) {
		var row = event.target.closest('tr.kanban-bucket-row');
		if (draggedId && row) {
			event.preventDefault();
			var targetId = row.getAttribute('data-bucket-id');
			if (reorderRows(draggedId, targetId)) {
				saveOrder();
			}
			draggedId = null;
		}
	});

	table.addEventListener('dragend', function () {
		draggedId = null;
	});
}());
