<?php require 'inc.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); $id = (int)$_POST['id'];
    if (($_POST['action'] ?? '') === 'delete') { q('DELETE FROM messages WHERE id=?', [$id]); flash('success', 'Message deleted.'); }
    else { q('UPDATE messages SET is_read=1-is_read WHERE id=?', [$id]); } redirect('messages.php'); }
admin_header('Messages'); $rows = q('SELECT * FROM messages ORDER BY id DESC LIMIT 200')->fetchAll();
if (!$rows) echo '<div class="card-box text-muted">No messages yet.</div>';
foreach ($rows as $m): ?><div class="card-box mb-3 <?= $m['is_read'] ? '' : 'border-warning' ?>"><div class="d-flex justify-content-between flex-wrap gap-2"><div><b><?= e($m['subject']) ?></b> <?= $m['is_read'] ? '' : '<span class="badge bg-warning text-dark">New</span>' ?><br><small class="text-muted"><?= e($m['name']) ?> &lt;<?= e($m['email']) ?>&gt; &middot; <?= e($m['created_at']) ?></small></div>
<div class="d-flex gap-2"><a class="btn btn-sm btn-outline-brand" href="mailto:<?= e($m['email']) ?>?subject=<?= rawurlencode('Re: ' . $m['subject']) ?>">Reply</a>
<form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $m['id'] ?>"><button class="btn btn-sm btn-outline-secondary"><?= $m['is_read'] ? 'Mark unread' : 'Mark read' ?></button></form>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $m['id'] ?>"><button class="btn btn-sm btn-outline-danger" data-confirm="Delete this message?">Delete</button></form></div></div><p class="mt-2 mb-0"><?= nl2br(e($m['message'])) ?></p></div><?php endforeach; admin_footer();
