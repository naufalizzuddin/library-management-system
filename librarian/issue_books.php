<?php 
  include "connection.php";
  include "header.php";
?>

        <!-- page content area main -->
        <div class="right_col" role="main">
            <div class="">
                <div class="page-title">
                    <div class="title_left">
                        <h3>Issue Books</h3>
                    </div>

                    <div class="title_right">
                        
                    </div>
                </div>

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
                                              $res = mysqli_query($link, "SELECT username FROM student_registration");
                                              while($row = mysqli_fetch_array($res)) {
                                                echo "<option>";
                                                echo $row["username"];
                                                echo "</option>";
                                              }
                                            ?>
                                          </select>
                                          <input type="submit" name="submit1" class="form-control btn btn-primary" value="Search" style="flex: 1;">
                                        </div>
                                      </td>
                                    </tr>
                                  </table>


                                <?php 
                                  if(isset($_POST["submit1"])) {
                                      $res = mysqli_query($link, "SELECT * FROM student_registration WHERE username = '$_POST[selected]'");
                                      while ($row = mysqli_fetch_array($res)) {
                                        $firstname = $row["firstname"];
                                        $lastname = $row["lastname"];
                                        $email = $row["email"];
                                        $username = $row["username"];

                                      }
                                    ?>
                                      <table class="table table-bordered">
                                        <tr> 
                                          <td>Username<input type="text" class="form-control" name="username" value="<?php echo $username?>"></td>
                                        </tr>
                                        <tr> 
                                          <td>Name<input type="text" class="form-control" name="student-name" value="<?php echo $firstname . ' ' . $lastname?>"></td>
                                        </tr>
                                        <tr> 
                                          <td>Email<input type="text" class="form-control" name="student-email" value="<?php echo $email?>"></td>
                                        </tr>
                                        <tr> 
                                          <td>
                                            <label for="book-name" class="form-label">Select Book</label>
                                            <select name="book-name" class="form-control" id="book-name">
                                              <?php 
                                                $res = mysqli_query($link, "SELECT book_name FROM add_books");

                                                while ($row = mysqli_fetch_array($res)) {
                                                  echo "<option>";
                                                  echo $row["book_name"];
                                                  echo "</option>";
                                                }
                                              ?>
                                            </select>
                                          </td>
                                        </tr>
                                        <tr>
                                          <td>
                                            <label for="issue-date" class="form-label">Issue Date</label>
                                            <input type="date" class="form-control border-primary shadow-sm rounded" id="issue-date" name="book-issue-date" value="<?php echo date('Y-m-d'); ?>">
                                          </td>
                                        </tr>
                                        <tr>
                                          <td class="pt-3">
                                            <label for="return-date" class="form-label">Return Date</label>
                                            <input type="date" class="form-control border-primary shadow-sm rounded" id="return-date" name="book-return-date">
                                          </td>
                                        </tr>
                                        <tr> 
                                          <td><input type="submit" class="form-control btn btn-primary" name="submit2" value="Issue Book"></td>
                                        </tr>
                                      </table>
                                    <?php
                                  }
                                ?>
                              </form>

                              <?php 
                                if(isset($_POST["submit2"])) {

                                  $studentusername = $_POST["username"];
                                  $studentname = $_POST["student-name"];
                                  $studentemail = $_POST["student-email"];
                                  $bookname = $_POST["book-name"];
                                  $issuedate = $_POST["book-issue-date"];
                                  $returndate = $_POST["book-return-date"];

                                  $qty = 0;
                                  $res = mysqli_query($link, "SELECT * FROM add_books WHERE book_name = '$bookname'");
                                  while ($row = mysqli_fetch_array($res)) {
                                    $qty = $row["available_qty"];
                                  }

                                  if ($qty == 0) {

                                    ?>
                                    <div class="alert alert-danger col-lg-6 col-lg-push-3">
                                      <strong style="color:white">This book is not available.</strong> 
                                    </div>
                                    <?php
                                  } else {

                                  mysqli_query($link, "INSERT INTO issue_books VALUES('', '$studentname', '$studentemail', '$bookname', '$issuedate', '$returndate', '$studentusername', 'no')");

                                  mysqli_query($link, "UPDATE add_books SET available_qty = available_qty - 1 WHERE book_name = '$bookname'");

                                  ?>
                                  <script type="text/javascript">
                                    alert("Book Issued");
                                    window.location = window.location.href;
                                  </script>
                                  <?php
                                  }  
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