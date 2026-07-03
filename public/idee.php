<?php

session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = get_db();
$id  = (int)($_GET['id'] ?? 0);


$stmt = $pdo->prepare("SELECT * FROM suggestions WHERE id = ? AND moderation = 'publie'");
$stmt->execute([$id]);
$idee = $stmt->fetch();

if (!$idee) {
    http_response_code(404);
    require __DIR__ . '/partials/header.php';
    echo '<main class="container container--narrow"><div class="empty-state"><span class="empty-state__icon"><i class="fa-solid fa-face-frown"></i></span><p>Idée introuvable.<br><a href="<?= BASE_URL ?>/">Retour aux idées</a></p></div></main>';
    require __DIR__ . '/partials/footer.php';
    exit;
}

$ip_hash = get_ip_hash();


$stmt = $pdo->prepare("SELECT id FROM votes WHERE suggestion_id = ? AND ip_hash = ?");
$stmt->execute([$id, $ip_hash]);
$deja_vote = (bool)$stmt->fetch();


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'voter') {
    csrf_verify();
    if (!$deja_vote) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO votes (suggestion_id, ip_hash) VALUES (?, ?)")
                ->execute([$id, $ip_hash]);
            $pdo->prepare("UPDATE suggestions SET votes = votes + 1 WHERE id = ?")
                ->execute([$id]);
            $pdo->commit();
            $deja_vote = true;
            $idee['votes']++;
            flash_set('success', 'Votre vote a bien été pris en compte !');
        } catch (PDOException $e) {
            $pdo->rollBack();
            
        }
    }
    redirect(BASE_URL . '/idee.php?id=' . $id);
}

$flash = flash_get();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($idee['titre']) ?> — MonKapi Communauté</title>
  <link rel="icon" href="<?= BASE_URL ?>/assets/img/logo-monkapi.jpeg">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
  <?php include __DIR__ . '/partials/header.php'; ?>

  <main class="container container--narrow">
    <a href="<?= BASE_URL ?>#search-form" class="back-link">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      Retour aux idées
    </a>

    <?php if ($flash): ?>
      <div class="alert alert--<?= h($flash['type']) ?>">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;margin-top:1px"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
        <?= h($flash['message']) ?>
      </div>
    <?php endif; ?>

    <article class="idee-detail">
      <header class="idee-detail__header">
        <span class="badge <?= statut_class($idee['statut']) ?>"><?= statut_label($idee['statut']) ?></span>
        <span class="idee-detail__categorie"><?= h($idee['categorie']) ?></span>
      </header>

      <h1 class="idee-detail__titre"><?= h($idee['titre']) ?></h1>
      <p class="idee-detail__meta">Proposée le <?= date_fr($idee['created_at']) ?></p>
      
      <div class="idee-detail__description"><?= nl2br(h($idee['description'])) ?></div>

      <!-- Bloc vote -->
      <div class="vote-bloc">
        <span class="vote-bloc__count"><?= $idee['votes'] ?> vote<?= $idee['votes'] > 1 ? 's' : '' ?></span>
        <?php if ($deja_vote): ?>
          <button class="btn btn--voted" disabled>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"></path></svg>
            Vous avez voté
          </button>
        <?php else: ?>
          <form method="post">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" value="voter">
            <button type="submit" class="btn btn--primary">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"></path></svg>
              Voter pour cette idée
            </button>
          </form>
        <?php endif; ?>
      </div>

      <!-- Réponse officielle MonKapi -->
      <?php if (!empty($idee['reponse_officielle'])): ?>
        <div class="reponse-officielle">
          <h3><i class="fa-solid fa-comment-dots"></i> Réponse de MonKapi</h3>
          <p><?= nl2br(h($idee['reponse_officielle'])) ?></p>
        </div>
      <?php endif; ?>
    </article>
  </main>

  <?php include __DIR__ . '/partials/footer.php'; ?>
</body>
</html>
