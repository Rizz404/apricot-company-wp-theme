<?php
/**
 * Apricot Company Theme: functions
 *
 * テーマ初期設定と CSS/JS 読み込み、ページテンプレートの安全網。
 * 固定ページは front-page.php / page-{slug}.php / page.php / index.php
 * のテンプレート階層で表示する。
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * 固定ページの "正規キー"（message/service/works/company/contact/home）を返す。
 *
 * - 投稿スラッグが ASCII (message 等) ならそのまま採用
 * - 日本語タイトルから自動生成された非 ASCII スラッグ用に、タイトルでも判定
 *
 * @return string|null
 */
function apricot_theme_page_key( $page = null ) {
    if ( ! $page ) {
        if ( ! is_page() ) {
            return null;
        }
        $page = get_queried_object();
    }
    if ( ! $page || empty( $page->post_type ) || $page->post_type !== 'page' ) {
        return null;
    }

    $slug  = isset( $page->post_name )  ? $page->post_name  : '';
    $title = isset( $page->post_title ) ? $page->post_title : '';

    // 静的サイト時代の URL/CSS と揃えるためのキー（主要ページ + service 子ページ7枚）
    $known_slugs = array(
        // 主要ページ
        'home', 'message', 'service', 'works', 'company', 'contact', 'news',
        // service 子ページ
        'system-development', 'web-app', 'it-consulting',
        'ai-support', 'global-support', 'package', 'hr-operation',
    );
    if ( in_array( $slug, $known_slugs, true ) ) {
        return $slug;
    }

    // 日本語タイトル → キーへのマッピング（管理画面で和文タイトルしか付けていない場合の救済）
    $title_map = array(
        // 主要ページ
        'ホーム'                     => 'home',
        'トップ'                     => 'home',
        '代表者挨拶'                 => 'message',
        '事業内容'                   => 'service',
        '開発実績'                   => 'works',
        '会社案内'                   => 'company',
        'お知らせ'                   => 'news',
        'お問い合わせ'               => 'contact',
        // service 子ページ
        'システム受託開発'           => 'system-development',
        'Web・アプリ制作'            => 'web-app',
        'ITコンサルティング'         => 'it-consulting',
        'AI導入支援'                 => 'ai-support',
        'グローバル支援'             => 'global-support',
        '海外進出・オフショア開発支援' => 'global-support',
        'パッケージ・サービス提供'   => 'package',
        '人材・運用支援'             => 'hr-operation',
    );
    if ( isset( $title_map[ $title ] ) ) {
        return $title_map[ $title ];
    }

    return null;
}

/**
 * テーマセットアップ
 */
function apricot_theme_setup() {
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'html5', array(
        'search-form', 'comment-form', 'comment-list',
        'gallery', 'caption', 'style', 'script',
    ) );

    register_nav_menus( array(
        'primary' => 'グローバルナビゲーション',
        'mobile'  => 'モバイルナビゲーション',
        'footer'  => 'フッターサイトマップ',
    ) );
}
add_action( 'after_setup_theme', 'apricot_theme_setup' );

/**
 * CSS / JS の読み込み
 */
function apricot_theme_enqueue_assets() {
    $theme_version = wp_get_theme()->get( 'Version' );

    // Google Fonts (Noto Sans JP)
    wp_enqueue_style(
        'apricot-google-fonts',
        'https://fonts.googleapis.com/css2?family=Noto+Sans+JP:wght@400;500;600;700;800&display=swap',
        array(),
        null
    );

    // 共通スタイル — 静的サイト由来の assets/css/common.css をそのまま流用
    wp_enqueue_style(
        'apricot-common',
        get_template_directory_uri() . '/assets/css/common.css',
        array( 'apricot-google-fonts' ),
        $theme_version
    );

    // WordPress 固有の補正（管理バー・固定ヘッダー・AIチャットの z-index 等）
    wp_enqueue_style(
        'apricot-wp-overrides',
        get_template_directory_uri() . '/assets/css/wp-overrides.css',
        array( 'apricot-common' ),
        $theme_version
    );

    // テーマヘッダー保持用 style.css
    wp_enqueue_style(
        'apricot-theme',
        get_stylesheet_uri(),
        array( 'apricot-wp-overrides' ),
        $theme_version
    );

    // 共通スクリプト — defer で読み込み（ハンバーガー / AI相談チャット）
    wp_enqueue_script(
        'apricot-common',
        get_template_directory_uri() . '/assets/js/common.js',
        array(),
        $theme_version,
        array(
            'strategy'  => 'defer',
            'in_footer' => false,
        )
    );
}
add_action( 'wp_enqueue_scripts', 'apricot_theme_enqueue_assets' );

