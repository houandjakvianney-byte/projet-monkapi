<?php
// public/nouvelle-idee.php — Soumission d'une nouvelle suggestion

session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$erreurs = [];
$categories = ['App', 'Paiement', 'Transport', 'Livraison', 'Marchand', 'Autre'];
$success_message = null;

// Fonction serveur pour détecter le charabia (lettres aléatoires répétées sans voyelles)
function est_charabia($texte) {
    // Supprime les espaces et convertit en minuscules
    $texte = strtolower(preg_replace('/\s+/', '', $texte));
    
    // Si la chaîne contient plus de 5 consonnes d'affilée sans voyelle, c'est du charabia
    if (preg_match('/[bcdfghjklmnpqrstvwxyz]{5,}/', $texte)) {
        return true;
    }
    return false;
}

// Tout le traitement du formulaire doit être encapsulé dans ce bloc POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $titre       = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categorie   = $_POST['categorie'] ?? '';
    $ip_hash     = get_ip_hash();
    $pdo         = get_db();

    // 1. Validations de sécurité côté serveur (Sécurité essentielle)
    if (strlen($titre) < 5)                 $erreurs[] = 'Le titre doit faire au moins 5 caractères.';
    if (strlen($titre) > 160)               $erreurs[] = 'Le titre est trop long (160 caractères max).';
    if (strlen($description) < 20)          $erreurs[] = 'La description doit faire au moins 20 caractères.';
    if (!in_array($categorie, $categories)) $erreurs[] = 'Catégorie invalide.';
    
    // Double sécurité côté serveur contre le charabia
    if (est_charabia($titre) || est_charabia($description)) {
        $erreurs[] = 'Le contenu soumis semble incohérent ou ne correspond pas à du français compréhensible.';
    }

    // 2. Limite anti-flood
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM suggestions WHERE ip_hash = ? AND created_at > NOW() - INTERVAL 24 HOUR"
    );
    $stmt->execute([$ip_hash]);
    if ($stmt->fetchColumn() >= 3) {
        $erreurs[] = 'Vous avez atteint la limite de 3 suggestions par 24 heures.';
    }

    // 3. Insertion si aucune erreur détectée
    if (empty($erreurs)) {
        $stmt = $pdo->prepare(
            "INSERT INTO suggestions (titre, description, categorie, ip_hash, statut, moderation, created_at) 
             VALUES (?, ?, ?, ?, 'Reçue', 'masque', NOW())"
        );
        $stmt->execute([$titre, $description, $categorie, $ip_hash]);

        // Message de succès affiché directement sur la page sans redirection
        $success_message = 'Votre idée a bien été enregistrée ! Elle sera publiée après modération.';
        
        // On vide les données POST pour réinitialiser le formulaire visuellement
        $_POST = [];
    }
}

$flash = flash_get();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" href="<?= BASE_URL ?>/assets/img/logo-monkapi.jpeg">
   <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
  <title>Proposer une idée — MonKapi Communauté</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
  <style>
    .form-box {
      background: var(--color-surface);
      border: 1px solid var(--color-border);
      border-radius: var(--radius-md);
      padding: 32px;
      box-shadow: 0 4px 20px rgba(0, 16, 65, 0.03);
    }
    .form__group {
      margin-bottom: 24px;
      position: relative;
    }
    .form__group label {
      display: block;
      font-weight: 600;
      margin-bottom: 8px;
      color: var(--color-navy);
      font-size: 14px;
    }
    .form__group input, 
    .form__group textarea, 
    .form__group select {
      width: 100%;
      padding: 12px 16px;
      border: 1px solid var(--color-border);
      border-radius: var(--radius-sm);
      font-family: var(--font-body);
      font-size: 15px;
      color: var(--color-ink);
      background: var(--color-bg);
      transition: all 0.2s ease;
      box-sizing: border-box;
    }
    .form__group input:focus, 
    .form__group textarea:focus, 
    .form__group select:focus {
      outline: none;
      border-color: var(--color-primary);
      background: #fff;
      box-shadow: 0 0 0 3px rgba(244, 71, 2, 0.1);
    }
    .required {
      color: var(--color-error);
      margin-left: 2px;
    }
    .char-count {
      text-align: right;
      font-size: 12px;
      color: var(--color-muted);
      margin-top: 4px;
    }
    .error-msg-js {
      color: var(--color-error);
      font-size: 13px;
      font-weight: 500;
      margin-top: 6px;
      display: none;
    }
  </style>
