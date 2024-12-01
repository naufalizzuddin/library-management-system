<?php 
  include "connection.php";
  $id = $_GET["id"];
  $res = mysqli_query($link, "UPDATE issue_books SET returned ='yes' WHERE id=$id");

  $bookname;
  $res2 = mysqli_query($link, "SELECT * FROM issue_books WHERE id = $id");

  while ($row = mysqli_fetch_array($res2)) {
    $bookname = $row["book_name"];
  }

  mysqli_query($link, "UPDATE add_books SET available_qty = available_qty + 1 WHERE book_name = '$bookname'");

?>

<script type="text/javascript">
  alert("Book returned");
  window.location="return_books.php";
</script>