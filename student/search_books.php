<?php 
  include "connection.php";
  include "header.php";
?>

        <!-- page content area main -->
        <div class="right_col" role="main">
            <div class="">
                <div class="page-title">
                    <div class="title_left">
                        <h3>Search Books</h3>
                    </div>

                    <div class="title_right">
                        </div>
                    </div>
                </div>

                <div class="clearfix"></div>
                <div class="row" style="min-height:500px">
                    <div class="col-md-12 col-sm-12 col-xs-12">
                        <div class="x_panel">
                            <div class="x_content">

                                <form action="" method="post" name="form1">
                                  <table class="table">
                                    <tr>
                                      <td>
                                        <input type="text" name="search" placeholder="Search Books" class="form-control">
                                      </td>
                                      <td>
                                        <input type="submit" name="submit1" value="Search Books" class="form-control btn-primary">
                                      </td>
                                    </tr>
                                  </table> 
                                </form>
                                <?php 

                                  if (isset($_POST["submit1"])) {
                                    $res = mysqli_query($link, "SELECT * FROM add_books WHERE book_name LIKE ('%$_POST[search]%')");

                                    echo "<div class='container'>";
                                    echo "<div class='row'>";

                                    while ($row = mysqli_fetch_array($res)) {
                                      echo "<div class='col-md-3 col-sm-6 mb-4'>";
                                      echo "<div class='card shadow-sm' style='border-radius: 10px;'>";
                                      echo "<div class='card-body text-center'>";
                                      echo "<img src='../librarian/" . $row['book_image'] . "' class='img-fluid mb-2' style='height: 150px; object-fit: cover; border-radius: 5px;' alt='Book Image'>";
                                      echo "<h5 class='card-title'><b>" . $row["book_name"] . "</b></h5>";
                                      echo "<p class='card-text text-muted'>Available: <b>" . $row['available_qty'] . "</b></p>";
                                      echo "</div>";
                                      echo "</div>";
                                      echo "</div>";
                                    }

                                    echo "</div>";
                                    echo "</div>";
                                    
                                  } else {
                                    $res = mysqli_query($link, "SELECT * FROM add_books");

                                    echo "<div class='container'>";
                                    echo "<div class='row'>";

                                    while ($row = mysqli_fetch_array($res)) {
                                      echo "<div class='col-md-3 col-sm-6 mb-4'>";
                                      echo "<div class='card shadow-sm' style='border-radius: 10px;'>";
                                      echo "<div class='card-body text-center'>";
                                      echo "<img src='../librarian/" . $row['book_image'] . "' class='img-fluid mb-2' style='height: 150px; object-fit: cover; border-radius: 5px;' alt='Book Image'>";
                                      echo "<h5 class='card-title'><b>" . $row["book_name"] . "</b></h5>";
                                      echo "<p class='card-text text-muted'>Available: <b>" . $row['available_qty'] . "</b></p>";
                                      echo "</div>";
                                      echo "</div>";
                                      echo "</div>";
                                    }

                                    echo "</div>";
                                    echo "</div>";
                                    }
                                  ?>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- /page content -->


<?php 
  include "footer.php";
?>        