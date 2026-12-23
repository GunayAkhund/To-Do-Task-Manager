<?php
// Filters are remembered in the session
if (isset($_GET['reset'])) unset($_SESSION['filters']);
elseif (isset($_GET['q'])) $_SESSION['filters'] = array_filter($_GET, 'is_string');
$f = $_SESSION['filters'] ?? [];
function filterForm(PDO $db, array $f, string $action): void { ?>
<form class="filters" method="get" action="<?= $action ?>">
  <label>Search <input name="q" value="<?= e($f['q'] ?? '') ?>"></label>
  <?php foreach (['type' => Category::class, 'status' => Status::class, 'priority' => Priority::class, 'tag' => Tag::class] as $name => $class): ?>
    <label><?= ucfirst($name) ?> <select name="<?= $name ?>"><option value="">All</option><?= options($class::all($db), $f[$name] ?? '') ?></select></label>
  <?php endforeach; ?>
  <label>Due from <input type="date" name="from" value="<?= e($f['from'] ?? '') ?>"></label>
  <label>Due to <input type="date" name="to" value="<?= e($f['to'] ?? '') ?>"></label>
  <label>Sort by <select name="sort"><?php foreach (array_keys(Task::SORTS) as $s): ?><option<?= ($f['sort'] ?? '') === $s ? ' selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></label>
  <button>Apply</button> <a href="<?= $action ?>?reset=1">Reset</a>
</form>
<?php }
