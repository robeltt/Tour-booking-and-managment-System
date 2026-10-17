<?php
session_start();
require "../db.php";

if (!isset($_SESSION["user"]) || $_SESSION["user"]["Role"] != "ADMIN") {
  header("Location: ../login.php");
  exit;
}
$bookings = [];

$sql = "
  SELECT
    b.BookingID,
    b.NumPeople,
    b.TotalPrice,
    b.Status,
    u.FirstName,
    u.LastName,
    u.Email,
    t.TourName,
    d.City,
    d.Country,
    h.HotelName
  FROM Bookings b
  JOIN Users u ON u.UserID = b.UserID
  JOIN Tours t ON t.TourID = b.TourID
  JOIN Destinations d ON d.DestinationID = t.DestinationID
  LEFT JOIN Hotels h ON h.HotelID = b.HotelID
  ORDER BY b.BookingID DESC
";

$res = mysqli_query($conn, $sql);
if ($res) {
  while ($row = mysqli_fetch_assoc($res)) {
    $bookings[] = $row;
  }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>View Bookings - Admin</title>
  <link rel="stylesheet" href="../style.css">
</head>
<body>

<div class="page-top">
  <div class="navbar">
    <div class="nav-left">
      <a href="admin_dashboard.php">Dashboard</a>
      <a href="admin_view_bookings.php">View Bookings</a>
    </div>
    <div class="nav-right">
      <a class="btn-nav" href="../logout.php">Logout</a>
    </div>
  </div>
  <div class="hero"></div>
</div>

<div class="title-section">
  <h1>Customer Bookings</h1>
  <p>All bookings made by customers</p>
</div>

<div class="container">

<?php if (count($bookings) == 0) { ?>
  <div class="tour-card">
    <p>No bookings found.</p>
  </div>
<?php } else { ?>

  <?php foreach ($bookings as $b) { ?>
    <div class="tour-card">

      <h3>Booking #<?php echo e($b["BookingID"]); ?></h3>

      <p>
        <b>Customer:</b>
        <?php echo e($b["FirstName"] . " " . $b["LastName"]); ?>
        (<?php echo e($b["Email"]); ?>)
      </p>

      <p>
        <b>Tour:</b> <?php echo e($b["TourName"]); ?><br>
        <b>Destination:</b> <?php echo e($b["City"] . ", " . $b["Country"]); ?>
      </p>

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
        <b>Number of People:</b> <?php echo e($b["NumPeople"]); ?><br>
        <b>Total Price:</b> €<?php echo e($b["TotalPrice"]); ?><br>
        <b>Status:</b> <?php echo e($b["Status"]); ?>
      </p>

      <?php
        $bookingServices = [];
        $bid = (int)$b["BookingID"];
        $stmtSvc = mysqli_prepare(
          $conn,
          "
          SELECT s.ServiceName, bs.Quantity
          FROM BookingServices bs
          JOIN Services s ON s.ServiceID = bs.ServiceID
          WHERE bs.BookingID = ?
          ORDER BY s.ServiceName
          "
        );
        if ($stmtSvc) {
          mysqli_stmt_bind_param($stmtSvc, "i", $bid);
          if (mysqli_stmt_execute($stmtSvc)) {
            $resSvc = mysqli_stmt_get_result($stmtSvc);
            if ($resSvc) {
              while ($rowSvc = mysqli_fetch_assoc($resSvc)) {
                $bookingServices[] = $rowSvc;
              }
            }
          }
          mysqli_stmt_close($stmtSvc);
        }
      ?>

      <?php if (count($bookingServices) > 0) { ?>
        <p><b>Services:</b></p>
        <ul>
          <?php foreach ($bookingServices as $svc) { ?>
            <li>
              <?php echo e($svc["ServiceName"]); ?> — Quantity: <?php echo (int)$svc["Quantity"]; ?>
            </li>
          <?php } ?>
        </ul>
      <?php } ?>

    </div>
  <?php } ?>

<?php } ?>

</div>

</body>
</html>

<?php mysqli_close($conn); ?>
