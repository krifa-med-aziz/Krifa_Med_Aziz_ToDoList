<?php

declare(strict_types=1);

class TaskController
{
    private const ALLOWED_FILTERS = ['all', 'pending', 'done'];
    private const MAX_TITLE_LENGTH = 255;

    private Task $taskModel;

    public function __construct(?Task $taskModel = null)
    {
        $this->taskModel = $taskModel ?? new Task();
    }

    public function index(): void
    {
        $filter = $this->resolveFilter($_GET['filter'] ?? 'all');
        $oldTitle = $this->consumeSessionValue('old_title', '');
        $viewData = $this->buildListViewData($filter, 'Ma To-Do List', null, is_string($oldTitle) ? $oldTitle : '');

        if (($_GET['partial'] ?? '') === '1') {
            $this->renderPartial('_tasks_panel', $viewData);
            return;
        }

        $this->render('task_list', $viewData);
    }

    public function add(): void
    {
        $this->verifyCsrfOrRedirect('index.php?action=index');

        $rawTitle = (string) ($_POST['title'] ?? '');
        [$title, $error] = $this->validateTitle($rawTitle);

        if ($error !== null) {
            $_SESSION['old_title'] = $rawTitle;
            $this->redirectWithFlash('error', $error, 'index.php?action=index');
        }

        $this->taskModel->add($title);
        $this->redirectWithFlash('success', 'Tâche ajoutée avec succès.', 'index.php?action=index');
    }

    public function edit(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if ($id === false || $id === null || $id <= 0) {
            $this->renderError(404, 'Tâche introuvable', 'Identifiant de tâche invalide.');
            return;
        }

        $editingTask = $this->taskModel->getById($id);
        if ($editingTask === null) {
            $this->renderError(404, 'Tâche introuvable', 'La tâche demandée n\'existe pas.');
            return;
        }

        $filter = $this->resolveFilter($_GET['filter'] ?? 'all');
        $this->render('task_list', $this->buildListViewData($filter, 'Modifier une tâche', $editingTask));
    }

    public function update(): void
    {
        [$filter, $redirectUrl] = $this->preparePostAction();
        $id = $this->requireValidPostId($redirectUrl);

        $rawTitle = (string) ($_POST['title'] ?? '');
        [$title, $error] = $this->validateTitle($rawTitle);

        if ($error !== null) {
            $this->redirectWithFlash('error', $error, sprintf('index.php?action=edit&id=%d&filter=%s', $id, urlencode($filter)));
        }

        if ($this->taskModel->getById($id) === null) {
            $this->redirectWithFlash('error', 'La tâche à modifier est introuvable.', $redirectUrl);
        }

        $this->taskModel->update($id, $title);
        $this->redirectWithFlash('success', 'Tâche mise à jour avec succès.', $redirectUrl);
    }

    public function toggle(): void
    {
        [, $redirectUrl] = $this->preparePostAction();
        $id = $this->requireValidPostId($redirectUrl);

        if (!$this->taskModel->toggleDone($id)) {
            $this->redirectWithFlash('error', 'La tâche demandée est introuvable.', $redirectUrl);
        }

        $this->redirectWithFlash('success', 'Statut de la tâche mis à jour.', $redirectUrl);
    }

    public function delete(): void
    {
        [, $redirectUrl] = $this->preparePostAction();
        $id = $this->requireValidPostId($redirectUrl);

        if (!$this->taskModel->delete($id)) {
            $this->redirectWithFlash('error', 'La tâche à supprimer est introuvable.', $redirectUrl);
        }

        $this->redirectWithFlash('success', 'Tâche supprimée.', $redirectUrl);
    }

    public function renderError(int $statusCode, string $heading, string $message): void
    {
        http_response_code($statusCode);
        $pageTitle = $statusCode . ' - ' . $heading;

        ob_start();
        ?>
        <section class="error-page">
            <h2><?= htmlspecialchars($statusCode . ' — ' . $heading, ENT_QUOTES, 'UTF-8') ?></h2>
            <p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
            <a href="index.php?action=index" class="btn btn-primary">Retour à la liste</a>
        </section>
        <?php
        $content = (string) ob_get_clean();

        require __DIR__ . '/../views/layout.php';
    }

    private function buildListViewData(string $filter, string $pageTitle, ?array $editingTask = null, string $oldTitle = ''): array
    {
        $flash = $this->consumeSessionValue('flash');

        return [
            'pageTitle'   => $pageTitle,
            'tasks'       => $this->taskModel->getAll($filter),
            'counts'      => $this->taskModel->getCounts(),
            'filter'      => $filter,
            'flash'       => is_array($flash) ? $flash : null,
            'oldTitle'    => $oldTitle,
            'csrfToken'   => $this->getCsrfToken(),
            'editingTask' => $editingTask,
        ];
    }

    private function preparePostAction(): array
    {
        $filter = $this->resolveFilter($_POST['filter'] ?? 'all');
        $redirectUrl = $this->buildIndexUrl($filter);
        $this->verifyCsrfOrRedirect($redirectUrl);

        return [$filter, $redirectUrl];
    }

    private function requireValidPostId(string $redirectUrl): int
    {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id === false || $id === null || $id <= 0) {
            $this->redirectWithFlash('error', 'Identifiant de tâche invalide.', $redirectUrl);
        }

        return $id;
    }

    private function validateTitle(string $rawTitle): array
    {
        $title = trim($rawTitle);

        if ($title === '') {
            return ['', 'Le titre de la tâche ne peut pas être vide.'];
        }

        if (mb_strlen($title, 'UTF-8') > self::MAX_TITLE_LENGTH) {
            return [$title, sprintf('Le titre ne doit pas dépasser %d caractères.', self::MAX_TITLE_LENGTH)];
        }

        return [$title, null];
    }

    private function resolveFilter(string $filter): string
    {
        return in_array($filter, self::ALLOWED_FILTERS, true) ? $filter : 'all';
    }

    private function buildIndexUrl(string $filter): string
    {
        return $filter === 'all'
            ? 'index.php?action=index'
            : 'index.php?action=index&filter=' . urlencode($filter);
    }

    private function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    private function verifyCsrfOrRedirect(string $redirectUrl): void
    {
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        $submittedToken = $_POST['csrf_token'] ?? '';

        if (!is_string($sessionToken) || !is_string($submittedToken) || $sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
            $this->redirectWithFlash('error', 'Jeton de sécurité invalide ou expiré. Veuillez réessayer.', $redirectUrl);
        }
    }

    private function consumeSessionValue(string $key, mixed $default = null): mixed
    {
        $value = $_SESSION[$key] ?? $default;
        unset($_SESSION[$key]);

        return $value;
    }

    private function renderPartial(string $viewName, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        require __DIR__ . '/../views/' . $viewName . '.php';
    }

    private function render(string $viewName, array $data = []): void
    {
        extract($data, EXTR_SKIP);

        ob_start();
        require __DIR__ . '/../views/' . $viewName . '.php';
        $content = (string) ob_get_clean();

        require __DIR__ . '/../views/layout.php';
    }

    private function redirectWithFlash(string $type, string $message, string $url): never
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
        header('Location: ' . $url, true, 302);
        exit;
    }
}
