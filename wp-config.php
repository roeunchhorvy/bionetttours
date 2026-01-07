<?php
//Begin Really Simple Security session cookie settings
@ini_set('session.cookie_httponly', true);
@ini_set('session.cookie_secure', true);
@ini_set('session.use_only_cookies', true);
//END Really Simple Security cookie settings
//Begin Really Simple Security key
define('RSSSL_KEY', 'TyiLOTrzdXtiaLZd6qlitL6LUA9Yte9XCYASvxRvrtAw9XuF6hxZS5bMwnqrQmOv');
//END Really Simple Security key
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the website, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
 *
 * @package WordPress
 */
// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'khso1905_wp885' );
/** Database username */
define( 'DB_USER', 'khso1905_wp885' );
/** Database password */
define( 'DB_PASSWORD', 'g05]pS9U)Q' );
/** Database hostname */
define( 'DB_HOST', 'localhost' );
/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8mb4' );
/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );
/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',         'c4xtpx2nevdstyx5wmohldaelx12l1kgx4ojgzk5cxlchm8pzoe3huody7liav7q' );
define( 'SECURE_AUTH_KEY',  'pxmqoo8bccju42mstqq3h43hhi3lwuxospxauigw7gwqrgmym9ulod9yr1zgpxby' );
define( 'LOGGED_IN_KEY',    'ojyno0pxnbggdl31tk3eft0q0ad6szwxdhcmfpbb0uamslhheg8xjoewzvvjjpsl' );
define( 'NONCE_KEY',        'oxcarpuadkduzwuyxnogb9hsslmonjkbcbjlftwnmgkclvyz1qfct8rnmzvfrrzm' );
define( 'AUTH_SALT',        '0hgcpxs3ng5qywzeduv7byqxdanhexseppedotc3og5gxegzln2mwf9tnbhsikd3' );
define( 'SECURE_AUTH_SALT', '17bjg7rxoaviwyqn1xgyjrbauzuqbjhrgxynyvtzbezuppxq9svlyez9teln7kip' );
define( 'LOGGED_IN_SALT',   'zsjaxrdrbdk71hppvtswkjh8blalc1ngxakhfsp58qu12urd7dd64nagysxvnro6' );
define( 'NONCE_SALT',       'yfbra0tnu30dfsqpmjsjumd03dg4c9xuzd15z0ifkioyrt00nsuwlxqzlfmbogtn' );
/**#@-*/
/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 *
 * At the installation time, database tables are created with the specified prefix.
 * Changing this value after WordPress is installed will make your site think
 * it has not been installed.
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#table-prefix
 */
$table_prefix = 'bionett_';
/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/
 */
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);

/* Add any custom values between this line and the "stop editing" line. */
/* That's all, stop editing! Happy publishing. */
/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';


