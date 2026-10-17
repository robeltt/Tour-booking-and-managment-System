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

$destinations = [];
$resD = mysqli_query($conn, "SELECT DestinationID, City, Country FROM Destinations ORDER BY Country, City");
while ($row = mysqli_fetch_assoc($resD)) $destinations[] = $row;

$tour = null;
$stmtT = mysqli_prepare($conn, "
  SELECT t.*, d.City, d.Country
  FROM Tours t
  JOIN Destinations d ON d.DestinationID = t.DestinationID
  WHERE t.TourID = ?
");
if ($stmtT) {
  mysqli_stmt_bind_param($stmtT, "i", $tourID);
  if (mysqli_stmt_execute($stmtT)) {
    $res = mysqli_stmt_get_result($stmtT);
    if ($res && mysqli_num_rows($res) == 1) {
      $tour = mysqli_fetch_assoc($res);
    }
  }
  mysqli_stmt_close($stmtT);
}
if (!$tour) {
  header("Location: admin_manage_tours.php");
  exit;
}

if (isset($_POST["save"])) {

  $tourname = trim((string)($_POST["tourname"] ?? ""));
  $desc = trim((string)($_POST["description"] ?? ""));
  $baseprice = (float)$_POST["baseprice"];
  $start = trim((string)($_POST["startdate"] ?? ""));
  $end = trim((string)($_POST["enddate"] ?? ""));
  $seats = (int)$_POST["availableseats"];

  if ($_POST["destinationid"] != "") {
    $destinationID = (int)$_POST["destinationid"];
  } else {
    $city = trim((string)($_POST["new_city"] ?? ""));
    $country = trim((string)($_POST["new_country"] ?? ""));

    if ($city == "" || $country == "") {
      $msg = "Select an existing destination OR enter new city and country.";
    } else {
      $destinationID = 0;
      $stmtChk = mysqli_prepare($conn, "SELECT DestinationID FROM Destinations WHERE City=? AND Country=? LIMIT 1");
      if ($stmtChk) {
        mysqli_stmt_bind_param($stmtChk, "ss", $city, $country);
        if (mysqli_stmt_execute($stmtChk)) {
          $r = mysqli_stmt_get_result($stmtChk);
          if ($r && mysqli_num_rows($r) > 0) {
            $row = mysqli_fetch_assoc($r);
            $destinationID = (int)$row["DestinationID"];
          }
        }
        mysqli_stmt_close($stmtChk);
      }
      if ($destinationID <= 0) {
        $stmtIns = mysqli_prepare($conn, "INSERT INTO Destinations (City, Country) VALUES (?, ?)");
        if ($stmtIns) {
          mysqli_stmt_bind_param($stmtIns, "ss", $city, $country);
          if (mysqli_stmt_execute($stmtIns)) {
            $destinationID = (int)mysqli_insert_id($conn);
          }
          mysqli_stmt_close($stmtIns);
        }
      }
    }
  }

  if ($msg == "") {
    $stmtUp = mysqli_prepare($conn, "
      UPDATE Tours
      SET DestinationID=?,
          TourName=?,
          Description=?,
          BasePrice=?,
          StartDate=?,
          EndDate=?,
          AvailableSeats=?
      WHERE TourID=?
    ");
    $up = false;
    if ($stmtUp) {
      mysqli_stmt_bind_param(
        $stmtUp,
        "issdssii",
        $destinationID,
        $tourname,
        $desc,
        $baseprice,
        $start,
        $end,
        $seats,
        $tourID
      );
      $up = mysqli_stmt_execute($stmtUp);
      mysqli_stmt_close($stmtUp);
    }

    if ($up) {
      $msg = "Tour updated successfully.";
      $stmtR = mysqli_prepare($conn, "
        SELECT t.*, d.City, d.Country
        FROM Tours t
        JOIN Destinations d ON d.DestinationID = t.DestinationID
        WHERE t.TourID = ?
      ");
      if ($stmtR) {
        mysqli_stmt_bind_param($stmtR, "i", $tourID);
        if (mysqli_stmt_execute($stmtR)) {
          $res = mysqli_stmt_get_result($stmtR);
          if ($res && mysqli_num_rows($res) == 1) {
            $tour = mysqli_fetch_assoc($res);
          }
        }
        mysqli_stmt_close($stmtR);
      }
    } else {
      $msg = "Update failed.";
    }
  }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Edit Tour</title>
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
  <div class="hero">
    <div class="welcome-admin">
      <span class="welcome-admin-text"><?php echo strtoupper(e($tour["TourName"])); ?></span>
    </div>
  </div>
</div>

<div class="title-section">
  <h1>Edit Tour</h1>
  <p>Update tour details</p>
</div>

<div class="container">
  <div class="form-box">

    <?php if ($msg != "") { ?>
      <div class="msg"><?php echo e($msg); ?></div>
    <?php } ?>

    <form method="POST">

      <label>Tour Name</label>
      <input type="text" name="tourname" class="input" required value="<?php echo e($tour["TourName"]); ?>">

      <label>Description</label>
      <input type="text" name="description" class="input" value="<?php echo e($tour["Description"]); ?>">

      <label>Base Price (€)</label>
      <input type="number" step="0.01" name="baseprice" class="input" required placeholder="e.g. 99.00" value="<?php echo e($tour["BasePrice"]); ?>">

      <label>Start Date</label>
      <input type="date" name="startdate" class="input" required value="<?php echo e($tour["StartDate"]); ?>">

      <label>End Date</label>
      <input type="date" name="enddate" class="input" required value="<?php echo e($tour["EndDate"]); ?>">

      <label>Available Seats</label>
      <input type="number" name="availableseats" class="input" required value="<?php echo e($tour["AvailableSeats"]); ?>">

      <hr>

      <h3>Destination</h3>

      <label>Select Existing Destination</label>
      <select name="destinationid" class="input">
        <option value="">-- Keep / choose --</option>
        <?php foreach ($destinations as $d) { ?>
          <option value="<?php echo (int)$d["DestinationID"]; ?>"
            <?php if ((int)$tour["DestinationID"] == (int)$d["DestinationID"]) echo "selected"; ?>>
            <?php echo e($d["City"] . ", " . $d["Country"]); ?>
          </option>
        <?php } ?>
      </select>

      <p><b>OR add new destination</b></p>

      <label>City</label>
      <input type="text" name="new_city" class="input">

      <label>Country</label>
      <input type="text" name="new_country" class="input">

      <br><br>
      <button type="submit" name="save" value="1" class="btn">Save Changes</button>
      <a class="btn" href="admin_manage_tours.php">Back</a>

    </form>

  </div>
</div>

</body>
</html>

<?php mysqli_close($conn); ?>
