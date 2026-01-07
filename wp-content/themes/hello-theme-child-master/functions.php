<?php
if (!defined('ABSPATH')) exit;

/* ===========================
   Déclarations globales
=========================== */
define('HELLO_ELEMENTOR_CHILD_VERSION', '3.0.0');
define('BIONETT_SECURE_DIR', wp_upload_dir()['basedir'] . '/bionett-pdf-secure/');
define('BIONETT_CALDAV_PASS', 'Cambodgienne37@');

/* ===========================
   Enqueue automatique Front-end
=========================== */
function bionett_enqueue_assets() {
    $theme_dir = get_stylesheet_directory();
    $theme_uri = get_stylesheet_directory_uri();

    // CSS principal
    wp_enqueue_style(
        'hello-elementor-child-style',
        $theme_uri . '/style.css',
        ['hello-elementor-theme-style'],
        HELLO_ELEMENTOR_CHILD_VERSION
    );

    // PWA JS
    $pwa_js_path = $theme_dir . '/js/bionett-pwa.js';
    if (file_exists($pwa_js_path)) {
        wp_enqueue_script(
            'bionett-pwa',
            $theme_uri . '/js/bionett-pwa.js',
            [],
            HELLO_ELEMENTOR_CHILD_VERSION,
            true
        );
    }

    // Tous les autres JS front-end
    $js_dir = $theme_dir . '/js/';
    if (file_exists($js_dir)) {
        $files = scandir($js_dir);
        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) === 'js') {
                // Exclure les scripts admin stricts
                if (in_array($file, ['bionett-dashboard.js'])) continue;

                $handle = 'bionett-' . str_replace('.js','',$file);
                wp_enqueue_script(
                    $handle,
                    $theme_uri . '/js/' . $file,
                    ['jquery'],
                    HELLO_ELEMENTOR_CHILD_VERSION,
                    true
                );

                // Localize pour certains scripts front-end
                if (in_array($file, ['bionett-planning.js','bionett-client-calendar.js'])) {
                    wp_localize_script($handle, 'bionettPlanning', [
                        'ajax_url' => admin_url('admin-ajax.php'),
                        'nonce'    => wp_create_nonce('bionett_planning_nonce'),
                    ]);
                }
            }
        }
    }
}
add_action('wp_enqueue_scripts', 'bionett_enqueue_assets', 20);

/* ===========================
   Manifest PWA
=========================== */
add_action('wp_head', function(){
    echo '<link rel="manifest" href="' . esc_url(get_stylesheet_directory_uri() . '/manifest.json') . '">';
});

/* ===========================
   Enqueue automatique Admin
=========================== */
function bionett_enqueue_all_admin_assets($hook) {

    $allowed_hooks = [
        'toplevel_page_bionett-admin',
        'bionett_page_bionett-clients-docs',
        'bionett_page_bionett-create-client',
        'bionett_page_bionett-planning',
        'bionett_page_bionett-upload-files',
    ];
    if (!in_array($hook, $allowed_hooks)) return;

    $theme_dir = get_stylesheet_directory();
    $theme_uri = get_stylesheet_directory_uri();
    $js_dir = $theme_dir . '/js/';

    if (file_exists($js_dir)) {
        $files = scandir($js_dir);
        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) === 'js') {
                $handle = 'bionett-' . str_replace('.js','',$file);
                wp_enqueue_script(
                    $handle,
                    $theme_uri . '/js/' . $file,
                    ['jquery'],
                    HELLO_ELEMENTOR_CHILD_VERSION,
                    true
                );

                // Localize pour tous les scripts admin
                if (in_array($file, ['bionett-dashboard.js','bionett-planning.js','bionett-client-calendar.js'])) {
                    wp_localize_script($handle, 'bionett_ajax', [
                        'ajaxurl' => admin_url('admin-ajax.php'),
                        'nonce'   => wp_create_nonce('bionett_update_points')
                    ]);
                }
            }
        }
    }
}
add_action('admin_enqueue_scripts','bionett_enqueue_all_admin_assets');

/* ===========================
   Gestion Fidélité
=========================== */
function bionett_get_numero_fidelite($uid = 0) {
    $uid = $uid ?: get_current_user_id();
    if (!$uid) return '';
    $n = get_user_meta($uid, 'bionett_numero_fidelite', true);
    if (!$n) {
        $n = strtoupper(uniqid('FID-'));
        update_user_meta($uid, 'bionett_numero_fidelite', $n);
    }
    return $n;
}

function bionett_get_points_fidelite($uid = 0) {
    return intval(get_user_meta($uid ?: get_current_user_id(), 'bionett_points_fidelite', true));
}

function bionett_mettre_a_jour_niveau_fidelite_points($uid) {
    if (!$uid) return '';
    $p = bionett_get_points_fidelite($uid);
    if ($p >= 5000) $niveau = 'Client Elite (5% réduction)';
    elseif ($p >= 3000) $niveau = 'Client Premium (3% réduction)';
    elseif ($p >= 2000) $niveau = 'Client Fidèle (2% réduction)';
    elseif ($p >= 1000) $niveau = 'Client Découverte (1% réduction)';
    else $niveau = 'Client Standard';
    update_user_meta($uid, 'niveau_fidelite', $niveau);
    return $niveau;
}

