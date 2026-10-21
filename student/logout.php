<?php 
  require_once __DIR__ . '/../session.php';
  unset($_SESSION["username"]);
  session_regenerate_id(true);
  session_write_close();
  header('Location: login.php');
  exit;
