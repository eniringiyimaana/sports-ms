<?php
session_start();
if(!($_SESSION['admin']??false)){redirect('login.php');}
?>