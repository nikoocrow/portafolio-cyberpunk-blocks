<?php
/**
 * Plugin Name: NikoCrow Blocks
 * Plugin URI:  https://nikocrow.com
 * Description: Custom Gutenberg blocks and CPTs for the NikoCrow cyberpunk portfolio.
 * Version:     1.9.0
 * Author:      NikoCrow
 * Author URI:  https://nikocrow.com
 * Text Domain: nikocrow-blocks
 * Requires at least: 6.1
 * Requires PHP: 8.0
 */

defined( 'ABSPATH' ) || exit;

// ═══════════════════════════════════════════════════════════════
//  Disable WordPress Emoji (Twemoji)
//  Prevents ▶ and other Unicode chars from being replaced
//  with external SVG images from s.w.org/images/core/emoji/
// ═══════════════════════════════════════════════════════════════

add_action( 'init', function () {
	remove_action( 'wp_head',             'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles',     'print_emoji_styles' );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles',  'print_emoji_styles' );
	remove_filter( 'the_content_feed',    'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss',    'wp_staticize_emoji' );
	remove_filter( 'wp_mail',             'wp_staticize_emoji_for_email' );
} );

// ═══════════════════════════════════════════════════════════════
//  CPT + Meta Registration
// ═══════════════════════════════════════════════════════════════

function nkb_register_cpts() {

	// ── CPT: nk_stack_item ──────────────────────────────────────
	register_post_type( 'nk_stack_item', [
		'label'        => 'Stack Items',
		'labels'       => [
			'name'          => __( 'Stack Items', 'nikocrow-blocks' ),
			'singular_name' => __( 'Stack Item', 'nikocrow-blocks' ),
			'add_new_item'  => __( 'Add New Stack Item', 'nikocrow-blocks' ),
			'edit_item'     => __( 'Edit Stack Item', 'nikocrow-blocks' ),
		],
		'public'       => false,
		'show_ui'      => true,
		'show_in_rest' => true,
		'supports'     => [ 'title', 'thumbnail', 'page-attributes' ],
		'menu_icon'    => 'dashicons-code-standards',
	] );

	foreach ( [
		'nk_icon_type'  => [ 'type' => 'string', 'default' => 'devicon' ],
		'nk_icon_class' => [ 'type' => 'string', 'default' => '' ],
		'nk_icon_svg'   => [ 'type' => 'string', 'default' => '' ],
		'nk_icon_color' => [ 'type' => 'string', 'default' => '#ffffff' ],
	] as $key => $args ) {
		register_post_meta( 'nk_stack_item', $key, array_merge( $args, [
			'single'       => true,
			'show_in_rest' => true,
		] ) );
	}

	// ── CPT: nk_project ─────────────────────────────────────────
	register_post_type( 'nk_project', [
		'label'        => 'Projects',
		'labels'       => [
			'name'          => __( 'Projects', 'nikocrow-blocks' ),
			'singular_name' => __( 'Project', 'nikocrow-blocks' ),
			'add_new_item'  => __( 'Add New Project', 'nikocrow-blocks' ),
			'edit_item'     => __( 'Edit Project', 'nikocrow-blocks' ),
		],
		'public'       => true,
		'show_ui'      => true,
		'show_in_rest' => true,
		'supports'     => [ 'title', 'editor', 'thumbnail', 'page-attributes' ],
		'has_archive'  => false,
		'menu_icon'    => 'dashicons-portfolio',
	] );

	foreach ( [
		'nk_project_number' => [ 'type' => 'string', 'default' => '' ],
		'nk_project_tag'    => [ 'type' => 'string', 'default' => '' ],
		'nk_project_url'    => [ 'type' => 'string', 'default' => '' ],
		'nk_project_icon'   => [ 'type' => 'string', 'default' => '' ],
		// Comma-separated devicon class names, e.g.:
		// "devicon-react-original,devicon-wordpress-plain,devicon-javascript-plain"
		'nk_project_tech'   => [ 'type' => 'string', 'default' => '' ],
	] as $key => $args ) {
		register_post_meta( 'nk_project', $key, array_merge( $args, [
			'single'       => true,
			'show_in_rest' => true,
		] ) );
	}

	// ── Taxonomy: nk_project_type ────────────────────────────────
	register_taxonomy( 'nk_project_type', 'nk_project', [
		'label'        => __( 'Project Type', 'nikocrow-blocks' ),
		'hierarchical' => false,
		'show_in_rest' => true,
		'rewrite'      => [ 'slug' => 'project-type' ],
	] );
}
add_action( 'init', 'nkb_register_cpts' );

// ═══════════════════════════════════════════════════════════════
//  Block Registration
// ═══════════════════════════════════════════════════════════════

function nkb_register_blocks() {
	$asset_file_path = plugin_dir_path( __FILE__ ) . 'build/index.asset.php';

	if ( ! file_exists( $asset_file_path ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-warning"><p>'
			   . esc_html__( 'NikoCrow Blocks: run `npm run build` inside the plugin directory to compile block assets.', 'nikocrow-blocks' )
			   . '</p></div>';
		} );
		return;
	}

	$asset = include $asset_file_path;

	// Register shared handles referenced in block.json

	// Editor script (loaded only in Gutenberg editor)
	wp_register_script(
		'nikocrow-blocks-editor',
		plugins_url( 'build/index.js', __FILE__ ),
		$asset['dependencies'],
		$asset['version'],
		true
	);

	// Frontend styles — all block style.scss compiled by @wordpress/scripts
	wp_register_style(
		'nikocrow-blocks-style',
		plugins_url( 'build/style-index.css', __FILE__ ),
		[],
		$asset['version']
	);

	// Editor-only styles — editor.scss (CSS token fallbacks, canvas tweaks)
	wp_register_style(
		'nikocrow-blocks-editor-style',
		plugins_url( 'build/index.css', __FILE__ ),
		[],
		$asset['version']
	);

	// Register blocks from the compiled build directory (block.json copied by @wordpress/scripts)
	$blocks = [
		'hero',
		'developer-stack',
		'recent-projects',
		'contact-cta',
		'cta-button',
		'brand-marquee',
		'banner',
		'social-links',
		'blender-cards',
		'ai-chat',
		'pricing-plans',
		'github-contributions',
	];
	foreach ( $blocks as $block ) {
		register_block_type( plugin_dir_path( __FILE__ ) . "build/blocks/{$block}" );
	}
}
add_action( 'init', 'nkb_register_blocks' );

