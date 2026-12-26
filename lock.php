<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Africa/Nairobi');

require_once __DIR__ . '/db.php';

$newsletterMessage = '';
$newsletterError  = '';

if (!isset($_SESSION['site_unlocked'])) {
    $_SESSION['site_unlocked'] = false;
}

$redirectPath = $_GET['redirect'] ?? 'index.php';
if (!is_string($redirectPath) || strpos($redirectPath, 'http://') === 0 || strpos($redirectPath, 'https://') === 0) {
    $redirectPath = 'index.php';
}

// ── Read lock state from DB ──────────────────────────────────────────
$stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
$settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$siteLocked = (isset($settings['site_locked']) && $settings['site_locked'] == '1');
$unlockAt   = $settings['unlock_at'] ?? '';

// If site is unlocked in DB, grant access immediately
if (!$siteLocked) {
    $_SESSION['site_unlocked'] = true;
    header('Location: ' . $redirectPath);
    exit;
}

// Auto-check on load if scheduled unlock time has passed
if (!empty($unlockAt) && time() >= strtotime($unlockAt)) {
    $pdo->prepare("UPDATE site_settings SET setting_value = '0' WHERE setting_key = 'site_locked'")->execute();
    $pdo->prepare("UPDATE site_settings SET setting_value = '' WHERE setting_key = 'unlock_at'")->execute();
    $_SESSION['site_unlocked'] = true;
    header('Location: ' . $redirectPath);
    exit;
}

