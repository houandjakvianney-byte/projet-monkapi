<?php

session_start();
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = get_db();
$q = $_GET['q'] ?? '';

// Récupérer les FAQs correspondant à la recherche
$faqs = [];
if (!empty($q)) {
    $stmt = $pdo->prepare("SELECT * FROM faq WHERE statut = 'publie' AND (question LIKE ? OR reponse LIKE ?) ORDER BY id ASC");
    $searchTerm = '%' . $q . '%';
    $stmt->execute([$searchTerm, $searchTerm]);
    $faqs = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" href="<?= BASE_URL ?>/assets/img/logo-monkapi.jpeg">
  <title>Recherche : <?= h($q) ?> — MonKapi Communauté</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
  <?php include __DIR__ . '/../partials/header.php'; ?>

  <div class="page-hero page-hero--compact">
    <div class="container container--narrow">
      <span class="categorie-icone-large"><i class="fa-solid fa-magnifying-glass"></i></span>
      <h1>Résultats pour "<?= h($q) ?>"</h1>
      <p><?= count($faqs) ?> résultat(s) trouvé(s).</p>
    </div>
  </div>

  <main class="container container--narrow">
    <a href="<?= BASE_URL ?>/aide/index.php" class="back-link">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      Retour au centre d'aide
    </a>

    <?php if (empty($faqs)): ?>
      <div class="empty-state">
        <span class="empty-state__icon"><i class="fa-solid fa-face-sad-tear"></i></span>
        <p>Aucune réponse trouvée pour cette recherche.</p>
      </div>
    <?php else: ?>
      <div class="accordion" id="faq-accordion">
        <?php foreach ($faqs as $index => $faq): ?>
          <div class="accordion__item">
            <button class="accordion__trigger" aria-expanded="false" aria-controls="faq-<?= $faq['id'] ?>" id="btn-<?= $faq['id'] ?>">
              <?= h($faq['question']) ?>
              <span class="accordion__icon">+</span>
            </button>
            <div class="accordion__body" id="faq-<?= $faq['id'] ?>" role="region" aria-labelledby="btn-<?= $faq['id'] ?>">
              <div class="accordion__content">
                <?= nl2br(h($faq['reponse'])) ?>
                <?php include __DIR__ . '/../partials/faq-feedback.php'; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="categorie-footer-cta">
      <p>Vous n'avez pas trouvé la réponse à votre question ?</p>
      <a href="<?= BASE_URL ?>/nouvelle-idee.php" class="btn btn--outline-primary">Suggérer une idée d'amélioration</a>
    </div>
  </main>

  <?php include __DIR__ . '/../partials/footer.php'; ?>
  <script src="<?= BASE_URL ?>/assets/js/main.js?v=<?= time() ?>"></script>
</body>
</html>
