<?php

session_start();
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$pdo = get_db();


$stmt = $pdo->query("
    SELECT categorie, COUNT(*) as nb_questions 
    FROM faq 
    WHERE statut = 'publie' 
    GROUP BY categorie 
    ORDER BY categorie
");
$categories = $stmt->fetchAll();


$icones = [
    'Compte'    => 'fa-user-circle',
    'Transport' => 'fa-car',
    'Livraison' => 'fa-box',
    'Paiement'  => 'fa-credit-card',
    'Marchand'  => 'fa-store',
    'Chauffeur' => 'fa-id-card',
    'Autre'     => 'fa-ellipsis-h'
];


$stmt = $pdo->query("SELECT * FROM faq WHERE statut = 'publie' ORDER BY (utile_oui + utile_non) DESC, utile_oui DESC LIMIT 5");
$top_faqs = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" href="<?= BASE_URL ?>/assets/img/logo-monkapi.jpeg">
  <title>Centre d'aide — MonKapi Communauté</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
  <link rel="stylesheet" href="https:">
</head>
 
  <?php include __DIR__ . '/../partials/header.php'; ?>

  <div class="page-hero page-hero--gradient">
    <div class="container">
      <h1>
        <i style="color: var(--color-primary); margin-right: 10px;"></i>
        Comment pouvons-nous vous aider ?
      </h1>
      <p style="margin-bottom: 30px;">Recherchez dans notre base de connaissances ou parcourez les catégories.</p>
      
      <form action="<?= BASE_URL ?>/aide/recherche.php" method="get" class="search-form">
        <input type="search" name="q" class="search-form__input" placeholder="Ex: Comment changer mon mot de passe ?" required>
        <button type="submit" class="btn btn--primary">
          <i class="fas fa-search"></i> Rechercher
        </button>
      </form>
    </div>
  </div>

  <main class="container">
    
    <div class="categories-grid">
      <?php foreach ($categories as $cat): ?>
        <a href="<?= BASE_URL ?>/aide/categorie.php?nom=<?= urlencode($cat['categorie']) ?>" class="categorie-card">
          <span class="categorie-card__icone">
            <i class="fas <?= $icones[$cat['categorie']] ?? 'fa-question-circle' ?>"></i>
          </span>
          <span class="categorie-card__nom"><?= h($cat['categorie']) ?></span>
          <span class="categorie-card__count">
            <?= $cat['nb_questions'] ?> article<?= $cat['nb_questions'] > 1 ? 's' : '' ?>
          </span>
        </a>
      <?php endforeach; ?>
    </div>

    <?php if ($top_faqs): ?>
      <section class="faq-section container--narrow">
        <h2 class="section-title">
          <i class="fas fa-fire" style="color: var(--color-primary); margin-right: 8px;"></i>
          Questions fréquentes
        </h2>
        <div class="accordion" id="faq-accordion">
          <?php foreach ($top_faqs as $faq): ?>
            <div class="accordion__item">
              <button class="accordion__trigger" aria-expanded="false" 
                      aria-controls="faq-<?= $faq['id'] ?>" id="btn-<?= $faq['id'] ?>">
                <span class="accordion__trigger-text">
                  <?php if (!empty($faq['categorie']) && isset($icones[$faq['categorie']])): ?>
                    <span class="accordion__badge">
                      <i class="fas <?= $icones[$faq['categorie']] ?>"></i>
                      <?= h($faq['categorie']) ?>
                    </span>
                  <?php endif; ?>
                  <?= h($faq['question']) ?>
                </span>
                <span class="accordion__icon">
                  <i class="fas fa-chevron-down"></i>
                </span>
              </button>
              
              <div class="accordion__body" id="faq-<?= $faq['id'] ?>" role="region" aria-labelledby="btn-<?= $faq['id'] ?>">
                <div class="accordion__content"><?= nl2br(h($faq['reponse'])) ?></div>
                <?php include __DIR__ . '/../partials/faq-feedback.php'; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

  </main>

  <?php include __DIR__ . '/../partials/footer.php'; ?>
  <script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>