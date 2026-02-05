<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application RH - <?= $page_title ?? 'Accueil' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/projet_rh/assets/css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="/projet_rh/index.php">📊 RH Management</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="/projet_rh/employees/index.php">👥 Employés</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/projet_rh/departments/index.php">🏬 Départements</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/projet_rh/statistics/index.php">📊 Statistiques</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <div class="container mt-4">