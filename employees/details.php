<?php
$page_title = "Détails de l'employé";
require_once '../config/database.php';
require_once '../includes/header.php';

$emp_no = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$emp_no) {
    header('Location: index.php');
    exit;
}

// Récupérer les informations de l'employé
$sql = "SELECT * FROM employees WHERE emp_no = :emp_no";
$stmt = $pdo->prepare($sql);
$stmt->execute([':emp_no' => $emp_no]);
$employee = $stmt->fetch();

if (!$employee) {
    echo '<div class="alert alert-danger">Employé introuvable</div>';
    require_once '../includes/footer.php';
    exit;
}

// Département actuel
$sql = "SELECT d.dept_name, de.from_date, d.dept_no
        FROM dept_emp de
        JOIN departments d ON de.dept_no = d.dept_no
        WHERE de.emp_no = :emp_no AND de.to_date = '9999-01-01'";
$stmt = $pdo->prepare($sql);
$stmt->execute([':emp_no' => $emp_no]);
$current_dept = $stmt->fetch();

// Poste actuel
$sql = "SELECT title, from_date FROM titles 
        WHERE emp_no = :emp_no AND to_date = '9999-01-01'";
$stmt = $pdo->prepare($sql);
$stmt->execute([':emp_no' => $emp_no]);
$current_title = $stmt->fetch();

// Salaire actuel
$sql = "SELECT salary, from_date FROM salaries 
        WHERE emp_no = :emp_no AND to_date = '9999-01-01'";
$stmt = $pdo->prepare($sql);
$stmt->execute([':emp_no' => $emp_no]);
$current_salary = $stmt->fetch();

// Historique des départements
$sql = "SELECT d.dept_name, de.from_date, de.to_date
        FROM dept_emp de
        JOIN departments d ON de.dept_no = d.dept_no
        WHERE de.emp_no = :emp_no
        ORDER BY de.from_date DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([':emp_no' => $emp_no]);
$dept_history = $stmt->fetchAll();

// Historique des titres
$sql = "SELECT title, from_date, to_date FROM titles 
        WHERE emp_no = :emp_no
        ORDER BY from_date DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([':emp_no' => $emp_no]);
$title_history = $stmt->fetchAll();

// Historique des salaires
$sql = "SELECT salary, from_date, to_date FROM salaries 
        WHERE emp_no = :emp_no
        ORDER BY from_date DESC
        LIMIT 10";
$stmt = $pdo->prepare($sql);
$stmt->execute([':emp_no' => $emp_no]);
$salary_history = $stmt->fetchAll();

// Calculer l'âge et l'ancienneté
$age = date_diff(date_create($employee['birth_date']), date_create('today'))->y;
$anciennete = date_diff(date_create($employee['hire_date']), date_create('today'))->y;
?>

<div class="row mb-3">
    <div class="col-md-6">
        <h1>👤 Fiche Employé</h1>
    </div>
    <div class="col-md-6 text-end">
        <a href="index.php" class="btn btn-secondary">← Retour</a>
        <a href="edit.php?id=<?= $emp_no ?>" class="btn btn-warning">✏️ Modifier</a>
    </div>
</div>

<!-- Informations principales -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">📋 Informations personnelles</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <table class="table table-borderless">
                    <tr>
                        <th width="40%">N° Employé :</th>
                        <td><strong><?= $employee['emp_no'] ?></strong></td>
                    </tr>
                    <tr>
                        <th>Nom complet :</th>
                        <td><strong><?= htmlspecialchars($employee['first_name'] . ' ' . $employee['last_name']) ?></strong></td>
                    </tr>
                    <tr>
                        <th>Genre :</th>
                        <td><?= $employee['gender'] == 'M' ? '👨 Homme' : '👩 Femme' ?></td>
                    </tr>
                </table>
            </div>
            <div class="col-md-6">
                <table class="table table-borderless">
                    <tr>
                        <th width="40%">Date de naissance :</th>
                        <td><?= date('d/m/Y', strtotime($employee['birth_date'])) ?> (<?= $age ?> ans)</td>
                    </tr>
                    <tr>
                        <th>Date d'embauche :</th>
                        <td><?= date('d/m/Y', strtotime($employee['hire_date'])) ?> (<?= $anciennete ?> ans)</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Informations actuelles -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header bg-info text-white">
                <h6 class="mb-0">🏬 Département actuel</h6>
            </div>
            <div class="card-body">
                <?php if ($current_dept): ?>
                    <h5><?= htmlspecialchars($current_dept['dept_name']) ?></h5>
                    <p class="text-muted mb-0">
                        Depuis le <?= date('d/m/Y', strtotime($current_dept['from_date'])) ?>
                    </p>
                <?php else: ?>
                    <p class="text-muted">Non assigné</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header bg-success text-white">
                <h6 class="mb-0">💼 Poste actuel</h6>
            </div>
            <div class="card-body">
                <?php if ($current_title): ?>
                    <h5><?= htmlspecialchars($current_title['title']) ?></h5>
                    <p class="text-muted mb-0">
                        Depuis le <?= date('d/m/Y', strtotime($current_title['from_date'])) ?>
                    </p>
                <?php else: ?>
                    <p class="text-muted">Non défini</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header bg-warning">
                <h6 class="mb-0">💰 Salaire actuel</h6>
            </div>
            <div class="card-body">
                <?php if ($current_salary): ?>
                    <h5><?= number_format($current_salary['salary'], 0, ',', ' ') ?> $</h5>
                    <p class="text-muted mb-0">
                        Depuis le <?= date('d/m/Y', strtotime($current_salary['from_date'])) ?>
                    </p>
                <?php else: ?>
                    <p class="text-muted">Non défini</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Historiques -->
<div class="row">
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0">📜 Historique des départements</h6>
            </div>
            <div class="card-body">
                <?php if ($dept_history): ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($dept_history as $dept): ?>
                    <li class="list-group-item px-0">
                        <strong><?= htmlspecialchars($dept['dept_name']) ?></strong><br>
                        <small class="text-muted">
                            Du <?= date('d/m/Y', strtotime($dept['from_date'])) ?>
                            au <?= $dept['to_date'] == '9999-01-01' ? 'Aujourd\'hui' : date('d/m/Y', strtotime($dept['to_date'])) ?>
                        </small>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?>
                <p class="text-muted">Aucun historique</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0">📜 Historique des postes</h6>
            </div>
            <div class="card-body">
                <?php if ($title_history): ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($title_history as $title): ?>
                    <li class="list-group-item px-0">
                        <strong><?= htmlspecialchars($title['title']) ?></strong><br>
                        <small class="text-muted">
                            Du <?= date('d/m/Y', strtotime($title['from_date'])) ?>
                            au <?= $title['to_date'] == '9999-01-01' ? 'Aujourd\'hui' : date('d/m/Y', strtotime($title['to_date'])) ?>
                        </small>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?>
                <p class="text-muted">Aucun historique</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0">📜 Historique des salaires (10 derniers)</h6>
            </div>
            <div class="card-body">
                <?php if ($salary_history): ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($salary_history as $salary): ?>
                    <li class="list-group-item px-0">
                        <strong><?= number_format($salary['salary'], 0, ',', ' ') ?> $</strong><br>
                        <small class="text-muted">
                            Du <?= date('d/m/Y', strtotime($salary['from_date'])) ?>
                            au <?= $salary['to_date'] == '9999-01-01' ? 'Aujourd\'hui' : date('d/m/Y', strtotime($salary['to_date'])) ?>
                        </small>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?>
                <p class="text-muted">Aucun historique</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>