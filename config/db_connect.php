
<?php

require_once __DIR__ . "/csrf.php";
csrf_validate_post();

$host = "localhost";
$username = "root";
$password = "";
$database = "academyhubcopy";

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Database Connection Failed: " . mysqli_connect_error());
}

?>
