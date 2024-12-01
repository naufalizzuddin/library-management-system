<?php 
  include "connection.php";
  include "header.php";
  mysqli_query($link, "UPDATE messages SET read_msg = 'yes' WHERE dst_username = '$_SESSION[username]'");
?>

        <!-- page content area main -->
        <div class="right_col" role="main">
            <div class="">
                <div class="page-title">
                    <div class="title_left">
                        <h3>Read Message</h3>
                    </div>

                    <div class="title_right">
                        <div class="col-md-5 col-sm-5 col-xs-12 form-group pull-right top_search">
                            <div class="input-group">
                                <input type="text" class="form-control" placeholder="Search for...">
                    <span class="input-group-btn">
                      <button class="btn btn-default" type="button">Go!</button>
                    </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="clearfix"></div>
                <div class="row" style="min-height:500px">
                    <div class="col-md-12 col-sm-12 col-xs-12">
                        <div class="x_panel">
                            <div class="x_content">
                                <table class="table table-bordered">
                                  <tr>
                                    <th>Librarian</th>
                                    <th>Title</th>
                                    <th>Message</th>
                                  </tr>

                                  <?php 
                                    $res = mysqli_query($link, "SELECT * FROM messages WHERE dst_username = '$_SESSION[username]' ORDER BY id DESC");
                                    while ($row = mysqli_fetch_array($res)) {
                                      $res = mysqli_query($link, "SELECT * FROM librarian_registration WHERE username = '$row[src_username]' ORDER BY id DESC");
                                      while ($row1 = mysqli_fetch_array($res)) {
                                        $fullname = $row1["firstname"] . " " . $row1["lastname"];
                                        echo "<tr>";
                                        echo "<td>"; echo $fullname; echo "</td>";
                                        echo "<td>"; echo $row["title"]; echo "</td>";
                                        echo "<td>"; echo $row["msg"]; echo "</td>";
                                        echo "</tr>";
                                      }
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