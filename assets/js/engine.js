(function (root) {
    'use strict';

    function clampDecimals(decimals) {
        decimals = parseInt(decimals, 10) || 0;
        if (decimals < 0) {
            return 0;
        }
        if (decimals > 4) {
            return 4;
        }
        return decimals;
    }

    function parse(raw, format) {
        raw = String(raw == null ? '' : raw).trim();
        if (raw === '') {
            return 0;
        }
        if (raw.indexOf('-') !== -1 || raw.indexOf('+') !== -1) {
            return null;
        }

        var decimals = clampDecimals(format.places);
        var thousand = format.thousand || '';
        var decimal = format.decimal || '.';
        if (thousand && thousand !== decimal) {
            raw = raw.split(thousand).join('');
        }
        if (decimal !== '.') {
            raw = raw.split(decimal).join('.');
        }
        if (!/^\d+(\.\d+)?$/.test(raw)) {
            return null;
        }

        var parts = raw.split('.');
        if (parts[0].length > 12) {
            return null;
        }

        var whole = parseInt(parts[0], 10);
        var frac = parts[1] || '';
        var factor = Math.pow(10, decimals);

        if (decimals === 0) {
            var minorOnly = whole;
            var roundDigit = frac === '' ? 0 : parseInt(frac.charAt(0), 10);
            if (roundDigit >= 5) {
                minorOnly += 1;
            }
            return minorOnly;
        }

        if (frac.length <= decimals) {
            frac = (frac + '0000').slice(0, decimals);
            return (whole * factor) + parseInt(frac, 10);
        }

        var keep = frac.slice(0, decimals);
        var next = parseInt(frac.charAt(decimals), 10);
        var minor = (whole * factor) + parseInt(keep, 10);
        if (next >= 5) {
            minor += 1;
        }
        return minor;
    }

    function mulDivRound(amount, numerator, denominator) {
        if (!denominator || !amount || !numerator) {
            return 0;
        }
        var negative = (amount < 0) !== (numerator < 0);
        amount = Math.abs(amount);
        numerator = Math.abs(numerator);
        var result = Math.floor((amount * numerator + Math.floor(denominator / 2)) / denominator);
        return negative ? -result : result;
    }

    function metalValue(milligrams, purity, purityBase, priceMinor) {
        if (milligrams <= 0 || purity <= 0 || purityBase <= 0 || priceMinor <= 0) {
            return 0;
        }
        if (purity > purityBase) {
            purity = purityBase;
        }
        return mulDivRound(milligrams, purity * priceMinor, 1000 * purityBase);
    }

    function calculate(input) {
        var groups = {};
        var totalAssets = 0;
        (input.lines || []).forEach(function (line) {
            var included = mulDivRound(Math.max(0, line.amount || 0), Math.max(0, line.percent || 0), 10000);
            var group = line.group || 'other';
            groups[group] = (groups[group] || 0) + included;
            totalAssets += included;
        });

        var deductible = 0;
        (input.debts || []).forEach(function (debt) {
            if (!debt.deductible) {
                return;
            }
            deductible += Math.max(0, debt.amount || 0);
        });

        var net = Math.max(0, totalAssets - deductible);
        var nisab = Math.max(0, input.nisab || 0);
        var rate = Math.max(0, input.rateHundredths || 0);
        var hawlRequired = !!input.hawlRequired;
        var hawlMet = input.hawlMet !== false;
        var nisabMet = nisab > 0 && net >= nisab;
        var ifDue = nisabMet ? mulDivRound(net, rate, 10000) : 0;

        return {
            groups: groups,
            totalAssets: totalAssets,
            deductible: deductible,
            net: net,
            nisab: nisab,
            nisabMet: nisabMet,
            hawlRequired: hawlRequired,
            hawlMet: hawlMet,
            zakatIfDue: ifDue,
            zakat: hawlRequired && !hawlMet ? 0 : ifDue
        };
    }

    function formatMinor(minor, format) {
        var decimals = clampDecimals(format.places);
        var negative = minor < 0;
        minor = Math.abs(minor);
        var factor = decimals > 0 ? Math.pow(10, decimals) : 1;
        var whole = decimals > 0 ? Math.floor(minor / factor) : minor;
        var fraction = decimals > 0 ? String(minor % factor).padStart(decimals, '0') : '';
        var thousand = format.thousand || '';
        var decimal = format.decimal || '.';
        var wholeText = String(whole);
        if (thousand && thousand !== decimal) {
            wholeText = wholeText.replace(/\B(?=(\d{3})+(?!\d))/g, thousand);
        }
        var body = decimals > 0 ? wholeText + decimal + fraction : wholeText;
        if (negative) {
            body = '-' + body;
        }
        if (!format.symbol) {
            return body;
        }
        return format.position === 'after' ? body + format.symbol : format.symbol + body;
    }

    root.ApeZakatEngine = {
        parse: parse,
        metalValue: metalValue,
        calculate: calculate,
        formatMinor: formatMinor
    };
}(window));
