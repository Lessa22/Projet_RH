<?php
$page_title = "Ajouter un employé";
require_once '../config/database.php';
require_once '../includes/header.php';

$errors = [];
$success = '';

// Récupérer les départements et titres pour les listes déroulantes
$departments = $pdo->query("SELECT * FROM departments ORDER BY dept_name")->fetchAll();
$titles_list = $pdo->query("SELECT DISTINCT title FROM titles ORDER BY title")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validation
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
    if (empty($birth_date)) $errors[] = "La date de naissance est obligatoire";
    if (empty($hire_date)) $errors[] = "La date d'embauche est obligatoire";
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Générer un nouveau numéro d'employé
            $stmt = $pdo->query("SELECT MAX(emp_no) as max_emp FROM employees");
            $new_emp_no = $stmt->fetch()['max_emp'] + 1;
            
            // Insérer l'employé
            $sql = "INSERT INTO employees (emp_no, birth_date, first_name, last_name, gender, hire_date) 
                    VALUES (:emp_no, :birth_date, :first_name, :last_name, :gender, :hire_date)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':emp_no' => $new_emp_no,
                ':birth_date' => $birth_date,
                ':first_name' => $first_name,
                ':last_name' => $last_name,
                ':gender' => $gender,
                ':hire_date' => $hire_date
            ]);
            
            // Assigner au département
            if (!empty($dept_no)) {
                $sql = "INSERT INTO dept_emp (emp_no, dept_no, from_date, to_date) 
                        VALUES (:emp_no, :dept_no, :from_date, '9999-01-01')";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':emp_no' => $new_emp_no,
                    ':dept_no' => $dept_no,
                    ':from_date' => $hire_date
                ]);
            }
            
            // Assigner le titre
            if (!empty($title)) {
                $sql = "INSERT INTO titles (emp_no, title, from_date, to_date) 
                        VALUES (:emp_no, :title, :from_date, '9999-01-01')";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':emp_no' => $new_emp_no,
                    ':title' => $title,
                    ':from_date' => $hire_date
                ]);
            }
            
            // Assigner le salaire
            if (!empty($salary)) {
                $sql = "INSERT INTO salaries (emp_no, salary, from_date, to_date) 
                        VALUES (:emp_no, :salary, :from_date, '9999-01-01')";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':emp_no' => $new_emp_no,
                    ':salary' => $salary,
                    ':from_date' => $hire_date
                ]);
            }
            
            $pdo->commit();
            $success = "✅ Employé ajouté avec succès ! N° " . $new_emp_no;
            
            // Redirection après 2 secondes
            header("refresh:2;url=details.php?id=$new_emp_no");
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Erreur lors de l'ajout : " . $e->getMessage();
        }
    }
}
?>

<div class="row">
    <div class="col-md-8 offset-md-2">
        <h1 class="mb-4">➕ Ajouter un Employé</h1>
        
        <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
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
                                   value="<?= $_POST['first_name'] ?? '' ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nom *</label>
                            <input type="text" name="last_name" class="form-control" 
                                   value="<?= $_POST['last_name'] ?? '' ?>" required>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Genre *</label>
                            <select name="gender" class="form-select" required>
                                <option value="">Sélectionner...</option>
                                <option value="M" <?= ($_POST['gender'] ?? '') == 'M' ? 'selected' : '' ?>>Homme</option>
                                <option value="F" <?= ($_POST['gender'] ?? '') == 'F' ? 'selected' : '' ?>>Femme</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Date de naissance *</label>
                            <input type="date" name="birth_date" class="form-control" 
                                   value="<?= $_POST['birth_date'] ?? '' ?>" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Date d'embauche *</label>
                        <input type="date" name="hire_date" class="form-control" 
                               value="<?= $_POST['hire_date'] ?? date('Y-m-d') ?>" required>
                    </div>
                    
                    <hr class="my-4">
                    
                    <h5 class="mb-3">💼 Informations professionnelles</h5>
                    
                    <div class="mb-3">
                        <label class="form-label">Département</label>
                        <select name="dept_no" class="form-select">
                            <option value="">Aucun département</option>
                            <?php foreach ($departments as $dept): ?>
                            <option value="<?= $dept['dept_no'] ?>" 
                                <?= ($_POST['dept_no'] ?? '') == $dept['dept_no'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($dept['dept_name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Titre/Poste</label>
                        <input type="text" name="title" class="form-control" 
                               list="titles-list" value="<?= $_POST['title'] ?? '' ?>"
                               placeholder="Ex: Senior Engineer, Manager...">
                        <datalist id="titles-list">
                            <?php foreach ($titles_list as $t): ?>
                            <option value="<?= htmlspecialchars($t['title']) ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Salaire annuel ($)</label>
                        <input type="number" name="salary" class="form-control" 
                               value="<?= $_POST['salary'] ?? '' ?>" 
                               placeholder="Ex: 60000">
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                        <a href="index.php" class="btn btn-secondary">Annuler</a>
                        <button type="submit" class="btn btn-success">💾 Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>