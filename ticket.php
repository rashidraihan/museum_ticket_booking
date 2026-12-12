<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
require_login();

$id    = (int) ($_GET['id'] ?? 0);
$email = (string) $_SESSION['usermail'];

// A ticket can only be opened by the account that booked it.
$stmt = $conn->prepare('SELECT id, name, email, location, visitors, arrivals FROM book_form WHERE id = ? AND email = ?');
$stmt->bind_param('is', $id, $email);
$stmt->execute();
$b = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$b) {
    http_response_code(404);
    exit('Ticket not found. <a href="account.php">Back to My Account</a>');
}

$isNew      = isset($_GET['new']);
$mailStatus = $isNew ? ($_SESSION['mail_status'] ?? '') : '';
unset($_SESSION['mail_status']);

$ref  = booking_ref((int) $b['id']);
$data = [
    'ref'      => $ref,
    'name'     => $b['name'],
    'place'    => $b['location'],
    'visitors' => (int) $b['visitors'],
    'date'     => date('l, j F Y', strtotime($b['arrivals'])),
    'qr'       => site_url() . '/verify.php?id=' . (int) $b['id'] . '&t=' . ticket_token((int) $b['id'], $b['email']),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Ticket <?= e($ref) ?> | The Dacca Automobile Museum</title>
   <link rel="stylesheet" href="style1.css?v=3">
</head>
<body class="ticket-page">

<?php site_header(); ?>

<section class="ticket-wrap">

   <?php if ($isNew): ?>
      <div class="alert alert-success no-print">
         Booking confirmed. Your reference number is <strong><?= e($ref) ?></strong>.
         <?php if ($mailStatus === 'sent'): ?>A confirmation email is on its way to <strong><?= e($email) ?></strong>.<?php endif; ?>
      </div>
      <?php if ($mailStatus === 'failed'): ?>
         <div class="alert alert-error no-print">We could not send the confirmation email, but your ticket is saved. You can always open it from My Account.</div>
      <?php endif; ?>
   <?php endif; ?>

   <h1 class="page-title no-print">Your ticket</h1>

   <canvas id="ticket" width="1400" height="560" aria-label="Museum ticket <?= e($ref) ?>"></canvas>

   <div class="ticket-actions no-print">
      <button type="button" class="btn" id="btn-print">Print ticket</button>
      <button type="button" class="btn" id="btn-png">Save as PNG</button>
      <button type="button" class="btn" id="btn-jpg">Save as JPEG</button>
      <a href="account.php" class="btn btn-secondary">Back to My Account</a>
   </div>
   <p class="ticket-note no-print">Show the QR code at the entrance. One ticket admits <?= (int) $b['visitors'] === 1 ? 'one visitor' : 'all ' . (int) $b['visitors'] . ' visitors' ?> on the date shown.</p>

</section>

<script src="assets/qrcode.js"></script>
<script>
const T = <?= json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
const canvas = document.getElementById('ticket');
const ctx = canvas.getContext('2d');
const W = canvas.width, H = canvas.height, SPLIT = 1000;
const ACCENT = '#c5fe0a';
const FONT = "'Poppins', 'Segoe UI', Arial, sans-serif";

function rr(x, y, w, h, r) {
  ctx.beginPath();
  ctx.moveTo(x + r, y);
  ctx.arcTo(x + w, y, x + w, y + h, r);
  ctx.arcTo(x + w, y + h, x, y + h, r);
  ctx.arcTo(x, y + h, x, y, r);
  ctx.arcTo(x, y, x + w, y, r);
  ctx.closePath();
}

// Shrink text until it fits the width.
function fit(text, maxW, size, weight) {
  let s = size;
  do { ctx.font = weight + ' ' + s + 'px ' + FONT; s -= 2; } while (ctx.measureText(text).width > maxW && s > 14);
  return text;
}

function label(text, x, y) {
  ctx.fillStyle = 'rgba(255,255,255,.55)';
  ctx.font = '500 20px ' + FONT;
  ctx.textAlign = 'left';
  ctx.fillText(text.toUpperCase(), x, y);
}

function value(text, x, y, maxW) {
  ctx.fillStyle = '#fff';
  fit(text, maxW, 34, '600');
  ctx.textAlign = 'left';
  ctx.fillText(text, x, y);
}

function drawQR(x, y, size) {
  const qr = qrcode(0, 'M');
  qr.addData(T.qr);
  qr.make();
  const n = qr.getModuleCount();
  const quiet = 3;
  const cell = size / (n + quiet * 2);
  ctx.fillStyle = '#fff';
  rr(x, y, size, size, 18); ctx.fill();
  ctx.fillStyle = '#000';
  for (let r = 0; r < n; r++) {
    for (let c = 0; c < n; c++) {
      if (qr.isDark(r, c)) {
        ctx.fillRect(Math.round(x + (c + quiet) * cell), Math.round(y + (r + quiet) * cell), Math.ceil(cell), Math.ceil(cell));
      }
    }
  }
}

function draw(logo) {
  ctx.clearRect(0, 0, W, H);

  // Ticket body
  ctx.save();
  rr(0, 0, W, H, 34); ctx.clip();
  const g = ctx.createLinearGradient(0, 0, W, H);
  g.addColorStop(0, '#0a0a0a'); g.addColorStop(1, '#1d1d1d');
  ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);

  // Accent bar and stub background
  ctx.fillStyle = ACCENT; ctx.fillRect(0, 0, 16, H);
  ctx.fillStyle = '#161616'; ctx.fillRect(SPLIT, 0, W - SPLIT, H);
  ctx.restore();

  // Perforation + notches
  ctx.save();
  ctx.setLineDash([12, 12]);
  ctx.strokeStyle = 'rgba(255,255,255,.28)'; ctx.lineWidth = 3;
  ctx.beginPath(); ctx.moveTo(SPLIT, 40); ctx.lineTo(SPLIT, H - 40); ctx.stroke();
  ctx.restore();
  ctx.save();
  ctx.globalCompositeOperation = 'destination-out';
  ctx.beginPath(); ctx.arc(SPLIT, 0, 30, 0, Math.PI * 2); ctx.fill();
  ctx.beginPath(); ctx.arc(SPLIT, H, 30, 0, Math.PI * 2); ctx.fill();
  ctx.restore();

  // Logo (falls back to plain text if the image cannot load)
  if (logo) {
    const lh = 88, lw = logo.width * (lh / logo.height);
    ctx.drawImage(logo, 62, 36, lw, lh);
  } else {
    ctx.textAlign = 'left';
    ctx.fillStyle = '#fff'; ctx.font = '600 40px ' + FONT;
    ctx.fillText('DACCA AUTOMOBILE MUSEUM', 62, 100);
  }

  // Heading
  ctx.textAlign = 'left';
  ctx.fillStyle = ACCENT; ctx.font = '600 22px ' + FONT;
  ctx.fillText('ADMIT', 62, 190);
  ctx.fillStyle = '#fff'; ctx.font = '600 76px ' + FONT;
  ctx.fillText(T.visitors + (T.visitors === 1 ? ' Visitor' : ' Visitors'), 62, 262);

  // Details
  const colW = 410;
  label('Visitor name', 62, 340);  value(T.name, 62, 384, colW);
  label('Date', 520, 340);         value(T.date, 520, 384, 440);
  label('Place', 62, 450);         value(T.place, 62, 494, colW);
  label('Reference', 520, 450);    value(T.ref, 520, 494, 440);

  // Stub
  drawQR(1050, 56, 300);
  ctx.textAlign = 'center';
  ctx.fillStyle = ACCENT; ctx.font = '600 34px ' + FONT;
  ctx.fillText(T.ref, (SPLIT + W) / 2, 426);
  ctx.fillStyle = 'rgba(255,255,255,.6)'; ctx.font = '500 20px ' + FONT;
  ctx.fillText('Scan at the entrance', (SPLIT + W) / 2, 466);
  ctx.fillText('to verify this ticket', (SPLIT + W) / 2, 494);
}

// Wait for the web font so the saved image uses it.
const ready = (document.fonts && document.fonts.load)
  ? Promise.all([document.fonts.load('600 40px Poppins'), document.fonts.load('500 20px Poppins')]).catch(() => {})
  : Promise.resolve();
function render() {
  const img = new Image();
  img.onload = () => draw(img);
  img.onerror = () => draw(null);
  img.src = 'images/logo-dark.png';
}
ready.then(render);

function save(type, ext) {
  // JPEG has no transparency, so paint a white page behind the ticket first.
  const out = document.createElement('canvas');
  out.width = W; out.height = H;
  const o = out.getContext('2d');
  o.fillStyle = '#fff'; o.fillRect(0, 0, W, H);
  o.drawImage(canvas, 0, 0);
  const a = document.createElement('a');
  a.href = out.toDataURL(type, 0.95);
  a.download = T.ref + '.' + ext;
  document.body.appendChild(a); a.click(); a.remove();
}
document.getElementById('btn-png').addEventListener('click', () => save('image/png', 'png'));
document.getElementById('btn-jpg').addEventListener('click', () => save('image/jpeg', 'jpg'));
document.getElementById('btn-print').addEventListener('click', () => window.print());
</script>

</body>
</html>
