<?php
require 'config.php';
require 'filters.php';
$model = new Task($pdo);
$statuses = Status::all($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    if (isset($_POST['delete'])) { $model->delete($id); redirect('index.php', 'Task deleted'); }
    $status = (int)($_POST['status'] ?? 0);
    if (isset($statuses[$status])) { $model->setStatus($id, $status); redirect('index.php', 'Status updated'); }
}

$counts = $model->countBy('STATUS', 'statusID', []);
page('Task Summary');
?>

<section class="cards">
  <?php foreach ($statuses as $label): ?><article><strong><?= (int)($counts[$label] ?? 0) ?></strong><?= e($label) ?></article><?php endforeach; ?>
</section>

<?php filterForm($pdo, $f, 'index.php'); ?>
<p><a href="export.php">Export CSV</a></p>
<div class="table"><table>
<thead><tr><th>Title</th><th>Description</th><th>Due</th><th>Priority</th><th>Category</th><th>Difficulty</th><th>Tags</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>


<?php foreach ($model->search($f) as $t):
  $late = $t['deadline'] && $t['deadline'] < date('Y-m-d') && $t['statusID'] != Status::DONE; ?>
  
<tr<?= $late ? ' class="late"' : '' ?>>
  <td><?= e($t['title']) ?></td><td><?= e($t['description']) ?></td>
  <td><?= e($t['deadline'] ?? '—') ?><?= $late ? ' (overdue)' : '' ?></td>
  <td><span class="badge p<?= (int)$t['priorityID'] ?>"><?= e($t['priority']) ?></span></td>
  <td><?= e($t['type']) ?></td><td><?= e($t['difficulty']) ?></td><td><?= e($t['tags']) ?></td>
  <td><form method="post"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)$t['taskID'] ?>">
    <select name="status" aria-label="Status"><?= options($statuses, $t['statusID']) ?></select> <button>Save</button></form></td>
  <td><a href="task.php?id=<?= (int)$t['taskID'] ?>">Edit</a>
    <form method="post" data-confirm="Delete this task?"><?= csrf() ?><input type="hidden" name="id" value="<?= (int)$t['taskID'] ?>"><button name="delete">Delete</button></form></td>
</tr>

<?php endforeach; ?>
</tbody></table></div>
</main><script src="app.js"></script></body></html>
