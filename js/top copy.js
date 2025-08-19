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

// DOMがすべて読み込まれてから初期化
document.addEventListener("DOMContentLoaded", function () {
    toggleNav();
});



document.addEventListener("DOMContentLoaded", function () {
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
        });
    });
});
