<?php
/**
 * NikoCrow AI Chat — render.php
 * Dynamic server-side render for nikocrow/ai-chat block.
 *
 * Enqueues:
 *   • Google Fonts (Orbitron + Share Tech Mono)
 *   • Three.js r128 from cdnjs CDN
 *   • frontend.js (particle avatar + chat logic)
 *
 * Passes to JS via nkAiChatConfig:
 *   ajaxUrl    — admin-ajax.php URL
 *   nonce      — wp nonce for nkb_ai_chat + nkb_ai_tts actions
 *   ttsEnabled — bool, true when ElevenLabs key is configured
 *
 * Backend API surface (hook in after this block is live):
 *   window.nkAiChat.setState('idle'|'thinking'|'talking')
 *   window.nkAiChat.receiveMessage(text)
 *   window.nkAiChat.connectAudio(audioElement)
 *   window.nkAiChat.setAmplitude(0-1)
 */
defined( 'ABSPATH' ) || exit;

// ── Google Fonts ──────────────────────────────────────────────
wp_enqueue_style(
	'nkb-ai-chat-fonts',
	'https://fonts.googleapis.com/css2?family=Share+Tech+Mono&family=Orbitron:wght@400;700;900&display=swap',
	[],
	null
);

// ── Three.js r128 ─────────────────────────────────────────────
if ( ! wp_script_is( 'threejs', 'registered' ) ) {
	wp_register_script(
		'threejs',
		'https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js',
		[],
		'r128',
		true
	);
}
wp_enqueue_script( 'threejs' );

// ── AI Chat frontend script ───────────────────────────────────
wp_enqueue_script(
	'nkb-ai-chat-frontend',
	plugin_dir_url( __FILE__ ) . 'frontend.js',
	[ 'threejs' ],
	'1.5.0',
	true
);

// ── Config injected into JS ───────────────────────────────────
$tts_enabled = ! empty( get_option( 'nkb_elevenlabs_api_key', '' ) );

wp_localize_script( 'nkb-ai-chat-frontend', 'nkAiChatConfig', [
	'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
	'nonce'      => wp_create_nonce( 'nkb_ai_chat' ),
	'ttsEnabled' => $tts_enabled,
] );
?>
<div id="nkb-ai-chat-root" class="nkb-ai-chat-block wp-block-nikocrow-ai-chat alignfull"></div>
