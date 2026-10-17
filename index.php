<?php

require "db.php";

$sql = "
  SELECT
    t.TourID,
    t.TourName,
    t.Description,
    t.BasePrice,
    d.City,
    d.Country
  FROM Tours t
  JOIN Destinations d ON t.DestinationID = d.DestinationID
";

$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html>
<head>
  <title>Tour Management and Booking System</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="page-top">
<div class="navbar">
  <div class="nav-left">
    <a href="index.php">Home</a>
    <a href="tours.php">Tours</a>
    <a href="destinations.php">Destinations</a>
    <a href="contact.php">Contact Us</a>
  </div>
  <div class="nav-right">
    <a class="btn-nav" href="login.php">Book Now</a>
  </div>
</div>

<div class="hero"></div>

<div class="title-section">
  <h1>Tour Management and Booking System</h1>
  <p>Browse available tours and destinations</p>
</div>
</div>
<div class="container" id="tours">

<div class="container">

<?php
if ($result) {
  while ($row = mysqli_fetch_assoc($result)) {
    echo "<div class='tour-card'>";
    echo "<h2>" . e($row["TourName"]) . "</h2>";
    echo "<p><b>Destination:</b> " . e($row["City"]) . ", " . e($row["Country"]) . "</p>";
    echo "<p>" . e($row["Description"]) . "</p>";
    echo "<p><b>Base Price:</b> €" . e($row["BasePrice"]) . "</p>";
    echo "<a class='btn' href='login.php'>Book Now</a>";
    echo "</div>";
  }
}
?>

</div>

</body>
</html>

<?php
mysqli_close($conn);
?>
