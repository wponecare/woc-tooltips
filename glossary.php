<?php
/** A–Z glossary for WOC Tooltips. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class WOC_Tooltips_Glossary {
    const OPTION = 'woc_glossary_settings';
    const META = '_woc_glossary_exclude';
    public static function colors() {
        return array(
            'nav_bg' => array( 'Navigation background', '#ffffff' ),
            'nav_text' => array( 'Navigation text', '#334155' ),
            'nav_border' => array( 'Navigation border', '#cbd5e1' ),
            'hover_bg' => array( 'Hover background', '#e2e8f0' ),
            'hover_text' => array( 'Hover text', '#0f172a' ),
            'active_bg' => array( 'Selected background', '#4338ca' ),
            'active_text' => array( 'Selected text', '#ffffff' ),
            'disabled_bg' => array( 'Unavailable letter background', '#f1f5f9' ),
            'disabled_text' => array( 'Unavailable letter text', '#64748b' ),
            'focus' => array( 'Keyboard focus outline', '#2563eb' ),
            'section' => array( 'Letter heading', '#4338ca' ),
            'card_bg' => array( 'Definition background', '#ffffff' ),
            'card_border' => array( 'Definition border', '#e2e8f0' ),
            'term' => array( 'Term title', '#0f172a' ),
            'definition' => array( 'Definition text', '#334155' ),
            'search_bg' => array( 'Search background', '#ffffff' ),
            'search_text' => array( 'Search text', '#334155' ),
            'search_placeholder' => array( 'Search placeholder', '#64748b' ),
            'search_border' => array( 'Search border', '#cbd5e1' ),
            'search_focus_border' => array( 'Search focus border', '#2563eb' ),
            'search_focus_outline' => array( 'Search focus outline', '#2563eb' ),
        );
    }
    public static function settings() {
        return self::sanitize( get_option( self::OPTION, array() ) );
    }
    public static function sanitize( $input ) {
        $input = is_array( $input ) ? $input : array();
        $out = array();
        foreach ( self::colors() as $key => $spec ) {
            $value = isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? sanitize_hex_color( $input[ $key ] ) : '';
            $out[ $key ] = $value ? $value : $spec[1];
        }
        // Preserve previous search styling when upgrading from versions without independent controls.
        $legacy = array( 'search_bg' => 'nav_bg', 'search_text' => 'nav_text', 'search_placeholder' => 'nav_text', 'search_border' => 'nav_border', 'search_focus_border' => 'focus', 'search_focus_outline' => 'focus' );
        foreach ( $legacy as $key => $source ) { if ( ! isset( $input[ $key ] ) ) { $out[ $key ] = $out[ $source ]; } }
        $out['search_radius'] = isset( $input['search_radius'] ) ? max( 0, min( 40, intval( $input['search_radius'] ) ) ) : 8;
        foreach ( array( 'term_font_size' => array( 10, 48 ), 'definition_font_size' => array( 10, 36 ), 'definition_line_height' => array( 1, 3 ) ) as $key => $bounds ) {
            $value = $input[ $key ] ?? '';
            $out[ $key ] = is_scalar( $value ) && is_numeric( $value ) ? max( $bounds[0], min( $bounds[1], round( (float) $value, 2 ) ) ) : '';
        }
        $out['design_preset'] = isset( $input['design_preset'] ) && in_array( $input['design_preset'], array( '', 'default', 'light', 'dark', 'electric', 'minimal', 'corporate', 'soft' ), true ) ? $input['design_preset'] : '';
        $out['layout'] = isset( $input['layout'] ) && 'grid' === $input['layout'] ? 'grid' : 'list';
        $out['hide_empty'] = empty( $input['hide_empty'] ) ? 0 : 1;
        $out['pagination'] = isset( $input['pagination'] ) && is_scalar( $input['pagination'] ) && '0' === (string) $input['pagination'] ? 0 : 1;
        $out['initial_terms'] = isset( $input['initial_terms'] ) && is_numeric( $input['initial_terms'] ) ? max( 1, min( 200, intval( $input['initial_terms'] ) ) ) : 20;
        $out['load_terms'] = isset( $input['load_terms'] ) && is_numeric( $input['load_terms'] ) ? max( 1, min( 200, intval( $input['load_terms'] ) ) ) : 20;
        foreach ( array( 'mobile_initial_terms', 'mobile_load_terms' ) as $key ) {
            $out[$key] = isset( $input[$key] ) && is_numeric( $input[$key] ) ? max( 1, min( 200, intval( $input[$key] ) ) ) : 10;
        }
        return $out;
    }
    public static function init() {
        add_shortcode( 'woc_glossary', array( __CLASS__, 'render' ) );
        add_action( 'admin_post_woc_glossary_page_setup', array( __CLASS__, 'setup_page' ) );
        add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
        add_action( 'admin_init', array( __CLASS__, 'register' ) );
        add_action( 'add_meta_boxes_wpoc_tooltip', array( __CLASS__, 'meta_box' ) );
        add_action( 'save_post_wpoc_tooltip', array( __CLASS__, 'save_meta' ) );
        add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_assets' ) );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
    }
    const PAGE_OPTION = 'woc_glossary_page_id';
    private static function configured_page() {
        $id = absint( get_option( self::PAGE_OPTION, 0 ) );
        $page = $id ? get_post( $id ) : null;
        return $page instanceof WP_Post && 'page' === $page->post_type && ! in_array( $page->post_status, array( 'trash', 'auto-draft' ), true ) ? $page : null;
    }
    public static function setup_page() {
        if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_pages' ) ) { wp_die( esc_html__( 'You cannot manage glossary pages.', 'woc-tooltips' ), '', array( 'response' => 403 ) ); }
        check_admin_referer( 'woc_glossary_page_setup' );
        $mode = isset( $_POST['woc_page_mode'] ) && is_string( $_POST['woc_page_mode'] ) ? sanitize_key( wp_unslash( $_POST['woc_page_mode'] ) ) : '';
        $notice = 'invalid';
        if ( 'assign' === $mode ) {
            $id = isset( $_POST['woc_existing_page'] ) && is_scalar( $_POST['woc_existing_page'] ) ? absint( $_POST['woc_existing_page'] ) : 0;
            $page = $id ? get_post( $id ) : null;
            if ( $page instanceof WP_Post && 'page' === $page->post_type && ! in_array( $page->post_status, array( 'trash', 'auto-draft' ), true ) && current_user_can( 'edit_post', $id ) ) {
                update_option( self::PAGE_OPTION, $id, false );
                $notice = 'assigned';
            }
        } elseif ( 'create' === $mode && current_user_can( 'publish_pages' ) ) {
            if ( self::configured_page() ) {
                $notice = 'already';
            } else {
                $title = isset( $_POST['woc_page_title'] ) && is_string( $_POST['woc_page_title'] ) ? sanitize_text_field( wp_unslash( $_POST['woc_page_title'] ) ) : '';
                $slug = isset( $_POST['woc_page_slug'] ) && is_string( $_POST['woc_page_slug'] ) ? sanitize_title( wp_unslash( $_POST['woc_page_slug'] ) ) : '';
                if ( '' !== $title && '' !== $slug ) {
                    $existing = get_page_by_path( $slug, OBJECT, 'page' );
                    if ( $existing ) {
                        $notice = 'collision';
                    } elseif ( add_option( 'woc_glossary_page_creation_lock', time(), '', false ) ) {
                        try {
                            if ( self::configured_page() ) {
                                $notice = 'already';
                            } else {
                                $id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_content' => "<!-- wp:shortcode -->\n[woc_glossary]\n<!-- /wp:shortcode -->", 'post_author' => get_current_user_id() ), true );
                                if ( ! is_wp_error( $id ) && $id ) {
                                    update_option( self::PAGE_OPTION, $id, false );
                                    $notice = 'created';
                                } else { $notice = 'failed'; }
                            }
                        } finally { delete_option( 'woc_glossary_page_creation_lock' ); }
                    } else { $notice = 'busy'; }
                }
            }
        }
        set_transient( 'woc_glossary_notice_' . get_current_user_id(), $notice, 120 );
        wp_safe_redirect( admin_url( 'edit.php?post_type=wpoc_tooltip&page=woc-glossary' ) );
        exit;
    }
    private static function page_setup_panel() {
        $page = self::configured_page();
        $messages = array(
            'created' => __( 'Glossary page created and published.', 'woc-tooltips' ),
            'assigned' => __( 'Existing glossary page assigned. Its content was not changed.', 'woc-tooltips' ),
            'already' => __( 'A glossary page is already configured.', 'woc-tooltips' ),
            'collision' => __( 'A page with that slug already exists. Assign it below or choose a different slug.', 'woc-tooltips' ),
            'failed' => __( 'The page could not be created.', 'woc-tooltips' ),
            'busy' => __( 'A page creation request is already in progress.', 'woc-tooltips' ),
            'invalid' => __( 'The page selection or page details were invalid.', 'woc-tooltips' ),
        );
        $notice_key = 'woc_glossary_notice_' . get_current_user_id();
        $notice = get_transient( $notice_key );
        delete_transient( $notice_key );
        $notice = is_string( $notice ) ? $notice : '';
        if ( isset( $messages[ $notice ] ) ) { echo '<div class="notice notice-info is-dismissible"><p>' . esc_html( $messages[ $notice ] ) . '</p></div>'; }
        ?>
        <div class="card" style="max-width:760px;margin-bottom:24px">
        <h2><?php esc_html_e( 'Glossary Page Setup', 'woc-tooltips' ); ?></h2>
        <p><?php esc_html_e( 'Create an optional WordPress page with the glossary shortcode, or assign an existing page. Updating or deactivating the plugin does not remove the page.', 'woc-tooltips' ); ?></p>
        <?php if ( $page ) : ?>
        <p><strong><?php esc_html_e( 'Configured page:', 'woc-tooltips' ); ?></strong> <?php echo esc_html( get_the_title( $page ) ); ?> (<?php echo esc_html( get_post_status( $page ) ); ?>)</p>
        <?php if ( current_user_can( 'edit_post', $page->ID ) ) : ?><a class="button button-primary" href="<?php echo esc_url( get_edit_post_link( $page->ID, 'raw' ) ); ?>"><?php esc_html_e( 'Edit Page', 'woc-tooltips' ); ?></a><?php endif; ?>
        <?php if ( 'publish' === $page->post_status ) : ?> <a class="button" href="<?php echo esc_url( get_permalink( $page ) ); ?>"><?php esc_html_e( 'View Page', 'woc-tooltips' ); ?></a><?php endif; ?>
        <?php elseif ( current_user_can( 'publish_pages' ) ) : ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <?php wp_nonce_field( 'woc_glossary_page_setup' ); ?>
        <input type="hidden" name="action" value="woc_glossary_page_setup"><input type="hidden" name="woc_page_mode" value="create">
        <p><label for="woc-page-title"><?php esc_html_e( 'Page title', 'woc-tooltips' ); ?></label><br><input class="regular-text" id="woc-page-title" name="woc_page_title" value="Glossary" required></p>
        <p><label for="woc-page-slug"><?php esc_html_e( 'Page slug', 'woc-tooltips' ); ?></label><br><input class="regular-text" id="woc-page-slug" name="woc_page_slug" value="glossary" required></p>
        <p><?php esc_html_e( 'The new page will be published immediately and contain', 'woc-tooltips' ); ?> <code>[woc_glossary]</code>.</p>
        <?php submit_button( __( 'Create Glossary Page', 'woc-tooltips' ), 'primary', 'submit', false ); ?>
        </form>
        <?php endif; ?>
        <hr><h3><?php esc_html_e( 'Assign an Existing Page', 'woc-tooltips' ); ?></h3>
        <p><?php esc_html_e( 'Assignment does not overwrite or edit the selected page. Add the shortcode yourself if it is not already present.', 'woc-tooltips' ); ?></p>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <?php wp_nonce_field( 'woc_glossary_page_setup' ); ?>
        <input type="hidden" name="action" value="woc_glossary_page_setup"><input type="hidden" name="woc_page_mode" value="assign">
        <label for="woc-existing-page" class="screen-reader-text"><?php esc_html_e( 'Existing glossary page', 'woc-tooltips' ); ?></label>
        <select name="woc_existing_page" id="woc-existing-page">
        <option value="0"><?php esc_html_e( 'Select a page', 'woc-tooltips' ); ?></option>
        <?php foreach ( get_pages( array( 'post_status' => array( 'publish', 'draft', 'private', 'pending' ), 'sort_column' => 'post_title', 'hierarchical' => false ) ) as $candidate ) : ?>
            <?php if ( ! current_user_can( 'edit_post', $candidate->ID ) ) { continue; } ?>
            <option value="<?php echo esc_attr( $candidate->ID ); ?>" <?php selected( $page ? $page->ID : 0, $candidate->ID ); ?>><?php echo esc_html( get_the_title( $candidate ) ); ?></option>
        <?php endforeach; ?>
        </select>
        <?php submit_button( __( 'Assign Page', 'woc-tooltips' ), 'secondary', 'submit', false ); ?>
        </form></div>
        <?php
    }
    public static function register() { register_setting( 'woc_glossary_group', self::OPTION, array( 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) ); }
    public static function menu() { add_submenu_page( 'edit.php?post_type=wpoc_tooltip', 'Glossary Settings', 'Glossary', 'manage_options', 'woc-glossary', array( __CLASS__, 'page' ) ); }
    public static function meta_box() { add_meta_box( 'woc_glossary_visibility', 'Glossary Visibility', array( __CLASS__, 'meta_fields' ), 'wpoc_tooltip', 'side' ); }
    public static function meta_fields( $post ) {
        wp_nonce_field( 'woc_glossary_visibility', 'woc_glossary_nonce' );
        echo '<label><input type="checkbox" name="woc_glossary_include" value="1" '; checked( ! get_post_meta( $post->ID, self::META, true ) ); echo '> Include in A–Z glossary</label>';
        echo '<p>Does not affect contextual tooltip matching.</p>';
    }
    public static function save_meta( $id ) {
        if ( wp_is_post_autosave( $id ) || wp_is_post_revision( $id ) || ! current_user_can( 'edit_post', $id ) || ! isset( $_POST['woc_glossary_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['woc_glossary_nonce'] ) ), 'woc_glossary_visibility' ) ) { return; }
        if ( isset( $_POST['woc_glossary_include'] ) ) { delete_post_meta( $id, self::META ); } else { update_post_meta( $id, self::META, 1 ); }
    }
    public static function admin_assets( $hook ) {
        if ( false === strpos( $hook, 'woc-glossary' ) ) { return; }
        self::assets();
        WPOneCare_Tooltips::enqueue_admin_tabs();
        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_script( 'woc-glossary-admin', plugins_url( 'assets/js/glossary-admin.js', __FILE__ ), array( 'wp-color-picker' ), WPOneCare_Tooltips::VERSION, true );
    }
    public static function assets() {
        wp_enqueue_style( 'woc-glossary', plugins_url( 'assets/css/glossary.css', __FILE__ ), array(), WPOneCare_Tooltips::VERSION );
        wp_enqueue_script( 'woc-glossary', plugins_url( 'assets/js/glossary.js', __FILE__ ), array(), WPOneCare_Tooltips::VERSION, true );
    }
    public static function maybe_assets() {
        $post = get_queried_object();
        if ( $post instanceof WP_Post && has_shortcode( $post->post_content, 'woc_glossary' ) ) { self::assets(); }
    }
    private static function style( $s ) {
        $css = '';
        foreach ( self::colors() as $key => $spec ) { $css .= '--woc-g-' . str_replace( '_', '-', $key ) . ':' . $s[ $key ] . ';'; }
        foreach ( array( 'term_font_size' => 'px', 'definition_font_size' => 'px', 'definition_line_height' => '' ) as $key => $unit ) {
            if ( '' !== $s[ $key ] ) { $css .= '--woc-g-' . str_replace( '_', '-', $key ) . ':' . $s[ $key ] . $unit . ';'; }
        }
        return $css . '--woc-g-search-radius:' . intval( $s['search_radius'] ) . 'px;';
    }
    public static function page() {
        if ( ! current_user_can( 'manage_options' ) ) { return; }
        $s = self::settings(); ?>
        <div class="wrap woc-tab-screen" data-woc-screen="woc-glossary"><?php WPOneCare_Tooltips::workspace_header( 'Glossary Settings', 'Create and customize your searchable glossary. Published tooltip definitions appear automatically unless excluded individually.' ); ?><p>Add <code>[woc_glossary]</code> to any page.</p>
        <?php WPOneCare_Tooltips::admin_tabs( 'woc-glossary', array( 'setup' => __( 'Page Setup', 'woc-tooltips' ), 'layout' => __( 'Layout', 'woc-tooltips' ), 'pagination' => __( 'Pagination', 'woc-tooltips' ), 'presets' => __( 'Design Presets', 'woc-tooltips' ), 'navigation' => __( 'Navigation', 'woc-tooltips' ), 'definitions' => __( 'Definitions', 'woc-tooltips' ), 'search' => __( 'Search', 'woc-tooltips' ), 'typography' => __( 'Typography', 'woc-tooltips' ) ) ); ?><section class="woc-tab-panel" id="woc-glossary-panel-setup" data-woc-panel="setup"><?php self::page_setup_panel(); ?></section>
        <form method="post" action="options.php" id="woc-glossary-settings">
        <?php settings_fields( 'woc_glossary_group' ); ?>
        <section class="woc-tab-panel" id="woc-glossary-panel-layout" data-woc-panel="layout"><h2>Layout</h2><label for="woc-g-layout">Display mode</label> <select id="woc-g-layout" name="woc_glossary_settings[layout]"><option value="list" <?php selected( $s['layout'], 'list' ); ?>>List</option><option value="grid" <?php selected( $s['layout'], 'grid' ); ?>>Grid</option></select>
        <p><label><input type="checkbox" name="woc_glossary_settings[hide_empty]" value="1" <?php checked( $s['hide_empty'], 1 ); ?>> Hide unavailable letters</label></p>
        </section><section class="woc-tab-panel" id="woc-glossary-panel-pagination" data-woc-panel="pagination"><h2><?php esc_html_e( 'Glossary Pagination', 'woc-tooltips' ); ?></h2>
        <table class="form-table" role="presentation">
        <tr><th scope="row"><label for="woc-g-pagination"><?php esc_html_e( 'Display behavior', 'woc-tooltips' ); ?></label></th><td><select id="woc-g-pagination" name="woc_glossary_settings[pagination]"><option value="1" <?php selected( $s['pagination'], 1 ); ?>><?php esc_html_e( 'Load More', 'woc-tooltips' ); ?></option><option value="0" <?php selected( $s['pagination'], 0 ); ?>><?php esc_html_e( 'Show all definitions', 'woc-tooltips' ); ?></option></select></td></tr>
        <tr><th scope="row"><label for="woc-g-initial-terms"><?php esc_html_e( 'Initial definitions', 'woc-tooltips' ); ?></label></th><td><input id="woc-g-initial-terms" type="number" min="1" max="200" name="woc_glossary_settings[initial_terms]" value="<?php echo esc_attr( $s['initial_terms'] ); ?>"></td></tr>
        <tr><th scope="row"><label for="woc-g-load-terms"><?php esc_html_e( 'Definitions per load', 'woc-tooltips' ); ?></label></th><td><input id="woc-g-load-terms" type="number" min="1" max="200" name="woc_glossary_settings[load_terms]" value="<?php echo esc_attr( $s['load_terms'] ); ?>"><p class="description"><?php esc_html_e( 'Search and alphabetical filters always include the entire glossary. All definitions remain in the page HTML.', 'woc-tooltips' ); ?></p></td></tr>
        <?php foreach ( array( 'mobile_initial_terms' => __( 'Mobile initial definitions', 'woc-tooltips' ), 'mobile_load_terms' => __( 'Mobile definitions per load', 'woc-tooltips' ) ) as $key => $label ) : ?>
        <tr><th scope="row"><label for="woc-g-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th><td><input id="woc-g-<?php echo esc_attr( $key ); ?>" type="number" min="1" max="200" name="woc_glossary_settings[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $s[$key] ); ?>"></td></tr>
        <?php endforeach; ?>
        <tr><th scope="row"><?php esc_html_e( 'Mobile breakpoint', 'woc-tooltips' ); ?></th><td><p class="description"><?php esc_html_e( 'Mobile pagination applies to viewport widths of 782 pixels or less.', 'woc-tooltips' ); ?></p></td></tr>
        </table>
        </section><section class="woc-tab-panel" id="woc-glossary-panel-presets" data-woc-panel="presets"><h2>Design Presets</h2><p><label for="woc-g-preset">Choose a design</label> <input type="hidden" id="woc-g-preset-saved" name="woc_glossary_settings[design_preset]" value="<?php echo esc_attr( $s['design_preset'] ); ?>"><select id="woc-g-preset"><option value="" <?php selected( $s['design_preset'], '' ); ?>>Custom / No saved preset</option><option value="default" <?php selected( $s['design_preset'], 'default' ); ?>>Original Default</option><option value="light" <?php selected( $s['design_preset'], 'light' ); ?>>Modern Light</option><option value="dark" <?php selected( $s['design_preset'], 'dark' ); ?>>Modern Dark</option><option value="electric" <?php selected( $s['design_preset'], 'electric' ); ?>>Electric</option><option value="minimal" <?php selected( $s['design_preset'], 'minimal' ); ?>>Minimal</option><option value="corporate" <?php selected( $s['design_preset'], 'corporate' ); ?>>Corporate</option><option value="soft" <?php selected( $s['design_preset'], 'soft' ); ?>>Soft Rounded</option></select> <button type="button" class="button" id="woc-g-apply">Apply / Reset Preset</button></p><p class="description">Presets change appearance only. Save changes to publish your design and remember the last applied preset, including when you customize it.</p><button type="button" class="button" id="woc-g-reset">Reset appearance to defaults</button></section><section class="woc-tab-panel" id="woc-glossary-panel-navigation" data-woc-panel="navigation"><h2>Navigation</h2><p class="description">Check text contrast when selecting colors.</p><table class="form-table" role="presentation"><?php foreach ( self::colors() as $key => $spec ) : if ( ! in_array( $key, array( 'nav_bg', 'nav_text', 'nav_border', 'hover_bg', 'hover_text', 'active_bg', 'active_text', 'disabled_bg', 'disabled_text', 'focus', 'section' ), true ) ) continue; ?><tr><th scope="row"><label for="woc-g-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $spec[0] ); ?></label></th><td><input type="text" class="woc-g-color-picker" id="woc-g-<?php echo esc_attr( $key ); ?>" name="woc_glossary_settings[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $s[$key] ); ?>" data-woc-color="<?php echo esc_attr( str_replace( '_', '-', $key ) ); ?>" data-default="<?php echo esc_attr( $spec[1] ); ?>" data-default-color="<?php echo esc_attr( $spec[1] ); ?>"></td></tr>
        <?php endforeach; ?></table></section><section class="woc-tab-panel" id="woc-glossary-panel-definitions" data-woc-panel="definitions"><h2>Definitions</h2><p class="description">Check text contrast when selecting colors.</p><table class="form-table" role="presentation"><?php foreach ( self::colors() as $key => $spec ) : if ( ! in_array( $key, array( 'card_bg', 'card_border', 'term', 'definition' ), true ) ) continue; ?><tr><th scope="row"><label for="woc-g-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $spec[0] ); ?></label></th><td><input type="text" class="woc-g-color-picker" id="woc-g-<?php echo esc_attr( $key ); ?>" name="woc_glossary_settings[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $s[$key] ); ?>" data-woc-color="<?php echo esc_attr( str_replace( '_', '-', $key ) ); ?>" data-default="<?php echo esc_attr( $spec[1] ); ?>" data-default-color="<?php echo esc_attr( $spec[1] ); ?>"></td></tr>
        <?php endforeach; ?></table></section><section class="woc-tab-panel" id="woc-glossary-panel-search" data-woc-panel="search"><h2>Search</h2><p class="description">Check text contrast when selecting colors.</p><table class="form-table" role="presentation"><?php foreach ( self::colors() as $key => $spec ) : if ( ! in_array( $key, array( 'search_bg', 'search_text', 'search_placeholder', 'search_border', 'search_focus_border', 'search_focus_outline' ), true ) ) continue; ?><tr><th scope="row"><label for="woc-g-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $spec[0] ); ?></label></th><td><input type="text" class="woc-g-color-picker" id="woc-g-<?php echo esc_attr( $key ); ?>" name="woc_glossary_settings[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $s[$key] ); ?>" data-woc-color="<?php echo esc_attr( str_replace( '_', '-', $key ) ); ?>" data-default="<?php echo esc_attr( $spec[1] ); ?>" data-default-color="<?php echo esc_attr( $spec[1] ); ?>"></td></tr>
        <?php endforeach; ?><tr><th scope="row"><label for="woc-g-search-radius">Search border radius</label></th><td><input id="woc-g-search-radius" type="number" min="0" max="40" name="woc_glossary_settings[search_radius]" value="<?php echo esc_attr( $s['search_radius'] ); ?>"> px</td></tr></table></section><section class="woc-tab-panel" id="woc-glossary-panel-typography" data-woc-panel="typography"><h2><?php esc_html_e( 'Glossary Typography', 'woc-tooltips' ); ?></h2>
        <p class="description"><?php esc_html_e( 'Leave a field blank to preserve the original typography or inherit the active theme for definitions.', 'woc-tooltips' ); ?></p>
        <table class="form-table" role="presentation">
        <?php foreach ( array( 'term_font_size' => array( __( 'Term title font size', 'woc-tooltips' ), 10, 48, '1', 'px' ), 'definition_font_size' => array( __( 'Description font size', 'woc-tooltips' ), 10, 36, '1', 'px' ), 'definition_line_height' => array( __( 'Description line height', 'woc-tooltips' ), 1, 3, '0.05', '' ) ) as $key => $spec ) : ?>
        <tr><th scope="row"><label for="woc-g-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $spec[0] ); ?></label></th><td><input type="number" id="woc-g-<?php echo esc_attr( $key ); ?>" name="woc_glossary_settings[<?php echo esc_attr( $key ); ?>]" min="<?php echo esc_attr( $spec[1] ); ?>" max="<?php echo esc_attr( $spec[2] ); ?>" step="<?php echo esc_attr( $spec[3] ); ?>" value="<?php echo esc_attr( $s[$key] ); ?>" data-woc-typography="<?php echo esc_attr( str_replace( '_', '-', $key ) ); ?>" data-unit="<?php echo esc_attr( $spec[4] ); ?>"> <?php echo esc_html( $spec[4] ); ?></td></tr>
        <?php endforeach; ?></table></section>
        <div class="woc-glossary-preview" data-woc-preview><h2>Live appearance preview</h2><div class="woc-glossary" id="woc-g-preview" style="<?php echo esc_attr( self::style( $s ) ); ?>"><label for="woc-g-preview-search">Search glossary</label><input type="search" class="woc-g-search" id="woc-g-preview-search" placeholder="Search terms and definitions…"><div class="woc-g-nav"><button type="button" aria-pressed="true">All</button><button type="button" aria-pressed="false">A</button><button type="button" disabled>B</button></div><h3 class="woc-g-letter">A</h3><div class="woc-g-card"><h4>Accessibility</h4><div class="woc-g-definition"><p>Making content usable by people of all abilities.</p></div></div></div>
        </div><?php submit_button(); ?></form></div><?php
    }
    public static function render() {
        self::assets();
        $s = self::settings();
        $groups = array();
        $posts = get_posts( array( 'post_type' => 'wpoc_tooltip', 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC', 'no_found_rows' => true ) );
        foreach ( $posts as $post ) {
            if ( 'publish' !== $post->post_status || '' !== (string) $post->post_password || get_post_meta( $post->ID, self::META, true ) ) { continue; }
            $term = trim( html_entity_decode( wp_strip_all_tags( $post->post_title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
            if ( '' === $term ) { continue; }
            $normalized = strtoupper( remove_accents( $term ) );
            $letter = preg_match( '/^[A-Z]/', $normalized ) ? substr( $normalized, 0, 1 ) : '#';
            $groups[$letter][] = array( 'term' => $term, 'definition' => wp_kses_post( apply_filters( 'wpoc_tooltip_definition', $post->post_content, $post ) ) );
        }
        ksort( $groups );
        if ( isset( $groups['#'] ) ) { $other = $groups['#']; unset( $groups['#'] ); $groups['#'] = $other; }
        $id = wp_unique_id( 'woc-glossary-' );
        ob_start(); ?>
        <div class="woc-glossary no-tooltips wpoc-tooltip-excluded" data-pagination="<?php echo esc_attr( $s['pagination'] ); ?>" data-initial-terms="<?php echo esc_attr( $s['initial_terms'] ); ?>" data-load-terms="<?php echo esc_attr( $s['load_terms'] ); ?>" data-mobile-initial-terms="<?php echo esc_attr( $s['mobile_initial_terms'] ); ?>" data-mobile-load-terms="<?php echo esc_attr( $s['mobile_load_terms'] ); ?>" data-count-template="<?php /* translators: %1$s: visible definitions, %2$s: matching definitions. */ echo esc_attr__( 'Showing %1$s of %2$s glossary terms', 'woc-tooltips' ); ?>" data-count-single="<?php echo esc_attr__( '1 glossary term', 'woc-tooltips' ); ?>" data-count-all="<?php /* translators: %s: number of glossary terms. */ echo esc_attr__( '%s glossary terms', 'woc-tooltips' ); ?>" style="<?php echo esc_attr( self::style( $s ) ); ?>">
            <div class="woc-g-controls" hidden><label for="<?php echo esc_attr( $id ); ?>-search">Search glossary</label><input id="<?php echo esc_attr( $id ); ?>-search" type="search" class="woc-g-search" placeholder="Search terms and definitions…">
            <div class="woc-g-nav" role="group" aria-label="Filter glossary by letter">
            <button type="button" data-letter="all" aria-pressed="true">All</button>
            <?php foreach ( array_merge( range( 'A', 'Z' ), array( '#' ) ) as $letter ) : if ( $s['hide_empty'] && ! isset( $groups[$letter] ) ) { continue; } ?>
                <button type="button" data-letter="<?php echo esc_attr( $letter ); ?>" aria-pressed="false" <?php disabled( ! isset( $groups[$letter] ) ); ?>><?php echo esc_html( $letter ); ?></button>
            <?php endforeach; ?></div><p class="woc-g-count" role="status" aria-live="polite"></p></div>
            <?php if ( empty( $groups ) ) : ?><p>No glossary terms are available.</p><?php endif; ?>
            <?php foreach ( $groups as $letter => $items ) : ?>
                <section class="woc-g-group" data-group="<?php echo esc_attr( $letter ); ?>"><h2 class="woc-g-letter"><?php echo esc_html( $letter ); ?></h2><div class="woc-g-items woc-g-<?php echo esc_attr( $s['layout'] ); ?>">
                <?php foreach ( $items as $item ) : ?><article class="woc-g-card"><h3><?php echo esc_html( $item['term'] ); ?></h3><div class="woc-g-definition"><?php echo wp_kses_post( wpautop( $item['definition'] ) ); ?></div></article><?php endforeach; ?>
                </div></section>
            <?php endforeach; ?>
            <p class="woc-g-empty" hidden>No matching glossary terms.</p>
            <div class="woc-g-pagination" hidden><button type="button" class="woc-g-load-more"><?php esc_html_e( 'Load More Definitions', 'woc-tooltips' ); ?></button></div>
        </div><?php return ob_get_clean();
    }
}
WOC_Tooltips_Glossary::init();
