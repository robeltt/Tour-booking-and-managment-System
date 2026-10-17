<?php
session_start();
require "db.php";

$msg = "";


if (
  isset($_POST["firstname"]) &&
  isset($_POST["lastname"]) &&
  isset($_POST["email"]) &&
  isset($_POST["phone"]) &&
  isset($_POST["password"]) &&
  isset($_POST["confirm_password"])
) {
  $firstname = trim($_POST["firstname"]);
  $lastname  = trim($_POST["lastname"]);
  $email     = trim($_POST["email"]);
  $phone     = trim($_POST["phone"]);
  $password  = $_POST["password"];
  $confirm   = $_POST["confirm_password"];

  if (
    $firstname == "" || $lastname == "" || $email == "" ||
    $phone == "" || $password == "" || $confirm == ""
  ) {
    $msg = "All fields are required.";
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $msg = "Please enter a valid email address.";
  } elseif (!preg_match('/^\+?[0-9]{7,15}$/', $phone)) {
    $msg = "Please enter a valid phone number.";
  } elseif (strlen($password) < 6) {
    $msg = "Password must be at least 6 characters.";
  } elseif ($password != $confirm) {
    $msg = "Passwords do not match.";
  } else {
    $checkSql = "SELECT UserID FROM Users WHERE Email = ?";
    if ($checkStmt = mysqli_prepare($conn, $checkSql)) {
      mysqli_stmt_bind_param($checkStmt, "s", $email);
      mysqli_stmt_execute($checkStmt);
      mysqli_stmt_store_result($checkStmt);

      if (mysqli_stmt_num_rows($checkStmt) > 0) {
        $msg = "Email already registered.";
        mysqli_stmt_close($checkStmt);
      } else {
        mysqli_stmt_close($checkStmt);

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $sql = "
          INSERT INTO Users
          (FirstName, LastName, Email, PhoneNumber, PasswordHash, Role)
          VALUES (?, ?, ?, ?, ?, 'CUSTOMER')
        ";

        if ($insertStmt = mysqli_prepare($conn, $sql)) {
          mysqli_stmt_bind_param(
            $insertStmt,
            "sssss",
            $firstname,
            $lastname,
            $email,
            $phone,
            $passwordHash
          );

          if (mysqli_stmt_execute($insertStmt)) {
            $msg = "Registration successful. Please login.";
          } else {
            $msg = "Registration failed.";
          }

          mysqli_stmt_close($insertStmt);
        } else {
          $msg = "Registration failed.";
        }
      }
    } else {
      $msg = "Registration failed.";
    }
  }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Register - Tour Booking</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="page-top">
  <div class="navbar">
    <div class="nav-left">
      <a href="index.php">Home</a>
      <a href="tours.php">Tours</a>
      <a href="destinations.php">Destinations</a>
    </div>
    <div class="nav-right">
      <a class="btn-nav" href="login.php">Book Now</a>
    </div>
  </div>

</div>
  <div class="hero"></div>

<div class="title-section">
  <h1>Register</h1>
  <p>Create a new account</p>
</div>

<div class="container">
  <div class="form-box">

    <?php
    if ($msg != "") {
      echo "<div class='msg'>" . e($msg) . "</div>";
    }
    ?>

    <form method="POST" action="register.php">
      <label>First Name</label>
      <input
        type="text"
        name="firstname"
        class="input"
        value="<?php echo isset($firstname) ? e($firstname) : ''; ?>"
      >

      <label>Last Name</label>
      <input
        type="text"
        name="lastname"
        class="input"
        value="<?php echo isset($lastname) ? e($lastname) : ''; ?>"
      >

      <label>Email</label>
      <input
        type="email"
        name="email"
        class="input"
        value="<?php echo isset($email) ? e($email) : ''; ?>"
      >

      <label>Phone Number</label>
      <input
        type="tel"
        name="phone"
        class="input"
        pattern="^\+?[0-9]{7,15}$"
        title="Enter a valid phone number (7-15 digits, optional leading +)"
        value="<?php echo isset($phone) ? e($phone) : ''; ?>"
      >

      <label>Password</label>
      <input type="password" name="password" class="input">

      <label>Confirm Password</label>
      <input type="password" name="confirm_password" class="input">

      <button type="submit" class="btn">Register</button>
    </form>

    <p class="small-text">
      Already have an account? <a href="login.php">Login here</a>
    </p>

  </div>
</div>

</body>
</html>

<?php
mysqli_close($conn);
?>
