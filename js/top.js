function toggleNav() {
    const body = document.body;
    const hamburger = document.getElementById("js-hamburger");
    const blackBg = document.getElementById("js-black-bg");
    const navLinks = document.querySelectorAll(".nav a");

    if (!hamburger || !blackBg) {
        console.error("Required elements not found: js-hamburger or js-black-bg");
        return;
    }

    // ハンバーガーをクリックで開閉
    hamburger.addEventListener("click", function () {
        body.classList.toggle("nav-open");
    });

    // 黒背景クリックで閉じる
    blackBg.addEventListener("click", function () {
        body.classList.remove("nav-open");
    });

    // ナビゲーション内リンクをクリックで閉じる
    navLinks.forEach(function (link) {
        link.addEventListener("click", function () {
            body.classList.remove("nav-open");
        });
    });
}

// URLのハッシュをチェックしてスクロール調整する関数
function adjustScrollForHash() {
    const hash = window.location.hash;
    if (hash && hash !== "#") {
        const targetElement = document.querySelector(hash);
        if (targetElement) {
            setTimeout(() => {
                const header = document.querySelector(".header");
                const headerHeight = header ? header.offsetHeight : 0;
                const position = targetElement.getBoundingClientRect().top + window.pageYOffset - headerHeight;

                window.scrollTo({
                    top: position,
                    behavior: "smooth"
                });

                // スクロール後にハッシュを一時的に消す
                history.replaceState(null, null, window.location.pathname + window.location.search);
            }, 100);
        }
    }
}

// DOMがすべて読み込まれてから初期化
document.addEventListener("DOMContentLoaded", function () {
    toggleNav();

    // ページ読み込み時にハッシュがある場合の調整
    adjustScrollForHash();

    const header = document.querySelector(".header");

    // ページ内リンク（#xxx）をすべて取得
    const links = document.querySelectorAll('a[href^="#"]');

    links.forEach(function (link) {
        link.addEventListener("click", function (e) {
            const targetId = this.getAttribute("href");

            // hrefが#のみの場合（トップへ）は無視
            if (targetId === "#" || targetId === "") return;

            const target = document.querySelector(targetId);
            if (!target) return;

            e.preventDefault();

            // ヘッダーの高さを取得
            const headerHeight = header.offsetHeight;

            // スクロール先の位置（ヘッダー高さ分マイナス）
            const position = target.getBoundingClientRect().top + window.pageYOffset - headerHeight;

            // スムーススクロール
            window.scrollTo({
                top: position,
                behavior: "smooth"
            });

            // nav-open クラスを削除してメニューを閉じる（必要に応じて）
            document.body.classList.remove("nav-open");

            // URLのハッシュを更新
            history.pushState(null, null, targetId);
        });
    });

    // 別ページからのindex.html#xxxリンクを処理
    const externalAnchorLinks = document.querySelectorAll('a[href*="index.html#"]');

    externalAnchorLinks.forEach(function (link) {
        link.addEventListener("click", function (e) {
            const href = this.getAttribute("href");

            // 現在のページがindex.htmlではない場合のみ処理
            if (!window.location.pathname.includes('index.html') && !window.location.pathname.endsWith('/')) {
                // 別ページからのリンクはそのまま遷移させる
                return;
            }

            // 同一ページ内の場合は通常のアンカーリンク処理
            const hash = href.split('#')[1];
            if (hash) {
                const target = document.getElementById(hash);
                if (target) {
                    e.preventDefault();

                    const headerHeight = header.offsetHeight;

                    const position = target.getBoundingClientRect().top + window.pageYOffset - headerHeight;

                    window.scrollTo({
                        top: position,
                        behavior: "smooth"
                    });

                    document.body.classList.remove("nav-open");
                    history.pushState(null, null, '#' + hash);
                }
            }
        });
    });
});

// ハッシュが変更された時の調整（ブラウザの戻る/進むボタン対応）
window.addEventListener('hashchange', adjustScrollForHash);

// ウィンドウリサイズ時の調整
// ...existing code...
let resizeTimer;
window.addEventListener('resize', function () {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(() => {
        // ハッシュが存在し、かつ該当要素が存在する場合のみスクロール
        if (window.location.hash && window.location.hash !== "#") {
            const targetElement = document.querySelector(window.location.hash);
            if (targetElement) {
                adjustScrollForHash();
            }
        }
        // ハッシュが消えている場合は何もしない
    }, 250);
});

// ...existing code...



document.addEventListener("DOMContentLoaded", function () {
    // ...既存の初期化処理...

    const scrollToTopBtn = document.getElementById("scrollToTop");
    if (scrollToTopBtn) {
        window.addEventListener("scroll", () => {
            if (window.pageYOffset > 300) {
                scrollToTopBtn.classList.add("show");
            } else {
                scrollToTopBtn.classList.remove("show");
            }
        });

        scrollToTopBtn.addEventListener("click", () => {
            window.scrollTo({
                top: 0,
                behavior: "smooth",
            });
        });
    }
});