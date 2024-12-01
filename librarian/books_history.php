<?php 
  include "connection.php";
  include "header.php";
?>

        <!-- page content area main -->
        <div class="right_col" role="main">
            <div class="">
                <div class="page-title">
                    <div class="title_left">
                        <h3>Books History</h3>
                    </div>

                    <div class="title_right">
                        
                        </div>
                    </div>
                </div>

                <div class="clearfix"></div>
                <div class="row" style="min-height:500px">
                    <div class="col-md-12 col-sm-12 col-xs-12">
                        <div class="x_panel">
                            <div class="x_title">
                                <button class="btn btn-primary">
                                  <a href="books_borrowed.php" style="color: white;">Back to Books Borrowed</a>
                                </button>
                                
                                <div class="clearfix"></div>
                            </div>
                            <div class="x_content">
                                <?php 
                                  $res = mysqli_query($link, "SELECT * FROM issue_books WHERE book_name = '$_GET[book_name]'");
                                  echo "<table class='table table-bordered'>";
                                  echo "<tr>";
                                  echo "<th>"; echo "Username"; echo "</th>"; 
                                  echo "<th>"; echo "Student Name"; echo "</th>"; 
                                  echo "<th>"; echo "Student Email"; echo "</th>"; 
                                  echo "<th>"; echo "Book Issue Date"; echo "</th>"; 
                                  echo "<th>"; echo "Book Return Date"; echo "</th>";
                                  echo "<th>"; echo "Returned"; echo "</th>";
                                  echo "</tr>";
                                  while($row = mysqli_fetch_array($res)) {
                                    echo "<tr>";
                                      echo "<td>"; echo $row["student_username"]; echo "</td>";
                                      echo "<td>"; echo $row["student_name"]; echo "</td>";
                                      echo "<td>"; echo $row["student_email"]; echo "</td>";
                                      echo "<td>"; echo $row["book_issue_date"]; echo "</td>";
                                      echo "<td>"; echo $row["book_return_date"]; echo "</td>";
                                      echo "<td>"; echo $row["returned"]; echo "</td>";
                                    echo "</tr>";
                                  }
                                  echo "</table>";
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