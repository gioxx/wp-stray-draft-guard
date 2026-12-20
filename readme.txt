=== Stray Draft Guard ===
Contributors: gioxx
Tags: drafts, slug, privacy, rewrite and republish, site health
Requires at least: 5.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Keeps unpublished posts that share a slug with a published one off your public pages, and lists them in Site Health.

== Description ==

WordPress does not make the slug of a draft unique. When a draft, a pending post or a scheduled post ends up with the same slug as a published post of the same type, the public page of that post can go wrong in two ways:

* The unpublished post is printed below the published one, after its comments, readable by anyone.
* If the unpublished post has a newer date, visitors get a 404 instead of the published post.

This happens because, for a single post or page looked up by its slug, WordPress loads every post with that slug and checks the status of the first one only.

A common way to get there is a "Rewrite & Republish" copy made with Yoast Duplicate Post: the copy stays a draft while you work on it, and it can pick up the original slug, for example from SEO plugin fields copied along with it. Duplicating a post by hand and keeping its slug has the same effect.

Stray Draft Guard fixes it with no settings:

* On a single post or page, unpublished posts are dropped from the results whenever a published post with the same slug is there. Visitors see the published post only, editors too.
* Previews are not touched: you can still preview your drafts as usual.
* A Site Health check (Tools > Site Health) lists the unpublished posts that share a slug with a published one, so you can give them their own slug, publish them or delete them.

The plugin changes no content and stores no data.

== Installation ==

1. Install the plugin from Plugins > Add New, or upload the `stray-draft-guard` folder to `wp-content/plugins/`.
2. Activate it. The fix works right away.
3. Open Tools > Site Health to see whether any post is affected.

== Frequently Asked Questions ==

= Does it change my posts or their slugs? =

No. It only changes which posts a single page shows. Use the Site Health list to fix the slugs yourself.

= Does it work with Yoast Duplicate Post? =

Yes. Rewrite & Republish copies stay out of the published page while you edit them. When you republish, Duplicate Post merges the copy into the original as usual.

= Does it work with page caching? =

Yes, but pages cached before you activated the plugin may still show the unpublished post. Clear the cache once after activation.

= Can I turn it off for a specific query? =

Return false from the `stray_draft_guard_enabled` filter, which receives the default (true) and the WP_Query.

== Screenshots ==

1. Tools > Site Health: the check lists an unpublished Rewrite & Republish copy that shares its slug with the published post.

== Changelog ==

= 1.0.1 =
* "View on GitHub" and "More plugins by Gioxx" links on the Plugins screen.

= 1.0.0 =
* First release: unpublished posts that share a slug with a published post are dropped from single views, and a Site Health check lists them.