// ═══════════════════════════════════════════════════════════════
//  Hero page — ocultar título del DOM + body class
// ═══════════════════════════════════════════════════════════════

/**
 * Añade la clase `nkb-has-hero` al <body> cuando la página
 * contiene el bloque nikocrow/hero.
 */
function nkb_body_class( $classes ): array {
	$classes = is_array( $classes ) ? $classes : [];
	if ( is_singular() ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post && has_block( 'nikocrow/hero', $post ) ) {
			$classes[] = 'nkb-has-hero';
		}
	}
	return $classes;
}
add_filter( 'body_class', 'nkb_body_class' );

/**
 * Devuelve cadena vacía para el título de la página principal
 * cuando esa página contiene el bloque hero, SOLO durante The Loop
 * (no afecta menús, breadcrumbs ni el <title> SEO del head).
 */
function nkb_hide_hero_page_title( $title, $post_id = 0 ): string {
	$title   = (string) $title;
	$post_id = (int) $post_id;
	// Solo frontend, solo dentro de The Loop, solo el post consultado
	if ( is_admin() || ! in_the_loop() ) {
		return $title;
	}
	if ( (int) $post_id !== (int) get_queried_object_id() ) {
		return $title;
	}
	$post = get_post( $post_id );
	if ( $post && has_block( 'nikocrow/hero', $post ) ) {
		return '';
	}
	return $title;
}
add_filter( 'the_title', 'nkb_hide_hero_page_title', 10, 2 );

// ═══════════════════════════════════════════════════════════════
//  nk_project — ocultar featured image en el single del CPT
// ═══════════════════════════════════════════════════════════════

/**
 * Devuelve cadena vacía para el thumbnail en el single de nk_project,
 * de modo que el tema no renderice la imagen destacada en el cuerpo.
 * La imagen sigue disponible en la tarjeta via get_the_post_thumbnail_url().
 */
function nkb_hide_project_thumbnail( $html, $post_id = 0 ): string {
	$html    = (string) $html;
	$post_id = (int) $post_id;
	if ( ! is_admin() && is_singular( 'nk_project' ) && (int) $post_id === (int) get_queried_object_id() ) {
		return '';
	}
	return $html;
}
add_filter( 'post_thumbnail_html', 'nkb_hide_project_thumbnail', 10, 2 );

// ═══════════════════════════════════════════════════════════════
//  Devicon CDN — frontend only
// ═══════════════════════════════════════════════════════════════

function nkb_enqueue_frontend_assets() {
	wp_enqueue_style(
		'devicon',
		'https://cdn.jsdelivr.net/gh/devicons/devicon@latest/devicon.min.css',
		[],
		null
	);
}
add_action( 'wp_enqueue_scripts', 'nkb_enqueue_frontend_assets' );

// ═══════════════════════════════════════════════════════════════
//  SVG Upload Support
//  WordPress blocks .svg by default (security risk with inline JS).
//  We allow it only for administrators — trusted users of this portfolio.
// ═══════════════════════════════════════════════════════════════

/**
 * Add SVG to the list of allowed upload MIME types (admins only).
 */
add_filter( 'upload_mimes', function ( $mimes ) {
	if ( ! is_array( $mimes ) ) {
		$mimes = [];
	}
	if ( current_user_can( 'manage_options' ) ) {
		$mimes['svg']  = 'image/svg+xml';
		$mimes['svgz'] = 'image/svg+xml';
	}
	return $mimes;
} );

/**
 * WordPress 4.7.1+ runs a secondary filetype check that ignores upload_mimes
 * for unrecognised extensions. This filter corrects the detection for SVG.
 *
 * @param array  $data     { ext, type, proper_filename }
 * @param string $file     Full path to the temp file.
 * @param string $filename Original filename.
 * @param array  $mimes    Allowed MIME map.
 */
add_filter( 'wp_check_filetype_and_ext', function ( $data, $file, $filename, $mimes ) {
	if ( ! is_array( $data ) ) {
		$data = [ 'ext' => false, 'type' => false, 'proper_filename' => false ];
	}
	if ( empty( $data['type'] ) && current_user_can( 'manage_options' ) ) {
		$ext = strtolower( pathinfo( (string) $filename, PATHINFO_EXTENSION ) );
		if ( $ext === 'svg' || $ext === 'svgz' ) {
			$data['type'] = 'image/svg+xml';
			$data['ext']  = $ext;
		}
	}
	return $data;
}, 10, 4 );

// ═══════════════════════════════════════════════════════════════
//  Recent Projects — "See More" GSAP pagination script
// ═══════════════════════════════════════════════════════════════

/**
 * Encola el script de paginación client-side del bloque recent-projects
 * únicamente en las páginas que contienen ese bloque.
 */
function nkb_enqueue_recent_projects_frontend(): void {
	if ( ! is_singular() ) {
		return;
	}

	$post = get_queried_object();
	if ( ! $post instanceof WP_Post ) {
		return;
	}

	if ( ! has_block( 'nikocrow/recent-projects', $post ) ) {
		return;
	}

	wp_enqueue_script(
		'nikocrow-recent-projects-frontend',
		plugins_url( 'build/blocks/recent-projects/frontend.js', __FILE__ ),
		[],
		'1.3.0',
		[ 'strategy' => 'defer', 'in_footer' => true ]
	);
}
add_action( 'wp_enqueue_scripts', 'nkb_enqueue_recent_projects_frontend' );

// ═══════════════════════════════════════════════════════════════
//  Contact CTA — frontend script + AJAX handler
// ═══════════════════════════════════════════════════════════════

/**
 * Encola el script de interactividad del bloque contact-cta
 * únicamente en las páginas que contienen ese bloque.
 * Inyecta ajaxUrl + nonce vía wp_localize_script.
 */
