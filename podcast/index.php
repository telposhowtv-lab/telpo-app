<?php
// ====== عدّل السطرين دول قبل الرفع ======
const TEAM_EMAIL = 'telpo@alfasoha.edu.my';   // الإيميل اللي يستقبل الردود
const FROM_EMAIL = 'telposhow.tv@gmail.com';   // إيميل على دومين الموقع نفسه، مثل no-reply@yourdomain.com
// ==========================================

date_default_timezone_set('Asia/Kuala_Lumpur');
mb_internal_encoding('UTF-8');

$slots = [
    'sat1' => 'Sabtu 12/12, 1:00-3:00 petang | السبت 12 ديسمبر، 1-3 مساءً',
    'sat2' => 'Sabtu 12/12, 3:00-5:00 petang | السبت 12 ديسمبر، 3-5 مساءً',
    'sat3' => 'Sabtu 12/12, 5:00-7:00 petang | السبت 12 ديسمبر، 5-7 مساءً',
    'sun1' => 'Ahad 13/12, 1:00-3:00 petang | الأحد 13 ديسمبر، 1-3 مساءً',
    'sun2' => 'Ahad 13/12, 3:00-5:00 petang | الأحد 13 ديسمبر، 3-5 مساءً',
    'sun3' => 'Ahad 13/12, 5:00-7:00 petang | الأحد 13 ديسمبر، 5-7 مساءً',
];

function h($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

function field($key, $max) {
    $v = $_POST[$key] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
}

function send_mail($to, $subject, $body, $replyTo = '') {
    $headers = [
        'From: Telposhow <' . FROM_EMAIL . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
    ];
    if ($replyTo !== '') $headers[] = 'Reply-To: ' . $replyTo;
    return @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=',
        chunk_split(base64_encode($body)), implode("\r\n", $headers));
}

// يمنع إن الخلية تتنفذ كمعادلة لو الملف اتفتح في Excel
function cell($s) { return preg_match('/^[=+\-@\t\r]/', $s) ? "'" . $s : $s; }

