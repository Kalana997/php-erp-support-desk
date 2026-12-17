<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ERP Support Desk</title>
  <link rel="stylesheet" href="/styles.css">
</head>
<body>
<header><div class="wrapper masthead"><a href="/">ERP Support Desk</a>
<?php if ($actor): ?>
  <form method="post" action="/"><input type="hidden" name="csrf" value="<?= $csrf ?>">
    <button class="quiet" name="action" value="logout">Sign out</button>
  </form>
<?php endif ?>
</div></header>
<main class="wrapper">
<?php if ($error): ?><p role="alert" class="notice error"><?= h($error) ?></p><?php endif ?>
<?php if ($notice): ?><p role="status" class="notice"><?= h($notice) ?></p><?php endif ?>
<?php if (!$actor): ?>
  <section class="panel login">
    <h1>Sign in</h1>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= $csrf ?>">
      <label>Email<input type="email" name="email" autocomplete="username" required></label>
      <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
      <button name="action" value="login">Sign in</button>
    </form>
  </section>
<?php elseif ($ticket): ?>
  <section class="panel">
    <a href="/">Back to incidents</a>
    <h1>#<?= h($ticket['id']) ?> <?= h($ticket['title']) ?></h1>
    <p><?= h($ticket['module']) ?> · <?= h($ticket['priority']) ?> · <?= h($ticket['status']) ?></p>
    <p>Response target <?= h(gmdate('j M Y, H:i', $ticket['due_at'])) ?> UTC</p>
    <p><a href="/index.php/api/ticket?ticket=<?= h($ticket['id']) ?>">View incident and timeline as JSON</a></p>
    <h2>Investigation timeline</h2>
    <ol class="timeline">
      <?php foreach ($events as $event): ?>
        <li><strong><?= h($event['type']) ?></strong><small><?= h($event['email']) ?> · <?= h(gmdate('j M, H:i', $event['created_at'])) ?> UTC</small><p><?= h($event['note']) ?></p></li>
      <?php endforeach ?>
    </ol>
    <form method="post" action="/?ticket=<?= h($ticket['id']) ?>">
      <input type="hidden" name="csrf" value="<?= $csrf ?>">
      <?php if ($actor['role'] === 'agent'): ?>
        <label>Next status<select name="status"><option value="">Add note only</option>
        <?php foreach (SupportDesk::TRANSITIONS[$ticket['status']] as $next): ?><option><?= h($next) ?></option><?php endforeach ?>
        </select></label>
      <?php endif ?>
      <label>Investigation or resolution note<textarea name="note" rows="4" maxlength="4000" required></textarea></label>
      <button name="action" value="update">Save update</button>
    </form>
  </section>
<?php else: ?>
  <h1><?= $actor['role'] === 'agent' ? 'Incident queue' : 'My incidents' ?></h1>
  <div class="layout">
    <section class="panel queue">
      <form method="get" class="filter">
        <label>Status<select name="status"><option value="">All statuses</option>
        <?php foreach ($statuses as $option): ?><option <?= $status === $option ? 'selected' : '' ?>><?= h($option) ?></option><?php endforeach ?>
        </select></label>
        <label>Module<select name="module"><option value="">All modules</option>
        <?php foreach (SupportDesk::MODULES as $option): ?><option <?= $module === $option ? 'selected' : '' ?>><?= h($option) ?></option><?php endforeach ?>
        </select></label>
        <button>Filter</button>
      </form>
      <?php if (!$tickets): ?><p>No incidents match this filter.</p><?php endif ?>
      <ul class="tickets">
      <?php foreach ($tickets as $item): ?>
        <li><a href="/?ticket=<?= h($item['id']) ?>">#<?= h($item['id']) ?> <?= h($item['title']) ?></a>
            <small><?= h($item['module']) ?> · <?= h($item['priority']) ?> · <?= h($item['status']) ?>
            <?php if ($item['status'] !== 'Resolved' && $item['due_at'] < time()): ?> · <strong class="overdue">Target overdue</strong><?php endif ?></small>
        </li>
      <?php endforeach ?>
      </ul>
    </section>
    <section class="panel">
      <h2>Report an incident</h2>
      <form method="post" action="/">
        <input type="hidden" name="csrf" value="<?= $csrf ?>">
        <label>Title<input name="title" maxlength="120" required></label>
        <label>Module<select name="module"><?php foreach (SupportDesk::MODULES as $module): ?><option><?= h($module) ?></option><?php endforeach ?></select></label>
        <label>Priority<select name="priority"><?php foreach (array_keys(SupportDesk::PRIORITIES) as $priority): ?><option <?= $priority === 'Normal' ? 'selected' : '' ?>><?= h($priority) ?></option><?php endforeach ?></select></label>
        <label>Steps to reproduce<textarea name="evidence" rows="4" maxlength="4000" required></textarea></label>
        <button name="action" value="report">Submit incident</button>
      </form>
    </section>
  </div>
<?php endif ?>
</main>
</body>
</html>
