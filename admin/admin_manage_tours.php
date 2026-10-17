<?php
session_start();
require "../db.php";

if (!isset($_SESSION["user"]) || $_SESSION["user"]["Role"] != "ADMIN") {
  header("Location: ../login.php");
  exit;
}

$msg = "";
if (isset($_GET["msg"])) {
  $msg = $_GET["msg"];
}

$tours = [];
$sql = "
  SELECT t.TourID, t.TourName, t.BasePrice, t.StartDate, t.EndDate, t.AvailableSeats,
         d.City, d.Country
  FROM Tours t
  JOIN Destinations d ON d.DestinationID = t.DestinationID
  ORDER BY t.StartDate, t.TourName
";
$res = mysqli_query($conn, $sql);
if ($res) {
  while ($row = mysqli_fetch_assoc($res)) {
    $tours[] = $row;
  }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Manage Tours</title>
  <link rel="stylesheet" href="../style.css">
</head>
<body>

<div class="page-top">
  <div class="navbar">
    <div class="nav-left">
      <a href="admin_dashboard.php">Dashboard</a>
      <a href="admin_add_tour.php">Add Tour</a>
      <a href="../tours.php">View Tours</a>
      <a href="admin_manage_tours.php">Manage Tours</a>
    </div>
    <div class="nav-right">
      <a class="btn-nav" href="../logout.php">Logout</a>
    </div>
  </div>
  <div class="hero"></div>
</div>

<div class="title-section">
  <h1>Manage Tours</h1>
  <p>Edit or delete tours</p>
</div>

<div class="container">

  <?php if ($msg != "") { ?>
    <div class="msg"><?php echo e($msg); ?></div>
  <?php } ?>

  <?php if (count($tours) == 0) { ?>
    <div class="tour-card"><p>No tours found.</p></div>
  <?php } else { ?>
    <?php foreach ($tours as $t) { ?>
      <div class="tour-card">
        <h2><?php echo e($t["TourName"]); ?></h2>
        <p><b>Destination:</b> <?php echo e($t["City"] . ", " . $t["Country"]); ?></p>
        <p>
          <b>Dates:</b> <?php echo e($t["StartDate"]); ?> → <?php echo e($t["EndDate"]); ?>
          &nbsp; | &nbsp; <b>Seats:</b> <?php echo e($t["AvailableSeats"]); ?>
          &nbsp; | &nbsp; <b>Base Price:</b> €<?php echo e($t["BasePrice"]); ?>
        </p>

        <a class="btn" href="admin_edit_tour.php?tourid=<?php echo (int)$t["TourID"]; ?>">Edit Tour detalis</a>
        <a class="btn" href="admin_edit_tour_extras.php?tourid=<?php echo (int)$t["TourID"]; ?>">Edit Hotels & Services</a>
        <a class="btn" href="admin_delete_tour.php?tourid=<?php echo (int)$t["TourID"]; ?>">Delete</a>
      </div>
    <?php } ?>
  <?php } ?>

</div>

</body>
</html>

<?php mysqli_close($conn); ?>
