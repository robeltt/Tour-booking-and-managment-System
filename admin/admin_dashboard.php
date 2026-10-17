<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require "../db.php";

if (!isset($_SESSION["user"]) || $_SESSION["user"]["Role"] != "ADMIN") {
  header("Location: ../login.php");
  exit;
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Admin Dashboard</title>
  <link rel="stylesheet" href="../style.css">
</head>
<body>

<div class="page-top">
  <div class="navbar">
    <div class="nav-left">
    </div>
    <div class="nav-right">
      <a class="btn-nav" href="../logout.php">Logout</a>
    </div>
  </div>

  <div class="hero">
    <div class="welcome-admin">
      <?php
      $adminFirstName = isset($_SESSION["user"]["FirstName"]) ? $_SESSION["user"]["FirstName"] : "";
      if ($adminFirstName !== "") {
        echo '<span class="welcome-admin-text">WELCOME ' . strtoupper(e($adminFirstName)) . '</span>';
      }
      ?>
    </div>
  </div>
</div>

<div class="title-section">
  <h1>Admin Dashboard</h1>
  <p>Manage tours, destinations, and bookings</p>
</div>

<div class="container">

  <div class="admin-grid">

    <div class="admin-card">
      <h3>Add Tour</h3>
      <p>Create a new tour.</p>
      <a href="admin_add_tour.php" class="btn">Add Tour</a>
    </div>

    <div class="admin-card">
      <h3>View Tours</h3>
      <p>See all tours.</p>
      <a href="../tours.php" class="btn">View Tours</a>
    </div>

    <div class="admin-card">
      <h3>View Destinations</h3>
      <p>See all destinations.</p>
      <a href="../destinations.php" class="btn">View Destinations</a>
    </div>

    <div class="admin-card">
      <h3>Manage Tours</h3>
      <p>Edit or delete tours.</p>
      <a href="admin_manage_tours.php" class="btn">Manage Tours</a>
    </div>

    <div class="admin-card">
      <h3>View Bookings</h3>
      <p>See customer bookings.</p>
      <a href="admin_view_bookings.php" class="btn">View Bookings</a>
    </div>

  </div>

</div>

</body>
</html>

<?php
mysqli_close($conn);
?>
