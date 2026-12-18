=== Ape Zakat Calculator ===
Contributors: codeape
Requires at least: 5.8
Requires PHP: 8.1
Requires Plugins: ape-donate
Stable tag: 1.0.0
License: GPLv2 or later

Multi-step zakat calculator for Ape Donate.

== Description ==

Place `[ape_zakat_calculator]` on a page. Visitors choose what they own and what they owe. The calculator applies the eligibility percentages, nisab, and lunar-year question from Zakat Calculator settings.

Nothing is stored unless the visitor chooses Save and, when email is enabled, provides an address. Marketing consent is a separate checkbox.

A different `currency` shortcode value is ignored when it does not match the currency in settings, so nisab is not shown in the wrong currency. `theme="default"` is the only theme.

== Installation ==

1. Install and activate Ape Donate.
2. Activate Ape Zakat Calculator.
3. Open Ape Donate → Zakat Calculator and enter a gold or silver price, or a manual nisab.
4. Add the shortcode to a page.

== Changelog ==

= 1.0.0 =
* First release.
