<?php
$page_title = "Modifier un employé";
require_once '../config/database.php';
require_once '../includes/header.php';

$emp_no = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$errors = [];
$success = '';

if (!$emp_no) {
    header('Location: index.php');
    exit;
}

// Récupérer l'employé
$sql = "SELECT * FROM employees WHERE emp_no = :emp_no";
$stmt = $pdo->prepare($sql);
$stmt->execute([':emp_no' => $emp_no]);
$employee = $stmt->fetch();

if (!$employee) {
    echo '<div class="alert alert-danger">Employé introuvable</div>';
    require_once '../includes/footer.php';
    exit;
}

// Récupérer les départements
$departments = $pdo->query("SELECT * FROM departments ORDER BY dept_name")->fetchAll();
$titles_list = $pdo->query("SELECT DISTINCT title FROM titles ORDER BY title")->fetchAll();

// Département actuel
$sql = "SELECT dept_no FROM dept_emp WHERE emp_no = :emp_no AND to_date = '9999-01-01'";
$stmt = $pdo->prepare($sql);
$stmt->execute([':emp_no' => $emp_no]);
$current_dept = $stmt->fetch();

// Titre actuel
$sql = "SELECT title FROM titles WHERE emp_no = :emp_no AND to_date = '9999-01-01'";
$stmt = $pdo->prepare($sql);
$stmt->execute([':emp_no' => $emp_no]);
$current_title = $stmt->fetch();

// Salaire actuel
$sql = "SELECT salary FROM salaries WHERE emp_no = :emp_no AND to_date = '9999-01-01'";
$stmt = $pdo->prepare($sql);
$stmt->execute([':emp_no' => $emp_no]);
$current_salary = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $gender = $_POST['gender'] ?? '';
    $birth_date = $_POST['birth_date'] ?? '';
    $hire_date = $_POST['hire_date'] ?? '';
    $dept_no = $_POST['dept_no'] ?? '';
    $title = trim($_POST['title'] ?? '');
    $salary = $_POST['salary'] ?? '';
    
    if (empty($first_name)) $errors[] = "Le prénom est obligatoire";
    if (empty($last_name)) $errors[] = "Le nom est obligatoire";
    if (!in_array($gender, ['M', 'F'])) $errors[] = "Le genre est invalide";
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Mettre à jour les infos de base
            $sql = "UPDATE employees SET 
                    first_name = :first_name,
                    last_name = :last_name,
                    gender = :gender,
                    birth_date = :birth_date,
                    hire_date = :hire_date
                    WHERE emp_no = :emp_no";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':first_name' => $first_name,
                ':last_name' => $last_name,
                ':gender' => $gender,
                ':birth_date' => $birth_date,
                ':hire_date' => $hire_date,
                ':emp_no' => $emp_no
            ]);
            
            // Mettre à jour le département si changé
            if ($dept_no && (!$current_dept || $current_dept['dept_no'] != $dept_no)) {
                // Fermer l'ancien département
                if ($current_dept) {
                    $sql = "UPDATE dept_emp SET to_date = CURDATE() 
                            WHERE emp_no = :emp_no AND to_date = '9999-01-01'";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([':emp_no' => $emp_no]);
                }
                
                // Ajouter le nouveau
                $sql = "INSERT INTO dept_emp (emp_no, dept_no, from_date, to_date) 
                        VALUES (:emp_no, :dept_no, CURDATE(), '9999-01-01')";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':emp_no' => $emp_no, ':dept_no' => $dept_no]);
            }
            
            // Mettre à jour le titre si changé
            if ($title && (!$current_title || $current_title['title'] != $title)) {
                // Fermer l'ancien titre
                if ($current_title) {
                    $sql = "UPDATE titles SET to_date = CURDATE() 
                            WHERE emp_no = :emp_no AND to_date = '9999-01-01'";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([':emp_no' => $emp_no]);
                }
                
                // Ajouter le nouveau
                $sql = "INSERT INTO titles (emp_no, title, from_date, to_date) 
                        VALUES (:emp_no, :title, CURDATE(), '9999-01-01')";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':emp_no' => $emp_no, ':title' => $title]);
            }
            
            // Mettre à jour le salaire si changé
            if ($salary && (!$current_salary || $current_salary['salary'] != $salary)) {
                // Fermer l'ancien salaire
                if ($current_salary) {
                    $sql = "UPDATE salaries SET to_date = CURDATE() 
                            WHERE emp_no = :emp_no AND to_date = '9999-01-01'";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([':emp_no' => $emp_no]);
                }
                
                // Ajouter le nouveau
                $sql = "INSERT INTO salaries (emp_no, salary, from_date, to_date) 
                        VALUES (:emp_no, :salary, CURDATE(), '9999-01-01')";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':emp_no' => $emp_no, ':salary' => $salary]);
            }
            
            $pdo->commit();
            $success = "✅ Employé modifié avec succès !";
            
            // Recharger les données
            $employee['first_name'] = $first_name;
            $employee['last_name'] = $last_name;
            $employee['gender'] = $gender;
            $employee['birth_date'] = $birth_date;
            $employee['hire_date'] = $hire_date;
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Erreur lors de la modification : " . $e->getMessage();
        }
    }
}
?>

