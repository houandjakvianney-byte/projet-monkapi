<?php  
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="admin-nav" id="adminNavbar">
  <div class="admin-nav__top">
    <a href="<?= BASE_URL ?>/admin/dashboard.php" class="admin-nav__logo">
      <img src="<?= BASE_URL ?>/assets/img/logo-monkapi.jpeg" alt="MonKapi">
      <div>Mon<span>Kapi</span><small>Admin</small></div>
    </a>
  </div>
  <ul class="admin-nav__links">
    <li>
      <a href="<?= BASE_URL ?>/admin/dashboard.php" class="<?= $current_page === 'dashboard.php' ? 'is-active' : '' ?>">
        <span class="nav-icon"><i class="fa-solid fa-chart-pie"></i></span> Dashboard
      </a>
    </li>
    <li>
      <a href="<?= BASE_URL ?>/admin/idees.php" class="<?= $current_page === 'idees.php' ? 'is-active' : '' ?>">
        <span class="nav-icon"><i class="fa-solid fa-lightbulb"></i></span> Idées
      </a>
    </li>
    <li>
      <a href="<?= BASE_URL ?>/admin/faqs.php" class="<?= $current_page === 'faqs.php' ? 'is-active' : '' ?>">
        <span class="nav-icon"><i class="fa-solid fa-circle-question"></i></span> FAQs
      </a>
    </li>
    <li>
      <a href="<?= BASE_URL ?>/" target="_blank">
        <span class="nav-icon"><i class="fa-solid fa-arrow-up-right-from-square"></i></span> Voir le site
      </a>
    </li>
  </ul>
  <div class="admin-nav__footer">
    <form action="<?= BASE_URL ?>/admin/logout.php" method="post" class="admin-nav__logout">
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
      <button type="submit">Déconnexion</button>
    </form>
  </div>
</nav>