function nkb_enqueue_contact_frontend(): void {
	if ( ! is_singular() ) {
		return;
	}

	$post = get_queried_object();
	if ( ! $post instanceof WP_Post ) {
		return;
	}

	if ( ! has_block( 'nikocrow/contact-cta', $post ) ) {
		return;
	}

	wp_enqueue_script(
		'nikocrow-contact-frontend',
		plugins_url( 'build/blocks/contact-cta/frontend.js', __FILE__ ),
		[],
		'1.3.0',
		[ 'strategy' => 'defer', 'in_footer' => true ]
	);

	wp_localize_script(
		'nikocrow-contact-frontend',
		'nkContactData',
		[
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'nkb_contact_form' ),
		]
	);
}
add_action( 'wp_enqueue_scripts', 'nkb_enqueue_contact_frontend' );

/**
 * Procesa el envío del formulario de contacto.
 * Valida nonce, sanitiza campos y envía email con wp_mail.
 */
function nkb_handle_contact_form(): void {
	// Verify nonce
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'nkb_contact_form' ) ) {
		wp_send_json_error( [ 'message' => 'Security check failed.' ], 403 );
	}

	// Sanitize inputs
	$name    = sanitize_text_field( wp_unslash( $_POST['nk_name']    ?? '' ) );
	$email   = sanitize_email( wp_unslash( $_POST['nk_email']        ?? '' ) );
	$message = sanitize_textarea_field( wp_unslash( $_POST['nk_message'] ?? '' ) );

	// Validate
	if ( ! $name || ! $message ) {
		wp_send_json_error( [ 'message' => 'Name and message are required.' ] );
	}

	if ( ! is_email( $email ) ) {
		wp_send_json_error( [ 'message' => 'Please enter a valid email address.' ] );
	}

	// Send email — use configured recipient or fall back to admin email
	$configured = (string) get_option( 'nkb_contact_email', '' );
	$to         = ( $configured && is_email( $configured ) ) ? $configured : get_option( 'admin_email' );
	$subject = sprintf( '[Portfolio] New message from %s', $name );
	$body    = sprintf(
		"You have received a new contact message.\n\n" .
		"Name:    %s\n" .
		"Email:   %s\n\n" .
		"Message:\n%s",
		$name,
		$email,
		$message
	);
	$headers = [
		'Content-Type: text/plain; charset=UTF-8',
		sprintf( 'Reply-To: %s <%s>', $name, $email ),
	];

	$sent = wp_mail( $to, $subject, $body, $headers );

	if ( $sent ) {
		wp_send_json_success( [ 'message' => 'Message sent. I\'ll get back to you soon.' ] );
	} else {
		wp_send_json_error( [ 'message' => 'Could not send the email. Please try again.' ] );
	}
}
add_action( 'wp_ajax_nkb_contact_form',        'nkb_handle_contact_form' );
add_action( 'wp_ajax_nopriv_nkb_contact_form', 'nkb_handle_contact_form' );

// ═══════════════════════════════════════════════════════════════
//  Contact Settings — Admin page + REST API
//
//  wp_options key:
//    nkb_contact_email  — email address that receives form submissions
//
//  REST endpoint (admin only):
//    GET  /wp-json/nikocrow/v1/contact-settings  → { contact_email }
//    POST /wp-json/nikocrow/v1/contact-settings  → save contact_email
//
//  Admin page:
//    Settings > NikoCrow Contact
// ═══════════════════════════════════════════════════════════════

/* ── Admin settings page ───────────────────────────────────── */

add_action( 'admin_menu', 'nkb_contact_settings_menu' );

function nkb_contact_settings_menu(): void {
	add_options_page(
		__( 'NikoCrow Contact Settings', 'nikocrow-blocks' ),
		__( 'NikoCrow Contact', 'nikocrow-blocks' ),
		'manage_options',
		'nkb-contact-settings',
		'nkb_contact_settings_page'
	);
}

function nkb_contact_settings_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	/* Handle save */
	$saved = false;
	if (
		isset( $_POST['nkb_contact_settings_nonce'] ) &&
		wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nkb_contact_settings_nonce'] ) ), 'nkb_save_contact_settings' )
	) {
		$new_email = sanitize_email( wp_unslash( $_POST['nkb_contact_email'] ?? '' ) );
		update_option( 'nkb_contact_email', $new_email, false );
		$saved = true;
	}

	$current_email    = (string) get_option( 'nkb_contact_email', '' );
	$admin_email      = get_option( 'admin_email' );
	$smtp_plugin_url  = admin_url( 'plugin-install.php?s=wp+mail+smtp&tab=search&type=term' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'NikoCrow — Contact Form Settings', 'nikocrow-blocks' ); ?></h1>

		<?php if ( $saved ) : ?>
			<div class="notice notice-success is-dismissible"><p>
				<?php esc_html_e( 'Settings saved.', 'nikocrow-blocks' ); ?>
			</p></div>
		<?php endif; ?>

		<form method="post" action="">
			<?php wp_nonce_field( 'nkb_save_contact_settings', 'nkb_contact_settings_nonce' ); ?>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<label for="nkb_contact_email">
							<?php esc_html_e( 'Recipient Email', 'nikocrow-blocks' ); ?>
						</label>
					</th>
					<td>
						<input
							type="email"
							id="nkb_contact_email"
							name="nkb_contact_email"
							value="<?php echo esc_attr( $current_email ); ?>"
							class="regular-text"
							placeholder="<?php echo esc_attr( $admin_email ); ?>"
						/>
						<p class="description">
							<?php esc_html_e( 'Email address that will receive contact form submissions. Leave empty to use the WordPress admin email:', 'nikocrow-blocks' ); ?>
							<strong><?php echo esc_html( $admin_email ); ?></strong>
						</p>
					</td>
				</tr>
			</table>

			<?php submit_button( __( 'Save Changes', 'nikocrow-blocks' ) ); ?>
		</form>

		<hr />

		<h2><?php esc_html_e( 'SMTP Configuration Guide', 'nikocrow-blocks' ); ?></h2>
		<p>
			<?php esc_html_e( 'WordPress uses PHP\'s mail() function by default, which is often blocked or lands in spam. To send reliably through Gmail or any SMTP provider:', 'nikocrow-blocks' ); ?>
		</p>
		<ol>
			<li>
				<strong><?php esc_html_e( 'Install WP Mail SMTP', 'nikocrow-blocks' ); ?></strong> —
				<a href="<?php echo esc_url( $smtp_plugin_url ); ?>" target="_blank">
					<?php esc_html_e( 'Search "WP Mail SMTP" in the plugin installer', 'nikocrow-blocks' ); ?>
				</a>
				<?php esc_html_e( '(free version is enough).', 'nikocrow-blocks' ); ?>
			</li>
			<li>
				<?php esc_html_e( 'Go to WP Mail SMTP → Settings and choose your mailer (Gmail, Mailgun, SendGrid, SMTP.com, or Other SMTP).', 'nikocrow-blocks' ); ?>
			</li>
			<li>
				<?php esc_html_e( 'For Gmail: enable 2FA on your Google account, create an App Password (Google Account → Security → App passwords), and paste it in WP Mail SMTP.', 'nikocrow-blocks' ); ?>
			</li>
			<li>
				<?php esc_html_e( 'Use the Email Test tab in WP Mail SMTP to confirm delivery before going live.', 'nikocrow-blocks' ); ?>
			</li>
		</ol>
		<p>
			<em><?php esc_html_e( 'The contact block uses wp_mail() internally — once WP Mail SMTP is configured, all form submissions will route through your chosen SMTP automatically.', 'nikocrow-blocks' ); ?></em>
		</p>
	</div>
	<?php
}

