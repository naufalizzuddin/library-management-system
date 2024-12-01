<?php 
  include "connection.php";
  include "header.php";
?>

        <!-- page content area main -->
        <div class="right_col" role="main">
            <div class="">
                <div class="page-title">
                    <div class="title_left">
                        <h3>My Issued Books</h3>
                    </div>

                    <div class="title_right">
                    </div>
                </div>

                <div class="clearfix"></div>
                <div class="row" style="min-height:500px">
                    <div class="col-md-12 col-sm-12 col-xs-12">
                        <div class="x_panel">
                            <div class="x_content">
                                <table class="table table-bordered">
                                  <tr>
                                    <th>
                                      Book Title
                                    </th>
                                    <th>
                                      Book Issued Date
                                    </th>
                                    <th>
                                      Book Return Date
                                    </th>
                                    <th>
                                      Returned
                                    </th>
                                  </tr>
                                  <?php 
                                    $res = mysqli_query($link, "SELECT * FROM issue_books WHERE student_username = '$_SESSION[username]'");
                                    while ($row = mysqli_fetch_array($res)) {
                                      echo "<tr>";
                                        echo "<td>";
                                          echo $row["book_name"];
                                        echo "</td>";
                                        echo "<td>";
                                          echo $row["book_issue_date"];
                                        echo "</td>";
                                        echo "<td>";
                                          echo $row["book_return_date"];
                                        echo "</td>";
                                        echo "<td>";
                                          echo $row["returned"];
                                        echo "</td>";
                                      echo "</tr>";
                                    }
                                  ?>
                                </table>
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