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

if (isset($_POST["delete_hotel"])) {
  $hid = (int)$_POST["delete_hotel"];
  $stmt = mysqli_prepare($conn, "DELETE FROM TourHotels WHERE TourID=? AND HotelID=?");
  if ($stmt) {
    mysqli_stmt_bind_param($stmt, "ii", $tourID, $hid);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
  }
  $msg = "Hotel removed from this tour.";
} elseif (isset($_POST["delete_service"])) {
  $sid = (int)$_POST["delete_service"];
  $stmt = mysqli_prepare($conn, "DELETE FROM TourServices WHERE TourID=? AND ServiceID=?");
  if ($stmt) {
    mysqli_stmt_bind_param($stmt, "ii", $tourID, $sid);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
  }
  $msg = "Service removed from this tour.";
}

if (isset($_POST["save"])) {

  if (isset($_POST["hotel_price"])) {
    foreach ($_POST["hotel_price"] as $hid => $priceVal) {
      $p = (float)$priceVal;
      if ($p < 0) {
        $msg = "Price per night cannot be negative.";
        break;
      }
    }
  }

  if ($msg === "" && isset($_POST["service_price"])) {
    foreach ($_POST["service_price"] as $sid => $priceVal) {
      $p = (float)$priceVal;
      if ($p < 0) {
        $msg = "Service price cannot be negative.";
        break;
      }
    }
  }

  if ($msg === "") {
    if (isset($_POST["hotel_name"])) {
      foreach ($_POST["hotel_name"] as $hid => $name) {
        $hid = (int)$hid;
        $newNameRaw = trim((string)$name);
        $price = isset($_POST["hotel_price"][$hid]) ? (float)$_POST["hotel_price"][$hid] : 0.0;

        if ($newNameRaw === "") {
          continue;
        }

        $hRow = null;
        $stmtH = mysqli_prepare($conn, "
          SELECT HotelName, DestinationID, Address, Stars, Description
          FROM Hotels
          WHERE HotelID=?
        ");
        if ($stmtH) {
          mysqli_stmt_bind_param($stmtH, "i", $hid);
          if (mysqli_stmt_execute($stmtH)) {
            $resH = mysqli_stmt_get_result($stmtH);
            if ($resH && mysqli_num_rows($resH) > 0) {
              $hRow = mysqli_fetch_assoc($resH);
            }
          }
          mysqli_stmt_close($stmtH);
        }
        if (!$hRow) {
          continue;
        }
        $oldName = $hRow["HotelName"];
        $destID  = (int)$hRow["DestinationID"];
        $addr    = trim((string)($hRow["Address"] ?? ""));
        $stars   = (int)$hRow["Stars"];
        $desc    = trim((string)($hRow["Description"] ?? ""));

        if (strcasecmp($newNameRaw, $oldName) === 0) {
          $stmtU = mysqli_prepare($conn, "UPDATE TourHotels SET PricePerNight=? WHERE TourID=? AND HotelID=?");
          if ($stmtU) {
            mysqli_stmt_bind_param($stmtU, "dii", $price, $tourID, $hid);
            mysqli_stmt_execute($stmtU);
            mysqli_stmt_close($stmtU);
          }
          continue;
        }

        $targetHID = 0;
        $stmtC = mysqli_prepare($conn, "SELECT HotelID FROM Hotels WHERE DestinationID=? AND HotelName=? LIMIT 1");
        if ($stmtC) {
          mysqli_stmt_bind_param($stmtC, "is", $destID, $newNameRaw);
          if (mysqli_stmt_execute($stmtC)) {
            $chk = mysqli_stmt_get_result($stmtC);
            if ($chk && mysqli_num_rows($chk) > 0) {
              $row = mysqli_fetch_assoc($chk);
              $targetHID = (int)$row["HotelID"];
            }
          }
          mysqli_stmt_close($stmtC);
        }
        if ($targetHID <= 0) {
          $stmtI = mysqli_prepare(
            $conn,
            "INSERT INTO Hotels (DestinationID, HotelName, Address, Stars, Description) VALUES (?, ?, ?, ?, ?)"
          );
          if ($stmtI) {
            mysqli_stmt_bind_param($stmtI, "issis", $destID, $newNameRaw, $addr, $stars, $desc);
            if (mysqli_stmt_execute($stmtI)) {
              $targetHID = (int)mysqli_insert_id($conn);
            }
            mysqli_stmt_close($stmtI);
          }
        }

        if ($targetHID > 0) {
          $stmtL = mysqli_prepare(
            $conn,
            "UPDATE TourHotels SET HotelID=?, PricePerNight=? WHERE TourID=? AND HotelID=?"
          );
          if ($stmtL) {
            mysqli_stmt_bind_param($stmtL, "idii", $targetHID, $price, $tourID, $hid);
            mysqli_stmt_execute($stmtL);
            mysqli_stmt_close($stmtL);
          }
        }
      }
    }

    if (isset($_POST["service_name"])) {
      $stmtSN = mysqli_prepare($conn, "UPDATE Services SET ServiceName=? WHERE ServiceID=?");
      $stmtSP = mysqli_prepare($conn, "UPDATE TourServices SET ServicePrice=? WHERE TourID=? AND ServiceID=?");
      foreach ($_POST["service_name"] as $sid => $name) {
        $sid = (int)$sid;
        $name = trim((string)$name);
        $price = isset($_POST["service_price"][$sid]) ? (float)$_POST["service_price"][$sid] : 0.0;

        if ($stmtSN) {
          mysqli_stmt_bind_param($stmtSN, "si", $name, $sid);
          mysqli_stmt_execute($stmtSN);
        }
        if ($stmtSP) {
          mysqli_stmt_bind_param($stmtSP, "dii", $price, $tourID, $sid);
          mysqli_stmt_execute($stmtSP);
        }
      }
      if ($stmtSN) mysqli_stmt_close($stmtSN);
      if ($stmtSP) mysqli_stmt_close($stmtSP);
    }

    $msg = "Hotels and services updated successfully.";
  }
}

$tour = null;
$stmtTT = mysqli_prepare($conn, "SELECT TourName FROM Tours WHERE TourID=?");
if ($stmtTT) {
  mysqli_stmt_bind_param($stmtTT, "i", $tourID);
  if (mysqli_stmt_execute($stmtTT)) {
    $resT = mysqli_stmt_get_result($stmtTT);
    if ($resT && mysqli_num_rows($resT) == 1) {
      $tour = mysqli_fetch_assoc($resT);
    }
  }
  mysqli_stmt_close($stmtTT);
}
if (!$tour) {
  header("Location: admin_manage_tours.php");
  exit;
}

$hotels = [];
$q1 = "
  SELECT h.HotelID, h.HotelName, th.PricePerNight
  FROM TourHotels th
  JOIN Hotels h ON h.HotelID = th.HotelID
  WHERE th.TourID = $tourID
  ORDER BY h.HotelName
";
$r1 = mysqli_query($conn, $q1);
while ($row = mysqli_fetch_assoc($r1)) $hotels[] = $row;

$services = [];
$q2 = "
  SELECT s.ServiceID, s.ServiceName, ts.ServicePrice
  FROM TourServices ts
  JOIN Services s ON s.ServiceID = ts.ServiceID
  WHERE ts.TourID = $tourID
  ORDER BY s.ServiceName
";
$r2 = mysqli_query($conn, $q2);
while ($row = mysqli_fetch_assoc($r2)) $services[] = $row;
?>

<!DOCTYPE html>
<html>
<head>
  <title>Edit Hotels & Services</title>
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
  <h1>Edit Hotels & Services</h1>
  <p>Tour: <b><?php echo e($tour["TourName"]); ?></b></p>
</div>

<div class="container">
  <div class="form-box">

    <?php if ($msg != "") { ?>
      <div class="msg"><?php echo e($msg); ?></div>
    <?php } ?>

    <form method="POST">

      <h3>Hotels (price per night in €)</h3>
      <?php if (count($hotels) == 0) { ?>
        <p>No hotels linked to this tour.</p>
      <?php } else { ?>
        <?php foreach ($hotels as $h) { ?>
          <div class="line-price">
            <input
              type="text"
              name="hotel_name[<?php echo (int)$h["HotelID"]; ?>]"
              class="input line-input-wide"
              value="<?php echo e($h["HotelName"]); ?>">
            <input
              type="number"
              step="0.01"
              name="hotel_price[<?php echo (int)$h["HotelID"]; ?>]"
              class="input line-input"
              value="<?php echo e($h["PricePerNight"]); ?>"
              placeholder="€ per night"
              title="Price per night (€)">
            <button
              type="submit"
              name="delete_hotel"
              value="<?php echo (int)$h["HotelID"]; ?>"
              class="btn btn-secondary">
              Delete
            </button>
          </div>
          <hr>
        <?php } ?>
      <?php } ?>

      <h3>Services (price in €)</h3>
      <?php if (count($services) == 0) { ?>
        <p>No services linked to this tour.</p>
      <?php } else { ?>
        <?php foreach ($services as $s) { ?>
          <div class="line-price">
            <input
              type="text"
              name="service_name[<?php echo (int)$s["ServiceID"]; ?>]"
              class="input line-input-wide"
              value="<?php echo e($s["ServiceName"]); ?>">
            <input
              type="number"
              step="0.01"
              name="service_price[<?php echo (int)$s["ServiceID"]; ?>]"
              class="input line-input"
              value="<?php echo e($s["ServicePrice"]); ?>"
              placeholder="€"
              title="Price (€)">
            <button
              type="submit"
              name="delete_service"
              value="<?php echo (int)$s["ServiceID"]; ?>"
              class="btn btn-secondary">
              Delete
            </button>
          </div>
          <hr>
        <?php } ?>
      <?php } ?>

      <button type="submit" name="save" value="1" class="btn">
        Save Changes
      </button>
      <a class="btn" href="admin_manage_tours.php">Back</a>

    </form>

  </div>
</div>

</body>
</html>

<?php mysqli_close($conn); ?>
