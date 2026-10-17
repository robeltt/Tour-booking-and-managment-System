<?php
session_start();
require "../db.php";

if (!isset($_SESSION["user"]) || $_SESSION["user"]["Role"] != "ADMIN") {
  header("Location: ../login.php");
  exit;
}

$errorMsg = "";

if (isset($_POST["tourname"]) && !isset($_POST["save_all"])) {
  $data = $_POST;
  $errors = [];

  $price = isset($data["baseprice"]) ? (float)$data["baseprice"] : 0;
  $seats = isset($data["availableseats"]) ? (int)$data["availableseats"] : 0;
  $start = isset($data["startdate"]) ? trim((string)$data["startdate"]) : "";
  $end   = isset($data["enddate"])   ? trim((string)$data["enddate"])   : "";

  if ($price < 0) {
    $errors[] = "Base price cannot be negative.";
  }

  if ($seats <= 1) {
    $errors[] = "Available seats must be greater than 1.";
  }

  if ($start !== "" && $end !== "" && $end < $start) {
    $errors[] = "End date must be on or after the start date.";
  }

  $destId    = trim((string)($data["destinationid"] ?? ""));
  $newCity   = trim((string)($data["new_city"] ?? ""));
  $newCountry= trim((string)($data["new_country"] ?? ""));

  if ($destId === "" && ($newCity === "" || $newCountry === "")) {
    $errors[] = "Please select an existing destination or enter a new city and country.";
  }

  if ($destId !== "" && ($newCity !== "" || $newCountry !== "")) {
    $errors[] = "You selected an existing destination, so please leave the new city and country fields empty.";
  }

  if ($destId === "" && $newCity !== "" && $newCountry !== "") {
    $chkDest = null;
    $stmt = mysqli_prepare($conn, "SELECT DestinationID FROM Destinations WHERE City=? AND Country=? LIMIT 1");
    if ($stmt) {
      mysqli_stmt_bind_param($stmt, "ss", $newCity, $newCountry);
      if (mysqli_stmt_execute($stmt)) {
        $chkDest = mysqli_stmt_get_result($stmt);
      }
      mysqli_stmt_close($stmt);
    }
    if ($chkDest && mysqli_num_rows($chkDest) > 0) {
      $errors[] = "Destination '$newCity, $newCountry' already exists. Please select it from the existing destinations list.";
    }
  }

  if (!empty($errors)) {
    $_SESSION["add_tour_error"] = implode("\n", $errors);
    $_SESSION["add_tour_old"]   = $data;
    header("Location: admin_add_tour.php");
    exit;
  }

  $_SESSION["tour_data"] = $data;
}

$servicesMap = [];
$resS = mysqli_query($conn, "SELECT ServiceID, ServiceName FROM Services");
while ($r = mysqli_fetch_assoc($resS)) $servicesMap[$r["ServiceID"]] = $r["ServiceName"];

