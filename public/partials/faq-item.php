<?php // public/partials/faq-item.php — Inclus depuis aide/index.php ?>
<div class="accordion__item" id="faq-<?= $faq['id'] ?>">
  <button class="accordion__trigger" aria-expanded="false"
          onclick="toggleAccordion(this)">
    <?= h($faq['question']) ?>
    <span class="accordion__icon">+</span>
  </button>
  <div class="accordion__body" hidden>
    <div class="accordion__content"><?= nl2br(h($faq['reponse'])) ?></div>
    <?php include __DIR__ . '/faq-feedback.php'; ?>
  </div>
</div>
