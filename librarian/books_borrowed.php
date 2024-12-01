<?php 
  include "connection.php";
  include "header.php";
?>

        <!-- page content area main -->
        <div class="right_col" role="main">
            <div class="">
                <div class="page-title">
                    <div class="title_left">
                        <h3>Borrowed Book Details</h3>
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
                                <?php 
                                  $res = mysqli_query($link, "SELECT * FROM add_books");

                                  echo "<div class='container'>";
                                  echo "<div class='row'>";

                                  while ($row = mysqli_fetch_array($res)) {
                                    echo "<div class='col-md-3 col-sm-6 mb-4'>";
                                    echo "<div class='card shadow-sm' style='border-radius: 10px;'>";
                                    echo "<div class='card-body text-center'>";
                                    echo "<img src='../librarian/" . $row['book_image'] . "' class='img-fluid mb-2' style='height: 150px; object-fit: cover; border-radius: 5px;' alt='Book Image'>";
                                    echo "<h5 class='card-title'><b>" . $row["book_name"] . "</b></h5>";
                                    echo "<p class='card-text text-muted'>Total Qty: <b>" . $row['book_qty'] . "</b></p>";
                                    echo "<p class='card-text text-muted'>Available: <b>" . $row['available_qty'] . "</b></p>";
                                    ?> 
                                    <a href="books_history.php?book_name=<?php echo $row['book_name']?>" style="color: green;">History</a>
                                    <?php
                                    echo "</div>";
                                    echo "</div>";
                                    echo "</div>";
                                  }

                                  echo "</div>";
                                  echo "</div>";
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