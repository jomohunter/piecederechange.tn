<?php
require 'includes/db.php';

$suppliers = $db->query("
    SELECT s.\"MatchCode\" AS brand,
           s.\"Description\",
           COUNT(a.id) AS total_parts,
           COUNT(p.id) AS priced_parts
    FROM suppliers s
    LEFT JOIN articles a ON a.\"Supplier\" = s.id AND a.\"IsValid\" = true
    LEFT JOIN prices p ON p.article_id = a.id
    GROUP BY s.\"MatchCode\", s.\"Description\"
    HAVING COUNT(a.id) > 0
    ORDER BY total_parts DESC
")->fetchAll();

require 'includes/header.php';
?>

<h4 class="fw-bold mb-4">Fournisseurs</h4>

<div class="card shadow-sm">
  <div class="card-body p-0">
    <table class="table table-hover mb-0 align-middle">
      <thead class="table-light">
        <tr>
          <th>Marque</th>
          <th>Total pièces</th>
          <th>Avec prix</th>
          <th>Sans prix</th>
          <th>Couverture</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($suppliers as $s):
        $pct = $s['total_parts'] > 0 ? round($s['priced_parts'] / $s['total_parts'] * 100) : 0;
      ?>
        <tr>
          <td><span class="badge bg-dark fs-6"><?= htmlspecialchars($s['brand']) ?></span></td>
          <td><?= number_format($s['total_parts']) ?></td>
          <td class="text-success fw-semibold"><?= number_format($s['priced_parts']) ?></td>
          <td class="text-danger"><?= number_format($s['total_parts'] - $s['priced_parts']) ?></td>
          <td style="min-width:140px">
            <div class="d-flex align-items-center gap-2">
              <div class="progress flex-grow-1" style="height:6px">
                <div class="progress-bar bg-success" style="width:<?= $pct ?>%"></div>
              </div>
              <span class="small text-muted"><?= $pct ?>%</span>
            </div>
          </td>
          <td>
            <a href="parts.php?q=<?= urlencode($s['brand']) ?>&filter=unpriced" class="btn btn-sm btn-outline-primary">
              Tarifer
            </a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require 'includes/footer.php'; ?>
