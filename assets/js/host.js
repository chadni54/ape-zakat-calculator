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

    function onNotice(event) {
        if (event.origin !== window.location.origin) {
            return;
        }
        var data = event.data || {};
        if (data.type !== 'apezk-notice' || !data.message) {
            return;
        }
        showToast(data.kind === 'error' ? 'error' : 'success', String(data.message));
    }

    function showToast(kind, message) {
        var existing = document.querySelector('.apezk-el-message');
        if (existing) {
            existing.remove();
        }

        var toast = document.createElement('div');
        toast.className = 'el-message el-message--' + kind + ' is-center apezk-el-message';
        toast.setAttribute('role', kind === 'error' ? 'alert' : 'status');
        toast.style.top = '50px';
        toast.style.zIndex = '100000';

        var icon = document.createElement('i');
        icon.className = 'el-icon el-message__icon el-message-icon--' + kind;
        icon.innerHTML = kind === 'error'
            ? '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1024 1024"><path fill="currentColor" d="M512 64a448 448 0 1 1 0 896 448 448 0 0 1 0-896m0 393.664L407.936 353.6a38.4 38.4 0 1 0-54.336 54.336L457.664 512 353.6 616.064a38.4 38.4 0 1 0 54.336 54.336L512 566.336 616.064 670.4a38.4 38.4 0 1 0 54.336-54.336L566.336 512 670.4 407.936a38.4 38.4 0 1 0-54.336-54.336z"></path></svg>'
            : '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1024 1024"><path fill="currentColor" d="M512 64a448 448 0 1 1 0 896 448 448 0 0 1 0-896m-55.808 536.384-99.52-99.584a38.4 38.4 0 1 0-54.336 54.336l126.72 126.72a38.27 38.27 0 0 0 54.336 0l262.4-262.464a38.4 38.4 0 1 0-54.272-54.336z"></path></svg>';

        var text = document.createElement('p');
        text.className = 'el-message__content';
        text.textContent = message;

        toast.appendChild(icon);
        toast.appendChild(text);
        document.body.appendChild(toast);

        window.requestAnimationFrame(function () {
            window.requestAnimationFrame(function () {
                toast.classList.add('is-visible');
            });
        });

        window.setTimeout(function () {
            toast.classList.remove('is-visible');
            toast.classList.add('is-leaving');
            window.setTimeout(function () {
                toast.remove();
            }, 400);
        }, kind === 'error' ? 3000 : 2000);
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
    window.addEventListener('message', onNotice);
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
