<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    $email = trim($_POST['usermail'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $cpass = $_POST['cpassword'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
        $errors[] = 'Please enter a valid email address.';
    } elseif ($problems = password_problems($pass)) {
        $errors[] = 'Password needs ' . implode(', ', $problems) . '.';
    } elseif ($pass !== $cpass) {
        $errors[] = 'Passwords do not match.';
    } else {
        $stmt = $conn->prepare('SELECT id FROM user_form WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $exists = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        if ($exists) {
            $errors[] = 'An account with this email already exists.';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            try {
                $stmt = $conn->prepare('INSERT INTO user_form (email, password) VALUES (?, ?)');
                $stmt->bind_param('ss', $email, $hash);
                $stmt->execute();
                $stmt->close();
                header('Location: login_form.php?registered=1');
                exit;
            } catch (mysqli_sql_exception $ex) {
                // 1062 = duplicate entry (two people registering the same email at once)
                $errors[] = $ex->getCode() === 1062
                    ? 'An account with this email already exists.'
                    : 'Something went wrong. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Create account | The Dacca Automobile Museum</title>
   <link rel="stylesheet" href="css/style.css?v=3">
</head>
<body class="auth auth-register">

<a href="home.php" class="home-logo" aria-label="Home"><img src="images/logo-light.png" alt="The Dacca Automobile Museum" height="60"></a>

<div class="form-container">

   <form action="" method="post" novalidate>
      <h3 class="title">Create account</h3>
      <p class="subtitle">Register to book your museum tickets.</p>
      <?php foreach ($errors as $msg): ?>
         <span class="error-msg"><?= e($msg) ?></span>
      <?php endforeach; ?>
      <input type="email" name="usermail" placeholder="Email address" class="box" required maxlength="255" value="<?= e($email) ?>" autocomplete="email">
      <input type="password" name="password" placeholder="Password" class="box" required minlength="8" autocomplete="new-password" id="pw">
      <ul class="pw-rules" id="pw-rules">
         <li data-rule="len">At least 8 characters</li>
         <li data-rule="upper">One uppercase letter</li>
         <li data-rule="num">One number</li>
      </ul>
      <input type="password" name="cpassword" placeholder="Confirm password" class="box" required minlength="8" autocomplete="new-password">
      <input type="submit" value="Register" class="form-btn" name="submit">
      <p class="switch">Already have an account? <a href="login_form.php">Log in</a></p>
   </form>

</div>

<script>
(function () {
   var pw = document.getElementById('pw');
   var rules = {
      len: function (v) { return v.length >= 8; },
      upper: function (v) { return /[A-Z]/.test(v); },
      num: function (v) { return /[0-9]/.test(v); }
   };
   function check() {
      document.querySelectorAll('#pw-rules li').forEach(function (li) {
         li.classList.toggle('ok', rules[li.dataset.rule](pw.value));
      });
   }
   pw.addEventListener('input', check);
   check();
})();
</script>

</body>
</html>
