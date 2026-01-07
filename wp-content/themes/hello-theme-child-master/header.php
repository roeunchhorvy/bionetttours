<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo( 'charset' ); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- PWA manifest -->
  <link rel="manifest" href="<?php echo get_stylesheet_directory_uri(); ?>/manifest.json">

  <?php wp_head(); ?>

  <style>
    /* HEADER */
    .site-header { background-color: #2e7d32; padding: 10px 0; }
    .header-container { max-width: 1200px; margin: auto; display: flex; justify-content: space-between; align-items: center; padding: 0 20px; }
    .header-logo img { height: 60px; display: block; }

    /* MENU PRINCIPAL - desktop */
    .main-menu ul { list-style: none; display: flex; gap: 20px; margin: 0; padding: 0; }
    .main-menu a { color: white; text-decoration: none; font-weight: 500; }

    /* SOUS-MENU desktop */
    .has-submenu { position: relative; }
    .has-submenu > .submenu { 
      display: none;
      position: absolute;
      background-color: #388e3c;
      padding: 8px 0;
      min-width: 220px;
      border-radius: 4px;
      z-index: 1000;
    }
    .has-submenu:hover > .submenu { display: block; }
    .has-submenu .submenu li { padding: 6px 16px; }
    .has-submenu .submenu li a { color: white; display: block; }

    /* HAMBURGER */
    .menu-toggle { display: none; background: none; border: none; cursor: pointer; }
    .menu-toggle span { display: block; width: 26px; height: 2px; background-color: white; margin: 5px 0; border-radius: 1px; }

    /* MOBILE */
    @media (max-width: 768px) {
      .menu-toggle { display: block; }
      .main-menu { 
        display: none; 
        position: absolute;
        top: 64px;
        right: 0;
        left: 0;
        background-color: #2e7d32;
        padding: 12px 16px;
        flex-direction: column;
        z-index: 999;
      }
      .main-menu.active { display: flex; }
      .main-menu ul { flex-direction: column; gap: 0; }

      /* Sous-menu mobile */
      .submenu-toggle {
        float: right;
        cursor: pointer;
        font-size: 0.8em;
        margin-left: 5px;
      }
      .has-submenu > .submenu { display: none; flex-direction: column; padding-left: 15px; }
      .has-submenu.open > .submenu { display: flex; }
    }
  </style>
</head>
<body <?php body_class(); ?>>

<header class="site-header">
  <div class="header-container">
    <!-- Logo -->
    <div class="header-logo">
      <a href="<?php echo esc_url( home_url( '/' ) ); ?>">
        <img src="https://bionetttours.fr/wp-content/uploads/2025/07/logo_Bionett_TOURS-removebg-preview-1.png" alt="Bionett TOURS™">
      </a>
    </div>

    <!-- Bouton hamburger -->
    <button class="menu-toggle" id="menu-toggle" aria-controls="main-menu" aria-expanded="false">
      <span></span>
      <span></span>
      <span></span>
    </button>

    <!-- Menu principal -->
    <nav class="main-menu" id="main-menu">
      <ul>
        <li><a href="/">Accueil</a></li>

        <li class="has-submenu">
          <a href="/services">Nos Services <span class="submenu-toggle">&#9662;</span></a>
          <ul class="submenu">
            <li><a href="/menage-particulier">Ménage particuliers</a></li>
            <li><a href="/entretien-professionnel">Entretien locaux professionnels</a></li>
            <li><a href="/nettoyage-airbnb">Nettoyage locations courte durée</a></li>
            <li><a href="/produits-bio">Produits bio</a></li>
          </ul>
        </li>

        <li><a href="/demande-devis">Devis</a></li>
        <li><a href="/contact">Contact</a></li>

        <li class="has-submenu">
          <a href="/espace-client">Espace client <span class="submenu-toggle">&#9662;</span></a>
          <ul class="submenu">
            <li><a href="/connexion">Connexion</a></li>
            <li><a href="/s-inscrire">S’inscrire</a></li>
            <li><a href="/mon-profil">Mon profil</a></li>
          </ul>
        </li>
      </ul>
    </nav>
  </div>
</header>

<script>
document.addEventListener("DOMContentLoaded", function(){
  const toggle = document.getElementById("menu-toggle");
  const nav = document.getElementById("main-menu");

  // Toggle menu mobile
  toggle.addEventListener("click", function(){
    nav.classList.toggle("active");
    toggle.setAttribute("aria-expanded", nav.classList.contains("active"));
  });

  // Toggle sous-menu mobile
  document.querySelectorAll('.submenu-toggle').forEach(button => {
    button.addEventListener('click', function(e){
      e.preventDefault();
      const parent = this.closest('.has-submenu');
      parent.classList.toggle('open');
    });
  });

  // PWA: register service worker
  if('serviceWorker' in navigator){
    navigator.serviceWorker.register('<?php echo get_stylesheet_directory_uri(); ?>/service-worker.js')
    .then(reg => console.log("Service Worker enregistré.", reg))
    .catch(err => console.log("Erreur Service Worker:", err));
  }
});
</script>

<?php wp_footer(); ?>
</body>
</html>
