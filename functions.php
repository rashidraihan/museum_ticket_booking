<?php
declare(strict_types=1);

/**
 * Shared helpers: session, escaping, login guard, CSRF token, config,
 * password rules, ticket references/tokens and the shared page header.
 * No database access here, so static pages can include it cheaply.
 */

date_default_timezone_set('Asia/Dhaka');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

/** Escape text for safe output in HTML. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Character count that works even if the mbstring extension is not enabled. */
function text_length(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

/** Load config.php once (database details, optional SMTP details). */
function app_config(): array
{
    static $config = null;
    if ($config === null) {
        $file = __DIR__ . '/config.php';
        if (!is_file($file)) {
            http_response_code(500);
            exit('Configuration missing: copy config.sample.php to config.php and enter your details.');
        }
        $config = require $file;
    }
    return $config;
}

/** Redirect to the login page unless a user is logged in. */
function require_login(): void
{
    if (empty($_SESSION['usermail'])) {
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $page = basename($_SERVER['SCRIPT_NAME']);
            if (in_array($page, ['book.php', 'account.php'], true)) {
                $_SESSION['after_login'] = $page;
            }
        }
        header('Location: login_form.php');
        exit;
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_valid(?string $token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $token);
}

/**
 * Password rules for new accounts. Returns a list of problems (empty = OK).
 * At least 8 characters, one uppercase letter, one number.
 */
function password_problems(string $pass): array
{
    $problems = [];
    if (strlen($pass) < 8) {
        $problems[] = 'at least 8 characters';
    }
    if (strlen($pass) > 72) {
        $problems[] = 'no more than 72 characters';
    }
    if (!preg_match('/[A-Z]/', $pass)) {
        $problems[] = 'one uppercase letter';
    }
    if (!preg_match('/[0-9]/', $pass)) {
        $problems[] = 'one number';
    }
    return $problems;
}

/** Human-friendly booking reference, e.g. MUS-000042. */
function booking_ref(int $id): string
{
    return 'MUS-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
}

/** Secret used to sign ticket QR codes. Optional 'secret' in config.php, else derived. */
function ticket_secret(): string
{
    $c = app_config();
    return (string) ($c['secret'] ?? hash('sha256', ($c['pass'] ?? '') . '|' . ($c['name'] ?? '') . '|museum'));
}

/** Signature that proves a ticket QR was issued by this site. */
function ticket_token(int $id, string $email): string
{
    return substr(hash_hmac('sha256', $id . '|' . strtolower($email), ticket_secret()), 0, 16);
}

/** Absolute URL of this site's folder, without a trailing slash. */
function site_url(): string
{
    $https  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir    = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return ($https ? 'https' : 'http') . '://' . $host . $dir;
}

/** Print the white site header used on booking, account and ticket pages. */
function site_header(): void
{
    $loggedIn = !empty($_SESSION['usermail']);
    ?>
<section class="header">
   <a href="home.php"><img src="images/logo-light.png" alt="The Dacca Automobile Museum" class="brand"></a>
   <nav class="navbar">
      <a href="book.php">Book Museum</a>
      <?php if ($loggedIn): ?><a href="account.php">My Account</a><?php endif; ?>
   </nav>
</section>
<?php
}
