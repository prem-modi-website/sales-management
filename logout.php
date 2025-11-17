<?php
session_start();
if (isset($_SESSION['email']) && isset($_SESSION['user_id']))
{
    session_destroy();
}
header("Location: login.php");

?>