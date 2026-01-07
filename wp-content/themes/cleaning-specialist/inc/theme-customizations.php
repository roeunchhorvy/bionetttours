<?php
// Enqueue theme styles and custom inline CSS
function cleaning_specialist_enqueue_styles() {
    wp_enqueue_style('cleaning-specialist-style', get_stylesheet_uri());
}
add_action('wp_enqueue_scripts', 'cleaning_specialist_enqueue_styles');

// custom header
    add_theme_support('custom-header', array(
            'width'                  => 1920, 
            'height'                 => 400,  
            'flex-height'            => true,
            'flex-width'             => true,
            'header-text'            => true, // Enable or disable header text
            'default-text-color'     => '000000', // Default header text color
            'wp-head-callback'       => 'cleaning_specialist_header_style',
        ) );

// custom-background
    add_theme_support( 'custom-background', array(
          'default-color' => 'ffffff',
        ));

// Style the header
function cleaning_specialist_header_style() {
    $cleaning_specialist_header_image = get_header_image();    
    $cleaning_specialist_header_text_color = get_header_textcolor();
   
     if (get_theme_support('custom-header', 'default-text-color') !== $cleaning_specialist_header_text_color || !empty($cleaning_specialist_header_image)) {
            ?>
        <style type="text/css" id="entr-header-css">
            <?php
            // Has a Custom Header been added?
            if (!empty($cleaning_specialist_header_image)) :
                ?>
                 #custom-header {
                    background-image: url(<?php header_image(); ?>);
                    background-repeat: no-repeat;
                    background-position: 50% 50%;
                    -webkit-background-size: cover;
                    -moz-background-size:    cover;
                    -o-background-size:      cover;
                    background-size:         cover;
                }
            <?php endif; ?> 
            <?php
                if ('blank' === $cleaning_specialist_header_text_color) :
                ?>
                    .site-title a,.site-description {
                        color: #<?php echo esc_attr( $cleaning_specialist_header_text_color ); ?>;
                    }
                <?php elseif ('' !== $cleaning_specialist_header_text_color) : ?>
                    .site-title a,.site-description {
                        color: #<?php echo esc_attr($cleaning_specialist_header_text_color); ?>;
                    }            
                <?php endif; ?>
        </style>
    <?php
        }
    }
// site-title-checkbox
// Remove "Display Site Title and Tagline" checkbox from Customizer
function cleaning_specialist_remove_header_text_display_checkbox( $wp_customize ) {
    $wp_customize->remove_control( 'display_header_text' ); // Removes the checkbox
}
add_action( 'customize_register', 'cleaning_specialist_remove_header_text_display_checkbox', 11 );

/**
* Custom logo
*/
function cleaning_specialist_logo_setup(){
    add_theme_support('custom-logo', array(
        'height' => 65,
        'width' => 350,
        'flex-height' => true,
        'flex-width' => true,
    ));
}
add_action('after_setup_theme', 'cleaning_specialist_logo_setup');

// logo-resizer
function cleaning_specialist_logo_dynamic_css() {
    $cleaning_specialist_logo_width = get_theme_mod( 'cleaning_specialist_logo_width', 150 );
    ?>
    <style type="text/css">
        .logo .custom-logo {
            max-width: <?php echo esc_attr( $cleaning_specialist_logo_width ); ?>px;
            height: auto;
        }
    </style>
    <?php
}
add_action( 'wp_head', 'cleaning_specialist_logo_dynamic_css' );

// buttons
function cleaning_specialist_custom_button_styles() {
    $cleaning_specialist_radius = get_theme_mod( 'cleaning_specialist_button_border_radius', '5px' );
    $cleaning_specialist_padding = get_theme_mod( 'cleaning_specialist_button_padding', '8px 36px' );
    ?>
    <style type="text/css">
        .btn,
        .button,
        button,
        input[type="submit"],
        .wp-block-button__link,#blog-section .read-more a,.read-more a,a.hdr-clnr-btn.btn,a.hdr-call-btn.btn {
            border-radius: <?php echo esc_attr($cleaning_specialist_radius); ?>;
            padding: <?php echo esc_attr($cleaning_specialist_padding); ?>;
        }
    </style>
    <?php
}
add_action( 'wp_head', 'cleaning_specialist_custom_button_styles' );

function cleaning_specialist_customize_fonts() {
    $cleaning_specialist_body_font = get_theme_mod('cleaning_specialist_body_font_family', 'Montserrat, sans-serif');
    $cleaning_specialist_heading_font = get_theme_mod('cleaning_specialist_heading_font_family', 'Montserrat, sans-serif');

    // Extract Google font names (e.g., Roboto from "Roboto, sans-serif")
    $cleaning_specialist_body_font_name = trim(explode(',', $cleaning_specialist_body_font)[0]);
    $cleaning_specialist_heading_font_name = trim(explode(',', $cleaning_specialist_heading_font)[0]);

    // Generate Google Fonts URL
    $cleaning_specialist_google_font_url = 'https://fonts.googleapis.com/css2?family=' . urlencode($cleaning_specialist_body_font_name) . '&family=' . urlencode($cleaning_specialist_heading_font_name) . '&display=swap';

    // Enqueue fonts
    wp_enqueue_style('cleaning-specialist-fonts', $cleaning_specialist_google_font_url, array(), null);

    // Custom inline style for font application
    $custom_css = "
        body, p, span, label, div {
            font-family: {$cleaning_specialist_body_font};
        }
        h1, h2, h3, h4, h5, h6 {
            font-family: {$cleaning_specialist_heading_font};
        }
    ";
    wp_add_inline_style('cleaning-specialist-fonts', $custom_css);
}
add_action('wp_enqueue_scripts', 'cleaning_specialist_customize_fonts');

