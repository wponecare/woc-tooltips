=== WOC Tooltips ===
Tags: tooltips, glossary, contextual help, accessibility
Tested up to: 7.2
Stable tag: 1.0.8
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Customizable contextual tooltips and an optional searchable A–Z glossary from a single library of definitions.

== Description ==

WOC Tooltips, developed by WPOneCare, helps readers understand unfamiliar terms without leaving the page. Maintain one library of definitions for contextual tooltips and an optional searchable glossary. All included features and styling controls are free.

= Contextual tooltips =

* Automatic keyword and phrase matching, with optional first-occurrence and case-sensitive matching.
* Control placement by post type, individual page, HTML element and CSS class.
* Hover or click activation, with keyboard and touch interactions.
* Top, bottom, right and automatic positioning, with viewport-aware fallback.
* Seven design presets, customizable colors, typography, spacing, borders, arrows and mobile appearance.
* Live appearance preview and saved preset selection.

= Optional A–Z glossary =

* Alphabetical filtering and live search across terms and definitions.
* Optional Load More pagination with configurable initial and subsequent definition counts. All definitions remain in the original HTML.
* List or grid layouts, independent design presets, configurable navigation and search colors, and independent title and description typography.
* Per-term glossary visibility.
* Create a glossary page from the settings or insert the `[woc_glossary]` shortcode into a page of your choice.

= Import and export =

* CSV template, import and export under Tooltips > Import / Export.
* Skip duplicate terms or update existing entries.
* Import completion summary with added, updated, skipped and failed record counts.

== Installation ==

1. Install WOC Tooltips through Plugins > Add New, or upload the plugin ZIP through Upload Plugin.
2. Activate the plugin.
3. Add or import tooltip definitions from the Tooltips administration menu.
4. Configure display and appearance settings and enable automatic tooltips.
5. Optionally create a glossary page under Tooltips > Glossary, or insert `[woc_glossary]` into a page.

== Frequently Asked Questions ==

= Is a paid version required? =

No. All features included in this release are free.

= Do I need to create a glossary page? =

No. Contextual tooltips work independently of the optional glossary.

= Can I change the appearance? =

Yes. Tooltip and glossary design presets can be chosen independently. Apply a preset, customize the settings, and save your changes.

= How do I exclude specific content? =

Wrap content in `[woc_tooltip_exclude]...[/woc_tooltip_exclude]` or apply the `no-tooltips` CSS class to a container.

= Are legacy exclusion shortcodes supported? =

Yes. `[glossary_exclude]...[/glossary_exclude]` is supported when no other plugin has registered that shortcode.

= Can I move my definitions to another website? =

Yes. Export the published definitions to CSV and import them on another installation. Appearance settings are managed separately.

== Changelog ==

= 1.0.8 =
* Exclude password-protected definitions from contextual tooltips, reinforce glossary visibility checks, and rebuild the definition cache.
* Ensure the definition cache is invalidated after permanent deletion.

= 1.0.7 =
* Added a tooltip overview with real library counts, recent activity and configuration status.
* Styled the native definition editor and CSV import/export workspace to match the Resource Center.

= 1.0.6 =
* Refreshed the Settings, Appearance and Glossary administration workspaces using the Resource Center design system. Existing fields, presets and frontend behavior remain unchanged.

= 1.0.5 =
* Organize tooltip settings, appearance and glossary controls into accessible admin tabs.
* Preserve existing settings, presets and live previews across tabs.

= 1.0.4 =

* Add independent mobile glossary pagination counts and responsive Load More button styling.

= 1.0.3 =

* Add configurable glossary Load More pagination and visible/matching definition counts.
* Search and alphabetical filtering continue to cover the full glossary.
* Preserve existing glossary designs, tooltip functionality and private definition records.

= 1.0.1 =
* Add independent glossary title and description font sizes and description line height with live preview and preset integration.
* Use the native WordPress color picker for glossary colors, including HEX entry.
* Preserve saved glossary colors and existing typography until changed.

= 1.0.0 =
* First public release, based on the tested 0.2.7 development build.
* Finalize release metadata and user documentation.


= 0.2.7 =
* Add right-side tooltip placement with automatic vertical fallback when horizontal space is limited.

= 0.2.6 =
* Remember the last applied tooltip and glossary presets independently after saving.

= 0.2.5 =
* Add independent tooltip and glossary appearance presets with previews.
* Add independent glossary search field styling.

= 0.2.4 =
* Added persistent import completion feedback, result counts, and an importing button state.

= 0.2.3 =
* Standardized the plugin directory, filename and translation domain to woc-tooltips.
* Improved glossary page selection escaping and admin notices.
* Explicitly verify the importer nonce and respect query filters.
* Existing tooltip records and settings are unchanged.

= 0.2.2 =
* Added CSV import, export and template download.

= 0.2.1 =
* Add optional glossary page setup with automatic shortcode insertion, page assignment, and edit/view links.
* Preserve existing pages and settings.

= 0.2.0 =
* Adopt WOC public product branding.
* Add searchable A–Z glossary shortcode, independent color settings, and term visibility controls.

= 0.1.9 =
* Add GPL license declarations and standard readme metadata.
* Escape the settings identifier at the point of output in the appearance preview.
* Add a native tooltip exclusion shortcode and retain legacy compatibility.
* Update exclusion documentation without changing existing settings or definitions.

= 0.1.8 =
* Normalize stored tooltip titles and rendered matches consistently.
* Support literal, named and numeric ampersands in tooltip phrases.
* Preserve existing settings and tooltip definitions.

= 0.1.7 =
* Improve tooltip stacking relative to sticky headers.
* Add hover and click activation settings, including keyboard and touch interactions.