/**
 * 固定ページに対して、スラッグが日本語等で page-{slug}.php に当たらない場合でも、
 * 正規キー (message/service/...) に対応する page-{key}.php へフォールバックさせる。
 *
 * - スラッグが既に message 等 ASCII なら、WP の通常階層で page-message.php が拾われるため
 *   ここで上書きしても結果は同じ（同じファイルを返す）。
 * - 日本語スラッグや、親子付きスラッグで階層が想定外になった場合、ここで救済する。
 *
 * 注意：実際には page.php 側にも保険ロジック（spelling: スマートデリゲータ）を入れて
 * 二重に守っている。template_include が他プラグインに上書きされても、page.php に処理が
 * 落ちた段階で page-{key}.php を include するため、結果として子テンプレートが必ず通る。
 */
function apricot_theme_template_include( $template ) {
    if ( ! is_page() ) {
        return $template;
    }
    $key = apricot_theme_page_key();
    if ( ! $key || $key === 'home' ) {
        return $template; // home は front-page.php に任せる
    }
    $custom = locate_template( 'page-' . $key . '.php' );
    if ( $custom ) {
        return $custom;
    }
    return $template;
}
// PHP_INT_MAX 相当の高優先度で登録し、他プラグインが先に書き戻すケースを防ぐ
add_filter( 'template_include', 'apricot_theme_template_include', PHP_INT_MAX );

/**
 * デバッグ補助：実際に WordPress が読み込んだトップレベルテンプレートを
 * HTML コメントとして <body> 直後に出力する。ブラウザのソース表示で
 * 「どの page-*.php が使われているか」を一目で確認できる。
 * 本番運用時に煩雑になるのを避けたい場合は、後でこの hook を外せばよい。
 */
function apricot_theme_log_template( $template ) {
    if ( ! is_admin() ) {
        $rel = str_replace( get_template_directory(), '', (string) $template );
        // wp_head/wp_footer の手前で出すのは難しいので template_include 戻り値ベースで
        // wp_body_open に echo するクロージャを差し込む
        add_action( 'wp_body_open', function () use ( $rel ) {
            echo "\n<!-- apricot: template_include resolved => {$rel} -->\n";
        } );
    }
    return $template;
}
add_filter( 'template_include', 'apricot_theme_log_template', PHP_INT_MAX );

/**
 * 固定ページの正規キーから body クラスを付与（例: page-message, page-contact）
 * 静的サイト由来のページ別スタイル（.page-message ～ など）を有効化するため。
 */
function apricot_theme_body_class( $classes ) {
    if ( is_page() ) {
        $key = apricot_theme_page_key();
        if ( $key ) {
            $classes[] = 'page-' . sanitize_html_class( $key );
        } else {
            // フォールバック：スラッグそのもの（ASCII 化されていれば付与される）
            $slug = get_post_field( 'post_name', get_queried_object_id() );
            if ( $slug ) {
                $sanitized = sanitize_html_class( $slug );
                if ( $sanitized ) {
                    $classes[] = 'page-' . $sanitized;
                }
            }
        }
    }
    return $classes;
}
add_filter( 'body_class', 'apricot_theme_body_class' );

/**
 * <head> 内に preconnect / theme-color メタを出力
 */
function apricot_theme_head_meta() {
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
    echo '<meta name="theme-color" content="#0F2A55">' . "\n";

    // フロントページ用のメタディスクリプション（暫定）
    if ( is_front_page() ) {
        $desc = '株式会社アプリコットは、システム開発・Web制作・ITコンサルティングの長年の実績を活かし、企業の業務改善・AI活用・海外展開を支援するITパートナーです。';
        echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
    }
}
add_action( 'wp_head', 'apricot_theme_head_meta', 1 );
