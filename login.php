<?php
session_start();
if (isset($_SESSION['email']) && isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

include "db.php";

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $role_name = "admin";

    // Backend validation
    if (empty($email) || empty($password)) {
        $error_message = "Email and Password are required!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format!";
    }

    if ($error_message === '') {
        // 1️⃣ Check if role exists in roles table
        $role_stmt = $conn->prepare("SELECT id FROM roles WHERE name = ?");
        $role_stmt->bind_param("s", $role_name);
        $role_stmt->execute();
        $role_stmt->store_result();

        if ($role_stmt->num_rows === 0) {
            $error_message = "Role not found!";
        } else {
            $role_stmt->bind_result($role_id);
            $role_stmt->fetch();
            $role_stmt->close();

            // 2️⃣ Check user exists with this role_id
            $user_stmt = $conn->prepare("SELECT id, email, password, name FROM users WHERE email = ? AND role_id = ?");
            $user_stmt->bind_param("si", $email, $role_id);
            $user_stmt->execute();
            $user_stmt->store_result();

            if ($user_stmt->num_rows === 0) {
                $error_message = "User does not belong to admin role!";
            } else {
                $user_stmt->bind_result($id, $db_email, $db_pass, $db_name);
                $user_stmt->fetch();

                // 3️⃣ Verify password
                if (!password_verify($password, $db_pass)) {
                    $error_message = "Invalid password!";
                } else {
                    // 4️⃣ Login success → set session
                    $_SESSION['user_id'] = $id;
                    $_SESSION['email'] = $db_email;
                    $_SESSION['name'] = $db_name;
                    $_SESSION['role_id'] = $role_id;

                    header("Location: dashboard.php");
                    exit();
                }
            }
            $user_stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
<title>Sales Admin Panel</title>
<link rel="stylesheet" href="assets/vendors/mdi/css/materialdesignicons.min.css">
<link rel="stylesheet" href="assets/vendors/ti-icons/css/themify-icons.css">
<link rel="stylesheet" href="assets/vendors/css/vendor.bundle.base.css">
<link rel="stylesheet" href="assets/vendors/font-awesome/css/font-awesome.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<link rel="shortcut icon" href="assets/images/favicon.png" />
<style>
    .text-danger { color: red; font-size: 0.875em; }
</style>
</head>
<body>
<div class="container-scroller">
  <div class="container-fluid page-body-wrapper full-page-wrapper">
    <div class="row w-100">
      <div class="content-wrapper full-page-wrapper d-flex align-items-center auth login-bg">
        <div class="card col-lg-4 mx-auto">
          <div class="card-body px-5 py-5">
            <h3 class="card-title text-start mb-3">Login</h3>

            <?php if ($error_message !== ''): ?>
                <div class="alert alert-danger"><?= $error_message ?></div>
            <?php endif; ?>

            <form method="post" id="loginForm" action="">
              <div class="form-group">
                <label>Email *</label>
                <input type="text" name="email" class="form-control p_input">
              </div>
              <div class="form-group">
                <label>Password *</label>
                <input type="password" name="password" class="form-control p_input">
              </div>
              <div class="text-center d-grid gap-2">
                <button type="submit" class="btn btn-primary btn-block enter-btn">Login</button>
              </div>
            </form>

          </div>
        </div>
      </div>
    </div>
  </div>
</div>

</body>
<!-- Scripts -->
 <!-- jQuery 3.6.0 (stable with jQuery Validate) -->

<script src="assets/vendors/js/vendor.bundle.base.js"></script>
<script src="assets/js/off-canvas.js"></script>
<script src="assets/js/misc.js"></script>
<script src="assets/js/settings.js"></script>
<script src="assets/js/todolist.js"></script>

</html>
