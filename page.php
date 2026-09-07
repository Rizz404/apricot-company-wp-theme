<?php
/**
 * 固定ページ用テンプレート（スマートデリゲータ + フォールバック）
 *
 * - 親子付き固定ページ（例: /service/system-development/）等で
 *   WordPress 標準のテンプレート階層から page-{slug}.php が拾われない場合や、
 *   functions.php の template_include フィルタが他プラグインに上書きされた場合の
 *   "確実に専用テンプレートを通す保険" として、ここで明示的に include する。
 *
 * - 該当する page-{key}.php が無い場合のみ、デフォルトの the_title() + the_content() を出す。
 *
 * @package Apricot Company Theme
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* -----------------------------------------------------------------------
 * 1) 対応する page-{key}.php があれば、それを include して終了する。
 *    apricot_theme_page_key() は functions.php で定義
 *    （スラッグ / 日本語タイトル双方から正規キーを返す）。
 * --------------------------------------------------------------------- */
if ( function_exists( 'apricot_theme_page_key' ) ) {
    $apricot_key = apricot_theme_page_key();
    if ( $apricot_key && $apricot_key !== 'home' ) {
        $apricot_custom = locate_template( 'page-' . $apricot_key . '.php' );
        if ( $apricot_custom ) {
            // デバッグ用：どの経路で読み込まれたか HTML コメントで残す
            echo "\n<!-- apricot: page.php delegated to page-{$apricot_key}.php -->\n";
            include $apricot_custom;
            return;
        }
    }
}

/* -----------------------------------------------------------------------
 * 2) 対応する専用テンプレートが無い固定ページ用のフォールバック表示
 * --------------------------------------------------------------------- */
get_header();
echo "\n<!-- apricot: page.php default fallback (no page-{key}.php matched) -->\n";
?>

  <section class="page-header">
    <div class="container page-header__inner">
      <?php the_title( '<h1 class="page-header__title">', '</h1>' ); ?>
    </div>
  </section>

  <section class="section">
    <div class="container container--narrow prose">
      <?php
      if ( have_posts() ) :
          while ( have_posts() ) :
              the_post();
              the_content();
          endwhile;
      endif;
      ?>
    </div>
  </section>

<?php get_footer(); ?>
