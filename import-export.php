<?php
/** CSV library transfer for WOC Tooltips. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class WOC_Tooltips_Transfer {
    const CPT = 'wpoc_tooltip';
    const LIMIT = 1000;
    private static $page_hook = '';
    public static function assets( $hook ) {
        if ( $hook !== self::$page_hook ) { return; }
        wp_enqueue_style( 'woc-tooltip-transfer-ui', plugins_url( 'assets/css/transfer.css', __FILE__ ), array(), WPOneCare_Tooltips::VERSION );
        wp_enqueue_script( 'woc-tooltip-transfer', plugins_url( 'assets/js/transfer-admin.js', __FILE__ ), array(), '0.2.6', true );
    }
    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
        add_action( 'admin_post_woc_tooltips_import', array( __CLASS__, 'import' ) );
        add_action( 'admin_post_woc_tooltips_export', array( __CLASS__, 'export' ) );
        add_action( 'admin_post_woc_tooltips_template', array( __CLASS__, 'template' ) );
    }
    public static function menu() {
        $hook = add_submenu_page( 'edit.php?post_type=' . self::CPT, 'Import / Export Tooltips', 'Import / Export', 'manage_options', 'woc-tooltip-transfer', array( __CLASS__, 'page' ) );
        self::$page_hook = $hook;
    }
    private static function authorize( $action ) {
        if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_posts' ) ) { wp_die( 'Access denied.' ); }
        check_admin_referer( $action );
    }
    public static function page() {
        if ( ! current_user_can( 'manage_options' ) ) { return; }
        $user_id = get_current_user_id();
        $result = get_user_meta( $user_id, '_woc_tip_import_result', true );
        if ( is_array( $result ) ) { delete_user_meta( $user_id, '_woc_tip_import_result', $result ); }
        ?>
        <div class="wrap woc-tip-transfer"><div class="woc-tip-transfer-head"><span class="woc-tip-transfer-brand"><?php WOC_Tooltips_Workspace::icon( 'transfer' ); ?></span><div><h1>Import / Export Tooltips</h1><p>Transfer your tooltip definition library using CSV files.</p></div></div>
        <?php if ( is_array( $result ) ) : ?>
        <?php
        $fatal = ! empty( $result['messages'] );
        $partial = ! empty( $result['failed'] );
        $notice = $fatal ? 'notice-error' : ( $partial ? 'notice-warning' : 'notice-success' );
        $heading = $fatal ? __( 'Import could not be completed.', 'woc-tooltips' ) : ( $partial ? __( 'Import completed with some failed records.', 'woc-tooltips' ) : __( 'Import completed successfully.', 'woc-tooltips' ) );
        ?>
        <div class="notice <?php echo esc_attr( $notice ); ?> is-dismissible" role="status">
            <p><strong><?php echo esc_html( $heading ); ?></strong></p>
            <ul>
                <li><?php echo esc_html( sprintf( 'Terms imported: %d', $result['added'] ) ); ?></li>
                <li><?php echo esc_html( sprintf( 'Terms updated: %d', $result['updated'] ) ); ?></li>
                <li><?php echo esc_html( sprintf( 'Duplicates skipped: %d', $result['skipped'] ) ); ?></li>
                <li><?php echo esc_html( sprintf( 'Invalid or failed records: %d', $result['failed'] ) ); ?></li>
            </ul>
            <?php foreach ( $result['messages'] as $message ) : ?><p><?php echo esc_html( $message ); ?></p><?php endforeach; ?>
            <?php if ( ! $fatal && ( $result['added'] || $result['updated'] ) ) : ?><p><?php esc_html_e( 'Imported or updated terms are available in your tooltip library. Published terms appear in the glossary when included.', 'woc-tooltips' ); ?></p><?php endif; ?>
            <?php if ( $partial ) : ?><p><?php esc_html_e( 'Check that each CSV row contains a valid term, definition and optional glossary visibility value (0 or 1).', 'woc-tooltips' ); ?></p><?php endif; ?>
        </div>
        <?php endif; ?>
        <div class="woc-tip-transfer-grid"><section class="woc-tip-transfer-panel"><header><span class="woc-tip-transfer-icon"><?php WOC_Tooltips_Workspace::icon( 'file' ); ?></span><div><h2>Import CSV</h2><p>Import or update tooltip definitions.</p></div></header><div class="woc-tip-transfer-body"><p>Required columns: <code>term</code> and <code>definition</code>. Optional column: <code>include_in_glossary</code> (1 or 0). UTF-8 CSV, maximum 2 MB and 1,000 data rows. Definitions may contain safe HTML. New records are published immediately and may appear as contextual tooltips wherever enabled.</p>
        <p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=woc_tooltips_template' ), 'woc_tooltips_template' ) ); ?>">Download CSV Template</a></p>
        <form id="woc-tip-import-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" enctype="multipart/form-data" data-importing="<?php echo esc_attr__( 'Importing…', 'woc-tooltips' ); ?>">
        <input type="hidden" name="action" value="woc_tooltips_import">
        <?php wp_nonce_field( 'woc_tooltips_import' ); ?>
        <div class="woc-tip-transfer-upload"><label for="woc-tip-csv">CSV file</label> <input id="woc-tip-csv" type="file" name="woc_tip_csv" accept=".csv,text/csv" required></div>
        <p class="woc-tip-transfer-field"><label for="woc-tip-duplicate">Existing terms</label> <select id="woc-tip-duplicate" name="duplicates"><option value="skip">Skip existing terms (recommended)</option><option value="update">Update matching terms</option></select></p>
        <?php submit_button( 'Import Tooltips', 'primary', 'submit', true ); ?><p id="woc-tip-import-status" role="status" aria-live="polite"></p></form>
        </div></section><section class="woc-tip-transfer-panel teal"><header><span class="woc-tip-transfer-icon"><?php WOC_Tooltips_Workspace::icon( 'transfer' ); ?></span><div><h2>Export CSV</h2><p>Download your existing definitions.</p></div></header><div class="woc-tip-transfer-body"><p>Download published tooltip terms, definitions and glossary visibility. Global appearance settings are not included.</p>
        <p><a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=woc_tooltips_export' ), 'woc_tooltips_export' ) ); ?>">Export Published Tooltips</a></p></div></section></div></div>
        <?php
    }
    private static function normalize( $s ) { $s = trim( $s ); return function_exists( 'mb_strtolower' ) ? mb_strtolower( $s, 'UTF-8' ) : strtolower( $s ); }
    private static function finish( $result ) {
        update_user_meta( get_current_user_id(), '_woc_tip_import_result', $result );
        wp_safe_redirect( admin_url( 'edit.php?post_type=' . self::CPT . '&page=woc-tooltip-transfer' ) ); exit;
    }
    private static function unprotect( $value ) { return preg_match( "/^'[=+@\-\t\r\n]/", $value ) ? substr( $value, 1 ) : $value; }
    private static function protect( $value ) { return preg_match( '/^[\s]*[=+@\-]|^[\t\r\n]/', $value ) ? "'" . $value : $value; }
    public static function import() {
        if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'edit_posts' ) ) { wp_die( esc_html__( 'Access denied.', 'woc-tooltips' ) ); }
        check_admin_referer( 'woc_tooltips_import' );
        if ( ! current_user_can( 'publish_posts' ) ) { wp_die( 'Publishing permission required.' ); }
        $r = array( 'added'=>0, 'updated'=>0, 'skipped'=>0, 'failed'=>0, 'messages'=>array() );
        // Read only a verified PHP upload; never move it into public storage.
        // phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- temporary upload path verified by is_uploaded_file; CSV contents sanitized per field.
        $f = isset( $_FILES['woc_tip_csv'] ) && is_array( $_FILES['woc_tip_csv'] ) ? $_FILES['woc_tip_csv'] : array();
        $path = isset( $f['tmp_name'] ) && is_string( $f['tmp_name'] ) ? $f['tmp_name'] : '';
        $name = isset( $f['name'] ) && is_string( $f['name'] ) ? sanitize_file_name( $f['name'] ) : '';
        // phpcs:enable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        if ( ! $path || ! is_uploaded_file( $path ) || UPLOAD_ERR_OK !== (int) ( $f['error'] ?? -1 ) || strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) !== 'csv' || filesize( $path ) > 2 * 1024 * 1024 ) { $r['messages'][] = 'Choose a valid CSV file no larger than 2 MB.'; self::finish( $r ); }
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- streaming verified temporary CSV upload.
        $fp = fopen( $path, 'rb' );
        if ( ! $fp ) { $r['messages'][] = 'Unable to read CSV.'; self::finish( $r ); }
        $header = fgetcsv( $fp, 0, ',', '"', '' );
        $header = is_array( $header ) ? array_map( static function( $v ) { return strtolower( trim( preg_replace( '/^\xEF\xBB\xBF/', '', (string) $v ) ) ); }, $header ) : array();
        $ti = array_search( 'term', $header, true ); $di = array_search( 'definition', $header, true ); $gi = array_search( 'include_in_glossary', $header, true );
        $rows = array();
        if ( false !== $ti && false !== $di && count( array_unique( $header ) ) === count( $header ) ) {
            while ( false !== ( $row = fgetcsv( $fp, 0, ',', '"', '' ) ) ) { if ( array( null ) === $row ) { continue; } $rows[] = $row; if ( count( $rows ) > self::LIMIT ) { break; } }
        }
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
        fclose( $fp );
        if ( false === $ti || false === $di || count( array_unique( $header ) ) !== count( $header ) || count( $rows ) > self::LIMIT ) { $r['messages'][] = 'Invalid CSV headers or too many rows. No records were changed.'; self::finish( $r ); }
        if ( empty( $rows ) ) { $r['messages'][] = 'The CSV contains no data rows.'; self::finish( $r ); }
        $existing = array();
        $posts = get_posts( array( 'post_type'=>self::CPT, 'post_status'=>array('publish','draft','pending','private','future','trash'), 'numberposts'=>-1, 'suppress_filters'=>false ) );
        foreach ( $posts as $p ) { $existing[ self::normalize( $p->post_title ) ][] = $p->ID; }
        $update = isset( $_POST['duplicates'] ) && is_string( $_POST['duplicates'] ) && 'update' === sanitize_key( wp_unslash( $_POST['duplicates'] ) );
        $seen = array();
        foreach ( $rows as $i => $row ) {
            if ( count( $row ) !== count( $header ) ) { ++$r['failed']; continue; }
            $term = sanitize_text_field( self::unprotect( (string) $row[$ti] ) );
            $definition = wp_kses_post( self::unprotect( (string) $row[$di] ) );
            $visibility = false === $gi ? '' : trim( (string) $row[$gi] );
            if ( '' === $term || '' === trim( wp_strip_all_tags( $definition ) ) || strlen( $term ) > 500 || ! in_array( $visibility, array('', '0', '1'), true ) ) { ++$r['failed']; continue; }
            $key = self::normalize( $term );
            if ( isset( $seen[$key] ) ) { ++$r['skipped']; continue; }
            $seen[$key] = true;
            $data = array( 'post_type'=>self::CPT, 'post_title'=>$term, 'post_content'=>$definition );
            $is_update = ! empty( $existing[$key] );
            if ( $is_update ) {
                if ( ! $update || 1 !== count( $existing[$key] ) || ! current_user_can( 'edit_post', $existing[$key][0] ) || 'trash' === get_post_status( $existing[$key][0] ) ) { ++$r['skipped']; continue; }
                $data['ID'] = $existing[$key][0];
                $id = wp_update_post( wp_slash( $data ), true );
            } else { $data['post_status'] = 'publish'; $id = wp_insert_post( wp_slash( $data ), true ); }
            if ( is_wp_error( $id ) || ! $id ) { ++$r['failed']; continue; }
            if ( '0' === $visibility ) { update_post_meta( $id, '_woc_glossary_exclude', 1 ); } elseif ( '1' === $visibility ) { delete_post_meta( $id, '_woc_glossary_exclude' ); }
            ++$r[ $is_update ? 'updated' : 'added' ];
        }
        self::finish( $r );
    }
    private static function stream( $filename, $rows ) {
        nocache_headers(); header( 'Content-Type: text/csv; charset=UTF-8' ); header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- CSV response stream.
        $fp = fopen( 'php://output', 'wb' );
        fputcsv( $fp, array('term','definition','include_in_glossary'), ',', '"', '' );
        foreach ( $rows as $row ) { fputcsv( $fp, array_map( array(__CLASS__, 'protect'), $row ), ',', '"', '' ); }
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
        fclose( $fp ); exit;
    }
    public static function template() { self::authorize( 'woc_tooltips_template' ); self::stream( 'woc-tooltips-template.csv', array( array('Example Term','A sample definition.','1') ) ); }
    public static function export() {
        self::authorize( 'woc_tooltips_export' );
        $rows = array();
        foreach ( get_posts( array( 'post_type'=>self::CPT, 'post_status'=>'publish', 'numberposts'=>-1, 'orderby'=>'title', 'order'=>'ASC', 'has_password'=>false, 'suppress_filters'=>false ) ) as $p ) {
            $rows[] = array( $p->post_title, $p->post_content, get_post_meta( $p->ID, '_woc_glossary_exclude', true ) ? '0' : '1' );
        }
        self::stream( 'woc-tooltips-export.csv', $rows );
    }
}
WOC_Tooltips_Transfer::init();
