=== RudyQ SEO Fix ===
Contributors: rudyq
Tags: seo, broken links, sitemap, indexnow, metadata
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Find and fix common SEO problems: broken links, missing metadata, duplicates, orphaned pages, sitemap, and more.

== Description ==

**RudyQ SEO Fix** helps you find and fix common SEO problems on your WordPress site before you add more SEO settings.

It focuses on detection and practical repairs: broken links, missing metadata, duplicate titles, orphaned pages, basic schema, sitemap, robots.txt, and optional IndexNow submissions.

= Free features =

* Broken internal and external link detection
* Missing metadata detection and one-click auto-description
* Duplicate titles and descriptions detection
* Orphaned-page detection
* Basic structured-data validation and Schema assignment
* XML Sitemap (auto-generation)
* SEO Meta Box (title, description, keyphrase, basic analysis)
* Breadcrumb trails and BreadcrumbList schema
* Open Graph and Twitter Card metadata
* Simple Redirection Manager (404 to redirect)
* IndexNow (manual submit; automatic submit is opt-in only)
* LLMs.txt Generator
* Robots.txt editor and AI / search bot controls
* Basic Schema.org (Article, WebPage, Organization, and similar)

= Tabbed interface =

1. **Scan** – Run a full website health scan and see issues
2. **Fix Issues** – One-click free repairs and redirection manager
3. **IndexNow / LLMs / Robots** – Manage IndexNow, llms.txt, and robots.txt
4. **Sitemap** – Generate and submit your XML sitemap
5. **Credits & Pro** – What is free and what a future Pro version may include

= Privacy =

* IndexNow automatic submission is **off by default**. Enable it only if you want the plugin to notify IndexNow partners when you publish.
* Manual IndexNow and sitemap pings run only when you click the related buttons.
* Broken-link checks contact external hosts only when an administrator runs a scan (see External services).
* No analytics or tracking of your site is sent to the plugin author.

== External services ==

This plugin may contact third-party services only when an administrator triggers a feature. Nothing is sent in the background without your action (except optional IndexNow auto-submit, which is off by default).

= 1. Broken link checks (HTTP HEAD requests) =

**What it is used for:** Detecting broken internal and external links in your published content.

**What data is sent and when:** When an administrator clicks **Run Full Scan Now**, the plugin sends a lightweight HTTP HEAD request from your server to each link URL found in a sample of recent posts and pages. For external links, the remote website may see your server IP address, the requested URL, and a simple user-agent string (RudyQ-SEO-Fix). No other personal data is sent. Internal links are requested on your own site only.

**Conditions:** Runs only when an administrator starts a scan. The Scan screen explains this before you run it.

These requests go to whatever domains appear as links in your content. Each remote site has its own terms and privacy policy.

= 2. IndexNow =

**What it is used for:** Notifying search engines that support the IndexNow protocol (for example Bing and Yandex) that URLs on your site have changed, so they can crawl them sooner.

**What data is sent and when:**
* **Manual submit:** When an administrator submits URLs on the IndexNow screen, the plugin sends those URLs, your site host name, and your IndexNow key to the IndexNow API.
* **Optional auto-submit:** If (and only if) you enable “Automatically submit published posts and pages to IndexNow”, the plugin sends the published post or page URL to IndexNow when you publish or update that content.

**Service provider:** IndexNow (open protocol), API endpoint `https://api.indexnow.org/indexnow`.

* IndexNow website / documentation: https://www.indexnow.org/
* IndexNow terms of use: https://www.indexnow.org/terms
* Privacy-related information is described on the IndexNow site and in the documentation of participating search engines (for example Bing Webmaster tools documentation related to IndexNow).

= 3. Sitemap ping (optional, manual) =

**What it is used for:** Asking Google and Bing to re-read your XML sitemap after you click the ping button.

**What data is sent and when:** When an administrator clicks **Ping Google & Bing + Submit via IndexNow**, the plugin requests the Google and Bing sitemap ping URLs with your sitemap URL as a query parameter, and may also submit URLs via IndexNow as above.

* Google: https://www.google.com/ping?sitemap=…
* Bing: https://www.bing.com/ping?sitemap=…

Refer to each provider’s public documentation, terms, and privacy policy for how they handle ping requests.

== Installation ==

1. Upload the `rudyq-seo-fix` folder to `/wp-content/plugins/`
2. Activate the plugin through the Plugins menu in WordPress
3. Go to **RudyQ SEO Fix** in the admin menu
4. Click **Run Full Scan Now** on the first tab (after reading the notice about external link checks)

== Frequently Asked Questions ==

= Does this replace Rank Math, Yoast, or AIOSEO? =

No. It is a repair layer focused on finding and fixing basic problems. You can use it alongside other SEO plugins.

= Does IndexNow send data automatically? =

No. Automatic IndexNow submission is disabled by default. You can enable it in the IndexNow settings if you want, or submit URLs manually.

= Does the broken-link scan contact external websites? =

Yes, only when an administrator runs a scan. The plugin may send HTTP HEAD requests to external URLs found in your content so it can report broken links. Your server IP and the checked URL may be visible to those hosts. See **External services** above.

= What is llms.txt? =

A simple text file that helps AI search tools understand and cite your content more accurately.

= What happens on uninstall? =

Uninstall removes plugin options, redirects, scan data, and post meta created by this plugin.

== Changelog ==

= 1.0.2 =
* Documented all external services (IndexNow, link checks, sitemap pings) in the readme
* Clear admin notice before running a scan that may contact external URLs
* Redirect deletion requires manage_options capability as well as a valid nonce
* Hardened form handler capability checks

= 1.0.1 =
* Clearer plugin description
* IndexNow auto-submit is opt-in only (off by default)
* Safer JSON-LD encoding (JSON_HEX_TAG and related flags)
* Removed external marketing links from the free plugin UI
* Full uninstall cleanup of options and post meta
* Removed load_plugin_textdomain for WordPress.org compatibility

= 1.0.0 =
* Initial free release

== Upgrade Notice ==

= 1.0.2 =
Documents external services and strengthens admin capability checks for redirect management.