function bionett_ajouter_points_fidelite($uid, $montant) {
    if (!$uid || !$montant) return;
    $points_gagnes = floor(floatval($montant) / 10);
    $total = bionett_get_points_fidelite($uid) + $points_gagnes;
    update_user_meta($uid, 'bionett_points_fidelite', $total);
    bionett_mettre_a_jour_niveau_fidelite_points($uid);
}

/* ===========================
   Ultimate Member – onglets personnalisés
=========================== */
function bionett_ajouter_onglets_um($tabs) {
    $tabs['carte-fidelite'] = ['name'=>'Carte Fidélité','icon'=>'um-icon-star','custom'=>true,'position'=>50];
    $tabs['confirmation-paiement'] = ['name'=>'Paiement','icon'=>'um-faicon-credit-card','custom'=>true,'position'=>60];
    $tabs['planning'] = ['name'=>'Planning','icon'=>'um-faicon-calendar','custom'=>true,'position'=>70];
    $tabs['mes-devis'] = ['name'=>'Mes Devis','icon'=>'um-icon-document','custom'=>true,'position'=>40];

    if (is_user_logged_in()) {
        $user = wp_get_current_user();
        $roles = (array) $user->roles;
        if (in_array('intervenant_Bionett', $roles) || in_array('administrator', $roles)) {
            $tabs['ajouter-points'] = ['name'=>'Ajouter Points','icon'=>'um-faicon-plus','custom'=>true,'position'=>80];
        }
    }
    return $tabs;
}
add_filter('um_profile_tabs','bionett_ajouter_onglets_um',1000);

/* Contenu des onglets sans echo direct */
add_action('um_profile_content_carte-fidelite_default', function() {
    return do_shortcode('[bionett_carte_fidelite]');
});
add_action('um_profile_content_confirmation-paiement_default', function() {
    return do_shortcode('[contact-form-7 id="3013346" title="Confirmation Paiement Packs Bionett TOURS™"]');
});
add_action('um_profile_content_planning_default', function() {
    return do_shortcode('[bionett_prochaine_intervention]');
});
add_action('um_profile_content_mes-devis_default', function() {
    return do_shortcode('[bionett_devis_perso]') . do_shortcode('[contact-form-7 id="b5a5349" title="Confirmation de devis"]');
});
add_action('um_profile_content_ajouter-points_default', function() {
    return do_shortcode('[bionett_ajout_points_fidelite]');
});

/* ===========================
   ADMIN : Menu & Pages
=========================== */
function bionett_admin_menu() {
    add_menu_page('Bionett Admin', 'Bionett', 'manage_options', 'bionett-admin', 'bionett_admin_dashboard', 'dashicons-businessman', 2);
    add_submenu_page('bionett-admin', 'Clients & Documents', 'Clients & Documents', 'manage_options', 'bionett-clients-docs', 'bionett_admin_clients_docs_page');
    add_submenu_page('bionett-admin', 'Créer Client', 'Créer Client', 'manage_options', 'bionett-create-client', 'bionett_admin_create_client_page');
    add_submenu_page('bionett-admin', 'Planning', 'Planning', 'manage_options', 'bionett-planning', 'bionett_admin_planning_page');
    add_submenu_page('bionett-admin', 'Uploader Fichiers', 'Uploader Fichiers', 'manage_options', 'bionett-upload-files', 'bionett_admin_upload_files_page');
}
add_action('admin_menu', 'bionett_admin_menu');

/* ===========================
   DASHBOARD ADMIN
=========================== */
function bionett_admin_dashboard() {
    echo '<div class="wrap"><h1>📊 Tableau de bord Bionett</h1>';
    echo '<p>Bienvenue dans l’espace admin. Gérez vos clients, fichiers, interventions et points fidélité.</p>';
    echo '</div>';
}

/* ===========================
   PAGE CRÉER CLIENT
=========================== */
function bionett_admin_create_client_page() {
    if (!current_user_can('manage_options')) return;

    echo '<div class="wrap"><h1>➕ Créer un Client / Espace UM</h1>';

    if (isset($_POST['bionett_create_client_nonce']) && wp_verify_nonce($_POST['bionett_create_client_nonce'], 'bionett_create_client')) {
        $username = sanitize_user($_POST['username'] ?? '');
        $email = sanitize_email($_POST['email'] ?? '');
        $password = sanitize_text_field($_POST['password'] ?? '');

        if (!$username || !$email || !$password) {
            echo '<div class="notice notice-error"><p>❌ Tous les champs sont obligatoires.</p></div>';
        } elseif (!username_exists($username) && !email_exists($email)) {
            $user_id = wp_create_user($username, $password, $email);
            if ($user_id && !is_wp_error($user_id)) {
                $user = new WP_User($user_id);
                $user->set_role('subscriber'); // rôle par défaut (ou changer si nécessaire)
                echo '<div class="notice notice-success"><p>✅ Client créé avec succès (ID ' . intval($user_id) . ').</p></div>';
            } else {
                echo '<div class="notice notice-error"><p>❌ Erreur lors de la création du client.</p></div>';
            }
        } else {
            echo '<div class="notice notice-error"><p>❌ Nom ou email déjà utilisé.</p></div>';
        }
    }

    echo '<form method="post">';
    wp_nonce_field('bionett_create_client', 'bionett_create_client_nonce');
    echo '<label>Nom utilisateur :</label> <input type="text" name="username" required><br><br>';
    echo '<label>Email :</label> <input type="email" name="email" required><br><br>';
    echo '<label>Mot de passe :</label> <input type="text" name="password" required><br><br>';
    echo '<button class="button button-primary" type="submit">Créer Client</button>';
    echo '</form></div>';
}

