<?php

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_admin();


$pdo = get_db();
$categories = ['Compte','Paiement','Transport','Livraison','Marchand','Chauffeur','Autre'];


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $id        = (int)($_POST['id'] ?? 0);
        $categorie = in_array($_POST['categorie'] ?? '', $categories) ? $_POST['categorie'] : 'Autre';
        $question  = trim($_POST['question'] ?? '');
        $reponse   = trim($_POST['reponse'] ?? '');
        $ordre     = (int)($_POST['ordre'] ?? 0);

        if ($question !== '' && $reponse !== '') {
            if ($action === 'create') {
                $stmt = $pdo->prepare(
                    "INSERT INTO faq (categorie, question, reponse, ordre) VALUES (?, ?, ?, ?)"
                );
                $stmt->execute([$categorie, $question, $reponse, $ordre]);
                flash_set('success', 'Question ajoutée.');
            } else {
                $stmt = $pdo->prepare(
                    "UPDATE faq SET categorie=?, question=?, reponse=?, ordre=? WHERE id=?"
                );
                $stmt->execute([$categorie, $question, $reponse, $ordre, $id]);
                flash_set('success', 'Question mise à jour.');
            }
        }
    } elseif ($action === 'toggle_statut') {
        $id = (int)($_POST['id'] ?? 0);
        // Correction du IF SQL pour le changement de statut
        $pdo->prepare("UPDATE faq SET statut = IF(statut='publie', 'masque', 'publie') WHERE id=?")->execute([$id]);
        flash_set('success', 'Statut modifié.');
        
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM faq WHERE id=?")->execute([$id]);
        flash_set('success', 'Question supprimée.');
    }
    redirect(BASE_URL . '/admin/faqs.php');
}


$edit_id = (int)($_GET['edit'] ?? 0);
$faq_edit = null;
if ($edit_id) {
    $stmt = $pdo->prepare("SELECT * FROM faq WHERE id = ?");
    $stmt->execute([$edit_id]);
    $faq_edit = $stmt->fetch();
}


$stmt = $pdo->query("SELECT * FROM faq ORDER BY categorie, ordre ASC");
$all_faq = $stmt->fetchAll();
$par_categorie = [];
foreach ($all_faq as $f) {
    $par_categorie[$f['categorie']][] = $f;
}

$flash = flash_get();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" href="<?= BASE_URL ?>/assets/img/logo-monkapi.jpeg">
  <title>FAQ — Admin MonKapi</title>
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
</head>
<body class="admin-body">
  <?php include __DIR__ . '/partials/admin-nav.php'; ?>

  <main class="admin-main">
    <h1>Gestion de la FAQ</h1>

    <?php if ($flash): ?>
      <div class="alert alert--<?= h($flash['type']) ?>"><?= h($flash['message']) ?></div>
    <?php endif; ?>

    <!-- Formulaire création / édition -->
    <section class="admin-card">
      <h2 class="fa-solid fa-pen-to-square"><?= $faq_edit ?' Modifier la question' : '+ Ajouter une question' ?></h2>
      <form method="post" class="form">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="<?= $faq_edit ? 'update' : 'create' ?>">
        <?php if ($faq_edit): ?><input type="hidden" name="id" value="<?= $faq_edit['id'] ?>"><?php endif; ?>

        <div class="form__row">
          <div class="form__group">
            <label>Catégorie</label>
            <select name="categorie">
              <?php foreach ($categories as $cat): ?>
                <option value="<?= h($cat) ?>" <?= ($faq_edit['categorie'] ?? '')===$cat ? 'selected' : '' ?>><?= h($cat) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form__group">
            <label>Ordre d'affichage</label>
            <input type="number" name="ordre" value="<?= h((string)($faq_edit['ordre'] ?? 0)) ?>">
          </div>
        </div>

        <div class="form__group">
          <label>Question</label>
          <input type="text" name="question" required value="<?= h($faq_edit['question'] ?? '') ?>">
        </div>

        <div class="form__group">
          <label>Réponse</label>
          <textarea name="reponse" rows="4" required><?= h($faq_edit['reponse'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="btn btn--primary"><?= $faq_edit ? 'Enregistrer les modifications' : 'Ajouter la question' ?></button>
        <?php if ($faq_edit): ?><a href="<?= BASE_URL ?>/admin/faqs.php" class="btn btn--ghost">Annuler</a><?php endif; ?>
      </form>
    </section>

    <!-- Liste par catégorie -->
    <?php foreach ($categories as $cat): ?>
      <?php if (!empty($par_categorie[$cat])): ?>
        <section class="admin-card">
          <h2><?= h($cat) ?></h2>
          <table class="admin-table">
            <thead><tr><th>Ordre</th><th>Question</th><th>Statut</th><th><i class="fa-solid fa-thumbs-up"></i> / <i class="fa-solid fa-thumbs-down"></i></th><th>Actions</th></tr></thead>
            <tbody>
              <?php foreach ($par_categorie[$cat] as $f): ?>
                <tr>
                  <td><?= $f['ordre'] ?></td>
                  <td><?= h($f['question']) ?></td>
                  <td><span class="badge <?= $f['statut']==='publie' ? 'badge--green' : 'badge--grey' ?>"><?= $f['statut']==='publie' ? 'Publiée' : 'Masquée' ?></span></td>
                  <td><?= $f['utile_oui'] ?> / <?= $f['utile_non'] ?></td>
                  <td class="admin-table__actions">
                    <a href="<?= BASE_URL ?>/admin/faqs.php?edit=<?= $f['id'] ?>" class="btn btn--ghost btn--sm" >
                       <i class='fa-solid fa-pen-to-square'></i>

                    </a>
                    <form method="post" style="display:inline">
                      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                      <input type="hidden" name="action" value="toggle_statut">
                      <input type="hidden" name="id" value="<?= $f['id'] ?>">
                      <button type="submit" class="btn btn--ghost btn--sm"><?= $f['statut']==='publie' ? '<i class="fa-solid fa-eye-slash"></i>' : '<i class="fa-solid fa-eye"></i>' ?></button>
                    </form>
                    <form method="post" style="display:inline" onsubmit="return confirm('Supprimer cette question ?');">
                      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= $f['id'] ?>">
                      <button type="submit" class="btn btn--danger btn--sm"><i class="fa-solid fa-trash"></i></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </section>
      <?php endif; ?>
    <?php endforeach; ?>
  </main>
</body>
</html>
