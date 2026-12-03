<?php
	  session_start();
      if (!isset($_SESSION["username"])) {
            ?>
                <script type="text/javascript">
                    window.location="login.php";
                </script>
            <?php
        exit;
    }  
         
	include 'inc/connection.php';
	if (isset($_GET["id"])) {
		$id = $_GET["id"];
		q("delete from book_loans where id = ?", array($id));
		?>
		<script type="text/javascript">
			window.location="issued-books.php";
		</script>
		<?php
	}
	else{
		?>
		<script type="text/javascript">
			window.location="issued-books.php";
		</script>
		<?php
	}


 ?>