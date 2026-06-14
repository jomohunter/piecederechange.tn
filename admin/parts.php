<?php
require 'includes/db.php';

function logQuery(string $label, float $start, string $sql = ''): void {
    $ms = round((microtime(true) - $start) * 1000, 2);
    @mkdir(__DIR__ . '/logs', 0755, true);
    file_put_contents(__DIR__ . '/logs/query.log',
        sprintf("[%s] %s — %.2fms | %s\n", date('Y-m-d H:i:s'), $label, $ms, preg_replace('/\s+/', ' ', trim($sql))),
        FILE_APPEND);
}

// ── POST: CRUD actions ────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['article_id'] ?? 0);

    if ($action === 'save') {
        $price    = (float)$_POST['price'];
        $in_stock = isset($_POST['in_stock']) ? (bool)$_POST['in_stock'] : true;
        $notes    = trim($_POST['notes'] ?? '');
        if ($price <= 0) { echo json_encode(['ok' => false, 'error' => 'Prix invalide']); exit; }
        $t = microtime(true);
        $db->prepare("
            INSERT INTO prices (article_id, price, in_stock, notes, updated_at)
            VALUES (:id, :price, :stock, :notes, NOW())
            ON CONFLICT (article_id) DO UPDATE
              SET price = :price, in_stock = :stock, notes = :notes, updated_at = NOW()
        ")->execute([':id' => $id, ':price' => $price, ':stock' => $in_stock ? 'true' : 'false', ':notes' => $notes ?: null]);
        logQuery('UPSERT price', $t);
        echo json_encode(['ok' => true, 'updated_at' => date('d/m/Y H:i')]);

    } elseif ($action === 'delete') {
        $t = microtime(true);
        $db->prepare("DELETE FROM prices WHERE article_id = :id")->execute([':id' => $id]);
        logQuery('DELETE price', $t);
        echo json_encode(['ok' => true]);

    } elseif ($action === 'get') {
        // Load full part details for CRUD modal
        $t = microtime(true);
        $row = $db->prepare("
            SELECT a.id, a.\"DataSupplierArticleNumber\" AS ref,
                   a.\"Description\", a.\"NormalizedDescription\",
                   s.\"MatchCode\" AS brand, s.id AS supplier_id,
                   p.price, p.in_stock, p.notes, p.updated_at
            FROM articles a
            JOIN suppliers s ON s.id = a.\"Supplier\"
            LEFT JOIN prices p ON p.article_id = a.id
            WHERE a.id = :id
        ");
        $row->execute([':id' => $id]);
        $data = $row->fetch();
        logQuery('GET part', $t);
        echo json_encode(['ok' => true, 'data' => $data]);
    }
    exit;
}

// ── GET ajax=1: search results ────────────────────────────────────────────
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    $q      = trim($_GET['q'] ?? '');
    $filter = $_GET['filter'] ?? 'all';
    $page   = max(1, (int)($_GET['page'] ?? 1));
    $limit  = 50;
    $offset = ($page - 1) * $limit;

    // Empty state: nothing typed AND no status filter
    if ($q === '' && $filter === 'all') {
        echo json_encode(['html' => '', 'empty' => true]);
        exit;
    }

    // Two-path search: brand (btree) vs ref/description (GIN)
    // These cannot be combined in OR without triggering a full seq scan
    $supIds  = [];
    $regex   = '';
    $params  = [];
    $useBrand = false;

    if ($q !== '') {
        $regex = '^' . preg_quote($q);
        $sup = $db->prepare("SELECT id FROM suppliers WHERE \"MatchCode\" ~* :q");
        $sup->execute([':q' => $regex]);
        $supIds = $sup->fetchAll(PDO::FETCH_COLUMN);
        $useBrand = !empty($supIds);
    }

    // Build WHERE for articles — no join-breaking OR across columns
    $where  = ["a.\"IsValid\" = true"];
    if ($q !== '') {
        if ($useBrand) {
            // Brand path: btree index on Supplier → fast
            $in      = implode(',', array_map('intval', $supIds));
            $where[] = "a.\"Supplier\" IN ($in)";
        } else {
            // Ref/description path: two GIN indexes
            $where[]    = "(a.\"DataSupplierArticleNumber\" ~* :q OR a.\"Description\" ~* :q)";
            $params[':q'] = $regex;
        }
    }
    if ($filter === 'priced')   $where[] = "p.price IS NOT NULL";
    if ($filter === 'unpriced') $where[] = "p.price IS NULL";
    if ($filter === 'stock')    $where[] = "p.in_stock = true";

    // When filtering by price/stock, the WHERE references p.* so we must join prices
    $needsPrices = in_array($filter, ['priced', 'unpriced', 'stock']);
    $pricesJoin  = $needsPrices ? "LEFT JOIN prices p ON p.article_id=a.id" : "";

    $wsql = 'WHERE ' . implode(' AND ', $where);

    // Count (10K cap trick)
    $t = microtime(true);
    $cnt = $db->prepare("SELECT COUNT(*) FROM (SELECT 1 FROM articles a $pricesJoin $wsql LIMIT 10001) c");
    $cnt->execute($params);
    $total = (int)$cnt->fetchColumn();
    logQuery('COUNT', $t);

    $total_pages = max(1, ceil(min($total, 10000) / $limit));

    $t = microtime(true);
    // CTE: filter + paginate on articles only, then join prices on the 50 result rows
    $stmt = $db->prepare("
        WITH ids AS (
            SELECT a.id, a.\"DataSupplierArticleNumber\" AS ref,
                   a.\"Description\", a.\"Supplier\"
            FROM articles a
            $pricesJoin
            $wsql
            ORDER BY a.\"Supplier\", a.id
            LIMIT $limit OFFSET $offset
        )
        SELECT ids.id, ids.ref, ids.\"Description\",
               s.\"MatchCode\" AS brand,
               p.price, p.in_stock, p.updated_at
        FROM ids
        JOIN suppliers s ON s.id = ids.\"Supplier\"
        LEFT JOIN prices p ON p.article_id = ids.id
        ORDER BY ids.\"Supplier\", ids.id
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    $dataMs = round((microtime(true) - $t) * 1000, 2);
    logQuery('SELECT', $t);

    ob_start();
    ?>
    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
      <span class="text-muted small">
        <?= $total <= 10000 ? number_format($total) : '&gt;10 000' ?> résultat<?= $total > 1 ? 's' : '' ?>
      </span>
      <?php if ($total_pages > 1): ?>
      <nav><ul class="pagination pagination-sm mb-0">
        <?php for ($i = max(1,$page-2); $i <= min($total_pages,$page+4); $i++): ?>
          <li class="page-item <?= $i===$page?'active':'' ?>">
            <a class="page-link page-btn" href="#" data-page="<?= $i ?>"><?= $i ?></a>
          </li>
        <?php endfor; ?>
      </ul></nav>
      <?php endif; ?>
    </div>
    <table class="table table-hover mb-0 align-middle">
      <thead class="table-light">
        <tr>
          <th>Référence</th><th>Marque</th><th>Description</th>
          <th>Prix</th><th>Stock</th><th>Mis à jour</th><th></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="font-monospace fw-semibold"><?= htmlspecialchars($r['ref']) ?></td>
          <td><span class="badge bg-secondary"><?= htmlspecialchars($r['brand']) ?></span></td>
          <td class="text-muted small"><?= htmlspecialchars($r['Description'] ?? '—') ?></td>
          <td>
            <?php if ($r['price'] !== null): ?>
              <span class="fw-bold text-success"><?= number_format($r['price'], 2) ?> TND</span>
            <?php else: ?>
              <span class="badge" style="background:#fee2e2;color:#991b1b">Non défini</span>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($r['price'] !== null): ?>
              <?= $r['in_stock'] ? '<span class="badge bg-success">En stock</span>' : '<span class="badge bg-warning text-dark">Épuisé</span>' ?>
            <?php else: ?>—<?php endif; ?>
          </td>
          <td class="small text-muted">
            <?= $r['updated_at'] ? date('d/m/Y H:i', strtotime($r['updated_at'])) : '—' ?>
          </td>
          <td>
            <button class="btn btn-sm btn-outline-primary btn-edit" data-id="<?= $r['id'] ?>" title="Modifier">
              <i class="bi bi-pencil"></i>
            </button>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php
    $html = ob_get_clean();
    echo json_encode(['html' => $html, 'empty' => false, 'total' => $total, 'data_ms' => $dataMs]);
    exit;
}

// ── Initial page — estimated count only ──────────────────────────────────
$estimated = $db->query("SELECT reltuples::bigint FROM pg_class WHERE relname='articles'")->fetchColumn();
require 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h4 class="fw-bold mb-0">Pièces <span class="text-muted fs-6 fw-normal">~<?= number_format($estimated) ?></span></h4>
</div>

<!-- Search bar -->
<div class="card shadow-sm p-3 mb-3">
  <div class="row g-2 align-items-end">
    <div class="col-md-6">
      <label class="form-label small text-muted mb-1">Référence, description ou marque</label>
      <input type="text" id="q" class="form-control form-control-lg"
             placeholder="Ex: OC 90, filtre huile, BOSCH…" autocomplete="off">
    </div>
    <div class="col-md-3">
      <label class="form-label small text-muted mb-1">Statut</label>
      <select id="filter" class="form-select">
        <option value="all">Tous</option>
        <option value="priced">Avec prix</option>
        <option value="unpriced">Sans prix</option>
        <option value="stock">En stock</option>
      </select>
    </div>
    <div class="col-md-3">
      <button id="btn-search" class="btn btn-primary w-100 btn-lg">
        <i class="bi bi-search me-1"></i>Rechercher
      </button>
    </div>
  </div>
</div>

<div id="timing-bar" class="text-muted small mb-2 font-monospace px-1"></div>

<div class="card shadow-sm">
  <div class="card-body p-0" id="results-wrap">
    <div id="empty-state" class="p-5 text-center text-muted">
      <i class="bi bi-search fs-1 d-block mb-3 opacity-25"></i>
      <p class="mb-1 fw-semibold">Tapez une référence ou une description</p>
      <p class="small">Ex: "OC 90", "filtre huile", "BOSCH", "NGK"…</p>
    </div>
    <div id="results-table"></div>
    <div id="loading" class="p-4 text-center d-none">
      <div class="spinner-border spinner-border-sm text-primary me-2"></div>Chargement…
    </div>
  </div>
</div>

<!-- CRUD Modal -->
<div class="modal fade" id="partModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Détail pièce</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="modal-loading" class="text-center py-4">
          <div class="spinner-border text-primary"></div>
        </div>
        <div id="modal-content" class="d-none">
          <div class="row mb-3">
            <div class="col-md-6">
              <label class="form-label small text-muted">Référence</label>
              <div id="m-ref" class="font-monospace fw-bold fs-5"></div>
            </div>
            <div class="col-md-6">
              <label class="form-label small text-muted">Marque</label>
              <div id="m-brand"></div>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label small text-muted">Description</label>
            <div id="m-desc" class="text-muted"></div>
          </div>
          <hr>
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label fw-semibold">Prix (TND) <span class="text-danger">*</span></label>
              <input type="number" id="m-price" class="form-control form-control-lg"
                     step="0.01" min="0" placeholder="0.00">
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Disponibilité</label>
              <select id="m-stock" class="form-select form-select-lg">
                <option value="1">✅ En stock</option>
                <option value="0">⚠️ Épuisé</option>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">Dernière MAJ</label>
              <div id="m-updated" class="form-control-plaintext text-muted"></div>
            </div>
          </div>
          <div class="mt-3">
            <label class="form-label fw-semibold">Notes internes</label>
            <textarea id="m-notes" class="form-control" rows="2"
                      placeholder="Notes visibles uniquement dans l'admin…"></textarea>
          </div>
          <input type="hidden" id="m-id">
        </div>
      </div>
      <div class="modal-footer justify-content-between">
        <button id="btn-delete" class="btn btn-outline-danger">
          <i class="bi bi-trash me-1"></i>Supprimer prix
        </button>
        <div>
          <button class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
          <button id="btn-save" class="btn btn-primary ms-2">
            <i class="bi bi-check-lg me-1"></i>Enregistrer
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
let currentPage = 1;
let debounceTimer;
const modal = new bootstrap.Modal(document.getElementById('partModal'));

// ── Search ────────────────────────────────────────────────────────────────
function search(page = 1) {
  currentPage = page;
  const q      = document.getElementById('q').value.trim();
  const filter = document.getElementById('filter').value;

  if (!q && filter === 'all') {
    document.getElementById('empty-state').classList.remove('d-none');
    document.getElementById('results-table').innerHTML = '';
    document.getElementById('timing-bar').innerHTML = '';
    return;
  }

  document.getElementById('empty-state').classList.add('d-none');
  document.getElementById('loading').classList.remove('d-none');
  document.getElementById('results-table').innerHTML = '';

  const t0 = performance.now();
  fetch(`parts.php?ajax=1&q=${encodeURIComponent(q)}&filter=${filter}&page=${page}`)
    .then(r => r.json())
    .then(data => {
      document.getElementById('loading').classList.add('d-none');
      document.getElementById('results-table').innerHTML = data.html || '';
      const total_ms = (performance.now() - t0).toFixed(0);
      if (!data.empty) {
        document.getElementById('timing-bar').innerHTML =
          `<i class="bi bi-clock me-1"></i>DB ${data.data_ms}ms &nbsp;|&nbsp; <strong>Total ${total_ms}ms</strong>`;
      }
      bindTable();
    });
}

document.getElementById('q').addEventListener('input', () => {
  clearTimeout(debounceTimer);
  if (document.getElementById('q').value.trim().length === 1) return; // min 2 chars
  debounceTimer = setTimeout(() => search(1), 300);
});
document.getElementById('filter').addEventListener('change', () => search(1));
document.getElementById('btn-search').addEventListener('click', () => search(1));
document.getElementById('q').addEventListener('keydown', e => { if (e.key === 'Enter') search(1); });

document.getElementById('results-table').addEventListener('click', e => {
  const p = e.target.closest('.page-btn');
  if (p) { e.preventDefault(); search(parseInt(p.dataset.page)); }
});

// ── CRUD modal ────────────────────────────────────────────────────────────
function openModal(id) {
  document.getElementById('modal-loading').classList.remove('d-none');
  document.getElementById('modal-content').classList.add('d-none');
  modal.show();

  fetch('parts.php', {
    method: 'POST',
    headers: {'Content-Type':'application/x-www-form-urlencoded'},
    body: `action=get&article_id=${id}`
  }).then(r => r.json()).then(({data}) => {
    document.getElementById('m-id').value       = data.id;
    document.getElementById('m-ref').textContent  = data.ref;
    document.getElementById('m-brand').innerHTML  = `<span class="badge bg-dark fs-6">${data.brand}</span>`;
    document.getElementById('m-desc').textContent = data.Description || data.NormalizedDescription || '—';
    document.getElementById('m-price').value      = data.price || '';
    document.getElementById('m-stock').value      = data.in_stock === false ? '0' : '1';
    document.getElementById('m-notes').value      = data.notes || '';
    document.getElementById('m-updated').textContent = data.updated_at
      ? new Date(data.updated_at).toLocaleString('fr-FR') : 'Jamais';
    document.getElementById('btn-delete').style.display = data.price ? '' : 'none';
    document.getElementById('modal-loading').classList.add('d-none');
    document.getElementById('modal-content').classList.remove('d-none');
  });
}

document.getElementById('btn-save').addEventListener('click', () => {
  const id    = document.getElementById('m-id').value;
  const price = parseFloat(document.getElementById('m-price').value);
  if (!price || price <= 0) {
    document.getElementById('m-price').classList.add('is-invalid');
    return;
  }
  document.getElementById('m-price').classList.remove('is-invalid');

  fetch('parts.php', {
    method: 'POST',
    headers: {'Content-Type':'application/x-www-form-urlencoded'},
    body: new URLSearchParams({
      action:     'save',
      article_id: id,
      price:      price,
      in_stock:   document.getElementById('m-stock').value,
      notes:      document.getElementById('m-notes').value
    })
  }).then(r => r.json()).then(d => {
    if (d.ok) { modal.hide(); search(currentPage); }
  });
});

document.getElementById('btn-delete').addEventListener('click', () => {
  if (!confirm('Supprimer le prix de cette pièce ?')) return;
  const id = document.getElementById('m-id').value;
  fetch('parts.php', {
    method: 'POST',
    headers: {'Content-Type':'application/x-www-form-urlencoded'},
    body: `action=delete&article_id=${id}`
  }).then(r => r.json()).then(d => {
    if (d.ok) { modal.hide(); search(currentPage); }
  });
});

function bindTable() {
  document.querySelectorAll('.btn-edit').forEach(btn => {
    btn.onclick = () => openModal(btn.dataset.id);
  });
}

// Pre-fill from URL params (e.g. Tarifer link from suppliers page)
(function() {
  const p = new URLSearchParams(location.search);
  if (p.get('q')) document.getElementById('q').value = p.get('q');
  if (p.get('filter') && p.get('filter') !== 'all') document.getElementById('filter').value = p.get('filter');
  if (p.get('q') || (p.get('filter') && p.get('filter') !== 'all')) search(1);
})();

// Load brands into datalist after paint
requestIdleCallback(() => {
  fetch('api/brands.php').then(r => r.json()).then(brands => {
    const dl = document.createElement('datalist');
    dl.id = 'brand-list';
    dl.innerHTML = brands.map(b => `<option value="${b}">`).join('');
    document.getElementById('q').setAttribute('list','brand-list');
    document.body.appendChild(dl);
  });
});
</script>

<?php require 'includes/footer.php'; ?>
