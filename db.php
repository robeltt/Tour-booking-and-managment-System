<?php
$host = "localhost"; 
$user = "root"; 
$password = "";
$database = "TourBookingDB";

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
  echo "Connection failed.";
  exit;
}
function e($v) {
  return htmlspecialchars((string)($v ?? ""), ENT_QUOTES);
}

?>
