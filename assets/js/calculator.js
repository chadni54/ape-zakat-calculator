(function () {
    'use strict';

    var engine = window.ApeZakatEngine;
    if (!engine) {
        return;
    }

    function bootAll() {
        var nodes = document.querySelectorAll('.ape-zakat');
        Array.prototype.forEach.call(nodes, function (root, index) {
            boot(root, index === 0);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootAll);
    } else {
        bootAll();
    }

    function boot(root, claimHash) {
        var configNode = root.querySelector('.ape-zakat-config');
        var app = root.querySelector('.ape-zakat-app');
        if (!configNode || !app) {
            return;
        }

        var config;
        try {
            config = JSON.parse(configNode.textContent || '{}');
        } catch (error) {
            return;
        }

        var state = blankState(config);
        var hash = claimHash ? readHash() : '';
        if (hash) {
            history.replaceState(null, '', window.location.pathname + window.location.search);
            retrieve(hash);
            return;
        }

        render();

        document.addEventListener('click', function (event) {
            var menu = event.target.closest('.ape-zakat__select-menu');
            if (menu) {
                return;
            }
            if (!app.contains(event.target)) {
                closeOtherMenus(null);
                return;
            }
            var open = event.target.closest('.ape-zakat__select');
            closeOtherMenus(open);
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeOtherMenus(null);
            }
        });
        window.addEventListener('resize', placeOpenMenus);
        window.addEventListener('scroll', placeOpenMenus, true);

        function blankState(current) {
            var values = { debts: { custom: [] } };
            current.assets.forEach(function (asset) {
                var entry = { custom: [], defined: {} };
                asset.fields.forEach(function (field) {
                    if (field.type === 'money') {
                        entry[field.key] = '';
                    }
                    if (field.type === 'metal') {
                        entry[field.key] = {
                            mode: 'weight',
                            grams: '',
                            purity: String(field.defaultPurity),
                            value: ''
                        };
                    }
                    if (field.type === 'pension') {
                        entry.path = 'known';
                        entry.amount = '';
                    }
                    if (field.type === 'crypto') {
                        entry.rows = [{ name: '', amount: '' }];
                    }
                });
                values[asset.key] = entry;
            });
            current.debts.forEach(function (debt) {
                values.debts[debt.key] = '';
                values.debts[debt.key + '_defined'] = {};
            });
            return {
                step: 0,
                selectedAssets: [],
                selectedDebts: [],
                values: values,
                hawlMet: true,
                panel: 'wizard',
                message: '',
                token: ''
            };
        }

        function steps() {
            var list = [{ type: 'own' }];
            if (config.debts.length) {
                list.push({ type: 'owe' });
            }
            ordered(state.selectedAssets, config.assets).forEach(function (key) {
                list.push({ type: 'asset', key: key });
            });
            if (ordered(state.selectedDebts, config.debts).length) {
                list.push({ type: 'debts' });
            }
            list.push({ type: 'done' });
            return list;
        }

        function render() {
            var sequence = steps();
            if (state.step >= sequence.length) {
                state.step = sequence.length - 1;
            }
            if (state.step < 0) {
                state.step = 0;
            }
            closeOtherMenus(null);
            var current = sequence[state.step];
            app.innerHTML = shell(current, sequence);
            bind(current);
            enhanceSelects();
            paintSummary();
        }

        function stepTitle(current) {
            if (state.panel === 'retrieved') {
                return config.strings.doneTitle;
            }
            if (current.type === 'own') {
                return config.strings.own;
            }
            if (current.type === 'owe' || current.type === 'debts') {
                return config.strings.owe;
            }
            if (current.type === 'asset') {
                var asset = find(config.assets, current.key);
                return asset ? asset.title : '';
            }
            return config.strings.doneTitle;
        }

        function stepDescription(current) {
            if (state.panel === 'retrieved' || current.type === 'done') {
                return config.strings.doneText;
            }
            if (current.type === 'own') {
                return config.strings.ownHelp;
            }
            return '';
        }

        function backIcon() {
            if (!config.showBack || state.step < 1 || state.panel === 'retrieved') {
                return '';
            }
            return '<button type="button" class="ape-zakat__back ape-zakat__back-icon" aria-label="' + esc(config.strings.back) + '">'
                + '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M41.4 297.4C28.9 309.9 28.9 330.2 41.4 342.7L169.4 470.7C181.9 483.2 202.2 483.2 214.7 470.7C227.2 458.2 227.2 437.9 214.7 425.4L141.3 352L576 352C593.7 352 608 337.7 608 320C608 302.3 593.7 288 576 288L141.3 288L214.7 214.6C227.2 202.1 227.2 181.8 214.7 169.3C202.2 156.8 181.9 156.8 169.4 169.3L41.4 297.3z"/></svg>'
                + '</button>';
        }

        function removeButton(attrs) {
            return '<button type="button" class="ape-zakat__remove" aria-label="' + esc(config.strings.remove) + '" ' + attrs + '>'
                + '<svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="M5 5.5h10M8 5.5V4.2A1.2 1.2 0 0 1 9.2 3h1.6A1.2 1.2 0 0 1 12 4.2V5.5M7.2 8.2v6.2M10 8.2v6.2M12.8 8.2v6.2M6.2 5.5l.6 10.2A1.4 1.4 0 0 0 8.2 17h3.6a1.4 1.4 0 0 0 1.4-1.3l.6-10.2" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>'
                + '</button>';
        }

        function shell(current, sequence) {
            var title = stepTitle(current);
            var description = stepDescription(current);
            var count = '';
            var bar = '';
            if (config.showProgress) {
                var width = Math.round(((state.step + 1) / sequence.length) * 100);
                count = '<p class="ape-zakat__count">'
                    + esc(config.strings.step.replace('%1$s', String(state.step + 1)).replace('%2$s', String(sequence.length)))
                    + '</p>';
                bar = '<div class="ape-zakat__bar" role="progressbar" aria-valuemin="1" aria-valuemax="'
                    + sequence.length + '" aria-valuenow="' + (state.step + 1) + '"><span style="width:' + width + '%"></span></div>';
            }
            var heading = '';
            var back = backIcon();
            if (back || title || description) {
                heading = '<div class="ape-zakat__heading">'
                    + back
                    + '<div class="ape-zakat__heading-text">'
                    + (title ? '<h2 class="ape-zakat__step-title">' + esc(title) + '</h2>' : '')
                    + (description ? '<p class="ape-zakat__step-desc">' + esc(description) + '</p>' : '')
                    + '</div></div>';
            }
            var progress = '<div class="ape-zakat__progress' + (back ? ' has-back' : '') + '">' + heading + count + bar + '</div>';

            return '<div class="ape-zakat__card">' + progress
                + '<div class="ape-zakat__body">' + body(current) + '</div>'
                + '<div class="ape-zakat__summary" aria-live="polite"></div>'
                + (current.type === 'done' && state.panel !== 'retrieved' ? doneSave() : '')
                + '<p class="ape-zakat__error" role="alert"></p>'
                + actions(current)
                + '</div>';
        }

        function body(current) {
            if (state.panel === 'retrieved') {
                return '';
            }
            if (current.type === 'own') {
                return choices(config.assets, state.selectedAssets, 'own');
            }
            if (current.type === 'owe') {
                return choices(config.debts, state.selectedDebts, 'owe');
            }
            if (current.type === 'asset') {
                var asset = find(config.assets, current.key);
                return asset ? assetBody(asset) : '';
            }
            if (current.type === 'debts') {
                return debtBody();
            }
            return doneBody();
        }

        function choices(items, selected, name) {
            return items.map(function (item) {
                var on = selected.indexOf(item.key) !== -1;
                return '<label class="ape-zakat__choice' + (on ? ' is-selected' : '') + '"><input type="checkbox" name="'
                    + name + '" value="' + esc(item.key) + '"' + (on ? ' checked' : '') + '><span><strong>'
                    + esc(item.title) + '</strong></span></label>';
            }).join('');
        }

        function assetBody(asset) {
            var values = state.values[asset.key];
            return asset.fields.map(function (field) {
                    return fieldHtml(asset.key, field, values);
                }).join('');
        }

        function fieldHtml(group, field, values) {
            if (field.type === 'money') {
                return moneyField(field.label, values[field.key] || '', 'data-group="' + esc(group) + '" data-key="' + esc(field.key) + '"');
            }
            if (field.type === 'metal') {
                var metal = values[field.key];
                var weightOn = metal.mode !== 'value';
                var options = field.purities.map(function (purity) {
                    var selected = String(purity) === String(metal.purity) ? ' selected' : '';
                    return '<option value="' + purity + '"' + selected + '>' + purity + '</option>';
                }).join('');
                return '<fieldset class="ape-zakat__metal"><legend>' + esc(field.label) + '</legend>'
                    + '<div class="ape-zakat__switch"><label><input type="radio" name="' + esc(group + '-' + field.key) + '" value="weight"'
                    + (weightOn ? ' checked' : '') + ' data-mode="' + esc(group) + '" data-metal="' + esc(field.key) + '"> '
                    + esc(config.strings.weight) + '</label><label><input type="radio" name="' + esc(group + '-' + field.key)
                    + '" value="value"' + (weightOn ? '' : ' checked') + ' data-mode="' + esc(group) + '" data-metal="' + esc(field.key) + '"> '
                    + esc(config.strings.value) + '</label></div>'
                    + '<div ' + (weightOn ? '' : 'hidden') + ' data-weight-panel="' + esc(field.key) + '">'
                    + moneyField(config.strings.grams, metal.grams, 'data-grams="' + esc(group) + '" data-metal="' + esc(field.key) + '"', false)
                    + '<label class="ape-zakat__field"><span>' + esc(config.strings.purity) + '</span><select data-purity="'
                    + esc(group) + '" data-metal="' + esc(field.key) + '">' + options + '</select></label></div>'
                    + '<div ' + (weightOn ? 'hidden' : '') + ' data-value-panel="' + esc(field.key) + '">'
                    + moneyField(config.strings.amount, metal.value, 'data-metal-value="' + esc(group) + '" data-metal="' + esc(field.key) + '"')
                    + '</div>' + (field.priceMinor > 0 ? '' : '<p class="ape-zakat__note">' + esc(config.strings.priceMissing) + '</p>')
                    + '</fieldset>';
            }
            if (field.type === 'pension') {
                var known = values.path !== 'unknown';
                return '<div class="ape-zakat__switch"><label><input type="radio" name="pension-path" value="known"'
                    + (known ? ' checked' : '') + '> ' + esc(config.strings.knownPension) + '</label><label><input type="radio" name="pension-path" value="unknown"'
                    + (known ? '' : ' checked') + '> ' + esc(config.strings.unknownPension) + '</label></div>'
                    + moneyField(config.strings.amount, values.amount || '', 'data-pension="1"');
            }
            if (field.type === 'crypto') {
                return (values.rows || []).map(function (row, index) {
                    return '<div class="ape-zakat__row"><label class="ape-zakat__field"><span>' + esc(config.strings.cryptoName)
                        + '</span><input type="text" data-crypto-name="' + index + '" value="' + esc(row.name) + '"></label>'
                        + moneyField(config.strings.amount, row.amount, 'data-crypto-amount="' + index + '"')
                        + (index > 0 ? removeButton('data-remove-crypto="' + index + '"') : '')
                        + '</div>';
                }).join('') + '<button type="button" class="ape-zakat__add" data-add-crypto="1">' + esc(config.strings.addCrypto) + '</button>';
            }
            if (field.type === 'repeater') {
                return repeater(group, values.custom || [], 'asset');
            }
            return '';
        }

        function moneyField(label, value, attrs, showSymbol) {
            var input = '<input type="text" inputmode="decimal" autocomplete="off" value="'
                + esc(value || '') + '" ' + attrs + '>';
            return '<label class="ape-zakat__field"><span>' + esc(label) + '</span>'
                + (showSymbol === false ? input : moneyWrap(input))
                + '</label>';
        }

        function moneyWrap(input) {
            var symbol = config.currency && config.currency.symbol ? String(config.currency.symbol) : '';
            if (!symbol) {
                return input;
            }
            var after = config.currency.position === 'after';
            var mark = '<span class="ape-zakat__symbol" aria-hidden="true">' + esc(symbol) + '</span>';
            return '<span class="ape-zakat__money' + (after ? ' is-after' : '') + '">'
                + (after ? input + mark : mark + input)
                + '</span>';
        }

        function repeater(group, rows, kind) {
            var html = rows.map(function (row, index) {
                return '<div class="ape-zakat__row-actions">'
                    + '<input type="text" placeholder="' + esc(config.strings.name) + '" data-custom-label="' + esc(group) + '" data-kind="' + kind + '" data-index="' + index + '" value="' + esc(row.label || '') + '">'
                    + moneyWrap('<input type="text" inputmode="decimal" placeholder="' + esc(config.strings.amount) + '" data-custom-amount="' + esc(group) + '" data-kind="' + kind + '" data-index="' + index + '" value="' + esc(row.amount || '') + '">')
                    + removeButton('data-remove-custom="' + esc(group) + '" data-kind="' + kind + '" data-index="' + index + '"') + '</div>';
            }).join('');
            return html + '<button type="button" class="ape-zakat__add" data-add-custom="' + esc(group) + '" data-kind="' + kind + '">' + esc(config.strings.add) + '</button>';
        }

        function debtBody() {
            var selected = ordered(state.selectedDebts, config.debts);
            var html = '';
            var allowCustom = false;
            selected.forEach(function (key) {
                var debt = find(config.debts, key);
                if (!debt) {
                    return;
                }
                if (debt.allowCustom) {
                    allowCustom = true;
                }
                html += '<h3>' + esc(debt.title) + '</h3>';
                if (!debt.deductible) {
                    html += '<p class="ape-zakat__note">' + esc(config.strings.notDeducted) + '</p>';
                }
                html += moneyField(config.strings.amount, state.values.debts[key] || '', 'data-debt="' + esc(key) + '"');
                (debt.extra || []).forEach(function (extra, index) {
                    var defined = state.values.debts[key + '_defined'] || {};
                    html += moneyField(extra.label, defined[index] || '', 'data-debt-defined="' + esc(key) + '" data-index="' + index + '"');
                });
            });
            if (allowCustom) {
                html += repeater('debts', state.values.debts.custom || [], 'debt');
            }
            return html;
        }

        function doneBody() {
            return '';
        }

        function doneSave() {
            var html = '';
            if (state.panel === 'kept') {
                html = '<div class="ape-zakat__save"><p class="ape-zakat__note">' + esc(config.strings.kept) + '</p>';
            } else if (config.saveEnabled) {
                html = '<form class="ape-zakat__save" novalidate>'
                    + (config.emailEnabled ? '<p class="ape-zakat__save-lead">' + esc(config.strings.saveLead) + '</p>'
                        + '<input type="email" name="email" required autocomplete="email" placeholder="' + esc(config.strings.emailPlaceholder) + '" aria-label="' + esc(config.strings.email) + '">' : '')
                    + '<label class="ape-zakat__consent"><input type="checkbox" name="marketing"><span>' + esc(config.strings.consent) + '</span></label>'
                    + '<div class="ape-zakat__hp" aria-hidden="true"><label>Leave blank<input type="text" name="apezk_hp" tabindex="-1" autocomplete="off"></label></div>'
                    + '<button type="submit" class="ape-zakat__primary">' + esc(config.strings.save) + '</button>'
                    + doneActions(true) + '</form>';
            } else {
                html = doneActions(false);
            }
            if (state.message) {
                html += '<p class="ape-zakat__note">' + esc(state.message) + '</p>';
            }
            if (state.token) {
                html += '<p class="ape-zakat__note"><strong>' + esc(config.strings.code) + '</strong> ' + esc(state.token) + '</p>';
            }
            if (state.panel === 'kept') {
                html += doneActions(false) + '</div>';
            }
            return html;
        }

        function doneActions(includeSkip) {
            return '<div class="ape-zakat__done-actions">'
                + (includeSkip ? '<button type="button" class="ape-zakat__ghost" data-skip="1">' + esc(config.strings.skip) + '</button>' : '')
                + '<button type="button" class="ape-zakat__pdf" data-pdf="1">' + esc(config.strings.downloadPdf) + '</button>'
                + '</div>';
        }

        function actions(current) {
            if (state.panel === 'retrieved') {
                return '';
            }
            if (current.type === 'done') {
                return '';
            }
            return '<div class="ape-zakat__actions"><button type="button" class="ape-zakat__next">' + esc(config.strings.next) + '</button></div>';
        }

        function enhanceSelects() {
            Array.prototype.forEach.call(app.querySelectorAll('select'), enhanceSelect);
        }

        function enhanceSelect(select) {
            if (select.dataset.enhanced === '1') {
                return;
            }
            select.dataset.enhanced = '1';
            select.classList.add('ape-zakat__select-native');
            select.tabIndex = -1;

            var wrap = document.createElement('div');
            wrap.className = 'ape-zakat__select';
            select.parentNode.insertBefore(wrap, select);
            wrap.appendChild(select);

            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'ape-zakat__select-button';
            button.setAttribute('aria-haspopup', 'listbox');
            button.setAttribute('aria-expanded', 'false');

            var value = document.createElement('span');
            value.className = 'ape-zakat__select-value';
            button.appendChild(value);

            var menu = document.createElement('div');
            menu.className = 'ape-zakat__select-menu';
            menu.hidden = true;
            menu.setAttribute('role', 'listbox');

            wrap.appendChild(button);
            wrap.appendChild(menu);
            wrap._apezkMenu = menu;
            wrap._apezkPlace = placeMenu;

            function currentLabel() {
                var option = select.options[select.selectedIndex];
                return option ? option.text : '';
            }

            function syncMenuTheme() {
                var style = window.getComputedStyle(root);
                ['--apezk-primary', '--apezk-border', '--apezk-heading', '--apezk-text', '--apezk-font'].forEach(function (name) {
                    var value = style.getPropertyValue(name);
                    if (value) {
                        menu.style.setProperty(name, value.trim());
                    }
                });
                menu.style.fontFamily = style.fontFamily;
                menu.style.fontSize = style.fontSize;
                menu.style.color = style.color;
            }

            function placeMenu() {
                var rect = button.getBoundingClientRect();
                var menuHeight = Math.min(menu.scrollHeight || 320, 320);
                var spaceBelow = window.innerHeight - rect.bottom;
                var openUp = spaceBelow < menuHeight + 8 && rect.top > spaceBelow;
                menu.style.width = rect.width + 'px';
                menu.style.left = rect.left + 'px';
                if (openUp) {
                    menu.style.top = 'auto';
                    menu.style.bottom = (window.innerHeight - rect.top + 4) + 'px';
                } else {
                    menu.style.bottom = 'auto';
                    menu.style.top = (rect.bottom + 4) + 'px';
                }
            }

            function renderOptions() {
                menu.innerHTML = '';
                Array.prototype.forEach.call(select.options, function (option) {
                    var item = document.createElement('button');
                    item.type = 'button';
                    item.className = 'ape-zakat__select-option' + (option.selected ? ' is-selected' : '');
                    item.setAttribute('role', 'option');
                    item.setAttribute('aria-selected', option.selected ? 'true' : 'false');
                    item.textContent = option.text;
                    item.addEventListener('click', function (event) {
                        event.preventDefault();
                        select.value = option.value;
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                        value.textContent = option.text;
                        closeMenu();
                        button.focus();
                    });
                    menu.appendChild(item);
                });
            }

            function openMenu() {
                closeOtherMenus(wrap);
                renderOptions();
                menu.hidden = false;
                button.setAttribute('aria-expanded', 'true');
                wrap.classList.add('is-open');
                document.body.appendChild(menu);
                syncMenuTheme();
                placeMenu();
                var selected = menu.querySelector('.is-selected');
                if (selected) {
                    selected.scrollIntoView({ block: 'nearest' });
                }
            }

            function closeMenu() {
                menu.hidden = true;
                button.setAttribute('aria-expanded', 'false');
                wrap.classList.remove('is-open');
                if (menu.parentNode !== wrap) {
                    wrap.appendChild(menu);
                }
            }

            value.textContent = currentLabel();
            button.addEventListener('click', function (event) {
                event.preventDefault();
                if (menu.hidden) {
                    openMenu();
                } else {
                    closeMenu();
                }
            });
            button.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    closeMenu();
                }
                if (event.key === 'ArrowDown' || event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    openMenu();
                }
            });
            menu.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    event.preventDefault();
                    closeMenu();
                    button.focus();
                }
            });
        }

        function placeOpenMenus() {
            Array.prototype.forEach.call(app.querySelectorAll('.ape-zakat__select.is-open'), function (wrap) {
                if (typeof wrap._apezkPlace === 'function') {
                    wrap._apezkPlace();
                }
            });
        }

        function closeOtherMenus(except) {
            Array.prototype.forEach.call(app.querySelectorAll('.ape-zakat__select.is-open'), function (wrap) {
                if (wrap === except) {
                    return;
                }
                var button = wrap.querySelector('.ape-zakat__select-button');
                var menu = wrap._apezkMenu || wrap.querySelector('.ape-zakat__select-menu');
                wrap.classList.remove('is-open');
                if (button) {
                    button.setAttribute('aria-expanded', 'false');
                }
                if (menu) {
                    menu.hidden = true;
                    if (menu.parentNode !== wrap) {
                        wrap.appendChild(menu);
                    }
                }
            });
            Array.prototype.forEach.call(app.querySelectorAll('.ape-zakat__select'), function (wrap) {
                var menu = wrap._apezkMenu;
                if (!menu || (except && menu === except._apezkMenu)) {
                    return;
                }
                if (menu.parentNode === document.body) {
                    menu.hidden = true;
                    wrap.appendChild(menu);
                }
            });
        }

        function bind(current) {
            Array.prototype.forEach.call(app.querySelectorAll('input[type="checkbox"][name="own"], input[type="checkbox"][name="owe"]'), function (input) {
                input.addEventListener('change', function () {
                    var list = input.name === 'own' ? state.selectedAssets : state.selectedDebts;
                    var key = input.value;
                    var position = list.indexOf(key);
                    if (input.checked && position === -1) {
                        list.push(key);
                    }
                    if (!input.checked && position !== -1) {
                        list.splice(position, 1);
                    }
                    input.closest('label').classList.toggle('is-selected', input.checked);
                });
            });

            var next = app.querySelector('.ape-zakat__next');
            if (next) {
                next.addEventListener('click', function () {
                    if (!validateStep(current)) {
                        return;
                    }
                    state.step += 1;
                    render();
                });
            }
            Array.prototype.forEach.call(app.querySelectorAll('.ape-zakat__back'), function (back) {
                back.addEventListener('click', function () {
                    if (current.type === 'done' || state.panel === 'save' || state.panel === 'kept') {
                        state.panel = 'wizard';
                        state.message = '';
                        state.token = '';
                        state.savedSummary = null;
                        if (current.type === 'done') {
                            state.step -= 1;
                        }
                        render();
                        return;
                    }
                    state.step -= 1;
                    state.panel = 'wizard';
                    render();
                });
            });

            bindInputs();

            var addCrypto = app.querySelector('[data-add-crypto]');
            if (addCrypto) {
                addCrypto.addEventListener('click', function () {
                    state.values.crypto.rows.push({ name: '', amount: '' });
                    render();
                });
            }
            Array.prototype.forEach.call(app.querySelectorAll('[data-remove-crypto]'), function (button) {
                button.addEventListener('click', function () {
                    state.values.crypto.rows.splice(parseInt(button.getAttribute('data-remove-crypto'), 10), 1);
                    render();
                });
            });
            Array.prototype.forEach.call(app.querySelectorAll('[data-add-custom]'), function (button) {
                button.addEventListener('click', function () {
                    customList(button.getAttribute('data-add-custom'), button.getAttribute('data-kind')).push({ label: '', amount: '' });
                    render();
                });
            });
            Array.prototype.forEach.call(app.querySelectorAll('[data-remove-custom]'), function (button) {
                button.addEventListener('click', function () {
                    customList(button.getAttribute('data-remove-custom'), button.getAttribute('data-kind')).splice(parseInt(button.getAttribute('data-index'), 10), 1);
                    render();
                });
            });
            Array.prototype.forEach.call(app.querySelectorAll('[data-edit]'), function (button) {
                button.addEventListener('click', function () {
                    var key = button.getAttribute('data-edit');
                    var index = steps().findIndex(function (step) {
                        return step.type === 'asset' && step.key === key;
                    });
                    if (key === 'debts') {
                        index = steps().findIndex(function (step) {
                            return step.type === 'debts';
                        });
                    }
                    if (index >= 0) {
                        state.savedSummary = null;
                        state.step = index;
                        state.panel = 'wizard';
                        render();
                    }
                });
            });

            var openSave = app.querySelector('[data-open-save]');
            if (openSave) {
                openSave.addEventListener('click', function () {
                    if (!validateStep(current)) {
                        return;
                    }
                    state.panel = 'save';
                    render();
                });
            }
            var skip = app.querySelector('[data-skip]');
            if (skip) {
                skip.addEventListener('click', function () {
                    state.panel = 'kept';
                    state.message = '';
                    state.token = '';
                    render();
                });
            }
            var pdf = app.querySelector('[data-pdf]');
            if (pdf) {
                pdf.addEventListener('click', downloadPdf);
            }
            var form = app.querySelector('.ape-zakat__save');
            if (form) {
                form.addEventListener('submit', function (event) {
                    event.preventDefault();
                    save(form);
                });
            }
        }

        function bindInputs() {
            Array.prototype.forEach.call(app.querySelectorAll('[data-key]'), function (input) {
                input.addEventListener('input', function () {
                    state.values[input.getAttribute('data-group')][input.getAttribute('data-key')] = input.value;
                    mark(input);
                    paintSummary();
                });
            });
            Array.prototype.forEach.call(app.querySelectorAll('[data-mode]'), function (input) {
                input.addEventListener('change', function () {
                    state.values[input.getAttribute('data-mode')][input.getAttribute('data-metal')].mode = input.value;
                    render();
                });
            });
            Array.prototype.forEach.call(app.querySelectorAll('[data-grams]'), function (input) {
                input.addEventListener('input', function () {
                    state.values[input.getAttribute('data-grams')][input.getAttribute('data-metal')].grams = input.value;
                    mark(input);
                    paintSummary();
                });
            });
            Array.prototype.forEach.call(app.querySelectorAll('[data-purity]'), function (input) {
                input.addEventListener('change', function () {
                    state.values[input.getAttribute('data-purity')][input.getAttribute('data-metal')].purity = input.value;
                    paintSummary();
                });
            });
            Array.prototype.forEach.call(app.querySelectorAll('[data-metal-value]'), function (input) {
                input.addEventListener('input', function () {
                    state.values[input.getAttribute('data-metal-value')][input.getAttribute('data-metal')].value = input.value;
                    mark(input);
                    paintSummary();
                });
            });
            var pension = app.querySelector('[data-pension]');
            if (pension) {
                pension.addEventListener('input', function () {
                    state.values.pensions.amount = pension.value;
                    mark(pension);
                    paintSummary();
                });
            }
            Array.prototype.forEach.call(app.querySelectorAll('input[name="pension-path"]'), function (input) {
                input.addEventListener('change', function () {
                    state.values.pensions.path = input.value;
                    paintSummary();
                });
            });
            Array.prototype.forEach.call(app.querySelectorAll('[data-crypto-name]'), function (input) {
                input.addEventListener('input', function () {
                    state.values.crypto.rows[parseInt(input.getAttribute('data-crypto-name'), 10)].name = input.value;
                });
            });
            Array.prototype.forEach.call(app.querySelectorAll('[data-crypto-amount]'), function (input) {
                input.addEventListener('input', function () {
                    state.values.crypto.rows[parseInt(input.getAttribute('data-crypto-amount'), 10)].amount = input.value;
                    mark(input);
                    paintSummary();
                });
            });
            Array.prototype.forEach.call(app.querySelectorAll('[data-debt]'), function (input) {
                input.addEventListener('input', function () {
                    state.values.debts[input.getAttribute('data-debt')] = input.value;
                    mark(input);
                    paintSummary();
                });
            });
            Array.prototype.forEach.call(app.querySelectorAll('[data-debt-defined]'), function (input) {
                input.addEventListener('input', function () {
                    var key = input.getAttribute('data-debt-defined');
                    state.values.debts[key + '_defined'][input.getAttribute('data-index')] = input.value;
                    mark(input);
                    paintSummary();
                });
            });
            Array.prototype.forEach.call(app.querySelectorAll('[data-custom-label]'), function (input) {
                input.addEventListener('input', function () {
                    customList(input.getAttribute('data-custom-label'), input.getAttribute('data-kind'))[parseInt(input.getAttribute('data-index'), 10)].label = input.value;
                });
            });
            Array.prototype.forEach.call(app.querySelectorAll('[data-custom-amount]'), function (input) {
                input.addEventListener('input', function () {
                    customList(input.getAttribute('data-custom-amount'), input.getAttribute('data-kind'))[parseInt(input.getAttribute('data-index'), 10)].amount = input.value;
                    mark(input);
                    paintSummary();
                });
            });
        }

        function customList(group, kind) {
            if (kind === 'debt') {
                return state.values.debts.custom;
            }
            return state.values[group].custom;
        }

        function mark(input) {
            var parsed = engine.parse(input.value, input.hasAttribute('data-grams') ? gramFormat() : config.currency);
            input.classList.toggle('is-invalid', parsed === null);
        }

        function gramFormat() {
            return {
                places: 3,
                decimal: config.currency.decimal,
                thousand: config.currency.thousand
            };
        }

        function validateStep(current) {
            var error = app.querySelector('.ape-zakat__error');
            if (current.type === 'own' && state.selectedAssets.length === 0) {
                error.textContent = config.strings.chooseOne;
                return false;
            }
            var invalid = app.querySelector('input.is-invalid');
            if (invalid) {
                error.textContent = config.strings.invalid;
                return false;
            }
            error.textContent = '';
            return true;
        }

        function snapshot() {
            var lines = [];
            var debts = [];
            var invalid = false;
            ordered(state.selectedAssets, config.assets).forEach(function (key) {
                var asset = find(config.assets, key);
                var values = state.values[key];
                if (!asset || !values) {
                    return;
                }
                asset.fields.forEach(function (field) {
                    if (field.type === 'money') {
                        var amount = readMoney(values[field.key] || '');
                        if (amount === null) {
                            invalid = true;
                            return;
                        }
                        pushLine(lines, key, field, amount);
                    }
                    if (field.type === 'metal') {
                        var metal = values[field.key];
                        var line = {
                            group: key,
                            bucket: field.bucket,
                            mode: metal.mode === 'value' ? 'value' : 'weight',
                            percent: field.percent
                        };
                        if (line.mode === 'value') {
                            var value = readMoney(metal.value || '');
                            if (value === null) {
                                invalid = true;
                                return;
                            }
                            line.amount = value;
                            line.amountText = metal.value || '';
                        } else {
                            var grams = engine.parse(metal.grams || '', gramFormat());
                            if (grams === null) {
                                invalid = true;
                                return;
                            }
                            line.grams = metal.grams || '';
                            line.purity = parseInt(metal.purity, 10);
                            line.amount = engine.metalValue(grams, line.purity, field.purityBase, field.priceMinor);
                        }
                        lines.push(line);
                    }
                    if (field.type === 'pension') {
                        var pensionAmount = readMoney(values.amount || '');
                        if (pensionAmount === null) {
                            invalid = true;
                            return;
                        }
                        var unknown = values.path === 'unknown';
                        lines.push({
                            group: key,
                            bucket: unknown ? field.unknownBucket : field.knownBucket,
                            amount: pensionAmount,
                            amountText: values.amount || '',
                            percent: unknown ? field.unknownPercent : field.knownPercent
                        });
                    }
                    if (field.type === 'crypto') {
                        (values.rows || []).forEach(function (row) {
                            var coin = readMoney(row.amount || '');
                            if (coin === null) {
                                invalid = true;
                                return;
                            }
                            lines.push({
                                group: key,
                                bucket: field.bucket,
                                amount: coin,
                                amountText: row.amount || '',
                                percent: field.percent
                            });
                        });
                    }
                    if (field.type === 'repeater') {
                        (values.custom || []).forEach(function (row) {
                            var customAmount = readMoney(row.amount || '');
                            if (customAmount === null) {
                                invalid = true;
                                return;
                            }
                            lines.push({
                                group: key,
                                bucket: 'custom',
                                amount: customAmount,
                                amountText: row.amount || '',
                                percent: field.percent
                            });
                        });
                    }
                });
            });

            ordered(state.selectedDebts, config.debts).forEach(function (key) {
                var debt = find(config.debts, key);
                if (!debt) {
                    return;
                }
                var debtAmount = readMoney(state.values.debts[key] || '');
                if (debtAmount === null) {
                    invalid = true;
                    return;
                }
                debts.push({
                    group: key,
                    bucket: key,
                    amount: debtAmount,
                    amountText: state.values.debts[key] || '',
                    deductible: !!debt.deductible
                });
                (debt.extra || []).forEach(function (extra, index) {
                    var defined = (state.values.debts[key + '_defined'] || {})[index] || '';
                    var extraAmount = readMoney(defined);
                    if (extraAmount === null) {
                        invalid = true;
                        return;
                    }
                    debts.push({
                        group: key,
                        bucket: 'defined',
                        index: index,
                        amount: extraAmount,
                        amountText: defined,
                        deductible: !!extra.zakatable
                    });
                });
            });
            (state.values.debts.custom || []).forEach(function (row) {
                var customDebt = readMoney(row.amount || '');
                if (customDebt === null) {
                    invalid = true;
                    return;
                }
                debts.push({
                    group: 'custom',
                    bucket: 'custom',
                    amount: customDebt,
                    amountText: row.amount || '',
                    deductible: true
                });
            });

            return { lines: lines, debts: debts, invalid: invalid };
        }

        function pushLine(lines, group, field, amount) {
            var line = {
                group: group,
                bucket: field.bucket,
                amount: amount,
                amountText: field.bucket === 'defined' ? undefined : undefined,
                percent: field.percent
            };
            if (field.bucket === 'defined') {
                line.index = field.index;
            }
            var source = state.values[group][field.key] || '';
            line.amountText = source;
            lines.push(line);
        }

        function readMoney(raw) {
            return engine.parse(raw, config.currency);
        }

        function resultFrom(data) {
            return engine.calculate({
                lines: data.lines,
                debts: data.debts,
                nisab: config.nisabMinor,
                rateHundredths: config.rateHundredths,
                hawlRequired: false,
                hawlMet: true
            });
        }

        function paintSummary() {
            var box = app.querySelector('.ape-zakat__summary');
            if (!box) {
                return;
            }
            var current = steps()[state.step];
            var show = state.panel === 'retrieved' || (current && (current.type === 'asset' || current.type === 'debts' || current.type === 'done'));
            if (!show) {
                box.hidden = true;
                box.innerHTML = '';
                return;
            }
            var data = state.savedSummary ? null : snapshot();
            if (data && data.invalid) {
                box.hidden = false;
                box.innerHTML = '<p class="ape-zakat__note">' + esc(config.strings.invalid) + '</p>';
                return;
            }
            var result = state.savedSummary || resultFrom(data);
            box.hidden = false;
            var rows = '';
            if (state.savedSummary) {
                (result.groups || []).forEach(function (group) {
                    rows += '<li><span>' + esc(group.label) + '</span><span>' + esc(group.amount) + '</span></li>';
                });
            } else {
                config.assets.forEach(function (asset) {
                    if (state.selectedAssets.indexOf(asset.key) === -1 || !result.groups[asset.key]) {
                        return;
                    }
                    rows += '<li><span>' + esc(asset.title)
                        + (current.type === 'done' ? ' <button type="button" class="ape-zakat__edit" data-edit="' + esc(asset.key) + '">' + esc(config.strings.edit) + '</button>' : '')
                        + '</span><span>' + esc(engine.formatMinor(result.groups[asset.key], config.currency)) + '</span></li>';
                });
            }
            var note = '';
            if (result.hawlRequired && result.hawlMet === false) {
                note = '<p class="ape-zakat__note">' + esc(config.strings.hawlNote) + ' ' + esc(money(result.zakatIfDue)) + '</p>';
            } else if (result.nisabMet === false) {
                note = '<p class="ape-zakat__note">' + esc(config.strings.belowNisab) + '</p>';
            }
            box.innerHTML = '<h3>' + esc(config.strings.nisab) + '</h3><p class="ape-zakat__nisab">' + esc(money(result.nisab)) + '</p>'
                + (rows ? '<h3>' + esc(config.strings.youHave) + '</h3><ul>' + rows + '</ul>' : '')
                + '<dl>'
                + line(config.strings.total, money(result.totalAssets != null ? result.totalAssets : result.total_assets), false)
                + line(config.strings.deductible, money(result.deductible != null ? result.deductible : result.liabilities), false)
                + line(config.strings.net, money(result.net), false)
                + line(config.strings.zakat + ' (' + esc(config.rateLabel) + '%)', money(result.zakat), true)
                + '</dl>' + note + (current && current.type === 'done' ? '<p class="ape-zakat__disclaimer">' + esc(config.strings.disclaimer) + '</p>' : '');
            Array.prototype.forEach.call(box.querySelectorAll('[data-edit]'), function (button) {
                button.addEventListener('click', function () {
                    var key = button.getAttribute('data-edit');
                    var index = steps().findIndex(function (step) {
                        return step.type === 'asset' && step.key === key;
                    });
                    if (index >= 0) {
                        state.savedSummary = null;
                        state.step = index;
                        state.panel = 'wizard';
                        render();
                    }
                });
            });
        }

        function line(label, value, total) {
            return '<div class="ape-zakat__line' + (total ? ' is-total' : '') + '"><dt>' + esc(label) + '</dt><dd>' + esc(value) + '</dd></div>';
        }

        function money(value) {
            if (typeof value === 'string') {
                return value;
            }
            return engine.formatMinor(value || 0, config.currency);
        }

        function downloadPdf() {
            var data = state.savedSummary ? null : snapshot();
            if (data && data.invalid) {
                var error = app.querySelector('.ape-zakat__error');
                if (error) {
                    error.textContent = config.strings.invalid;
                }
                return;
            }
            var result = state.savedSummary || resultFrom(data);
            var rows = [];
            if (config.dateLabel) {
                rows.push({ label: config.strings.date, value: config.dateLabel });
            }
            rows.push({ label: config.strings.nisab, value: money(result.nisab) });
            if (state.savedSummary) {
                (result.groups || []).forEach(function (group) {
                    rows.push({ label: group.label, value: group.amount });
                });
            } else {
                config.assets.forEach(function (asset) {
                    if (state.selectedAssets.indexOf(asset.key) === -1 || !result.groups[asset.key]) {
                        return;
                    }
                    rows.push({
                        label: asset.title,
                        value: engine.formatMinor(result.groups[asset.key], config.currency)
                    });
                });
            }
            rows.push({
                label: config.strings.total,
                value: money(result.totalAssets != null ? result.totalAssets : result.total_assets),
                section: true
            });
            rows.push({
                label: config.strings.deductible,
                value: money(result.deductible != null ? result.deductible : result.liabilities)
            });
            rows.push({
                label: config.strings.net,
                value: money(result.net),
                emphasis: true
            });
            rows.push({
                label: config.strings.zakat + ' (' + config.rateLabel + '%)',
                value: money(result.zakat),
                highlight: true
            });
            var notes = [];
            if (result.hawlRequired && result.hawlMet === false) {
                notes.push(config.strings.hawlNote + ' ' + money(result.zakatIfDue));
            } else if (result.nisabMet === false) {
                notes.push(config.strings.belowNisab);
            }
            triggerPdfDownload(buildPdf({
                orgName: config.orgName || '',
                orgAddress: config.orgAddress || '',
                accent: config.accent || '#F16043',
                subtitle: config.strings.pdfSubtitle || 'Zakat Calculation Summary',
                title: config.strings.pdfTitle || 'Your zakat calculation',
                lead: config.strings.doneText || '',
                continued: config.strings.pdfContinued || 'Zakat calculation continued',
                rows: rows,
                notes: notes,
                disclaimer: config.strings.disclaimer || ''
            }));
        }

        function buildPdf(doc) {
            var pages = layoutPdfPages(doc);
            return assemblePdf(pages);
        }

        function layoutPdfPages(doc) {
            var pageWidth = 595;
            var pageHeight = 842;
            var margin = 46;
            var contentWidth = pageWidth - margin * 2;
            var footerTop = 96;
            var colors = {
                text: hexRgb('#4a5568'),
                heading: hexRgb('#2d3748'),
                muted: hexRgb('#666666'),
                line: hexRgb('#e2e8f0'),
                box: hexRgb('#f9fafb'),
                white: hexRgb('#ffffff'),
                accent: hexRgb(doc.accent || '#F16043'),
                highlight: hexRgb('#2d3748')
            };
            var rows = (doc.rows || []).map(function (row) {
                var highlight = !!row.highlight;
                var labelSize = highlight ? 12 : 11;
                var valueSize = highlight ? 16 : (row.emphasis ? 12 : 11);
                var labelWidth = contentWidth - 168;
                var labelLines = wrapPdfText(row.label, labelWidth, labelSize, highlight || row.emphasis);
                var height = Math.max(highlight ? 42 : 34, 16 + labelLines.length * 14);
                return {
                    labelLines: labelLines,
                    value: String(row.value || ''),
                    highlight: highlight,
                    emphasis: !!row.emphasis,
                    section: !!row.section,
                    labelSize: labelSize,
                    valueSize: valueSize,
                    height: height
                };
            });
            var notes = [];
            (doc.notes || []).forEach(function (note) {
                wrapPdfText(note, contentWidth - 8, 10, false).forEach(function (line) {
                    notes.push(line);
                });
            });

            var pages = [];
            var index = 0;
            var noteIndex = 0;
            var first = true;
            while (index < rows.length || noteIndex < notes.length || first) {
                var ops = [];
                var y = pageHeight;
                ops.push(fillRect(0, pageHeight - 8, pageWidth, 8, colors.accent));
                y = pageHeight - 42;
                if (first) {
                    drawRightText(ops, doc.orgName || '', pageWidth - margin, y, 16, true, colors.heading);
                    y -= 16;
                    drawRightText(ops, doc.subtitle || '', pageWidth - margin, y, 10, false, colors.muted);
                    y -= 18;
                    ops.push(strokeLine(margin, y, pageWidth - margin, y, colors.line));
                    y -= 32;
                    drawCenterText(ops, doc.title || '', pageWidth / 2, y, 16, true, colors.heading);
                    y -= 20;
                    wrapPdfText(doc.lead || '', contentWidth - 24, 11, false).forEach(function (line) {
                        drawCenterText(ops, line, pageWidth / 2, y, 11, false, colors.muted);
                        y -= 15;
                    });
                    y -= 10;
                } else {
                    drawRightText(ops, doc.orgName || '', pageWidth - margin, y, 12, true, colors.heading);
                    y -= 16;
                    drawRightText(ops, doc.continued || '', pageWidth - margin, y, 10, false, colors.muted);
                    y -= 18;
                    ops.push(strokeLine(margin, y, pageWidth - margin, y, colors.line));
                    y -= 24;
                }

                var boxTop = y;
                var boxRows = [];
                var boxHeight = 18;
                while (index < rows.length) {
                    var nextHeight = boxHeight + rows[index].height;
                    if (boxTop - nextHeight < footerTop + 28 && boxRows.length) {
                        break;
                    }
                    boxRows.push(rows[index]);
                    boxHeight = nextHeight;
                    index += 1;
                }
                if (boxRows.length) {
                    boxHeight += 10;
                    var boxBottom = boxTop - boxHeight;
                    ops.push(fillRoundRect(margin, boxBottom, contentWidth, boxHeight, 12, colors.box));
                    var rowY = boxTop - 8;
                    boxRows.forEach(function (row, rowIndex) {
                        rowY -= row.height;
                        var textY = rowY + (row.height - (row.highlight ? 16 : 12)) / 2 + 2;
                        var labelColor = row.highlight || row.emphasis ? colors.heading : colors.muted;
                        row.labelLines.forEach(function (line, lineIndex) {
                            drawText(
                                ops,
                                line,
                                margin + 22,
                                textY - lineIndex * 14 + (row.labelLines.length - 1) * 6,
                                row.labelSize,
                                row.highlight || row.emphasis,
                                labelColor
                            );
                        });
                        drawRightText(
                            ops,
                            row.value,
                            pageWidth - margin - 22,
                            textY,
                            row.valueSize,
                            true,
                            row.highlight ? colors.highlight : colors.text
                        );
                        if (rowIndex < boxRows.length - 1) {
                            ops.push(strokeLine(margin + 18, rowY, pageWidth - margin - 18, rowY, colors.line));
                        }
                    });
                    y = boxBottom - 18;
                }

                var lastPage = index >= rows.length;
                if (lastPage) {
                    while (noteIndex < notes.length && y > footerTop + 16) {
                        drawText(ops, notes[noteIndex], margin, y, 10, false, colors.muted);
                        y -= 14;
                        noteIndex += 1;
                    }
                    lastPage = noteIndex >= notes.length;
                }

                if (lastPage) {
                    drawPdfFooter(ops, doc, colors, margin, pageWidth, contentWidth);
                }
                pages.push(ops.join('\n'));
                first = false;
                if (lastPage) {
                    break;
                }
            }
            return pages;
        }

        function drawPdfFooter(ops, doc, colors, margin, pageWidth, contentWidth) {
            var y = 78;
            ops.push(strokeLine(margin, y, pageWidth - margin, y, colors.line));
            y -= 18;
            wrapPdfText(doc.disclaimer || '', contentWidth - 12, 9, false).forEach(function (line) {
                drawCenterText(ops, line, pageWidth / 2, y, 9, false, colors.muted);
                y -= 12;
            });
            if (doc.orgName) {
                y -= 4;
                drawCenterText(ops, doc.orgName, pageWidth / 2, y, 10, true, colors.heading);
                y -= 13;
            }
            if (doc.orgAddress) {
                wrapPdfText(doc.orgAddress, contentWidth - 12, 9, false).forEach(function (line) {
                    drawCenterText(ops, line, pageWidth / 2, y, 9, false, colors.muted);
                    y -= 12;
                });
            }
        }

        function assemblePdf(pageContents) {
            var pageCount = pageContents.length || 1;
            if (!pageContents.length) {
                pageContents = [''];
            }
            var firstPageId = 3;
            var fontRegularId = firstPageId + pageCount * 2;
            var fontBoldId = fontRegularId + 1;
            var kids = [];
            var objects = [];
            objects[0] = '<< /Type /Catalog /Pages 2 0 R >>';
            for (var i = 0; i < pageCount; i += 1) {
                var pageId = firstPageId + i * 2;
                var contentId = pageId + 1;
                var content = pageContents[i] || '';
                kids.push(pageId + ' 0 R');
                objects[pageId - 1] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents '
                    + contentId + ' 0 R /Resources << /Font << /F1 ' + fontRegularId + ' 0 R /F2 ' + fontBoldId + ' 0 R >> >> >>';
                objects[contentId - 1] = '<< /Length ' + content.length + ' >>\nstream\n' + content + '\nendstream';
            }
            objects[1] = '<< /Type /Pages /Kids [' + kids.join(' ') + '] /Count ' + pageCount + ' >>';
            objects[fontRegularId - 1] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
            objects[fontBoldId - 1] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
            var pdf = '%PDF-1.4\n';
            var offsets = [0];
            objects.forEach(function (object, index) {
                offsets.push(pdf.length);
                pdf += (index + 1) + ' 0 obj\n' + object + '\nendobj\n';
            });
            var xref = pdf.length;
            pdf += 'xref\n0 ' + (objects.length + 1) + '\n0000000000 65535 f \n';
            offsets.slice(1).forEach(function (offset) {
                pdf += String(offset).padStart(10, '0') + ' 00000 n \n';
            });
            pdf += 'trailer\n<< /Size ' + (objects.length + 1) + ' /Root 1 0 R >>\nstartxref\n' + xref + '\n%%EOF';
            return pdf;
        }

        function wrapPdfText(text, maxWidth, size, bold) {
            var words = String(text || '').split(/\s+/);
            var lines = [];
            var current = '';
            words.forEach(function (word) {
                var next = current ? current + ' ' + word : word;
                if (pdfTextWidth(next, size, bold) > maxWidth && current) {
                    lines.push(current);
                    current = word;
                    return;
                }
                current = next;
            });
            if (current || !lines.length) {
                lines.push(current);
            }
            return lines;
        }

        function pdfTextWidth(text, size, bold) {
            var table = bold ? PDF_HELVETICA_BOLD : PDF_HELVETICA;
            var encoded = toWinAnsi(text);
            var width = 0;
            for (var i = 0; i < encoded.length; i += 1) {
                var code = encoded.charCodeAt(i);
                width += (table[code] || 500) * size / 1000;
            }
            return width;
        }

        function hexRgb(hex) {
            var value = String(hex || '').replace('#', '');
            if (value.length === 3) {
                value = value.charAt(0) + value.charAt(0) + value.charAt(1) + value.charAt(1) + value.charAt(2) + value.charAt(2);
            }
            if (!/^[0-9a-fA-F]{6}$/.test(value)) {
                value = '4a5568';
            }
            var number = parseInt(value, 16);
            return [
                ((number >> 16) & 255) / 255,
                ((number >> 8) & 255) / 255,
                (number & 255) / 255
            ];
        }

        function rgbOp(color, stroke) {
            return color[0].toFixed(3) + ' ' + color[1].toFixed(3) + ' ' + color[2].toFixed(3) + (stroke ? ' RG' : ' rg');
        }

        function fillRect(x, y, w, h, color) {
            return rgbOp(color) + '\n' + x.toFixed(2) + ' ' + y.toFixed(2) + ' ' + w.toFixed(2) + ' ' + h.toFixed(2) + ' re f';
        }

        function fillRoundRect(x, y, w, h, r, color) {
            return rgbOp(color) + '\n' + roundRectPath(x, y, w, h, r) + '\nf';
        }

        function roundRectPath(x, y, w, h, r) {
            var radius = Math.min(r, w / 2, h / 2);
            var c = radius * 0.5522847498;
            return [
                (x + radius).toFixed(2) + ' ' + y.toFixed(2) + ' m',
                (x + w - radius).toFixed(2) + ' ' + y.toFixed(2) + ' l',
                (x + w - radius + c).toFixed(2) + ' ' + y.toFixed(2) + ' ' + (x + w).toFixed(2) + ' ' + (y + radius - c).toFixed(2) + ' ' + (x + w).toFixed(2) + ' ' + (y + radius).toFixed(2) + ' c',
                (x + w).toFixed(2) + ' ' + (y + h - radius).toFixed(2) + ' l',
                (x + w).toFixed(2) + ' ' + (y + h - radius + c).toFixed(2) + ' ' + (x + w - radius + c).toFixed(2) + ' ' + (y + h).toFixed(2) + ' ' + (x + w - radius).toFixed(2) + ' ' + (y + h).toFixed(2) + ' c',
                (x + radius).toFixed(2) + ' ' + (y + h).toFixed(2) + ' l',
                (x + radius - c).toFixed(2) + ' ' + (y + h).toFixed(2) + ' ' + x.toFixed(2) + ' ' + (y + h - radius + c).toFixed(2) + ' ' + x.toFixed(2) + ' ' + (y + h - radius).toFixed(2) + ' c',
                x.toFixed(2) + ' ' + (y + radius).toFixed(2) + ' l',
                x.toFixed(2) + ' ' + (y + radius - c).toFixed(2) + ' ' + (x + radius - c).toFixed(2) + ' ' + y.toFixed(2) + ' ' + (x + radius).toFixed(2) + ' ' + y.toFixed(2) + ' c',
                'h'
            ].join('\n');
        }

        function strokeLine(x1, y1, x2, y2, color) {
            return rgbOp(color, true) + '\n0.8 w\n' + x1.toFixed(2) + ' ' + y1.toFixed(2) + ' m ' + x2.toFixed(2) + ' ' + y2.toFixed(2) + ' l S';
        }

        function drawText(ops, text, x, y, size, bold, color) {
            ops.push('BT');
            ops.push(rgbOp(color));
            ops.push('/' + (bold ? 'F2' : 'F1') + ' ' + size + ' Tf');
            ops.push(x.toFixed(2) + ' ' + y.toFixed(2) + ' Td');
            ops.push('(' + pdfEscape(text) + ') Tj');
            ops.push('ET');
        }

        function drawRightText(ops, text, right, y, size, bold, color) {
            drawText(ops, text, right - pdfTextWidth(text, size, bold), y, size, bold, color);
        }

        function drawCenterText(ops, text, center, y, size, bold, color) {
            drawText(ops, text, center - pdfTextWidth(text, size, bold) / 2, y, size, bold, color);
        }

        var PDF_HELVETICA = {
            32: 278, 33: 278, 34: 355, 35: 556, 36: 556, 37: 889, 38: 667, 39: 191, 40: 333, 41: 333,
            42: 389, 43: 584, 44: 278, 45: 333, 46: 278, 47: 278, 48: 556, 49: 556, 50: 556, 51: 556,
            52: 556, 53: 556, 54: 556, 55: 556, 56: 556, 57: 556, 58: 278, 59: 278, 60: 584, 61: 584,
            62: 584, 63: 556, 64: 1015, 65: 667, 66: 667, 67: 722, 68: 722, 69: 667, 70: 611, 71: 778,
            72: 722, 73: 278, 74: 500, 75: 667, 76: 556, 77: 833, 78: 722, 79: 778, 80: 667, 81: 778,
            82: 722, 83: 667, 84: 611, 85: 722, 86: 667, 87: 944, 88: 667, 89: 667, 90: 611, 91: 278,
            92: 278, 93: 278, 94: 469, 95: 556, 96: 333, 97: 556, 98: 556, 99: 500, 100: 556, 101: 556,
            102: 278, 103: 556, 104: 556, 105: 222, 106: 222, 107: 500, 108: 222, 109: 833, 110: 556,
            111: 556, 112: 556, 113: 556, 114: 333, 115: 500, 116: 278, 117: 556, 118: 500, 119: 722,
            120: 500, 121: 500, 122: 500, 123: 334, 124: 260, 125: 334, 126: 584, 163: 556
        };

        var PDF_HELVETICA_BOLD = {
            32: 278, 33: 333, 34: 474, 35: 556, 36: 556, 37: 889, 38: 722, 39: 238, 40: 333, 41: 333,
            42: 389, 43: 584, 44: 278, 45: 333, 46: 278, 47: 278, 48: 556, 49: 556, 50: 556, 51: 556,
            52: 556, 53: 556, 54: 556, 55: 556, 56: 556, 57: 556, 58: 333, 59: 333, 60: 584, 61: 584,
            62: 584, 63: 611, 64: 975, 65: 722, 66: 722, 67: 722, 68: 722, 69: 667, 70: 611, 71: 778,
            72: 722, 73: 278, 74: 556, 75: 722, 76: 611, 77: 833, 78: 722, 79: 778, 80: 667, 81: 778,
            82: 722, 83: 667, 84: 611, 85: 722, 86: 667, 87: 944, 88: 667, 89: 667, 90: 611, 91: 333,
            92: 278, 93: 333, 94: 584, 95: 556, 96: 333, 97: 556, 98: 611, 99: 556, 100: 611, 101: 556,
            102: 333, 103: 611, 104: 611, 105: 278, 106: 278, 107: 556, 108: 278, 109: 889, 110: 611,
            111: 611, 112: 611, 113: 611, 114: 389, 115: 556, 116: 333, 117: 611, 118: 556, 119: 778,
            120: 556, 121: 556, 122: 500, 123: 389, 124: 280, 125: 389, 126: 584, 163: 556
        };

        function pdfEscape(text) {
            return toWinAnsi(text).replace(/\\/g, '\\\\').replace(/\(/g, '\\(').replace(/\)/g, '\\)');
        }

        function toWinAnsi(text) {
            return String(text || '')
                .replace(/\u00a3/g, '\xA3')
                .replace(/\u20ac/g, 'EUR ')
                .replace(/[\u2018\u2019]/g, "'")
                .replace(/[\u201c\u201d]/g, '"')
                .replace(/[\u2013\u2014]/g, '-')
                .replace(/[^\x09\x0A\x0D\x20-\x7E\xA3]/g, '?');
        }

        function triggerPdfDownload(pdf) {
            var bytes = new Uint8Array(pdf.length);
            for (var i = 0; i < pdf.length; i++) {
                bytes[i] = pdf.charCodeAt(i) & 255;
            }
            var blob = new Blob([bytes], { type: 'application/pdf' });
            var url = URL.createObjectURL(blob);
            var link = document.createElement('a');
            link.href = url;
            link.download = 'zakat-calculation.pdf';
            document.body.appendChild(link);
            link.click();
            link.remove();
            setTimeout(function () {
                URL.revokeObjectURL(url);
            }, 1000);
        }

        function save(form) {
            var data = snapshot();
            var error = app.querySelector('.ape-zakat__error');
            if (data.invalid) {
                error.textContent = config.strings.invalid;
                return;
            }
            var button = form.querySelector('button[type="submit"]');
            button.disabled = true;
            button.textContent = config.strings.saving;
            var payload = {
                nonce: config.nonce,
                email: form.email ? form.email.value : '',
                marketing_consent: !!(form.marketing && form.marketing.checked),
                company: form.elements.apezk_hp ? form.elements.apezk_hp.value : '',
                page_url: config.pageUrl,
                hawl_met: true,
                lines: data.lines.map(wireLine),
                debts: data.debts.map(wireDebt)
            };
            fetch(config.restUrl + 'calculations', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            }).then(function (response) {
                return response.json().then(function (body) {
                    return { ok: response.ok, body: body };
                });
            }).then(function (result) {
                button.disabled = false;
                if (!result.ok) {
                    error.textContent = (result.body && result.body.message) || config.strings.invalid;
                    button.textContent = config.strings.save;
                    return;
                }
                state.message = result.body.message || '';
                state.token = result.body.token || '';
                state.panel = 'kept';
                if (result.body.summary) {
                    state.savedSummary = normalizeSaved(result.body.summary);
                }
                render();
            }).catch(function () {
                button.disabled = false;
                button.textContent = config.strings.save;
                error.textContent = config.strings.invalid;
            });
        }

        function wireLine(line) {
            var item = { group: line.group, bucket: line.bucket };
            if (line.mode) {
                item.mode = line.mode;
                item.purity = line.purity;
                item.grams = line.grams || '';
                item.amount = line.amountText || '';
                return item;
            }
            if (line.bucket === 'defined') {
                item.index = line.index;
            }
            item.amount = line.amountText || '';
            return item;
        }

        function wireDebt(debt) {
            var item = { group: debt.group, bucket: debt.bucket, amount: debt.amountText || '' };
            if (debt.bucket === 'defined') {
                item.index = debt.index;
            }
            return item;
        }

        function retrieve(token) {
            app.innerHTML = '<div class="ape-zakat__card"><p class="ape-zakat__help">' + esc(config.strings.saving) + '</p></div>';
            fetch(config.restUrl + 'calculations/retrieve', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ nonce: config.nonce, token: token })
            }).then(function (response) {
                return response.json().then(function (body) {
                    return { ok: response.ok, body: body };
                });
            }).then(function (result) {
                if (!result.ok || !result.body.summary) {
                    app.innerHTML = '<div class="ape-zakat__card"><p class="ape-zakat__error">' + esc((result.body && result.body.message) || config.strings.invalid) + '</p></div>';
                    return;
                }
                state.panel = 'retrieved';
                state.savedSummary = normalizeSaved(result.body.summary);
                state.step = steps().length - 1;
                render();
            }).catch(function () {
                app.innerHTML = '<div class="ape-zakat__card"><p class="ape-zakat__error">' + esc(config.strings.invalid) + '</p></div>';
            });
        }

        function normalizeSaved(summary) {
            return {
                groups: summary.groups || [],
                totalAssets: summary.total_assets,
                deductible: summary.liabilities,
                net: summary.net,
                nisab: summary.nisab,
                zakat: summary.zakat,
                zakatIfDue: summary.zakat_if_due,
                hawlRequired: summary.hawl_required,
                hawlMet: summary.hawl_met,
                nisabMet: summary.nisab_met
            };
        }

        function ordered(keys, catalog) {
            return catalog.map(function (item) {
                return item.key;
            }).filter(function (key) {
                return keys.indexOf(key) !== -1;
            });
        }

        function find(list, key) {
            for (var i = 0; i < list.length; i += 1) {
                if (list[i].key === key) {
                    return list[i];
                }
            }
            return null;
        }

        function readHash() {
            var match = window.location.hash.match(/^#apezk=([a-f0-9]{64})$/i);
            return match ? match[1] : '';
        }

        function esc(value) {
            return String(value == null ? '' : value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }
    }
}());
