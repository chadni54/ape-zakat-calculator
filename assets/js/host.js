(function () {
    var frame = null;

    function content() {
        return document.querySelector('.apedo_main_content');
    }

    function showing() {
        return location.hash === '#/zakat' || location.hash.indexOf('#/zakat?') === 0 || location.hash.indexOf('#/zakat/') === 0;
    }

    function frameSrc() {
        var base = window.ajaxurl || 'admin-ajax.php';
        return base + (base.indexOf('?') === -1 ? '?' : '&') + 'action=apezk_embed&tab=general';
    }

    function markLink() {
        document.querySelectorAll('a.apezk-menu-link').forEach(function (link) {
            link.classList.toggle('router-link-active', showing());
        });
    }

    function ensure(main) {
        if (frame || !main) {
            return;
        }
        frame = document.createElement('iframe');
        frame.className = 'apezk-frame';
        frame.title = 'Zakat Calculator';
        frame.src = frameSrc();
        main.appendChild(frame);
    }

    function scopeName(node) {
        if (!node || !node.attributes) {
            return '';
        }
        for (var i = 0; i < node.attributes.length; i++) {
            if (node.attributes[i].name.indexOf('data-v-') === 0) {
                return node.attributes[i].name;
            }
        }
        return '';
    }

    function showShortcode() {
        var box = document.querySelector('.apedo-shortcode-container');
        if (!box || box.querySelector('.apezk-shortcode-section')) {
            return;
        }

        var scope = scopeName(box.querySelector('.apedo-shortcode-section'));
        var section = document.createElement('div');
        section.className = 'apedo-shortcode-section apezk-shortcode-section';
        section.innerHTML = '<h3 class="apedo-shortcode-title">Zakat Calculator Shortcode</h3>'
            + '<div class="apedo-shortcode-content">'
            + '<div class="apedo-shortcode-code"><code class="apedo-code-text">[ape_zakat_calculator]</code></div>'
            + '<p class="apedo-shortcode-description">Insert this shortcode on any page or post to display the zakat calculator. Simply copy and paste it into the content editor.</p>'
            + '</div>';

        if (scope) {
            section.setAttribute(scope, '');
            section.querySelectorAll('*').forEach(function (node) {
                node.setAttribute(scope, '');
            });
        }

        box.appendChild(section);
    }

    function sync() {
        var main = content();
        markLink();
        if (!main) {
            return;
        }

        document.body.classList.toggle('apezk-in-app', showing());
        if (showing()) {
            ensure(main);
        }
        showShortcode();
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

    var warm = function () {
        ensure(content());
    };
    if (window.requestIdleCallback) {
        requestIdleCallback(warm, { timeout: 1200 });
    } else {
        setTimeout(warm, 600);
    }
})();
