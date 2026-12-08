<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'To-Do List', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="public/css/style.css">
    <script src="public/js/app.js" defer></script>
</head>
<body>
    <header class="site-header">
        <div class="container">
            <h1><a href="index.php?action=index">To-Do List</a></h1>
            <p class="subtitle">Architecture MVC en PHP &amp; MySQL (PDO)</p>
        </div>
    </header>

    <main class="container main-content">
        <?= $content ?? '' ?>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <p class="footer-credit">
                Made by
                <a
                    href="https://github.com/krifa-med-aziz"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="footer-author"
                >
                    Mohamed Aziz Krifa
                </a>
            </p>
            <span class="footer-meta">To-Do List · MVC PHP</span>
        </div>
    </footer>
</body>
</html>
