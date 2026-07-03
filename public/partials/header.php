<?php // public/partials/header.php
$current = basename($_SERVER['PHP_SELF']);
$in_aide  = str_contains($_SERVER['REQUEST_URI'] ?? '', '/aide');
?>
<meta name="app-base-url" content="<?= BASE_URL ?>">
<header class="site-header">
  <div class="container site-header__inner">
<a href="<?= BASE_URL ?>/" class="site-header__logo">
  <img src="<?= BASE_URL ?>/assets/img/logo-monkapi.jpeg" alt="MonKapi" height="50" onerror="this.style.display='none'">
  
  <span style="display: inline-flex; gap: 0 !important; letter-spacing: normal !important;">
    <span style=" #fd4b04;">Mon</span><span style="color: #344c8f;">Kapi</span>
  </span>

  &nbsp;<small style="font-weight:400;font-size:13px;color:var(--color-muted)">Communauté</small>
</a>
    <nav class="site-header__nav" id="main-nav">
      <a href="<?= BASE_URL ?>/" class="<?= (!$in_aide && $current !== 'nouvelle-idee.php') ? 'is-active' : '' ?>"><i class="fa-solid fa-lightbulb" style="color: rgb(255, 139, 59);"></i> Idées</a>
      <a href="<?= BASE_URL ?>/aide/index.php" class="<?= $in_aide ? 'is-active' : '' ?>"><i class="fa-solid fa-circle-question" style="color: rgb(255, 139, 59);"></i> Aide</a>
      <a href="<?= BASE_URL ?>/nouvelle-idee.php" class="btn btn--primary btn--sm"><i class="fa-solid fa-plus" style="color: rgb(255, 255, 255);"></i> Proposer</a>
      <a href="<?= BASE_URL ?>/admin/login.php" class="btn btn--primary btn--sm">ADMIN</a>
    </nav>
    <button class="nav-toggle" aria-label="Menu" aria-expanded="false"
            onclick="toggleNav(this)">☰</button>
  </div>
</header>
<script>
function toggleNav(btn) {
  const nav = document.getElementById('main-nav');
  const open = nav.classList.toggle('is-open');
  btn.setAttribute('aria-expanded', open);
  btn.textContent = open ? '✕' : '☰';
}
</script>
