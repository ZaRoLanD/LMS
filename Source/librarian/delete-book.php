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

    if (isset($_GET["id"]) && (int) $_GET["id"] > 0) {
        q("delete from books where id = ?", array((int) $_GET["id"]));

        ?>
        <script type="text/javascript">
            window.location="display-books.php";
        </script>
        <?php
        exit;
    }

    // Sans identifiant de livre : retour à la liste (plus de page blanche).
    ?>
    <script type="text/javascript">
        window.location="display-books.php";
    </script>
    <?php
?>
