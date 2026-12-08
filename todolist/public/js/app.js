document.addEventListener('DOMContentLoaded', () => {
    const titleInput = document.getElementById('task-title-input');
    const addButton = document.getElementById('add-task-btn');

    if (titleInput && addButton) {
        const syncSubmitState = () => {
            addButton.disabled = titleInput.value.trim().length === 0;
        };

        syncSubmitState();
        titleInput.addEventListener('input', syncSubmitState);
    }

    const editInput = document.querySelector('.inline-edit-input');
    if (editInput) {
        editInput.focus();
        const length = editInput.value.length;
        editInput.setSelectionRange(length, length);
    }

    const tasksPanel = document.getElementById('tasks-panel');
    if (!tasksPanel) {
        return;
    }

    const loadTasksPanel = async (url, pushHistory = true) => {
        const targetUrl = new URL(url, window.location.href);
        const partialUrl = new URL(targetUrl.toString());
        partialUrl.searchParams.set('partial', '1');

        tasksPanel.classList.add('is-loading');
        tasksPanel.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(partialUrl.toString(), {
                headers: { 'X-Requested-With': 'fetch' },
            });

            if (!response.ok) {
                window.location.href = targetUrl.toString();
                return;
            }

            tasksPanel.innerHTML = await response.text();
            if (pushHistory) {
                window.history.pushState({ filterUrl: targetUrl.toString() }, '', targetUrl.toString());
            }
        } catch {
            window.location.href = targetUrl.toString();
        } finally {
            tasksPanel.classList.remove('is-loading');
            tasksPanel.removeAttribute('aria-busy');
        }
    };

    tasksPanel.addEventListener('click', (event) => {
        const filterLink = event.target.closest('.filter-tab');
        if (!filterLink || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        event.preventDefault();
        loadTasksPanel(filterLink.href, true);
    });

    tasksPanel.addEventListener('submit', (event) => {
        const deleteForm = event.target.closest('.delete-form');
        if (!deleteForm) {
            return;
        }

        if (!window.confirm('Voulez-vous vraiment supprimer cette tâche ?')) {
            event.preventDefault();
        }
    });

    window.addEventListener('popstate', () => {
        loadTasksPanel(window.location.href, false);
    });
});
