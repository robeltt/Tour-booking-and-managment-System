<?php
session_start();
require "../db.php";

if (!isset($_SESSION["user"]) || $_SESSION["user"]["Role"] != "CUSTOMER") {
  header("Location: ../login.php");
  exit;
}

$userID = (int)$_SESSION["user"]["UserID"];

$successMsg = "";
if (isset($_GET["success"]) && $_GET["success"] == "1") {
  $successMsg = "Booking successful! Your reservation has been confirmed.";
}

$bookings = [];
$sql = "
  SELECT
    b.BookingID,
    b.NumPeople,
    b.TotalPrice,
    b.Status,
    t.TourName,
    d.City,
    d.Country,
    h.HotelName
  FROM Bookings b
  JOIN Tours t ON t.TourID = b.TourID
  JOIN Destinations d ON d.DestinationID = t.DestinationID
  LEFT JOIN Hotels h ON h.HotelID = b.HotelID
  WHERE b.UserID = ?
  ORDER BY b.BookingID DESC
";
$stmtB = mysqli_prepare($conn, $sql);
if ($stmtB) {
  mysqli_stmt_bind_param($stmtB, "i", $userID);
  if (mysqli_stmt_execute($stmtB)) {
    $res = mysqli_stmt_get_result($stmtB);
    if ($res) {
      while ($row = mysqli_fetch_assoc($res)) {
        $bookings[] = $row;
      }
    }
  }
  mysqli_stmt_close($stmtB);
}

$stmtSvc = mysqli_prepare(
  $conn,
  "
    SELECT s.ServiceName, bs.UnitPrice, bs.Quantity
    FROM BookingServices bs
    JOIN Services s ON s.ServiceID = bs.ServiceID
    WHERE bs.BookingID = ?
    ORDER BY s.ServiceName
  "
);
?>

<!DOCTYPE html>
<html>
<head>
  <title>My Bookings</title>
  <link rel="stylesheet" href="../style.css">
</head>
<body>

<div class="page-top">
  <div class="navbar">
    <div class="nav-left">
      <a href="customer_dashboard.php">Dashboard</a>
      <a href="my_bookings.php">My Bookings</a>
    </div>
    <div class="nav-right">
      <a class="btn-nav" href="../logout.php">Logout</a>
    </div>
  </div>
  <div class="hero"></div>
</div>

<div class="title-section">
  <h1>My Bookings</h1>
  <p>Your tour reservations</p>
</div>

<div class="container">

  <?php if ($successMsg != "") { ?>
    <div class="msg"><?php echo e($successMsg); ?></div>
  <?php } ?>

  <?php if (count($bookings) == 0) { ?>
    <div class="tour-card">
      <p>You have no bookings yet.</p>
      <a class="btn" href="customer_dashboard.php">Browse Tours</a>
    </div>
  <?php } else { ?>

    <?php foreach ($bookings as $b) { ?>
      <div class="tour-card">

        <h3>Booking #<?php echo e($b["BookingID"]); ?></h3>

        <h2 class="booking-tour-name"><?php echo e($b["TourName"]); ?></h2>
        <p><b>Destination:</b> <?php echo e($b["City"] . ", " . $b["Country"]); ?></p>

        <p>
          <b>Hotel:</b>
          <?php
          if ($b["HotelName"] != null) {
            echo e($b["HotelName"]);
          } else {
            echo "No hotel (one-day tour)";
          }
          ?>
        </p>

        <p>
          <b>People:</b> <?php echo e($b["NumPeople"]); ?><br>
          <b>Status:</b> <?php echo e($b["Status"]); ?>
        </p>

        <hr>

        <?php
        $services = [];
        $bid = (int)$b["BookingID"];
        if ($stmtSvc) {
          mysqli_stmt_bind_param($stmtSvc, "i", $bid);
          if (mysqli_stmt_execute($stmtSvc)) {
            $r = mysqli_stmt_get_result($stmtSvc);
            if ($r) {
              while ($row = mysqli_fetch_assoc($r)) {
                $services[] = $row;
              }
            }
          }
        }
        ?>

        <h4>Selected Services</h4>
        <?php if (count($services) == 0) { ?>
          <p>No services selected.</p>
        <?php } else { ?>
          <ul>
            <?php foreach ($services as $s) { ?>
              <li>
                <?php echo e($s["ServiceName"]); ?>
                — €<?php echo e($s["UnitPrice"]); ?> × <?php echo e($s["Quantity"]); ?>
              </li>
            <?php } ?>
          </ul>
        <?php } ?>

        <hr>

        <h2 class="booking-total-price">Total Price: €<?php echo e($b["TotalPrice"]); ?></h2>

      </div>
    <?php } ?>

  <?php } ?>

</div>

</body>
</html>

<?php
if ($stmtSvc) mysqli_stmt_close($stmtSvc);
mysqli_close($conn);
?>
