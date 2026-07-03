<?php 

session_start();
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = get_db();
$categorie_nom = $_GET['nom'] ?? '';

// Récupérer les FAQs de cette catégorie
$stmt = $pdo->prepare("SELECT * FROM faq WHERE categorie = ? AND statut = 'publie' ORDER BY id ASC");
$stmt->execute([$categorie_nom]);
$faqs = $stmt->fetchAll();

$icones = [
    'Compte'    => '<i class="fa-solid fa-user"></i>',
    'Transport' => '<i class="fa-solid fa-car"></i>',
    'Livraison' => '<i class="fa-solid fa-box"></i>',
    'Paiement'  => '<i class="fa-solid fa-credit-card"></i>',
    'Marchand'  => '<i class="fa-solid fa-store"></i>',
    'Autre'     => '<i class="fa-solid fa-gear"></i>'
];
$icone = $icones[$categorie_nom] ?? '<i class="fa-solid fa-id-card"></i>';

if (empty($faqs) && empty($categorie_nom)) {
    redirect(BASE_URL . '/aide/');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" href="<?= BASE_URL ?>/assets/img/logo-monkapi.jpeg">
  <title>Aide : <?= h($categorie_nom) ?> — MonKapi Communauté</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
  <?php include __DIR__ . '/../partials/header.php'; ?>

  <div class="page-hero page-hero--compact">
    <div class="container container--narrow">
      <span class="categorie-icone-large"><?= $icone ?></span>
      <h1><?= h($categorie_nom) ?></h1>
      <p>Retrouvez toutes les réponses concernant cette catégorie.</p>
    </div>
  </div>

  <main class="container container--narrow">
    <a href="<?= BASE_URL ?>/aide/index.php" class="back-link">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      Retour au centre d'aide
    </a>

    <?php if (empty($faqs)): ?>
      <div class="empty-state">
        <span class="empty-state__icon"><i class="fa-solid fa-folder-open"></i></span>
        <p>Aucune question trouvée dans cette catégorie.</p>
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
