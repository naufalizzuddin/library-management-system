<?php 
  include "connection.php";
  include "header.php";
?>

        <!-- page content area main -->
        <div class="right_col" role="main">
            <div class="">
                <div class="page-title">
                    <div class="title_left">
                        <h3>Add Books</h3>
                    </div>

                    <div class="title_right">
                        
                    </div>
                </div>

                <div class="clearfix"></div>
                <div class="row" style="min-height:500px">
                    <div class="col-md-12 col-sm-12 col-xs-12">
                        <div class="x_panel">
                            <div class="x_title">
                                <h2>Book Info</h2>

                                <div class="clearfix"></div>
                            </div>
                            <div class="x_content">
                              <form name="form1" action="" method="post" class="col-lg-6 col-sm-8 col-xs-12" enctype="multipart/form-data">
                                <table class="table table-bordered">
                                  <tr> 
                                    <td> Book Name<input type="text" class="form-control" name="book-name" placeholder="Book Name" required=""></td>
                                  </tr>
                                  <tr> 
                                    <td> Book Image<input type="file" class="form-control" name="book-image" placeholder="Book Image" required=""></td>
                                  </tr>
                                  <tr> 
                                    <td> Book Author<input type="text" class="form-control" name="book-author" placeholder="Book Author" required=""></td>
                                  </tr>
                                  <tr> 
                                    <td> Book Publisher<input type="text" class="form-control" name="book-publisher" placeholder="Book Publisher" required=""></td>
                                  </tr>
                                  <tr> 
                                    <td> Book Quantity<input type="text" class="form-control" name="book-quantity" placeholder="Book Quantity" required=""></td>
                                  </tr>
                                  <tr> 
                                    <td> Available Quantity<input type="text" class="form-control" name="available-quantity" placeholder="Available Quantity" required=""></td>
                                  </tr>
                                  <tr> 
                                    <td>
                                    <input class="btn btn-primary submit" type="submit" name="submit1" value="Insert Book"> </td>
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

    $tm = md5(time());
    $fnm = $_FILES["book-image"]["name"];
    $dst = "./books_image/" . $tm. $fnm;
    $dst1 = "./books_image/" . $tm. $fnm;
    move_uploaded_file($_FILES["book-image"]["tmp_name"], $dst);

    $bookname = $_POST["book-name"];
    $bookauthor = $_POST["book-author"];
    $bookpublisher = $_POST["book-publisher"];
    $bookquantity = $_POST["book-quantity"];
    $available = $_POST["available-quantity"];
    $librarian = $_SESSION["librarian"];
    mysqli_query($link, "INSERT INTO add_books VALUES('', '$bookname', '$dst1', '$bookauthor', '$bookpublisher', '$bookquantity', '$available', '$librarian')");

    ?>
      <script type="text/javascript"> 
        alert("Successfully Inserted");
      </script>
    <?php

  }
?>



<?php 
  include "footer.php";
?>        