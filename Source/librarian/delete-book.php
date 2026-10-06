<?php
    session_start();
    if (!isset($_SESSION["username"])) {
        ?>
        <script type="text/javascript">
            window.location="login.php";
        </script>
        <?php
    }

    include 'inc/connection.php';
    if (isset($_GET["id"])) {
        $id = $_GET["id"];
        q("delete from books where id = ?", array($id));

        ?>
        <script type="text/javascript">
            window.location="display-books.php";
        </script>
        <?php
    }



?>