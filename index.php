<?php
/**
 * Game Registration Form - single file (PHP + HTML + CSS + JS)
 * Works with XAMPP (Apache + MySQL/MariaDB). No MongoDB needed.
 */
session_start();

// ---------- Database settings (XAMPP defaults) ----------
const DB_HOST = 'localhost';
const DB_NAME = 'game_registration';
const DB_USER = 'root';
const DB_PASS = '';   // XAMPP default is empty

$games     = ['Valorant', 'CS2', 'PUBG / BGMI', 'Free Fire', 'Fortnite', 'Call of Duty', 'FIFA / EA FC', 'Dota 2', 'League of Legends', 'Minecraft'];
$platforms = ['PC', 'PlayStation', 'Xbox', 'Mobile', 'Nintendo Switch'];
$levels    = ['Beginner', 'Intermediate', 'Advanced', 'Pro'];

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function db() {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
    }
    return $pdo;
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$errors = [];
$old    = [];
$flash  = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = [
        'full_name' => trim($_POST['full_name'] ?? ''),
        'gamer_tag' => trim($_POST['gamer_tag'] ?? ''),
        'email'     => trim($_POST['email'] ?? ''),
        'phone'     => trim($_POST['phone'] ?? ''),
        'dob'       => trim($_POST['dob'] ?? ''),
        'country'   => trim($_POST['country'] ?? ''),
        'game'      => trim($_POST['game'] ?? ''),
        'platform'  => trim($_POST['platform'] ?? ''),
        'skill'     => trim($_POST['skill'] ?? ''),
        'team_name' => trim($_POST['team_name'] ?? ''),
        'message'   => trim($_POST['message'] ?? ''),
        'agree'     => isset($_POST['agree']),
    ];

    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $errors['form'] = 'Session expired. Please reload the page and try again.';
    }
    if (strlen($old['full_name']) < 3 || strlen($old['full_name']) > 100) {
        $errors['full_name'] = 'Enter your full name (3-100 characters).';
    }
    if (!preg_match('/^[A-Za-z0-9_\-]{3,20}$/', $old['gamer_tag'])) {
        $errors['gamer_tag'] = 'Gamer tag: 3-20 letters, numbers, _ or -.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if ($old['phone'] !== '' && !preg_match('/^\+?[0-9 ]{7,15}$/', $old['phone'])) {
        $errors['phone'] = 'Enter a valid phone number (7-15 digits).';
    }
    $dobOk = false;
    if ($old['dob'] !== '') {
        $d = DateTime::createFromFormat('Y-m-d', $old['dob']);
        if ($d && $d->format('Y-m-d') === $old['dob']) {
            $age = $d->diff(new DateTime('today'))->y;
            if ($age >= 13 && $age <= 100) { $dobOk = true; }
            else { $errors['dob'] = 'You must be at least 13 years old to register.'; }
        }
    }
    if (!$dobOk && !isset($errors['dob'])) { $errors['dob'] = 'Select a valid date of birth.'; }
    if ($old['country'] === '' || strlen($old['country']) > 60) {
        $errors['country'] = 'Enter your country.';
    }
    if (!in_array($old['game'], $games, true))         { $errors['game'] = 'Choose a game.'; }
    if (!in_array($old['platform'], $platforms, true)) { $errors['platform'] = 'Choose a platform.'; }
    if (!in_array($old['skill'], $levels, true))       { $errors['skill'] = 'Choose your skill level.'; }
    if (strlen($old['team_name']) > 50)                { $errors['team_name'] = 'Team name is too long (max 50).'; }
    if (strlen($old['message']) > 500)                 { $errors['message'] = 'Message is too long (max 500).'; }
    if (!$old['agree'])                                { $errors['agree'] = 'You must accept the rules to register.'; }

    if (!$errors) {
        try {
            $pdo  = db();
            $chk  = $pdo->prepare('SELECT COUNT(*) FROM registrations WHERE email = ? OR gamer_tag = ?');
            $chk->execute([$old['email'], $old['gamer_tag']]);
            if ($chk->fetchColumn() > 0) {
                $errors['form'] = 'This email or gamer tag is already registered.';
            } else {
                $ins = $pdo->prepare(
                    'INSERT INTO registrations
                     (full_name, gamer_tag, email, phone, dob, country, game, platform, skill_level, team_name, message)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?)'
                );
                $ins->execute([
                    $old['full_name'], $old['gamer_tag'], $old['email'],
                    $old['phone'] ?: null, $old['dob'], $old['country'], $old['game'],
                    $old['platform'], $old['skill'], $old['team_name'] ?: null, $old['message'] ?: null,
                ]);
                $_SESSION['flash'] = ['type' => 'success', 'text' => 'Registration successful! Welcome, ' . $old['gamer_tag'] . '. Get ready to play!'];
                $_SESSION['csrf']  = bin2hex(random_bytes(32));
                header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
                exit;
            }
        } catch (PDOException $ex) {
            $errors['form'] = 'Database error. Make sure MySQL is running in XAMPP and database.sql is imported.';
            // For debugging, uncomment: $errors['form'] .= ' ' . $ex->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Game Registration</title>
<style>
  :root{
    --bg:#0b0d17; --card:#141829; --card2:#1b2038; --text:#e8eaf6; --muted:#8b92b8;
    --accent:#7c5cff; --accent2:#00e5c3; --danger:#ff5370; --ok:#2ee59d; --border:#262c4a;
  }
  *{box-sizing:border-box;margin:0;padding:0}
  body{
    font-family:'Segoe UI',system-ui,Arial,sans-serif; color:var(--text);
    background:
      radial-gradient(circle at 15% 10%,rgba(124,92,255,.25),transparent 40%),
      radial-gradient(circle at 85% 90%,rgba(0,229,195,.18),transparent 40%),
      var(--bg);
    min-height:100vh; padding:32px 16px;
  }
  .wrap{max-width:820px;margin:0 auto}
  header{text-align:center;margin-bottom:26px}
  header h1{
    font-size:2.3rem;letter-spacing:2px;text-transform:uppercase;
    background:linear-gradient(90deg,var(--accent),var(--accent2));
    -webkit-background-clip:text;background-clip:text;color:transparent;
  }
  header p{color:var(--muted);margin-top:8px}
  .card{
    background:linear-gradient(180deg,var(--card),var(--card2));
    border:1px solid var(--border);border-radius:16px;padding:30px;
    box-shadow:0 20px 50px rgba(0,0,0,.45);
  }
  .grid{display:grid;grid-template-columns:1fr 1fr;gap:18px}
  .full{grid-column:1/-1}
  label{display:block;font-size:.85rem;color:var(--muted);margin-bottom:6px;font-weight:600}
  label .req{color:var(--danger)}
  input[type=text],input[type=email],input[type=tel],input[type=date],select,textarea{
    width:100%;padding:12px 14px;background:#0f1324;color:var(--text);
    border:1px solid var(--border);border-radius:10px;font-size:.95rem;outline:none;
    transition:border-color .2s,box-shadow .2s;font-family:inherit;
  }
  input:focus,select:focus,textarea:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(124,92,255,.25)}
  textarea{resize:vertical;min-height:90px}
  select option{background:#0f1324}
  .field.invalid input,.field.invalid select,.field.invalid textarea{border-color:var(--danger)}
  .err{color:var(--danger);font-size:.78rem;margin-top:5px;min-height:1em}
  .radios{display:flex;flex-wrap:wrap;gap:10px}
  .radios label{
    margin:0;padding:10px 16px;border:1px solid var(--border);border-radius:999px;
    cursor:pointer;color:var(--text);font-weight:500;background:#0f1324;transition:.2s;
  }
  .radios input{display:none}
  .radios input:checked + span{color:#fff}
  .radios label:has(input:checked){background:linear-gradient(90deg,var(--accent),#5b8cff);border-color:transparent}
  .check{display:flex;gap:10px;align-items:flex-start;font-size:.9rem;color:var(--text);font-weight:400}
  .check input{margin-top:3px;accent-color:var(--accent)}
  button{
    width:100%;padding:14px;border:0;border-radius:12px;cursor:pointer;font-size:1rem;font-weight:700;
    letter-spacing:1px;text-transform:uppercase;color:#fff;
    background:linear-gradient(90deg,var(--accent),var(--accent2));transition:transform .15s,filter .15s;
  }
  button:hover{transform:translateY(-2px);filter:brightness(1.1)}
  button:disabled{opacity:.6;cursor:wait;transform:none}
  .alert{padding:14px 16px;border-radius:10px;margin-bottom:20px;font-size:.92rem}
  .alert.success{background:rgba(46,229,157,.12);border:1px solid var(--ok);color:var(--ok)}
  .alert.error{background:rgba(255,83,112,.12);border:1px solid var(--danger);color:var(--danger)}
  .counter{text-align:right;font-size:.75rem;color:var(--muted);margin-top:4px}
  footer{text-align:center;color:var(--muted);font-size:.8rem;margin-top:20px}
  @media(max-width:640px){.grid{grid-template-columns:1fr}.card{padding:20px}header h1{font-size:1.7rem}}
</style>
</head>
<body>
<div class="wrap">
  <header>
    <h1>&#127918; Game Registration</h1>
    <p>Sign up for the tournament and join the arena.</p>
  </header>

  <div class="card">
    <?php if ($flash): ?>
      <div class="alert <?= e($flash['type']) ?>"><?= e($flash['text']) ?></div>
    <?php endif; ?>
    <?php if (!empty($errors['form'])): ?>
      <div class="alert error"><?= e($errors['form']) ?></div>
    <?php endif; ?>

    <form id="regForm" method="post" action="" novalidate>
      <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">

      <div class="grid">
        <div class="field">
          <label for="full_name">Full Name <span class="req">*</span></label>
          <input type="text" id="full_name" name="full_name" maxlength="100" value="<?= e($old['full_name'] ?? '') ?>">
          <div class="err"><?= e($errors['full_name'] ?? '') ?></div>
        </div>

        <div class="field">
          <label for="gamer_tag">Gamer Tag <span class="req">*</span></label>
          <input type="text" id="gamer_tag" name="gamer_tag" maxlength="20" value="<?= e($old['gamer_tag'] ?? '') ?>">
          <div class="err"><?= e($errors['gamer_tag'] ?? '') ?></div>
        </div>

        <div class="field">
          <label for="email">Email <span class="req">*</span></label>
          <input type="email" id="email" name="email" maxlength="120" value="<?= e($old['email'] ?? '') ?>">
          <div class="err"><?= e($errors['email'] ?? '') ?></div>
        </div>

        <div class="field">
          <label for="phone">Phone (optional)</label>
          <input type="tel" id="phone" name="phone" maxlength="20" placeholder="+91 98765 43210" value="<?= e($old['phone'] ?? '') ?>">
          <div class="err"><?= e($errors['phone'] ?? '') ?></div>
        </div>

        <div class="field">
          <label for="dob">Date of Birth <span class="req">*</span></label>
          <input type="date" id="dob" name="dob" max="<?= date('Y-m-d') ?>" value="<?= e($old['dob'] ?? '') ?>">
          <div class="err"><?= e($errors['dob'] ?? '') ?></div>
        </div>

        <div class="field">
          <label for="country">Country <span class="req">*</span></label>
          <input type="text" id="country" name="country" maxlength="60" value="<?= e($old['country'] ?? 'India') ?>">
          <div class="err"><?= e($errors['country'] ?? '') ?></div>
        </div>

        <div class="field">
          <label for="game">Game <span class="req">*</span></label>
          <select id="game" name="game">
            <option value="">-- Select a game --</option>
            <?php foreach ($games as $g): ?>
              <option value="<?= e($g) ?>" <?= (($old['game'] ?? '') === $g) ? 'selected' : '' ?>><?= e($g) ?></option>
            <?php endforeach; ?>
          </select>
          <div class="err"><?= e($errors['game'] ?? '') ?></div>
        </div>

        <div class="field">
          <label for="platform">Platform <span class="req">*</span></label>
          <select id="platform" name="platform">
            <option value="">-- Select platform --</option>
            <?php foreach ($platforms as $p): ?>
              <option value="<?= e($p) ?>" <?= (($old['platform'] ?? '') === $p) ? 'selected' : '' ?>><?= e($p) ?></option>
            <?php endforeach; ?>
          </select>
          <div class="err"><?= e($errors['platform'] ?? '') ?></div>
        </div>

        <div class="field full" id="skillField">
          <label>Skill Level <span class="req">*</span></label>
          <div class="radios">
            <?php foreach ($levels as $l): ?>
              <label><input type="radio" name="skill" value="<?= e($l) ?>" <?= (($old['skill'] ?? '') === $l) ? 'checked' : '' ?>><span><?= e($l) ?></span></label>
            <?php endforeach; ?>
          </div>
          <div class="err"><?= e($errors['skill'] ?? '') ?></div>
        </div>

        <div class="field full">
          <label for="team_name">Team Name (optional)</label>
          <input type="text" id="team_name" name="team_name" maxlength="50" value="<?= e($old['team_name'] ?? '') ?>">
          <div class="err"><?= e($errors['team_name'] ?? '') ?></div>
        </div>

        <div class="field full">
          <label for="message">Message (optional)</label>
          <textarea id="message" name="message" maxlength="500"><?= e($old['message'] ?? '') ?></textarea>
          <div class="counter"><span id="msgCount">0</span>/500</div>
          <div class="err"><?= e($errors['message'] ?? '') ?></div>
        </div>

        <div class="field full" id="agreeField">
          <label class="check">
            <input type="checkbox" id="agree" name="agree" <?= !empty($old['agree']) ? 'checked' : '' ?>>
            <span>I agree to the tournament rules and confirm my details are correct.</span>
          </label>
          <div class="err"><?= e($errors['agree'] ?? '') ?></div>
        </div>

        <div class="full">
          <button type="submit" id="submitBtn">Register Now</button>
        </div>
      </div>
    </form>
  </div>
  <footer>&copy; <?= date('Y') ?> Game Arena. All rights reserved.</footer>
</div>

<script>
(function () {
  var form = document.getElementById('regForm');
  var btn  = document.getElementById('submitBtn');

  function setError(el, msg) {
    var field = el.closest('.field');
    field.classList.toggle('invalid', !!msg);
    field.querySelector('.err').textContent = msg || '';
    return !msg;
  }

  var rules = {
    full_name: function (v) { return v.length < 3 ? 'Enter your full name (min 3 characters).' : ''; },
    gamer_tag: function (v) { return /^[A-Za-z0-9_\-]{3,20}$/.test(v) ? '' : 'Gamer tag: 3-20 letters, numbers, _ or -.'; },
    email:     function (v) { return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) ? '' : 'Enter a valid email address.'; },
    phone:     function (v) { return v === '' || /^\+?[0-9 ]{7,15}$/.test(v) ? '' : 'Enter a valid phone number (7-15 digits).'; },
    dob:       function (v) {
      if (!v) return 'Select your date of birth.';
      var d = new Date(v), t = new Date();
      var age = t.getFullYear() - d.getFullYear();
      var m = t.getMonth() - d.getMonth();
      if (m < 0 || (m === 0 && t.getDate() < d.getDate())) age--;
      return age < 13 ? 'You must be at least 13 years old.' : '';
    },
    country:   function (v) { return v ? '' : 'Enter your country.'; },
    game:      function (v) { return v ? '' : 'Choose a game.'; },
    platform:  function (v) { return v ? '' : 'Choose a platform.'; }
  };

  Object.keys(rules).forEach(function (name) {
    var el = form.elements[name];
    el.addEventListener('blur', function () { setError(el, rules[name](el.value.trim())); });
    el.addEventListener('input', function () { if (el.closest('.field').classList.contains('invalid')) setError(el, rules[name](el.value.trim())); });
  });

  var msg = form.elements['message'], count = document.getElementById('msgCount');
  function upd() { count.textContent = msg.value.length; }
  msg.addEventListener('input', upd); upd();

  form.addEventListener('submit', function (e) {
    var ok = true, first = null;
    Object.keys(rules).forEach(function (name) {
      var el = form.elements[name];
      var good = setError(el, rules[name](el.value.trim()));
      if (!good && !first) first = el;
      ok = ok && good;
    });

    var skill = form.querySelector('input[name=skill]:checked');
    var sf = document.getElementById('skillField');
    sf.classList.toggle('invalid', !skill);
    sf.querySelector('.err').textContent = skill ? '' : 'Choose your skill level.';
    if (!skill) { ok = false; first = first || sf; }

    var agree = document.getElementById('agree');
    var af = document.getElementById('agreeField');
    af.classList.toggle('invalid', !agree.checked);
    af.querySelector('.err').textContent = agree.checked ? '' : 'You must accept the rules to register.';
    if (!agree.checked) { ok = false; first = first || af; }

    if (!ok) {
      e.preventDefault();
      first.scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }
    btn.disabled = true;
    btn.textContent = 'Registering...';
  });
})();
</script>
</body>
</html>
