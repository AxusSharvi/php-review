<?php
$host = "localhost";
$name = "root";
$password = "";
$dbname = "attendance";

$conn = mysqli_connect($host, $name, $password, $dbname);

if(!$conn){
    die("Faile to Establish Connection". mysqli_connect_error());
}
?>
