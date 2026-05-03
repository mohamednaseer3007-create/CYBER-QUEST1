<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

include 'config/db.php';

$user_id = $_SESSION['user_id'];

// Fetch user info
$user = $conn->query("SELECT username, email, xp, certificate_unlocked, created_at
                      FROM users WHERE id=$user_id")->fetch_assoc();

// Safety check — did they complete all 5 levels with score >= 3?
$done = $conn->query("SELECT COUNT(*) as c FROM user_progress
                      WHERE user_id=$user_id AND score >= 3")->fetch_assoc();

if ($done['c'] < 5 && !$user['certificate_unlocked']) {
    // Not eligible yet — show friendly progress page
    $earned = $done['c'];
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
    <meta charset="UTF-8">
    <title>Certificate – CyberQuest</title>
    <style>
      body { font-family: 'Segoe UI', sans-serif; background: #0f172a; color: #e2e8f0;
             display: flex; align-items: center; justify-content: center; min-height: 100vh; }
      .box { background: #1e293b; border-radius: 16px; padding: 40px; text-align: center;
             max-width: 480px; border: 2px solid #334155; }
      h2 { color: #f59e0b; margin-bottom: 16px; }
      p  { color: #94a3b8; line-height: 1.7; }
      .progress { font-size: 2rem; font-weight: bold; color: #38bdf8; margin: 16px 0; }
      a { display: inline-block; margin-top: 24px; padding: 12px 28px; background: #38bdf8;
          color: #0f172a; border-radius: 10px; text-decoration: none; font-weight: bold; }
    </style>
    </head>
    <body>
    <div class="box">
      <h2>🔒 Certificate Locked</h2>
      <p>Complete all 5 levels with at least 3/5 correct to unlock your certificate.</p>
      <div class="progress"><?= $earned ?> / 5 levels done</div>
      <p>Keep going — you're almost there!</p>
      <a href="quiz.php?level=<?= $earned + 1 ?>">Continue to Level <?= $earned + 1 ?> →</a>
      <br>
      <a href="dashboard.php" style="background:#334155;color:#e2e8f0;margin-top:10px;">← Dashboard</a>
    </div>
    </body>
    </html>
    <?php
    exit();
}

// ─── CERTIFICATE PAGE ──────────────────────────────────────────────────────────
$date = date("F j, Y");
$username = htmlspecialchars($user['username']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Your Certificate – CyberQuest</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: 'Segoe UI', sans-serif; background: #0f172a; color: #1e293b;
         display: flex; flex-direction: column; align-items: center; min-height: 100vh; padding: 30px 20px; }

  .top-bar { width: 100%; max-width: 900px; display: flex; justify-content: space-between;
             align-items: center; margin-bottom: 24px; }
  .top-bar a { color: #94a3b8; text-decoration: none; font-size: 0.9rem; }
  .print-btn { padding: 10px 24px; background: #38bdf8; color: #0f172a; border: none;
               border-radius: 8px; font-weight: bold; cursor: pointer; font-size: 0.95rem; }

  /* ── THE CERTIFICATE ── */
  .cert-wrapper { width: 100%; max-width: 900px; }

  .certificate {
    background: #fffdf5;
    border: 12px solid #1e3a5f;
    border-radius: 6px;
    padding: 60px 70px;
    text-align: center;
    position: relative;
    box-shadow: 0 20px 60px rgba(0,0,0,0.5);
  }
  .cert-corner {
    position: absolute; width: 80px; height: 80px;
    border-color: #c9a84c; border-style: solid;
  }
  .cert-corner.tl { top: 14px; left: 14px; border-width: 4px 0 0 4px; }
  .cert-corner.tr { top: 14px; right: 14px; border-width: 4px 4px 0 0; }
  .cert-corner.bl { bottom: 14px; left: 14px; border-width: 0 0 4px 4px; }
  .cert-corner.br { bottom: 14px; right: 14px; border-width: 0 4px 4px 0; }

  .cert-logo    { font-size: 2.8rem; margin-bottom: 4px; }
  .cert-org     { font-size: 1rem; color: #64748b; letter-spacing: 3px; text-transform: uppercase; margin-bottom: 30px; }
  .cert-head    { font-size: 0.85rem; letter-spacing: 4px; color: #94a3b8; text-transform: uppercase; margin-bottom: 8px; }
  .cert-of      { font-size: 2rem; font-weight: bold; color: #1e3a5f; margin-bottom: 30px; font-style: italic; }
  .cert-present { font-size: 0.95rem; color: #64748b; margin-bottom: 14px; }
  .cert-name    { font-size: 3rem; font-weight: bold; color: #c9a84c;
                  border-bottom: 3px solid #c9a84c; display: inline-block; padding-bottom: 6px;
                  margin-bottom: 30px; font-family: Georgia, serif; }
  .cert-body    { font-size: 1rem; color: #475569; line-height: 1.8; max-width: 580px; margin: 0 auto 30px; }
  .cert-divider { width: 60%; height: 1px; background: #c9a84c; margin: 24px auto; opacity: 0.4; }
  .cert-date    { font-size: 0.9rem; color: #64748b; margin-bottom: 40px; }

  .cert-badges  { display: flex; justify-content: center; gap: 20px; flex-wrap: wrap; margin-bottom: 36px; }
  .badge { background: #1e3a5f; color: #c9a84c; padding: 8px 18px; border-radius: 20px;
           font-size: 0.8rem; font-weight: bold; letter-spacing: 1px; }

  .cert-sig-row { display: flex; justify-content: space-around; align-items: flex-end; margin-top: 20px; }
  .sig-block    { text-align: center; }
  .sig-line     { width: 160px; height: 1px; background: #334155; margin-bottom: 6px; }
  .sig-name     { font-size: 0.85rem; color: #475569; font-weight: bold; }
  .sig-role     { font-size: 0.75rem; color: #94a3b8; }
  .cert-seal    { font-size: 3.5rem; }

  .cert-id { position: absolute; bottom: 18px; right: 24px; font-size: 0.7rem; color: #c0c0c0; font-family: monospace; }

  @media print {
    body { background: white; padding: 0; }
    .top-bar { display: none; }
    .certificate { box-shadow: none; border-color: #1e3a5f; }
  }
</style>
</head>
<body>

<div class="top-bar">
  <a href="dashboard.php">← Back to Dashboard</a>
  <button class="print-btn" onclick="window.print()">🖨️ Print / Save as PDF</button>
</div>

<div class="cert-wrapper">
  <div class="certificate">
    <!-- Decorative corners -->
    <div class="cert-corner tl"></div>
    <div class="cert-corner tr"></div>
    <div class="cert-corner bl"></div>
    <div class="cert-corner br"></div>

    <div class="cert-logo">🛡️</div>
    <div class="cert-org">CyberQuest Academy</div>

    <div class="cert-head">This is to certify that</div>
    <div class="cert-present">&nbsp;</div>
    <div class="cert-name"><?= $username ?></div>

    <div class="cert-of">Certificate of Achievement</div>

    <div class="cert-body">
      has successfully completed the <strong>CyberQuest Cybersecurity Training Program</strong>,
      demonstrating proficiency across all five levels — from Beginner to Expert —
      covering password security, phishing awareness, network safety, ethical hacking concepts,
      and advanced threat analysis.
    </div>

    <div class="cert-badges">
      <span class="badge">🟢 Level 1 – Beginner</span>
      <span class="badge">🔵 Level 2 – Basic</span>
      <span class="badge">🟡 Level 3 – Intermediate</span>
      <span class="badge">🟠 Level 4 – Advanced</span>
      <span class="badge">🔴 Level 5 – Expert</span>
    </div>

    <div class="cert-divider"></div>
    <div class="cert-date">Awarded on <?= $date ?></div>

    <div class="cert-sig-row">
      <div class="sig-block">
        <div class="sig-line"></div>
        <div class="sig-name">CyberQuest Director</div>
        <div class="sig-role">Program Director</div>
      </div>
      <div class="sig-block">
        <div class="cert-seal">🏅</div>
      </div>
      <div class="sig-block">
        <div class="sig-line"></div>
        <div class="sig-name"><?= $username ?></div>
        <div class="sig-role">Recipient</div>
      </div>
    </div>

    <div class="cert-id">ID: CQ-<?= strtoupper(substr(md5($user_id . $username), 0, 10)) ?></div>
  </div>
</div>

</body>
</html>