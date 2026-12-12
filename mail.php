<?php
declare(strict_types=1);

/**
 * Booking confirmation email, sent through an external SMTP service (PHPMailer).
 * InfinityFree blocks PHP mail(), so SMTP on port 587 is the only option there.
 * Returns 'sent', 'off' (no SMTP details in config.php) or 'failed'.
 * A failed email never breaks the booking itself.
 */

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/lib/PHPMailer/Exception.php';
require_once __DIR__ . '/lib/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/lib/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

function send_booking_email(array $b): string
{
    $c = app_config();
    if (empty($c['smtp_host']) || empty($c['smtp_user'])) {
        return 'off';
    }

    $ref     = booking_ref((int) $b['id']);
    $ticket  = site_url() . '/ticket.php?id=' . (int) $b['id'];
    $date    = date('l, j F Y', strtotime((string) $b['arrivals']));
    $name    = e((string) $b['name']);
    $place   = e((string) $b['location']);
    $count   = (int) $b['visitors'];
    $tickets = $count === 1 ? '1 ticket' : $count . ' tickets';

    $html = <<<HTML
<div style="font-family:Arial,Helvetica,sans-serif;max-width:560px;margin:auto;color:#111">
  <div style="border-top:6px solid #c5fe0a;background:#fff;border:1px solid #e5e5e5;border-radius:10px;padding:28px">
    <h2 style="margin:0 0 4px">Booking confirmed</h2>
    <p style="margin:0 0 18px;color:#555">The Dacca Automobile Museum</p>
    <p>Hi {$name}, your visit is booked. Keep this reference for the entrance:</p>
    <p style="font-size:26px;font-weight:bold;letter-spacing:1px;margin:10px 0 18px">{$ref}</p>
    <table style="width:100%;border-collapse:collapse;font-size:15px">
      <tr><td style="padding:6px 0;color:#777">Date</td><td style="padding:6px 0;text-align:right"><b>{$date}</b></td></tr>
      <tr><td style="padding:6px 0;color:#777">Place</td><td style="padding:6px 0;text-align:right"><b>{$place}</b></td></tr>
      <tr><td style="padding:6px 0;color:#777">Tickets</td><td style="padding:6px 0;text-align:right"><b>{$tickets}</b></td></tr>
    </table>
    <p style="margin:24px 0 8px"><a href="{$ticket}" style="background:#111;color:#fff;text-decoration:none;padding:12px 22px;border-radius:6px;display:inline-block">View ticket with QR code</a></p>
    <p style="font-size:13px;color:#777">Log in to your account to print the ticket or save it as an image.</p>
  </div>
</div>
HTML;

    $text = "Booking confirmed - The Dacca Automobile Museum\n\n"
          . "Reference: {$ref}\nDate: {$date}\nPlace: {$b['location']}\nTickets: {$tickets}\n\n"
          . "View your ticket (QR code, print, save as image): {$ticket}\n";

    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host     = (string) $c['smtp_host'];
        $mail->Port     = (int) ($c['smtp_port'] ?? 587);
        $mail->SMTPAuth = true;
        $mail->Username = (string) $c['smtp_user'];
        $mail->Password = (string) ($c['smtp_pass'] ?? '');
        if (($c['smtp_secure'] ?? 'tls') === 'none') {
            $mail->SMTPSecure  = '';
            $mail->SMTPAutoTLS = false;
            $mail->SMTPAuth    = false;
        } else {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        }
        $mail->Timeout = 12;
        $mail->CharSet = 'UTF-8';

        $from = (string) (($c['mail_from'] ?? '') !== '' ? $c['mail_from'] : $c['smtp_user']);
        $mail->setFrom($from, (string) ($c['mail_from_name'] ?? 'The Dacca Automobile Museum'));
        $mail->addAddress((string) $b['email'], (string) $b['name']);
        $mail->isHTML(true);
        $mail->Subject = "Booking confirmed: {$ref} | The Dacca Automobile Museum";
        $mail->Body    = $html;
        $mail->AltBody = $text;
        $mail->send();
        return 'sent';
    } catch (MailException $ex) {
        error_log('Booking email failed: ' . $ex->getMessage());
        return 'failed';
    } catch (Throwable $ex) {
        error_log('Booking email failed: ' . $ex->getMessage());
        return 'failed';
    }
}
