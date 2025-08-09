<?php
session_start();
header("location:login-registro.php");
session_destroy();
exit();
?>