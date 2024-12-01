<?php 
  include "connection.php";
  include "header.php";
?>

        <!-- page content area main -->
        <div class="right_col" role="main">
            <div class="">
                <div class="page-title">
                    <div class="title_left">
                        <h3>Return Books</h3>
                    </div>

                    <div class="title_right">
                        
                    </div>
                </div>

                <div class="clearfix"></div>
                <div class="row" style="min-height:500px">
                    <div class="col-md-12 col-sm-12 col-xs-12">
                        <div class="x_panel">
                            <div class="x_content">
                                <form action="" method="post" name="form1">
                                  <table class="table table-bordered">
                                    <tr>
                                    <td colspan="2">
                                        <div style="display: flex; gap: 10px; align-items: center;">
                                          <label for="selected" class="form-label" style="flex: 0 0 auto;">Choose Username</label>
                                          <select name="selected" id="selected" class="form-control" style="flex: 4;">
                                            <?php 
                                              $res = mysqli_query($link, "SELECT student_username FROM issue_books WHERE returned = 'no'");
                                              while($row = mysqli_fetch_array($res)) {
                                                echo "<option>";
                                                echo $row["student_username"];
                                                echo "</option>";
                                              }
                                            ?>
                                          </select>
                                          <input type="submit" name="submit1" class="form-control btn btn-primary" value="Search" style="flex: 1;">
                                        </div>
                                      </td>
                                    </tr>
                                  </table>
                                </form>

                                <?php 
                                  if (isset($_POST["submit1"])) {
                                    $res = mysqli_query($link, "SELECT * FROM issue_books WHERE student_username = '$_POST[selected]' AND returned = 'no'");
                                    echo "<table class='table table-bordered'>";
                                    echo "<tr>";
                                      echo "<th>"; echo "Username"; echo "</th>";                  
                                      echo "<th>"; echo "Student Name"; echo "</th>";                  
                                      echo "<th>"; echo "Student Email"; echo "</th>";                  
                                      echo "<th>"; echo "Book Name"; echo "</th>";                 
                                      echo "<th>"; echo "Book Issue Date"; echo "</th>";            
                                      echo "<th>"; echo "Book Return Date"; echo "</th>";
                                      echo "<th>"; echo "Returned"; echo "</th>";
                                      echo "<th>"; echo "Approve"; echo "</th>";
                                    echo "</tr>";

                                    while($row = mysqli_fetch_array($res)) {
                                      echo "<tr>";
                                        echo "<td>"; echo $row["student_username"]; echo "</td>";
                                        echo "<td>"; echo $row["student_name"]; echo "</td>";
                                        echo "<td>"; echo $row["student_email"]; echo "</td>";
                                        echo "<td>"; echo $row["book_name"]; echo "</td>";
                                        echo "<td>"; echo $row["book_issue_date"]; echo "</td>";
                                        echo "<td>"; echo $row["book_return_date"]; echo "</td>";
                                        echo "<td>"; echo $row["returned"]; echo "</td>";
                                        echo "<td>";?> <a href="return.php?id=<?php echo $row['id']; ?>">Approve</a> <?php ; echo "</td>";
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