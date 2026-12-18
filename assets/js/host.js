(function () {
    var frame = null;

    function content() {
        return document.querySelector('.apedo_main_content');
    }

    function showing() {
        return location.hash === '#/zakat' || location.hash.indexOf('#/zakat?') === 0 || location.hash.indexOf('#/zakat/') === 0;
    }

    function markLink() {
        document.querySelectorAll('a.apezk-menu-link').forEach(function (link) {
            link.classList.toggle('router-link-active', showing());
        });
    }

    function sync() {
        var main = content();
        markLink();
        if (!main) {
            return;
        }

        document.body.classList.toggle('apezk-in-app', showing());

        if (!showing()) {
            document.querySelectorAll('.apezk-frame').forEach(function (node) {
                node.remove();
            });
            frame = null;
            return;
        }

        if (!frame) {
            frame = document.createElement('iframe');
            frame.className = 'apezk-frame';
            frame.title = 'Zakat Calculator';
            frame.src = 'admin.php?page=ape-zakat&apezk_embed=1&tab=general';
            main.appendChild(frame);
        }
    }

    document.addEventListener('click', function (event) {
        var link = event.target.closest && event.target.closest('a.apezk-menu-link');
        if (!link) {
            return;
        }
        event.preventDefault();
        if (location.hash !== '#/zakat') {
            location.hash = '#/zakat';
        } else {
            sync();
        }
    }, true);

    document.addEventListener('click', function (event) {
        var menu = event.target.closest && event.target.closest('a.apedo_menu_item');
        if (!menu || menu.classList.contains('apezk-menu-link')) {
            return;
        }
        setTimeout(sync, 50);
    }, true);

    var pushState = history.pushState;
    history.pushState = function () {
        var result = pushState.apply(history, arguments);
        sync();
        return result;
    };
    var replaceState = history.replaceState;
    history.replaceState = function () {
        var result = replaceState.apply(history, arguments);
        sync();
        return result;
    };

    window.addEventListener('hashchange', sync);
    window.addEventListener('popstate', sync);

    setInterval(sync, 200);
})();
