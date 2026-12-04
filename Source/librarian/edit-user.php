<?php
/**
 * Modifier un membre (étudiant ou enseignant) : coordonnées, statut,
 * profil (matricule / semestre / département ou matière enseignée)
 * et mot de passe facultatif. La suppression est proposée en bas de page.
 */
require_once __DIR__ . '/inc/db.php';

session_start();
if (!lms_current_librarian()) {
    header('Location: login.php');
    exit;
}

$page = 'members';
include 'inc/header.php';

$id   = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$user = $id ? q_one(
    "select u.*, sp.regno, sp.semester, sp.department, sp.session_year,
            tp.idno, tp.lecturer
     from users u
     left join student_profiles sp on sp.user_id = u.id
     left join teacher_profiles tp on tp.user_id = u.id
     where u.id = ? and u.role in ('student','teacher')",
    array($id)
) : null;

$errors = array();
$saved  = false;

if ($user) {
    $role     = $user['role'];
    $name     = $user['name'];
    $email    = $user['email'];
    $phone    = $user['phone'];
    $address  = $user['address'];
    $status   = $user['status'];
    $regno    = (string) $user['regno'];
    $semester = (string) $user['semester'];
    $dept     = (string) $user['department'];
    $session  = (string) $user['session_year'];
    $idno     = (string) $user['idno'];
    $lecturer = (string) $user['lecturer'];

    if (isset($_POST['submit'])) {
        $name     = trim(isset($_POST['name']) ? $_POST['name'] : '');
        $email    = trim(isset($_POST['email']) ? $_POST['email'] : '');
        $phone    = trim(isset($_POST['phone']) ? $_POST['phone'] : '');
        $address  = trim(isset($_POST['address']) ? $_POST['address'] : '');
        $status   = isset($_POST['status']) ? (string) $_POST['status'] : '';
        $password = isset($_POST['password']) ? (string) $_POST['password'] : '';
        $regno    = trim(isset($_POST['regno']) ? $_POST['regno'] : '');
        $semester = trim(isset($_POST['semester']) ? $_POST['semester'] : '');
        $dept     = trim(isset($_POST['department']) ? $_POST['department'] : '');
        $session  = trim(isset($_POST['session_year']) ? $_POST['session_year'] : '');
        $idno     = trim(isset($_POST['idno']) ? $_POST['idno'] : '');
        $lecturer = trim(isset($_POST['lecturer']) ? $_POST['lecturer'] : '');

        if ($name === '' || $email === '' || $phone === '') {
            $errors[] = 'Le nom, l\'e-mail et le téléphone sont obligatoires.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Adresse e-mail invalide.';
        }
        if (!in_array($status, array('pending', 'active', 'rejected'), true)) {
            $errors[] = 'Statut invalide.';
        }
        if (q_exists("select id from users where email = ? and id <> ?", array($email, $id))) {
            $errors[] = 'Cet e-mail est déjà utilisé par un autre compte.';
        }
        if (q_exists("select id from users where phone = ? and id <> ?", array($phone, $id))) {
            $errors[] = 'Ce numéro de téléphone est déjà utilisé par un autre compte.';
        }
        if ($password !== '' && strlen($password) < 6) {
            $errors[] = 'Le nouveau mot de passe doit contenir au moins 6 caractères.';
        }

        if ($role === 'student') {
            if ($regno === '' || $semester === '' || $dept === '' || $session === '') {
                $errors[] = 'Matricule, semestre, département et session sont obligatoires.';
            } elseif (q_exists("select user_id from student_profiles where regno = ? and user_id <> ?", array($regno, $id))) {
                $errors[] = 'Ce matricule est déjà enregistré.';
            }
        } else {
            if ($idno === '' || $lecturer === '') {
                $errors[] = 'Matricule et matière enseignée sont obligatoires.';
            } elseif (q_exists("select user_id from teacher_profiles where idno = ? and user_id <> ?", array($idno, $id))) {
                $errors[] = 'Ce matricule est déjà enregistré.';
            }
        }

        if (!$errors) {
            q(
                "update users set name = ?, email = ?, phone = ?, address = ?, status = ?
                 where id = ? and role in ('student','teacher')",
                array($name, $email, $phone, $address, $status, $id)
            );
            if ($password !== '') {
                q("update users set password = ? where id = ?", array(lms_hash_password($password), $id));
            }
            if ($role === 'student') {
                q(
                    "update student_profiles set regno = ?, semester = ?, department = ?, session_year = ?
                     where user_id = ?",
                    array($regno, $semester, $dept, $session, $id)
                );
            } else {
                q(
                    "update teacher_profiles set idno = ?, lecturer = ? where user_id = ?",
                    array($idno, $lecturer, $id)
                );
            }
            $saved = true;
        }
    }
}
?>
	<!--dashboard area-->
	<div class="dashboard-content">
		<div class="dashboard-header">
			<div class="container">
				<div class="row">
					<div class="col-md-6">
						<div class="left">
							<p><span>Tableau de bord</span>Panneau de contrôle</p>
						</div>
					</div>
					<div class="col-md-6">
						<div class="right text-right">
							<a href="dashboard.php"><i class="fas fa-home"></i>Accueil</a>
							<a href="view-users.php"><i class="fas fa-users"></i>Membres</a>
							<span class="disabled">Modifier un utilisateur</span>
						</div>
					</div>
				</div>
				<div class="addUser">
					<?php if (!$user) { ?>
						<div class="alert alert-danger">
							<strong>Utilisateur introuvable.</strong>
							<a href="view-users.php">Retour aux membres</a>
						</div>
					<?php } ?>

					<?php foreach ($errors as $message) { ?>
						<div class="alert alert-danger"><strong>Erreur !</strong> <?php echo e($message); ?></div>
					<?php } ?>

					<?php if ($saved) { ?>
						<div class="alert alert-success">
							<strong>Succès !</strong> Le compte de <?php echo e($name); ?> a été mis à jour.
							<a href="view-users.php">Retour aux membres</a>
						</div>
					<?php } ?>

					<?php if ($user) {
						$sem_options = array('1er', '2e', '3e', '4e', '5e', '6e', '7e', '8e');
						if ($semester !== '' && !in_array($semester, $sem_options, true)) {
							array_unshift($sem_options, $semester);
						}
						$dept_options = array('CSE', 'EEE', 'ECE', 'BBA', 'Autres');
						if ($dept !== '' && !in_array($dept, $dept_options, true)) {
							array_unshift($dept_options, $dept);
						}
					?>
						<div class="reg-body user-content">
							<h4 style="text-align: center; margin-bottom: 25px;">
								Modifier — <?php echo e(lms_role_label($role)); ?>
							</h4>
							<form action="edit-user.php?id=<?php echo (int) $user['id']; ?>" class="form-inline" method="post">
								<div class="form-group">
									<label class="text-right">Nom <span>*</span></label>
									<input type="text" class="form-control custom" name="name" value="<?php echo e($name); ?>" required="">
								</div>
								<div class="form-group">
									<label>Nom d'utilisateur</label>
									<input type="text" class="form-control custom" value="<?php echo e($user['username']); ?>" disabled="">
								</div>
								<div class="form-group">
									<label>Nouveau mot de passe</label>
									<input type="password" class="form-control custom" name="password" value="" placeholder="Laisser vide pour ne pas changer">
								</div>
								<div class="form-group">
									<label>E-mail <span>*</span></label>
									<input type="text" class="form-control custom" name="email" value="<?php echo e($email); ?>" required="">
								</div>
								<div class="form-group">
									<label>Téléphone <span>*</span></label>
									<input type="text" class="form-control custom" name="phone" value="<?php echo e($phone); ?>" required="">
								</div>
								<div class="form-group">
									<label>Statut <span>*</span></label>
									<select class="form-control custom" name="status">
										<option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>En attente</option>
										<option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Actif</option>
										<option value="rejected" <?php echo $status === 'rejected' ? 'selected' : ''; ?>>Rejeté</option>
									</select>
								</div>
								<?php if ($role === 'student') { ?>
									<div class="form-group">
										<label>Matricule <span>*</span></label>
										<input type="text" class="form-control custom" name="regno" value="<?php echo e($regno); ?>" required="">
									</div>
									<div class="form-group">
										<label>Semestre <span>*</span></label>
										<select class="form-control custom" name="semester">
											<?php foreach ($sem_options as $option) { ?>
												<option <?php echo $option === $semester ? 'selected' : ''; ?>><?php echo e($option); ?></option>
											<?php } ?>
										</select>
									</div>
									<div class="form-group">
										<label>Département <span>*</span></label>
										<select class="form-control custom" name="department">
											<?php foreach ($dept_options as $option) { ?>
												<option <?php echo $option === $dept ? 'selected' : ''; ?>><?php echo e($option); ?></option>
											<?php } ?>
										</select>
									</div>
									<div class="form-group">
										<label>Session <span>*</span></label>
										<input type="text" class="form-control custom" name="session_year" value="<?php echo e($session); ?>" required="">
									</div>
								<?php } else { ?>
									<div class="form-group">
										<label>Matricule <span>*</span></label>
										<input type="text" class="form-control custom" name="idno" value="<?php echo e($idno); ?>" required="">
									</div>
									<div class="form-group">
										<label>Matière enseignée <span>*</span></label>
										<input type="text" class="form-control custom" name="lecturer" value="<?php echo e($lecturer); ?>" required="">
									</div>
								<?php } ?>
								<div class="form-group">
									<label>Adresse</label>
									<textarea name="address" class="form-control custom" placeholder="Adresse"><?php echo e($address); ?></textarea>
								</div>
								<div class="submit">
									<input type="submit" value="Enregistrer les modifications" name="submit" class="btn change text-center">
								</div>
							</form>

							<p style="margin-top: 30px;">
								<a href="delete-user.php?id=<?php echo (int) $user['id']; ?>"
								   class="btn btn-danger"
								   onclick="return confirm('Supprimer définitivement ce compte ? Son profil et ses emprunts seront supprimés, ses amendes et demandes seront conservées sans titulaire.');">
									<i class="fas fa-trash"></i> Supprimer ce compte
								</a>
							</p>
						</div>
					<?php } ?>
				</div>
			</div>
		</div>
	</div>

	<?php
		include 'inc/footer.php';
	?>
