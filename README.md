# WOC Tooltips

**Contextual tooltips and searchable A–Z glossaries for WordPress.**

Developed and maintained by [WPOneCare](https://www.wponecare.com/).

WOC Tooltips helps readers understand unfamiliar terms without leaving the page. Manage one library of definitions for automatic contextual tooltips and an optional searchable glossary. All included features are free.

## Features

- Automatic keyword and phrase matching with first-occurrence and case-sensitive options.
- Display controls by post type, individual page, HTML element and CSS class.
- Hover and click activation with keyboard and touch interaction.
- Top, bottom, right and automatic placement, with viewport-aware fallback.
- Independent tooltip and glossary design presets, live previews and customizable colors, typography, borders and spacing.
- Optional searchable A–Z glossary with list or grid layout, per-term visibility and responsive Load More controls.
- CSV import and export, including a downloadable template and duplicate handling.
- Administration overview with library counts, recent activity and configuration status.

## Installation

1. Download the installable plugin ZIP from the [Releases page](https://github.com/wponecare/woc-tooltips/releases) when a release is available.
2. In WordPress, go to **Plugins → Add New → Upload Plugin**.
3. Upload the ZIP, install and activate WOC Tooltips.
4. Open **Tooltips** in the WordPress administration menu.
5. Add or import definitions, enable automatic tooltips and configure display and appearance.

Alternatively, developers can clone this repository into the `wp-content/plugins/woc-tooltips` directory in a local WordPress installation.

## Optional glossary

Create or select a glossary page under **Tooltips → Glossary**, or add the following shortcode to a page:

```text
[woc_glossary]
```

## Excluding content

Use the exclusion shortcode to skip matching within specific content:

```text
[woc_tooltip_exclude]Content without automatic tooltips.[/woc_tooltip_exclude]
```

You can also apply the `no-tooltips` CSS class to a container.

## Documentation and support

- [Installation and configuration guide](https://www.wponecare.com/resource-center/how-to-install-and-configure-woc-tooltips/)
- [WPOneCare website](https://www.wponecare.com/)
- [Bug reports and feature requests](https://github.com/wponecare/woc-tooltips/issues)
- [Release history](CHANGELOG.md)

Please do not include customer data, credentials or confidential details in public issues. Report security concerns privately as described in [SECURITY.md](SECURITY.md).

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for information about proposing changes.

## License

WOC Tooltips is licensed under the GNU General Public License, version 2 or later (GPL-2.0-or-later). See [LICENSE.txt](LICENSE.txt).

---

**WPOneCare** — Powered by AI. Guided by Expertise.
