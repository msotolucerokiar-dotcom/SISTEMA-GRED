<section class="report-card report-time-metrics" aria-labelledby="report-time-title">
  <h2 id="report-time-title">Tiempos transcurridos</h2>
  <p>Promedios del conjunto de solicitudes que tiene las fechas necesarias. Incluyen los períodos de espera; no representan horas efectivamente trabajadas.</p>
  <dl>
    <?php foreach ($timeMetrics as $metric): ?>
      <div>
        <dt><?= $e($metric['label']) ?></dt>
        <dd><?= $e($metric['value']) ?></dd>
        <small>Muestra: <?= $e($metric['sample_label']) ?>. <?= $e($metric['description']) ?></small>
      </div>
    <?php endforeach; ?>
  </dl>
</section>