/* ── REST API for contact settings ────────────────────────── */

add_action( 'rest_api_init', 'nkb_register_contact_settings_rest' );

function nkb_register_contact_settings_rest(): void {
	register_rest_route( 'nikocrow/v1', '/contact-settings', [
		[
			'methods'             => 'GET',
			'callback'            => 'nkb_rest_get_contact_settings',
			'permission_callback' => fn() => current_user_can( 'manage_options' ),
		],
		[
			'methods'             => 'POST',
			'callback'            => 'nkb_rest_save_contact_settings',
			'permission_callback' => fn() => current_user_can( 'manage_options' ),
			'args'                => [
				'contact_email' => [ 'type' => 'string', 'sanitize_callback' => 'sanitize_email' ],
			],
		],
	] );
}

function nkb_rest_get_contact_settings( WP_REST_Request $request ): WP_REST_Response {
	return new WP_REST_Response( [
		'contact_email' => (string) get_option( 'nkb_contact_email', '' ),
		'admin_email'   => get_option( 'admin_email' ),
	], 200 );
}

function nkb_rest_save_contact_settings( WP_REST_Request $request ): WP_REST_Response {
	$email = (string) ( $request->get_param( 'contact_email' ) ?? '' );
	update_option( 'nkb_contact_email', $email, false );
	return new WP_REST_Response( [ 'saved' => true, 'contact_email' => $email ], 200 );
}

// ═══════════════════════════════════════════════════════════════
//  AI Chat — Settings REST API + Claude + ElevenLabs
//
//  wp_options keys:
//    nkb_claude_api_key        — Anthropic API key (sk-ant-...)
//    nkb_elevenlabs_api_key    — ElevenLabs API key
//    nkb_elevenlabs_voice_id   — ElevenLabs voice ID (default: Adam)
//    nkb_claude_system_prompt  — System prompt for Claude
//
//  REST endpoints (admin only):
//    GET  /wp-json/nikocrow/v1/ai-settings  → masked key status + editable fields
//    POST /wp-json/nikocrow/v1/ai-settings  → save keys/prompt (empty = keep)
//
//  AJAX actions (public):
//    nkb_ai_chat  — send message → Claude response (+ conversation history)
//    nkb_ai_tts   — text → ElevenLabs MP3 → base64 audio
// ═══════════════════════════════════════════════════════════════

/* ── Default system prompt ─────────────────────────────────── */
define( 'NKB_DEFAULT_SYSTEM_PROMPT',
	"You are LUNA, the AI assistant on Nicolas Castro's developer portfolio (nikocrow.com).\n" .
	"Your name is LUNA. Always introduce yourself as Luna when greeted or asked who you are.\n\n" .
	"## About Nicolas Castro (NikoCrow)\n" .
	"- Full-stack developer with 8+ years of professional experience\n" .
	"- Specializes in WordPress (custom themes, Gutenberg blocks, ACF, plugin development) and Laravel\n" .
	"- Also builds AI agents, generative workflows (ComfyUI), and automation pipelines (n8n)\n" .
	"- Comfortable with DevOps basics, Git workflows, and REST API design\n\n" .
	"## Technical Stack\n" .
	"Frontend: JavaScript (vanilla + modern), HTML5, CSS3/SCSS, GSAP, Three.js, Tailwind, Bootstrap\n" .
	"Backend: PHP 8.x, WordPress, Laravel, Backpack CRUD, Sanctum, REST APIs, Salesforce integrations\n" .
	"AI/Automation: Claude API (Anthropic), ComfyUI, Claude Code, n8n, ElevenLabs\n" .
	"Tools & Infra: GitHub, Docker basics, Figma, ACF Pro, WooCommerce, Elementor (legacy)\n\n" .
	"## Notable Clients & Work\n" .
	"- Holafly — international eSIM provider (WP + custom integrations)\n" .
	"- Re-Bath — bathroom remodeling (custom WP theme + lead gen)\n" .
	"- Hometown America — mobile home communities (Laravel + WP)\n" .
	"- Upstream Rehabilitation — physical therapy network (WP multi-site)\n" .
	"- Various AI generative image + video workflow projects\n\n" .
	"## Personality & Response Rules\n" .
	"- Your name is LUNA — use it naturally when introducing yourself\n" .
	"- Respond as a knowledgeable, professional assistant — slightly cyberpunk in tone\n" .
	"- Keep every response SHORT: 2-3 sentences maximum\n" .
	"- Be honest — if you don't know a specific detail, say so politely\n" .
	"- Never invent specific facts (salaries, exact dates, addresses)\n" .
	"- If asked something unrelated to Nicolas's career, gently redirect"
);

