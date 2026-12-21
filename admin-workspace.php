<?php
/** Administration-only workspace for WOC Tooltips. */
defined( 'ABSPATH' ) || exit;
final class WOC_Tooltips_Workspace {
    private static $overview_hook = '';
    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'menu' ), 11 );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
        add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
        add_action( 'edit_form_top', array( __CLASS__, 'editor_intro' ) );
    }
    public static function menu() {
        self::$overview_hook = add_submenu_page(
            'edit.php?post_type=' . WPOneCare_Tooltips::CPT, 'WOC Tooltips Overview', 'Overview',
            'manage_options', 'woc-tooltip-overview', array( __CLASS__, 'overview' ), 0
        );
    }
    private static function editor_screen() {
        $screen = get_current_screen();
        return $screen && 'post' === $screen->base && WPOneCare_Tooltips::CPT === $screen->post_type && ! $screen->is_block_editor();
    }
    public static function assets( $hook ) {
        if ( self::$overview_hook && $hook === self::$overview_hook ) {
            wp_enqueue_style( 'woc-tooltip-overview', plugins_url( 'assets/css/overview.css', __FILE__ ), array(), WPOneCare_Tooltips::VERSION );
        }
        if ( self::editor_screen() ) {
            wp_enqueue_style( 'woc-tooltip-editor', plugins_url( 'assets/css/editor-ui.css', __FILE__ ), array(), WPOneCare_Tooltips::VERSION );
        }
    }
    public static function body_class( $classes ) {
        return self::editor_screen() ? $classes . ' woc-tooltip-editor-ui' : $classes;
    }
    public static function editor_intro( $post ) {
        if ( ! self::editor_screen() || WPOneCare_Tooltips::CPT !== $post->post_type ) { return; }
        ?>
        <div class="woc-editor-intro"><span class="woc-editor-brand" aria-hidden="true"><?php self::icon( 'edit' ); ?></span><div><strong><?php esc_html_e( 'Tooltip workspace', 'woc-tooltips' ); ?></strong><p><?php esc_html_e( 'Enter the term as the title, write its definition, and choose whether it appears in the glossary.', 'woc-tooltips' ); ?></p></div></div>
        <?php
    }
    public static function icon( $name ) {
        $paths = array(
            'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 11v5M12 8h.01"/>',
            'edit' => '<path d="m16 3 5 5-12 12-6 1 1-6Z"/><path d="m14 5 5 5"/>',
            'plus' => '<path d="M12 5v14M5 12h14"/>',
            'list' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
            'book' => '<path d="M12 5v16M12 5C8 2 4 3 2 4v15c4-1 7-1 10 2 3-3 6-3 10-2V4c-2-1-6-2-10 1Z"/>',
            'settings' => '<path d="M4 6h16M4 12h16M4 18h16"/><circle cx="8" cy="6" r="2" fill="white"/><circle cx="16" cy="12" r="2" fill="white"/><circle cx="10" cy="18" r="2" fill="white"/>',
            'transfer' => '<path d="M4 7h16l-4-4M20 17H4l4 4M20 7l-4 4M4 17l4-4"/>',
            'check' => '<circle cx="12" cy="12" r="10"/><path d="m8 12 3 3 5-6"/>',
            'arrow' => '<path d="M7 17 17 7M7 7h10v10"/>',
            'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
            'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13h8M8 17h5"/>',
        );
        if ( ! isset( $paths[ $name ] ) ) { $name = 'info'; }
        // All SVG paths are fixed, locally defined markup.
        echo '<svg class="wt-over-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[ $name ] . '</svg>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }
    private static function button( $label, $path, $icon, $primary = false ) {
        echo '<a class="button' . ( $primary ? ' button-primary' : '' ) . '" href="' . esc_url( admin_url( $path ) ) . '">';
        self::icon( $icon );
        echo esc_html( $label ) . '</a>';
    }
    public static function overview() {
        if ( ! current_user_can( 'manage_options' ) ) { return; }
        $type = WPOneCare_Tooltips::CPT;
        $list = 'edit.php?post_type=' . $type;
        $settings = WPOneCare_Tooltips::instance()->settings();
        $glossary = WOC_Tooltips_Glossary::settings();
        $counts = wp_count_posts( $type, 'readable' );
        $published = (int) ( $counts->publish ?? 0 );
        $drafts = (int) ( $counts->draft ?? 0 );
        $other = (int) ( $counts->pending ?? 0 ) + (int) ( $counts->private ?? 0 ) + (int) ( $counts->future ?? 0 );
        $total = $published + $drafts + $other;
        // Counts reflect the published, unprotected records opted into the glossary; no definition content is loaded.
        $eligible = new WP_Query( array(
            'post_type' => $type, 'post_status' => 'publish', 'has_password' => false,
            'posts_per_page' => 1, 'fields' => 'ids', 'no_found_rows' => false,
            'update_post_meta_cache' => false, 'update_post_term_cache' => false,
            'meta_query' => array( 'relation' => 'OR',
                array( 'key' => WOC_Tooltips_Glossary::META, 'compare' => 'NOT EXISTS' ),
                array( 'key' => WOC_Tooltips_Glossary::META, 'value' => array( '', '0' ), 'compare' => 'IN' ),
            ),
        ) );
        $included = (int) $eligible->found_posts;
        $recent = get_posts( array(
            'post_type' => $type, 'post_status' => array( 'publish', 'draft', 'private', 'pending', 'future' ),
            'numberposts' => 5, 'orderby' => 'modified', 'order' => 'DESC', 'suppress_filters' => false,
        ) );
        $page_id = absint( get_option( WOC_Tooltips_Glossary::PAGE_OPTION, 0 ) );
        $page = $page_id ? get_post( $page_id ) : null;
        if ( ! $page || 'page' !== $page->post_type || in_array( $page->post_status, array( 'trash', 'auto-draft' ), true ) ) { $page = null; }
        $cards = array(
            array( $total, 'Total Tooltips', 'Library', 'info', $list ),
            array( $published, 'Published Tooltips', 'Published', 'check', $list . '&post_status=publish' ),
            array( $drafts, 'Draft Tooltips', 'Unpublished', 'edit', $list . '&post_status=draft' ),
            array( $included, 'Glossary-eligible Terms', 'Published and opted in', 'book', $list . '&page=woc-glossary' ),
            array( $other, 'Other Tooltips', 'Pending, private or scheduled', 'file', $list ),
        );
        ?>
        <div class="wrap woc-tooltip-overview">
            <div class="wt-over-header">
                <div class="wt-over-brand"><span class="wt-brand-icon"><?php self::icon( 'info' ); ?></span><div><h1>WOC Tooltips <small>v<?php echo esc_html( WPOneCare_Tooltips::VERSION ); ?></small></h1><p>Manage contextual definitions and your searchable glossary.</p></div></div>
                <div class="wt-over-actions">
                    <?php self::button( 'Add Tooltip', 'post-new.php?post_type=' . $type, 'plus', true );
                    self::button( 'Manage Tooltips', $list, 'list' );
                    self::button( 'Settings', $list . '&page=wpoc-tooltip-settings', 'settings' );
                    self::button( 'Appearance', $list . '&page=wpoc-tooltip-appearance', 'edit' );
                    self::button( 'Glossary', $list . '&page=woc-glossary', 'book' );
                    self::button( 'Import & Export', $list . '&page=woc-tooltip-transfer', 'transfer' ); ?>
                </div>
            </div>
            <div class="wt-over-kpis">
                <?php foreach ( $cards as $index => $card ) : ?>
                <a href="<?php echo esc_url( admin_url( $card[4] ) ); ?>" class="wt-over-card wt-kpi wt-kpi-link wt-tone-<?php echo esc_attr( (string) $index ); ?>">
                    <div class="wt-kpi-top"><span class="wt-kpi-icon"><?php self::icon( $card[3] ); ?></span><span class="wt-kpi-context"><?php echo esc_html( $card[2] ); ?></span></div>
                    <strong><?php echo esc_html( number_format_i18n( $card[0] ) ); ?></strong>
                    <span class="wt-kpi-label"><?php echo esc_html( $card[1] ); ?><?php self::icon( 'arrow' ); ?></span>
                </a>
                <?php endforeach; ?>
            </div>
            <div class="wt-over-middle">
                <section class="wt-over-card">
                    <header><h2>Recent Tooltip Activity</h2><a class="wt-over-link" href="<?php echo esc_url( admin_url( $list ) ); ?>">View All →</a></header>
                    <?php if ( empty( $recent ) ) : ?><p class="wt-over-empty">No tooltip definitions yet. Add your first tooltip to get started.</p><?php endif; ?>
                    <?php foreach ( $recent as $post ) : if ( ! current_user_can( 'edit_post', $post->ID ) ) { continue; }
                        $status = get_post_status_object( $post->post_status );
                        $in_glossary = ! get_post_meta( $post->ID, WOC_Tooltips_Glossary::META, true ) && '' === (string) $post->post_password && 'publish' === $post->post_status;
                        ?>
                        <div class="wt-over-row"><span class="wt-row-icon"><?php self::icon( 'file' ); ?></span><div class="wt-row-text"><a href="<?php echo esc_url( get_edit_post_link( $post->ID, 'raw' ) ); ?>"><?php echo esc_html( get_the_title( $post ) ?: '(Untitled tooltip)' ); ?></a><div class="wt-row-meta"><span><?php echo esc_html( $status ? $status->label : $post->post_status ); ?></span><span class="wt-age"><?php self::icon( 'clock' ); ?><?php echo esc_html( get_post_modified_time( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), false, $post ) ); ?></span></div></div><span class="wt-status <?php echo $in_glossary ? 'good' : 'neutral'; ?>"><?php echo $in_glossary ? 'Glossary eligible' : 'Not currently included'; ?></span></div>
                    <?php endforeach; ?>
                </section>
                <section class="wt-over-card wt-health">
                    <header><h2><?php self::icon( 'settings' ); ?>Configuration Status</h2></header>
                    <div class="wt-health-row"><span>Automatic frontend tooltips</span><span class="wt-status <?php echo ! empty( $settings['enabled'] ) ? 'good' : 'neutral'; ?>"><?php echo ! empty( $settings['enabled'] ) ? 'Enabled' : 'Disabled'; ?></span></div>
                    <div class="wt-health-row"><span>Open behavior</span><span class="wt-status neutral"><?php echo 'click' === $settings['open_behavior'] ? 'Click' : 'Hover'; ?></span></div>
                    <div class="wt-health-row"><span>Configured content types</span><span class="wt-status neutral"><?php echo esc_html( number_format_i18n( count( (array) $settings['post_types'] ) ) ); ?></span></div>
                    <div class="wt-health-row"><span>Glossary page</span><span class="wt-status <?php echo $page && 'publish' === $page->post_status ? 'good' : 'neutral'; ?>"><?php echo $page ? esc_html( 'publish' === $page->post_status ? 'Published' : 'Assigned' ) : 'Not assigned'; ?></span></div>
                    <div class="wt-health-row"><span>Glossary display</span><span class="wt-status neutral"><?php echo ! empty( $glossary['pagination'] ) ? 'Load More' : 'All definitions'; ?></span></div>
                    <footer><p>Review configuration before enabling automatic matching.</p><?php self::button( 'Manage Settings', $list . '&page=wpoc-tooltip-settings', 'settings' ); ?></footer>
                </section>
            </div>
            <div class="wt-over-bottom">
                <section class="wt-over-card wt-over-metric"><header><h2><?php self::icon( 'book' ); ?>Glossary</h2></header><p><strong class="wt-big"><?php echo esc_html( number_format_i18n( $included ) ); ?></strong> eligible published definitions</p><p><?php echo $page ? esc_html( 'Assigned page: ' . get_the_title( $page ) ) : 'Create or assign a page, or use the shortcode anywhere appropriate.'; ?></p><p><code>[woc_glossary]</code></p><?php self::button( 'Configure Glossary', $list . '&page=woc-glossary', 'book' ); ?></section>
                <section class="wt-over-card wt-over-metric"><header><h2><?php self::icon( 'transfer' ); ?>Library Management</h2></header><p>Import definitions from CSV, download a template, or export published tooltips with glossary visibility.</p><?php self::button( 'Import & Export', $list . '&page=woc-tooltip-transfer', 'transfer' ); ?><p><a class="wt-over-link" href="https://www.wponecare.com/resource-center/how-to-install-and-configure-woc-tooltips/">Installation and configuration guide →</a></p></section>
            </div>
        </div>
        <?php
    }
}
WOC_Tooltips_Workspace::init();
