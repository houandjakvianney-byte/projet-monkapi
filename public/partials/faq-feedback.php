<?php // public/partials/faq-feedback.php — Bloc feedback (nécessite $faq) ?>
<div class="faq-feedback" id="feedback-<?= (int)$faq['id'] ?>">
  <p class="faq-feedback__label">Cette réponse vous a-t-elle été utile ?</p>
  <div class="faq-feedback__actions">
    <button type="button" class="btn btn--ghost btn--sm btn-feedback" data-id="<?= (int)$faq['id'] ?>" data-vote="oui">
      <i class="fa-solid fa-thumbs-up"></i> Oui (<span class="feedback-count" data-type="oui"><?= (int)$faq['utile_oui'] ?></span>)
    </button>
    <button type="button" class="btn btn--ghost btn--sm btn-feedback" data-id="<?= (int)$faq['id'] ?>" data-vote="non">
      <i class="fa-solid fa-thumbs-down"></i> Non (<span class="feedback-count" data-type="non"><?= (int)$faq['utile_non'] ?></span>)
    </button>
  </div>
</div>
