<?php
  require_once __DIR__ . '/../session.php';
  require_once __DIR__ . '/connection.php';

  $loginError = false;
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $statement = mysqli_prepare($link,
      "SELECT username FROM student_registration WHERE username = ? AND password = ? AND status = 'yes' LIMIT 1");
    mysqli_stmt_bind_param($statement, 'ss', $username, $password);
    mysqli_stmt_execute($statement);
    mysqli_stmt_bind_result($statement, $accountUsername);
    $authenticated = mysqli_stmt_fetch($statement);
    mysqli_stmt_close($statement);

    if ($authenticated) {
      session_regenerate_id(true);
      $_SESSION['username'] = $accountUsername;
      session_write_close();
      header('Location: my_issued_books.php');
      exit;
    }
    $loginError = true;
  }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <!-- Meta, title, CSS, favicons, etc. -->
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Student Login Form | LMS </title>

    <!-- Bootstrap -->
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/animate.min.css" rel="stylesheet">
    <link href="css/custom.min.css" rel="stylesheet">
</head>

<br>

<div class="col-lg-12 text-center" style="margin-top: 100px;">
    <h1 style="font-family:Lucida Console">Perpusku</h1>
</div>

<br>

<body class="login">


<div class="login_wrapper" style="margin-top: 150px;">

    <section class="login_content">
        <form name="form1" action="" method="post">
            <h1>User Login Form</h1>

            <div>
                <input type="text" name="username" class="form-control" placeholder="Username" required=""/>
            </div>
            <div>
                <input type="password" name="password" class="form-control" placeholder="Password" required=""/>
            </div>
            <div>
                <input class="btn btn-default" type="submit" name="submit1" value="Login" style="float: none; margin-left: 0;">
            </div>

            <div class="clearfix"></div>

            <div class="separator">
                <p class="change_link">New to site?
                    <a href="registration.php"> Create Account </a>
                </p>
            </div>
        </form>
    </section>


</div>

<?php if ($loginError): ?>
      <div class="alert alert-danger col-lg-12 col-lg-push-0">
        <strong style="color:white">Invalid</strong> Username Or Password.
      </div>
<?php endif; ?>




</body>
</html>
