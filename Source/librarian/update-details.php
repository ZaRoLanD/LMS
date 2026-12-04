<?php
/**
 * Modifier un livre : tous les champs de `books` sont éditables et
 * l'image / le fichier peuvent être remplacés (facultatif).
 *
 * Ouvert depuis display-books.php (?id=) ou via le sélecteur affiché
 * quand aucun livre n'est choisi.
 */
require_once __DIR__ . '/inc/db.php';

session_start();
if (!lms_current_librarian()) {
    header('Location: login.php');
    exit;
}

$page = 'books';
include 'inc/header.php';

$id       = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$book     = $id ? q_one("select * from books where id = ?", array($id)) : null;
$done     = false;
$error    = '';
$notfound = $id > 0 && !$book;

if ($book && isset($_POST['submit'])) {
    $title       = trim(isset($_POST['title']) ? $_POST['title'] : '');
    $author      = trim(isset($_POST['author']) ? $_POST['author'] : '');
    $publication = trim(isset($_POST['publication']) ? $_POST['publication'] : '');
    $price_raw   = trim(isset($_POST['price']) ? $_POST['price'] : '');
    $qty_raw     = trim(isset($_POST['quantity']) ? $_POST['quantity'] : '');
    $avail_raw   = trim(isset($_POST['available']) ? $_POST['available'] : '');
    $date_raw    = trim(isset($_POST['purchase_date']) ? $_POST['purchase_date'] : '');

    $price = (float) str_replace(',', '.', $price_raw);
    $qty   = max(0, (int) $qty_raw);
    $avail = max(0, (int) $avail_raw);
    if ($avail > $qty) {
        $avail = $qty;
    }

    $pdate = null;
    if ($date_raw !== '') {
        $ts = strtotime($date_raw);              // accepte aaaa-mm-jj et jj/mm/aaaa
        if ($ts !== false) {
            $pdate = date('Y-m-d', $ts);
        }
    }

    $image = $book['image_path'];
    $file  = $book['file_path'];

    if ($title === '' || $author === '' || $publication === '') {
        $error = 'Le titre, l\'auteur et la publication sont obligatoires.';
    } elseif ($price < 0) {
        $error = 'Le prix ne peut pas être négatif.';
    } elseif ($date_raw !== '' && $pdate === null) {
        $error = 'Date d\'achat invalide.';
    }

    if ($error === ''
        && isset($_FILES['f1']['error'])
        && $_FILES['f1']['error'] !== UPLOAD_ERR_NO_FILE) {
        $new = lms_upload_file('f1', 'books-image', lms_allowed_image_types());
        if ($new === null) {
            $error = 'Image refusée : formats acceptés JPG, JPEG, PNG, GIF, WEBP.';
        } else {
            $image = $new;
        }
    }

    if ($error === ''
        && isset($_FILES['file']['error'])
        && $_FILES['file']['error'] !== UPLOAD_ERR_NO_FILE) {
        $new = lms_upload_file('file', 'books-file', lms_allowed_book_types());
        if ($new === null) {
            $error = 'Fichier refusé : formats acceptés PDF et EPUB.';
        } else {
            $file = $new;
        }
    }

    if ($error === '') {
        q(
            "update books
             set title = ?, author = ?, publication = ?, purchase_date = ?,
                 price = ?, quantity = ?, available = ?, image_path = ?, file_path = ?
             where id = ?",
            array($title, $author, $publication, $pdate, $price, $qty, $avail, $image, $file, $id)
        );
        $book = q_one("select * from books where id = ?", array($id));
        $done = true;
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
							<a href="display-books.php"><i class="fas fa-list"></i>Lister les livres</a>
							<span class="disabled">Modifier un livre</span>
						</div>
					</div>
				</div>
				<div class="bstore">
					<?php if ($notfound) { ?>
						<div class="alert alert-danger">
							<strong>Livre introuvable.</strong>
							<a href="update-details.php">Choisir un autre livre</a>
						</div>
					<?php } ?>

					<?php if (!$book && !$notfound) { ?>
						<form action="" method="get" class="books-search">
							<table class="table table-bordered">
								<tr>
									<td>
										<select name="id" class="form-control" required="">
											<option value="">— Choisir un livre —</option>
											<?php foreach (q_all("select id, title from books order by title") as $row) { ?>
												<option value="<?php echo (int) $row['id']; ?>"><?php echo e($row['title']); ?></option>
											<?php } ?>
										</select>
									</td>
									<td>
										<input type="submit" class="btn btn-info form-control" value="Modifier ce livre">
									</td>
								</tr>
							</table>
						</form>
					<?php } ?>

					<?php if ($error !== '') { ?>
						<div class="alert alert-danger"><strong>Erreur !</strong> <?php echo e($error); ?></div>
					<?php } ?>

					<?php if ($done && $book) { ?>
						<div class="alert alert-success">
							<strong>Succès !</strong> Le livre « <?php echo e($book['title']); ?> » a été mis à jour.
							<a href="display-books.php">Retour à la liste</a>
						</div>
					<?php } ?>

					<?php if ($book && !$done) {
						$date_value = '';
						if (!empty($book['purchase_date']) && $book['purchase_date'] !== '0000-00-00') {
							$ts = strtotime($book['purchase_date']);
							$date_value = $ts !== false ? date('Y-m-d', $ts) : '';
						}
					?>
						<form action="update-details.php?id=<?php echo (int) $book['id']; ?>" method="post" enctype="multipart/form-data">
							<table class="table table-bordered">
								<tr>
									<td>Titre du livre</td>
									<td><input type="text" class="form-control" name="title" value="<?php echo e($book['title']); ?>" required=""></td>
								</tr>
								<tr>
									<td>Auteur</td>
									<td><input type="text" class="form-control" name="author" value="<?php echo e($book['author']); ?>" required=""></td>
								</tr>
								<tr>
									<td>Publication</td>
									<td><input type="text" class="form-control" name="publication" value="<?php echo e($book['publication']); ?>" required=""></td>
								</tr>
								<tr>
									<td>Date d'achat</td>
									<td><input type="date" class="form-control" name="purchase_date" value="<?php echo e($date_value); ?>"></td>
								</tr>
								<tr>
									<td>Prix</td>
									<td><input type="text" class="form-control" name="price" value="<?php echo e(number_format((float) $book['price'], 2, '.', '')); ?>" required=""></td>
								</tr>
								<tr>
									<td>Quantité totale</td>
									<td><input type="number" min="0" class="form-control" name="quantity" value="<?php echo (int) $book['quantity']; ?>" required=""></td>
								</tr>
								<tr>
									<td>Disponibles</td>
									<td><input type="number" min="0" class="form-control" name="available" value="<?php echo (int) $book['available']; ?>" required=""></td>
								</tr>
								<tr>
									<td>Image du livre</td>
									<td>
										<input type="file" class="form-control" name="f1" accept=".jpg,.jpeg,.png,.gif,.webp">
										<img src="../<?php echo e($book['image_path']); ?>" alt="" height="80" loading="lazy">
										<small>Laisser vide pour conserver l'image actuelle.</small>
									</td>
								</tr>
								<tr>
									<td>Fichier du livre</td>
									<td>
										<input type="file" class="form-control" name="file" accept=".pdf,.epub">
										<small>Laisser vide pour conserver le fichier actuel.</small>
									</td>
								</tr>
							</table>
							<div class="submit mt-20">
								<input type="submit" name="submit" class="btn btn-info submit" value="Enregistrer les modifications">
							</div>
						</form>
					<?php } ?>
				</div>
			</div>
		</div>
	</div>

	<?php
		include 'inc/footer.php';
	?>
