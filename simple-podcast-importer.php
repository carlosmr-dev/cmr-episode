<?php
/**
 * Plugin Name: Simple Podcast Importer
 * Description: Preview and import selected podcast episodes from a public RSS feed.
 * Version: 1.0.1
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Carlos Martínez Romero
 * Author URI: https://carlosmr.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: simple-podcast-importer
 * Domain Path: /languages
 */

namespace CarlosMR\cmr_episode;

defined( 'ABSPATH' ) || exit;

add_action( 'init', static function () {
    // WordPress 6.8+ discovers Domain Path. Older standalone ZIPs need an es_ES fallback.
    if ( version_compare( get_bloginfo( 'version' ), '6.8', '>=' ) || 'es_ES' !== determine_locale() ) return;
    if ( is_textdomain_loaded( 'simple-podcast-importer' ) || is_readable( WP_LANG_DIR . '/plugins/simple-podcast-importer-es_ES.mo' ) ) return;
    load_textdomain( 'simple-podcast-importer', __DIR__ . '/languages/simple-podcast-importer-es_ES.mo' );
}, 0 );

const TYPE = 'cmr_episode';
const TOPIC = 'cmr_episode_topic';

function schema() {
    return array(
        'audio' => array( __('MP3 URL', 'simple-podcast-importer'), 'url' ),
        'source' => array( __('Original episode', 'simple-podcast-importer'), 'url' ),
    );
}

function register_content() {
    register_post_type( TYPE, array(
        'labels' => array( 'name' => __('Episodes', 'simple-podcast-importer'), 'singular_name' => __('Episode', 'simple-podcast-importer'), 'add_new_item' => __('Episode', 'simple-podcast-importer') ),
        'public' => true, 'show_ui' => true, 'show_in_rest' => true,
        'has_archive' => false, 'rewrite' => false,
        'menu_icon' => 'dashicons-microphone',
        'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'page-attributes' ),
    ) );
    register_taxonomy( TOPIC, TYPE, array(
        'label' => __('Series', 'simple-podcast-importer'), 'hierarchical' => true, 'show_admin_column' => true,
        'public' => false, 'show_ui' => true, 'show_in_rest' => true, 'rewrite' => false,
    ) );
}
add_action( 'init', __NAMESPACE__ . '\\register_content' );

add_action( 'add_meta_boxes_cmr_episode', static function () {
    add_meta_box( 'cmr-episode', __('Details', 'simple-podcast-importer'), static function ( $post ) {
        wp_nonce_field( 'cmr_episode', 'cmr_episode_nonce' );
        foreach ( schema() as $key => list( $label, $kind ) ) {
            $value = get_post_meta( $post->ID, '_cmr_episode_' . $key, true );
            echo '<p><label>' . esc_html( $label ) . '<input class="widefat" type="' . esc_attr( $kind ) . '" name="cmr_episode[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '"></label></p>';
        }
    }, TYPE );
} );

function clean( $value, $kind ) {
    if ( ! is_string( $value ) ) return '';
    if ( 'datetime-local' === $kind ) {
        $date = \DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', $value, wp_timezone() );
        return $date && $date->format( 'Y-m-d\TH:i' ) === $value ? $value : '';
    }
    return sanitize_text_field( $value );
}

add_action( 'save_post_cmr_episode', static function ( $id ) {
    if ( wp_is_post_autosave( $id ) || wp_is_post_revision( $id ) || ! current_user_can( 'edit_post', $id ) ) return;
    if ( empty( $_POST['cmr_episode_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cmr_episode_nonce'] ) ), 'cmr_episode' ) ) return;
    foreach ( schema() as $key => list( $label, $kind ) ) {
        if ( ! isset( $_POST['cmr_episode'][$key] ) ) continue;
        if ( ! is_string( $_POST['cmr_episode'][$key] ) ) continue;
        $value = 'url' === $kind
            ? esc_url_raw( wp_unslash( $_POST['cmr_episode'][$key] ), array( 'https', 'http' ) )
            : clean( sanitize_text_field( wp_unslash( $_POST['cmr_episode'][$key] ) ), $kind );
        update_post_meta( $id, '_cmr_episode_' . $key, wp_slash( $value ) );
    }
} );

function values( $id ) {
    $data = array();
    foreach ( schema() as $key => $field ) $data[$key] = get_post_meta( $id, '_cmr_episode_' . $key, true );
    return $data;
}