/* ===========================
   PAGE Uploader fichiers (simple)
=========================== */
function bionett_admin_upload_files_page() {
    if (!current_user_can('manage_options')) return;

    if (isset($_POST['bionett_upload_file_nonce']) && wp_verify_nonce($_POST['bionett_upload_file_nonce'], 'bionett_upload_file')) {
        $user_id = intval($_POST['user_id'] ?? 0);
        $type = sanitize_text_field($_POST['type'] ?? 'autre');
        $file = $_FILES['file_upload'] ?? null;

        if ($user_id && $type && $file && isset($file['tmp_name']) && $file['error'] === UPLOAD_ERR_OK) {
            if (bionett_admin_upload_file($user_id, $file, $type)) {
                echo '<div class="notice notice-success"><p>✅ Fichier uploadé avec succès.</p></div>';
            } else {
                echo '<div class="notice notice-error"><p>❌ Erreur lors de l’upload. Vérifiez les permissions du dossier.</p></div>';
            }
        } else {
            echo '<div class="notice notice-error"><p>❌ Paramètres d\'upload invalides.</p></div>';
        }
    }

    $users = get_users();
    echo '<div class="wrap"><h1>📁 Uploader Fichiers client</h1>';
    echo '<form method="post" enctype="multipart/form-data">';
    wp_nonce_field('bionett_upload_file', 'bionett_upload_file_nonce');
    echo '<label>Client :</label> <select name="user_id">';
    foreach ($users as $user) {
        echo '<option value="' . intval($user->ID) . '">' . esc_html($user->display_name) . ' (ID ' . intval($user->ID) . ')</option>';
    }
    echo '</select><br><br>';
    echo '<label>Type :</label> <select name="type"><option value="devis">Devis</option><option value="facture">Facture / Paiement</option><option value="autre">Autres</option></select><br><br>';
    echo '<label>Fichier :</label> <input type="file" name="file_upload" required><br><br>';
    echo '<button class="button button-primary" type="submit">Uploader</button>';
    echo '</form></div>';
}

/* ===========================
   Upload helper
=========================== */
function bionett_admin_upload_file($user_id, $file, $type) {
    if (!file_exists(BIONETT_SECURE_DIR)) {
        if (!wp_mkdir_p(BIONETT_SECURE_DIR)) return false;
        @chmod(BIONETT_SECURE_DIR, 0755);
    }
    $user_dir = trailingslashit(BIONETT_SECURE_DIR) . intval($user_id) . '/';
    if (!file_exists($user_dir)) {
        if (!wp_mkdir_p($user_dir)) return false;
        @chmod($user_dir, 0755);
    }
    $type_dir = trailingslashit($user_dir) . sanitize_file_name($type) . '/';
    if (!file_exists($type_dir)) {
        if (!wp_mkdir_p($type_dir)) return false;
        @chmod($type_dir, 0755);
    }

    $filename = sanitize_file_name($file['name']);
    $target = $type_dir . $filename;

    // Si fichier existe, on peut rajouter un suffixe pour éviter collisions
    if (file_exists($target)) {
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        $base = pathinfo($filename, PATHINFO_FILENAME);
        $filename = $base . '-' . time() . '.' . $ext;
        $target = $type_dir . $filename;
    }

    if (move_uploaded_file($file['tmp_name'], $target)) {
        $meta_key = 'bionett_files_' . sanitize_key($type);
        $existing = get_user_meta($user_id, $meta_key, true) ?: [];
        $existing[] = ['name' => $filename, 'path' => $target];
        update_user_meta($user_id, $meta_key, $existing);
        return true;
    }
    return false;
}

/* ===========================
   Suppression fichiers (admin)
=========================== */
add_action('wp_ajax_bionett_delete_file', 'bionett_delete_file_ajax');
function bionett_delete_file_ajax() {
    if (!current_user_can('manage_options')) wp_die('Non autorisé');

    $user_id = intval($_GET['user_id'] ?? 0);
    $file_index = intval($_GET['file_index'] ?? -1);
    $type = sanitize_text_field($_GET['type'] ?? 'autre');

    $meta_key = 'bionett_files_' . sanitize_key($type);
    $files = get_user_meta($user_id, $meta_key, true) ?: [];
    if (!isset($files[$file_index])) wp_die('Fichier introuvable');

    $file_path = $files[$file_index]['path'] ?? '';
    if ($file_path && file_exists($file_path)) {
        @unlink($file_path);
    }

    array_splice($files, $file_index, 1);
    update_user_meta($user_id, $meta_key, $files);

    // Retour vers la page admin
    $redirect = wp_get_referer() ? wp_get_referer() : admin_url('admin.php?page=bionett-clients-docs');
    wp_safe_redirect($redirect);
    exit;
}