$hotelsMap = [];
$resH = mysqli_query($conn, "
  SELECT h.HotelID, h.HotelName, d.City, d.Country
  FROM Hotels h JOIN Destinations d ON d.DestinationID=h.DestinationID
");
while ($r = mysqli_fetch_assoc($resH)) {
  $hotelsMap[$r["HotelID"]] = $r["HotelName"] . " (" . $r["City"] . ", " . $r["Country"] . ")";
}

if (!isset($_SESSION["tour_data"])) {
  header("Location: admin_add_tour.php");
  exit;
}

$data = $_SESSION["tour_data"];
$newServiceCount = (int)$data["new_service_count"];
$newHotelCount   = (int)$data["new_hotel_count"];

$selectedServices = !empty($data["existing_services"]) ? $data["existing_services"] : [];
$selectedHotels   = !empty($data["existing_hotels"]) ? $data["existing_hotels"] : [];

if (isset($_POST["go_back"])) {
  $_SESSION["add_tour_old"] = $data;
  $_SESSION["add_tour_error"] = "";
  header("Location: admin_add_tour.php");
  exit;
}

if (isset($_POST["save_all"])) {

  if ($data["destinationid"] != "") {
    $destinationID = (int)$data["destinationid"];
  } else {
    $city = trim((string)($data["new_city"] ?? ""));
    $country = trim((string)($data["new_country"] ?? ""));

    if ($city == "" || $country == "") {
      $errorMsg = "Please select an existing destination OR type a new city and country.";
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

  if ($errorMsg == "") {
    if (isset($_POST["service_price_existing"])) {
      foreach ($_POST["service_price_existing"] as $sid => $p) {
        $sid = (int)$sid;
        $p = (float)$p;
        if ($p < 0) {
          $sLabel = isset($servicesMap[$sid]) ? $servicesMap[$sid] : ("ServiceID ".$sid);
          $errorMsg = "Service price for '$sLabel' must be greater than or equal to 0.";
          break;
        }
      }
    }

    if ($errorMsg == "" && isset($_POST["new_service_name"])) {
      $seenNames = [];
      for ($i = 0; $i < count($_POST["new_service_name"]); $i++) {
        $rawName = trim((string)$_POST["new_service_name"][$i]);
        $sprice  = isset($_POST["new_service_price"][$i]) ? (float)$_POST["new_service_price"][$i] : 0.0;

        if ($rawName === "") {
          continue;
        }

        if ($sprice < 0) {
          $errorMsg = "Service price for '$rawName' must be greater than or equal to 0.";
          break;
        }

        $key = function_exists("mb_strtolower") ? mb_strtolower($rawName, "UTF-8") : strtolower($rawName);
        if (isset($seenNames[$key])) {
          $errorMsg = "Service '$rawName' is entered more than once. Please use a different service name or remove the duplicate.";
          break;
        }
        $seenNames[$key] = true;

        $chk = null;
        $stmtSvc = mysqli_prepare($conn, "SELECT ServiceID FROM Services WHERE ServiceName=? LIMIT 1");
        if ($stmtSvc) {
          mysqli_stmt_bind_param($stmtSvc, "s", $rawName);
          if (mysqli_stmt_execute($stmtSvc)) {
            $chk = mysqli_stmt_get_result($stmtSvc);
          }
          mysqli_stmt_close($stmtSvc);
        }
        if ($chk && mysqli_num_rows($chk) > 0) {
          $errorMsg = "Service '$rawName' already exists. Please go back and select it from the list or use a different name.";
          break;
        }
      }
    }

    if ($errorMsg == "" && isset($_POST["hotel_price_existing"])) {
      foreach ($_POST["hotel_price_existing"] as $hid => $ppn) {
        $hid = (int)$hid;
        $ppn = (float)$ppn;
        if ($ppn < 0) {
          $hLabel = isset($hotelsMap[$hid]) ? $hotelsMap[$hid] : ("HotelID ".$hid);
          $errorMsg = "Price per night for '$hLabel' must be greater than or equal to 0.";
          break;
        }
      }
    }

    if ($errorMsg == "" && isset($_POST["new_hotel_pricepernight"])) {
      for ($i = 0; $i < count($_POST["new_hotel_pricepernight"]); $i++) {
        $ppn = (float)$_POST["new_hotel_pricepernight"][$i];
        $hname = isset($_POST["new_hotel_name"][$i]) ? trim((string)$_POST["new_hotel_name"][$i]) : "";
        if ($hname === "") {
          continue;
        }
        if ($ppn < 0) {
          $errorMsg = "Price per night for new hotel '$hname' must be greater than or equal to 0.";
          break;
        }
      }
    }
  }

  if ($errorMsg == "") {
    $name  = trim((string)($data["tourname"] ?? ""));
    $desc  = trim((string)($data["description"] ?? ""));
    $price = (float)$data["baseprice"];
    $start = trim((string)($data["startdate"] ?? ""));
    $end   = trim((string)($data["enddate"] ?? ""));
    $seats = (int)$data["availableseats"];

    $r = mysqli_query($conn, "SELECT MAX(TourID) AS M FROM Tours");
    $m = mysqli_fetch_assoc($r);
    $tourID = (int)$m["M"] + 1;

    $stmtTour = mysqli_prepare($conn, "
      INSERT INTO Tours
      (TourID, DestinationID, TourName, Description, BasePrice, StartDate, EndDate, AvailableSeats)
      VALUES
      (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    if ($stmtTour) {
      mysqli_stmt_bind_param($stmtTour, "iissdssi", $tourID, $destinationID, $name, $desc, $price, $start, $end, $seats);
      mysqli_stmt_execute($stmtTour);
      mysqli_stmt_close($stmtTour);
    }

    if (isset($_POST["service_price_existing"])) {
      $stmtTS = mysqli_prepare($conn, "INSERT INTO TourServices (TourID, ServiceID, ServicePrice) VALUES (?, ?, ?)");
      foreach ($_POST["service_price_existing"] as $sid => $p) {
        $sid = (int)$sid;
        $p = (float)$p;
        if ($stmtTS) {
          mysqli_stmt_bind_param($stmtTS, "iid", $tourID, $sid, $p);
          mysqli_stmt_execute($stmtTS);
        }
      }
      if ($stmtTS) mysqli_stmt_close($stmtTS);
    }

    if (isset($_POST["new_service_name"])) {
      $stmtInsSvc = mysqli_prepare($conn, "INSERT INTO Services (ServiceName, ServiceDescription) VALUES (?, ?)");
      $emptyDesc = "";
      $stmtTS2 = mysqli_prepare($conn, "INSERT INTO TourServices (TourID, ServiceID, ServicePrice) VALUES (?, ?, ?)");
      for ($i = 0; $i < count($_POST["new_service_name"]); $i++) {
        $rawName = trim((string)$_POST["new_service_name"][$i]);
        if ($rawName === "") {
          continue;
        }
        $sprice = (float)$_POST["new_service_price"][$i];

        $newSID = 0;
        if ($stmtInsSvc) {
          mysqli_stmt_bind_param($stmtInsSvc, "ss", $rawName, $emptyDesc);
          if (mysqli_stmt_execute($stmtInsSvc)) {
            $newSID = (int)mysqli_insert_id($conn);
          }
        }
        if ($newSID > 0 && $stmtTS2) {
          mysqli_stmt_bind_param($stmtTS2, "iid", $tourID, $newSID, $sprice);
          mysqli_stmt_execute($stmtTS2);
        }
      }
      if ($stmtInsSvc) mysqli_stmt_close($stmtInsSvc);
      if ($stmtTS2) mysqli_stmt_close($stmtTS2);
    }

    if (isset($_POST["hotel_price_existing"])) {
      $stmtTH = mysqli_prepare($conn, "INSERT INTO TourHotels (TourID, HotelID, PricePerNight) VALUES (?, ?, ?)");
      foreach ($_POST["hotel_price_existing"] as $hid => $ppn) {
        $hid = (int)$hid;
        $ppn = (float)$ppn;
        if ($stmtTH) {
          mysqli_stmt_bind_param($stmtTH, "iid", $tourID, $hid, $ppn);
          mysqli_stmt_execute($stmtTH);
        }
      }
      if ($stmtTH) mysqli_stmt_close($stmtTH);
    }

    if (isset($_POST["new_hotel_name"])) {
      $stmtChkH = mysqli_prepare($conn, "SELECT HotelID FROM Hotels WHERE DestinationID=? AND HotelName=? LIMIT 1");
      $stmtInsH = mysqli_prepare($conn, "INSERT INTO Hotels (DestinationID, HotelName, Address, Stars, Description) VALUES (?, ?, ?, ?, ?)");
      $stmtTH2 = mysqli_prepare($conn, "INSERT INTO TourHotels (TourID, HotelID, PricePerNight) VALUES (?, ?, ?)");
      for ($i = 0; $i < count($_POST["new_hotel_name"]); $i++) {

        $hname = trim((string)($_POST["new_hotel_name"][$i] ?? ""));
        $addr  = trim((string)($_POST["new_hotel_address"][$i] ?? ""));
        $stars = (int)$_POST["new_hotel_stars"][$i];
        $hdesc = trim((string)($_POST["new_hotel_description"][$i] ?? ""));
        $ppn   = (float)$_POST["new_hotel_pricepernight"][$i];

        if ($hname == "") continue;

        $chk = null;
        if ($stmtChkH) {
          mysqli_stmt_bind_param($stmtChkH, "is", $destinationID, $hname);
          if (mysqli_stmt_execute($stmtChkH)) {
            $chk = mysqli_stmt_get_result($stmtChkH);
          }
        }
        if ($chk && mysqli_num_rows($chk) > 0) {
          $errorMsg = "Hotel '$hname' already exists in this destination. Go back and select it from the list.";
          break;
        }

        $newHID = 0;
        if ($stmtInsH) {
          mysqli_stmt_bind_param($stmtInsH, "issis", $destinationID, $hname, $addr, $stars, $hdesc);
          if (mysqli_stmt_execute($stmtInsH)) {
            $newHID = (int)mysqli_insert_id($conn);
          }
        }
        if ($newHID > 0 && $stmtTH2) {
          mysqli_stmt_bind_param($stmtTH2, "iid", $tourID, $newHID, $ppn);
          mysqli_stmt_execute($stmtTH2);
        }
      }
      if ($stmtChkH) mysqli_stmt_close($stmtChkH);
      if ($stmtInsH) mysqli_stmt_close($stmtInsH);
      if ($stmtTH2) mysqli_stmt_close($stmtTH2);
    }

    if ($errorMsg == "") {
      unset($_SESSION["tour_data"]);
      header("Location: admin_manage_tours.php");
      exit;
    }
  }
}

$destLabel = "";
if ($data["destinationid"] != "") {
  $did = (int)$data["destinationid"];
  $stmtDL = mysqli_prepare($conn, "SELECT City, Country FROM Destinations WHERE DestinationID=?");
  if ($stmtDL) {
    mysqli_stmt_bind_param($stmtDL, "i", $did);
    if (mysqli_stmt_execute($stmtDL)) {
      $r = mysqli_stmt_get_result($stmtDL);
      if ($r && mysqli_num_rows($r) == 1) {
        $d = mysqli_fetch_assoc($r);
        $destLabel = $d["City"] . ", " . $d["Country"];
      }
    }
    mysqli_stmt_close($stmtDL);
  }
} else {
  $destLabel = trim($data["new_city"]) . ", " . trim($data["new_country"]);
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Add Tour - Step 2</title>
  <link rel="stylesheet" href="../style.css">
</head>
<body>

<div class="page-top">
  <div class="navbar">
    <div class="nav-left">
      <a href="admin_dashboard.php">Dashboard</a>
      <a href="admin_add_tour.php">Back</a>
    </div>
  </div>
  <div class="hero"></div>
</div>

<div class="title-section">
  <h1>Add Services &amp; Hotels</h1>
  <p>Set prices for services and hotels for this tour. Destination: <b><?php echo e($destLabel); ?></b></p>
</div>

<div class="container">
  <div class="form-box">

    <?php if ($errorMsg != "") { ?>
      <div class="msg"><?php echo e($errorMsg); ?></div>
    <?php } ?>

    <form method="POST">
      <input type="hidden" name="save_all" value="1">

      <h3>Selected Services Prices (€)</h3>
      <?php if (count($selectedServices) == 0) { ?>
        <p>No existing services selected.</p>
      <?php } else { ?>
        <?php foreach ($selectedServices as $sid) { $sid=(int)$sid; ?>
          <div class="line-price">
            <span class="line-label">
              <?php echo e(isset($servicesMap[$sid]) ? $servicesMap[$sid] : ("ServiceID ".$sid)); ?>
            </span>
            <input
              type="number"
              step="0.01"
              name="service_price_existing[<?php echo $sid; ?>]"
              class="input line-input"
              required
              placeholder="€ 0.00"
            >
          </div>
        <?php } ?>
      <?php } ?>

      <h3>New Services</h3>
      <?php if ($newServiceCount <= 0) { ?>
        <p>No new services to add.</p>
      <?php } else { ?>
        <?php for ($i=1; $i<=$newServiceCount; $i++) { ?>
          <div class="line-price">
            <input
              type="text"
              name="new_service_name[]"
              class="input line-input-wide"
              placeholder="Service Name <?php echo $i; ?>"
              required
            >
            <input
              type="number"
              step="0.01"
              name="new_service_price[]"
              class="input line-input"
              placeholder="€ Price"
              required
            >
          </div>
        <?php } ?>
      <?php } ?>

      <hr>

      <h3>Selected Hotels Prices – Price Per Night (€)</h3>
      <?php if (count($selectedHotels) == 0) { ?>
        <p>No existing hotels selected.</p>
      <?php } else { ?>
        <?php foreach ($selectedHotels as $hid) { $hid=(int)$hid; ?>
          <div class="line-price">
            <span class="line-label">
              <?php echo e(isset($hotelsMap[$hid]) ? $hotelsMap[$hid] : ("HotelID ".$hid)); ?>
            </span>
            <input
              type="number"
              step="0.01"
              name="hotel_price_existing[<?php echo $hid; ?>]"
              class="input line-input"
              placeholder="€ per night"
              required
            >
          </div>
        <?php } ?>
      <?php } ?>

      <h3>New Hotels (same destination as the tour)</h3>
      <?php if ($newHotelCount <= 0) { ?>
        <p>No new hotels to add.</p>
      <?php } else { ?>
        <?php for ($i=1; $i<=$newHotelCount; $i++) { ?>
          <div class="line-price">
            <input
              type="text"
              name="new_hotel_name[]"
              class="input line-input-wide"
              placeholder="Hotel Name <?php echo $i; ?>"
              required
            >
            <input
              type="number"
              step="0.01"
              name="new_hotel_pricepernight[]"
              class="input line-input"
              placeholder="€ per night"
              required
            >
          </div>

          <label>Address</label>
          <input type="text" name="new_hotel_address[]" class="input">

          <label>Stars</label>
          <input type="number" name="new_hotel_stars[]" class="input" min="1" max="5" value="3">

          <label>Description</label>
          <input type="text" name="new_hotel_description[]" class="input">

          <hr>
        <?php } ?>
      <?php } ?>

      <div class="form-actions">
        <button type="submit" name="go_back" value="1" class="btn btn-secondary">Back</button>
        <button type="submit" class="btn">Save Tour</button>
      </div>
    </form>

  </div>
</div>

<?php mysqli_close($conn); ?>
</body>
</html>
