<?php
session_start();
require "db.php";

$msg = "";

if (isset($_POST["email"]) && isset($_POST["password"])) {
  $email = trim($_POST["email"]);
  $password = $_POST["password"];

  if ($email == "" || $password == "") {
    $msg = "Please enter email and password.";
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $msg = "Please enter a valid email address.";
  } else {
    $sql = "SELECT UserID, FirstName, LastName, Email, PasswordHash, Role
            FROM Users
            WHERE Email = ?";

    if ($stmt = mysqli_prepare($conn, $sql)) {
      mysqli_stmt_bind_param($stmt, "s", $email);
      mysqli_stmt_execute($stmt);
      $res = mysqli_stmt_get_result($stmt);

      if (!$res) {
        $msg = "Database error.";
      } else {
        if (mysqli_num_rows($res) == 1) {
          $user = mysqli_fetch_assoc($res);

          if (password_verify($password, $user["PasswordHash"])) {
            $_SESSION["user"] = $user;

            if ($user["Role"] == "ADMIN") {
              header("Location: admin/admin_dashboard.php");
            } else {
              header("Location: customer/customer_dashboard.php");
            }
            exit;
          } else {
            $msg = "Invalid email or password.";
          }
        } else {
          $msg = "Invalid email or password.";
        }
      }

      mysqli_stmt_close($stmt);
    } else {
      $msg = "Database error.";
    }
  }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Login - Tour Booking</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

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

<div class="hero"></div>

<div class="title-section">
  <h1>Login</h1>
  <p>Enter your email and password to continue</p>
</div>

<div class="container">

  <div class="form-box">
    <?php
    if ($msg != "") {
      echo "<div class='msg'>" . e($msg) . "</div>";
    }
    ?>

    <form method="POST" action="login.php">
      <label>Email</label>
      <input
        type="text"
        name="email"
        class="input"
        placeholder="example@email.com"
        value="<?php echo isset($email) ? e($email) : ''; ?>"
      >

      <label>Password</label>
      <input type="password" name="password" class="input" placeholder="Your password">

      <button type="submit" class="btn">Login</button>
    </form>

    <p class="small-text">
      No account? <a href="register.php">Register here</a>
    </p>
  </div>

</div>

</body>
</html>

<?php
mysqli_close($conn);
?>
