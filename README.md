# Author Theme

A standalone WordPress theme for authors publishing books and serial chapters. The header uses the WordPress site title. The theme ships without sample books or site-specific branding.

## Install

Place the repository contents in `wp-content/themes/author-theme` and activate **Author Theme** under **Appearance → Themes**. For readable chapter URLs, enable a pretty permalink structure under **Settings → Permalinks**.

## Publish

1. Publish a **Book** with its description and featured cover.
2. Create a **Chapter**, choose its **Parent Book**, and enter a **Chapter Number**. Use 0 for a prologue.
3. Publish the chapter. The book page links to the first chapter and lists its table of contents. The chapter page links to its book and adjacent chapters.

The URLs are `/books/`, `/books/book-slug/`, and `/books/book-slug/chapter-slug/`. Choose chapter slugs other than WordPress endpoint names such as `feed` and `embed`. WordPress may add a suffix when two chapters have the same slug.

The theme uses existing `book`, `chapter`, and `short_story` post types and the `book_id` and `chapter_number` metadata keys. On the same installation, the existing content stays in the database. For a move to another installation, migrate the database or import the posts and verify the book assignments, since imported book IDs can change. The book custom fields remain in the database and can be accessed through WordPress's Custom Fields panel.

## Deploy from GitHub

Push to `main` to deploy automatically, or select **Actions → Deploy Author Theme → Run workflow** to redeploy. Configure these once in **Settings → Secrets and variables → Actions**.

| Type | Name | Value |
| --- | --- | --- |
| Variable | `DEPLOY_HOST` | SSH destination as `user@host` |
| Variable | `DEPLOY_THEMES_DIR` | Absolute path ending in `wp-content/themes` |
| Secret | `DEPLOY_SSH_KEY` | Dedicated OpenSSH private deployment key |
| Secret | `DEPLOY_KNOWN_HOSTS` | SSH known_hosts entry verified against the hosting provider's fingerprint |

Authorize the deployment key's public half for the hosting user. The workflow checks PHP syntax and syncs tracked theme files into the `author-theme` subdirectory. It leaves existing remote files in place when a file is removed from Git. On the first deploy, activate the theme in WordPress. Later pushes update the files of the active theme.

The optional **Deploy Author Theme** VS Code task can sync directly over SSH when working outside GitHub Actions.

## Appearance

Open **Appearance → Customize → Author Theme Appearance**. Choose a neutral or warm base palette, override individual colors, enable a banner gradient, or optionally enable the original torn-paper panels. The default is neutral with a solid banner, including on existing installations until a palette is selected. Existing banner artwork is retained. Check text contrast after choosing custom colors.

### Homepage typography and descriptions

- **Appearance → Customize → Typography:** choose the homepage title (H1) and section/card headings (H2–H3) independently. Allura is the default for H1; Cormorant Garamond is the default for H2–H3. Changing these choices leaves the paragraph font and chapter reader unchanged.
- **Appearance → Customize → Author About Page:** set the short bio for the homepage and the long bio for the About page.
- **Appearance → Customize → Book Descriptions:** set the short and long descriptions for each public book. The homepage uses the short description of the featured book; the book page uses its long synopsis.

The homepage displays the complete short text without a generated excerpt. If a short field is blank, it uses a manually written excerpt if one exists, or displays no summary. Blank long fields keep the existing About page or book editor content.


## Search and social metadata

The theme generates search titles, meta descriptions and Open Graph/X sharing cards for the homepage, public books, public chapters, blog posts, pages and public story-world entries. It keeps WordPress canonical and robots handling intact. Chapter metadata uses the parent book and chapter title rather than chapter prose; hidden or password-protected content never generates custom metadata.

- **Appearance → Customize → Search & Social (SEO):** override the homepage title and description, and choose the default social sharing image. These settings do not change the visible homepage text.
- **Edit a book, chapter, post or page → Search & Social (SEO):** optional per-content title and description overrides. Empty values use the automatic metadata. Featured images (or the parent book cover for a chapter) supply social cards.
- Search engines may choose their own result snippets. The theme's output is disabled when a supported dedicated SEO plugin is detected, or with the `author_theme_seo_enabled` filter.

## Reading availability

In the Book editor, choose **Reading Availability → Read online** (default) or **Preview only — buy elsewhere**. Set a retailer or checkout URL in **Ebook Shop**. Before switching to preview-only, mark the intended sample chapters in each chapter's **Public Preview** box. Other published chapters become private using WordPress visibility; they are not deleted. Switching back restores chapters automatically made private by the setting; drafts and independently private chapters are unchanged. Keep the book body as a synopsis and only put public samples in preview chapters. Clear any page/CDN cache after changing availability. Previously downloaded or cached copies cannot be recalled. Check retailer exclusivity and sample rules independently.

## Paragraph discussions

Chapters default to allowing comments, but existing chapters respect their saved Discussion setting. If a chapter has no discussion controls, check **Chapters → Edit chapter → Discussion → Allow comments**. Use actual paragraph blocks rather than manual line breaks. Desktop readers open a right-hand discussion drawer; touch readers can tap a paragraph or its side-rail control to open a sliding discussion, full-screen on narrow screens. The theme uses the native WordPress comment form, moderation, accounts, and threaded replies; a failed discussion request offers a regular page fallback. Existing paragraph numbers and comment metadata are unchanged. Editing paragraph boundaries/order can still shift associations; do not merge or reorder commented paragraphs without reviewing their threads.

## My Library

Publish a blank, public, top-level page titled **My Library** with the slug `my-library` and the default template. Use pretty permalinks for `/my-library/`. The theme adds a profile icon beside Search automatically. Leave the page out of custom menus to avoid a duplicate link.

Guests see sign-in and a link to the book archive. To offer sign-up on a single site, first confirm **Settings → General → New User Default Role** is **Subscriber**, then enable **Anyone can register** if desired. This changes registration site-wide. Chapter reading and guest comment settings are independent.

**Edit profile** opens the WordPress profile editor. Save a nickname and choose it under **Display name publicly as**. WordPress uses Gravatar by default when avatars are enabled under **Settings → Discussion**. The theme stores no additional account data, reading history, bookmarks or achievements.

Exclude the library URL (including query strings) from full-page and CDN caches and bypass caches for signed-in users. The theme sends private, no-store headers when WordPress handles the request.

Before release, sign in from the library as a subscriber and check the return URL, profile editor and updated name. Sign out and revisit the page in a private window and as a second subscriber to check account isolation. Verify chapter sign-in still returns to the selected discussion and logged-out reading still works.

## 404 and maintenance pages

The dedicated 404 page offers Home, Books, browser Back (when available), search, and a random public chapter. Random selection excludes password-protected content, chapters without a published parent book, and non-preview chapters from preview-only books.

Open **Appearance → Maintenance** to edit, preview, enable or disable the maintenance page. Visitors receive a no-cache HTTP 503 response with a one-hour Retry-After header. Logged-in administrators, WordPress administration, AJAX, cron, REST, XML-RPC and WP-CLI are exempt so the site remains manageable. The page uses the current logo, appearance palette and social links; configure Wattpad and other destinations in the theme’s existing social settings. An admin notice and toolbar item remain visible while maintenance mode is on.

This controlled maintenance page is for planned site downtime. It does not replace WordPress core's very early temporary page during plugin, theme or core updates, because that page is generated before the active theme loads.

