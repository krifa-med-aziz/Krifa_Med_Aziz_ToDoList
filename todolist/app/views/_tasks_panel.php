<?php
$e = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$tabs = [
    'all'     => 'Toutes',
    'pending' => 'En cours',
    'done'    => 'Terminées',
];

$emptyMessages = [
    'pending' => 'Aucune tâche en cours. Tout est à jour !',
    'done'    => 'Aucune tâche terminée pour le moment.',
    'all'     => 'Aucune tâche pour le moment. Ajoutez-en une ci-dessus !',
];

$filterQuery = $filter !== 'all' ? '&filter=' . $e(urlencode($filter)) : '';
?>

<div class="tasks-toolbar">
    <nav class="segmented-control" aria-label="Filtrer les tâches" role="tablist">
        <?php foreach ($tabs as $key => $label): ?>
            <a
                href="index.php?action=index&filter=<?= $e($key) ?>"
                data-filter="<?= $e($key) ?>"
                role="tab"
                aria-selected="<?= $filter === $key ? 'true' : 'false' ?>"
                class="filter-tab <?= $filter === $key ? 'active' : '' ?>"
            >
                <?= $e($label) ?> <span class="badge"><?= $e($counts[$key]) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
</div>

<?php if (empty($tasks)): ?>
    <div class="empty-state">
        <svg class="empty-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
        </svg>
        <p><?= $e($emptyMessages[$filter] ?? $emptyMessages['all']) ?></p>
    </div>
<?php else: ?>
    <ul class="task-list">
        <?php foreach ($tasks as $task): ?>
            <?php
            $taskId = (int) $task['id'];
            $isDone = (int) $task['done'] === 1;
            $isEditing = $editingTask !== null && (int) $editingTask['id'] === $taskId;
            ?>
            <li class="task-item <?= $isDone ? 'done' : '' ?>">
                <?php if ($isEditing): ?>
                    <form action="index.php?action=update" method="POST" class="inline-edit-form">
                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= $e($taskId) ?>">
                        <input type="hidden" name="filter" value="<?= $e($filter) ?>">
                        <label for="edit-title-<?= $e($taskId) ?>" class="sr-only">Modifier le titre</label>
                        <input
                            type="text"
                            id="edit-title-<?= $e($taskId) ?>"
                            name="title"
                            value="<?= $e($editingTask['title']) ?>"
                            maxlength="255"
                            required
                            class="inline-edit-input"
                        >
                        <div class="inline-edit-actions">
                            <button type="submit" class="btn btn-primary btn-sm">Enregistrer</button>
                            <a href="index.php?action=index<?= $filterQuery ?>" class="btn btn-secondary btn-sm">Annuler</a>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="task-main">
                        <form action="index.php?action=toggle" method="POST" class="inline-form">
                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= $e($taskId) ?>">
                            <input type="hidden" name="filter" value="<?= $e($filter) ?>">
                            <button
                                type="submit"
                                class="btn-toggle <?= $isDone ? 'is-done' : '' ?>"
                                title="<?= $isDone ? 'Marquer comme en cours' : 'Marquer comme terminée' ?>"
                                aria-label="<?= $isDone ? 'Marquer « ' . $e($task['title']) . ' » comme en cours' : 'Marquer « ' . $e($task['title']) . ' » comme terminée' ?>"
                            >
                                <?php if ($isDone): ?>
                                    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.5 8.5 6.5 11.5 12.5 4.5" />
                                    </svg>
                                <?php endif; ?>
                            </button>
                        </form>

                        <div class="task-content">
                            <span class="task-title"><?= $e($task['title']) ?></span>
                            <time class="task-date" datetime="<?= $e($task['created_at']) ?>">
                                <?= $e(date('d/m/Y · H:i', strtotime((string) $task['created_at']))) ?>
                            </time>
                        </div>
                    </div>

                    <div class="task-actions">
                        <a
                            href="index.php?action=edit&id=<?= $e($taskId) ?><?= $filterQuery ?>"
                            class="btn btn-ghost btn-icon"
                            title="Modifier"
                            aria-label="Modifier « <?= $e($task['title']) ?> »"
                        >
                            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.586 3.586a2 2 0 1 1 2.828 2.828l-.793.793-2.828-2.828.793-.793ZM11.379 5.793 3 14.172V17h2.828l8.38-8.379-2.83-2.828Z" />
                            </svg>
                            <span class="btn-label">Modifier</span>
                        </a>
                        <form action="index.php?action=delete" method="POST" class="inline-form delete-form">
                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= $e($taskId) ?>">
                            <input type="hidden" name="filter" value="<?= $e($filter) ?>">
                            <button
                                type="submit"
                                class="btn btn-danger-ghost btn-icon"
                                title="Supprimer"
                                aria-label="Supprimer « <?= $e($task['title']) ?> »"
                            >
                                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 7h8m-7 0v9a1 1 0 0 0 1 1h4a1 1 0 0 0 1-1V7M8 7V5a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v2M4 7h12" />
                                </svg>
                                <span class="btn-label">Supprimer</span>
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
