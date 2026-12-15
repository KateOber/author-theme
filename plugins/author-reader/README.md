# Author Reader — reader achievements (0.3.0)

This companion plugin is intentionally separate from the theme. It creates four versioned WordPress database tables using the site's configured prefix. Progress, chapter bookmarks and achievements are active. The event table is reserved for later analytics and no analytics events are recorded in it yet.

## Install and configure

1. Test on a staging copy and back up the database. Copy or ZIP **this `author-reader` directory** and install it under `wp-content/plugins/author-reader/` (Plugins → Add New Plugin → Upload Plugin if using a ZIP). Activate it in the site's Plugins screen. Network activation is not supported.
2. Install the matching author-theme changes. The existing theme-only deployment excludes the plugin directory and does not install or activate it. If the plugin is inactive, the theme still works.
3. Enable Remember my place on a public chapter. Guests save locally in the browser; signed-in readers sync with WordPress. Automatic position is approximate; Mark as read is explicitly reader-reported. The browser stores a saving preference per account/browser; turning saving off stops new writes, and My Library can clear server history. Clearing browser site data removes guest data. No new guest analytics identifiers are created.
4. Exclude authenticated chapter pages, /my-library/, and /wp-json/author-reader/v1/* from any page/CDN cache. Ensure WP's logged-in cookies bypass caching. Never serve cached REST nonces or personal pages to other users.
5. Protected, draft, private and hidden non-preview chapters and protected parent books are not tracked. External-book public previews are tracked as chapters, not completed books. No book completion is inferred.
6. Review the suggested privacy policy text in Settings → Privacy, including the separate analytics consent policy. Progress is saved until erased or the account is deleted. Use WordPress Tools → Export/Erase Personal Data for progress and bookmarks. Keep a backup before uninstalling; deactivation intentionally preserves data. Review a retention schedule before enabling future analytics event collection.

## GA4 (separate, requires site and Google access)

In WordPress Plugins, install and activate Site Kit by Google. Connect the site using the Google account that owns the GA4 property. Connect Analytics in Site Kit → Settings → Connect More Services; create or select the web property/data stream for the site's real URL. Check for an existing Google tag before enabling Site Kit's tag to avoid duplicates. Configure consent and logged-in/admin exclusion as appropriate, then verify a consented, signed-out test visit in GA4 Realtime. Do not send personal reading progress, WP user IDs, names, emails, or manuscript text to Google. This plugin does not inject a Google tag or send GA events.

## Staging test checklist

- Activate, verify four tables, reactivate and verify data retained.
- Guest: public chapter accessible without registration; no progress before opt-in; enable, scroll, reload, resume; disable and clear local data.
- Logged-in: save and check My Library; sign in on a second device, use Resume; verify another user cannot access or mutate the first account's data.
- REST: unauthenticated or invalid nonce denied; out-of-range payload rejected; private/draft/password/non-preview chapters denied; no client-supplied user ID honored.
- Mobile: controls and resume remain accessible; comments/navigation still work; hidden tabs do not accrue active time; mark as read is distinct from scroll depth.
- Clear progress, export/erase personal data and delete a test account.
- Confirm site caches don't expose private responses or stale nonces; check browser console, PHP error logs and DB permissions.
- Verify GA Realtime separately after consent and setup.

Limitations: active seconds and scroll position are estimates, not verified reading. Concurrent devices use last received position, and a failed/unloaded network request may lose the latest save. Position can shift after manuscript edits. No guest-to-account import, public profiles, passage bookmarks, book-completion awards, or custom analytics dashboard in this release.

## Updating from 0.1.x

Upload the complete 0.2.0 ZIP in WordPress and choose Replace current with uploaded. Keep the plugin active. No table migration is required. Include assets/bookmarks.js. Test Bookmark chapter with progress disabled, reload, open from My Library, remove the last entry and check the empty state. Clearing progress keeps bookmarks. Guests can sign in and return to the chapter. Only chapter-level records (paragraph zero) are used.

## Earlier progress changes

Replace the complete installed author-reader directory (including assets/progress.css, assets/progress.js and author-reader.php); do not uninstall or delete the database tables. The schema is unchanged. Clear browser and host/CDN caches. The matching theme update styles the paragraph comment toggle. The visible chapter depth meter does not require saving consent and does not imply completion. Signed-in saving remains opt-in per browser; an authorization/load error is shown rather than silently falling back to another user's local data. If the server returns an error, inspect the progress REST request and response in browser developer tools (do not share cookies or nonce values).

## Updating to 0.3.0

Replace the complete installed plugin directory or upload its ZIP and choose Replace current with uploaded. Include achievements.php. No schema change is required. Existing accounts unlock eligible awards upon visiting My Library; new awards are evaluated when marking a chapter read or saving a bookmark. Awards remain after removing bookmarks or clearing progress. WordPress personal data erasure and account deletion remove awards. The original milestone time before an upgrade is not known; backfilled awards use the evaluation date. Test 1/5/10/25 distinct marked-read chapters, duplicate requests, 1/5 currently saved chapter bookmarks, account isolation, existing-user backfill, and export/erasure. Book completion and custom per-book badges are deliberately deferred.
