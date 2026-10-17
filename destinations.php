<?php
session_start();
require "db.php";

$search = "";
$destinations = [];

if (isset($_GET["search"]) && trim($_GET["search"]) !== "") {
  $search = trim($_GET["search"]);
  $like = "%" . $search . "%";

  $sql = "
    SELECT DestinationID, City, Country
    FROM Destinations
    WHERE City LIKE ? OR Country LIKE ?
    ORDER BY Country, City
  ";

  $stmt = mysqli_prepare($conn, $sql);
  if (!$stmt) {
    die("Query error");
  }

  mysqli_stmt_bind_param($stmt, "ss", $like, $like);
  mysqli_stmt_execute($stmt);

  $res = mysqli_stmt_get_result($stmt);
  if (!$res) {
    mysqli_stmt_close($stmt);
    die("Query error");
  }

  while ($row = mysqli_fetch_assoc($res)) {
    $destinations[] = $row;
  }

  mysqli_stmt_close($stmt);
} else {
  $sql = "
    SELECT DestinationID, City, Country
    FROM Destinations
    ORDER BY Country, City
  ";

  $res = mysqli_query($conn, $sql);
  if (!$res) {
    die("Query error");
  }

  while ($row = mysqli_fetch_assoc($res)) {
    $destinations[] = $row;
  }
}
?>


<!DOCTYPE html>
<html>
<head>
  <title>Destinations</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="page-top">
  <div class="navbar">
    <div class="nav-left">
      <?php if (isset($_SESSION["user"]) && $_SESSION["user"]["Role"] == "CUSTOMER"): ?>
        <a href="customer/customer_dashboard.php">Home</a>
      <?php elseif (isset($_SESSION["user"]) && $_SESSION["user"]["Role"] == "ADMIN"): ?>
        <a href="admin/admin_dashboard.php">Home</a>
      <?php else: ?>
        <a href="index.php">Home</a>
      <?php endif; ?>
      <a href="tours.php">Tours</a>
    </div>
    <div class="nav-right">
      <?php if (isset($_SESSION["user"])): ?>
        <a class="btn-nav" href="logout.php">Logout</a>
      <?php else: ?>
        <a class="btn-nav" href="login.php">Login</a>
      <?php endif; ?>
    </div>
  </div>
  <div class="hero"></div>
</div>

<div class="title-section">
  <h1>Destinations</h1>
  <p>Explore destinations and their tours</p>
</div>

<div class="container">

  <div class="form-box">
    <form method="GET">
      <label>Search by City or Country</label>
      <input
        type="text"
        name="search"
        class="input"
        placeholder="Type a city or country..."
        value="<?php echo e($search); ?>">
      <button type="submit" class="btn">Search</button>
      <a class="btn" href="destinations.php">Reset</a>
    </form>
  </div>

  <br>

  <?php if (count($destinations) == 0): ?>
    <div class="tour-card">
      <p>No destinations found.</p>
    </div>
  <?php else: ?>

    <?php foreach ($destinations as $d): ?>
      <div class="tour-card">

        <h2><?php echo e($d["City"]); ?>, <?php echo e($d["Country"]); ?></h2>

        <?php
        $did = (int)$d["DestinationID"];
        $tours = [];
        $q = "
          SELECT TourID, TourName, StartDate, EndDate, BasePrice, AvailableSeats
          FROM Tours
          WHERE DestinationID = $did
          ORDER BY StartDate
        ";
        $r = mysqli_query($conn, $q);
        while ($row = mysqli_fetch_assoc($r)) $tours[] = $row;
        ?>

        <?php if (count($tours) == 0): ?>
          <p>No tours available for this destination.</p>
        <?php else: ?>
          <ul>
            <?php foreach ($tours as $t): ?>
              <li>
                <b><?php echo e($t["TourName"]); ?></b><br>
                Dates: <?php echo e($t["StartDate"]); ?> → <?php echo e($t["EndDate"]); ?><br>
                Price: €<?php echo e($t["BasePrice"]); ?> |
                Seats: <?php echo e($t["AvailableSeats"]); ?><br>

                <?php if (isset($_SESSION["user"]) && $_SESSION["user"]["Role"] == "CUSTOMER"): ?>
                  <a class="btn" href="customer/book_tour.php?tourid=<?php echo (int)$t["TourID"]; ?>">
                    Book Tour
                  </a>
                <?php else: ?>
                  <a class="btn" href="login.php">Login to Book</a>
                <?php endif; ?>
              </li>
              <hr>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

      </div>
    <?php endforeach; ?>

  <?php endif; ?>

</div>

</body>
</html>

<?php mysqli_close($conn); ?>
