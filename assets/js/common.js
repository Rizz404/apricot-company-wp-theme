/* 株式会社アプリコット 公式サイト 共通スクリプト
   - ハンバーガーメニュー（モバイルナビ開閉）
*/
(function () {
  'use strict';

  var button = document.querySelector('[data-hamburger]');
  var nav = document.querySelector('[data-mobile-nav]');
  if (!button || !nav) return;

  function setOpen(open) {
    button.classList.toggle('is-open', open);
    nav.classList.toggle('is-open', open);
    button.setAttribute('aria-expanded', open ? 'true' : 'false');
    button.setAttribute('aria-label', open ? 'メニューを閉じる' : 'メニューを開く');
    nav.inert = !open;
    document.body.style.overflow = open ? 'hidden' : '';
  }

  setOpen(false);

  button.addEventListener('click', function () {
    setOpen(!nav.classList.contains('is-open'));
  });

  // リンクを押したら閉じる
  nav.addEventListener('click', function (e) {
    if (e.target.closest('a')) setOpen(false);
  });

  // Esc で閉じてボタンにフォーカスを戻す
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && nav.classList.contains('is-open')) {
      setOpen(false);
      button.focus();
    }
  });

  // PC 幅（ハンバーガー非表示）になったら閉じる
  window.matchMedia('(min-width: 1000px)').addEventListener('change', function (e) {
    if (e.matches) setOpen(false);
  });
})();
