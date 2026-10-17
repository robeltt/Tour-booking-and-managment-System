<?php
session_start();
require "../db.php";

if (!isset($_SESSION["user"]) || $_SESSION["user"]["Role"] != "CUSTOMER") {
  header("Location: ../login.php");
  exit;
}

if (!isset($_POST["tourid"])) {
  header("Location: customer_dashboard.php");
  exit;
}

$userID = (int)$_SESSION["user"]["UserID"];
$tourID = (int)$_POST["tourid"];
$numPeople = (int)$_POST["numpeople"];
$hotelID = (int)$_POST["hotelid"];
$serviceQty = isset($_POST["service_qty"]) ? $_POST["service_qty"] : [];

$errorMsg = "";
if ($numPeople < 1) {
  $errorMsg = "Number of people must be at least 1.";
}

if ($errorMsg == "" && is_array($serviceQty)) {
  foreach ($serviceQty as $sid => $qty) {
    if (!is_numeric($qty)) {
      $errorMsg = "Service quantities must be numbers (0 or more).";
      break;
    }
    $qtyInt = (int)$qty;
    if ($qtyInt < 0) {
      $errorMsg = "Service quantities must be greater than or equal to 0.";
      break;
    }
    if ($qtyInt > $numPeople) {
      $errorMsg = "Service quantity cannot be greater than the number of people ($numPeople).";
      break;
    }
  }
}

$tour = null;
$stmtTour = mysqli_prepare($conn, "
  SELECT 
    t.*, 
    d.City, 
    d.Country,
    DATEDIFF(t.EndDate, t.StartDate) AS Nights
  FROM Tours t
  JOIN Destinations d ON d.DestinationID = t.DestinationID
  WHERE t.TourID = ?
");

if ($stmtTour) {
  mysqli_stmt_bind_param($stmtTour, "i", $tourID);
  if (mysqli_stmt_execute($stmtTour)) {
    $rTour = mysqli_stmt_get_result($stmtTour);
    if ($rTour && mysqli_num_rows($rTour) == 1) {
      $tour = mysqli_fetch_assoc($rTour);
    }
  }
  mysqli_stmt_close($stmtTour);
}

if ($errorMsg == "" && $tour && isset($tour["AvailableSeats"])) {
  $available = (int)$tour["AvailableSeats"];
  if ($numPeople > $available) {
    $errorMsg = "You requested $numPeople people, but only $available seats are available for this tour.";
  }
}

$hotels = [];
$stmtH = mysqli_prepare($conn, "
  SELECT h.HotelID, h.HotelName, th.PricePerNight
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
        $hotels[$row["HotelID"]] = $row;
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
        $services[$row["ServiceID"]] = $row;
      }
    }
  }
  mysqli_stmt_close($stmtS);
}

$total = 0;
$breakdown = [];

$baseCost = $numPeople * $tour["BasePrice"];
$total += $baseCost;
$breakdown[] = "Base price: €{$tour["BasePrice"]} × $numPeople = €$baseCost";

if ($hotelID != 0 && isset($hotels[$hotelID])) {
  $nights = max(1, (int)$tour["Nights"]);
  $hotelCost = $hotels[$hotelID]["PricePerNight"] * $nights * $numPeople;
  $total += $hotelCost;
  $breakdown[] =
    "Hotel ({$hotels[$hotelID]["HotelName"]}): €{$hotels[$hotelID]["PricePerNight"]} × $nights × $numPeople = €$hotelCost";
}

$selectedServices = [];
if ($errorMsg == "" && is_array($serviceQty)) {
  foreach ($serviceQty as $sid => $qty) {
    $qty = (int)$qty;
    if ($qty > 0 && isset($services[$sid])) {
      $cost = $services[$sid]["ServicePrice"] * $qty;
      $total += $cost;
      $selectedServices[$sid] = $qty;
      $breakdown[] =
        "Service ({$services[$sid]["ServiceName"]}): €{$services[$sid]["ServicePrice"]} × $qty = €$cost";
    }
  }
}