$error = '';
$done = false;
$mailed = false;
$name = $email = $notes = $wa = '';
$picked = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = preg_replace('/[\r\n]+/', ' ', field('name', 80));
    $email = field('email', 120);
    // واتساب: نحتفظ بالأرقام و + بس، عشان الرابط wa.me يشتغل
    $wa    = preg_replace('/[^\d+]/', '', field('whatsapp', 30));
    $notes = field('notes', 500);
    $raw = $_POST['slots'] ?? [];
    $picked = is_array($raw) ? array_values(array_intersect(array_keys($slots), array_filter($raw, 'is_string'))) : [];

    if (field('website', 50) !== '') {            // فخ للبوتات
        $done = true;
    } elseif (TEAM_EMAIL === '' || FROM_EMAIL === '') {
        $error = 'Borang belum diaktifkan. | الاستمارة لسه متفعّلتش.';
    } elseif ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Sila isi nama dan e-mel yang betul. | من فضلك اكتب الاسم وإيميل صحيح.';
    } elseif (!preg_match('/^\+?\d{8,15}$/', $wa)) {
        $error = 'Sila isi nombor WhatsApp yang betul, dengan kod negara. | من فضلك اكتب رقم واتساب صحيح بكود الدولة.';
    } elseif (!$picked) {
        $error = 'Sila pilih sekurang-kurangnya satu masa. | اختار موعد واحد على الأقل.';
    } else {
        $list = '';
        foreach ($picked as $k) $list .= '- ' . $slots[$k] . "\n";

        // نحفظ الرد أولًا. سطر الحماية يمنع قراءة الملف من المتصفح
        $file = __DIR__ . '/submissions.php';
        $new = !file_exists($file);
        $fp = @fopen($file, 'a');
        if ($fp && flock($fp, LOCK_EX)) {
            if ($new) fwrite($fp, "<?php exit; ?>\n");
            fputcsv($fp, [date('Y-m-d H:i'), cell($name), cell($email), cell($wa), implode(' ', $picked), cell($notes)], ',', '"', '');
            flock($fp, LOCK_UN);
            fclose($fp);
            $saved = true;
        } else {
            $saved = false;
        }

        $teamOk = send_mail(TEAM_EMAIL, 'رد جديد على مواعيد التصوير',
            "الاسم: $name\nالإيميل: $email\nواتساب: $wa\nhttps://wa.me/" . ltrim($wa, '+') . "\n\nالمواعيد:\n$list\nملاحظات:\n$notes\n", $email);

        if (!$saved && !$teamOk) {
            $error = 'Maaf, ada masalah. Cuba lagi. | حصلت مشكلة، حاول تاني.';
        } else {
            // رسالة التأكيد من غير أي نص حر، عشان محدش يستغلها في إرسال سبام
            $mailed = send_mail($email, 'Pengesahan masa rakaman | تأكيد مواعيد التصوير',
                "Assalamualaikum,\nTerima kasih. Kami telah menerima pilihan masa anda (waktu Malaysia). Kami akan menghubungi anda melalui WhatsApp.\n\n"
                . "السلام عليكم،\nشكرًا لك. وصلتنا المواعيد المناسبة لك (بتوقيت ماليزيا)، وسنقوم بالتواصل معك عبر الواتساب.\n\n$list\nTelposhow");
            $done = true;
        }
    }
}
?><!doctype html>
<html lang="ms">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Masa Rakaman Podcast | مواعيد التصوير</title>
<style>
  /* Logo colours: blue #789EEE, green #90B100. Text and the button use deeper
     shades of the same two hues so they stay readable on white. */
  :root{--blue:#789EEE;--blue-ink:#3E6FD9;--blue-soft:#EEF3FD;--green:#90B100;--green-ink:#5E7A00;--green-soft:#F3F8E4;--ink:#3A3A3A}
  body{margin:0;background:#fff;color:var(--ink);font-family:system-ui,'Segoe UI',Tahoma,sans-serif;line-height:1.7}
  main{max-width:560px;margin:0 auto;padding:40px 20px 64px}
  .logo{display:block;width:auto;height:120px;margin:0 auto 24px}
  h1{color:var(--blue-ink);font-size:28px;line-height:1.4;margin:0}
  h1 span{display:block;color:var(--green-ink);font-size:23px}
  .ar{display:block;direction:rtl;text-align:right}
  label.t{display:block;margin:24px 0 6px;font-weight:700;color:var(--blue-ink)}
  input[type=text],input[type=email],input[type=tel],textarea{width:100%;box-sizing:border-box;padding:12px;font:inherit;border:1px solid #C5D5F7;border-radius:10px}
  input[type=text]:focus,input[type=email]:focus,input[type=tel]:focus,textarea:focus{outline:2px solid var(--blue);outline-offset:1px;border-color:var(--blue)}
  fieldset{border:0;padding:0;margin:24px 0 0}
  legend{font-weight:700;color:var(--blue-ink);padding:0}
  .slot{display:flex;gap:12px;align-items:flex-start;padding:12px 14px;margin-top:10px;border-radius:12px;background:var(--green-soft);border:1px solid transparent;cursor:pointer}
  .slot:has(input:checked){border-color:var(--green)}
  .slot input{width:20px;height:20px;margin-top:4px;accent-color:var(--green);flex:none}
  button{margin-top:28px;width:100%;padding:14px;border:0;border-radius:12px;background:linear-gradient(45deg,var(--blue-ink),#5585E6);color:#fff;font:inherit;font-weight:700;cursor:pointer}
  .box{margin-top:24px;padding:18px;border-radius:12px;background:var(--blue-soft)}
  .err{background:#fdeeee;color:#8a1f1f}
  .hp{position:absolute;left:-9999px}
</style>
</head>
<body>
<main>
  <img class="logo" src="logo.png" width="360" height="454" alt="Telposhow تلبو شو">
  <h1>Masa Rakaman Podcast<span class="ar" lang="ar">مواعيد تصوير البودكاست</span></h1>

<?php if ($done): ?>
  <div class="box" role="status">
    <p>Terima kasih. Kami akan menghubungi anda melalui WhatsApp.</p>
    <p class="ar" lang="ar">شكرًا لك، وسنقوم بالتواصل معك عبر الواتساب.</p>
  </div>
<?php else: ?>
  <p>Sabtu 12 dan Ahad 13 Disember 2026, 1:00 - 7:00 petang (waktu Malaysia). Setiap sesi 2 jam.
    <span class="ar" lang="ar">السبت 12 والأحد 13 ديسمبر 2026، من 1 إلى 7 مساءً بتوقيت ماليزيا. كل جلسة مدتها ساعتان.</span></p>

  <?php if ($error): ?><div class="box err" role="alert"><?= h($error) ?></div><?php endif; ?>

  <form method="post" action="">
    <label class="t" for="name">Nama | الاسم</label>
    <input type="text" id="name" name="name" maxlength="80" required dir="auto" value="<?= h($name) ?>">

    <label class="t" for="email">E-mel | الإيميل</label>
    <input type="email" id="email" name="email" maxlength="120" required value="<?= h($email) ?>">

    <label class="t" for="whatsapp">No. WhatsApp | رقم الواتساب</label>
    <input type="tel" id="whatsapp" name="whatsapp" maxlength="30" required inputmode="tel" autocomplete="tel" dir="ltr" placeholder="+60 12 345 6789" pattern="[+0-9 \(\)\-]{8,30}" value="<?= h($wa) ?>">

    <?php
      // Step 1 picks the day(s); step 2 shows that day's times. The day boxes have no
      // name, so only slots[] is sent and the server-side checks above stay the same.
      $days = ['sat' => ['Sabtu, 12 Disember', 'السبت 12 ديسمبر'], 'sun' => ['Ahad, 13 Disember', 'الأحد 13 ديسمبر']];
      $dayPicked = function ($d) use ($picked) { foreach ($picked as $k) if (strpos($k, $d) === 0) return true; return false; };
    ?>
    <fieldset>
      <legend>1. Pilih hari | اختار اليوم</legend>
      <?php foreach ($days as $d => [$ms, $ar]): ?>
        <label class="slot">
          <input type="checkbox" class="day" data-day="<?= h($d) ?>" <?= $dayPicked($d) ? 'checked' : '' ?>>
          <span><?= h($ms) ?><span class="ar" lang="ar"><?= h($ar) ?></span></span>
        </label>
      <?php endforeach; ?>
    </fieldset>

    <?php foreach ($days as $d => [$dms, $dar]): ?>
      <fieldset class="times" data-day="<?= h($d) ?>">
        <legend>2. Pilih masa: <?= h($dms) ?> | اختار الموعد: <?= h($dar) ?></legend>
        <?php foreach ($slots as $k => $label): if (strpos($k, $d) !== 0) continue;
          [$ms, $ar] = explode(' | ', $label);
          $msT = explode(', ', $ms, 2)[1] ?? $ms; $arT = explode('، ', $ar, 2)[1] ?? $ar; ?>
          <label class="slot">
            <input type="checkbox" name="slots[]" value="<?= h($k) ?>" <?= in_array($k, $picked, true) ? 'checked' : '' ?>>
            <span><?= h($msT) ?><span class="ar" lang="ar"><?= h($arT) ?></span></span>
          </label>
        <?php endforeach; ?>
      </fieldset>
    <?php endforeach; ?>

    <label class="t" for="notes">Catatan (pilihan) | ملاحظات (اختياري)</label>
    <textarea id="notes" name="notes" rows="3" maxlength="500" dir="auto"><?= h($notes) ?></textarea>

    <div class="hp" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>

    <button type="submit">Hantar | إرسال</button>
  </form>
  <script>
  // Without JS every day's times stay visible, so the form still works.
  (function () {
    var form = document.querySelector('form');
    var days = Array.prototype.slice.call(document.querySelectorAll('input.day'));
    function group(d) { return document.querySelector('.times[data-day="' + d.dataset.day + '"]'); }
    function sync() {
      days.forEach(function (d) {
        var g = group(d);
        g.hidden = !d.checked;
        if (!d.checked) g.querySelectorAll('input').forEach(function (i) { i.checked = false; });
      });
    }
    // A leftover message would block the next submit, so any change clears it.
    form.addEventListener('change', function () { days.forEach(function (d) { d.setCustomValidity(''); }); });
    days.forEach(function (d) { d.addEventListener('change', sync); });
    form.addEventListener('submit', function (e) {
      for (var i = 0; i < days.length; i++) {
        var d = days[i];
        if (d.checked && !group(d).querySelector('input:checked')) {
          d.setCustomValidity('Pilih masa untuk hari ini | اختار موعد لليوم ده');
          d.reportValidity(); e.preventDefault(); return;
        }
      }
      if (!days.some(function (d) { return d.checked; })) {
        days[0].setCustomValidity('Pilih hari | اختار يوم');
        days[0].reportValidity(); e.preventDefault();
      }
    });
    sync();
  })();
  </script>
<?php endif; ?>
</main>
</body>
</html>
