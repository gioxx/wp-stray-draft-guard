# Stray Draft Guard

[Italiano](README.it.md)

A WordPress plugin that keeps unpublished posts sharing a slug with a published one off your public pages.

WordPress does not make the slug of a draft unique. For a single post or page looked up by its slug, it loads every post with that slug and checks the status of the first one only. So when a draft (or a pending or scheduled post) has the same slug as a published post:

- the draft is printed below the published post, after its comments, readable by anyone;
- or, if the draft has a newer date, visitors get a 404 instead of the published post.

A typical source is a Rewrite & Republish copy made with Yoast Duplicate Post that picked up the original slug.

## What it does

- On single views, unpublished posts are dropped from the results whenever a published post with the same slug is there (`posts_results`, before WordPress checks the first post's status). Previews are left alone.
- A Site Health check lists the unpublished posts that share a slug with a published post.
- No settings, no stored data, no content changes.

## Developers

`stray_draft_guard_enabled` decides whether a query is cleaned:

```php
add_filter( 'stray_draft_guard_enabled', function ( $enabled, $query ) {
	return $enabled;
}, 10, 2 );
```

## Installation

From the [releases](https://github.com/gioxx/wp-stray-draft-guard/releases) page download `stray-draft-guard-<version>.zip` and upload it from **Plugins > Add New > Upload Plugin**. The fix works as soon as the plugin is active; Tools > Site Health shows whether any post is affected.

Updates from GitHub work with [Git Updater](https://git-updater.com/).

## Requirements

WordPress 5.2 or later, PHP 7.4 or later.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

More plugins: [wordpress.gxware.org](https://wordpress.gxware.org/)
