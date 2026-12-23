<?php
require 'config.php';
require 'filters.php';
$model = new Task($pdo);
$s = $model->summary($f);
$charts = [
  'Tasks by status' => $model->countBy('STATUS', 'statusID', $f),
  'Tasks by priority' => $model->countBy('PRIORITY', 'priorityID', $f),
  'Tasks by category' => $model->countBy('TYPE', 'typeID', $f),
  'Completed per month' => $model->monthly($f),
];

$rate = $s['total'] ? round(100 * $s['done'] / $s['total']) : 0;
page('Statistics');
filterForm($pdo, $f, 'stats.php');
?>


<section class="cards">
<?php foreach (['Total' => $s['total'], 'Completion' => "$rate%", 'Overdue' => $s['overdue'], 'Due in 7 days' => $s['upcoming']] as $label => $v): ?>
  <article><strong><?= e($v) ?></strong><?= $label ?></article>
<?php endforeach; ?>
</section>

<label>Progress <progress max="100" value="<?= $rate ?>"></progress></label>

<section class="charts">
<?php $i = 0; foreach ($charts as $title => $data): ?>
  <figure><figcaption><?= $title ?></figcaption><canvas id="c<?= $i++ ?>" role="img" aria-label="<?= e($title . ': ' . json_encode($data)) ?>"></canvas></figure>
<?php endforeach; ?>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script id="chart-data" type="application/json"><?= json_encode(array_values($charts), JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="app.js"></script>
</main></body></html>
