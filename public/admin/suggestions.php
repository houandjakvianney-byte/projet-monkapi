<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_admin();


$pdo = get_db();
$statuts = ['recue','a_letude','prevue','realisee','refusee'];

// --- Export CSV ---
if (($_GET['export'] ?? '') === 'csv') {
    $stmt = $pdo->query("SELECT id, titre, categorie, votes, statut, moderation, created_at FROM suggestions ORDER BY id");
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="suggestions_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID','Titre','Catégorie','Votes','Statut','Modération','Créée le']);
    while ($row = $stmt->fetch()) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

// --- Actions : changer statut / réponse / modération 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id     = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'update') {
        $statut = in_array($_POST['statut'] ?? '', $statuts) ? $_POST['statut'] : 'recue';
        $reponse = trim($_POST['reponse_officielle'] ?? '');
        $stmt = $pdo->prepare(
            "UPDATE suggestions SET statut = ?, reponse_officielle = ? WHERE id = ?"
        );
        $stmt->execute([$statut, $reponse !== '' ? $reponse : null, $id]);
        flash_set('success', 'Suggestion mise à jour.');
    } elseif ($action === 'toggle_moderation') {
        $stmt = $pdo->prepare(
            "UPDATE suggestions SET moderation = IF(moderation='publie','masque','publie') WHERE id = ?"
        );
        $stmt->execute([$id]);
        flash_set('success', 'Statut de modération modifié.');
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM suggestions WHERE id = ?")->execute([$id]);
        flash_set('success', 'Suggestion supprimée.');
    }
    redirect(BASE_URL . '/admin/suggestions.php' . (isset($_GET['statut']) ? '?statut=' . urlencode($_GET['statut']) : ''));
}

// --- Filtre ---
$filtre_statut = $_GET['statut'] ?? '';
$where = [];
$params = [];
if (in_array($filtre_statut, $statuts)) {
    $where[] = 'statut = ?';
    $params[] = $filtre_statut;
}
$sql = "SELECT * FROM suggestions" . (!empty($where) ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$suggestions = $stmt->fetchAll();

$flash = flash_get();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" href="<?= BASE_URL ?>/assets/img/logo-monkapi.jpeg">
  <title>Suggestions — Admin MonKapi</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
</head>
<body class="admin-body">
  <?php include __DIR__ . '/partials/admin-nav.php'; ?>

  <main class="admin-main">
    <div class="admin-main__header">
      <h1>Gestion des suggestions</h1>
      <a href="<?= BASE_URL ?>/admin/suggestions.php?export=csv<?= $filtre_statut ? '&statut='.urlencode($filtre_statut) : '' ?>" class="btn btn--ghost"><i class="fa-solid fa-file-csv"></i> Export CSV</a>
    </div>

    <?php if ($flash): ?>
      <div class="alert alert--<?= h($flash['type']) ?>"><?= h($flash['message']) ?></div>
    <?php endif; ?>

    <div class="admin-filters">
      <a href="<?= BASE_URL ?>/admin/suggestions.php" class="cat-pill <?= $filtre_statut===''?'is-active':'' ?>">Toutes</a>
      <?php foreach ($statuts as $s): ?>
        <a href="<?= BASE_URL ?>/admin/suggestions.php?statut=<?= $s ?>" class="cat-pill <?= $filtre_statut===$s?'is-active':'' ?>"><?= statut_label($s) ?></a>
      <?php endforeach; ?>
    </div>

    <div class="admin-suggestions-list">
      <?php foreach ($suggestions as $s): ?>
        <details class="admin-suggestion-item">
          <summary>
            <span class="badge <?= statut_class($s['statut']) ?>"><?= statut_label($s['statut']) ?></span>
            <strong><?= h($s['titre']) ?></strong>
            <span class="muted"><?= h($s['categorie']) ?> · <?= $s['votes'] ?> votes · <?= $s['moderation']==='masque' ? '<i class="fa-solid fa-eye-slash"></i> masquée' : '' ?></span>
          </summary>

          <div class="admin-suggestion-item__body">
            <p><?= nl2br(h($s['description'])) ?></p>

            <form method="post" class="form form--inline">
              <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="id" value="<?= $s['id'] ?>">

              <div class="form__group">
                <label>Statut</label>
                <select name="statut">
                  <?php foreach ($statuts as $st): ?>
                    <option value="<?= $st ?>" <?= $s['statut']===$st?'selected':'' ?>><?= statut_label($st) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="form__group">
                <label>Réponse officielle</label>
                <textarea name="reponse_officielle" rows="2"><?= h($s['reponse_officielle'] ?? '') ?></textarea>
              </div>

              <button type="submit" class="btn btn--primary btn--sm">Enregistrer</button>
            </form>

            <div class="admin-suggestion-item__actions">
              <form method="post">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="toggle_moderation">
                <input type="hidden" name="id" value="<?= $s['id'] ?>">
                <button type="submit" class="btn btn--ghost btn--sm">
                  <?= $s['moderation']==='publie' ? '<i class="fa-solid fa-eye-slash"></i> Masquer' : '<i class="fa-solid fa-eye"></i> Republier' ?>
                </button>
              </form>
              <form method="post" onsubmit="return confirm('Supprimer définitivement cette suggestion ?');">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $s['id'] ?>">
                <button type="submit" class="btn btn--danger btn--sm">???? Supprimer</button>
              </form>
            </div>
          </div>
        </details>
      <?php endforeach; ?>

      <?php if (empty($suggestions)): ?>
        <p class="empty-state">Aucune suggestion pour ce filtre.</p>
      <?php endif; ?>
    </div>
  </main>
</body>
</html>
