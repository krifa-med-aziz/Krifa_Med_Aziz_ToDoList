<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/app/models/Task.php';
require_once __DIR__ . '/app/controllers/TaskController.php';

$routes = [
    'index'  => ['method' => 'GET',  'handler' => 'index'],
    'add'    => ['method' => 'POST', 'handler' => 'add'],
    'edit'   => ['method' => 'GET',  'handler' => 'edit'],
    'update' => ['method' => 'POST', 'handler' => 'update'],
    'toggle' => ['method' => 'POST', 'handler' => 'toggle'],
    'delete' => ['method' => 'POST', 'handler' => 'delete'],
];

$action = $_GET['action'] ?? 'index';
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$controller = new TaskController();

try {
    if (!is_string($action) || !array_key_exists($action, $routes)) {
        $controller->renderError(404, 'Page introuvable', 'L\'action demandée n\'existe pas.');
        exit;
    }

    $route = $routes[$action];
    if ($requestMethod !== $route['method']) {
        header('Allow: ' . $route['method']);
        $controller->renderError(405, 'Méthode non autorisée', sprintf('Cette action nécessite une requête HTTP %s.', $route['method']));
        exit;
    }

    $handler = $route['handler'];
    $controller->$handler();
} catch (Throwable $e) {
    error_log('Erreur applicative : ' . $e->getMessage());
    $controller->renderError(500, 'Erreur serveur', 'Une erreur interne est survenue. Vérifiez la connexion à la base de données.');
}
