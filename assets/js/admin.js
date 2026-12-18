jQuery(function ($) {
    $('.apezk-color').wpColorPicker();
    document.querySelectorAll('.apezk-control select').forEach(enhanceSelect);

    var cancel = document.getElementById('apezk-cancel');
    if (cancel) {
        cancel.addEventListener('click', function () {
            if (window.parent && window.parent !== window) {
                window.parent.location.hash = '#/settings/general';
                return;
            }
            window.location.href = 'admin.php?page=ape-donate.php#/settings/general';
        });
    }
});

function enhanceSelect(select) {
    if (select.dataset.enhanced === '1') {
        return;
    }
    select.dataset.enhanced = '1';
    select.classList.add('apezk-select-native');
    select.tabIndex = -1;

    var wrap = document.createElement('div');
    wrap.className = 'apezk-select';
    select.parentNode.insertBefore(wrap, select);
    wrap.appendChild(select);

    var button = document.createElement('button');
    button.type = 'button';
    button.className = 'apezk-select-button';
    button.setAttribute('aria-haspopup', 'listbox');
    button.setAttribute('aria-expanded', 'false');

    var value = document.createElement('span');
    value.className = 'apezk-select-value';
    value.textContent = currentLabel();
    button.appendChild(value);

    var menu = document.createElement('div');
    menu.className = 'apezk-select-menu';
    menu.hidden = true;

    var search = document.createElement('input');
    search.type = 'text';
    search.className = 'apezk-select-search';
    search.placeholder = 'Search';
    search.setAttribute('aria-label', 'Search');

    var list = document.createElement('div');
    list.className = 'apezk-select-list';
    list.setAttribute('role', 'listbox');

    var searchable = select.options.length > 8;
    if (searchable) {
        menu.appendChild(search);
    }
    menu.appendChild(list);
    wrap.appendChild(button);

    function currentLabel() {
        var option = select.options[select.selectedIndex];
        return option ? option.text : '';
    }

    function render(query) {
        var needle = (query || '').trim().toLowerCase();
        list.innerHTML = '';
        Array.prototype.forEach.call(select.options, function (option) {
            var text = option.text || '';
            if (needle && text.toLowerCase().indexOf(needle) === -1 && option.value.toLowerCase().indexOf(needle) === -1) {
                return;
            }
            var item = document.createElement('button');
            item.type = 'button';
            item.className = 'apezk-select-option' + (option.selected ? ' is-selected' : '');
            item.setAttribute('role', 'option');
            item.setAttribute('aria-selected', option.selected ? 'true' : 'false');
            item.textContent = text;
            item.addEventListener('click', function () {
                select.value = option.value;
                select.dispatchEvent(new Event('change', { bubbles: true }));
                value.textContent = option.text;
                closeMenu();
            });
            list.appendChild(item);
        });
        if (!list.children.length) {
            var empty = document.createElement('p');
            empty.className = 'apezk-select-empty';
            empty.textContent = 'No matches';
            list.appendChild(empty);
        }
    }

    function placeMenu() {
        var rect = button.getBoundingClientRect();
        var menuHeight = 280;
        var openUp = window.innerHeight - rect.bottom < menuHeight && rect.top > window.innerHeight - rect.bottom;
        menu.style.width = rect.width + 'px';
        menu.style.left = rect.left + 'px';
        if (openUp) {
            menu.style.top = 'auto';
            menu.style.bottom = (window.innerHeight - rect.top + 6) + 'px';
        } else {
            menu.style.bottom = 'auto';
            menu.style.top = (rect.bottom + 6) + 'px';
        }
    }

    function openMenu() {
        search.value = '';
        render('');
        menu.hidden = false;
        button.setAttribute('aria-expanded', 'true');
        document.body.appendChild(menu);
        placeMenu();
        var selected = list.querySelector('.is-selected');
        if (selected) {
            selected.scrollIntoView({ block: 'nearest' });
        }
        if (searchable) {
            search.focus();
        }
    }

    function closeMenu() {
        menu.hidden = true;
        button.setAttribute('aria-expanded', 'false');
        if (menu.parentNode === document.body) {
            document.body.removeChild(menu);
        }
    }

    button.addEventListener('click', function () {
        if (menu.hidden) {
            openMenu();
        } else {
            closeMenu();
        }
    });
    search.addEventListener('input', function () {
        render(search.value);
    });
    search.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            event.preventDefault();
            closeMenu();
            button.focus();
        }
    });
    document.addEventListener('click', function (event) {
        if (!wrap.contains(event.target) && !menu.contains(event.target)) {
            closeMenu();
        }
    });
    window.addEventListener('resize', function () {
        if (!menu.hidden) {
            placeMenu();
        }
    });
    window.addEventListener('scroll', function () {
        if (!menu.hidden) {
            placeMenu();
        }
    }, true);
}
