# Author Reader — reader registration security and email branding (0.4.2)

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


## Updating to 0.4.0 — registration security

Replace the complete plugin directory or upload the 0.4.0 ZIP and choose Replace current with uploaded. Do not uninstall or remove the existing reader tables. There is no reader table migration. The registration module is designed for single-site WordPress (6.1+ recommended for delaying administrator notifications); it does not operate on multisite.

- Keep Settings → General → Membership enabled and **New User Default Role = Subscriber**. Registration is refused if either setting is unsafe.
- Public registration uses WordPress core's `register_new_user()` flow. My Library, chapter comments and bbPress's stock registration form use the native registration path. The module does not cover unrelated third-party plugins that directly insert accounts; audit any additional signup providers before enabling them.
- Five registration submissions per 15-minute fixed window per network peer; counters use atomic database increments, no autoload and no raw IP storage. The counter uses REMOTE_ADDR only. If deployed behind a reverse proxy, ensure the web server restores the trusted client address; shared IPs can share a limit.
- The normal emailed password setup link verifies ownership. New self-registered users cannot log in until they complete password setup; a reader can request a replacement via Lost your password? before the 48-hour deadline. Administrator-created and pre-existing accounts are unaffected. New user administrator notices are delayed until activation on WordPress versions supporting the notification filter.
- An hourly WP-Cron job removes expired, unverified subscriber accounts from this release, but skips accounts with elevated roles/capabilities or owned posts/comments. The two pre-existing suspicious registrations must be reviewed/deleted manually. Cleanup depends on WP-Cron running; configure a real scheduled cron for low-traffic sites if needed.

### Cloudflare Turnstile (required to enable challenge validation)

1. Open the Cloudflare dashboard → Turnstile → Add widget. Create a Managed widget for the actual login hostname (e.g. the site's domain; add www only if it is genuinely used). No DNS transfer is needed.
2. Open WordPress → Settings → Reader registration. Paste the site and secret keys and enable the Cloudflare checkbox. Keep the secret out of Git, chat and client-side code.
3. Save. The public registration form displays a Turnstile widget. Registration requests without a valid, single-use Siteverify token for the expected hostname and registration action are rejected, including when Cloudflare is unavailable. Login and password reset are intentionally not challenged.
4. Use a private browser to test a fresh signup, email delivery, password setup, login, My Library/bookmarks, and discussion. Confirm the account status in Users → All Users. Test invalid, missing and reused Turnstile tokens, five submissions in the same window, and an administrator login.
5. Exclude login/registration and reader account pages from page caches. Do not disable the plugin to resolve a Turnstile configuration issue: uncheck just the Turnstile setting while correcting keys (or temporarily disable public registration in General settings).
6. Test WP-Cron cleanup with a synthetic expired pending subscriber, an existing subscriber, and an activated account. Only the expired pending account should be deleted. Review Settings → Privacy for the registration-security disclosure. WordPress must be able to send the setup email; confirm delivery before public promotion.

The registration rate limiter and email activation/cleanup start upon installing this version. Turnstile starts only after you supply keys and explicitly enable it. Temporary-email providers can still receive valid activation links; Turnstile and rate limits reduce automated signups, not eliminate all spam.

## Updating to 0.4.1 — username moderation

Replace the complete installed plugin directory or upload the 0.4.1 ZIP and choose Replace current with uploaded. No new database tables or key changes are required.

Public registration now rejects a finite list of offensive English usernames and known compounds, including common capitalization, numeric suffixes, separators and simple character substitutions. The check is server-side, runs on the same WordPress registration hook as the existing protection, and displays a neutral validation error without consuming a Turnstile token. It does not inspect comments, emails, chapter text or real-name fields. Existing usernames and editable display names are not changed. Sites may extend the default list with the `ar_reg_blocked_username_words` WordPress filter (return an array of lower-case words or compounds).

Test rejected examples: `fuck`, `FUCK123`, `f.u.c.k`, `reader_f_u_c_k`, `fuckyou`, `sh1t123`, `a55hole`, `fuuuck`. Test allowed examples: `Scunthorpe`, `Cassandra`, `Dickson`, `Hancock`, `Assassin`, `reader123`, `Zoe_Writes`. A finite word list cannot catch every possible language, invented spelling or concatenation. Continue to use Turnstile and email activation.

## Updating to 0.4.2 — branded reader emails

Replace the complete plugin directory or upload the 0.4.2 ZIP and choose Replace current with uploaded. No reader data migration or new Turnstile keys are required.

The plugin now styles reader account activation, subscriber password setup, and password-reset messages as responsive HTML emails. Branding is enabled by default, uses the WordPress site title and custom logo when available, and starts with a dark green accent. The new Settings → Reader emails page allows you to change the author/brand name, accent hex color, optional HTTPS logo URL and logo visibility, disable branded messages, and preview both email layouts with a dummy link.

The template reuses the exact existing WordPress login link only when it can identify a matching local password setup/reset URL; it does not generate a second password key, change the recipient, change the mail sender or SMTP configuration, or modify administrative security emails. If the expected URL is not found (e.g. another plugin substitutes its own reset system), the original message is returned. This is not a newsletter system; chapter subscriptions are a separate feature. Test a new reader registration, an expired pending user's behavior, and a reset for an already activated subscriber; verify email appearance and actual link behavior on mobile and desktop. If another email-customization or SMTP plugin overrides messages, disable conflicting templates or disable branding in Settings → Reader emails. Confirm a reader can activate and sign in before promoting the site.