/* ===========================
   Téléchargement sécurisé (admin)
   (admin utilise bionett_download_file_ajax)
=========================== */
add_action('wp_ajax_bionett_download_file', 'bionett_download_file_ajax');
function bionett_download_file_ajax() {
    if (!current_user_can('manage_options')) wp_die('Non autorisé');

    $user_id = intval($_GET['user_id'] ?? 0);
    $file_index = intval($_GET['file_index'] ?? -1);
    $type = sanitize_text_field($_GET['type'] ?? 'autre');

    $files = get_user_meta($user_id, 'bionett_files_' . sanitize_key($type), true) ?: [];
    if (!isset($files[$file_index])) wp_die('Fichier introuvable');

    $file_path = $files[$file_index]['path'] ?? '';
    if (!$file_path || !file_exists($file_path)) wp_die('Fichier introuvable');

    // Forcer téléchargement
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($file_path) . '"');
    header('Content-Length: ' . filesize($file_path));
    header('Cache-Control: private');
    flush();
    readfile($file_path);
    exit;
}

/* ===========================
   Téléchargement sécurisé (client)
   accessible via AJAX admin-ajax.php?action=bionett_client_download_file&_wpnonce=...
=========================== */
add_action('wp_ajax_bionett_client_download_file', 'bionett_client_download_file_ajax');
function bionett_client_download_file_ajax() {
    if (!is_user_logged_in()) wp_die('Non autorisé');

    $nonce_expected = 'bionett_client_download_file_' . get_current_user_id();
    if (!isset($_GET['_wpnonce']) || !wp_verify_nonce($_GET['_wpnonce'], $nonce_expected)) wp_die('Non autorisé');

    $user_id = get_current_user_id();
    $file_index = intval($_GET['file_index'] ?? -1);
    $type = sanitize_text_field($_GET['type'] ?? 'autre');

    $files = get_user_meta($user_id, 'bionett_files_' . sanitize_key($type), true) ?: [];
    if (!isset($files[$file_index])) wp_die('Fichier introuvable');

    $file_path = $files[$file_index]['path'] ?? '';
    if (!$file_path || !file_exists($file_path)) wp_die('Fichier introuvable');

    // Enregistrer téléchargement
    $downloads = get_user_meta($user_id, 'bionett_downloads', true) ?: [];
    $downloads[] = [
        'file' => $files[$file_index]['name'],
        'type' => $type,
        'date' => current_time('mysql'),
    ];
    update_user_meta($user_id, 'bionett_downloads', $downloads);

    // Forcer téléchargement (PDF)
    header('Content-Description: File Transfer');
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . basename($file_path) . '"');
    header('Content-Transfer-Encoding: binary');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($file_path));
    flush();
    readfile($file_path);
    exit;
}

