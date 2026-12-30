<?php
// ---------- SESSION ----------
// Lifetime 0 makes the session cookie disappear when the browser is closed,
// so the visit counter starts again at 1 the next time it is opened.
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

require __DIR__ . '/db.php';

// Escapes a value before it is printed, so typed HTML shows up as plain text.
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Reads a text value from $_POST, $_GET or $_COOKIE. Anything else becomes ''.
function text(array $source, string $key): string
{
    return isset($source[$key]) && is_string($source[$key]) ? trim($source[$key]) : '';
}

$errors   = [];
$author   = text($_COOKIE, 'author_name');   // pre-fill the name from the cookie
$body     = '';
$remember = $author !== '';

// ---------- POST: save a message ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $author   = text($_POST, 'author');
    $body     = text($_POST, 'body');
    $remember = isset($_POST['remember']);

    if ($author === '' || mb_strlen($author) > 50) {
        $errors[] = 'Enter a name of up to 50 characters.';
    }
    if ($body === '' || mb_strlen($body) > 500) {
        $errors[] = 'Enter a message of up to 500 characters.';
    }

    if (!$errors) {
        // Prepared statement: the values are sent separately from the SQL.
        $stmt = $pdo->prepare('INSERT INTO messages (author, body) VALUES (:author, :body)');
        $stmt->execute(['author' => $author, 'body' => $body]);

        // Ticked: keep the name for 30 days. Not ticked: remove any saved name.
        setcookie('author_name', $remember ? $author : '', [
            'expires'  => $remember ? time() + 60 * 60 * 24 * 30 : time() - 3600,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        // Redirect, so refreshing the page does not post the message again.
        header('Location: index.php');
        exit;
    }
} else {
    // Every time the page is opened counts as one visit.
    $_SESSION['visits'] = ($_SESSION['visits'] ?? 0) + 1;
}
$visits = $_SESSION['visits'] ?? 1;

// ---------- GET: search and display, newest first ----------
$search = text($_GET, 'search');

if ($search !== '') {
    // Treat %, _ and \ as ordinary characters. ILIKE ignores upper/lower case.
    $pattern = '%' . addcslashes($search, '%_\\') . '%';
    $stmt = $pdo->prepare(
        'SELECT id, author, body, created_at FROM messages
         WHERE body ILIKE :pattern
         ORDER BY created_at DESC, id DESC'
    );
    $stmt->execute(['pattern' => $pattern]);
} else {
    $stmt = $pdo->prepare(
        'SELECT id, author, body, created_at FROM messages
         ORDER BY created_at DESC, id DESC'
    );
    $stmt->execute();
}
$messages = $stmt->fetchAll();

// Shows a database timestamp in Philippine time.
function when(string $timestamp): string
{
    return (new DateTime($timestamp))
        ->setTimezone(new DateTimeZone('Asia/Manila'))
        ->format('M j, Y g:i:s A');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Class Wall</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #14181f; color: #e6e9ef; font: 16px/1.5 "Segoe UI", system-ui, sans-serif; }
        main { max-width: 680px; margin: 0 auto; padding: 28px 20px 60px; }
        header { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: baseline; gap: 4px 16px; }
        h1 { margin: 0; font-size: 28px; }
        h2 { margin: 28px 0 10px; font-size: 18px; }
        .visits { margin: 0; color: #f2c14e; }
        form.post { margin-top: 18px; padding: 18px; background: #1d232d; border: 1px solid #323b49; border-radius: 8px; }
        label { display: block; margin-bottom: 4px; font-weight: 600; }
        input[type=text], input[type=search], textarea { width: 100%; padding: 9px 11px; margin-bottom: 12px; color: inherit; background: #14181f; border: 1px solid #465163; border-radius: 6px; font: inherit; }
        textarea { min-height: 76px; resize: vertical; }
        input:focus-visible, textarea:focus-visible, button:focus-visible, a:focus-visible { outline: 2px solid #f2c14e; outline-offset: 1px; }
        .row { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
        .check { display: flex; align-items: center; gap: 8px; margin: 0; font-weight: 400; }
        button { padding: 9px 18px; color: #14181f; background: #f2c14e; border: 0; border-radius: 6px; font: inherit; font-weight: 600; cursor: pointer; }
        form.search { display: flex; gap: 8px; margin-top: 22px; }
        form.search input { margin: 0; }
        .errors { margin: 18px 0 0; padding: 10px 14px 10px 32px; background: #45232a; border-radius: 6px; }
        .messages { list-style: none; margin: 0; padding: 0; }
        .messages li { padding: 13px 0; border-top: 1px solid #323b49; }
        .messages p { margin: 2px 0 0; white-space: pre-wrap; overflow-wrap: anywhere; }
        time { margin-left: 8px; color: #a3adbd; font-size: 14px; }
        a { color: #f2c14e; }
    </style>
</head>
<body>
<main>
    <header>
        <h1>Class Wall</h1>
        <p class="visits">You've visited <?= e($visits) ?> <?= e($visits === 1 ? 'time' : 'times') ?></p>
    </header>

    <?php if ($errors): ?>
        <ul class="errors">
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form class="post" method="POST" action="index.php">
        <label for="author">Name</label>
        <input type="text" id="author" name="author" maxlength="50" required value="<?= e($author) ?>">

        <label for="body">Message</label>
        <textarea id="body" name="body" maxlength="500" required><?= e($body) ?></textarea>

        <div class="row">
            <label class="check">
                <input type="checkbox" name="remember" value="1" <?= e($remember ? 'checked' : '') ?>>
                Remember my name
            </label>
            <button type="submit">Post message</button>
        </div>
    </form>

    <form class="search" method="GET" action="index.php">
        <input type="search" name="search" aria-label="Search messages" placeholder="Search messages" value="<?= e($search) ?>">
        <button type="submit">Search</button>
    </form>

    <?php if ($search !== ''): ?>
        <h2><?= e(count($messages)) ?> found for "<?= e($search) ?>"</h2>
        <p><a href="index.php">Show all messages</a></p>
    <?php else: ?>
        <h2>Messages (<?= e(count($messages)) ?>)</h2>
    <?php endif; ?>

    <?php if (!$messages): ?>
        <p>No messages to show.</p>
    <?php endif; ?>

    <ul class="messages">
        <?php foreach ($messages as $message): ?>
            <li>
                <strong><?= e($message['author']) ?></strong>
                <time datetime="<?= e($message['created_at']) ?>"><?= e(when($message['created_at'])) ?></time>
                <p><?= e($message['body']) ?></p>
            </li>
        <?php endforeach; ?>
    </ul>
</main>
</body>
</html>
