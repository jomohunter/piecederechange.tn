<?php
require 'includes/db.php';

$stats = $db->query("
  SELECT
    (SELECT COUNT(*) FROM articles WHERE \"IsValid\" = true) AS total_parts,
    (SELECT COUNT(*) FROM prices) AS priced_parts,
    (SELECT COUNT(*) FROM suppliers) AS total_suppliers,
    (SELECT COUNT(*) FROM passengercars WHERE \"CanBeDisplayed\" = true) AS total_cars
")->fetch();

$unpriced = $stats['total_parts'] - $stats['priced_parts'];

$recent = $db->query("
  SELECT p.price, p.updated_at,
         a.\"DataSupplierArticleNumber\" AS ref,
         a.\"Description\",
         s.\"MatchCode\" AS brand
  FROM prices p
  JOIN articles a ON a.id = p.article_id
  JOIN suppliers s ON s.id = a.\"Supplier\"
  ORDER BY p.updated_at DESC
  LIMIT 10
")->fetchAll();

require 'includes/header.php';
?>

<h4 class="mb-4 fw-bold">Dashboard</h4>

<div class="row g-3 mb-4">
  <div class="col-md-3">
    <div class="card stat-card shadow-sm p-3">
      <div class="text-muted small">Total pièces</div>
      <div class="fs-3 fw-bold text-primary"><?= number_format($stats['total_parts']) ?></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card stat-card shadow-sm p-3">
      <div class="text-muted small">Pièces avec prix</div>
      <div class="fs-3 fw-bold text-success"><?= number_format($stats['priced_parts']) ?></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card stat-card shadow-sm p-3">
      <div class="text-muted small">Sans prix (cachées)</div>
      <div class="fs-3 fw-bold text-danger"><?= number_format($unpriced) ?></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card stat-card shadow-sm p-3">
      <div class="text-muted small">Véhicules</div>
      <div class="fs-3 fw-bold text-dark"><?= number_format($stats['total_cars']) ?></div>
    </div>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-header bg-white fw-semibold">Derniers prix ajoutés</div>
  <div class="card-body p-0">
    <?php if (empty($recent)): ?>
      <div class="p-4 text-muted text-center">Aucun prix défini pour le moment. <a href="parts.php">Commencer ici →</a></div>
    <?php else: ?>
    <table class="table table-hover mb-0">
      <thead class="table-light"><tr>
        <th>Référence</th><th>Marque</th><th>Description</th><th>Prix (TND)</th><th>Mis à jour</th>
      </tr></thead>
      <tbody>
      <?php foreach ($recent as $r): ?>
        <tr>
          <td class="font-monospace"><?= htmlspecialchars($r['ref']) ?></td>
          <td><span class="badge bg-secondary"><?= htmlspecialchars($r['brand']) ?></span></td>
          <td><?= htmlspecialchars($r['Description'] ?? '—') ?></td>
          <td class="fw-bold text-success"><?= number_format($r['price'], 2) ?> TND</td>
          <td class="text-muted small"><?= date('d/m/Y H:i', strtotime($r['updated_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<?php require 'includes/footer.php'; ?>
