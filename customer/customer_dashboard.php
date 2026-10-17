<?php
session_start();
require "../db.php";

if (!isset($_SESSION["user"]) || $_SESSION["user"]["Role"] != "CUSTOMER") {
  header("Location: ../login.php");
  exit;
}
$tours = [];
$sql = "
  SELECT
    t.TourID,
    t.TourName,
    t.Description,
    t.BasePrice,
    t.StartDate,
    t.EndDate,
    t.AvailableSeats,
    d.City,
    d.Country
  FROM Tours t
  JOIN Destinations d ON d.DestinationID = t.DestinationID
  WHERE t.AvailableSeats > 0
  ORDER BY t.StartDate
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
  <title>Customer Dashboard</title>
  <link rel="stylesheet" href="../style.css">
</head>
<body>

<div class="page-top">
  <div class="navbar navbar-right-only">
    <div class="nav-right">
      <a class="btn-nav" href="../logout.php">Logout</a>
    </div>
  </div>
  <div class="hero">
    <div class="welcome-admin">
      <?php
      $customerFirstName = isset($_SESSION["user"]["FirstName"]) ? $_SESSION["user"]["FirstName"] : "";
      if ($customerFirstName !== "") {
        echo '<span class="welcome-admin-text">WELCOME ' . strtoupper(e($customerFirstName)) . '</span>';
      }
      ?>
    </div>
  </div>
</div>

<div class="title-section">
  <h1>Customer Dashboard</h1>
  <p>Browse tours, search destinations, and manage your bookings</p>
</div>

<div class="container">
  <div class="admin-grid">
    <div class="admin-card">
      <h3>Browse Tours</h3>
      <p>Search and view all available tours.</p>
      <a href="../tours.php" class="btn">View Tours</a>
    </div>
    <div class="admin-card">
      <h3>Browse Destinations</h3>
      <p>Explore all destinations offered in our tours.</p>
      <a href="../destinations.php" class="btn">View Destinations</a>
    </div>
    <div class="admin-card">
      <h3>My Bookings</h3>
      <p>See and manage your existing bookings.</p>
      <a href="my_bookings.php" class="btn">My Bookings</a>
    </div>
  </div>

  <h2>Available Tours</h2>

<?php if (count($tours) == 0) { ?>
  <div class="tour-card">
    <p>No tours available at the moment.</p>
  </div>
<?php } else { ?>

  <?php foreach ($tours as $t) { ?>
    <div class="tour-card">

      <h2><?php echo e($t["TourName"]); ?></h2>

      <p>
        <b>Destination:</b>
        <?php echo e($t["City"] . ", " . $t["Country"]); ?>
      </p>

      <p>
        <b>Dates:</b>
        <?php echo e($t["StartDate"]); ?> → <?php echo e($t["EndDate"]); ?>
      </p>

      <p>
        <b>Base Price:</b> €<?php echo e($t["BasePrice"]); ?><br>
        <b>Available Seats:</b> <?php echo e($t["AvailableSeats"]); ?>
      </p>

      <p><?php echo e($t["Description"]); ?></p>

      <a class="btn" href="book_tour.php?tourid=<?php echo (int)$t["TourID"]; ?>">
        Book Tour
      </a>

    </div>
  <?php } ?>

<?php } ?>

</div>

</body>
</html>

<?php mysqli_close($conn); ?>