<div class="row">
    <div class="col-md-8 offset-md-2">
        <h1 class="mb-4">✏️ Modifier l'Employé N° <?= $emp_no ?></h1>
        
        <?php if ($success): ?>
        <div class="alert alert-success">
            <?= $success ?>
            <a href="details.php?id=<?= $emp_no ?>" class="alert-link">Voir la fiche</a>
        </div>
        <?php endif; ?>
        
        <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                <li><?= $error ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-body">
                <form method="POST">
                    <h5 class="mb-3">👤 Informations personnelles</h5>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Prénom *</label>
                            <input type="text" name="first_name" class="form-control" 
                                   value="<?= htmlspecialchars($_POST['first_name'] ?? $employee['first_name']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nom *</label>
                            <input type="text" name="last_name" class="form-control" 
                                   value="<?= htmlspecialchars($_POST['last_name'] ?? $employee['last_name']) ?>" required>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Genre *</label>
                            <select name="gender" class="form-select" required>
                                <option value="M" <?= ($employee['gender'] == 'M') ? 'selected' : '' ?>>Homme</option>
                                <option value="F" <?= ($employee['gender'] == 'F') ? 'selected' : '' ?>>Femme</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Date de naissance *</label>
                            <input type="date" name="birth_date" class="form-control" 
                                   value="<?= $_POST['birth_date'] ?? $employee['birth_date'] ?>" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Date d'embauche *</label>
                        <input type="date" name="hire_date" class="form-control" 
                               value="<?= $_POST['hire_date'] ?? $employee['hire_date'] ?>" required>
                    </div>
                    
                    <hr class="my-4">
                    
                    <h5 class="mb-3">💼 Informations professionnelles</h5>
                    
                    <div class="mb-3">
                        <label class="form-label">Département</label>
                        <select name="dept_no" class="form-select">
                            <option value="">Aucun département</option>
                            <?php foreach ($departments as $dept): ?>
                            <option value="<?= $dept['dept_no'] ?>" 
                                <?= ($current_dept && $current_dept['dept_no'] == $dept['dept_no']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($dept['dept_name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Changer le département créera un nouvel historique</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Titre/Poste</label>
                        <input type="text" name="title" class="form-control" 
                               list="titles-list" 
                               value="<?= htmlspecialchars($current_title['title'] ?? '') ?>">
                        <datalist id="titles-list">
                            <?php foreach ($titles_list as $t): ?>
                            <option value="<?= htmlspecialchars($t['title']) ?>">
                            <?php endforeach; ?>
                        </datalist>
                        <small class="text-muted">Changer le titre créera un nouvel historique</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Salaire annuel ($)</label>
                        <input type="number" name="salary" class="form-control" 
                               value="<?= $current_salary['salary'] ?? '' ?>">
                        <small class="text-muted">Changer le salaire créera un nouvel historique</small>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                        <a href="details.php?id=<?= $emp_no ?>" class="btn btn-secondary">Annuler</a>
                        <button type="submit" class="btn btn-warning">💾 Enregistrer les modifications</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>