function details( $id ) {
    $m = values( $id );
    $html = '';

    if ( $m['audio'] ) $html .= '<audio controls preload="none" style="max-width:100%" src="' . esc_url( $m['audio'] ) . '"></audio>';
    if ( $m['source'] ) $html .= '<p><a href="' . esc_url( $m['source'] ) . '">' . esc_html( __('Original episode', 'simple-podcast-importer') ) . '</a></p>';
    return $html;
}

add_filter( 'the_content', static function ( $content ) {
    if ( ! is_singular( TYPE ) || ! in_the_loop() || ! is_main_query() || post_password_required() ) return $content;
    return $content . '<div class="cmr-episode">' . details( get_the_ID() ) . '</div>';
} );

// Public, read-only filters must also work in bookmarks and cached pages.
add_filter( 'query_vars', static function ( $vars ) {
    $vars[] = 'cmr_episode_page';
    return $vars;
} );

function param( $key ) {
    $value = get_query_var( $key, '' );
    return is_string( $value ) ? sanitize_text_field( wp_unslash( $value ) ) : '';
}

add_shortcode( 'cmr_episodes', static function ( $atts ) {
    static $busy = false;
    if ( $busy ) return '';
    $busy = true;
    $limit = min( 50, max( 1, absint( $atts['limit'] ?? 12 ) ) );
    $page = max( 1, absint( param( 'cmr_episode_page' ) ) );
    $topic = sanitize_title( $atts['topic'] ?? '' );
    $args = array(
        'post_type' => TYPE, 'post_status' => 'publish', 'has_password' => false,
        'no_found_rows' => true,
        'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC', 'ID' => 'ASC' ),
    );
    $html = '<section class="cmr-episode">';

    if ( $topic ) $args['tax_query'] = array( array( 'taxonomy' => TOPIC, 'field' => 'slug', 'terms' => $topic ) );
    $args['orderby'] = array( 'date' => 'DESC', 'ID' => 'DESC' );
    // One extra result tells us whether to offer Next without counting every match.
    $args['posts_per_page'] = $limit + 1;
    $args['offset'] = ( $page - 1 ) * $limit;
    $list = new \WP_Query( $args );
    $has_more = count( $list->posts ) > $limit;
    $items = array_slice( $list->posts, 0, $limit );

    if ( ! $items ) $html .= '<p>' . esc_html( __('No results.', 'simple-podcast-importer') ) . '</p>';
    foreach ( $items as $item ) {
        $id = $item->ID;
        $title = esc_html( get_the_title( $id ) );
        $html .= '<article style="margin-block:1.5em;padding-block:1em;border-bottom:1px solid currentColor">' . get_the_post_thumbnail( $id, 'medium' )
            . '<h3><a href="' . esc_url( get_permalink( $id ) ) . '">' . $title . '</a></h3>'
            . wpautop( esc_html( get_the_excerpt( $item ) ) ) . details( $id ) . '</article>';
    }
    if ( $page > 1 ) $html .= '<a href="' . esc_url( add_query_arg( 'cmr_episode_page', $page - 1 ) ) . '">' . esc_html( __('Previous', 'simple-podcast-importer') ) . '</a> ';
    if ( $has_more ) $html .= '<a href="' . esc_url( add_query_arg( 'cmr_episode_page', $page + 1 ) ) . '">' . esc_html( __('Next', 'simple-podcast-importer') ) . '</a>';
    $busy = false;
    return $html . '</section>';
} );


function parse_feed( $xml ) {
    if ( ! function_exists( 'simplexml_load_string' ) || false !== stripos( $xml, '<!DOCTYPE' ) || false !== strpos( $xml, "\0" ) ) return array();
    // Large public feeds may be truncated at the byte limit. Keep complete items only.
    if ( strlen( $xml ) >= 2097152 && false === stripos( $xml, '</rss>' ) ) {
        $end = strripos( $xml, '</item>' );
        if ( false === $end ) return array();
        $xml = substr( $xml, 0, $end + 7 ) . '</channel></rss>';
    }
    $rss = simplexml_load_string( $xml, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA | LIBXML_NOERROR | LIBXML_NOWARNING );
    if ( ! $rss || ! isset( $rss->channel->item ) ) return array();
    $rows = array();
    foreach ( $rss->channel->item as $item ) {
        if ( ! isset( $item->enclosure['url'] ) ) continue;
        $audio = esc_url_raw( (string) ( $item->enclosure['url'] ?? '' ), array( 'https', 'http' ) );
        $title = sanitize_text_field( (string) $item->title );
        if ( ! $title || ! preg_match( '~^https?://~i', $audio ) ) continue;
        if ( ! preg_match( '/\.mp3$/i', (string) wp_parse_url( $audio, PHP_URL_PATH ) ) && 'audio/mpeg' !== (string) $item->enclosure['type'] ) continue;
        $guid = trim( (string) $item->guid );
        $rows[] = array(
            'title' => $title, 'audio' => $audio, 'key' => hash( 'sha256', $guid ?: $audio ),
            'source' => esc_url_raw( (string) $item->link, array( 'http', 'https' ) ),
            'summary' => sanitize_textarea_field( wp_strip_all_tags( (string) $item->description ) ),
        );
        if ( count( $rows ) >= 50 ) break;
    }
    return $rows;
}

