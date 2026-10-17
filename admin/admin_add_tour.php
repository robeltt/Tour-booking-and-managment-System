<?php
session_start();
require "../db.php";

if (!isset($_SESSION["user"]) || $_SESSION["user"]["Role"] != "ADMIN") {
  header("Location: ../login.php");
  exit;
}

$formOld  = isset($_SESSION["add_tour_old"])   ? $_SESSION["add_tour_old"]   : [];
$errorMsg = isset($_SESSION["add_tour_error"]) ? $_SESSION["add_tour_error"] : "";
unset($_SESSION["add_tour_old"], $_SESSION["add_tour_error"]);

$destinations = [];
$res = mysqli_query($conn, "SELECT DestinationID, City, Country FROM Destinations ORDER BY Country, City");
while ($row = mysqli_fetch_assoc($res)) $destinations[] = $row;

$services = [];
$res2 = mysqli_query($conn, "SELECT ServiceID, ServiceName FROM Services ORDER BY ServiceName");
while ($row = mysqli_fetch_assoc($res2)) $services[] = $row;

$hotels = [];
$res3 = mysqli_query($conn, "
  SELECT h.HotelID, h.HotelName, h.DestinationID, d.City, d.Country
  FROM Hotels h
  JOIN Destinations d ON d.DestinationID = h.DestinationID
  ORDER BY d.Country, d.City, h.HotelName
");
while ($row = mysqli_fetch_assoc($res3)) $hotels[] = $row;
?>

<!DOCTYPE html>
<html>
<head>
  <title>Add Tour</title>
  <link rel="stylesheet" href="../style.css">
</head>
<body>

<div class="page-top">
  <div class="navbar">
    <div class="nav-left">
      <a href="admin_dashboard.php">Dashboard</a>
      <a href="admin_add_tour.php">Add Tour</a>
    </div>
  </div>
  <div class="hero"></div>
</div>

<div class="title-section">
  <h1>Add Tour</h1>
  <p>Step 1: Tour details + choose destination + choose hotels/services</p>
</div>

<div class="container">
  <div class="form-box">

    <?php if ($errorMsg !== "") { ?>
      <div class="msg"><?php echo nl2br(e($errorMsg)); ?></div>
    <?php } ?>

    <form method="POST" action="admin_add_services.php">

      <label>Tour Name</label>
      <input
        type="text"
        name="tourname"
        class="input"
        required
        value="<?php echo e($formOld['tourname'] ?? ''); ?>"
      >

      <label>Base Price (€)</label>
      <input
        type="number"
        step="0.01"
        min="0.01"
        name="baseprice"
        class="input"
        required
        placeholder="e.g. 99.00"
        value="<?php echo e($formOld['baseprice'] ?? ''); ?>"
      >

      <label>Start Date</label>
      <input
        type="date"
        name="startdate"
        class="input"
        required
        value="<?php echo e($formOld['startdate'] ?? ''); ?>"
      >

      <label>End Date</label>
      <input
        type="date"
        name="enddate"
        class="input"
        required
        value="<?php echo e($formOld['enddate'] ?? ''); ?>"
      >

      <label>Available Seats</label>
      <input
        type="number"
        name="availableseats"
        class="input"
        required
        min="2"
        value="<?php echo e($formOld['availableseats'] ?? ''); ?>"
      >

      <label>Description</label>
      <input
        type="text"
        name="description"
        class="input"
        value="<?php echo e($formOld['description'] ?? ''); ?>"
      >

      <hr>

      <h3>Destination</h3>

      <label>Select Existing Destination</label>
      <select name="destinationid" class="input">
        <option value="">-- Select --</option>
        <?php
          $selectedDest = isset($formOld['destinationid']) ? $formOld['destinationid'] : "";
          foreach ($destinations as $d) {
            $val = $d["DestinationID"];
        ?>
          <option
            value="<?php echo (int)$val; ?>"
            <?php echo ($selectedDest !== "" && (string)$selectedDest === (string)$val) ? 'selected' : ''; ?>
          >
            <?php echo e($d["City"] . ", " . $d["Country"]); ?>
          </option>
        <?php } ?>
      </select>

      <p><b>OR if not in the list, add new destination</b></p>

      <label>City</label>
      <input
        type="text"
        name="new_city"
        class="input"
        value="<?php echo e($formOld['new_city'] ?? ''); ?>"
      >

      <label>Country</label>
      <input
        type="text"
        name="new_country"
        class="input"
        value="<?php echo e($formOld['new_country'] ?? ''); ?>"
      >

      <hr>

      <h3>Hotels for this Tour</h3>
      <p class="small-text">Select existing hotels (you will enter prices on the next page).</p>

      <?php
        $oldHotels = isset($formOld["existing_hotels"]) ? (array)$formOld["existing_hotels"] : [];
        if (count($hotels) == 0) {
      ?>
        <p>No hotels in database yet.</p>
      <?php } else { ?>
        <?php foreach ($hotels as $h) { ?>
          <div>
            <input
              type="checkbox"
              name="existing_hotels[]"
              value="<?php echo (int)$h["HotelID"]; ?>"
              <?php echo in_array($h["HotelID"], $oldHotels) ? 'checked' : ''; ?>
            >
            <?php echo e($h["HotelName"] . " (" . $h["City"] . ", " . $h["Country"] . ")"); ?>
          </div>
        <?php } ?>
      <?php } ?>

      <br>
      <label>Number of new hotels you want to add, which are not in the list</label>
      <input
        type="number"
        name="new_hotel_count"
        class="input"
        min="0"
        value="<?php echo e($formOld['new_hotel_count'] ?? '0'); ?>"
      >

      <hr>

      <h3>Services for this Tour</h3>
      <p class="small-text">Select existing services (you will enter prices on the next page).</p>

      <?php
        $oldServices = isset($formOld["existing_services"]) ? (array)$formOld["existing_services"] : [];
        if (count($services) == 0) {
      ?>
        <p>No services in database yet.</p>
      <?php } else { ?>
        <?php foreach ($services as $s) { ?>
          <div>
            <input
              type="checkbox"
              name="existing_services[]"
              value="<?php echo (int)$s["ServiceID"]; ?>"
              <?php echo in_array($s["ServiceID"], $oldServices) ? 'checked' : ''; ?>
            >
            <?php echo e($s["ServiceName"]); ?>
          </div>
        <?php } ?>
      <?php } ?>

      <br>
      <label>Number of NEW services to add</label>
      <input
        type="number"
        name="new_service_count"
        class="input"
        min="0"
        value="<?php echo e($formOld['new_service_count'] ?? '0'); ?>"
      >

      <br><br>
      <button type="submit" class="btn">Next</button>

    </form>

  </div>
</div>

<?php mysqli_close($conn); ?>
</body>
</html>