/* ===========================
   PAGE CLIENTS & DOCUMENTS (ADMIN)
   Points fidélité AJAX + Remplacement fichiers
=========================== */
function bionett_admin_clients_docs_page() {
    if (!current_user_can('manage_options')) return;

    // === Gestion remplacement fichier ===
    if (isset($_POST['bionett_replace_file'], $_POST['_wpnonce']) &&
        wp_verify_nonce($_POST['_wpnonce'], 'bionett_replace_file')) {

        $user_id = intval($_POST['user_id'] ?? 0);
        $file_index = intval($_POST['file_index'] ?? -1);
        $type = sanitize_text_field($_POST['type'] ?? 'autre');
        $file = $_FILES['file_upload'] ?? null;

        if ($user_id && $file && $file_index >= 0 && isset($file['tmp_name']) && $file['error'] === UPLOAD_ERR_OK) {
            $meta_key = 'bionett_files_' . sanitize_key($type);
            $files = get_user_meta($user_id, $meta_key, true) ?: [];

            if (isset($files[$file_index])) {
                // Suppression ancien fichier
                $old_path = $files[$file_index]['path'] ?? '';
                if ($old_path && file_exists($old_path)) @unlink($old_path);

                $filename = sanitize_file_name($file['name']);
                $target_dir = trailingslashit(BIONETT_SECURE_DIR) . $user_id . '/' . $type . '/';
                if (!file_exists($target_dir)) wp_mkdir_p($target_dir);
                $target = $target_dir . $filename;

                if (move_uploaded_file($file['tmp_name'], $target)) {
                    $files[$file_index] = ['name'=>$filename,'path'=>$target];
                    update_user_meta($user_id,$meta_key,$files);
                    add_action('admin_notices', function(){ echo '<div class="notice notice-success"><p>♻️ Fichier remplacé avec succès.</p></div>'; });
                } else {
                    add_action('admin_notices', function(){ echo '<div class="notice notice-error"><p>❌ Erreur lors du remplacement.</p></div>'; });
                }
            }
        }
    }

    // === Affichage page ===
    echo '<div class="wrap"><h1>👥 Clients et documents</h1>';

    $users = get_users();
    foreach ($users as $user) {
        $user_id = $user->ID;
        echo '<h2>' . esc_html($user->display_name) . ' (ID ' . intval($user_id) . ')</h2>';

        // === Points fidélité ===
        $points = bionett_get_points_fidelite($user_id);
        $niveau = get_user_meta($user_id,'niveau_fidelite',true) ?: 'Client Standard';
        echo "<p>🏆 Points fidélité : <span id='bionett-points-{$user_id}'>" . esc_html($points) . "</span> | Niveau : " . esc_html($niveau) . "</p>";

        echo '<div class="bionett-points-container">';
        echo '<input type="number" id="bionett-points-input-' . $user_id . '" placeholder="Nombre de points" required> ';
        echo '<button class="button bionett-add-points" data-user="' . $user_id . '" disabled>➕ Ajouter</button> ';
        echo '<button class="button bionett-remove-points" data-user="' . $user_id . '" disabled>➖ Retirer</button>';
        echo '<span id="bionett-points-msg-' . $user_id . '"></span>';
        echo '</div>';

        // === Fichiers ===
        $file_types = ['devis'=>'Devis','facture'=>'Factures / Paiements','autre'=>'Autres'];
        foreach($file_types as $key=>$label){
            $files = get_user_meta($user_id,'bionett_files_'.$key,true) ?: [];
            echo "<h4>{$label}</h4>";
            if($files){
                echo '<ul>';
                foreach($files as $index=>$f){
                    $nonce = wp_create_nonce('bionett_client_download_file_' . $user_id);
                    $download_link = admin_url("admin-ajax.php?action=bionett_client_download_file&file_index={$index}&type={$key}&_wpnonce={$nonce}");
                    $delete_link = wp_nonce_url(admin_url("admin-ajax.php?action=bionett_delete_file&user_id={$user_id}&file_index={$index}&type={$key}"), 'bionett_delete_file_'.$user_id);

                    // Formulaire remplacement inline
                    $replace_form = '<form method="post" enctype="multipart/form-data" style="display:inline-block;margin-left:10px;">';
                    $replace_form .= wp_nonce_field('bionett_replace_file','_wpnonce',true,false);
                    $replace_form .= '<input type="hidden" name="user_id" value="' . intval($user_id) . '">';
                    $replace_form .= '<input type="hidden" name="type" value="' . esc_attr($key) . '">';
                    $replace_form .= '<input type="hidden" name="file_index" value="' . intval($index) . '">';
                    $replace_form .= '<input type="file" name="file_upload" required style="display:inline-block;width:auto;">';
                    $replace_form .= ' <button type="submit" name="bionett_replace_file" class="button">♻️ Remplacer</button></form>';

                    echo '<li>' . esc_html($f['name']) . ' - <a href="' . esc_url($download_link) . '" target="_blank">Télécharger</a> | <a href="' . esc_url($delete_link) . '">Supprimer</a> ' . $replace_form . '</li>';
                }
                echo '</ul>';
            } else {
                echo '<p>📭 Aucun fichier disponible.</p>';
            }
        }

        // === Interventions ===
        $interventions = get_user_meta($user_id,'bionett_interventions',true) ?: [];
        echo '<h4>🗓 Interventions</h4>';
        if($interventions){
            echo '<ul>';
            foreach($interventions as $inter){
                echo '<li>' . esc_html($inter['date'].' – '.$inter['description'].' ('.$inter['status'].')') . '</li>';
            }
            echo '</ul>';
        } else {
            echo '<p>📭 Aucune intervention planifiée.</p>';
        }

        echo '<hr>';
    }

    echo '</div>';
}

/* ===========================
   CSS Admin pour boutons points fidélité
=========================== */
function bionett_admin_styles() {
    echo '<style>
        .bionett-points-container { margin-bottom:10px; }
        .bionett-points-container input[type="number"] { width:80px; margin-right:5px; padding:2px 5px; }
        .bionett-points-container .button { margin-right:5px; }
        .bionett-points-container span { margin-left:10px; font-weight:bold; }
    </style>';
}
add_action('admin_head','bionett_admin_styles');