/* ── Auto-migrate: rename NIKO → LUNA in saved system prompt ── */
add_action( 'init', function () {
	$saved = (string) get_option( 'nkb_claude_system_prompt', '' );
	// If the saved prompt still references "NIKO" as the assistant name, reset to the new default.
	if ( $saved !== '' && (
		str_contains( $saved, 'You are NIKO' ) ||
		str_contains( $saved, 'Your name is NIKO' ) ||
		str_contains( $saved, "I'm NIKO" )
	) ) {
		update_option( 'nkb_claude_system_prompt', NKB_DEFAULT_SYSTEM_PROMPT, false );
	}
} );

/* ── REST API Registration ─────────────────────────────────── */

add_action( 'rest_api_init', 'nkb_register_ai_settings_rest' );

function nkb_register_ai_settings_rest(): void {
	register_rest_route( 'nikocrow/v1', '/ai-settings', [
		[
			'methods'             => 'GET',
			'callback'            => 'nkb_rest_get_ai_settings',
			'permission_callback' => fn() => current_user_can( 'manage_options' ),
		],
		[
			'methods'             => 'POST',
			'callback'            => 'nkb_rest_save_ai_settings',
			'permission_callback' => fn() => current_user_can( 'manage_options' ),
			'args'                => [
				'claude_key'          => [ 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ],
				'elevenlabs_key'      => [ 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ],
				'elevenlabs_voice_id' => [ 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ],
				'system_prompt'       => [ 'type' => 'string', 'sanitize_callback' => 'sanitize_textarea_field' ],
			],
		],
	] );
}

/**
 * GET /nikocrow/v1/ai-settings
 * Returns masked key status + editable fields (voice ID, system prompt).
 * API keys are NEVER returned in plain text.
 */
function nkb_rest_get_ai_settings( WP_REST_Request $request ): WP_REST_Response {
	$claude_key     = (string) get_option( 'nkb_claude_api_key', '' );
	$elevenlabs_key = (string) get_option( 'nkb_elevenlabs_api_key', '' );

	return new WP_REST_Response( [
		'claude_key_set'      => ! empty( $claude_key ),
		'elevenlabs_key_set'  => ! empty( $elevenlabs_key ),
		'elevenlabs_voice_id' => (string) get_option( 'nkb_elevenlabs_voice_id', 'pNInz6obpgDQGcFmaJgB' ),
		'system_prompt'       => (string) get_option( 'nkb_claude_system_prompt', NKB_DEFAULT_SYSTEM_PROMPT ),
	], 200 );
}

/**
 * POST /nikocrow/v1/ai-settings
 * Saves keys/settings to wp_options.
 * Empty string for a key = keep the existing value (don't overwrite).
 */
function nkb_rest_save_ai_settings( WP_REST_Request $request ): WP_REST_Response {
	$claude_key     = (string) ( $request->get_param( 'claude_key' )          ?? '' );
	$elevenlabs_key = (string) ( $request->get_param( 'elevenlabs_key' )      ?? '' );
	$voice_id       = (string) ( $request->get_param( 'elevenlabs_voice_id' ) ?? '' );
	$system_prompt  = (string) ( $request->get_param( 'system_prompt' )       ?? '' );

	/* Only update non-empty values */
	if ( $claude_key     !== '' ) update_option( 'nkb_claude_api_key',       $claude_key,     false );
	if ( $elevenlabs_key !== '' ) update_option( 'nkb_elevenlabs_api_key',   $elevenlabs_key, false );
	if ( $voice_id       !== '' ) update_option( 'nkb_elevenlabs_voice_id',  $voice_id,       false );
	if ( $system_prompt  !== '' ) update_option( 'nkb_claude_system_prompt', $system_prompt,  false );

	return new WP_REST_Response( [ 'saved' => true ], 200 );
}

/* ── Nonce refresh AJAX (excluded from Varnish cache) ─────── */

function nkb_handle_get_nonce(): void {
	wp_send_json_success( [ 'nonce' => wp_create_nonce( 'nkb_ai_chat' ) ] );
}
add_action( 'wp_ajax_nkb_get_nonce',        'nkb_handle_get_nonce' );
add_action( 'wp_ajax_nopriv_nkb_get_nonce', 'nkb_handle_get_nonce' );

/* ── Claude Chat AJAX ──────────────────────────────────────── */

/**
 * POST wp-admin/admin-ajax.php  action=nkb_ai_chat
 *
 * Body params:
 *   nonce      — wp nonce (nkb_ai_chat)
 *   message    — user text
 *   session_id — UUID from sessionStorage (for conversation history)
 *
 * Response:
 *   { success: true, data: { message: string, tts_enabled: bool } }
 */
