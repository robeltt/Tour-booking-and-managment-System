<?php
session_start();
require "db.php";

$search = "";
$tours = [];

if (isset($_GET["search"]) && trim((string)$_GET["search"]) !== "") {
  $search = trim((string)$_GET["search"]);
  $like = "%".$search."%";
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
    WHERE t.TourName LIKE ?
    ORDER BY t.StartDate, t.TourName
  ";
  $stmt = mysqli_prepare($conn, $sql);
  if ($stmt) {
    mysqli_stmt_bind_param($stmt, "s", $like);
    if (mysqli_stmt_execute($stmt)) {
      $res = mysqli_stmt_get_result($stmt);
      if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
          $tours[] = $row;
        }
      }
    }
    mysqli_stmt_close($stmt);
  }
} else {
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
    ORDER BY t.StartDate, t.TourName
  ";
  $res = mysqli_query($conn, $sql);
  if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
      $tours[] = $row;
    }
  }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Tours</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="page-top">
  <div class="navbar">
    <div class="nav-left">
      <?php if (isset($_SESSION["user"]) && $_SESSION["user"]["Role"] == "CUSTOMER") { ?>
        <a href="customer/customer_dashboard.php">Home</a>
      <?php } elseif (isset($_SESSION["user"]) && $_SESSION["user"]["Role"] == "ADMIN") { ?>
        <a href="admin/admin_dashboard.php">Home</a>
      <?php } else { ?>
        <a href="index.php">Home</a>
      <?php } ?>
      <a href="destinations.php">Destinations</a>
    </div>
    <div class="nav-right">
      <?php if (isset($_SESSION["user"])) { ?>
        <a class="btn-nav" href="logout.php">Logout</a>
      <?php } else { ?>
        <a class="btn-nav" href="login.php">Login</a>
      <?php } ?>
    </div>
  </div>
  <div class="hero"></div>
</div>

<div class="title-section">
  <h1>Tours</h1>
  <p>Browse and search available tours</p>
</div>

<div class="container">

  <div class="form-box">
    <form method="GET">
      <label>Search by Tour</label>
      <div class="tours-search-box">
        <input
          type="text"
          name="search"
          class="input tours-search-input"
          placeholder="Type a tour name..."
          value="<?php echo e($search); ?>">
        <div class="tours-search-actions">
          <button type="submit" class="btn">Search</button>
          <a class="btn btn-secondary" href="tours.php">Reset</a>
        </div>
      </div>
    </form>
  </div>

  <br>

  <?php if (count($tours) == 0) { ?>
    <div class="tour-card">
      <p>No tours found.</p>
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

        <?php if ($t["AvailableSeats"] <= 0) { ?>
          <p><b>Sold out</b></p>
        <?php } else { ?>
          <?php if (isset($_SESSION["user"]) && $_SESSION["user"]["Role"] == "CUSTOMER") { ?>
            <a class="btn" href="customer/book_tour.php?tourid=<?php echo (int)$t["TourID"]; ?>">
              Book Tour
            </a>
          <?php } elseif (!isset($_SESSION["user"])) { ?>
            <a class="btn" href="login.php">Login to Book</a>
          <?php } else { ?>
            <p><b>Only customers can book tours.</b></p>
          <?php } ?>
        <?php } ?>

      </div>
    <?php } ?>

  <?php } ?>

</div>

</body>
</html>

<?php mysqli_close($conn); ?>
