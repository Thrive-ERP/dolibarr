(function () {
	'use strict';

	var board = document.querySelector('.kanban-board');
	if (!board) {
		return;
	}
	var moveUrl = board.getAttribute('data-move-url');
	var token = board.getAttribute('data-token');
	var draggedCard = null;
	var savedMessage = window.sessionStorage.getItem('kanban-move-message');
	if (savedMessage) {
		window.sessionStorage.removeItem('kanban-move-message');
		if (window.jQuery && window.jQuery.jnotify) {
			window.jQuery.jnotify(savedMessage, 'ok');
		}
	}

	function notifyError(message) {
		if (window.jQuery && window.jQuery.jnotify) {
			window.jQuery.jnotify(message, 'error', true);
		}
	}

	function moveCard(card, bucketId) {
		var payload = new URLSearchParams();
		payload.set('token', token);
		payload.set('record_id', card.getAttribute('data-record-id'));
		payload.set('bucket_id', bucketId);
		fetch(moveUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: payload.toString()
		}).then(function (response) {
			return response.json().then(function (data) {
				if (!response.ok || !data.success) {
					throw new Error(data.message || 'Move failed');
				}
				window.sessionStorage.setItem('kanban-move-message', data.message);
				window.location.reload();
			});
		}).catch(function (error) {
			notifyError(error.message);
		});
	}

	board.addEventListener('dragstart', function (event) {
		var card = event.target.closest('.kanban-card');
		if (card) {
			draggedCard = card;
			event.dataTransfer.setData('text/plain', card.getAttribute('data-record-id'));
			event.dataTransfer.effectAllowed = 'move';
		}
	});

	board.addEventListener('dragover', function (event) {
		if (event.target.closest('.kanban-dropzone')) {
			event.preventDefault();
			event.dataTransfer.dropEffect = 'move';
		}
	});

	board.addEventListener('drop', function (event) {
		var dropzone = event.target.closest('.kanban-dropzone');
		if (dropzone && draggedCard) {
			event.preventDefault();
			moveCard(draggedCard, dropzone.getAttribute('data-bucket-id'));
			draggedCard = null;
		}
	});

	board.addEventListener('click', function (event) {
		var button = event.target.closest('.kanban-move-button');
		if (!button) {
			return;
		}
		var card = button.closest('.kanban-card');
		var select = card.querySelector('.kanban-move-select');
		if (select && select.value !== card.getAttribute('data-bucket-id')) {
			moveCard(card, select.value);
		}
	});
}());
