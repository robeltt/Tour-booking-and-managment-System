<?php
session_start();
require "../db.php";

if (!isset($_SESSION["user"]) || $_SESSION["user"]["Role"] != "ADMIN") {
  header("Location: ../login.php");
  exit;
}

if (!isset($_GET["tourid"])) {
  header("Location: admin_manage_tours.php");
  exit;
}

$tourID = (int)$_GET["tourid"];
$msg = "";

$q = "
  SELECT t.TourID, t.TourName, d.City, d.Country
  FROM Tours t
  JOIN Destinations d ON d.DestinationID = t.DestinationID
  WHERE t.TourID = ?
";
$tour = null;
$stmt = mysqli_prepare($conn, $q);
if ($stmt) {
  mysqli_stmt_bind_param($stmt, "i", $tourID);
  if (mysqli_stmt_execute($stmt)) {
    $res = mysqli_stmt_get_result($stmt);
    if ($res && mysqli_num_rows($res) == 1) {
      $tour = mysqli_fetch_assoc($res);
    }
  }
  mysqli_stmt_close($stmt);
}
if (!$tour) {
  header("Location: admin_manage_tours.php?msg=Tour not found.");
  exit;
}

if (isset($_POST["confirm"]) && $_POST["confirm"] == "YES") {

  $hasBooking = false;
  $stmtC = mysqli_prepare($conn, "SELECT BookingID FROM Bookings WHERE TourID=? LIMIT 1");
  if ($stmtC) {
    mysqli_stmt_bind_param($stmtC, "i", $tourID);
    if (mysqli_stmt_execute($stmtC)) {
      $chk = mysqli_stmt_get_result($stmtC);
      if ($chk && mysqli_num_rows($chk) > 0) {
        $hasBooking = true;
      }
    }
    mysqli_stmt_close($stmtC);
  }
  if ($hasBooking) {
    $msg = "Cannot delete this tour because bookings exist for it.";
  } else {
    $ok = false;
    $stmtD = mysqli_prepare($conn, "DELETE FROM Tours WHERE TourID=?");
    if ($stmtD) {
      mysqli_stmt_bind_param($stmtD, "i", $tourID);
      $ok = mysqli_stmt_execute($stmtD);
      mysqli_stmt_close($stmtD);
    }
    if ($ok) {
      header("Location: admin_manage_tours.php?msg=Tour deleted successfully.");
      exit;
    } else {
      $msg = "Delete failed.";
    }
  }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Delete Tour</title>
  <link rel="stylesheet" href="../style.css">
</head>
<body>

<div class="page-top">
  <div class="navbar">
    <div class="nav-left">
      <a href="admin_dashboard.php">Dashboard</a>
      <a href="admin_manage_tours.php">Manage Tours</a>
    </div>
    <div class="nav-right">
      <a class="btn-nav" href="../logout.php">Logout</a>
    </div>
  </div>
  <div class="hero"></div>
</div>

<div class="title-section">
  <h1>Delete Tour</h1>
  <p>Confirm deletion</p>
</div>

<div class="container">
  <div class="form-box">

    <?php if ($msg != "") { ?>
      <div class="msg"><?php echo e($msg); ?></div>
    <?php } ?>

    <p><b>Tour:</b> <?php echo e($tour["TourName"]); ?></p>
    <p><b>Destination:</b> <?php echo e($tour["City"] . ", " . $tour["Country"]); ?></p>

    <p style="margin-top:15px;">
      This action will remove the tour and its linked hotels/services.
    </p>

    <form method="POST">
      <input type="hidden" name="confirm" value="YES">
      <button type="submit" class="btn">Confirm Delete</button>
      <a class="btn" href="admin_manage_tours.php">Cancel</a>
    </form>

  </div>
</div>

</body>
</html>

<?php mysqli_close($conn); ?>