/* ===========================
   JS Admin : Ajouter / Retirer points
=========================== */
function bionett_admin_points_js(){ ?>
<script>
jQuery(document).ready(function($){
    $('.bionett-points-container input[type="number"]').on('input', function(){
        var val = $(this).val();
        var container = $(this).closest('.bionett-points-container');
        container.find('.bionett-add-points, .bionett-remove-points').prop('disabled', val === '' || isNaN(val));
    });

    $('.bionett-add-points, .bionett-remove-points').click(function(e){
        e.preventDefault();
        var user_id = $(this).data('user');
        var input = $('#bionett-points-input-' + user_id);
        var points = parseInt(input.val());
        var is_add = $(this).hasClass('bionett-add-points');
        var msg = $('#bionett-points-msg-' + user_id);

        if(isNaN(points)) return;

        $.post(ajaxurl,{
            action:'bionett_update_points',
            user_id:user_id,
            points:points,
            add:is_add?1:0,
            _wpnonce:'<?php echo wp_create_nonce('bionett_update_points'); ?>'
        }, function(response){
            if(response.success){
                $('#bionett-points-'+user_id).text(response.data.new_points);
                msg.text('✅ Points mis à jour').css('color','green');
                input.val('');
                $('.bionett-add-points, .bionett-remove-points').prop('disabled',true);
            } else {
                msg.text('❌ Erreur').css('color','red');
            }
        });
    });
});
</script>
<?php }
add_action('admin_footer','bionett_admin_points_js');

/* ===========================
   Ajax handler pour mettre à jour points fidélité
=========================== */
function bionett_update_points_ajax(){
    check_ajax_referer('bionett_update_points');

    if(!current_user_can('manage_options')) wp_send_json_error();

    $user_id = intval($_POST['user_id'] ?? 0);
    $points_change = intval($_POST['points'] ?? 0);
    $add = intval($_POST['add'] ?? 1);

    if(!$user_id || $points_change <= 0) wp_send_json_error();

    $current = bionett_get_points_fidelite($user_id);
    $new_points = $add ? $current + $points_change : max(0,$current-$points_change);
    update_user_meta($user_id,'bionett_points_fidelite',$new_points);

    wp_send_json_success(['new_points'=>$new_points]);
}
add_action('wp_ajax_bionett_update_points','bionett_update_points_ajax');

/* ===========================
   PAGE ADMIN : Planning Bionett
=========================== */
function bionett_admin_planning_page() {
    if(!current_user_can('manage_options')) return;

    echo '<div class="wrap"><h1>📅 Planning Bionett</h1>';
    $users = get_users();

    foreach($users as $user){
        $user_id = $user->ID;
        echo '<h2>'.esc_html($user->display_name).' (ID '.$user_id.')</h2>';

        $interventions = get_user_meta($user_id,'bionett_interventions',true) ?: [];

        echo '<table border="1" cellspacing="0" cellpadding="5">';
        echo '<tr><th>Heure</th><th>Description</th><th>Status</th><th>Actions</th></tr>';

        $all_hours = ["07:00","08:00","09:00","10:00","11:00","12:00","13:00","14:00","15:00","16:00"];
        $today = date('Y-m-d');

        foreach($all_hours as $hour){
            $found = null;
            foreach($interventions as $i=>$inter){
                if($inter['date']===$today && $inter['heure']===$hour){ $found=$inter; $index=$i; break; }
            }

            echo '<tr>';
            echo '<td>'.$hour.'</td>';

            if($found){
                $status = $found['status'] ?? 'libre';
                echo '<td>'.esc_html($found['description']).'</td>';
                echo '<td>'.esc_html($status).'</td>';
                echo '<td>
                    <button class="button bionett-status-btn" data-user="'.$user_id.'" data-index="'.$index.'" data-status="validée">✅ Valider</button>
                    <button class="button bionett-status-btn" data-user="'.$user_id.'" data-index="'.$index.'" data-status="cancel">❌ Annuler</button>
                    <button class="button bionett-status-btn" data-user="'.$user_id.'" data-index="'.$index.'" data-status="bloqué">🔒 Bloquer</button>
                    <button class="button bionett-status-btn" data-user="'.$user_id.'" data-index="'.$index.'" data-status="libre">🟢 Libre</button>
                </td>';
            } else {
                echo '<td>–</td><td>–</td>';
                echo '<td><button class="button bionett-add-intervention" data-user="'.$user_id.'" data-date="'.$today.'" data-hour="'.$hour.'">➕ Ajouter</button></td>';
            }

            echo '</tr>';
        }

        echo '</table><br>';
    }

    echo '</div>';
}

/* ===========================
   Remplacement fichier (admin page clients & docs)
   (handled inside bionett_admin_clients_docs_page below)
=========================== */

/* ===========================
   SHORTCODES CLIENTS
=========================== */
function bionett_points_fidelite_shortcode() {
    if(!is_user_logged_in()) return '<p>🔒 Connectez-vous pour voir vos points.</p>';

    $user_id = get_current_user_id();
    $points = bionett_get_points_fidelite($user_id);
    $niveau = get_user_meta($user_id, 'niveau_fidelite', true) ?: 'Client Standard';
    $numero = bionett_get_numero_fidelite($user_id);

    $qr_url = get_user_meta($user_id, 'bionett_qr_fidelite', true);
    if (!$qr_url) {
        $qr_url = "https://api.qrserver.com/v1/create-qr-code/?data=" . urlencode($numero) . "&size=150x150";
        update_user_meta($user_id, 'bionett_qr_fidelite', $qr_url);
    }

    return '<div class="bionett-points">
                <h3>🏆 Carte fidélité</h3>
                <p><strong>Points :</strong> ' . esc_html($points) . '</p>
                <p><strong>Niveau :</strong> ' . esc_html($niveau) . '</p>
                <p><strong>Numéro :</strong> ' . esc_html($numero) . '</p>
                <img src="' . esc_url($qr_url) . '" alt="QR carte fidélité">
            </div>';
}
add_shortcode('bionett_carte_fidelite', 'bionett_points_fidelite_shortcode');

