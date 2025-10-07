<?php
session_start();

/*
  booking.php
  Single-file booking form with client & server validation, CSRF protection,
  and CSS variables for easy color replacement.
*/

/* ---------- Helper functions ---------- */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validate_date_not_past($date_str) {
    $d = DateTime::createFromFormat('Y-m-d', $date_str);
    if (!$d) return false;
    $today = new DateTime('today');
    return $d >= $today;
}

function sanitize($v) {
    return htmlspecialchars(trim($v), ENT_QUOTES, 'UTF-8');
}

/* ---------- Server-side validation ---------- */
$errors = [];
$old = [
    'name'=>'', 'email'=>'', 'phone'=>'', 'service'=>'',
    'date'=>'', 'time'=>'', 'guests'=>'', 'notes'=>''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        $errors[] = "Invalid request (CSRF token). Please refresh the page and try again.";
    }

    // gather & sanitize minimal
    $old['name'] = $_POST['name'] ?? '';
    $old['email'] = $_POST['email'] ?? '';
    $old['phone'] = $_POST['phone'] ?? '';
    $old['service'] = $_POST['service'] ?? '';
    $old['date'] = $_POST['date'] ?? '';
    $old['time'] = $_POST['time'] ?? '';
    $old['guests'] = $_POST['guests'] ?? '';
    $old['notes'] = $_POST['notes'] ?? '';

    $name = trim($old['name']);
    $email = trim($old['email']);
    $phone = trim($old['phone']);
    $service = trim($old['service']);
    $date = trim($old['date']);
    $time = trim($old['time']);
    $guests = trim($old['guests']);
    $notes = trim($old['notes']);

    // validations
    if ($name === '') $errors['name'] = "Enter your full name.";
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = "Enter a valid email address.";
    if ($phone === '' || !preg_match('/^[+\d\-\s()]{6,20}$/', $phone)) $errors['phone'] = "Enter a valid phone number (6–20 characters).";
    $allowed_services = ['Consultation','Haircut','Massage','Treatment','Other'];
    if ($service === '' || !in_array($service, $allowed_services)) $errors['service'] = "Choose a service.";
    if ($date === '' || !validate_date_not_past($date)) $errors['date'] = "Choose a valid date (today or later).";
    if ($time === '' || !preg_match('/^\d{2}:\d{2}$/', $time)) $errors['time'] = "Choose a valid time.";
    if ($guests === '' || !filter_var($guests, FILTER_VALIDATE_INT, ["options"=>["min_range"=>1,"max_range"=>50]])) $errors['guests'] = "Number of guests must be between 1 and 50.";

    if (empty($errors)) {
        // All good — sanitize for output/storage
        $s_name = sanitize($name);
        $s_email = sanitize($email);
        $s_phone = sanitize($phone);
        $s_service = sanitize($service);
        $s_date = sanitize($date);
        $s_time = sanitize($time);
        $s_guests = (int)$guests;
        $s_notes = sanitize($notes);

        // Example: Save booking to CSV (append). Ensure folder writable.
        $csv_line = [$s_name, $s_email, $s_phone, $s_service, $s_date, $s_time, $s_guests, $s_notes, date('c')];
        $fp = fopen(__DIR__ . '/bookings.csv', 'a');
        if ($fp) {
            fputcsv($fp, $csv_line);
            fclose($fp);
        }

        // Optionally you could send an email here.

        // Clear CSRF token to avoid resubmit
        unset($_SESSION['csrf_token']);

        // Show success message
        $success = "Thank you, $s_name! Your booking for $s_service on $s_date at $s_time is confirmed.";
    }
}

