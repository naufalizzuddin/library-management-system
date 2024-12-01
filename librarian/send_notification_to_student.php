<?php 
  include "connection.php";
  include "header.php";
?>

        <!-- page content area main -->
        <div class="right_col" role="main">
            <div class="">
                <div class="page-title">
                    <div class="title_left">
                        <h3>Send Message</h3>
                    </div>

                    <div class="title_right">
                       
                    </div>
                </div>

                <div class="clearfix"></div>
                <div class="row" style="min-height:500px">
                    <div class="col-md-12 col-sm-12 col-xs-12">
                        <div class="x_panel">
                          
                            <div class="x_content">
                            <form name="form1" action="" method="post" class="col-lg-6 col-sm-8 col-xs-12" enctype="multipart/form-data">
                                <table class="table table-bordered">
                                  <tr> 
                                    <td> Users
                                      <select name="selected" id="" class="form-control">
                                        <?php 
                                          $res = mysqli_query($link, "SELECT * FROM student_registration");
                                          while($row = mysqli_fetch_array($res)) {
                                            ?> 
                                            <option value="<?php echo $row['username']; ?>">
                                               <?php echo $row["username"] . " | " . $row["firstname"] . " " . $row["lastname"]; ?>
                                            </option>
                                            <?php
                                          }
                                        ?>
                                      </select>
                                    </td>
                                  </tr>
                                  <tr>
                                    <td>Title
                                      <input type="text" name="title" placeholder="Enter title" class="form-control">
                                    </td>
                                  </tr>
                                  <tr>
                                    <td>Message
                                      <textarea name="msg" id="" class="form-control"></textarea>
                                    </td>
                                  </tr>
                                  <tr>
                                    <td>
                                      <input type="submit" name="submit1" value="Send Message" class="btn btn-default">
                                    </td>
                                  </tr>
                                </table>
                              </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- /page content -->

<?php 
  if(isset($_POST["submit1"])) {
    $src_username = $_SESSION["librarian"];
    $dst_username = $_POST["selected"];
    $title = $_POST["title"];
    $msg = $_POST["msg"];

    mysqli_query($link, "INSERT INTO messages VALUES('', '$src_username', '$dst_username', '$title', '$msg', 'no')") or die(mysqli_error($link));

    ?> 
      <script type="text/javascript">
        alert("Message Sent");
      </script>
    <?php
  }
?>

<?php 
  include "footer.php";
?>        