function bionett_mes_devis_shortcode() {
    if(!is_user_logged_in()) return '<p>🔒 Connectez-vous pour voir vos devis.</p>';
    $user_id = get_current_user_id();
    $devis_files = get_user_meta($user_id, 'bionett_files_devis', true) ?: [];
    if (empty($devis_files)) return '<p>📭 Aucun devis disponible.</p>';

    $output = '<div class="bionett-mes-devis"><h3>📄 Mes devis</h3><ul>';
    foreach ($devis_files as $index => $file) {
        $nonce = wp_create_nonce('bionett_client_download_file_' . $user_id);
        $url = admin_url("admin-ajax.php?action=bionett_client_download_file&file_index={$index}&type=devis&_wpnonce={$nonce}");
        $output .= '<li><a href="' . esc_url($url) . '" target="_blank">Télécharger devis PDF</a></li>';
    }
    $output .= '</ul></div>';
    return $output;
}
add_shortcode('bionett_mes_devis', 'bionett_mes_devis_shortcode');

function bionett_mes_factures_shortcode() {
    if(!is_user_logged_in()) return '<p>🔒 Connectez-vous pour voir vos factures / paiements.</p>';
    $user_id = get_current_user_id();
    $factures_files = get_user_meta($user_id, 'bionett_files_facture', true) ?: [];
    if (empty($factures_files)) return '<p>📭 Aucune facture disponible.</p>';

    $output = '<div class="bionett-mes-factures"><h3>💰 Mes factures / paiements</h3><ul>';
    foreach ($factures_files as $index => $file) {
        $nonce = wp_create_nonce('bionett_client_download_file_' . $user_id);
        $url = admin_url("admin-ajax.php?action=bionett_client_download_file&file_index={$index}&type=facture&_wpnonce={$nonce}");
        $output .= '<li><a href="' . esc_url($url) . '" target="_blank">Télécharger PDF</a></li>';
    }
    $output .= '</ul></div>';
    return $output;
}
add_shortcode('bionett_mes_factures', 'bionett_mes_factures_shortcode');

