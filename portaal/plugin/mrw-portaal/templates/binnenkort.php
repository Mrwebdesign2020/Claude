<?php
/**
 * Fallback zolang het thema een scherm nog niet heeft.
 */
defined( 'ABSPATH' ) || exit;
status_header( 200 );
?><!DOCTYPE html>
<html lang="nl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Mr. Webdesign Portaal</title><?php wp_head(); ?></head>
<body style="font-family:system-ui,sans-serif;background:#F5F3EB;color:#0D3B3B;display:grid;place-items:center;min-height:100vh;margin:0;">
<main style="text-align:center;max-width:420px;padding:24px;"><h1 style="font-size:24px;">Dit scherm komt eraan</h1><p>We bouwen het portaal stap voor stap. Dit onderdeel staat nog niet live.</p></main>
<?php wp_footer(); ?></body></html>
