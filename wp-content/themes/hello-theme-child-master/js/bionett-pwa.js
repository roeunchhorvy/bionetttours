/* ===========================
   Bionett PWA – Installation et Service Worker
=========================== */
(function(){
    // Chemin vers le service worker
    const swPath = window.location.origin + '/wp-content/themes/hello-theme-child-master/bionett-pwa-sw.js';

    // ==========================
    // Enregistrement du SW
    // ==========================
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function() {
            navigator.serviceWorker.register(swPath)
                .then(reg => console.log('ServiceWorker Bionett enregistré ✅', reg))
                .catch(err => console.error('Erreur ServiceWorker Bionett ❌', err));
        });
    }

    // ==========================
    // Gestion de l'installation PWA
    // ==========================
    let deferredPrompt;

    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;

        // Créer un bouton d'installation
        const installBtn = document.createElement('button');
        installBtn.textContent = "Installer l'application Bionett";
        Object.assign(installBtn.style, {
            position: 'fixed',
            bottom: '20px',
            right: '20px',
            padding: '10px 20px',
            backgroundColor: '#0073aa',
            color: '#fff',
            border: 'none',
            borderRadius: '5px',
            cursor: 'pointer',
            zIndex: '9999',
            boxShadow: '0 2px 6px rgba(0,0,0,0.2)'
        });
        document.body.appendChild(installBtn);

        installBtn.addEventListener('click', () => {
            installBtn.remove();
            deferredPrompt.prompt();
            deferredPrompt.userChoice.then((choiceResult) => {
                console.log('Choix de l’utilisateur :', choiceResult.outcome);
                deferredPrompt = null;
            });
        });
    });

    // ==========================
    // Optional : nettoyage du prompt
    // ==========================
    window.addEventListener('appinstalled', () => {
        console.log('Bionett installée ✅');
        deferredPrompt = null;
    });

})();
