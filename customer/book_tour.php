<?php
session_start();
require "../db.php";

if (!isset($_SESSION["user"]) || $_SESSION["user"]["Role"] != "CUSTOMER") {
  header("Location: ../login.php");
  exit;
}

if (!isset($_GET["tourid"])) {
  header("Location: customer_dashboard.php");
  exit;
}

$tourID = (int)$_GET["tourid"];

$qTour = "
  SELECT t.*, d.City, d.Country,
         DATEDIFF(t.EndDate, t.StartDate) AS Nights
  FROM Tours t
  JOIN Destinations d ON d.DestinationID = t.DestinationID
  WHERE t.TourID = ?
";
$tour = null;
$stmtT = mysqli_prepare($conn, $qTour);
$rTour = null;
if ($stmtT) {
  mysqli_stmt_bind_param($stmtT, "i", $tourID);
  if (mysqli_stmt_execute($stmtT)) {
    $rTour = mysqli_stmt_get_result($stmtT);
  }
  mysqli_stmt_close($stmtT);
}
if (!$rTour || mysqli_num_rows($rTour) != 1) {
  header("Location: customer_dashboard.php");
  exit;
}
$tour = mysqli_fetch_assoc($rTour);

$hotels = [];
$stmtH = mysqli_prepare($conn, "
  SELECT h.HotelID, h.HotelName, h.Address, h.Stars, h.Description, th.PricePerNight
  FROM TourHotels th
  JOIN Hotels h ON h.HotelID = th.HotelID
  WHERE th.TourID = ?
");
if ($stmtH) {
  mysqli_stmt_bind_param($stmtH, "i", $tourID);
  if (mysqli_stmt_execute($stmtH)) {
    $rH = mysqli_stmt_get_result($stmtH);
    if ($rH) {
      while ($row = mysqli_fetch_assoc($rH)) {
        $hotels[] = $row;
      }
    }
  }
  mysqli_stmt_close($stmtH);
}

$services = [];
$stmtS = mysqli_prepare($conn, "
  SELECT s.ServiceID, s.ServiceName, ts.ServicePrice
  FROM TourServices ts
  JOIN Services s ON s.ServiceID = ts.ServiceID
  WHERE ts.TourID = ?
");
if ($stmtS) {
  mysqli_stmt_bind_param($stmtS, "i", $tourID);
  if (mysqli_stmt_execute($stmtS)) {
    $rS = mysqli_stmt_get_result($stmtS);
    if ($rS) {
      while ($row = mysqli_fetch_assoc($rS)) {
        $services[] = $row;
      }
    }
  }
  mysqli_stmt_close($stmtS);
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Book Tour</title>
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
  <div class="hero">
    <div class="welcome-admin">
      <?php echo strtoupper(e($tour["TourName"])); ?>
    </div>
  </div>
</div>

<div class="title-section">
  <h1>Book Tour</h1>
  <p><?php echo e($tour["TourName"]); ?> — <?php echo e($tour["City"] . ", " . $tour["Country"]); ?></p>
</div>

<div class="container">
  <div class="form-box">

    <form method="POST" action="confirm_booking.php">

      <input type="hidden" name="tourid" value="<?php echo $tourID; ?>">

      <label>Number of People</label>
      <input type="number" name="numpeople" class="input" required>

      <hr>

      <h3>Hotel (optional)</h3>
      <p class="small-text">Choose a hotel or leave as &quot;No hotel&quot;.</p>
      <div class="hotel-choice-list">
        <label class="hotel-choice-option">
          <input type="radio" name="hotelid" value="0" checked>
          <span class="hotel-choice-label">No hotel</span>
        </label>
        <?php foreach ($hotels as $h) { ?>
          <label class="hotel-choice-option hotel-choice-card">
            <input type="radio" name="hotelid" value="<?php echo (int)$h["HotelID"]; ?>">
            <div class="hotel-choice-details">
              <strong><?php echo e($h["HotelName"]); ?></strong>
              <p><b>€<?php echo e($h["PricePerNight"]); ?></b> per night</p>
              <p><b>Stars:</b> <?php echo e($h["Stars"] ?? "—"); ?></p>
              <?php if (!empty(trim($h["Address"] ?? ""))) { ?>
                <p><b>Address:</b> <?php echo e($h["Address"]); ?></p>
              <?php } ?>
              <?php if (!empty(trim($h["Description"] ?? ""))) { ?>
                <p><b>Description:</b> <?php echo e($h["Description"]); ?></p>
              <?php } ?>
            </div>
          </label>
        <?php } ?>
      </div>

      <hr>

      <h3>
        Services
        <span class="hint-inline">
          (Enter how many people will use each service. If nobody wants it, type 0.)
        </span>
      </h3>
      <?php if (count($services) == 0) { ?>
        <p>No services available.</p>
      <?php } else { ?>
        <?php foreach ($services as $s) { ?>
          <label>
            <?php echo e($s["ServiceName"]); ?> (€<?php echo e($s["ServicePrice"]); ?>)
          </label>
          <input type="number"
                 name="service_qty[<?php echo (int)$s["ServiceID"]; ?>]"
                 class="input"
                 min="0"
                 value="0">
        <?php } ?>
      <?php } ?>

      <br>
      <button type="submit" class="btn">
        Continue
      </button>

    </form>

  </div>
</div>

</body>
</html>

<?php mysqli_close($conn); ?>