/* ===========================
   Shortcode : Prochaine intervention client
=========================== */
function bionett_prochaine_intervention_shortcode() {
    if (!is_user_logged_in()) return '<p>🔒 Connectez-vous pour voir vos interventions.</p>';

    $user_id = get_current_user_id();
    $interventions = get_user_meta($user_id, 'bionett_interventions', true) ?: [];

    // Filtrer uniquement les interventions avec paiement validé
    $valides = array_filter($interventions, function($i){
        return isset($i['paiement']) && $i['paiement'] === 'validé';
    });

    // Trier par date croissante
    usort($valides, function($a, $b){
        return strtotime($a['date'].' '.$a['heure_debut']) - strtotime($b['date'].' '.$b['heure_debut']);
    });

    $prochaine = $valides[0] ?? null;

    if(!$prochaine) return '<p>📅 Aucune intervention prévue pour le moment.</p>';

    ob_start(); ?>
    <div class="bionett-prochaine-intervention">
        <strong>Prochaine intervention :</strong><br>
        Date : <?php echo esc_html($prochaine['date']); ?><br>
        Heure : <?php echo esc_html($prochaine['heure_debut'] . ' - ' . $prochaine['heure_fin']); ?><br>
        Adresse : <?php echo esc_html($prochaine['adresse']); ?><br>
        Statut : <?php echo esc_html($prochaine['status']); ?>
    </div>
    <style>
        .bionett-prochaine-intervention { background:#f7f7f7; padding:15px; border-radius:8px; box-shadow:0 2px 6px rgba(0,0,0,0.1); font-family:Arial,sans-serif; margin-bottom:20px; }
        .bionett-prochaine-intervention strong { color:#0073aa; }
    </style>
    <?php

    return ob_get_clean();
}
add_shortcode('bionett_prochaine_intervention','bionett_prochaine_intervention_shortcode');

/* ===========================
   Shortcode unique : Calendrier Interventions
   type = client | cf7
=========================== */
function bionett_calendar_shortcode($atts) {
    if (!is_user_logged_in()) return '<p>🔒 Connectez-vous pour accéder au calendrier.</p>';

    $atts = shortcode_atts(['type' => 'client'], $atts);

    $user_id  = get_current_user_id();
    $is_admin = current_user_can('manage_options');
    $interventions = get_user_meta($user_id, 'bionett_interventions', true) ?: [];

    // Charger FullCalendar et JS
    wp_enqueue_style('fullcalendar-css','https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.css');
    wp_enqueue_script('fullcalendar-js','https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.js',['jquery'],'6.1.8',true);
    wp_enqueue_script('bionett-client-calendar', get_stylesheet_directory_uri().'/js/bionett-planning.js',['jquery','fullcalendar-js'],'1.0',true);

    wp_localize_script('bionett-client-calendar','bionettPlanning',[
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('bionett_planning_nonce'),
        'interventions' => $interventions
    ]);

    ob_start();

    /* =========================
       VERSION CLIENT
    ========================= */
    if($atts['type'] === 'client'):
        $valid_interventions = array_filter($interventions, function($i){
            return isset($i['status']) && $i['status'] === 'validé';
        });
        usort($valid_interventions, function($a,$b){
            return strtotime($a['date'].' '.$a['heure']) - strtotime($b['date'].' '.$b['heure']);
        });
        $next_intervention = reset($valid_interventions);
        ?>
        <div class="bionett-next-intervention">
            <?php if($next_intervention): ?>
                <p><strong>Prochaine intervention :</strong></p>
                <p>Date : <?php echo esc_html($next_intervention['date']); ?></p>
                <p>Heure : <?php echo esc_html($next_intervention['heure']); ?></p>
                <p>Adresse : <?php echo esc_html($next_intervention['adresse'] ?? 'Non renseignée'); ?></p>
                <p>Statut : <?php echo esc_html($next_intervention['status']); ?></p>
            <?php else: ?>
                <p>Aucune intervention planifiée pour le moment.</p>
            <?php endif; ?>
        </div>

        <?php if($is_admin): ?>
            <div id="bionett-calendar-container"></div>
            <form class="bionett-add-intervention-form">
                <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
                <label>Date* :</label>
                <input type="date" name="date" id="bionett-date" required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                <label>Heure* :</label>
                <select name="heure" id="bionett-heure" required>
                    <option value="">Sélectionnez une heure</option>
                </select>
                <label>Description :</label>
                <input type="text" name="description" required>
                <button type="submit">Ajouter intervention</button>
            </form>
        <?php endif;
    endif;

    /* =========================
       VERSION CF7 (3 dates)
    ========================= */
    if($atts['type'] === 'cf7'): 
        $min_date = date('Y-m-d', strtotime('+1 day')); ?>
        <form class="bionett-add-intervention-form" id="bionett-form-cf7">
            <input type="hidden" name="action" value="bionett_save_intervention_cf7">
            <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('bionett_cf7_nonce'); ?>">
            <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">

            <?php for($i=1; $i<=3; $i++): ?>
                <p>Date <?php echo $i; ?><?php echo $i===1?'*':''; ?> :
                    <input 
                        type="date" 
                        name="date<?php echo $i; ?>" 
                        id="date<?php echo $i; ?>" 
                        min="<?php echo $min_date; ?>" 
                        <?php echo $i===1?'required':''; ?>>
                </p>
                <p>Heure <?php echo $i; ?><?php echo $i===1?'*':''; ?> :
                    <select name="heure<?php echo $i; ?>" id="heure<?php echo $i; ?>" <?php echo $i===1?'required':''; ?>>
                        <option value="">Sélectionnez une heure</option>
                    </select>
                </p>
            <?php endfor; ?>

            <p>Description : <input type="text" name="bionett-description" required></p>
            <button type="submit">Ajouter interventions</button>
        </form>

        <div id="bionett-calendar-container-cf7"
             class="bionett-mes-interventions-cf7"
             data-user="<?php echo $user_id; ?>"
             data-interventions='<?php echo json_encode($interventions); ?>'>
        </div>
    <?php endif;

    return ob_get_clean();
}
add_shortcode('bionett_calendar','bionett_calendar_shortcode');


/* ===========================
   AJAX : Sauvegarde Interventions CF7
=========================== */
add_action('wp_ajax_bionett_save_intervention_cf7', 'bionett_save_intervention_cf7');
add_action('wp_ajax_nopriv_bionett_save_intervention_cf7', 'bionett_save_intervention_cf7');

function bionett_save_intervention_cf7() {
    check_ajax_referer('bionett_cf7_nonce','nonce');

    $user_id = intval($_POST['user_id']);
    if (!$user_id) wp_send_json_error('Utilisateur non valide.');

    $description = sanitize_text_field($_POST['bionett-description']);
    $interventions = get_user_meta($user_id, 'bionett_interventions', true) ?: [];

    // Vérifier les 3 dates
    for ($i=1; $i<=3; $i++) {
        if (empty($_POST["date$i"])) continue;
        $date = sanitize_text_field($_POST["date$i"]);
        $heure = sanitize_text_field($_POST["heure$i"]);

        // Vérification 24h minimum
        if (strtotime($date) < strtotime('+24 hours')) {
            wp_send_json_error("⚠️ La date $date doit être au moins 24h à l’avance.");
        }

        $interventions[] = [
            'date' => $date,
            'heure' => $heure,
            'description' => $description,
            'status' => 'en attente'
        ];
    }

    update_user_meta($user_id, 'bionett_interventions', $interventions);

    wp_send_json_success('✅ Interventions enregistrées avec succès.');
}

