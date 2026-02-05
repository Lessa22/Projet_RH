<?php
$page_title = "Historique des salaires";
require_once '../config/database.php';
require_once '../includes/header.php';

$emp_no = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$emp_no) {
    header('Location: ../employees/index.php');
    exit;
}

// Info employé
$sql = "SELECT CONCAT(first_name, ' ', last_name) as name FROM employees WHERE emp_no = :emp_no";
$stmt = $pdo->prepare($sql);
$stmt->execute([':emp_no' => $emp_no]);
$employee = $stmt->fetch();

if (!$employee) {
    echo '<div class="alert alert-danger">Employé introuvable</div>';
    require_once '../includes/footer.php';
    exit;
}

// Historique des salaires
$sql = "SELECT salary, from_date, to_date 
        FROM salaries 
        WHERE emp_no = :emp_no 
        ORDER BY from_date DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([':emp_no' => $emp_no]);
$salaries = $stmt->fetchAll();

// Statistiques
$current_salary = $salaries[0] ?? null;
$first_salary = end($salaries);
$min_salary = min(array_column($salaries, 'salary'));
$max_salary = max(array_column($salaries, 'salary'));
$avg_salary = array_sum(array_column($salaries, 'salary')) / count($salaries);

// Calculer l'évolution
if ($first_salary && $current_salary) {
    $evolution = (($current_salary['salary'] - $first_salary['salary']) / $first_salary['salary']) * 100;
}
?>

<div class="row mb-4">
    <div class="col-md-6">
        <h1>💰 Historique des Salaires</h1>
        <h4 class="text-muted"><?= htmlspecialchars($employee['name']) ?> (N° <?= $emp_no ?>)</h4>
    </div>
    <div class="col-md-6 text-end">
        <a href="../employees/details.php?id=<?= $emp_no ?>" class="btn btn-secondary">← Retour à la fiche</a>
    </div>
</div>

<!-- Statistiques -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="stat-card animate-item">
            <div class="stat-icon success">
                <span>💵</span>
            </div>
            <div class="stat-number"><?= number_format($current_salary['salary'] ?? 0, 0) ?>$</div>
            <div class="stat-label">Salaire Actuel</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card animate-item">
            <div class="stat-icon primary">
                <span>📊</span>
            </div>
            <div class="stat-number"><?= number_format($avg_salary, 0) ?>$</div>
            <div class="stat-label">Salaire Moyen</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card animate-item">
            <div class="stat-icon warning">
                <span>📈</span>
            </div>
            <div class="stat-number"><?= number_format($max_salary, 0) ?>$</div>
            <div class="stat-label">Maximum</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card animate-item">
            <div class="stat-icon info">
                <span>🔄</span>
            </div>
            <div class="stat-number">
                <?php if (isset($evolution)): ?>
                    <?= $evolution >= 0 ? '+' : '' ?><?= number_format($evolution, 1) ?>%
                <?php else: ?>
                    0%
                <?php endif; ?>
            </div>
            <div class="stat-label">Évolution Totale</div>
        </div>
    </div>
</div>

<!-- Historique détaillé -->
<div class="card animate-item">
    <div class="card-header">
        <h5 class="mb-0">📜 Historique Complet (<?= count($salaries) ?> modifications)</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Période</th>
                        <th>Du</th>
                        <th>Au</th>
                        <th>Durée</th>
                        <th>Salaire</th>
                        <th>Évolution</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $previous_salary = null;
                    foreach ($salaries as $index => $sal): 
                        $is_current = ($sal['to_date'] == '9999-01-01');
                        $from = new DateTime($sal['from_date']);
                        $to = $is_current ? new DateTime() : new DateTime($sal['to_date']);
                        $duration = $from->diff($to);
                        $years = $duration->y;
                        $months = $duration->m;
                        
                        // Calculer l'évolution
                        $change = null;
                        $change_percent = null;
                        if ($previous_salary !== null) {
                            $change = $sal['salary'] - $previous_salary;
                            $change_percent = ($change / $previous_salary) * 100;
                        }
                        $previous_salary = $sal['salary'];
                    ?>
                    <tr class="<?= $is_current ? 'table-success' : '' ?>">
                        <td>
                            <?php if ($is_current): ?>
                            <span class="badge badge-success">Actuel</span>
                            <?php else: ?>
                            #<?= count($salaries) - $index ?>
                            <?php endif; ?>
                        </td>
                        <td><?= date('d/m/Y', strtotime($sal['from_date'])) ?></td>
                        <td><?= $is_current ? "Aujourd'hui" : date('d/m/Y', strtotime($sal['to_date'])) ?></td>
                        <td>
                            <?= $years > 0 ? $years . ' an' . ($years > 1 ? 's' : '') : '' ?>
                            <?= $months > 0 ? ' ' . $months . ' mois' : '' ?>
                        </td>
                        <td>
                            <strong class="h5 text-success">
                                <?= number_format($sal['salary'], 0, ',', ' ') ?> $
                            </strong>
                        </td>
                        <td>
                            <?php if ($change !== null): ?>
                                <?php if ($change > 0): ?>
                                <span class="badge badge-success">
                                    ↗️ +<?= number_format($change, 0, ',', ' ') ?>$ 
                                    (+<?= number_format($change_percent, 1) ?>%)
                                </span>
                                <?php elseif ($change < 0): ?>
                                <span class="badge badge-danger">
                                    ↘️ <?= number_format($change, 0, ',', ' ') ?>$ 
                                    (<?= number_format($change_percent, 1) ?>%)
                                </span>
                                <?php else: ?>
                                <span class="badge badge-secondary">→ Inchangé</span>
                                <?php endif; ?>
                            <?php else: ?>
                            <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>