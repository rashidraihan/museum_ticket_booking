<?php
declare(strict_types=1);
require_once __DIR__ . '/functions.php';
$loggedIn = !empty($_SESSION['usermail']);
?>
<!DOCTYPE html>
<html lang="en">
    <head>
       <meta charset="UTF-8">
       <meta name="viewport" content="width=device-width, initial-scale=1.0">
       <title>Visit | The Dacca Automobile Museum</title>
       <link rel="stylesheet" href="style.css?v=3">
    </head>
    <body>
         <div class="container">
            <nav>
              <a href="home.php"><img src="images/logo-dark.png" class="logo" alt="The Dacca Automobile Museum"></a>
              <ul>
                <?php if ($loggedIn): ?>
                <li><a href="account.php">My Account</a></li>
                <?php endif; ?>
                <li><a href="book.php" class="nav-cta">Book Museum</a></li>
              </ul>
            </nav>
            <div class="text-box">

                <h1>The cars we drive say a lot about us</h1>

            </div>
         </div>
    </body>
</html>
