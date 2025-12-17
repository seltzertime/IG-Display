=== Simple Instagram Feed ===
Contributors: seltzertime
Tags: instagram, feed, social media, gallery, instagram feed
Requires at least: 5.0
Tested up to: 6.4
Requires PHP: 7.2
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display your Instagram business account photos and reels in a clean, responsive grid.

== Description ==

Simple Instagram Feed is a lightweight WordPress plugin that displays your Instagram business account posts in a beautiful, responsive grid. Perfect alternative to expensive Instagram feed plugins.

**Features:**

* Clean, responsive grid layout (4 columns on desktop, 2 on mobile)
* Supports images, videos, and carousel posts
* Visual indicators for videos and carousels
* Customizable number of posts
* Customizable grid columns
* Smart caching system (reduces API calls)
* Lazy loading for better performance
* Subtle hover effects
* Links open Instagram posts in new tab
* Secure token storage
* Token expiration warnings
* Easy-to-use shortcode

**Requirements:**

* Instagram Business Account
* Instagram Graph API access token
* Your Instagram User ID

**How to Get Your API Credentials:**

1. Create a Facebook Developer account at https://developers.facebook.com
2. Create a new app and add Instagram Graph API
3. Generate a long-lived access token for your Instagram Business Account
4. Get your Instagram User ID from the API
5. Enter these credentials in the plugin settings

== Installation ==

1. Upload the `simple-instagram-feed` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to Settings > Instagram Feed
4. Enter your Instagram User ID and Access Token
5. Configure your display preferences
6. Use the shortcode `[instagram_feed]` on any page or post

== Usage ==

**Basic Usage:**

`[instagram_feed]`

**Custom Number of Posts:**

`[instagram_feed count="6"]`

**Custom Columns:**

`[instagram_feed columns="3"]`

**Combined Parameters:**

`[instagram_feed count="9" columns="3"]`

== Frequently Asked Questions ==

= Where do I get my Instagram User ID and Access Token? =

You need to set up a Facebook Developer app with Instagram Graph API access. The access token is a long-lived token that lasts approximately 60 days and can be refreshed.

= How often does the plugin fetch new posts? =

By default, the plugin caches Instagram data for 6 hours. You can customize this in the settings or manually clear the cache.

= Does this work with personal Instagram accounts? =

No, this plugin requires an Instagram Business Account connected to a Facebook Page. The Instagram Graph API only works with business accounts.

= What happens when my access token expires? =

The plugin will display an error message to admins. You'll need to generate a new long-lived access token and update it in the settings.

= Can I customize the appearance? =

Yes! The plugin uses simple CSS that you can override in your theme's stylesheet. All elements use the `sif-` prefix for easy targeting.

= Does this plugin make a lot of API requests? =

No, the plugin caches the Instagram data based on your cache duration setting (default 6 hours), which minimizes API calls.

== Screenshots ==

1. Admin settings page
2. Instagram feed grid display
3. Mobile responsive view

== Changelog ==

= 1.0.0 =
* Initial release
* Admin settings page
* Shortcode implementation
* Responsive grid layout
* Caching system
* Error handling
* Token expiration warnings

== Upgrade Notice ==

= 1.0.0 =
Initial release of Simple Instagram Feed.

== Support ==

For bug reports and feature requests, please visit: https://github.com/seltzertime/IG-Display

== Privacy ==

This plugin connects to the Instagram Graph API to fetch your public Instagram posts. The access token is stored securely in your WordPress database. No data is sent to third parties.
