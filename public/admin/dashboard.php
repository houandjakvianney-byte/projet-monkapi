<?php

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';
require_admin();

$pdo = get_db();


$stats = [];


$stmt = $pdo->query("SELECT statut, COUNT(*) as total FROM suggestions GROUP BY statut");
$stats['par_statut'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);


$stats['total_suggestions'] = array_sum($stats['par_statut']);


$stmt = $pdo->query("SELECT titre, votes, statut FROM suggestions WHERE moderation='publie' ORDER BY votes DESC LIMIT 5");
$stats['top_idees'] = $stmt->fetchAll();


$stmt = $pdo->query("SELECT question, utile_oui, utile_non FROM faq WHERE statut='publie' ORDER BY (utile_oui + utile_non) DESC LIMIT 5");
$stats['top_faq'] = $stmt->fetchAll();


$stmt = $pdo->query("SELECT SUM(utile_oui) as oui, SUM(utile_non) as non FROM faq");
$row = $stmt->fetch();
$total_votes_faq = ($row['oui'] + $row['non']);
$stats['taux_utilite'] = $total_votes_faq > 0 ? round(($row['oui'] / $total_votes_faq) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" href="<?= BASE_URL ?>/assets/img/logo-monkapi.jpeg">
  <title>Tableau de bord — Admin MonKapi</title>
  <link rel="stylesheet" href="https:">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
</head>
<body class="admin-body">
  
  <button class="admin-menu-toggle" id="menuToggle" aria-label="Ouvrir le menu">
    <i class="fa-solid fa-bars"></i>
  </button>

  <div class="admin-sidebar-overlay" id="menuOverlay"></div>

  <?php include __DIR__ . '/partials/admin-nav.php'; ?>

  <main class="admin-main">
    <h1>Tableau de bord</h1>

    <div class="kpi-grid">
      <div class="kpi-card">
        <span class="kpi-card__value"><?= $stats['total_suggestions'] ?></span>
        <span class="kpi-card__label">Suggestions totales</span>
      </div>
      <div class="kpi-card">
        <span class="kpi-card__value"><?= $stats['par_statut']['recue'] ?? 0 ?></span>
        <span class="kpi-card__label">En attente de traitement</span>
      </div>
      <div class="kpi-card">
        <span class="kpi-card__value"><?= $stats['par_statut']['realisee'] ?? 0 ?></span>
        <span class="kpi-card__label">Idées réalisées</span>
      </div>
      <div class="kpi-card">
        <span class="kpi-card__value"><?= $stats['taux_utilite'] ?>%</span>
        <span class="kpi-card__label">Taux d'utilité FAQ</span>
      </div>
    </div>

    <div class="admin-cols">
      <section class="admin-card">
        <h2><i class="fa-solid fa-star"></i> Idées les plus votées</h2>
        <div class="table-responsive">
          <table class="admin-table">
            <thead><tr><th>Idée</th><th>Votes</th><th>Statut</th></tr></thead>
            <tbody>
              <?php foreach ($stats['top_idees'] as $idee): ?>
                <tr>
                  <td><?= h($idee['titre']) ?></td>
                  <td><?= $idee['votes'] ?></td>
                  <td><span class="badge <?= statut_class($idee['statut']) ?>"><?= statut_label($idee['statut']) ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

      <section class="admin-card">
        <h2><i class="fa-solid fa-fire"></i> FAQ les plus consultées</h2>
        <div class="table-responsive">
          <table class="admin-table">
            <thead><tr><th>Question</th><th><i class="fa-solid fa-thumbs-up"></i></th><th><i class="fa-solid fa-thumbs-down"></i></th></tr></thead>
            <tbody>
              <?php foreach ($stats['top_faq'] as $faq): ?>
                <tr>
                  <td><?= h($faq['question']) ?></td>
                  <td><?= $faq['utile_oui'] ?></td>
                  <td><?= $faq['utile_non'] ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    </div>

    <section class="admin-card">
      <h2>Répartition des suggestions par statut</h2>
      <div class="statut-bars">
        <?php foreach ($stats['par_statut'] as $statut => $count): ?>
          <?php $pct = $stats['total_suggestions'] > 0 ? round(($count/$stats['total_suggestions'])*100) : 0; ?>
          <div class="statut-bar">
            <span class="statut-bar__label"><?= statut_label($statut) ?></span>
            <div class="statut-bar__track">
              <div class="statut-bar__fill <?= statut_class($statut) ?>" style="width: <?= $pct ?>%"></div>
            </div>
            <span class="statut-bar__count"><?= $count ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  </main>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const toggleBtn = document.getElementById('menuToggle');
      const navbar = document.getElementById('adminNavbar');
      const overlay = document.getElementById('menuOverlay');

      function toggleMenu() {
        navbar.classList.toggle('is-open');
        overlay.classList.toggle('is-active');
        
        const icon = toggleBtn.querySelector('i');
        if (navbar.classList.contains('is-open')) {
          icon.classList.remove('fa-bars');
          icon.classList.add('fa-xmark');
        } else {
          icon.classList.remove('fa-xmark');
          icon.classList.add('fa-bars');
        }
      }

      if (toggleBtn && navbar && overlay) {
        toggleBtn.addEventListener('click', toggleMenu);
        overlay.addEventListener('click', toggleMenu);
      }
    });
  </script>
</body>
</html>