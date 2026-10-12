<?php
/**
 * Issue a book to a teacher: writes a row into the unified `book_loans`
 * table and decrements `books.available` in the same transaction.
 */
require_once __DIR__ . '/inc/db.php';

session_start();
if (!lms_current_librarian()) {
    header('Location: login.php');
    exit;
}

$page = '';
include 'inc/header.php';

$rdate = date("Y-m-d", strtotime("+30 days"));

// ------------------------------------------------------------------
// Step 1 submit: member picked -> load the profile to fill the form
// ------------------------------------------------------------------
if (isset($_POST["submit1"])) {
    $member = q_one(
        "select u.id, u.name, u.username, u.email, u.phone, u.role,
                tp.idno, tp.lecturer
         from users u
         join teacher_profiles tp on tp.user_id = u.id
         where tp.idno = ?",
        array($_POST["idn"])
    );

    if ($member) {
        $_SESSION["issue_member_id"] = (int) $member['id'];
    }
}

$member = isset($_SESSION["issue_member_id"])
    ? q_one(
        "select u.id, u.name, u.username, u.email, u.phone, u.role,
                tp.idno, tp.lecturer
         from users u
         join teacher_profiles tp on tp.user_id = u.id
         where u.id = ?",
        array((int) $_SESSION["issue_member_id"])
      )
    : null;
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
						<span class="disabled">Prêter à un enseignant</span>
					</div>
				</div>
			</div>
			<div class="issueBook">
				<div class="row">
					<div class="col-md-6">
						<div class="issue-wrapper">
							<form action="" class="form-control" method="post" name="idn">
								<table class="table">
									<tr>
										<td class="">
											<select name="idn" id="" class="form-control">
											 <?php
                                                $id_rows = q_all(
                                                    "select tp.idno
                                                     from teacher_profiles tp
                                                     join users u on u.id = tp.user_id
                                                     where u.role = 'teacher'
                                                     order by tp.idno"
                                                );
                                                foreach ($id_rows as $row) {
                                                    echo "<option>";
                                                    echo e($row["idno"]);
                                                    echo "</option>";
                                                }
                                            ?>
											</select>
										</td>
										<td>
											<input type="submit" class="btn btn-info" value="Sélectionner" name="submit1">
										</td>
									</tr>
								</table>
								<?php if ($member) { ?>
								<table class="table table-bordered">
                                    <tr>
                                        <td>
                                           <input type="text" class="form-control" value="<?php echo e(lms_role_label($member['role'])); ?>" disabled>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                           <input type="text" class="form-control" value="<?php echo e($member['idno']); ?>" disabled>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                           <input type="text" class="form-control" value="<?php echo e($member['name']); ?>" disabled>
                                        </td>
                                    </tr>
                                     <tr>
                                        <td>
                                           <input type="text" class="form-control" value="<?php echo e($member['lecturer']); ?>" disabled>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                           <input type="text" class="form-control" value="<?php echo e($member['phone']); ?>" disabled>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                           <input type="text" class="form-control" value="<?php echo e($member['email']); ?>" disabled>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                            <select name="book_id" class="form-control">
                                                <?php
                                                        $book_rows = q_all("select id, title from books order by title");
                                                        foreach ($book_rows as $row) {
                                                            echo "<option value=\"" . (int) $row["id"] . "\">";
                                                            echo e($row["title"]);
                                                            echo "</option>";
                                                        }
                                                    ?>
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                           <input type="text" class="form-control" value="<?php echo lms_date_fr(date("Y-m-d")); ?>" disabled>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                           <input type="text" class="form-control" value="<?php echo lms_date_fr($rdate); ?>" disabled>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                           <input type="text" class="form-control" value="<?php echo e($member['username']); ?>" disabled>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                           <input type="submit" name="submit2" class="btn btn-info" value="Prêter le livre">
                                        </td>
                                    </tr>
                                </table>
                              <?php } ?>
							</form>
							<?php
                                if (isset($_POST["submit2"]) && isset($_SESSION["issue_member_id"])) {
                                    $book_id   = (int) $_POST["book_id"];
                                    $member_id = (int) $_SESSION["issue_member_id"];

                                    $book = q_one("select * from books where id = ?", array($book_id));
                                    if (!$book) {
                                        ?>
                                        <div class="alert alert-danger col-lg-6 col-lg-push-3">
                                        <strong style="">Livre inconnu.</strong>
                                        </div>
                                      <?php
                                    } elseif ((int) $book['available'] <= 0) {
                                        ?>
                                        <div class="alert alert-danger col-lg-6 col-lg-push-3">
                                        <strong style="">Ce livre n'est pas disponible.</strong>
                                        </div>
                                      <?php
                                    } else {
                                        // Loan + stock decrement atomically.
                                        db()->beginTransaction();
                                        try {
                                            q(
                                                "insert into book_loans (user_id, book_id, book_title, issue_date, due_date, returned_at, created_at)
                                                 values (?, ?, ?, ?, ?, null, now())",
                                                array($member_id, $book_id, $book['title'], date("Y-m-d"), $rdate)
                                            );
                                            q(
                                                "update books set available = available - 1 where id = ? and available > 0",
                                                array($book_id)
                                            );
                                            db()->commit();
                                            unset($_SESSION["issue_member_id"]);
                                            ?>
                                                <script type="text/javascript">
                                                    alert("Livre prêté avec succès");
                                                    window.location.href=window.location.href;
                                                </script>
                                            <?php
                                        } catch (PDOException $ex) {
                                            db()->rollBack();
                                            ?>
                                                <div class="alert alert-danger col-lg-6 col-lg-push-3">
                                                <strong style="">Échec du prêt, veuillez réessayer.</strong>
                                                </div>
                                            <?php
                                        }
                                    }
                                }
                             ?>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

	<?php
		include 'inc/footer.php';
	 ?>
