<?php
$e = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>

<?php if ($flash !== null): ?>
    <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" role="alert">
        <span class="alert-dot" aria-hidden="true"></span>
        <span><?= $e($flash['message']) ?></span>
    </div>
<?php endif; ?>

<section class="card add-task-section" aria-label="Ajouter une tâche">
    <form action="index.php?action=add" method="POST" class="add-task-form" id="add-task-form">
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
        <div class="input-group">
            <label for="task-title-input" class="sr-only">Nouvelle tâche</label>
            <input
                type="text"
                id="task-title-input"
                name="title"
                value="<?= $e($oldTitle) ?>"
                placeholder="Nouvelle tâche à accomplir..."
                maxlength="255"
                required
                autocomplete="off"
            >
            <button type="submit" id="add-task-btn" class="btn btn-primary">
                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 4.5v11m5.5-5.5h-11" />
                </svg>
                <span>Ajouter</span>
            </button>
        </div>
    </form>
</section>

<section id="tasks-panel" class="card tasks-section" aria-label="Liste des tâches" aria-live="polite">
    <?php require __DIR__ . '/_tasks_panel.php'; ?>
</section>
