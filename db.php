<?php
$conn = new mysqli("localhost", "root", "", "sales_db");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