</head>
<body>

  <?php include __DIR__ . '/partials/header.php'; ?>

  <main class="container container--narrow" style="margin-top: 40px; margin-bottom: 60px;">
    
    <div style="margin-bottom: 24px;">
      <a href="<?= BASE_URL ?>/index.php" class="btn btn--outline" style="padding: 6px 12px; font-size: 14px;">
        <i class="fa-solid fa-arrow-left" style="margin-right:6px;"></i> Retour à la boîte à idées
      </a>
    </div>

    <div class="form-box">
      <h1 style="font-family: var(--font-display); color: var(--color-navy); margin-top:0; margin-bottom: 8px; font-size: 24px;">
        Exprimer une nouvelle suggestion
      </h1>
      <p style="color: var(--color-muted); font-size: 14px; margin-bottom: 32px; line-height: 1.5;">
        Une idée pour améliorer les services de MonKapi ? Partagez-la avec notre communauté ! Après validation, elle sera ouverte aux votes des autres membres.
      </p>

      <?php if (!empty($erreurs)): ?>
        <div class="alert alert--danger" style="margin-bottom: 24px;">
          <ul style="margin: 0; padding-left: 16px;">
            <?php foreach ($erreurs as $err): ?>
              <li><?= h($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <?php if ($success_message): ?>
        <div class="alert alert--success" style="margin-bottom: 24px; background: #e6f4ea; color: #137333; padding: 16px; border-radius: var(--radius-sm); border: 1px solid #ceead6; font-weight: 500;">
          <?= h($success_message) ?>
        </div>
      <?php endif; ?>

      <form action="" method="post" id="suivante-idee-form" novalidate>
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

        <div class="form__group">
          <label for="titre">Titre synthétique de votre idée <span class="required">*</span></label>
          <input type="text" id="titre" name="titre" required maxlength="160" autocomplete="off"
                 lang="fr" spellcheck="true"
                 value="<?= h($_POST['titre'] ?? '') ?>"
                 placeholder="Ex: Ajouter le paiement par carte bancaire Tmoney...">
          <div class="char-count" id="titre-count">0 / 160</div>
          <div class="error-msg-js" id="js-err-titre"></div>
        </div>

        <div class="form__group">
          <label for="description">Description <span class="required">*</span></label>
          <textarea id="description" name="description" rows="6" required lang="fr" spellcheck="true"
                    placeholder="Décrivez votre idée en détail. Pourquoi est-ce utile ? Comment cela devrait fonctionner ?..."><?= h($_POST['description'] ?? '') ?></textarea>
                  
          <div class="error-msg-js" id="js-err-desc"></div>
        </div>

        <div class="form__group">
          <label for="categorie">Catégorie <span class="required">*</span></label>
          <select id="categorie" name="categorie" required>
            <option value="">&mdash; Choisir &mdash;</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= h($cat) ?>" <?= ($_POST['categorie'] ?? '') === $cat ? 'selected' : '' ?>>
                <?= h($cat) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <div class="error-msg-js" id="js-err-cat">Veuillez sélectionner une catégorie valide.</div>
        </div>
        
        <div class="form__group" style="margin-bottom: 24px;">
          <div class="cf-turnstile" data-sitekey="0x4AAAAAADoW4mIdZ7ussULB"></div>
        </div>

        <div style="display: flex; gap: 12px; margin-top: 32px;">
          <button type="submit" class="btn btn--primary" style="padding: 12px 24px;">Soumettre mon idée</button>
          <a href="<?= BASE_URL ?>/index.php" class="btn btn--outline" style="padding: 12px 24px;">Annuler</a>
        </div>
      </form>
    </div>

  </main>

  <?php include __DIR__ . '/partials/footer.php'; ?>

  <script>
    document.addEventListener("DOMContentLoaded", function () {
      const titre = document.getElementById('titre');
      const titreCount = document.getElementById('titre-count');
      const description = document.getElementById('description');
      const form = document.getElementById('suivante-idee-form');

      // 1. Compteur dynamique des caractères pour le titre
      if (titre && titreCount) {
        titreCount.textContent = `${titre.value.length} / 160`;
        titre.addEventListener('input', function () {
          titreCount.textContent = `${this.value.length} / 160`;
        });
      }

      // 2. Fonction linguistique de validation des mots français et du charabia
      if (description) {
        // Correction d'un bug mineur : initialisation du compteur si nécessaire
      }

      function detecterMotsInvalidesEtCharabia(texte) {
        const chaineNettoyee = texte.trim();
        if (!chaineNettoyee) return false;

        // Étape A : Détection rapide du charabia structurel (5 consonnes consécutives)
        const normalized = chaineNettoyee.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
        if (/[bcdfghjklmnpqrstvwxyz]{5,}/.test(normalized)) {
          return true; // Contient du charabia d'affilée (ex: "zrtpxq")
        }

        // Étape B : Extraction linguistique des mots via l'API native du navigateur
        if (typeof Intl.Segmenter !== 'undefined') {
          const segmenter = new Intl.Segmenter('fr', { granularity: 'word' });
          const segments = segmenter.segment(chaineNettoyee);
          
          let nombreMotsInconnus = 0;
          let totalMotsVerifiables = 0;

          for (const segment of segments) {
            if (segment.isWordLike) {
              const mot = segment.segment;
              // On évite de tester les chiffres, sigles ou mots ultra courts de moins de 3 lettres
              if (isNaN(mot) && mot.length > 2) {
                totalMotsVerifiables++;
                
                // Si la structure du mot est aberrante (ex: "wvv", "qqm")
                if (/([^aeiouy\s\d]){3,}/i.test(mot)) {
                  nombreMotsInconnus++;
                }
              }
            }
          }

          // Si plus de 40% des mots du texte d'une phrase sont structurellement non identifiés
          if (totalMotsVerifiables > 0 && (nombreMotsInconnus / totalMotsVerifiables) > 0.4) {
            return true;
          }
        }

        return false;
      }

      // 3. Écouteur d'envoi du formulaire avec blocage ciblé
      if (form) {
        form.addEventListener('submit', function (event) {
          let isFormValid = true;
          const categorie = document.getElementById('categorie');

          const errTitre = document.getElementById('js-err-titre');
          const errDesc = document.getElementById('js-err-desc');
          const errCat = document.getElementById('js-err-cat');

          // Reset visuel préalable
          errTitre.style.display = 'none';
          errDesc.style.display = 'none';
          errCat.style.display = 'none';
          titre.style.borderColor = 'var(--color-border)';
          description.style.borderColor = 'var(--color-border)';
          categorie.style.borderColor = 'var(--color-border)';

          // Validation linguistique et structurelle du Titre
          if (titre.value.trim().length < 5 || titre.value.trim().length > 160) {
            errTitre.textContent = "Le titre doit faire entre 5 et 160 caractères.";
            errTitre.style.display = 'block';
            titre.style.borderColor = 'var(--color-error)';
            isFormValid = false;
          } else if (detecterMotsInvalidesEtCharabia(titre.value)) {
            errTitre.textContent = "Le titre contient des mots invalides ou non reconnus en français. Veuillez reformuler.";
            errTitre.style.display = 'block';
            titre.style.borderColor = 'var(--color-error)';
            isFormValid = false;
          }

          // Validation linguistique et structurelle de la Description
          if (description.value.trim().length < 20) {
            errDesc.textContent = "La description doit faire au moins 20 caractères.";
            errDesc.style.display = 'block';
            description.style.borderColor = 'var(--color-error)';
            isFormValid = false;
          } else if (detecterMotsInvalidesEtCharabia(description.value)) {
            errDesc.textContent = "La description contient trop de mots incohérents ou invalides en français. Veuillez utiliser un langage clair.";
            errDesc.style.display = 'block';
            description.style.borderColor = 'var(--color-error)';
            isFormValid = false;
          }

          // Validation de la sélection de Catégorie
          if (categorie.value === "") {
            errCat.style.display = 'block';
            categorie.style.borderColor = 'var(--color-error)';
            isFormValid = false;
          }

          // Bloquer l'envoi si un des critères échoue
          if (!isFormValid) {
            event.preventDefault();
            return false;
          }
        });
      }
    });
  </script>
</body>
</html>