// ────────────────────────────────────────────────────────────────────

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formType = $_POST['form_type'] ?? '';

    if ($formType === 'newsletter') {
        $newsletterEmail = trim($_POST['newsletter_email'] ?? '');
        if ($newsletterEmail === '') {
            $newsletterError = 'Enter an email address to subscribe.';
        } elseif (!filter_var($newsletterEmail, FILTER_VALIDATE_EMAIL)) {
            $newsletterError = 'Please enter a valid email address.';
        } else {
            try {
                $ins = $pdo->prepare("INSERT IGNORE INTO mailing_list (email, source) VALUES (?, 'lockscreen')");
                $ins->execute([$newsletterEmail]);
                $newsletterMessage = 'Thanks! You\'ll be the first to know when we drop.';
            } catch (PDOException $e) {
                $newsletterError = 'Something went wrong. Please try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Royals | Site Locked</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --text: #171717;
            --muted: #737373;
            --accent: #171717;
            --danger: #ff5757;
            --success: #21834a;
            --border: #dedede;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            min-height: 100vh;
            background: #ffffff;
            color: var(--text);
            font-family: 'Segoe UI', Arial, sans-serif;
            display: flex;
            justify-content: center;
            padding: 36px 20px;
        }

        .lock-wrap {
            width: 100%;
            max-width: 720px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }

        .lock-section-top {
            margin-bottom: 22px;
        }

        .logo-box img {
            display: block;
            width: 220px;
            max-width: 100%;
            height: auto;
            object-fit: contain;
        }

        .launch-video {
            display: block;
            width: 100%;
            aspect-ratio: 16 / 9;
            object-fit: cover;
            background: #f2f2f2;
            margin-bottom: 22px;
        }

        .launch-date {
            color: var(--muted);
            font-size: 0.95rem;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .launch-date:empty {
            display: none;
        }

        .countdown {
            display: inline-flex;
            justify-content: center;
            min-width: 170px;
            padding: 9px 18px;
            border: 1px solid var(--border);
            border-radius: 999px;
            color: var(--text);
            font-size: 0.95rem;
            font-variant-numeric: tabular-nums;
            font-weight: 700;
            letter-spacing: 0.04em;
        }

        .newsletter {
            width: min(100%, 420px);
            margin-top: 28px;
        }

        .newsletter h1 {
            font-size: clamp(1.4rem, 4vw, 1.8rem);
            margin-bottom: 18px;
        }

        .newsletter form {
            display: grid;
            gap: 10px;
        }

        .newsletter input[type='email'] {
            width: 100%;
            min-height: 48px;
            padding: 12px 14px;
            border: 1px solid var(--border);
            border-radius: 4px;
            background: #ffffff;
            color: var(--text);
            font: inherit;
            outline: none;
        }

        .newsletter input[type='email']:focus {
            border-color: var(--text);
        }

        .newsletter button {
            min-height: 48px;
            border: 1px solid #1877f2;
            border-radius: 4px;
            background: #1877f2;
            color: #ffffff;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
        }

        .newsletter button:hover {
            background: #0f66d0;
            border-color: #0f66d0;
        }

        .message {
            margin-top: 2px;
            font-size: 0.9rem;
        }

        .error {
            color: var(--danger);
        }

        .success {
            color: var(--success);
        }

        .social-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            margin-top: 36px;
            border-radius: 10px;
            background: linear-gradient(45deg, #feda75, #fa7e1e, #d62976, #962fbf, #4f5bd5);
            color: #ffffff;
            font-size: 1.3rem;
            text-decoration: none;
            transition: filter 160ms ease, transform 160ms ease;
        }

        .social-link:hover {
            filter: brightness(0.92);
            transform: translateY(-2px);
        }

        @media (max-width: 480px) {
            body {
                min-height: 100vh;
                min-height: 100svh;
                padding: 24px 16px;
            }

            .lock-wrap {
                min-height: calc(100vh - 48px);
                min-height: calc(100svh - 48px);
                justify-content: space-between;
            }

            .lock-section-top,
            .launch-video,
            .newsletter,
            .social-link {
                margin-top: 0;
                margin-bottom: 0;
            }

            .logo-box img {
                width: 180px;
            }
        }
    </style>
</head>
<body>
    <div class="lock-wrap">
        <div class="lock-section-top">
            <div class="logo-box">
                <img src="/uploads/locked-logo-trimmed.jpg" alt="Royals">
            </div>
        </div>

        <video class="launch-video" autoplay muted loop playsinline aria-label="Royals launch preview">
            <source src="/uploads/locked-anime-web.mp4" type="video/mp4">
        </video>

        <p class="launch-date"><?php if (!empty($unlockAt)) echo htmlspecialchars(date('l, F j, Y | g:i A T', strtotime($unlockAt)), ENT_QUOTES, 'UTF-8'); ?></p>
        <div class="countdown" id="countdown" aria-live="off">Loading countdown...</div>

        <section class="newsletter" aria-labelledby="waitlist-title">
            <h1 id="waitlist-title">Join the waitlist</h1>
            <form method="POST" action="lock.php?redirect=<?php echo urlencode($redirectPath); ?>">
                <input type="hidden" name="form_type" value="newsletter">
                <input id="newsletter_email" name="newsletter_email" type="email" placeholder="Email address" aria-label="Email address">
                <button type="submit">Join waitlist</button>
                <?php if ($newsletterError !== ''): ?>
                    <p class="message error"><?php echo htmlspecialchars($newsletterError); ?></p>
                <?php endif; ?>
                <?php if ($newsletterMessage !== ''): ?>
                    <p class="message success"><?php echo htmlspecialchars($newsletterMessage); ?></p>
                <?php endif; ?>
            </form>
        </section>

        <a class="social-link" href="https://www.instagram.com/Royals.ke/" aria-label="Instagram">
            <i class="fab fa-instagram" aria-hidden="true"></i>
        </a>

    <script>
        (function () {
            const countdownEl = document.getElementById('countdown');
            const targetTime  = <?= !empty($unlockAt) ? strtotime($unlockAt) * 1000 : 0 ?>;

            if (targetTime === 0) {
                countdownEl.textContent = 'Opening Soon';
                return;
            }

            function updateCountdown() {
                const now = Date.now();
                const diff = targetTime - now;

                if (diff <= 0) {
                    countdownEl.textContent = 'Launching now...';
                    // Reload to unlock page automatically
                    setTimeout(() => { window.location.reload(); }, 1500);
                    return;
                }

                const totalSeconds = Math.floor(diff / 1000);
                const days = Math.floor(totalSeconds / 86400);
                const hours = Math.floor((totalSeconds % 86400) / 3600);
                const minutes = Math.floor((totalSeconds % 3600) / 60);
                const seconds = totalSeconds % 60;

                countdownEl.textContent =
                    days + 'd ' +
                    String(hours).padStart(2, '0') + 'h ' +
                    String(minutes).padStart(2, '0') + 'm ' +
                    String(seconds).padStart(2, '0') + 's ';
            }

            updateCountdown();
            setInterval(updateCountdown, 1000);
        })();
    </script>
</body>
</html>

