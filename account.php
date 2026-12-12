<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_login();

$email = (string) $_SESSION['usermail'];

$stmt = $conn->prepare(
    'SELECT id, name, location, visitors, arrivals, created_at
     FROM book_form WHERE email = ? ORDER BY arrivals DESC, id DESC'
);
$stmt->bind_param('s', $email);
$stmt->execute();
$bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$today    = date('Y-m-d');
$tickets  = 0;
$upcoming = 0;
foreach ($bookings as $b) {
    $tickets += (int) $b['visitors'];
    if ($b['arrivals'] >= $today) {
        $upcoming++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>My Account | The Dacca Automobile Museum</title>
   <link rel="stylesheet" href="style1.css?v=3">
</head>
<body>

<?php site_header(); ?>

<section class="account">

   <div class="account-top">
      <div>
         <h1 class="page-title">My Account</h1>
         <p class="account-email">Signed in as <strong><?= e($email) ?></strong></p>
      </div>
      <div class="account-actions">
         <a href="book.php" class="btn">Book Museum</a>
         <a href="logout.php" class="btn btn-secondary">Log out</a>
      </div>
   </div>

   <div class="stats">
      <div class="stat"><span class="num"><?= $tickets ?></span><span class="lbl">Tickets purchased</span></div>
      <div class="stat"><span class="num"><?= count($bookings) ?></span><span class="lbl">Bookings</span></div>
      <div class="stat"><span class="num"><?= $upcoming ?></span><span class="lbl">Upcoming visits</span></div>
   </div>

   <h2 class="section-title">My tickets</h2>

   <?php if (!$bookings): ?>
      <div class="empty">
         <p>You have no bookings yet.</p>
         <a href="book.php" class="btn">Book your first visit</a>
      </div>
   <?php else: ?>
      <div class="booking-list">
         <?php foreach ($bookings as $b):
            $isUpcoming = $b['arrivals'] >= $today; ?>
            <div class="booking-card">
               <div class="bc-main">
                  <span class="bc-ref"><?= e(booking_ref((int) $b['id'])) ?></span>
                  <span class="badge <?= $isUpcoming ? 'badge-up' : 'badge-past' ?>"><?= $isUpcoming ? 'Upcoming' : 'Past' ?></span>
                  <h3><?= e($b['location']) ?></h3>
                  <p><?= e(date('l, j F Y', strtotime($b['arrivals']))) ?> &middot; <?= (int) $b['visitors'] ?> <?= (int) $b['visitors'] === 1 ? 'ticket' : 'tickets' ?></p>
                  <p class="bc-name">Visitor: <?= e($b['name']) ?></p>
               </div>
               <a href="ticket.php?id=<?= (int) $b['id'] ?>" class="btn">View ticket</a>
            </div>
         <?php endforeach; ?>
      </div>
   <?php endif; ?>

</section>

</body>
</html>
