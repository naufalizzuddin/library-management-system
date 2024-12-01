<?php 
  include "connection.php";
  if(!isset($_GET["id"])) {
    ?> 
      <script type="text/javascript">
       window.location="display_books.php";
      </script>
    <?php
  }

  $id = $_GET["id"];
  mysqli_query($link, "DELETE FROM add_books WHERE id = $id");
?>

<script type="text/javascript">
  window.location="display_books.php";
</script>