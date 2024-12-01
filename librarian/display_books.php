<?php 
  include "connection.php";
  include "header.php";
?>

        <!-- page content area main -->
        <div class="right_col" role="main">
            <div class="">
                <div class="page-title">
                    <div class="title_left">
                        <h3>Display Books</h3>
                    </div>

                    <div class="title_right">
                        
                    </div>
                </div>

                <div class="clearfix"></div>
                <div class="row" style="min-height:500px">
                    <div class="col-md-12 col-sm-12 col-xs-12">
                        <div class="x_panel">
                            <div class="x_title">
                                <h2>List</h2>

                                <div class="clearfix"></div>
                            </div>
                            <div class="x_content">
                              <form action="" method="post" name="form1" class="col-lg-6 col-md-8 col-sm-6">
                                <input type="text" name="search" class="form-control" placeholder="Enter Book Name">
                                <input type="submit" name="submit1" value="Search Book" class="btn-primary btn">
                                <input type="submit" name="submit2" value="Cancel Search" class="btn-danger btn">
                              </form>
                                <?php 

                                  if (isset($_POST["submit1"])) {
                                    $res = mysqli_query($link, "SELECT * FROM add_books WHERE book_name LIKE ('%$_POST[search]%')");
                                    echo "<table class='table table-bordered'>";
                                    echo "<tr>";
                                    echo "<th>"; echo"Book Name"; echo "</th>";
                                    echo "<th>"; echo"Book Image"; echo "</th>";
                                    echo "<th>"; echo"Book Author"; echo "</th>";
                                    echo "<th>"; echo"Book Publisher"; echo "</th>";
                                    echo "<th>"; echo"Book Quantity"; echo "</th>";
                                    echo "<th>"; echo"Available Quantity"; echo "</th>";
                                    echo "<th>"; echo"Delete Book"; echo "</th>";
                                    echo "</tr>";
                                    while($row = mysqli_fetch_array($res)) {
                                      echo "<tr>";
                                      echo "<td>"; echo $row["book_name"]; echo "</td>";
                                      echo "<td>"; ?> <img src="<?php echo $row["book_image"]?>" height="100" width="100"> <?php echo "</td>";
                                      echo "<td>"; echo $row["book_author_name"]; echo "</td>";
                                      echo "<td>"; echo $row["book_publisher_name"]; echo "</td>";
                                      echo "<td>"; echo $row["book_qty"]; echo "</td>";
                                      echo "<td>"; echo $row["available_qty"]; echo "</td>";
                                      echo "<td>"; ?> <a style="color: red;" href="delete_books.php?id=<?php echo $row['id']?>">Delete Book</a><?php ; echo "</td>";
                                      echo "</tr>";
                                    }
                                    echo "</table>";
                                  } else if (isset($_POST['submit2'])){
                                    $res = mysqli_query($link, "SELECT * FROM add_books");
                                    echo "<table class='table table-bordered'>";
                                    echo "<tr>";
                                    echo "<th>"; echo"Book Name"; echo "</th>";
                                    echo "<th>"; echo"Book Image"; echo "</th>";
                                    echo "<th>"; echo"Book Author"; echo "</th>";
                                    echo "<th>"; echo"Book Publisher"; echo "</th>";
                                    echo "<th>"; echo"Book Quantity"; echo "</th>";
                                    echo "<th>"; echo"Available Quantity"; echo "</th>";
                                    echo "<th>"; echo"Delete Book"; echo "</th>";
                                    echo "</tr>";
                                    while($row = mysqli_fetch_array($res)) {
                                      echo "<tr>";
                                      echo "<td>"; echo $row["book_name"]; echo "</td>";
                                      echo "<td>"; ?> <img src="<?php echo $row["book_image"]?>" height="100" width="100" style="object-fit: cover;"> <?php echo "</td>";
                                      echo "<td>"; echo $row["book_author_name"]; echo "</td>";
                                      echo "<td>"; echo $row["book_publisher_name"]; echo "</td>";
                                      echo "<td>"; echo $row["book_qty"]; echo "</td>";
                                      echo "<td>"; echo $row["available_qty"]; echo "</td>";
                                      echo "</tr>";
                                    }
                                    echo "</table>";
                                  } else {
                                    $res = mysqli_query($link, "SELECT * FROM add_books");
                                    echo "<table class='table table-bordered'>";
                                    echo "<tr>";
                                    echo "<th>"; echo"Book Name"; echo "</th>";
                                    echo "<th>"; echo"Book Image"; echo "</th>";
                                    echo "<th>"; echo"Book Author"; echo "</th>";
                                    echo "<th>"; echo"Book Publisher"; echo "</th>";
                                    echo "<th>"; echo"Book Quantity"; echo "</th>";
                                    echo "<th>"; echo"Available Quantity"; echo "</th>";
                                    echo "<th>"; echo"Delete Book"; echo "</th>";
                                    echo "</tr>";
                                    while($row = mysqli_fetch_array($res)) {
                                      echo "<tr>";
                                      echo "<td>"; echo $row["book_name"]; echo "</td>";
                                      echo "<td>"; ?> <img src="<?php echo $row["book_image"]?>" height="100" width="100" style="object-fit: contain;"> <?php echo "</td>";
                                      echo "<td>"; echo $row["book_author_name"]; echo "</td>";
                                      echo "<td>"; echo $row["book_publisher_name"]; echo "</td>";
                                      echo "<td>"; echo $row["book_qty"]; echo "</td>";
                                      echo "<td>"; echo $row["available_qty"]; echo "</td>";
                                      echo "<td>"; ?> <a style="color: red;" href="delete_books.php?id=<?php echo $row['id']?>">Delete Book</a><?php ; echo "</td>";
                                      echo "</tr>";
                                    }
                                    echo "</table>";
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