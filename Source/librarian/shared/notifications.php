<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

$role = lms_require_login(null);
$rcfg = lms_role_config($role);
$user = lms_user_by_username($_SESSION[$rcfg['session_key']]);
$me   = $user['username'];

$page = '';
include __DIR__ . '/inc/header.php';

q("update messages set is_read = 1 where receiver_id = ?", array($user['id']));
$rows = q_all(
    "select m.*, u.name as sender_name
     from messages m
     left join users u on u.id = m.sender_id
     where m.receiver_id = ?
     order by m.id desc",
    array($user['id'])
);
?>
       <!--dashboard area-->
	<div class="dashboard-content">
		<div class="dashboard-header">
			<div class="container">
				<div class="row">
					<div class="col-md-6">
						<div class="left">
							<p><span>Tableau de bord</span><?php echo e($rcfg['panel']); ?></p>
						</div>
					</div>
					<div class="col-md-6">
						<div class="right text-right">
							<a href="dashboard.php?role=<?php echo urlencode($role); ?>"><i class="fas fa-home"></i>Accueil</a>
							<span class="disabled">Notifications</span>
						</div>
					</div>
                </div>
                <div class="col-md-12">
                    <table class="table table-bordered text-center table-striped">
                        <tr>
                            <th>Bibliothécaire</th>
                            <th>Titre</th>
                            <th>Message</th>
                            <th>Date</th>
                            <th></th>
                        </tr>
                        <?php foreach ($rows as $row) {
                                 echo "<tr>";
                                 echo "<td>"; echo e($row["sender_name"]); echo "</td>";
                                 echo "<td>"; echo e($row["title"]); echo "</td>";
                                 echo "<td>"; echo e($row["body"]); echo "</td>";
                                 echo "<td>"; echo e($row["sent_at"]); echo "</td>";
                                 echo "<td>";
                                 ?><a href="delete-message.php?id=<?php echo (int) $row["id"]; ?>&amp;role=<?php echo urlencode($role); ?>" title="Supprimer ce message" onclick="return confirm('Supprimer ce message ?');"><i class="fas fa-trash"></i></a><?php
                                 echo "</td>";
                                 echo "</tr>";
                             }
                        ?>
                    </table>
                </div>
			</div>
		</div>
	</div>

      <?php
           include __DIR__ . '/inc/footer.php';
       ?>
