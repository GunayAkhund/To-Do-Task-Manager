<?php
require 'config.php';
$model = new Task($pdo);
$id = (int)($_GET['id'] ?? 0);

$lists = ['statusID' => ['Status', Status::all($pdo)], 
          'priorityID' => ['Priority', Priority::all($pdo)],
          'typeID' => ['Category', Category::all($pdo)], 
          'difficultyID' => ['Difficulty', Difficulty::all($pdo)]];

$allTags = Tag::all($pdo);
$task = $id ? $model->find($id) : ['title' => '', 'description' => '', 
                                   'deadline' => '', 'tags' => []];

if ($task === null) redirect('index.php', 'Task not found');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['title' => 50, 'description' => 100] as $field => $max) {
        $task[$field] = trim((string)($_POST[$field] ?? ''));
        if ($task[$field] === '' || mb_strlen($task[$field]) > $max) $errors[] = ucfirst($field) . " is required (max $max characters)";
    }

    $task['deadline'] = (string)($_POST['deadline'] ?? '');
    $date = DateTime::createFromFormat('Y-m-d', $task['deadline']);
    if ($task['deadline'] !== '' && (!$date || $date->format('Y-m-d') !== $task['deadline'])) $errors[] = 'Invalid date';
    foreach ($lists as $key => [$label, $list]) {
        $task[$key] = (int)($_POST[$key] ?? 0);
        if (!isset($list[$task[$key]])) $errors[] = "Choose a $label";
    }

    $task['tags'] = array_values(array_intersect(array_keys($allTags), (array)($_POST['tags'] ?? [])));
    if (!$errors) { $model->save($task, $task['tags'], $id); redirect('index.php', 'Task saved'); }
}
page($id ? 'Edit task' : 'New task');
foreach ($errors as $error) echo '<p class="error" role="alert">' . e($error) . '</p>';
?>


<form method="post" class="task"><?= csrf() ?>
  <label>Title * <input name="title" maxlength="50" required value="<?= e($task['title']) ?>"></label>
  <label>Description * <textarea name="description" maxlength="100" required><?= e($task['description']) ?></textarea></label>
  <label>Due date <input type="date" name="deadline" value="<?= e($task['deadline']) ?>"></label>

  <?php foreach ($lists as $key => [$label, $list]): ?>
    <label><?= $label ?> * <select name="<?= $key ?>" required><option value="">-- Choose --</option><?= options($list, $task[$key] ?? '') ?></select></label>
  
    <?php endforeach; ?>
  <fieldset><legend>Tags</legend>
  
  <?php foreach ($allTags as $tagID => $label): ?>
    <label class="check"><input type="checkbox" name="tags[]" value="<?= $tagID ?>"<?= in_array($tagID, $task['tags']) ? ' checked' : '' ?>> <?= e($label) ?></label>
  
    <?php endforeach; ?>
  </fieldset>
  <button>Save task</button>
</form>
</main></body></html>