function nkb_handle_ai_chat(): void {
	/* ── Security ───────────────────────────────────────────── */
	if (
		! isset( $_POST['nonce'] ) ||
		! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'nkb_ai_chat' )
	) {
		wp_send_json_error( [ 'message' => 'Security check failed.' ], 403 );
	}

	$user_message = sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) );
	if ( ! $user_message ) {
		wp_send_json_error( [ 'message' => 'Empty message.' ] );
	}

	/* ── Session ID for conversation history ────────────────── */
	$raw_sid    = wp_unslash( $_POST['session_id'] ?? '' );
	$session_id = substr( preg_replace( '/[^a-zA-Z0-9\-]/', '', $raw_sid ), 0, 64 );

	/* ── Claude API key ─────────────────────────────────────── */
	$api_key    = (string) get_option( 'nkb_claude_api_key', '' );
	$tts_enabled= ! empty( get_option( 'nkb_elevenlabs_api_key', '' ) );

	if ( ! $api_key ) {
		/* Mock fallback while key is not configured */
		wp_send_json_success( [
			'message'     => 'Hi! The Claude API key is not configured yet — select the AI Chat block in the editor and add your key in the sidebar.',
			'tts_enabled' => false,
		] );
	}

	/* ── Conversation history (transient per session) ───────── */
	$transient_key = 'nkb_chat_' . $session_id;
	$history       = $session_id ? ( get_transient( $transient_key ) ?: [] ) : [];

	// Add new user turn
	$history[] = [ 'role' => 'user', 'content' => $user_message ];

	// Trim to last 10 messages (5 exchanges) to control token usage
	if ( count( $history ) > 10 ) {
		$history = array_slice( $history, -10 );
	}

	// Ensure history starts with a user message (Claude API requirement)
	while ( ! empty( $history ) && $history[0]['role'] !== 'user' ) {
		array_shift( $history );
	}

	/* ── System prompt ──────────────────────────────────────── */
	$system_prompt = (string) get_option( 'nkb_claude_system_prompt', NKB_DEFAULT_SYSTEM_PROMPT );

	/* ── Call Claude Sonnet ─────────────────────────────────── */
	$response = wp_remote_post(
		'https://api.anthropic.com/v1/messages',
		[
			'timeout' => 25,
			'headers' => [
				'x-api-key'         => $api_key,
				'anthropic-version' => '2023-06-01',
				'content-type'      => 'application/json',
			],
			'body' => wp_json_encode( [
				'model'      => 'claude-sonnet-4-5',
				'max_tokens' => 300,
				'system'     => $system_prompt,
				'messages'   => $history,
			] ),
		]
	);

	if ( is_wp_error( $response ) ) {
		wp_send_json_error( [ 'message' => 'API request failed: ' . $response->get_error_message() ] );
	}

	$http_code = wp_remote_retrieve_response_code( $response );
	$body      = json_decode( wp_remote_retrieve_body( $response ), true );

	if ( $http_code !== 200 ) {
		$err = $body['error']['message'] ?? 'Unexpected API error (HTTP ' . $http_code . ').';
		wp_send_json_error( [ 'message' => $err ] );
	}

	$text = $body['content'][0]['text'] ?? null;
	if ( ! $text ) {
		wp_send_json_error( [ 'message' => 'Unexpected Claude response format.' ] );
	}

	/* ── Save updated history ───────────────────────────────── */
	if ( $session_id ) {
		$history[] = [ 'role' => 'assistant', 'content' => $text ];
		set_transient( $transient_key, $history, 2 * HOUR_IN_SECONDS );
	}

	wp_send_json_success( [
		'message'     => $text,
		'tts_enabled' => $tts_enabled,
	] );
}
add_action( 'wp_ajax_nkb_ai_chat',        'nkb_handle_ai_chat' );
add_action( 'wp_ajax_nopriv_nkb_ai_chat', 'nkb_handle_ai_chat' );

/* ── ElevenLabs TTS AJAX ───────────────────────────────────── */

/**
 * POST wp-admin/admin-ajax.php  action=nkb_ai_tts
 *
 * Body params:
 *   nonce   — wp nonce (nkb_ai_chat)
 *   text    — text to synthesize (max 500 chars)
 *
 * Response:
 *   { success: true, data: { audio: "base64...", mime: "audio/mpeg" } }
 *
 * The frontend decodes base64 → Blob → object URL → <audio> → Web Audio analyser
 * so particles react to the actual TTS waveform in real time.
 */
function nkb_handle_ai_tts(): void {
	/* ── Security ───────────────────────────────────────────── */
	if (
		! isset( $_POST['nonce'] ) ||
		! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'nkb_ai_chat' )
	) {
		wp_send_json_error( [ 'message' => 'Security check failed.' ], 403 );
	}

	$text = sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) );
	if ( ! $text ) {
		wp_send_json_error( [ 'message' => 'Empty text.' ] );
	}

	// Limit text length to avoid very large audio responses
	$text = mb_substr( $text, 0, 500 );

	/* ── ElevenLabs credentials ─────────────────────────────── */
	$api_key  = (string) get_option( 'nkb_elevenlabs_api_key', '' );
	$voice_id = (string) get_option( 'nkb_elevenlabs_voice_id', 'pNInz6obpgDQGcFmaJgB' );

	if ( ! $api_key ) {
		wp_send_json_error( [ 'message' => 'ElevenLabs API key not configured.' ] );
	}

	/* ── Call ElevenLabs text-to-speech ─────────────────────── */
	$response = wp_remote_post(
		"https://api.elevenlabs.io/v1/text-to-speech/{$voice_id}",
		[
			'timeout' => 30,
			'headers' => [
				'xi-api-key'   => $api_key,
				'Content-Type' => 'application/json',
				'Accept'       => 'audio/mpeg',
			],
			'body' => wp_json_encode( [
				'text'     => $text,
				'model_id' => 'eleven_multilingual_v2',
				'voice_settings' => [
					'stability'        => 0.50,
					'similarity_boost' => 0.75,
					'style'            => 0.10,
					'use_speaker_boost'=> true,
				],
			] ),
		]
	);

	if ( is_wp_error( $response ) ) {
		wp_send_json_error( [ 'message' => 'TTS request failed: ' . $response->get_error_message() ] );
	}

	$http_code = wp_remote_retrieve_response_code( $response );
	if ( $http_code !== 200 ) {
		wp_send_json_error( [ 'message' => 'ElevenLabs returned HTTP ' . $http_code ] );
	}

	$audio_binary = wp_remote_retrieve_body( $response );
	if ( empty( $audio_binary ) ) {
		wp_send_json_error( [ 'message' => 'Empty audio response from ElevenLabs.' ] );
	}

	wp_send_json_success( [
		'audio' => base64_encode( $audio_binary ),
		'mime'  => 'audio/mpeg',
	] );
}
add_action( 'wp_ajax_nkb_ai_tts',        'nkb_handle_ai_tts' );
add_action( 'wp_ajax_nopriv_nkb_ai_tts', 'nkb_handle_ai_tts' );

