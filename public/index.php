<?php


session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = get_db();


$limites_valides = [10, 30, 60, 100];
$par_page = isset($_GET['limit']) && in_array((int)$_GET['limit'], $limites_valides) ? (int)$_GET['limit'] : 10;

$page_actuelle = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page_actuelle - 1) * $par_page;


$tri       = in_array($_GET['tri'] ?? '', ['votes','recent','statut']) ? $_GET['tri'] : 'votes';
$categorie = $_GET['categorie'] ?? '';
$q         = $_GET['q'] ?? ''; 
$categories_valides = ['App','Paiement','Transport','Livraison','Marchand','Autre'];


$where  = ["moderation = 'publie'"];
$params = [];


if ($categorie && in_array($categorie, $categories_valides)) {
    $where[]  = 'categorie = ?';
    $params[] = $categorie;
}


if (!empty($q)) {
    $where[]  = '(titre LIKE ? OR description LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}

$order = match($tri) {
    'recent' => 'created_at DESC',
    'statut' => 'statut ASC, votes DESC',
    default  => 'votes DESC',
};


$sql_count = 'SELECT COUNT(*) FROM suggestions WHERE ' . implode(' AND ', $where);
$stmt_count = $pdo->prepare($sql_count);
$stmt_count->execute($params);
$total_idees = $stmt_count->fetchColumn();
$total_pages = ceil($total_idees / $par_page);


$sql   = 'SELECT * FROM suggestions WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $order . ' LIMIT ' . $par_page . ' OFFSET ' . $offset;
$stmt  = $pdo->prepare($sql);
$stmt->execute($params);
$idees = $stmt->fetchAll();


$row_stats = $pdo->query("SELECT COUNT(*) as total, COALESCE(SUM(votes),0) as total_votes FROM suggestions WHERE moderation='publie'")->fetch();

$flash = flash_get();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Boîte à idées — MonKapi Communauté</title>
  <meta name="description" content="Proposez vos idées pour améliorer MonKapi et votez pour celles qui vous plaisent. Vos suggestions façonnent l'avenir de l'application.">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
  <link rel="icon" href="<?= BASE_URL ?>/assets/img/logo-monkapi.jpeg">

</head>

<body>
<?php include __DIR__ . '/partials/header.php'; ?>  

  <div class="page-hero page-hero--gradient">
    <div class="container">
      <h1><i class="fa-solid fa-lightbulb"></i> Boîte à idées</h1>
      <p>Vos suggestions façonnent l'avenir de MonKapi.<br>Proposez, votez, suivez l'avancement.</p>
      <a href="<?= BASE_URL ?>/nouvelle-idee.php" class="btn btn--primary" style="margin-bottom:24px"><i class="fa-solid fa-plus" style="color: rgb(255, 255, 255);"></i> Proposer une idée</a><br>

      <div class="hero-stats">
        <div class="hero-stat">
          <span class="hero-stat__value"><?= number_format($row_stats['total']) ?></span>
          <span class="hero-stat__label">Idées soumises</span>
        </div>
        <div class="hero-stat">
          <span class="hero-stat__value"><?= number_format($row_stats['total_votes']) ?></span>
          <span class="hero-stat__label">Votes exprimés</span>
        </div>
      </div>
    </div>
  </div>
  
<style>
  .bandeau {
    background: #0F1419;
    border-top: 1px solid rgba(255, 107, 0, 0.2);
    border-bottom: 1px solid rgba(255, 107, 0, 0.2);
    padding: 20px 0;
    overflow: hidden;
    position: relative;
  }

  .bandeau::before,
  .bandeau::after {
    content: '';
    position: absolute;
    top: 0;
    bottom: 0;
    width: 100px;
    z-index: 2;
    pointer-events: none;
  }

  .bandeau::before {
    left: 0;
    background: linear-gradient(to right, #0F1419, transparent);
  }

  .bandeau::after {
    right: 0;
    background: linear-gradient(to left, #0F1419, transparent);
  }

  .marquee {
    display: flex;
    overflow: hidden;
    gap: 3rem;
  }

  .marquee-content {
    display: flex;
    gap: 3rem;
    animation: scroll 30s linear infinite;
    flex-shrink: 0;
  }

  .marquee-content span {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: rgba(255, 255, 255, 0.6);
    font-family: 'Inter', sans-serif;
    font-weight: 700;
    font-size: 1.5rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    white-space: nowrap;
    transition: color 0.3s ease;
  }

  .marquee-content span:hover {
    color: rgba(255, 255, 255, 1);
  }

  .marquee-content span i {
    color: #FF6B00;
    font-size: 1.5rem;
  }

  @keyframes scroll {
    from { transform: translateX(0); }
    to { transform: translateX(-100%); }
  }

  @media (max-width: 768px) {
    .marquee-content span { font-size: 1.125rem; }
    .marquee-content span i { font-size: 1.125rem; }
  }
</style>

<div class="bandeau">
  <div class="marquee">
    <div class="marquee-content">
      <span><i class="fas fa-bolt"></i>Transport</span>
      <span><i class="fas fa-box"></i>Livraison</span>
      <span><i class="fas fa-credit-card"></i>Paiement</span>
      <span><i class="fas fa-store"></i>E-commerce</span>
      <span><i class="fas fa-utensils"></i>E-food</span>
      <span><i class="fas fa-heart"></i>Services</span>
    </div>
    <div class="marquee-content">
      <span><i class="fas fa-bolt"></i>Transport</span>
      <span><i class="fas fa-box"></i>Livraison</span>
      <span><i class="fas fa-credit-card"></i>Paiement</span>
      <span><i class="fas fa-store"></i>E-commerce</span>
      <span><i class="fas fa-utensils"></i>E-food</span>
      <span><i class="fas fa-heart"></i>Services</span>
    </div>
  </div>
</div>

<style>
  .font-display {
    font-family: 'Space Grotesk', sans-serif;
    letter-spacing: -0.02em;
  }

  .section-how {
    padding: 6rem 1rem;
    background: #ffffff;
    position: relative;
  }

  @media (min-width: 1024px) {
    .section-how { padding: 8rem 2rem; }
  }

  .section-how .container {
    max-width: 1200px;
    margin: 0 auto;
  }

  .section-how .header {
    text-align: center;
    max-width: 720px;
    margin: 0 auto 4rem;
  }

  .section-how .eyebrow {
    display: inline-block;
    color: #FF6B00;
    font-weight: 700;
    font-size: 0.75rem;
    letter-spacing: 0.2em;
    text-transform: uppercase;
    margin-bottom: 1rem;
  }

  .section-how h2 {
    font-family: 'Space Grotesk', sans-serif;
    font-size: clamp(2rem, 5vw, 3rem);
    font-weight: 700;
    line-height: 1.1;
    margin-bottom: 1.5rem;
    color: #0F1419;
  }

  .section-how .gradient-text {
    background: linear-gradient(135deg, #fff6f0 0%, #51448a 50%, #d67513 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
  }

  .section-how .steps-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 1.5rem;
    max-width: 1100px;
    margin: 0 auto;
  }

  @media (min-width: 768px) {
    .section-how .steps-grid {
      grid-template-columns: repeat(3, 1fr);
      gap: 2rem;
    }
  }

  .section-how .step-card {
    position: relative;
    background: linear-gradient(135deg, #cfc9c3 0%, #87819c 100%);
    padding: 2rem;
    border-radius: 1.5rem;
    border: 1px solid #FFE4CC;
    height: 100%;
    transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275), box-shadow 0.4s ease;
  }

  .section-how .step-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 20px 40px -15px rgba(255, 107, 0, 0.25);
  }

  .section-how .step-number {
    width: 3.5rem;
    height: 3.5rem;
    background: linear-gradient(135deg, #FF6B00, #E55A00);
    border-radius: 1rem;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-family: 'Space Grotesk', sans-serif;
    font-weight: 700;
    font-size: 1.5rem;
    margin-bottom: 1.5rem;
    box-shadow: 0 10px 20px -5px rgba(255, 107, 0, 0.4);
    position: relative;
  }

  .section-how .step-number::after {
    content: '';
    position: absolute;
    inset: -4px;
    border-radius: 1.25rem;
    background: linear-gradient(135deg, #FF6B00, #E55A00);
    opacity: 0.2;
    z-index: -1;
    animation: pulse 2.5s ease-in-out infinite;
  }

  @keyframes pulse {
    0%, 100% { transform: scale(1); opacity: 0.2; }
    50% { transform: scale(1.15); opacity: 0; }
  }

  .section-how .step-title {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 1.5rem;
    font-weight: 700;
    margin-bottom: 0.75rem;
    color: #0F1419;
  }

  .section-how .step-desc {
    color: #0d0d0e;
    line-height: 1.6;
    font-size: 1rem;
  }

  .section-how .step-card::before {
    content: '';
    position: absolute;
    top: -40px;
    right: -40px;
    width: 140px;
    height: 140px;
    background: radial-gradient(circle, rgba(255, 107, 0, 0.15) 0%, transparent 70%);
    border-radius: 50%;
    pointer-events: none;
    transition: transform 0.6s ease;
  }

  .section-how .step-card:hover::before { transform: scale(1.3); }

  @media (min-width: 768px) {
    .section-how .step-card:not(:last-child)::after {
      content: '';
      position: absolute;
      top: 3.5rem;
      right: -1.25rem;
      width: 2.5rem;
      height: 2px;
      background: linear-gradient(to right, #FF6B00, transparent);
      z-index: 1;
    }
  }
</style>

<section class="section-how">
  <div class="container">
    <div class="header">
      <span class="eyebrow">Comment ça marche</span>
      <h2>Simple. Rapide. <span class="gradient-text">Impactant.</span></h2>
    </div>

    <div class="steps-grid">
      <div class="step-card">
        <div class="step-number">1</div>
        <h3 class="step-title">Proposez</h3>
        <p class="step-desc">
          Décrivez votre idée en quelques mots. Titre, description, catégorie. C'est anonyme et rapide.
        </p>
      </div>

      <div class="step-card">
        <div class="step-number">2</div>
        <h3 class="step-title">Votez</h3>
        <p class="step-desc">
          Soutenez les idées qui vous parlent. Un vote par appareil pour garantir l'équité.
        </p>
      </div>

      <div class="step-card">
        <div class="step-number">3</div>
        <h3 class="step-title">Évoluez</h3>
        <p class="step-desc">
          L'équipe MonKapi étudie, planifie et réalise. Suivez le statut de chaque idée.
        </p>
      </div>
    </div>
  </div>
</section>

  <main class="container" style="margin-top:36px">

    <?php if ($flash): ?>
      <div class="alert alert--<?= h($flash['type']) ?>"><?= h($flash['message']) ?></div>
    <?php endif; ?>

    <form method="get" action="" class="filters-search-form" id="filter-form" onsubmit="saveScrollPosition()">
      <div style="display: flex; flex-wrap: wrap; gap: 15px; align-items: flex-end; margin-bottom: 20px;">
        
        <div class="filters__group">
          <label for="tri-select">Trier par :</label>
          <select id="tri-select" name="tri" onchange="submitWithScroll(this)">
            <option value="votes"  <?= $tri==='votes'  ? 'selected' : '' ?>>Plus votées</option>
            <option value="recent" <?= $tri==='recent' ? 'selected' : '' ?>>Plus récentes</option>
            <option value="statut" <?= $tri==='statut' ? 'selected' : '' ?>>Par statut</option>
          </select>
        </div>
        
        <div class="filters__group">
          <label for="cat-select">Catégorie :</label>
          <select id="cat-select" name="categorie" onchange="submitWithScroll(this)">
            <option value="">Toutes</option>
            <?php foreach ($categories_valides as $cat): ?>
              <option value="<?= h($cat) ?>" <?= $categorie===$cat ? 'selected' : '' ?>><?= h($cat) ?></option>
            <?php endforeach; ?> 
          </select>
        </div>

        <div class="filters__group">
          <label for="limit-select">Afficher :</label>
          <select id="limit-select" name="limit" onchange="submitWithScroll(this)">
            <?php foreach ($limites_valides as $limite): ?>
              <option value="<?= $limite ?>" <?= $par_page === $limite ? 'selected' : '' ?>><?= $limite ?> par page</option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="search-group" style="flex-grow: 1; display: flex; gap: 10px;">
          <input type="search" id="search-form" name="q" class="search-form__input" style="flex-grow: 1;" placeholder="Rechercher une idée..." value="<?= h($q) ?>">
          <button type="submit" class="btn btn--primary">
            <i class="fas fa-search"></i> Rechercher
          </button>
        </div>

      </div>
    </form>

    <script>
      function saveScrollPosition() {
        localStorage.setItem("scrollPosition", window.scrollY);
      }

      function submitWithScroll(selectElement) {
        saveScrollPosition();
        selectElement.form.submit();
      }

      document.addEventListener("DOMContentLoaded", function () {
        const scrollPosition = localStorage.getItem("scrollPosition");
        if (scrollPosition) {
          setTimeout(function() {
            window.scrollTo(0, parseInt(scrollPosition, 10));
            localStorage.removeItem("scrollPosition");
          }, 50);
        }
      });
    </script>

    <?php if (empty($idees)): ?>
      <div class="empty-state">
        <span class="empty-state__icon"><i class="fa-solid fa-face-frown"></i></span>
        <p>Aucune idée pour le moment.<br>
           <a href="<?= BASE_URL ?>/nouvelle-idee.php">Soyez le premier à proposer une idée !</a></p>
      </div>
    <?php else: ?>
      <div class="idees-grid">
        <?php foreach ($idees as $idee): ?>
          <a href="<?= BASE_URL ?>/idee.php?id=<?= (int)$idee['id'] ?>" class="idee-card">
            <div class="idee-card__votes">
              <span class="votes-count"><?= h($idee['votes']) ?></span> <span class="votes-label"><i class="fa-solid fa-heart"></i></span>
            </div>
            <div class="idee-card__content">
              <span class="badge <?= statut_class($idee['statut']) ?>"><?= statut_label($idee['statut']) ?></span>
              <h2 class="idee-card__titre"><?= h($idee['titre']) ?></h2>
              <span class="idee-card__categorie"><?= h($idee['categorie']) ?> · <?= date_fr($idee['created_at']) ?></span>
            </div>
            <span style="color:var(--color-muted);font-size:20px;flex-shrink:0"><i class="fa-solid fa-chevron-right"></i></span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($total_pages > 1): ?>
      <div class="pagination" style="display: flex; justify-content: center; align-items: center; gap: 15px; margin-top: 40px; margin-bottom: 20px;">
        <?php $query_params = $_GET; ?>

        <?php if ($page_actuelle > 1): ?>
          <?php $query_params['page'] = $page_actuelle - 1; ?>
          <a href="?<?= http_build_query($query_params) ?>#filter-form" class="btn" style="background: #0F1419; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none;">
            <i class="fa-solid fa-chevron-left"></i> Précédent
          </a>
        <?php else: ?>
          <span class="btn" style="background: #e0e0e0; color: #a0a0a0; padding: 10px 20px; border-radius: 8px; cursor: not-allowed;">
            <i class="fa-solid fa-chevron-left"></i> Précédent
          </span>
        <?php endif; ?>

        <span style="font-family: 'Space Grotesk', sans-serif; font-weight: bold; color: #0F1419;">
          Page <?= $page_actuelle ?> / <?= $total_pages ?>
        </span>

        <?php if ($page_actuelle < $total_pages): ?>
          <?php $query_params['page'] = $page_actuelle + 1; ?>
          <a href="?<?= http_build_query($query_params) ?>#filter-form" class="btn" style="background: #FF6B00; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none;">
            Suivant <i class="fa-solid fa-chevron-right"></i>
          </a>
        <?php else: ?>
          <span class="btn" style="background: #e0e0e0; color: #a0a0a0; padding: 10px 20px; border-radius: 8px; cursor: not-allowed;">
            Suivant <i class="fa-solid fa-chevron-right"></i>
          </span>
        <?php endif; ?>
      </div>
    <?php endif; ?>

  </main>

  <?php include __DIR__ . '/partials/footer.php'; ?>
  <script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>