$csrf = generate_csrf_token();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Booking Form</title>
<style>
  /* --- Color palette: change these variables to use your colors --- */
  :root{
    --primary: #ff7a18;    /* main accent (example: orange) */
    --accent: #ffb347;     /* secondary accent */
    --bg: #f7f7fb;         /* page background */
    --card: #ffffff;       /* card background */
    --text: #222222;       /* main text */
    --muted: #6b6b75;      /* muted text */
    --error: #e74c3c;      /* validation red */
    --success: #2ecc71;    /* success green */
    --radius: 12px;
    --shadow: 0 8px 24px rgba(25,25,40,0.06);
  }

  /* Global reset / base */
  *{box-sizing:border-box}
  body{
    margin:0;
    font-family: Inter, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial;
    background: linear-gradient(180deg,var(--bg), #ffffff 60%);
    color:var(--text);
    -webkit-font-smoothing:antialiased;
    line-height:1.4;
    padding:40px 20px;
  }

  .container{
    max-width:920px;
    margin:0 auto;
    display:grid;
    grid-template-columns: 1fr 420px;
    gap:28px;
    align-items:start;
  }

  /* card */
  .card{
    background:var(--card);
    border-radius:var(--radius);
    box-shadow:var(--shadow);
    padding:22px;
  }

  h1{
    margin:0 0 8px 0;
    font-size:20px;
    letter-spacing:-0.2px;
  }
  p.lead{margin:0 0 18px 0; color:var(--muted); font-size:14px}

  form {
    display:grid;
    gap:12px;
  }

  label{
    display:block;
    font-size:13px;
    margin-bottom:6px;
    color:var(--muted);
  }

  input[type="text"], input[type="email"], input[type="tel"], input[type="date"], input[type="time"], select, textarea {
    width:100%;
    padding:10px 12px;
    border-radius:10px;
    border:1px solid #e9e9ef;
    background:transparent;
    font-size:14px;
    color:var(--text);
    outline:none;
    transition:box-shadow .15s, border-color .15s;
  }
  input:focus, select:focus, textarea:focus {
    box-shadow: 0 6px 18px rgba(0,0,0,0.06);
    border-color: rgba(0,0,0,0.08);
  }

  .row { display:flex; gap:12px; }
  .row .col { flex:1; }

  .small {
    font-size:12px;
    color:var(--muted);
  }

  .actions {
    display:flex;
    gap:10px;
    align-items:center;
    margin-top:6px;
  }

  button.primary {
    background:linear-gradient(90deg,var(--primary), var(--accent));
    border:0;
    color:white;
    border-radius:10px;
    padding:10px 14px;
    cursor:pointer;
    font-weight:600;
    box-shadow: 0 8px 20px rgba(0,0,0,0.08);
  }

  button.ghost {
    background:transparent;
    border:1px solid #e9e9ef;
    padding:9px 12px;
    border-radius:10px;
    cursor:pointer;
  }

  .meta {
    font-size:13px;
    color:var(--muted);
  }

  .error {
    color:var(--error);
    font-size:13px;
    margin-top:6px;
  }

  .form-error {
    background: #fff5f5;
    border:1px solid rgba(231,76,60,.08);
    padding:10px;
    border-radius:8px;
    color:var(--error);
    font-size:13px;
  }

  .success {
    background:#f0fff4;
    border:1px solid rgba(46,204,113,.08);
    padding:10px;
    border-radius:8px;
    color:var(--success);
    font-size:14px;
    font-weight:600;
  }

  .sidebar {
    display:flex;
    flex-direction:column;
    gap:12px;
  }

  .service-list li { margin-bottom:8px; font-size:14px; color:var(--muted) }
  .service-pill {
    display:inline-block;
    padding:8px 10px;
    border-radius:999px;
    background:linear-gradient(90deg, rgba(255,122,24,0.08), rgba(255,179,71,0.08));
    color:var(--muted);
    font-weight:600;
    font-size:13px;
  }

  footer { margin-top:18px; font-size:13px; color:var(--muted) }

  @media (max-width:980px){
    .container{ grid-template-columns: 1fr; padding:0 6px; }
  }
</style>
</head>
<body>
  <div class="container">
    <div class="card">
      <h1>Book an appointment</h1>
      <p class="lead">Choose a service, pick a day and time — we’ll confirm your booking right away.</p>

      <?php if (!empty($success)): ?>
        <div class="success"><?= $success ?></div>
      <?php endif; ?>

      <?php if (!empty($errors) && is_array($errors) && count($errors) > 0): ?>
        <div class="form-error" role="alert">
          <strong>There are errors in your submission:</strong>
          <ul style="margin:8px 0 0 18px;">
            <?php foreach ($errors as $k=>$v): ?>
              <li><?= is_string($k) && is_string($v) ? sanitize($v) : sanitize(is_string($v) ? $v : json_encode($v)) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form id="bookingForm" method="post" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">

        <div>
          <label for="name">Full name</label>
          <input id="name" name="name" type="text" placeholder="Your full name" value="<?= sanitize($old['name']) ?>" required>
          <?php if (!empty($errors['name'])): ?><div class="error"><?= sanitize($errors['name']) ?></div><?php endif; ?>
        </div>

        <div class="row">
          <div class="col">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" placeholder="you@example.com" value="<?= sanitize($old['email']) ?>" required>
            <?php if (!empty($errors['email'])): ?><div class="error"><?= sanitize($errors['email']) ?></div><?php endif; ?>
          </div>
          <div class="col">
            <label for="phone">Phone</label>
            <input id="phone" name="phone" type="tel" placeholder="+20 1X XXX XXXX" value="<?= sanitize($old['phone']) ?>" required>
            <?php if (!empty($errors['phone'])): ?><div class="error"><?= sanitize($errors['phone']) ?></div><?php endif; ?>
          </div>
        </div>

        <div class="row">
          <div class="col">
            <label for="service">Service</label>
            <select id="service" name="service" required>
              <option value="">Select service</option>
              <?php
              $services = ['Consultation','Haircut','Massage','Treatment','Other'];
              foreach ($services as $s) {
                $sel = ($old['service'] === $s) ? 'selected' : '';
                echo "<option value=\"".sanitize($s)."\" $sel>".sanitize($s)."</option>";
              }
              ?>
            </select>
            <?php if (!empty($errors['service'])): ?><div class="error"><?= sanitize($errors['service']) ?></div><?php endif; ?>
          </div>
          <div class="col">
            <label for="guests">Number of guests</label>
            <input id="guests" name="guests" type="text" inputmode="numeric" placeholder="1" value="<?= sanitize($old['guests'] ?: '1') ?>" required>
            <?php if (!empty($errors['guests'])): ?><div class="error"><?= sanitize($errors['guests']) ?></div><?php endif; ?>
          </div>
        </div>

        <div class="row">
          <div class="col">
            <label for="date">Date</label>
            <input id="date" name="date" type="date" value="<?= sanitize($old['date']) ?>" required>
            <?php if (!empty($errors['date'])): ?><div class="error"><?= sanitize($errors['date']) ?></div><?php endif; ?>
          </div>
          <div class="col">
            <label for="time">Time</label>
            <input id="time" name="time" type="time" value="<?= sanitize($old['time']) ?>" required>
            <?php if (!empty($errors['time'])): ?><div class="error"><?= sanitize($errors['time']) ?></div><?php endif; ?>
          </div>
        </div>

        <div>
          <label for="notes">Notes (optional)</label>
          <textarea id="notes" name="notes" rows="3" placeholder="Any notes or requests"><?= sanitize($old['notes']) ?></textarea>
        </div>

        <div class="actions">
          <button class="primary" type="submit">Confirm booking</button>
          <button type="button" class="ghost" onclick="document.getElementById('bookingForm').reset();">Reset</button>
          <div style="flex:1"></div>
          <div class="meta small">We will contact you by email to confirm.</div>
        </div>
      </form>

      <footer>
        <small>Tip: change the color variables at the top of the file to match your brand.</small>
      </footer>
    </div>

    <aside class="sidebar">
      <div class="card">
        <h3 style="margin-top:0">Available services</h3>
        <ul class="service-list">
          <li><span class="service-pill">Consultation</span> — 30 min</li>
          <li><span class="service-pill">Haircut</span> — 45 min</li>
          <li><span class="service-pill">Massage</span> — 60 min</li>
          <li><span class="service-pill">Treatment</span> — Depends</li>
        </ul>
        <p class="small" style="margin-top:12px">Open: Mon–Sat, 9:00–18:00</p>
      </div>

      <div class="card">
        <h4 style="margin:0 0 8px 0">Quick validation rules</h4>
        <ul class="small" style="margin:0 0 8px 18px">
          <li>Name, email, phone — required</li>
          <li>Date must be today or later</li>
          <li>Guests: 1–50</li>
        </ul>
        <p class="small">This form saves bookings to a CSV file named <code>bookings.csv</code> in the same folder.</p>
      </div>
    </aside>
  </div>

<script>
/* Client-side validation and UX enhancements */
(function(){
  const form = document.getElementById('bookingForm');
  const dateInput = document.getElementById('date');

  // Set min date to today
  const today = new Date();
  const yyyy = today.getFullYear();
  const mm = String(today.getMonth()+1).padStart(2,'0');
  const dd = String(today.getDate()).padStart(2,'0');
  dateInput.min = `${yyyy}-${mm}-${dd}`;

  form.addEventListener('submit', function(e){
    // Basic JS validation to complement server-side checks
    const name = form.name.value.trim();
    const email = form.email.value.trim();
    const phone = form.phone.value.trim();
    const service = form.service.value;
    const date = form.date.value;
    const time = form.time.value;
    const guests = form.guests.value.trim();

    let clientErrors = [];

    if (name.length < 2) clientErrors.push('Enter your name.');
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) clientErrors.push('Enter a valid email.');
    if (!/^[+\d\-\s()]{6,20}$/.test(phone)) clientErrors.push('Enter a valid phone number.');
    if (!service) clientErrors.push('Choose a service.');
    if (!date) clientErrors.push('Choose a date.');
    else {
      const chosen = new Date(date);
      const todayNoTime = new Date(); todayNoTime.setHours(0,0,0,0);
      if (chosen < todayNoTime) clientErrors.push('Date cannot be in the past.');
    }
    if (!time) clientErrors.push('Choose a time.');
    const guestsInt = parseInt(guests, 10);
    if (!Number.isInteger(guestsInt) || guestsInt < 1 || guestsInt > 50) clientErrors.push('Guests must be 1–50.');

    if (clientErrors.length) {
      e.preventDefault();
      // Show top error summary at top of form
      let existing = document.querySelector('.form-error-client');
      if (existing) existing.remove();
      const div = document.createElement('div');
      div.className = 'form-error form-error-client';
      div.setAttribute('role','alert');
      div.innerHTML = '<strong>Fix these:</strong><ul style="margin:8px 0 0 18px;">' + clientErrors.map(c => '<li>'+c+'</li>').join('') + '</ul>';
      form.parentNode.insertBefore(div, form);
      window.scrollTo({top:0, behavior:'smooth'});
    }
  });
})();
</script>
</body>
</html>
