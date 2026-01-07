<?php
/**
 * Pied de page personnalisé Bionett TOURS™
 */
?>
<footer class="bionett-footer" style="
    background-color: var(--vert-fonce); 
    color: var(--blanc); 
    padding: 30px 15px; 
    font-family: var(--police); 
    font-size: 14px; 
    text-align:center;
">

    <!-- Navigation Pied de Page -->
    <nav class="footer-menu" aria-label="Menu pied de page" style="margin-bottom: 20px;">
        <ul style="list-style:none; padding:0; margin:0; display:flex; justify-content:center; gap: 20px; flex-wrap: wrap;">
            <li><a href="/conditions-generales-de-vente" style="color: var(--blanc); text-decoration:none;">CGV</a></li>
            <li><a href="/mentions-legales" style="color: var(--blanc); text-decoration:none;">Mentions légales</a></li>
            <li><a href="/plan-du-site" style="color: var(--blanc); text-decoration:none;">Plan du site</a></li>
            <li><a href="/politique-de-confidentialite" style="color: var(--blanc); text-decoration:none;">Confidentialité</a></li>
            <li><a href="/reseaux-sociaux" style="color: var(--blanc); text-decoration:none;">Réseaux sociaux</a></li>
            <li><a href="/besoin-daide" style="color: var(--blanc); text-decoration:none;">Aide</a></li>
            <li><a href="/a-propos" style="color: var(--blanc); text-decoration:none;">À propos</a></li>
        </ul>
    </nav>

    <!-- Contact -->
    <div class="footer-contact" style="margin-top:15px;">
        <p style="margin:5px 0;">
            📞 <a href="tel:+33749946681" style="color: var(--blanc); text-decoration:none;"><strong>07 49 94 66 81</strong></a> 
            | 💬 <a href="https://wa.me/33749946681" target="_blank" rel="noopener" style="color: var(--vert-nature); text-decoration:none;">WhatsApp</a>
        </p>
        <p style="margin:5px 0;">
            📧 <a href="mailto:contact@bionetttours.fr" style="color: var(--blanc); text-decoration:none;">contact@bionetttours.fr</a>
        </p>
    </div>

    <!-- Réseaux Sociaux -->
    <div class="footer-social" style="margin-top:15px;">
        <a href="https://www.facebook.com/bionett.tours" target="_blank" rel="noopener" style="color: var(--blanc); text-decoration:none; margin-right:10px;">Facebook</a>
        <a href="https://www.instagram.com/bionett.tours" target="_blank" rel="noopener" style="color: var(--blanc); text-decoration:none; margin-right:10px;">Instagram</a>
        <a href="https://www.linkedin.com/company/bionett-tours" target="_blank" rel="noopener" style="color: var(--blanc); text-decoration:none;">LinkedIn</a>
    </div>

    <!-- Lien Espace Client Temporaire -->
    <div id="lien-espace-client-temporaire" style="display:none; margin-top:20px;">
        <p>
            🔑 Vous n’avez pas de carte fidélité ? Accédez à votre <a href="/espace-client-temporaire" style="color: var(--vert-nature); text-decoration:underline;">espace client temporaire</a> avec vos identifiants automatiques.
        </p>
    </div>

    <!-- Copyright -->
    <div class="footer-copy" style="margin-top:20px; font-size:12px; opacity:0.8;">
        © <?php echo date('Y'); ?> Bionett TOURS™ – Tous droits réservés
    </div>
</footer>

<?php wp_footer(); ?>
</body>
</html>

