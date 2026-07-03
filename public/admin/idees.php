<?php


session_start();
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';


require_admin();

$pdo = get_db();


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int)$_POST['id'];
    
    if (isset($_POST['action_statut'])) {
        $nouveau_statut = $_POST['statut'];
        $reponse = trim($_POST['reponse'] ?? '');
        $stmt = $pdo->prepare("UPDATE suggestions SET statut = ?, reponse_officielle = ? WHERE id = ?");
        $stmt->execute([$nouveau_statut, $reponse, $id]);
        flash_set('success', "Le statut et la réponse officielle ont été mis à jour.");
    }
    elseif (isset($_POST['action_moderer'])) {
        $nouveau_mod = $_POST['moderation'] === 'publie' ? 'publie' : 'masque';
        $stmt = $pdo->prepare("UPDATE suggestions SET moderation = ? WHERE id = ?");
        $stmt->execute([$nouveau_mod, $id]);
        flash_set('success', "La modération de l'idée a été mise à jour.");
    }
    elseif (isset($_POST['action_supprimer'])) {
        $stmt = $pdo->prepare("DELETE FROM suggestions WHERE id = ?");
        $stmt->execute([$id]);
        flash_set('success', "L'idée a été supprimée définitivement.");
    }
    
    
    redirect(BASE_URL . '/admin/idees.php?' . http_build_query($_GET));
}


$tri       = in_array($_GET['tri'] ?? '', ['votes', 'recent', 'statut']) ? $_GET['tri'] : 'recent';
$categorie = $_GET['categorie'] ?? '';
$q         = $_GET['q'] ?? '';
$categories_valides = ['App', 'Paiement', 'Transport', 'Livraison', 'Marchand', 'Autre'];


$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$par_page = 10; 
$offset = ($page - 1) * $par_page;


$where  = ["1=1"]; 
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

$where_clause = implode(' AND ', $where);


$sql_count = "SELECT COUNT(*) FROM suggestions WHERE {$where_clause}";
$stmt_count = $pdo->prepare($sql_count);
$stmt_count->execute($params);
$total_articles = $stmt_count->fetchColumn();
$total_pages = ceil($total_articles / $par_page);


$order = match($tri) {
    'votes'  => 'votes DESC, created_at DESC',
    'statut' => 'statut ASC, votes DESC',
    default  => 'created_at DESC', 
};


$sql = "SELECT * FROM suggestions WHERE {$where_clause} ORDER BY {$order} LIMIT {$par_page} OFFSET {$offset}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$idees = $stmt->fetchAll();

