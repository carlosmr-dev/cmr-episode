=== Simple Podcast Importer ===
Contributors: carlosmr96
Donate link: https://www.paypal.me/carlosmr96/5
Tags: podcast, rss, audio
Requires at least: 6.0
Tested up to: 7.2
Stable tag: 1.0.1
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Preview and import selected podcast episodes from a public RSS feed.

== Description ==

Settings > Podcast RSS. Supply an HTTPS RSS 2.0 URL with MP3 enclosures, preview up to 50 complete items within the first 2 MB, then import selected drafts. Repeat imports skip matching GUIDs or audio URLs. Existing posts are never overwritten.

== External services ==

Only fetch authorized public feeds. The server contacts the supplied host and playback contacts the audio provider. Review their privacy terms and obtain consent if required. No scheduled requests. The site operator selects the provider. The preview stores episode metadata for up to 15 minutes. Requires SimpleXML. Use [cmr_episodes] on a page. Optional topic (taxonomy slug) and limit (1–50, default 12).

== Installation ==

1. Upload the individual ZIP under Plugins > Add New on a staging site.
2. Activate the plugin. See Description for usage.

== Frequently Asked Questions ==

= What happens when I deactivate the plugin? =

Your content and settings are retained. Remove any shortcodes from published pages before deactivation.

= Can I use this on a multisite network? =

This version is intended for individual sites. Network-wide activation is not supported.

== Changelog ==

= 1.0.1 =
* Use native translation discovery on WordPress 6.8 and later.
* Validate public filters through WordPress and avoid full result counts for pagination.
* Skip sorting when checking for an existing episode.

= 1.0.0 =
* First release. Includes English and Spanish interface strings.
