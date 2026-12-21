<?php
/**
 * Plugin Name: WOC Tooltips
 * Description: Customizable contextual tooltips and an optional searchable A–Z glossary from a single library of definitions.
 * Version: 1.0.8
 * Author: WPOneCare
 * Author URI: https://www.wponecare.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: woc-tooltips
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class WPOneCare_Tooltips {
    const VERSION    = '1.0.8';
    const CPT        = 'wpoc_tooltip';
    const OPTION_KEY = 'wpoc_tooltips_settings';
    const META_KEY   = '_wpoc_tooltip_display';

    private static $instance = null;
    private $terms_cache = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'init', array( $this, 'register_tooltip_cpt' ) );
        add_action( 'init', array( $this, 'register_compat_shortcode' ), 99 );

        add_action( 'admin_menu', array( $this, 'register_admin_pages' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );

        add_action( 'add_meta_boxes', array( $this, 'add_display_metabox' ) );
        add_action( 'save_post', array( $this, 'save_display_metabox' ) );

        add_filter( 'the_content', array( $this, 'filter_content' ), 999 );

        add_action( 'wp_enqueue_scripts', array( $this, 'frontend_assets' ) );

        add_action( 'save_post_' . self::CPT, array( $this, 'invalidate_tooltip_cache' ) );
        add_action( 'deleted_post', array( $this, 'maybe_invalidate_deleted_tooltip' ), 10, 2 );
        add_action( 'trashed_post', array( $this, 'maybe_invalidate_deleted_tooltip' ) );
        add_action( 'untrashed_post', array( $this, 'maybe_invalidate_deleted_tooltip' ) );
    }

    public static function defaults() {
        return array(
            'design_preset'           => '',
            'enabled'                 => 0,
            'post_types'              => array( 'page' ),
            'first_occurrence_only'   => 1,
            'case_sensitive'          => 0,
            'open_behavior'           => 'hover',
            'ignore_headings'         => 1,
            'ignored_elements'        => 'a,button,script,style,textarea,input,select,option,code,pre,svg,noscript',
            'ignored_classes'         => '',
            'tooltip_bg'              => '#1E1924',
            'tooltip_text'            => '#FFFFFF',
            'tooltip_title'           => '#FFFFFF',
            'title_font_size'         => 14,
            'title_font_weight'       => 700,
            'title_spacing'           => 6,
            'border_color'            => '#4A4054',
            'border_width'            => 1,
            'border_radius'           => 8,
            'padding_v'               => 12,
            'padding_h'               => 14,
            'max_width'               => 320,
            'font_size'               => 14,
            'line_height'             => 1.5,
            'shadow'                  => 1,
            'arrow'                   => 1,
            'arrow_size'              => 7,
            'position'                => 'top',
            'term_color'              => 'inherit',
            'term_hover'              => 'inherit',
            'underline_style'         => 'dotted',
            'underline_thickness'     => 1,
            'underline_color'         => 'currentColor',
            'mobile_max_width'        => 300,
            'mobile_font_size'        => 14,
            'mobile_padding_v'        => 12,
            'mobile_padding_h'        => 14,
        );
    }

    public function settings() {
        return wp_parse_args( get_option( self::OPTION_KEY, array() ), self::defaults() );
    }

    public function register_tooltip_cpt() {
        $labels = array(
            'name'               => 'Tooltips',
            'singular_name'      => 'Tooltip',
            'menu_name'          => 'Tooltips',
            'name_admin_bar'     => 'Tooltip',
            'add_new'            => 'Add New',
            'add_new_item'       => 'Add New Tooltip',
            'edit_item'          => 'Edit Tooltip',
            'new_item'           => 'New Tooltip',
            'view_item'          => 'View Tooltip',
            'search_items'       => 'Search Tooltips',
            'not_found'          => 'No tooltips found.',
            'not_found_in_trash' => 'No tooltips found in Trash.',
            'all_items'          => 'All Tooltips',
        );

        register_post_type( self::CPT, array(
            'labels'              => $labels,
            'public'              => false,
            'publicly_queryable'  => false,
            'exclude_from_search' => true,
            'show_ui'             => true,
            'show_in_menu'        => true,
            'show_in_admin_bar'   => true,
            'show_in_nav_menus'   => false,
            'has_archive'         => false,
            'rewrite'             => false,
            'query_var'           => false,
            'menu_icon'           => 'dashicons-info-outline',
            'supports'            => array( 'title', 'editor' ),
            'show_in_rest'        => false,
        ) );
    }

    public function register_compat_shortcode() {
        add_shortcode( 'woc_tooltip_exclude', array( $this, 'exclude_shortcode' ) );

        if ( ! shortcode_exists( 'glossary_exclude' ) ) {
            add_shortcode( 'glossary_exclude', array( $this, 'exclude_shortcode' ) );
        }
    }

    public function exclude_shortcode( $atts, $content = '' ) {
        return '<span class="wpoc-tooltip-excluded">' . do_shortcode( $content ) . '</span>';
    }

    public function register_admin_pages() {
        add_submenu_page(
            'edit.php?post_type=' . self::CPT,
            'Tooltip Appearance',
            'Appearance',
            'manage_options',
            'wpoc-tooltip-appearance',
            array( $this, 'appearance_page' )
        );

        add_submenu_page(
            'edit.php?post_type=' . self::CPT,
            'Tooltip Settings',
            'Settings',
            'manage_options',
            'wpoc-tooltip-settings',
            array( $this, 'settings_page' )
        );
    }

    public function register_settings() {
        register_setting(
            'wpoc_tooltips_group',
            self::OPTION_KEY,
            array( $this, 'sanitize_settings' )
        );
    }

    public function sanitize_settings( $input ) {
        $old = $this->settings();
        $out = $old;
        $context = isset( $input['_context'] ) ? sanitize_key( $input['_context'] ) : '';

        if ( 'settings' === $context ) {
            $out['enabled']               = ! empty( $input['enabled'] ) ? 1 : 0;
            $out['post_types']            = isset( $input['post_types'] ) && is_array( $input['post_types'] ) ? array_map( 'sanitize_key', $input['post_types'] ) : array();
            $out['first_occurrence_only'] = ! empty( $input['first_occurrence_only'] ) ? 1 : 0;
            $out['case_sensitive']        = ! empty( $input['case_sensitive'] ) ? 1 : 0;
            $out['open_behavior']         = isset( $input['open_behavior'] ) && in_array( $input['open_behavior'], array( 'hover', 'click' ), true ) ? $input['open_behavior'] : 'hover';
            $out['ignore_headings']       = ! empty( $input['ignore_headings'] ) ? 1 : 0;
            $out['ignored_elements']      = isset( $input['ignored_elements'] ) ? sanitize_text_field( $input['ignored_elements'] ) : $out['ignored_elements'];
            $out['ignored_classes']       = isset( $input['ignored_classes'] ) ? sanitize_text_field( $input['ignored_classes'] ) : $out['ignored_classes'];
            return $out;
        }

        if ( isset( $input['design_preset'] ) && in_array( $input['design_preset'], array( '', 'default', 'light', 'dark', 'electric', 'minimal', 'corporate', 'soft' ), true ) ) {
            $out['design_preset'] = $input['design_preset'];
        }

        $allowed_positions = array( 'top', 'bottom', 'right', 'auto' );
        if ( isset( $input['position'] ) && in_array( $input['position'], $allowed_positions, true ) ) {
            $out['position'] = $input['position'];
        }

        foreach ( array( 'tooltip_bg','tooltip_text','tooltip_title','border_color' ) as $key ) {
            $out[ $key ] = isset( $input[ $key ] ) ? sanitize_hex_color( $input[ $key ] ) : $out[ $key ];
            if ( empty( $out[ $key ] ) ) {
                $out[ $key ] = $old[ $key ];
            }
        }

        foreach ( array( 'term_color','term_hover','underline_color' ) as $key ) {
            $value = isset( $input[ $key ] ) ? sanitize_text_field( $input[ $key ] ) : $out[ $key ];
            $out[ $key ] = preg_match( '/^(#[0-9a-fA-F]{3,8}|inherit|currentColor)$/', $value ) ? $value : $out[ $key ];
        }

        $ranges = array(
            'border_width'        => array( 0, 6 ),
            'border_radius'       => array( 0, 40 ),
            'padding_v'           => array( 4, 40 ),
            'padding_h'           => array( 4, 50 ),
            'max_width'           => array( 160, 600 ),
            'font_size'           => array( 10, 24 ),
            'arrow_size'          => array( 0, 16 ),
            'underline_thickness' => array( 1, 4 ),
            'title_font_size'     => array( 10, 28 ),
            'title_font_weight'   => array( 400, 800 ),
            'title_spacing'       => array( 0, 20 ),
            'mobile_max_width'    => array( 160, 520 ),
            'mobile_font_size'    => array( 10, 22 ),
            'mobile_padding_v'    => array( 4, 36 ),
            'mobile_padding_h'    => array( 4, 40 ),
        );
        foreach ( $ranges as $key => $range ) {
            $value = isset( $input[ $key ] ) ? intval( $input[ $key ] ) : intval( $out[ $key ] );
            $out[ $key ] = max( $range[0], min( $range[1], $value ) );
        }

        $line = isset( $input['line_height'] ) ? floatval( $input['line_height'] ) : floatval( $out['line_height'] );
        $out['line_height'] = max( 1.0, min( 2.5, $line ) );

        $out['shadow']      = ! empty( $input['shadow'] ) ? 1 : 0;
        $out['arrow']       = ! empty( $input['arrow'] ) ? 1 : 0;

        $allowed_underline = array( 'solid', 'dotted', 'dashed' );
        $out['underline_style'] = isset( $input['underline_style'] ) && in_array( $input['underline_style'], $allowed_underline, true ) ? $input['underline_style'] : 'dotted';

        return $out;
    }

    public function add_display_metabox() {
        $types = get_post_types( array( 'public' => true ), 'names' );
        unset( $types['attachment'] );
        foreach ( $types as $type ) {
            add_meta_box(
                'wpoc_tooltip_display',
                'Tooltip Display',
                array( $this, 'display_metabox' ),
                $type,
                'side',
                'default'
            );
        }
    }

    public function display_metabox( $post ) {
        wp_nonce_field( 'wpoc_tooltip_display_save', 'wpoc_tooltip_display_nonce' );
        $value = get_post_meta( $post->ID, self::META_KEY, true );
        if ( ! in_array( $value, array( 'enable', 'disable' ), true ) ) {
            $value = 'default';
        }
        ?>
        <p style="margin-top:0;">Choose whether tooltips should run on this content.</p>
        <?php foreach ( array( 'default' => 'Use Site Default', 'enable' => 'Enable Tooltips', 'disable' => 'Disable Tooltips' ) as $key => $label ) : ?>
            <p><label><input type="radio" name="wpoc_tooltip_display" value="<?php echo esc_attr( $key ); ?>" <?php checked( $value, $key ); ?>> <?php echo esc_html( $label ); ?></label></p>
        <?php endforeach; ?>
        <?php
    }

    public function save_display_metabox( $post_id ) {
        if ( ! isset( $_POST['wpoc_tooltip_display_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wpoc_tooltip_display_nonce'] ) ), 'wpoc_tooltip_display_save' ) ) {
            return;
        }
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }
        $value = isset( $_POST['wpoc_tooltip_display'] ) ? sanitize_key( wp_unslash( $_POST['wpoc_tooltip_display'] ) ) : 'default';
        if ( 'default' === $value ) {
            delete_post_meta( $post_id, self::META_KEY );
        } elseif ( in_array( $value, array( 'enable', 'disable' ), true ) ) {
            update_post_meta( $post_id, self::META_KEY, $value );
        }
    }

    public function admin_assets( $hook ) {
        if ( false === strpos( $hook, 'wpoc-tooltip' ) ) {
            return;
        }
        self::enqueue_admin_tabs();
        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_script( 'wp-color-picker' );
        wp_enqueue_script( 'woc-tooltip-presets', plugins_url( 'assets/js/tooltip-presets.js', __FILE__ ), array( 'wp-color-picker' ), self::VERSION, true );
        wp_add_inline_script( 'wp-color-picker', 'jQuery(function($){$(".wpoc-color").wpColorPicker({change:function(){setTimeout(window.wpocPreviewUpdate||function(){},10)},clear:function(){setTimeout(window.wpocPreviewUpdate||function(){},10)}});});' );
    }

    public function frontend_assets() {
        if ( ! $this->should_parse_current_request() ) {
            return;
        }
        wp_enqueue_style( 'wpoc-tooltips', plugins_url( 'assets/css/tooltips.css', __FILE__ ), array(), self::VERSION );
        wp_enqueue_script( 'wpoc-tooltips', plugins_url( 'assets/js/tooltips.js', __FILE__ ), array(), self::VERSION, true );
        wp_add_inline_style( 'wpoc-tooltips', $this->dynamic_css() );
        wp_localize_script( 'wpoc-tooltips', 'WPOCTooltips', array(
            'position' => $this->settings()['position'],
            'arrow'        => (bool) $this->settings()['arrow'],
            'openBehavior' => $this->settings()['open_behavior'],
        ) );
    }

    private function should_parse_current_request() {
        if ( is_admin() || is_feed() || wp_doing_ajax() ) {
            return false;
        }
        if ( ! is_singular() ) {
            return false;
        }
        $settings = $this->settings();
        if ( empty( $settings['enabled'] ) ) {
            return false;
        }
        $post = get_queried_object();
        if ( ! ( $post instanceof WP_Post ) ) {
            return false;
        }
        $override = get_post_meta( $post->ID, self::META_KEY, true );
        if ( 'disable' === $override ) {
            return false;
        }
        if ( 'enable' === $override ) {
            return true;
        }
        return in_array( $post->post_type, (array) $settings['post_types'], true );
    }

    public function filter_content( $content ) {
        if ( ! $this->should_parse_current_request() || empty( $content ) ) {
            return $content;
        }
        if ( false !== strpos( $content, 'wpoc-tooltip-trigger' ) ) {
            return $content;
        }

        $terms = $this->get_tooltips();
        if ( empty( $terms ) ) {
            return $content;
        }

        return $this->parse_html( $content, $terms );
    }

    private function get_tooltips() {
        if ( null !== $this->terms_cache ) {
            return $this->terms_cache;
        }
        $cache = get_transient( 'wpoc_tooltip_terms_v2' );
        if ( is_array( $cache ) ) {
            $this->terms_cache = $cache;
            return $cache;
        }

        // Do not reuse legacy cached definitions, which may include protected terms.
        delete_transient( 'wpoc_tooltip_terms_v1' );

        $posts = get_posts( array(
            'post_type'      => self::CPT,
            'post_status'    => 'publish',
            'has_password'   => false,
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
            'no_found_rows'  => true,
        ) );
        $items = array();
        foreach ( $posts as $post ) {
            // Keep protected and unpublished definitions out of frontend markup and cache.
            if ( 'publish' !== $post->post_status || '' !== (string) $post->post_password ) {
                continue;
            }
            $term = trim( wp_strip_all_tags( $post->post_title ) );
            if ( '' === $term ) {
                continue;
            }
            $items[] = array(
                'id'      => $post->ID,
                'term'    => $term,
                'content' => wp_kses_post( apply_filters( 'wpoc_tooltip_definition', $post->post_content, $post ) ),
            );
        }

        usort( $items, function( $a, $b ) {
            return strlen( $b['term'] ) <=> strlen( $a['term'] );
        } );

        set_transient( 'wpoc_tooltip_terms_v2', $items, DAY_IN_SECONDS );
        $this->terms_cache = $items;
        return $items;
    }

    public function invalidate_tooltip_cache() {
        delete_transient( 'wpoc_tooltip_terms_v1' );
        delete_transient( 'wpoc_tooltip_terms_v2' );
        $this->terms_cache = null;
    }

    public function maybe_invalidate_deleted_tooltip( $post_id, $post = null ) {
        $post_type = $post instanceof WP_Post ? $post->post_type : get_post_type( $post_id );
        if ( self::CPT === $post_type ) {
            $this->invalidate_tooltip_cache();
        }
    }

    private function parse_html( $html, $terms ) {
        $settings = $this->settings();
        $flags = 'u' . ( empty( $settings['case_sensitive'] ) ? 'i' : '' );

        $alternatives = array();
        $lookup = array();
        foreach ( $terms as $item ) {
            // Normalize stored titles too: WordPress may store ampersands as entities.
            $term = html_entity_decode( $item['term'], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
            if ( '' === $term ) {
                continue;
            }
            $item['term'] = $term;
            // Accept literal, named and numeric ampersands without altering the HTML.
            $variants = array_unique( array( $term, esc_html( $term ) ) );
            foreach ( $variants as $variant ) {
                $chunks = preg_split( '/(&amp;|&#0*38;|&#[xX]0*26;|&AMP;|&(?![a-zA-Z][a-zA-Z0-9]*;|#[0-9]+;|#[xX][0-9a-fA-F]+;))/', $variant );
                $alternatives[] = implode( '&(?:amp;|AMP;|#0*38;|#[xX]0*26;|(?![a-zA-Z][a-zA-Z0-9]*;|#[0-9]+;|#[xX][0-9a-fA-F]+;))', array_map( function( $chunk ) {
                    return preg_quote( $chunk, '/' );
                }, $chunks ) );
            }
            $key = empty( $settings['case_sensitive'] ) ? $this->lower( $term ) : $term;
            $lookup[ $key ] = $item;
        }
        if ( empty( $alternatives ) ) {
            return $html;
        }
        $pattern = '/(?<![\p{L}\p{N}_])(' . implode( '|', $alternatives ) . ')(?![\p{L}\p{N}_])/' . $flags;

        $ignored_elements = array_filter( array_map( 'trim', explode( ',', strtolower( $settings['ignored_elements'] ) ) ) );
        $ignored_classes  = array_filter( array_map( 'trim', explode( ',', $settings['ignored_classes'] ) ) );
        $ignored_classes[] = 'no-tooltips';
        $ignored_classes[] = 'wpoc-tooltip-excluded';

        $parts = preg_split( '/(<[^>]+>)/u', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
        $stack = array();
        $seen = array();
        $output = '';

        foreach ( $parts as $part ) {
            if ( '' === $part ) {
                continue;
            }
            if ( '<' === substr( $part, 0, 1 ) ) {
                $output .= $part;
                $this->update_stack( $stack, $part, $ignored_elements, $ignored_classes, ! empty( $settings['ignore_headings'] ) );
                continue;
            }

            if ( $this->stack_is_blocked( $stack ) ) {
                $output .= $part;
                continue;
            }

            $output .= preg_replace_callback( $pattern, function( $matches ) use ( &$seen, $lookup, $settings ) {
                $matched = $matches[1];
                $normalized = html_entity_decode( $matched, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
                $key = empty( $settings['case_sensitive'] ) ? $this->lower( $normalized ) : $normalized;
                if ( ! isset( $lookup[ $key ] ) ) {
                    return $matched;
                }
                $item = $lookup[ $key ];
                if ( ! empty( $settings['first_occurrence_only'] ) && isset( $seen[ $item['id'] ] ) ) {
                    return $matched;
                }
                $seen[ $item['id'] ] = true;
                return $this->trigger_markup( $normalized, $item );
            }, $part );
        }

        return $output;
    }

    private function update_stack( &$stack, $tag_html, $ignored_elements, $ignored_classes, $ignore_headings ) {
        if ( preg_match( '/^<\s*\/\s*([a-z0-9:-]+)/i', $tag_html, $m ) ) {
            $tag = strtolower( $m[1] );
            for ( $i = count( $stack ) - 1; $i >= 0; $i-- ) {
                $node = array_pop( $stack );
                if ( $node['tag'] === $tag ) {
                    break;
                }
            }
            return;
        }

        if ( ! preg_match( '/^<\s*([a-z0-9:-]+)/i', $tag_html, $m ) ) {
            return;
        }
        $tag = strtolower( $m[1] );
        if ( preg_match( '/\/\s*>$/', $tag_html ) || in_array( $tag, array( 'br','hr','img','input','meta','link','source','track','wbr' ), true ) ) {
            return;
        }

        $classes = array();
        if ( preg_match( '/\sclass\s*=\s*(["\'])(.*?)\1/is', $tag_html, $cm ) ) {
            $classes = preg_split( '/\s+/', trim( $cm[2] ) );
        }
        $force = in_array( 'wpoc-tooltips', $classes, true );
        $blocked = in_array( $tag, $ignored_elements, true );
        if ( ! $blocked && $ignore_headings && preg_match( '/^h[1-6]$/', $tag ) ) {
            $blocked = true;
        }
        foreach ( $classes as $class ) {
            if ( in_array( $class, $ignored_classes, true ) ) {
                $blocked = true;
                break;
            }
        }

        $stack[] = array(
            'tag'     => $tag,
            'blocked' => $blocked,
            'force'   => $force,
        );
    }

    private function stack_is_blocked( $stack ) {
        $force_index = -1;
        foreach ( $stack as $i => $node ) {
            if ( ! empty( $node['force'] ) ) {
                $force_index = $i;
            }
        }
        foreach ( $stack as $i => $node ) {
            if ( ! empty( $node['blocked'] ) && $i > $force_index ) {
                return true;
            }
            if ( ! empty( $node['blocked'] ) && -1 === $force_index ) {
                return true;
            }
        }
        return false;
    }

    private function trigger_markup( $matched, $item ) {
        $content = wp_kses_post( wpautop( $item['content'] ) );
        $encoded = esc_attr( $content );
        $title = esc_attr( $item['term'] );
        $label = esc_attr( sprintf( 'More information about %s', $item['term'] ) );
        $term = esc_html( $matched );

        return '<span class="wpoc-tooltip-trigger" tabindex="0" role="button" aria-label="' . $label . '" aria-expanded="false" data-tooltip-title="' . $title . '" data-tooltip="' . $encoded . '">' . $term . '</span>';
    }

    private function lower( $value ) {
        return function_exists( 'mb_strtolower' ) ? mb_strtolower( $value, 'UTF-8' ) : strtolower( $value );
    }

    private function dynamic_css() {
        $s = $this->settings();
        $shadow = ! empty( $s['shadow'] ) ? '0 8px 28px rgba(0,0,0,.22)' : 'none';
        return ':root{' .
            '--wpoc-tt-bg:' . esc_attr( $s['tooltip_bg'] ) . ';' .
            '--wpoc-tt-text:' . esc_attr( $s['tooltip_text'] ) . ';' .
            '--wpoc-tt-title:' . esc_attr( $s['tooltip_title'] ) . ';' .
            '--wpoc-tt-title-size:' . intval( $s['title_font_size'] ) . 'px;' .
            '--wpoc-tt-title-weight:' . intval( $s['title_font_weight'] ) . ';' .
            '--wpoc-tt-title-space:' . intval( $s['title_spacing'] ) . 'px;' .
            '--wpoc-tt-border:' . esc_attr( $s['border_color'] ) . ';' .
            '--wpoc-tt-border-width:' . intval( $s['border_width'] ) . 'px;' .
            '--wpoc-tt-radius:' . intval( $s['border_radius'] ) . 'px;' .
            '--wpoc-tt-pad-v:' . intval( $s['padding_v'] ) . 'px;' .
            '--wpoc-tt-pad-h:' . intval( $s['padding_h'] ) . 'px;' .
            '--wpoc-tt-max:' . intval( $s['max_width'] ) . 'px;' .
            '--wpoc-tt-font:' . intval( $s['font_size'] ) . 'px;' .
            '--wpoc-tt-line:' . floatval( $s['line_height'] ) . ';' .
            '--wpoc-tt-shadow:' . $shadow . ';' .
            '--wpoc-tt-arrow:' . intval( $s['arrow_size'] ) . 'px;' .
            '--wpoc-term-color:' . esc_attr( $s['term_color'] ) . ';' .
            '--wpoc-term-hover:' . esc_attr( $s['term_hover'] ) . ';' .
            '--wpoc-ul-style:' . esc_attr( $s['underline_style'] ) . ';' .
            '--wpoc-ul-thickness:' . intval( $s['underline_thickness'] ) . 'px;' .
            '--wpoc-ul-color:' . esc_attr( $s['underline_color'] ) . ';' .
            '--wpoc-mobile-max:' . intval( $s['mobile_max_width'] ) . 'px;' .
            '--wpoc-mobile-font:' . intval( $s['mobile_font_size'] ) . 'px;' .
            '--wpoc-mobile-pad-v:' . intval( $s['mobile_padding_v'] ) . 'px;' .
            '--wpoc-mobile-pad-h:' . intval( $s['mobile_padding_h'] ) . 'px;' .
            '}';
    }

    public static function enqueue_admin_tabs() {
        wp_enqueue_style( 'woc-admin-tabs', plugins_url( 'assets/css/admin-tabs.css', __FILE__ ), array(), self::VERSION );
        wp_enqueue_script( 'woc-admin-tabs', plugins_url( 'assets/js/admin-tabs.js', __FILE__ ), array(), self::VERSION, true );
    }

    public static function workspace_header( $title, $description, $form_id = '' ) {
        echo '<div class="woc-workspace-header"><span class="woc-workspace-brand" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path stroke-linecap="round" d="M12 11v5M12 8h.01"/></svg></span><div class="woc-workspace-heading"><h1>' . esc_html( $title ) . '</h1><p>' . esc_html( $description ) . '</p></div><span class="woc-workspace-version">v' . esc_html( self::VERSION ) . '</span>';
        if ( $form_id ) echo '<div class="woc-workspace-actions"><button type="submit" class="button button-primary" form="' . esc_attr( $form_id ) . '">' . esc_html__( 'Save Changes', 'woc-tooltips' ) . '</button></div>';
        echo '</div>';
    }

    public static function admin_tabs( $screen, $tabs ) {
        echo '<div class="woc-tab-list" data-woc-tab-list aria-label="' . esc_attr__( 'Settings sections', 'woc-tooltips' ) . '">';
        foreach ( $tabs as $key => $label ) {
            echo '<button type="button" class="nav-tab" id="' . esc_attr( $screen . '-tab-' . $key ) . '" data-woc-tab="' . esc_attr( $key ) . '" aria-controls="' . esc_attr( $screen . '-panel-' . $key ) . '">' . esc_html( $label ) . '</button>';
        }
        echo '</div>';
    }

    public function settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) return;
        $s = $this->settings();
        $types = get_post_types( array( 'public' => true ), 'objects' );
        unset( $types['attachment'] );
        ?>
        <div class="wrap woc-tab-screen" data-woc-screen="woc-settings">
            <?php self::workspace_header( 'Tooltip Settings', 'Control where WPOneCare Tooltips are allowed to run and how matching behaves.', 'woc-tooltip-settings-form' ); ?>
            <?php self::admin_tabs( 'woc-settings', array( 'general' => __( 'General', 'woc-tooltips' ), 'content' => __( 'Content Types', 'woc-tooltips' ), 'matching' => __( 'Matching', 'woc-tooltips' ), 'exclusions' => __( 'Exclusions', 'woc-tooltips' ) ) ); ?>
            <form id="woc-tooltip-settings-form" method="post" action="options.php">
                <?php settings_fields( 'wpoc_tooltips_group' ); ?>
                <input type="hidden" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[_context]" value="settings">
                <section class="woc-tab-panel" id="woc-settings-panel-general" data-woc-panel="general"><h2>General</h2><table class="form-table" role="presentation">
                    <tr><th scope="row">Front-End Tooltips</th><td><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[enabled]" value="1" <?php checked( $s['enabled'], 1 ); ?>> Enable tooltip parsing on the front end</label><p class="description">Leave this off while first installing/testing the plugin.</p></td></tr>
                    <tr><th scope="row">Tooltip Open Behavior</th><td>
                        <label style="display:block;margin:0 0 6px;"><input type="radio" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[open_behavior]" value="hover" <?php checked( $s['open_behavior'], 'hover' ); ?>> <strong>Open on Hover</strong> — hovering or keyboard focus opens the tooltip on desktop; tap opens it on touch devices.</label>
                        <label style="display:block;"><input type="radio" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[open_behavior]" value="click" <?php checked( $s['open_behavior'], 'click' ); ?>> <strong>Open on Click</strong> — click or tap the underlined term to open it. Click/tap again, click elsewhere, or press Escape to close.</label>
                        <p class="description">This is a universal setting and applies to every tooltip on the site.</p>
                    </td></tr>
                    </table></section><section class="woc-tab-panel" id="woc-settings-panel-content" data-woc-panel="content"><h2>Content Types</h2><table class="form-table" role="presentation"><tr><th scope="row">Content Types</th><td>
                        <?php foreach ( $types as $type ) : if ( self::CPT === $type->name ) continue; ?>
                            <label style="display:block;margin:0 0 6px;"><input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[post_types][]" value="<?php echo esc_attr( $type->name ); ?>" <?php checked( in_array( $type->name, (array) $s['post_types'], true ) ); ?>> <?php echo esc_html( $type->labels->name ); ?> <code><?php echo esc_html( $type->name ); ?></code></label>
                        <?php endforeach; ?>
                        <p class="description">Unchecked content types are universally disabled by default. Individual posts/pages can still use the Enable Tooltips override.</p>
                    </td></tr>
                    </table></section><section class="woc-tab-panel" id="woc-settings-panel-matching" data-woc-panel="matching"><h2>Matching</h2><table class="form-table" role="presentation"><tr><th scope="row">Matching</th><td>
                        <label style="display:block;margin-bottom:6px;"><input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[first_occurrence_only]" value="1" <?php checked( $s['first_occurrence_only'], 1 ); ?>> Show only the first occurrence of each tooltip term per page</label>
                        <label><input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[case_sensitive]" value="1" <?php checked( $s['case_sensitive'], 1 ); ?>> Case-sensitive matching</label>
                        <p class="description">Matching always uses complete terms rather than partial words.</p>
                    </td></tr>
                    </table></section><section class="woc-tab-panel" id="woc-settings-panel-exclusions" data-woc-panel="exclusions"><h2>Exclusions</h2><table class="form-table" role="presentation"><tr><th scope="row">Headings</th><td><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[ignore_headings]" value="1" <?php checked( $s['ignore_headings'], 1 ); ?>> Ignore H1–H6 headings</label><p class="description">Enabled by default. Add the CSS class <code>wpoc-tooltips</code> to a parent container to explicitly allow tooltips there, including headings.</p></td></tr>
                    <tr><th scope="row">Ignored HTML Elements</th><td><input type="text" class="regular-text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[ignored_elements]" value="<?php echo esc_attr( $s['ignored_elements'] ); ?>"><p class="description">Comma-separated tag names. Links, buttons, forms, scripts, code, and similar elements are excluded by default.</p></td></tr>
                    <tr><th scope="row">Ignored CSS Classes</th><td><input type="text" class="regular-text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[ignored_classes]" value="<?php echo esc_attr( $s['ignored_classes'] ); ?>"><p class="description">Comma-separated class names. <code>no-tooltips</code> and <code>wpoc-tooltip-excluded</code> are always excluded.</p></td></tr>
                    <tr><th scope="row">Content Exclusions</th><td><p>Use <code>[woc_tooltip_exclude]...[/woc_tooltip_exclude]</code> to prevent automatic tooltip matching within specific content.</p><p>Existing <code>[glossary_exclude]...[/glossary_exclude]</code> shortcodes are also supported for compatibility with websites migrating from CM Tooltip Glossary.</p><p>Add <code>no-tooltips</code> to any Elementor/container element to exclude that entire area.</p></td></tr>
                </table></section>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    public function appearance_page() {
        if ( ! current_user_can( 'manage_options' ) ) return;
        $s = $this->settings();
        $name = self::OPTION_KEY;
        ?>
        <div class="wrap wpoc-appearance-wrap woc-tab-screen" data-woc-screen="woc-appearance">
            <?php self::workspace_header( 'Tooltip Appearance', 'One universal design controls every tooltip across the site.', 'wpoc-appearance-form' ); ?>
            <?php self::admin_tabs( 'woc-appearance', array( 'presets' => __( 'Design Presets', 'woc-tooltips' ), 'trigger' => __( 'Trigger', 'woc-tooltips' ), 'box' => __( 'Tooltip Box', 'woc-tooltips' ), 'type' => __( 'Typography', 'woc-tooltips' ), 'position' => __( 'Position & Arrow', 'woc-tooltips' ), 'mobile' => __( 'Mobile', 'woc-tooltips' ) ) ); ?>
            <form method="post" action="options.php" id="wpoc-appearance-form">
                <?php settings_fields( 'wpoc_tooltips_group' ); ?>
                <input type="hidden" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[_context]" value="appearance">
                <?php foreach ( array( 'enabled','post_types','first_occurrence_only','case_sensitive','open_behavior','ignore_headings','ignored_elements','ignored_classes' ) as $preserve ) : ?>
                    <?php $this->hidden_setting_fields( $name, $preserve, $s[ $preserve ] ); ?>
                <?php endforeach; ?>
                <div class="woc-settings-grid">
                    <div>
                        <section class="woc-tab-panel" id="woc-appearance-panel-presets" data-woc-panel="presets"><h2>Design Presets</h2>
                        <p><label for="wpoc-design-preset">Choose a design</label> <input type="hidden" id="wpoc-design-preset-saved" name="wpoc_tooltips_settings[design_preset]" value="<?php echo esc_attr( $s['design_preset'] ); ?>"><select id="wpoc-design-preset"><option value="" <?php selected( $s['design_preset'], '' ); ?>>Custom / No saved preset</option><option value="default" <?php selected( $s['design_preset'], 'default' ); ?>>Original Default</option><option value="light" <?php selected( $s['design_preset'], 'light' ); ?>>Modern Light</option><option value="dark" <?php selected( $s['design_preset'], 'dark' ); ?>>Modern Dark</option><option value="electric" <?php selected( $s['design_preset'], 'electric' ); ?>>Electric</option><option value="minimal" <?php selected( $s['design_preset'], 'minimal' ); ?>>Minimal</option><option value="corporate" <?php selected( $s['design_preset'], 'corporate' ); ?>>Corporate</option><option value="soft" <?php selected( $s['design_preset'], 'soft' ); ?>>Soft Rounded</option></select> <button type="button" class="button" id="wpoc-apply-preset">Apply / Reset Preset</button></p>
                        <p class="description">Preview and customize the preset, then save changes. Applying a preset replaces appearance fields only. The selector remembers the last applied preset after saving, including when you customize it.</p>
                        </section><section class="woc-tab-panel" id="woc-appearance-panel-trigger" data-woc-panel="trigger"><h2>Trigger</h2>
                        <table class="form-table" role="presentation">
                            <tr><th>Underline Style</th><td><select class="wpoc-preview-field" name="<?php echo esc_attr( $name ); ?>[underline_style]"><option value="dotted" <?php selected( $s['underline_style'], 'dotted' ); ?>>Dotted</option><option value="solid" <?php selected( $s['underline_style'], 'solid' ); ?>>Solid</option><option value="dashed" <?php selected( $s['underline_style'], 'dashed' ); ?>>Dashed</option></select></td></tr>
                            <?php $this->number_row( 'Underline Thickness', 'underline_thickness', $s, $name, 1, 4, 'px' ); ?>
                            <tr><th>Underline Color</th><td><input class="regular-text wpoc-preview-field" type="text" name="<?php echo esc_attr( $name ); ?>[underline_color]" value="<?php echo esc_attr( $s['underline_color'] ); ?>"></td></tr>
                            <tr><th>Term Color</th><td><input class="regular-text wpoc-preview-field" type="text" name="<?php echo esc_attr( $name ); ?>[term_color]" value="<?php echo esc_attr( $s['term_color'] ); ?>"></td></tr>
                            <tr><th>Term Hover Color</th><td><input class="regular-text wpoc-preview-field" type="text" name="<?php echo esc_attr( $name ); ?>[term_hover]" value="<?php echo esc_attr( $s['term_hover'] ); ?>"></td></tr>
                        </table>

                        </section><section class="woc-tab-panel" id="woc-appearance-panel-box" data-woc-panel="box"><h2>Tooltip Box</h2>
                        <table class="form-table" role="presentation">
                            <?php $this->color_row( 'Background', 'tooltip_bg', $s, $name ); ?>
                            <?php $this->color_row( 'Text Color', 'tooltip_text', $s, $name ); ?>
                            <?php $this->color_row( 'Title Color', 'tooltip_title', $s, $name ); ?>
                            <?php $this->color_row( 'Border Color', 'border_color', $s, $name ); ?>
                            <?php $this->number_row( 'Border Width', 'border_width', $s, $name, 0, 6, 'px' ); ?>
                            <?php $this->number_row( 'Border Radius', 'border_radius', $s, $name, 0, 40, 'px' ); ?>
                            <?php $this->number_row( 'Vertical Padding', 'padding_v', $s, $name, 4, 40, 'px' ); ?>
                            <?php $this->number_row( 'Horizontal Padding', 'padding_h', $s, $name, 4, 50, 'px' ); ?>
                            <?php $this->number_row( 'Maximum Width', 'max_width', $s, $name, 160, 600, 'px' ); ?>
                            <tr><th>Box Shadow</th><td><label><input class="wpoc-preview-field" type="checkbox" name="<?php echo esc_attr( $name ); ?>[shadow]" value="1" <?php checked( $s['shadow'], 1 ); ?>> Enable shadow</label></td></tr>
                        </table>

                        </section><section class="woc-tab-panel" id="woc-appearance-panel-type" data-woc-panel="type"><h2>Typography</h2><table class="form-table" role="presentation">                            <?php $this->number_row( 'Title Font Size', 'title_font_size', $s, $name, 10, 28, 'px' ); ?>
                            <?php $this->number_row( 'Title Font Weight', 'title_font_weight', $s, $name, 400, 800, '' ); ?>
                            <?php $this->number_row( 'Title Bottom Spacing', 'title_spacing', $s, $name, 0, 20, 'px' ); ?>
                            <?php $this->number_row( 'Font Size', 'font_size', $s, $name, 10, 24, 'px' ); ?>
                            <tr><th>Line Height</th><td><input class="small-text wpoc-preview-field" type="number" step="0.1" min="1" max="2.5" name="<?php echo esc_attr( $name ); ?>[line_height]" value="<?php echo esc_attr( $s['line_height'] ); ?>"></td></tr>
</table></section><section class="woc-tab-panel" id="woc-appearance-panel-position" data-woc-panel="position"><h2>Position &amp; Arrow</h2><table class="form-table" role="presentation">            
                            <tr><th>Arrow</th><td><label><input class="wpoc-preview-field" type="checkbox" name="<?php echo esc_attr( $name ); ?>[arrow]" value="1" <?php checked( $s['arrow'], 1 ); ?>> Show tooltip arrow</label></td></tr>
                            <?php $this->number_row( 'Arrow Size', 'arrow_size', $s, $name, 0, 16, 'px' ); ?>
                            <tr><th>Preferred Position</th><td><select class="wpoc-preview-field" name="<?php echo esc_attr( $name ); ?>[position]"><option value="top" <?php selected( $s['position'], 'top' ); ?>>Top</option><option value="bottom" <?php selected( $s['position'], 'bottom' ); ?>>Bottom</option><option value="right" <?php selected( $s['position'], 'right' ); ?>>Right</option><option value="auto" <?php selected( $s['position'], 'auto' ); ?>>Auto</option></select></td></tr>
</table></section><section class="woc-tab-panel" id="woc-appearance-panel-mobile" data-woc-panel="mobile"><h2>Mobile</h2>
                        <table class="form-table" role="presentation">
                            <?php $this->number_row( 'Maximum Width', 'mobile_max_width', $s, $name, 160, 520, 'px' ); ?>
                            <?php $this->number_row( 'Font Size', 'mobile_font_size', $s, $name, 10, 22, 'px' ); ?>
                            <?php $this->number_row( 'Vertical Padding', 'mobile_padding_v', $s, $name, 4, 36, 'px' ); ?>
                            <?php $this->number_row( 'Horizontal Padding', 'mobile_padding_h', $s, $name, 4, 40, 'px' ); ?>
                        </table></section>
                        <?php submit_button(); ?>
                    </div>
                    <div class="woc-admin-preview">
                        <h2 style="margin-top:0;">Live Preview</h2>
                        <p>Example term: <span id="wpoc-preview-anchor">Accessibility</span></p>
                        <div id="wpoc-preview-box"><strong>Accessibility</strong><p>Making websites usable by people of all abilities.</p></div>
                    </div>
                </div>
            </form>
        </div>
        <?php $this->appearance_preview_script(); ?>
        <?php
    }

    private function hidden_setting_fields( $name, $key, $value ) {
        if ( is_array( $value ) ) {
            foreach ( $value as $v ) {
                echo '<input type="hidden" name="' . esc_attr( $name ) . '[' . esc_attr( $key ) . '][]" value="' . esc_attr( $v ) . '">';
            }
        } else {
            echo '<input type="hidden" name="' . esc_attr( $name ) . '[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '">';
        }
    }

    private function color_row( $label, $key, $s, $name ) {
        echo '<tr><th>' . esc_html( $label ) . '</th><td><input type="text" class="wpoc-color wpoc-preview-field" name="' . esc_attr( $name ) . '[' . esc_attr( $key ) . ']" value="' . esc_attr( $s[ $key ] ) . '"></td></tr>';
    }

    private function number_row( $label, $key, $s, $name, $min, $max, $suffix ) {
        echo '<tr><th>' . esc_html( $label ) . '</th><td><input type="number" class="small-text wpoc-preview-field" min="' . esc_attr( $min ) . '" max="' . esc_attr( $max ) . '" name="' . esc_attr( $name ) . '[' . esc_attr( $key ) . ']" value="' . esc_attr( $s[ $key ] ) . '"> ' . esc_html( $suffix ) . '</td></tr>';
    }

    private function appearance_preview_script() {
        ?>
        <style>
            #wpoc-preview-anchor{cursor:help;text-decoration-line:underline;text-underline-offset:2px}
            #wpoc-preview-box{margin-top:18px;position:relative}
            #wpoc-preview-box p{margin:0}
        </style>
        <script>
        (function(){
            function field(key){return document.querySelector('[name="<?php echo esc_js( self::OPTION_KEY ); ?>['+key+']"]');}
            function checked(key){var el=field(key);return el&&el.checked;}
            function val(key,fallback){var el=field(key);return el?el.value:fallback;}
            function px(key,fallback){return val(key,fallback)+'px';}
            window.wpocPreviewUpdate=function(){
                var box=document.getElementById('wpoc-preview-box'), anchor=document.getElementById('wpoc-preview-anchor');
                if(!box||!anchor)return;
                box.style.background=val('tooltip_bg','#1E1924'); box.style.color=val('tooltip_text','#fff'); box.style.borderColor=val('border_color','#4A4054'); box.style.borderStyle='solid'; box.style.borderWidth=px('border_width',1); box.style.borderRadius=px('border_radius',8); box.style.padding=px('padding_v',12)+' '+px('padding_h',14); box.style.maxWidth=px('max_width',320); box.style.fontSize=px('font_size',14); box.style.lineHeight=val('line_height',1.5); box.style.boxShadow=checked('shadow')?'0 8px 28px rgba(0,0,0,.22)':'none';
                var title=box.querySelector('strong'); title.style.color=val('tooltip_title','#fff'); title.style.fontSize=px('title_font_size',14); title.style.fontWeight=val('title_font_weight',700); title.style.display='block'; title.style.marginBottom=px('title_spacing',6);
                anchor.style.textDecorationStyle=val('underline_style','dotted'); anchor.style.textDecorationThickness=px('underline_thickness',1); anchor.style.textDecorationColor=val('underline_color','currentColor'); anchor.style.color=val('term_color','inherit');
            };
            document.addEventListener('input',function(e){if(e.target.classList.contains('wpoc-preview-field'))window.wpocPreviewUpdate();});
            document.addEventListener('change',function(e){if(e.target.classList.contains('wpoc-preview-field'))window.wpocPreviewUpdate();});
            window.wpocPreviewUpdate();
        })();
        </script>
        <?php
    }

}

WPOneCare_Tooltips::instance();
require_once __DIR__ . '/glossary.php';

require_once __DIR__ . '/import-export.php';

if ( is_admin() ) { require_once __DIR__ . '/admin-workspace.php'; }
