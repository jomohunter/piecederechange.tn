<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AutoPart Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <style>
    body { background: #f4f6f9; }
    .sidebar { width: 240px; min-height: 100vh; background: #1e2a3a; }
    .sidebar .nav-link { color: #a0aec0; padding: .6rem 1.2rem; border-radius: 6px; margin: 2px 8px; }
    .sidebar .nav-link:hover, .sidebar .nav-link.active { background: #2d3e52; color: #fff; }
    .sidebar .brand { color: #fff; font-size: 1.2rem; font-weight: 700; padding: 1.2rem 1.4rem; border-bottom: 1px solid #2d3e52; }
    .main { flex: 1; padding: 2rem; }
    .stat-card { border: none; border-radius: 12px; }
    .badge-priced { background: #d1fae5; color: #065f46; }
    .badge-unpriced { background: #fee2e2; color: #991b1b; }
    th { font-size: .82rem; text-transform: uppercase; letter-spacing: .05em; color: #6b7280; }
    .price-input { width: 110px; }
  </style>
</head>
<body>
<div class="d-flex">
  <div class="sidebar d-flex flex-column">
    <div class="brand"><i class="bi bi-gear-fill me-2"></i>AutoPart Admin</div>
    <nav class="nav flex-column mt-3">
      <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>" href="index.php">
        <i class="bi bi-speedometer2 me-2"></i>Dashboard
      </a>
      <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'parts.php' ? 'active' : '' ?>" href="parts.php">
        <i class="bi bi-box-seam me-2"></i>Pièces
      </a>
      <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'suppliers.php' ? 'active' : '' ?>" href="suppliers.php">
        <i class="bi bi-building me-2"></i>Fournisseurs
      </a>
    </nav>
  </div>
  <div class="main">
