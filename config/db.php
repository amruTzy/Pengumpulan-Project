<?php
// config/db.php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "pp_db";

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    die("Gagal konek DB: " . mysqli_connect_error());
}
?>