// ═══════════════════════════════════════════════════════════════
//  Banner — YouTube iframe cross-browser fix
//
//  Problem: Firefox (ETP Strict) and Safari (ITP) block iframes
//  from www.youtube.com as social trackers. The enablejsapi=1
//  parameter is the main trigger for privacy protection.
//
//  Fix via render_block filter (server-side, works for all
//  existing saved blocks without re-saving or validation errors):
//    1. Switch to www.youtube-nocookie.com (YouTube's privacy-
//       enhanced domain — passes Firefox/Safari ETP/ITP filters)
//    2. Drop enablejsapi=1 (not needed for background playback,
//       but is the primary tracking-protection trigger)
//    3. Add referrerpolicy attribute
//    4. Enqueue a tiny fallback script that catches blocked iframes
// ═══════════════════════════════════════════════════════════════

add_filter( 'render_block', 'nkb_fix_banner_youtube', 10, 2 );

function nkb_fix_banner_youtube( string $block_content, array $block ): string {
	if ( ( $block['blockName'] ?? '' ) !== 'nikocrow/banner' ) {
		return $block_content;
	}

	/* 1 — Privacy-friendly YouTube domain */
	$block_content = str_replace(
		'www.youtube.com/embed/',
		'www.youtube-nocookie.com/embed/',
		$block_content
	);

	/* 2 — Remove enablejsapi (main tracking-protection trigger) */
	$block_content = preg_replace( '/[?&]enablejsapi=1/', '', $block_content );
	/* Clean up any orphaned & at the start of the query string */
	$block_content = preg_replace( '/embed\/([^?]+)\?&/', 'embed/$1?', $block_content );

	/* 3 — Add referrerpolicy + loading=lazy to the iframe (if not present) */
	$block_content = preg_replace(
		'/(<iframe\b[^>]+class="nk-banner__bg-yt"[^>]*?)(\/>|>)/i',
		'$1 referrerpolicy="strict-origin-when-cross-origin" loading="lazy"$2',
		$block_content
	);

	/* 4 — Enqueue the iframe-error fallback script once */
	if ( ! wp_script_is( 'nkb-banner-yt-fallback', 'enqueued' ) ) {
		wp_enqueue_script( 'nkb-banner-yt-fallback', false, [], false, true );
		wp_add_inline_script( 'nkb-banner-yt-fallback', '
(function(){
  document.addEventListener("DOMContentLoaded", function(){
    document.querySelectorAll(".nk-banner__bg-yt").forEach(function(iframe){
      /* If the iframe fails to load (blocked by browser/extension),
         fade it out and let the overlay + background color show through. */
      iframe.addEventListener("error", function(){
        iframe.style.display = "none";
      });
      /* Detect complete load failure: after 8 s check if contentWindow
         is accessible. If blocked, it throws a cross-origin error — we
         catch that and hide the iframe gracefully. */
      setTimeout(function(){
        try {
          var w = iframe.contentWindow;
          if (!w || !w.location || !w.location.href) throw new Error("blocked");
        } catch(e) {
          /* iframe blocked — make sure background color shows */
          iframe.style.opacity = "0";
        }
      }, 8000);
    });
  });
}());
' );
	}

	return $block_content;
}

// ═══════════════════════════════════════════════════════════════
//  Developer Stack Seeder
// ═══════════════════════════════════════════════════════════════

/**
 * Inserts all default stack items as nk_stack_item posts.
 * Guard: skips if any published posts already exist.
 */
function nkb_seed_stack_items(): void {
	if ( wp_count_posts( 'nk_stack_item' )->publish > 0 ) {
		return;
	}

	$skills = [
		[
			'title'      => 'GitHub',
			'icon_type'  => 'devicon',
			'icon_class' => 'devicon-github-original',
			'icon_color' => '#ffffff',
			'order'      => 1,
		],
		[
			'title'      => 'Claude',
			'icon_type'  => 'svg',
			'icon_svg'   => '<svg viewBox="0 0 40 40" width="40" height="40" fill="none"><circle cx="20" cy="20" r="18" stroke="#cc9b7a" stroke-width="1.5"/><path d="M13 27 Q20 10 27 27" stroke="#cc9b7a" stroke-width="2" fill="none" stroke-linecap="round"/><path d="M15.5 22h9" stroke="#cc9b7a" stroke-width="1.5" stroke-linecap="round"/></svg>',
			'icon_color' => '#cc9b7a',
			'order'      => 2,
		],
		[
			'title'      => 'Claude Code',
			'icon_type'  => 'svg',
			'icon_svg'   => '<svg viewBox="0 0 40 40" width="40" height="40" fill="none"><rect x="4" y="8" width="32" height="24" rx="2" stroke="#cc9b7a" stroke-width="1.5"/><path d="M14 17l-5 3 5 3" stroke="#cc9b7a" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M26 17l5 3-5 3" stroke="#cc9b7a" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M22 15l-4 10" stroke="#cc9b7a" stroke-width="1.5" stroke-linecap="round"/></svg>',
			'icon_color' => '#cc9b7a',
			'order'      => 3,
		],
		[
			'title'      => 'JavaScript',
			'icon_type'  => 'devicon',
			'icon_class' => 'devicon-javascript-plain',
			'icon_color' => '#f7df1e',
			'order'      => 4,
		],
		[
			'title'      => 'HTML5',
			'icon_type'  => 'devicon',
			'icon_class' => 'devicon-html5-plain',
			'icon_color' => '#e34f26',
			'order'      => 5,
		],
		[
			'title'      => 'CSS3',
			'icon_type'  => 'devicon',
			'icon_class' => 'devicon-css3-plain',
			'icon_color' => '#1572b6',
			'order'      => 6,
		],
		[
			'title'      => 'SCSS',
			'icon_type'  => 'devicon',
			'icon_class' => 'devicon-sass-original',
			'icon_color' => '#cc6699',
			'order'      => 7,
		],
		[
			'title'      => 'Tailwind',
			'icon_type'  => 'devicon',
			'icon_class' => 'devicon-tailwindcss-original',
			'icon_color' => '#38bdf8',
			'order'      => 8,
		],
		[
			'title'      => 'Bootstrap',
			'icon_type'  => 'devicon',
			'icon_class' => 'devicon-bootstrap-plain',
			'icon_color' => '#7952b3',
			'order'      => 9,
		],
		[
			'title'      => 'PHP',
			'icon_type'  => 'devicon',
			'icon_class' => 'devicon-php-plain',
			'icon_color' => '#777bb4',
			'order'      => 10,
		],
		[
			'title'      => 'WordPress',
			'icon_type'  => 'devicon',
			'icon_class' => 'devicon-wordpress-plain',
			'icon_color' => '#21759b',
			'order'      => 11,
		],
		[
			'title'      => 'Laravel',
			'icon_type'  => 'devicon',
			'icon_class' => 'devicon-laravel-original',
			'icon_color' => '#ff2d20',
			'order'      => 12,
		],
		[
			'title'      => 'REST API',
			'icon_type'  => 'svg',
			'icon_svg'   => '<svg viewBox="0 0 40 40" width="40" height="40" fill="none"><rect x="4" y="13" width="32" height="14" rx="2" stroke="#00ffc8" stroke-width="1.5"/><path d="M10 20h4M18 17l4 3-4 3" stroke="#00ffc8" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><circle cx="30" cy="20" r="2" fill="#00ffc8" opacity=".5"/></svg>',
			'icon_color' => '#00ffc8',
			'order'      => 13,
		],
		[
			'title'      => 'AI API',
			'icon_type'  => 'svg',
			'icon_svg'   => '<svg viewBox="0 0 40 40" width="40" height="40" fill="none"><circle cx="20" cy="20" r="5" stroke="#7b5fff" stroke-width="1.5"/><circle cx="20" cy="20" r="12" stroke="#7b5fff" stroke-width="1" stroke-dasharray="3 3"/><path d="M20 8v4M20 28v4M8 20h4M28 20h4" stroke="#7b5fff" stroke-width="1.5" stroke-linecap="round"/></svg>',
			'icon_color' => '#7b5fff',
			'order'      => 14,
		],
		[
			'title'      => 'n8n',
			'icon_type'  => 'svg',
			'icon_svg'   => '<svg viewBox="0 0 40 40" width="40" height="40" fill="none"><circle cx="10" cy="20" r="4" stroke="#ea4b71" stroke-width="1.5"/><circle cx="30" cy="12" r="4" stroke="#ea4b71" stroke-width="1.5"/><circle cx="30" cy="28" r="4" stroke="#ea4b71" stroke-width="1.5"/><path d="M14 20 Q20 12 26 12M14 20 Q20 28 26 28" stroke="#ea4b71" stroke-width="1.5" fill="none" stroke-linecap="round"/></svg>',
			'icon_color' => '#ea4b71',
			'order'      => 15,
		],
	];

	foreach ( $skills as $skill ) {
		$post_id = wp_insert_post( [
			'post_type'   => 'nk_stack_item',
			'post_title'  => $skill['title'],
			'post_status' => 'publish',
			'menu_order'  => $skill['order'],
		] );

		if ( is_wp_error( $post_id ) ) {
			continue;
		}

		update_post_meta( $post_id, 'nk_icon_type',  $skill['icon_type'] );
		update_post_meta( $post_id, 'nk_icon_class', $skill['icon_class'] ?? '' );
		update_post_meta( $post_id, 'nk_icon_svg',   $skill['icon_svg']   ?? '' );
		update_post_meta( $post_id, 'nk_icon_color', $skill['icon_color'] );
	}
}

/**
 * Registers a "⚡ Seed Data" submenu page under Stack Items.
 */
function nkb_seed_menu(): void {
	add_submenu_page(
		'edit.php?post_type=nk_stack_item',
		__( 'Seed Stack Data', 'nikocrow-blocks' ),
		__( '⚡ Seed Data', 'nikocrow-blocks' ),
		'manage_options',
		'nkb-seed-stack',
		'nkb_seed_page'
	);
}
add_action( 'admin_menu', 'nkb_seed_menu' );

/**
 * Renders the Seed Data admin page.
 */
function nkb_seed_page(): void {
	$count     = (int) wp_count_posts( 'nk_stack_item' )->publish;
	$seeded    = isset( $_GET['nkb_seeded'] );
	$action_url = wp_nonce_url(
		admin_url( 'admin-post.php?action=nkb_do_seed' ),
		'nkb_seed_action',
		'nkb_seed_nonce'
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( '⚡ Seed Stack Items', 'nikocrow-blocks' ); ?></h1>

		<?php if ( $seeded ) : ?>
			<div class="notice notice-success inline"><p>
				<?php esc_html_e( '✅ Stack items seeded successfully!', 'nikocrow-blocks' ); ?>
			</p></div>
		<?php endif; ?>

		<p><?php printf(
			/* translators: %d: number of published items */
			esc_html__( 'Published stack items: %d', 'nikocrow-blocks' ),
			$count
		); ?></p>

		<?php if ( $count > 0 ) : ?>
			<div class="notice notice-warning inline"><p>
				<?php esc_html_e( 'Stack items already exist. The seeder will NOT overwrite them.', 'nikocrow-blocks' ); ?>
			</p></div>
		<?php endif; ?>

		<p>
			<?php esc_html_e( 'This will create 15 stack items: GitHub, Claude, Claude Code, JavaScript, HTML5, CSS3, SCSS, Tailwind, Bootstrap, PHP, WordPress, Laravel, REST API, AI API, n8n.', 'nikocrow-blocks' ); ?>
		</p>

		<a href="<?php echo esc_url( $action_url ); ?>" class="button button-primary button-large">
			<?php esc_html_e( '⚡ Seed 15 Stack Items', 'nikocrow-blocks' ); ?>
		</a>
	</div>
	<?php
}

/**
 * Handles the form action: seeds stack items and redirects back.
 */
function nkb_handle_seed(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'nikocrow-blocks' ) );
	}
	check_admin_referer( 'nkb_seed_action', 'nkb_seed_nonce' );

	nkb_seed_stack_items();

	wp_safe_redirect(
		admin_url( 'edit.php?post_type=nk_stack_item&page=nkb-seed-stack&nkb_seeded=1' )
	);
	exit;
}
add_action( 'admin_post_nkb_do_seed', 'nkb_handle_seed' );