// page title box
function cleaning_specialist_page_title_dynamic_styles() {
    $bg_type = get_theme_mod('cleaning_specialist_page_bg_radio', '');
    $bg_color = get_theme_mod('cleaning_specialist_page_bg_color', '');
    $bg_image = get_theme_mod('cleaning_specialist_page_bg_image', '');
    $cleaning_specialist_alpha = get_theme_mod('cleaning_specialist_global_color1', 'var(--alpha-color)');

    $cleaning_specialist_dynamic_css = '';

    if ($bg_type === 'image' && !empty($bg_image)) {
        $cleaning_specialist_dynamic_css .= '.page-title {';
        $cleaning_specialist_dynamic_css .= 'background-image: url("' . esc_url($bg_image) . '");';
        $cleaning_specialist_dynamic_css .= 'background-size: cover;';
        $cleaning_specialist_dynamic_css .= 'background-position: center;';
        $cleaning_specialist_dynamic_css .= '}';
    } elseif ($bg_type === 'color' && !empty($bg_color)) {
        $cleaning_specialist_dynamic_css .= '.page-title {';
        $cleaning_specialist_dynamic_css .= 'background-color: ' . esc_attr($bg_color) . ';';
        $cleaning_specialist_dynamic_css .= '}';
    } else {
        // Fallback to global theme color
        $cleaning_specialist_dynamic_css .= '.page-title {';
        $cleaning_specialist_dynamic_css .= 'background-color: ' . esc_attr($cleaning_specialist_alpha) . ';';
        $cleaning_specialist_dynamic_css .= '}';
    }

    if (!empty($cleaning_specialist_dynamic_css)) {
        echo '<style type="text/css">' . $cleaning_specialist_dynamic_css . '</style>';
    }
}
add_action('wp_head', 'cleaning_specialist_page_title_dynamic_styles', 20);

// global color
function cleaning_specialist_global_color_custom_css() {
    $cleaning_specialist_bg_type       = get_theme_mod('cleaning_specialist_page_bg_radio', 'color');

    $cleaning_specialist_theme_css = '';

    if (!empty($cleaning_specialist_alpha)) {
        // Apply global background only if no custom bg for page-title
        if ($cleaning_specialist_bg_type !== 'color' && $cleaning_specialist_bg_type !== 'image') {
            $cleaning_specialist_theme_css .= '.page-title .content-section{ background: ' . esc_attr($cleaning_specialist_alpha) . '; }';
        }
    }

    if (!empty($cleaning_specialist_theme_css)) {
        echo '<style type="text/css">' . $cleaning_specialist_theme_css . '</style>';
    }
}
add_action('wp_head', 'cleaning_specialist_global_color_custom_css', 10);


/*---------------------------Global Color-------------------*/

function cleaning_specialist_global_color() {

    $cleaning_specialist_css  = '';
    $cleaning_specialist_alpha = get_theme_mod( 'cleaning_specialist_global_color1' );
    $cleaning_specialist_beta  = get_theme_mod( 'cleaning_specialist_global_color2' );
    $cleaning_specialist_gama  = get_theme_mod( 'cleaning_specialist_global_color3' );

    $cleaning_specialist_root_vars = '';
    if ( $cleaning_specialist_alpha ) {
        $cleaning_specialist_root_vars .= '--alpha-color: ' . esc_attr( $cleaning_specialist_alpha ) . ' !important;';
    }
    if ( $cleaning_specialist_beta ) {
        $cleaning_specialist_root_vars .= '--beta-color: ' . esc_attr( $cleaning_specialist_beta ) . ' !important;';
    }
    if ( $cleaning_specialist_gama ) {
        $cleaning_specialist_root_vars .= '--gama-color: ' . esc_attr( $cleaning_specialist_gama ) . ' !important;';
    }

    if ( $cleaning_specialist_root_vars !== '' ) {
        $cleaning_specialist_css .= ':root {' . $cleaning_specialist_root_vars . '}';
    }

    if ( $cleaning_specialist_css !== '' ) {
        // Replace these handles with your theme's main & WooCommerce stylesheet handles.
        wp_add_inline_style( 'cleaning-specialist-style', $cleaning_specialist_css );
        wp_add_inline_style( 'cleaning-specialist-woocommerce-css', $cleaning_specialist_css );
    }
}
add_action( 'wp_enqueue_scripts', 'cleaning_specialist_global_color', 20 );