$flash = flash_get();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" href="<?= BASE_URL ?>/assets/img/logo-monkapi.jpeg">
  <title>Admin — Gestion de la boîte à idées</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
  <style>
   
    .modal {
      display: none;
      position: fixed;
      z-index: 10000;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0, 16, 65, 0.6);
      backdrop-filter: blur(4px);
      align-items: center;
      justify-content: center;
      animation: fadeIn 0.2s ease-out;
    }
    .modal.is-active {
      display: flex;
    }
    .modal-content {
      background: #ffffff;
      width: 100%;
      max-width: 600px;
      border-radius: var(--radius-md);
      box-shadow: 0 10px 30px rgba(0,0,0,0.15);
      animation: fadeInUp 0.3s cubic-bezier(0.16, 1, 0.3, 1);
      overflow: hidden;
    }
    .modal-header {
      background: var(--color-navy);
      color: #fff;
      padding: 16px 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .modal-header h2 {
      margin: 0;
      font-size: 18px;
      font-family: var(--font-display);
    }
    .modal-close {
      background: transparent;
      border: none;
      color: rgba(255,255,255,0.8);
      font-size: 20px;
      cursor: pointer;
      transition: color 0.2s;
    }
    .modal-close:hover {
      color: #fff;
    }
    .modal-body {
      padding: 24px;
      max-height: 75vh;
      overflow-y: auto;
    }
    .modal-footer {
      padding: 16px 24px;
      background: #F8FAFC;
      border-top: 1px solid var(--color-border);
      display: flex;
      justify-content: flex-end;
      gap: 12px;
    }
    .modal-label {
      font-weight: 600;
      display: block;
      margin-bottom: 6px;
      color: var(--color-navy);
      font-size: 14px;
    }
    .modal-text-preview {
      background: #F1F5F9;
      padding: 12px;
      border-radius: var(--radius-sm);
      color: #475569;
      font-size: 14px;
      line-height: 1.5;
      margin-bottom: 16px;
      max-height: 120px;
      overflow-y: auto;
      white-space: pre-wrap;
    }
  </style>
</head>
<body class="admin-body">

<?php include __DIR__ . '/partials/admin-nav.php'; ?>

  <div class="admin-sidebar-overlay" id="menuOverlay"></div>

  <main class="admin-main">
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px;">
      <h1 style="margin:0; font-family: var(--font-display); color: var(--color-navy);">Gestion de la Boîte à Idées</h1>
      <button class="admin-menu-toggle" id="menuToggle"><i class="fa-solid fa-bars"></i></button>
    </div>

    <?php if ($flash): ?>
      <div class="alert alert--<?= h($flash['type']) ?>" style="margin-bottom: 24px;">
        <?= h($flash['message']) ?>
      </div>
    <?php endif; ?>

    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 16px; margin-bottom: 24px; background: #fff; padding: 16px; border-radius: var(--radius-md); box-shadow: 0 2px 12px rgba(0,0,0,0.02); align-items: center;">
      
      <form method="get" class="filters" id="filter-form" style="display: flex; flex-wrap: wrap; gap: 16px; margin: 0; align-items: center;">
        <div style="display: flex; align-items: center; gap: 8px;">
          <label for="tri-select" style="font-weight: 600; font-size: 14px; color: var(--color-ink);">Trier :</label>
          <select id="tri-select" name="tri" onchange="submitWithScroll(this)" style="padding: 8px 12px; border-radius: var(--radius-sm); border: 1px solid var(--color-border); background: #fff;">
            <option value="recent" <?= $tri === 'recent' ? 'selected' : '' ?>>Plus récentes</option>
            <option value="votes"  <?= $tri === 'votes'  ? 'selected' : '' ?>>Plus votées</option>
            <option value="statut" <?= $tri === 'statut' ? 'selected' : '' ?>>Par statut</option>
          </select>
        </div>
        
        <div style="display: flex; align-items: center; gap: 8px;">
          <label for="cat-select" style="font-weight: 600; font-size: 14px; color: var(--color-ink);">Catégorie :</label>
          <select id="cat-select" name="categorie" onchange="submitWithScroll(this)" style="padding: 8px 12px; border-radius: var(--radius-sm); border: 1px solid var(--color-border); background: #fff;">
            <option value="">Toutes</option>
            <?php foreach ($categories_valides as $cat): ?>
              <option value="<?= h($cat) ?>" <?= $categorie === $cat ? 'selected' : '' ?>><?= h($cat) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        
        <?php if (!empty($q)): ?><input type="hidden" name="q" value="<?= h($q) ?>"><?php endif; ?>
      </form>

      <form action="" method="get" id="search-form" onsubmit="saveScrollPosition()" style="display: flex; gap: 8px; margin: 0; max-width: 380px; flex-grow: 1;">
        <?php if (!empty($tri)): ?><input type="hidden" name="tri" value="<?= h($tri) ?>"><?php endif; ?>
        <?php if (!empty($categorie)): ?><input type="hidden" name="categorie" value="<?= h($categorie) ?>"><?php endif; ?>
        
        <input type="search" name="q" placeholder="Rechercher par titre ou description..." value="<?= h($q) ?>" style="flex-grow: 1; padding: 8px 12px; border: 1px solid var(--color-border); border-radius: var(--radius-sm); font-family: var(--font-body);">
        <button type="submit" class="btn btn--primary" style="padding: 8px 16px;"><i class="fas fa-search"></i></button>
      </form>
    </div>

    <?php if (empty($idees)): ?>
      <div class="empty-state" style="text-align: center; padding: 48px; background: #fff; border-radius: var(--radius-md);">
        <span style="font-size: 40px; color: var(--color-muted);"><i class="fa-solid fa-face-frown"></i></span>
        <p style="margin-top: 16px; color: var(--color-muted); font-size: 15px;">Aucune idée ne correspond à vos critères actuels.</p>
      </div>
    <?php else: ?>
      
      <div style="overflow-x: auto; background: #fff; border-radius: var(--radius-md); box-shadow: 0 4px 15px rgba(0,0,0,0.03); margin-bottom: 24px;">
        <table class="admin-table" style="width: 100%; border-collapse: collapse;">
          <thead>
            <tr style="background: #F8FAFC; border-bottom: 2px solid var(--color-border);">
              <th style="padding: 16px; text-align: center; width: 70px;">Votes</th>
              <th style="padding: 16px; width: 140px;">Statut</th>
              <th style="padding: 16px; width: 120px;">Modération</th>
              <th style="padding: 16px;">Titre de la suggestion</th>
              <th style="padding: 16px; width: 120px;">Catégorie</th>
              <th style="padding: 16px; width: 120px;">Date</th>
              <th style="padding: 16px; text-align: center; width: 200px;">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($idees as $idee): ?>
              <tr style="border-bottom: 1px solid var(--color-border); transition: background 0.15s;" onmouseover="this.style.backgroundColor='#F8FAFC'" onmouseout="this.style.backgroundColor='transparent'">
                
                <td style="padding: 16px; text-align: center; font-weight: bold; color: var(--color-primary);">
                  <i class="fa-solid fa-heart" style="font-size: 11px; margin-right: 4px;"></i><?= $idee['votes'] ?>
                </td>
                
                <td style="padding: 16px;">
                  <span class="badge <?= statut_class($idee['statut']) ?>"><?= statut_label($idee['statut']) ?></span>
                </td>

                <td style="padding: 16px;">
                  <?php if ($idee['moderation'] === 'publie'): ?>
                    <span style="color: var(--color-success); font-weight: 600; font-size: 13px;"><i class="fa-solid fa-eye" style="margin-right:4px;"></i>Publié</span>
                  <?php else: ?>
                    <span style="color: var(--color-error); font-weight: 600; font-size: 13px;"><i class="fa-solid fa-eye-slash" style="margin-right:4px;"></i>Masqué</span>
                  <?php endif; ?>
                </td>

                <td style="padding: 16px; font-weight: 600; color: var(--color-ink);">
                  <?= h($idee['titre']) ?>
                </td>

                <td style="padding: 16px;">
                  <span style="background: var(--color-primary-light); color: var(--color-primary-dark, #f44702); padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600;">
                    <?= h($idee['categorie']) ?>
                  </span>
                </td>

                <td style="padding: 16px; color: var(--color-muted); font-size: 13px;">
                  <?= date_fr($idee['created_at']) ?>
                </td>

                <td style="padding: 16px; text-align: center;">
                  <div style="display: flex; gap: 6px; justify-content: center;">
                    
                    <button type="button" class="btn btn--primary btn-edit-trigger" style="padding: 6px 10px; font-size: 11px;" title="Changer le statut & réponse"
                            data-id="<?= $idee['id'] ?>"
                            data-titre="<?= h($idee['titre']) ?>"
                            data-description="<?= h($idee['description']) ?>"
                            data-statut="<?= h($idee['statut']) ?>"
                            data-reponse="<?= h($idee['reponse_officielle'] ?? '') ?>">
                      <i class="fa-solid fa-pen"></i>
                    </button>

                    <form method="post" style="margin:0;" onclick="saveScrollPosition()">
                      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                      <input type="hidden" name="id" value="<?= $idee['id'] ?>">
                      <input type="hidden" name="moderation" value="<?= $idee['moderation'] === 'publie' ? 'masque' : 'publie' ?>">
                      <button type="submit" name="action_moderer" class="btn <?= $idee['moderation'] === 'publie' ? 'btn--warning' : 'btn--success' ?>" style="padding: 6px 10px; font-size: 11px;" title="Changer la visibilité">
                        <i class="fa-solid <?= $idee['moderation'] === 'publie' ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                      </button>
                    </form>

                    <form method="post" style="margin:0;" onsubmit="return confirm('Supprimer définitivement cette idée ? Cela supprimera également tous les votes associés.');">
                      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                      <input type="hidden" name="id" value="<?= $idee['id'] ?>">
                      <button type="submit" name="action_supprimer" class="btn btn--danger" style="padding: 6px 10px; font-size: 11px;" title="Supprimer">
                        <i class="fa-solid fa-trash"></i>
                      </button>
                    </form>

                    <a href="<?= BASE_URL ?>/idee.php?id=<?= $idee['id'] ?>" target="_blank" class="btn btn--secondary" style="padding: 6px 10px; font-size: 11px;" title="Aperçu sur le site">
                      <i class="fa-solid fa-up-right-from-square"></i>
                    </a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <?php if ($total_pages > 1): ?>
        <div class="pagination" style="display: flex; justify-content: center; gap: 6px; margin-top: 24px; margin-bottom: 24px;">
          
          <?php if ($page > 1): ?>
            <a href="?page=<?= $page - 1 ?>&tri=<?= h($tri) ?>&categorie=<?= h($categorie) ?>&q=<?= h($q) ?>" class="btn" style="background:#fff; border:1px solid var(--color-border); color:var(--color-ink); padding: 8px 14px;" onclick="saveScrollPosition()">« Précédent</a>
          <?php endif; ?>

          <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?= $i ?>&tri=<?= h($tri) ?>&categorie=<?= h($categorie) ?>&q=<?= h($q) ?>" 
               class="btn" 
               style="padding: 8px 14px; <?= $i === $page ? 'background:var(--color-navy); color:#fff; border-color:var(--color-navy);' : 'background:#fff; border:1px solid var(--color-border); color:var(--color-ink);' ?>"
               onclick="saveScrollPosition()">
              <?= $i ?>
            </a>
          <?php endfor; ?>

          <?php if ($page < $total_pages): ?>
            <a href="?page=<?= $page + 1 ?>&tri=<?= h($tri) ?>&categorie=<?= h($categorie) ?>&q=<?= h($q) ?>" class="btn" style="background:#fff; border:1px solid var(--color-border); color:var(--color-ink); padding: 8px 14px;" onclick="saveScrollPosition()">Suivant »</a>
          <?php endif; ?>

        </div>
      <?php endif; ?>

    <?php endif; ?>
  </main>

  <div class="modal" id="editModal">
    <div class="modal-content">
      <form method="post" action="" onsubmit="saveScrollPosition()">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="id" id="modal-idee-id" value="">

        <div class="modal-header">
          <h2 id="modal-idee-titre">Édition de l'idée</h2>
          <button type="button" class="modal-close" id="modalCloseBtn">&times;</button>
        </div>

        <div class="modal-body">
          <label class="modal-label">Description d'origine :</label>
          <div class="modal-text-preview" id="modal-idee-desc"></div>

          <div style="margin-bottom: 16px;">
            <label for="modal-statut-select" class="modal-label">Attribuer un nouveau Statut :</label>
            <select name="statut" id="modal-statut-select" style="padding: 8px 12px; border-radius: var(--radius-sm); border: 1px solid var(--color-border); background: #fff; width: 100%;">
              <option value="Reçue">Reçue</option>
              <option value="En étude">En étude</option>
              <option value="Prévue">Prévue</option>
              <option value="Réalisée">Réalisée</option>
              <option value="Refusée">Refusée</option>
            </select>
          </div>

          <div>
            <label for="modal-reponse-textarea" class="modal-label">Réponse officielle de MonKapi (optionnelle) :</label>
            <textarea name="reponse" id="modal-reponse-textarea" rows="4" placeholder="Saisissez la réponse officielle de l'équipe pour cette idée..." style="width: 100%; padding: 8px 12px; border-radius: var(--radius-sm); border: 1px solid var(--color-border); font-family: var(--font-body); resize: vertical;"></textarea>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn--outline" id="modalCancelBtn" style="padding: 8px 16px;">Annuler</button>
          <button type="submit" name="action_statut" class="btn btn--primary" style="padding: 8px 16px;">Enregistrer les modifications</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    function saveScrollPosition() {
      localStorage.setItem("adminIdeesScrollLock", window.scrollY);
    }

    function submitWithScroll(selectElement) {
      saveScrollPosition();
      selectElement.form.submit();
    }

    document.addEventListener("DOMContentLoaded", function () {
      
      const savedPosition = localStorage.getItem("adminIdeesScrollLock");
      if (savedPosition) {
        setTimeout(function() {
          window.scrollTo(0, parseInt(savedPosition, 10));
          localStorage.removeItem("adminIdeesScrollLock");
        }, 50);
      }

      
      const modal = document.getElementById('editModal');
      const closeBtn = document.getElementById('modalCloseBtn');
      const cancelBtn = document.getElementById('modalCancelBtn');
      
      const modalIdInput = document.getElementById('modal-idee-id');
      const modalTitreHeader = document.getElementById('modal-idee-titre');
      const modalDescDiv = document.getElementById('modal-idee-desc');
      const modalStatutSelect = document.getElementById('modal-statut-select');
      const modalReponseTextarea = document.getElementById('modal-reponse-textarea');

      
      document.querySelectorAll('.btn-edit-trigger').forEach(button => {
        button.addEventListener('click', function() {
          
          const id = this.getAttribute('data-id');
          const titre = this.getAttribute('data-titre');
          const description = this.getAttribute('data-description');
          const statut = this.getAttribute('data-statut');
          const reponse = this.getAttribute('data-reponse');

          
          modalIdInput.value = id;
          modalTitreHeader.textContent = "Éditer : " + titre;
          modalDescDiv.textContent = description;
          modalStatutSelect.value = statut;
          modalReponseTextarea.value = reponse;

          
          modal.classList.add('is-active');
        });
      });

      
      function closeModal() {
        modal.classList.remove('is-active');
      }

      closeBtn.addEventListener('click', closeModal);
      cancelBtn.addEventListener('click', closeModal);
      
      
      window.addEventListener('click', function(event) {
        if (event.target === modal) {
          closeModal();
        }
      });

      
      const toggleBtn = document.getElementById('menuToggle');
      const navbar = document.querySelector('.admin-nav');
      const overlay = document.getElementById('menuOverlay');

      if (toggleBtn && navbar && overlay) {
        toggleBtn.addEventListener('click', function() {
          navbar.classList.toggle('is-open');
          overlay.classList.toggle('is-active');
        });
        overlay.addEventListener('click', function() {
          navbar.classList.remove('is-open');
          overlay.classList.remove('is-active');
        });
      }
    });
  </script>
</body>
</html>