function import_row( $row ) {
    $existing = get_posts( array(
        'post_type' => TYPE, 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ),
        'fields' => 'ids', 'posts_per_page' => 1, 'orderby' => 'none',
        'meta_query' => array( 'relation' => 'OR',
            array( 'key' => '_cmr_episode_key', 'value' => $row['key'] ),
            array( 'key' => '_cmr_episode_audio', 'value' => $row['audio'] ),
        ),
    ) );
    if ( $existing ) return 0;
    return wp_insert_post( wp_slash( array(
        'post_type' => TYPE, 'post_status' => 'draft', 'post_title' => $row['title'],
        'post_content' => str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), $row['summary'] ),
        'meta_input' => array( '_cmr_episode_key' => $row['key'], '_cmr_episode_audio' => $row['audio'], '_cmr_episode_source' => $row['source'] ),
    ) ), true );
}

function rss_page() {
    if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_posts' ) ) wp_die( 403 );
    echo '<div class="wrap"><h1>Podcast RSS</h1><form method="post">';
    wp_nonce_field( 'cmr_rss' );
    echo '<label>RSS <input type="url" required name="feed_url" class="regular-text" placeholder="https://"></label> ';
    submit_button( __('Preview', 'simple-podcast-importer'), 'secondary', 'preview', false );
    echo '</form>';
    $key = 'cmr_rss_' . get_current_user_id();
    if ( isset( $_POST['feed_url'] ) ) {
        check_admin_referer( 'cmr_rss' );
        $url = esc_url_raw( wp_unslash( $_POST['feed_url'] ), array( 'https' ) );
        if ( 'https' !== wp_parse_url( $url, PHP_URL_SCHEME ) ) wp_die( 400 );
        $response = wp_safe_remote_get( $url, array( 'timeout' => 10, 'limit_response_size' => 2097152, 'redirection' => 3 ) );
        $rows = 200 === wp_remote_retrieve_response_code( $response ) ? parse_feed( wp_remote_retrieve_body( $response ) ) : array();
        if ( $rows ) {
            $token = wp_generate_uuid4();
            set_transient( $key, compact( 'token', 'rows' ), 900 );
            echo '<form method="post"><input type="hidden" name="token" value="' . esc_attr( $token ) . '">';
            wp_nonce_field( 'cmr_rss' );
            foreach ( $rows as $i => $row ) echo '<p><label><input type="checkbox" name="selected[]" value="' . absint( $i ) . '">' . esc_html( $row['title'] ) . '</label></p>';
            submit_button( __('Import drafts', 'simple-podcast-importer') );
            echo '</form>';
        } else {
            echo '<p>' . esc_html( __('No readable MP3 episodes. Check RSS, HTTPS and the 2 MB limit.', 'simple-podcast-importer') ) . '</p>';
        }
    } elseif ( isset( $_POST['token'] ) ) {
        check_admin_referer( 'cmr_rss' );
        $data = get_transient( $key );
        if ( ! $data || $data['token'] !== sanitize_text_field( wp_unslash( $_POST['token'] ) ) ) wp_die( esc_html( __('Preview expired.', 'simple-podcast-importer') ) );
        $count = $errors = 0;
        foreach ( array_map( 'absint', (array) wp_unslash( $_POST['selected'] ?? array() ) ) as $index ) {
            if ( ! isset( $data['rows'][$index] ) ) continue;
            $result = import_row( $data['rows'][$index] );
            if ( is_wp_error( $result ) ) $errors++;
            elseif ( $result ) $count++;
        }
        delete_transient( $key );
        echo '<p>' . esc_html( __('New drafts', 'simple-podcast-importer') ) . ': ' . absint( $count ) . ' · ' . esc_html( __('Errors', 'simple-podcast-importer') ) . ': ' . absint( $errors ) . '</p>';
    }
    echo '</div>';
}

add_action( 'admin_menu', static function () {
    add_options_page( 'Podcast RSS', 'Podcast RSS', 'manage_options', 'cmr-podcast', __NAMESPACE__ . '\\rss_page' );
} );
