<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/site_settings.php';
app_security_headers();
start_app_session();
$categories = [];
$databaseReady = false;
$studentInterfaceEnabled = true;
$generalInformationCategoryId = 0;
$currentAnnouncement = null;
$hasCurrentAnnouncement = false;
try {
    $pdo = db();
    $studentInterfaceEnabled = student_interface_enabled($pdo);
    $currentAnnouncement = $pdo->query("SELECT id, updated_at FROM announcements
        WHERE status = 'published'
          AND (publish_at IS NULL OR publish_at <= NOW())
          AND (expiration_date IS NULL OR expiration_date >= NOW())
        ORDER BY COALESCE(publish_at, created_at) DESC, id DESC
        LIMIT 1")->fetch() ?: null;
    $hasCurrentAnnouncement = $currentAnnouncement !== null;
    $categories = $pdo->query('SELECT id, name FROM categories WHERE show_in_student_panel = 1 ORDER BY name')->fetchAll();
    foreach ($categories as $category) {
        if ($category['name'] === 'General Information') {
            $generalInformationCategoryId = (int) $category['id'];
            break;
        }
    }
    $databaseReady = true;
} catch (Throwable $error) {
    error_log('NEW COMSAI homepage database check failed: ' . $error->getMessage());
}
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= h(csrf_token()) ?>">
  <meta name="theme-color" content="#f7faf8">
  <title>COMSAI | CCS Student Information Assistant</title>
  <link rel="icon" type="image/png" href="assets/comsai-icon.png?v=20261028-1">
  <link rel="stylesheet" href="assets/css/style.css?v=20261207-5">
  <script src="assets/js/app.js?v=20261207-7" defer></script>
</head>
<body>
<header class="student-topbar"><button class="menu-toggle mobile-side-panel-toggle" id="mobile-side-panel-toggle" type="button" aria-label="Toggle topics" aria-expanded="false" aria-controls="student-side-panel">&#9776;</button></header>
<main class="app-shell">
  <aside class="side-panel" id="student-side-panel">
    <a class="brand" href="./" aria-label="COMSAI home"><img class="brand-mark" src="assets/comsai-icon.png" alt=""><span><strong>COMSAI</strong><small>CCS Student Information Assistant</small></span></a>
    <button class="new-chat-button" id="new-chat" type="button" <?= $studentInterfaceEnabled ? '' : 'disabled' ?>><span aria-hidden="true">&#43;</span> New chat</button>
    <div class="panel-heading"><div><span class="eyebrow">EXPLORE CCS</span><h2>Information topics</h2></div></div>
    <div class="topic-list">
      <?php foreach ($categories as $category): ?>
      <button type="button" class="topic-button" data-question="<?= h($category['name']) ?>" data-category-id="<?= (int) $category['id'] ?>" <?= $studentInterfaceEnabled ? '' : 'disabled' ?>><span class="topic-dot" aria-hidden="true"></span><?= h($category['name']) ?><span class="topic-arrow" aria-hidden="true">&#8250;</span></button>
      <?php endforeach; ?>
      <?php if ($categories === []): ?><p class="muted">Import the database schema to load categories.</p><?php endif; ?>
    </div>
    <details class="student-feedback-box">
      <summary>Send student feedback</summary>
      <form id="student-feedback-form">
        <label for="student-feedback">Your feedback</label>
        <textarea id="student-feedback" name="feedback" rows="4" maxlength="3000" placeholder="Tell us how COMSAI can improve." required></textarea>
        <small id="student-feedback-count">0 / 3,000 characters</small>
        <small>Please do not include personal or sensitive information. Feedback is submitted anonymously.</small>
        <button class="button button-primary" type="submit" disabled>Submit feedback</button>
        <p id="student-feedback-status" role="status" aria-live="polite"></p>
      </form>
    </details>
    <p id="student-feedback-thank-you" class="student-feedback-thank-you" role="status" aria-live="polite" hidden></p>
  </aside>
  <section class="chat-panel" aria-label="COMSAI chat">
    <div class="chat-heading"><div><span class="eyebrow">YOUR CCS GUIDE</span><h1>Ask COMSAI</h1></div><div class="chat-heading-badges"><span class="ai-pill"><span aria-hidden="true">&#10038;</span> Verified sources</span><span class="service <?= $databaseReady && $studentInterfaceEnabled ? 'is-online' : 'is-offline' ?>"><i></i><?= !$databaseReady ? 'Setup required' : ($studentInterfaceEnabled ? 'Service available' : 'Under maintenance') ?></span></div></div>
    <div class="conversation" id="conversation" aria-live="polite" aria-relevant="additions text">
      <?php if (!$studentInterfaceEnabled): ?><div class="maintenance-notice" role="status"><strong>COMSAI is under maintenance.</strong> Student chat is temporarily unavailable. Please check back later.</div><?php else: ?>
      <section class="welcome" id="welcome">
        <h2>Hello! Welcome to COMSAI.</h2>
        <p>I'm your CCS Student Information Assistant. Ask about CCS faculty, Council officers, student concerns, published announcements, class schedules, and academic procedures.</p>
        <p class="welcome-notice">CCS-specific answers use approved information. You can also ask general questions or just say hello.</p>
        <div class="suggestions" aria-label="Suggested questions">
          <button type="button" data-question="Who are the CCS faculty members and Council officers?">Faculty and Council officers <span>&#8599;</span></button>
          <button type="button" data-question="Who can help with department-fee payments, department-shirt concerns, and grade questions?">Student support and contacts <span>&#8599;</span></button>
          <button type="button" data-question="What is the latest published CCS announcement?" <?php if ($currentAnnouncement !== null): ?>data-latest-announcement="<?= h((string) $currentAnnouncement['id'] . ':' . (string) $currentAnnouncement['updated_at']) ?>"<?php endif; ?> aria-label="Latest CCS announcement<?= $hasCurrentAnnouncement ? '. A published announcement is available.' : '' ?>"><span>Latest CCS announcement<?php if ($hasCurrentAnnouncement): ?><span class="announcement-notification-dot" aria-hidden="true"></span><?php endif; ?></span><span aria-hidden="true">&#8599;</span></button>
          <button type="button" data-question="What is COMSAI? And what information can I ask COMSAI about?" data-category-id="<?= $generalInformationCategoryId ?>">COMSAI General Information <span>&#8599;</span></button>
        </div>
      </section>
      <?php endif; ?>
    </div>
    <form class="composer" id="chat-form">
      <label class="sr-only" for="question">Ask a CCS question</label>
      <textarea id="question" name="question" rows="1" maxlength="1000" placeholder="Ask a question about CCS..." required <?= $studentInterfaceEnabled ? '' : 'disabled' ?>></textarea>
      <div class="composer-bottom"><span><kbd>Enter</kbd> to send <span class="composer-separator">&#183;</span> <kbd>Shift</kbd>+<kbd>Enter</kbd> for a new line</span><span class="composer-controls"><span class="char-count" id="char-count">0 / 1000</span><button class="button button-primary" id="send-button" type="submit" <?= $studentInterfaceEnabled ? '' : 'disabled' ?>><span>Send</span><span aria-hidden="true">&#8593;</span></button></span></div>
    </form>
    <p class="chat-footnote">General replies may be AI-generated and are not official CCS information. Check the references or official CCS channels for CCS-specific details.</p>
  </section>
</main>
</body>
</html>
