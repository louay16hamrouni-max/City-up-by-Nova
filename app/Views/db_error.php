<?php
$code = 503; $title = 'Database unavailable'; ?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>CityUp - Database unavailable</title><link rel="stylesheet" href="public/style.css"><link rel="stylesheet" href="public/forms.css"></head>
<body class="error-body"><main class="error-card wide"><div class="error-code">DB</div>
<?php if ($serverDown): ?>
<h1>MySQL is not running</h1><p>CityUp could not connect to the database server.</p>
<ol class="error-steps"><li>Open the <strong>XAMPP Control Panel</strong>.</li><li>Click <strong>Start</strong> next to <strong>Apache</strong> <em>and</em> <strong>MySQL</strong>.</li><li>Reload this page: the <code>cityup</code> database and its tables are created automatically.</li></ol>
<?php else: ?>
<h1>Database error</h1><p>The database could not be prepared automatically.</p>
<ol class="error-steps"><li>Check the credentials in <code>config/config.php</code> (XAMPP default: user <code>root</code>, empty password).</li><li>Or import <code>database/cityup.sql</code> manually with phpMyAdmin, then reload.</li></ol>
<?php if (in_array(clientIp(), ['127.0.0.1', '::1'], true)): ?><p class="error-detail">Technical detail: <?= h($e->getMessage()) ?></p><?php endif; ?>
<?php endif; ?>
<p class="error-actions"><a class="btn btn-primary" href="index.php">Reload</a></p></main></body></html>