if (isset($_POST["confirm"])) {

  if ($errorMsg != "") {
    header("Location: book_tour.php?tourid=$tourID");
    exit;
  }

  $stmtB = mysqli_prepare($conn, "
    INSERT INTO Bookings
    (UserID, TourID, HotelID, NumPeople, TotalPrice, Status)
    VALUES
    (?, ?, NULLIF(?, 0), ?, ?, 'CONFIRMED')
  ");
  $bookingID = 0;
  if ($stmtB) {
    mysqli_stmt_bind_param($stmtB, "iiiid", $userID, $tourID, $hotelID, $numPeople, $total);
    if (mysqli_stmt_execute($stmtB)) {
      $bookingID = (int)mysqli_insert_id($conn);
    }
    mysqli_stmt_close($stmtB);
  }

  if ($bookingID > 0) {
    $stmtBS = mysqli_prepare(
      $conn,
      "INSERT INTO BookingServices (BookingID, ServiceID, UnitPrice, Quantity) VALUES (?, ?, ?, ?)"
    );
    foreach ($selectedServices as $sid => $qty) {
      $sid = (int)$sid;
      $qty = (int)$qty;
      $unit = isset($services[$sid]) ? (float)$services[$sid]["ServicePrice"] : 0.0;
      if ($stmtBS) {
        mysqli_stmt_bind_param($stmtBS, "iidi", $bookingID, $sid, $unit, $qty);
        mysqli_stmt_execute($stmtBS);
      }
    }
    if ($stmtBS) mysqli_stmt_close($stmtBS);
  }

  $stmtU = mysqli_prepare($conn, "
    UPDATE Tours
    SET AvailableSeats = AvailableSeats - $numPeople
    WHERE TourID = ?
  ");
  if ($stmtU) {
    mysqli_stmt_bind_param($stmtU, "i", $tourID);
    mysqli_stmt_execute($stmtU);
    mysqli_stmt_close($stmtU);
  }

  header("Location: my_bookings.php?success=1");
  exit;
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Confirm Booking</title>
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
  <h1>Confirm Booking</h1>
  <p>Please review your booking details</p>
</div>

<div class="container">
  <div class="tour-card">

    <h3>Booking Summary</h3>

    <?php if ($errorMsg != "") { ?>
      <div class="msg"><?php echo e($errorMsg); ?></div>
      <a class="btn" href="book_tour.php?tourid=<?php echo $tourID; ?>">Go Back & Edit</a>
    <?php } else { ?>

    <p><b>Tour:</b> <?php echo e($tour["TourName"]); ?></p>
    <p><b>Destination:</b> <?php echo e($tour["City"] . ", " . $tour["Country"]); ?></p>
    <p><b>People:</b> <?php echo e($numPeople); ?></p>

    <hr>

    <h3>Price Breakdown</h3>
    <ul>
      <?php foreach ($breakdown as $b) { ?>
        <li><?php echo e($b); ?></li>
      <?php } ?>
    </ul>

    <p><b>Total Price: €<?php echo e($total); ?></b></p>

    <form method="POST">
      <input type="hidden" name="confirm" value="1">
      <input type="hidden" name="tourid" value="<?php echo $tourID; ?>">
      <input type="hidden" name="numpeople" value="<?php echo $numPeople; ?>">
      <input type="hidden" name="hotelid" value="<?php echo $hotelID; ?>">

      <?php foreach ($serviceQty as $sid => $qty) { ?>
        <input type="hidden" name="service_qty[<?php echo (int)$sid; ?>]" value="<?php echo (int)$qty; ?>">
      <?php } ?>

      <a class="btn" href="book_tour.php?tourid=<?php echo $tourID; ?>">Go Back & Edit</a>
      <button type="submit" class="btn">Book Now</button>
    </form>

    <?php } ?>

  </div>
</div>

</body>
</html>

<?php mysqli_close($conn); ?>
