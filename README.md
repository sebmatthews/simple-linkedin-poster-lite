=== Simple LinkedIn Poster Lite ===

Contributors: sebmatthews

Tags: linkedin, social media, social sharing, auto-post, linkedin share

Requires at least: 6.0

Tested up to: 6.7

Stable tag: 1.0.0

Requires PHP: 7.4

License: GPLv2 or later

License URI: https://www.gnu.org/licenses/gpl-2.0.html

Push WordPress posts to your LinkedIn personal profile with a custom intro, featured image, and link.

== Description ==

Simple LinkedIn Poster Lite lets you share your WordPress blog posts directly to your personal LinkedIn profile with a single click — or automatically whenever you publish.

**Features:**

* **Manual posting** — a "Post to LinkedIn Now" button in the post editor sends your post whenever you're ready.
* **Auto-post on publish** — optionally share to LinkedIn the moment a post goes live.
* **Custom intro text** — write a personalised intro for each post (the text that appears above the link card on LinkedIn).
* **Featured image** — automatically resizes your featured image to LinkedIn's recommended 1200×627px and attaches it to your post.
* **Re-post protection** — the plugin records when each post was shared. If you try to post again, it shows a confirmation with the original posting date.
* **REST API support** — the intro text and auto-post flag are exposed via the WordPress REST API, so you can set them from external tools or writing apps.

**External Service:**

This plugin communicates with the LinkedIn API (api.linkedin.com) to authenticate your account and publish posts on your behalf. By using this plugin you agree to LinkedIn's [Terms of Service](https://www.linkedin.com/legal/user-agreement) and [Privacy Policy](https://www.linkedin.com/legal/privacy-policy). No data is sent to any other third-party server.

== Installation ==

1. Upload the `simple-linkedin-poster-lite` folder to `/wp-content/plugins/`.
2. Activate the plugin in **Plugins > Installed Plugins**.
3. Go to **Settings > Simple LinkedIn Poster Lite**.

**LinkedIn App Setup:**

Before connecting, you need a LinkedIn Developer App with the correct permissions:

1. Go to [linkedin.com/developers/apps](https://www.linkedin.com/developers/apps) and create a new app.
2. Under **Auth**, add the **Redirect URL** shown on the plugin settings page.
3. Under **Products**, request access to **Share on LinkedIn** and **Sign In with LinkedIn using OpenID Connect**.
4. Copy your **Client ID** and **Client Secret** into the plugin settings and click **Save Settings**.
5. Click **Connect to LinkedIn** and authorise the app.

== Frequently Asked Questions ==

= Does this work with page builders like Divi? =

Yes. The plugin uses standard WordPress meta boxes which appear in the WP Admin post editor regardless of which theme or page builder you use. The meta box is not available in Divi's front-end visual builder — use the WP Admin backend editor instead.

= Can I post to a LinkedIn Company Page? =

Not in this version. Simple LinkedIn Poster Lite posts to your personal LinkedIn profile only.

= Where is the LinkedIn intro text stored? =

It is stored as post meta (`_slpl_intro_text`) and exposed via the WordPress REST API, so you can set it programmatically from external tools using Application Passwords.

= Can I set the intro text via the REST API? =

Yes. Authenticate with an Application Password and send a `POST` or `PUT` request to `/wp-json/wp/v2/posts/{id}` with `meta: { _slpl_intro_text: "your intro" }`.

= What image size does the plugin use? =

Featured images are automatically resized and cropped to 1200×627 pixels, which is LinkedIn's recommended size for article thumbnails.

= What happens if I publish a post without a featured image? =

The post will be shared without a thumbnail. The link card will still show the post title and URL.

= Can I re-post to LinkedIn? =

Yes, but the button changes to "Re-post to LinkedIn" after the first post and shows a confirmation dialog with the original posting date before sending again.

= How do I disconnect from LinkedIn? =

Go to **Settings > Simple LinkedIn Poster Lite** and click the **Disconnect** link next to your name in the connection status banner.

== Changelog ==

= 1.0.0 =
* Initial release.

== Screenshots ==

1. The Simple LinkedIn Poster Lite meta box in the WordPress post editor.
2. The settings page showing connection status and LinkedIn OAuth.
