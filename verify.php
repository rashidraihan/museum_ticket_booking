<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

// Public page opened by scanning a ticket's QR code. Shows only limited details.
$id    = (int) ($_GET['id'] ?? 0);
$token = (string) ($_GET['t'] ?? '');

$stmt = $conn->prepare('SELECT id, name, email, location, visitors, arrivals FROM book_form WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$b = $stmt->get_result()->fetch_assoc();
$stmt->close();

$valid = $b && hash_equals(ticket_token((int) $b['id'], $b['email']), $token);

/** "Raihan Rashid" -> "R***** R*****" */
function mask_name(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    return implode(' ', array_map(
        static fn (string $p): string => (function_exists('mb_substr') ? mb_substr($p, 0, 1) : substr($p, 0, 1)) . '*****',
        $parts
    ));
}

$expired = $valid && $b['arrivals'] < date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Ticket check | The Dacca Automobile Museum</title>
   <link rel="stylesheet" href="style1.css?v=3">
</head>
<body class="verify-page">
<div class="verify-card <?= !$valid ? 'bad' : ($expired ? 'warn' : 'good') ?>">
   <img src="images/logo-light.png" alt="The Dacca Automobile Museum" class="brand">
   <?php if (!$valid): ?>
      <h1>Invalid ticket</h1>
      <p>This code was not issued by The Dacca Automobile Museum.</p>
   <?php else: ?>
      <h1><?= $expired ? 'Ticket date has passed' : 'Valid ticket' ?></h1>
      <dl>
         <dt>Reference</dt><dd><?= e(booking_ref((int) $b['id'])) ?></dd>
         <dt>Visitor</dt><dd><?= e(mask_name((string) $b['name'])) ?></dd>
         <dt>Date</dt><dd><?= e(date('l, j F Y', strtotime($b['arrivals']))) ?></dd>
         <dt>Place</dt><dd><?= e($b['location']) ?></dd>
         <dt>Admits</dt><dd><?= (int) $b['visitors'] ?> <?= (int) $b['visitors'] === 1 ? 'visitor' : 'visitors' ?></dd>
      </dl>
   <?php endif; ?>
</div>
</body>
</html>
