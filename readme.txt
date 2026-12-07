=== bbPress Restrict Membership Forum & Private Replies for Members Only with Paid Memberships Pro ===
Contributors: strangerstudios, paidmembershipspro
Tags: discussion, forum, bbpress, paid memberships pro, pmpro
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.9.5

Restrict access to bbPress for free or premium members by integrating bbPress with the top WordPress membership plugin Paid Memberships Pro.

== Description ==

### The most popular WordPress plugin for private forums.

Use bbPress and Paid Memberships Pro to create a private forum in your WordPress site. This plugin enables secure, private discussion boards for members of your free or paid community.

= Private Forums: Restrict Forum Access by Level =
With private forums, all content in the forum is secured from public view. Select the membership levels that are allowed to access the restricted forum. Any member, user, or visitor without access is blocked from viewing forums, topics, and replies.

* Members get quick access to the private forum on the "Member Links" section of the "Membership Account" page.
* Site admins can optionally choose to hide the forum name from the forums list and search results.
* To create a better forum experience for your members, choose from the settings to "Hide Forum Roles" and "Show Membership Levels" in replies and on the bbPress profile page. This helps participants see what level of membership access another member has.

= Forum Roles: Set Forum Role by Membership Level =
Give certain membership levels a higher tier of access within your forum. Assign the forum role by membership level in your Paid Memberships Pro settings. A forum role assigned by a membership level is applied, updated, and removed automatically as the member's levels change. Leave a level's Forum Role set to "Preserve Current Forum Role" if that level should not change the member's forum role.

For example, allow certain membership levels to be spectators in the forum, while you allow other higher tier members access to moderate forum replies.

Forum roles you set manually—for example, promoting a specific member to Moderator on their user profile—are preserved and are not overwritten when the member's membership level changes. Note: if you manually set a member back to the default forum role, a membership level that grants a forum role may re-apply its role on the member's next level change.

[Learn more about bbPress private forums in our documentation site](https://www.paidmembershipspro.com/add-ons/pmpro-bbpress/?utm_source=pmpro-bbpress-readme&utm_medium=readme&utm_campaign=pmpro-bbpress).

### About Paid Memberships Pro

[Paid Memberships Pro is a WordPress membership plugin](https://www.paidmembershipspro.com/?utm_source=pmpro-bbpress-readme&utm_medium=readme&utm_campaign=pmpro-bbpress) that puts you in control. Create what you want and release in whatever format works best for your business.

* Courses & E-Learning
* Private podcasts
* Premium Newsletters
* Private Communities
* Sell physical & digital goods

Paid Memberships Pro allows anyone to build a membership site—for free. Restrict content, accept payment, and manage subscriptions right from your WordPress admin.

Paid Memberships Pro is built "the WordPress way" with a lean core plugin and over 75 Add Ons to enhance every aspect of your membership site. Each business is different and we encourage customization. For our members we have a library of 300+ recipes to personalize your membership site.

Paid Memberships Pro is the flagship product of Stranger Studios. We are a bootstrapped company which grows when membership sites like yours grow. That means we focus our entire company towards helping you succeed.

[Try Paid Memberships Pro entirely for free](https://www.paidmembershipspro.com) and see why 100,000+ sites trust us to help them #GetPaid.

### Read More

Want more information on private forums, premium discussion boards, and WordPress membership sites? Have a look at:

* The [Paid Memberships Pro](https://www.paidmembershipspro.com/?utm_source=pmpro-bbpress-readme&utm_medium=readme&utm_campaign=pmpro-bbpress) official homepage.
* The [bbPress Integration for PMPro documentation page](https://www.paidmembershipspro.com/add-ons/pmpro-bbpress/?utm_source=pmpro-bbpress-readme&utm_medium=readme&utm_campaign=pmpro-bbpress).
* Also follow PMPro on [Twitter](https://twitter.com/pmproplugin), [YouTube](https://www.youtube.com/channel/UCFtMIeYJ4_YVidi1aq9kl5g) & [Facebook](https://www.facebook.com/PaidMembershipsPro/).

== Installation ==

Note: You must have [Paid Memberships Pro](https://www.paidmembershipspro.com) and [bbPress](https://wordpress.org/plugins/bbpress/) installed and activated on your site.

### Install PMPro bbPress from within WordPress

1. Visit the plugins page within your dashboard and select "Add New"
1. Search for "PMPro bbPress"
1. Locate this plugin and click "Install"
1. Activate "Paid Memberships Pro - bbPress Integration" through the "Plugins" menu in WordPress
1. Go to "after activation" below.

### Install PMPro bbPress Manually

1. Upload the `pmpro-bbpress` folder to the `/wp-content/plugins/` directory
1. Activate "Paid Memberships Pro - bbPress Integration" through the "Plugins" menu in WordPress
1. Go to "after activation" below.

### After Activation: Create a Private Forum

1. Navigate to Forums > Edit Forum to restrict access to the forum and make it private.
1. Or, create a new Forum under Forums > Add New.
1. In the right column "Settings" panel, locate the "Require Membership" section.
1. Check the box for one or more membership level that can access this forum.
1. Save your changes by clicking the "Update" button (or "Publish" if you are creating a new forum).
1. Further settings can be found on the Settings > Forums page of your admin dashboard.

### Shortcode for Member Activity

The bbPress Integration for Paid Memberships Pro includes one shortcode to display a member's activity (topics or replies created).

= Sample shortcode usage: =
`[bbp-user-activity activity_type="topic" show_date="true" title="My Recent Topics"]`

= Shortcode attributes include: =

* activity_type: Accepts 'topic' or 'reply'. Default is 'topic'
* bbp_user_id: Accepts any user ID. Omit this attribute to load the current user's entries. Default is the `current_user->ID`.
* count: The number of entries to show. Default is '5'.
* show_date: Optionally show the entry date. Default is 'false'.
* show_excerpt: Optionally show a 50-character excerpt of the entry. Default is 'false'.
* title: An optional title for the shortcode output, wrapped in the h2 class="widgettitle" format.

== Screenshots ==

1. The "Require Membership" meta box for controlling forum access by membership level.
2. Additional Private Forum Settings on the Settings > Forums screen in the WordPress admin.
3. Specifty additional bbPress settings specific to a membership level on the Memberships > Settings > Membership Levels screen in the WordPress admin.

== Changelog ==
= 1.9.5 - 2026-12-07 =
* BUG FIX: Forum, topic, and reply queries run from WP-CLI are no longer filtered by "Hide Member Forums", so bbPress repair tools and WP-CLI scripts see all content. #67 (@dparker1005)

= 1.9.4 - 2026-11-18 =
* SECURITY: The oEmbed endpoint no longer returns the title and author of forums, topics and replies in restricted forums. Embeds of those added before this update remain until the post containing them is re-saved. #66 (@dparker1005)

= 1.9.3 - 2026-11-11 =
* SECURITY: Topic content in restricted forums is now hidden from non-members in topic feeds, forum search results and topic excerpts. #65 (@dparker1005)
* SECURITY: Topic and reply content from restricted forums is now hidden from non-members in BuddyPress activity streams, activity feeds and the BuddyPress REST API. #65 (@dparker1005)
* SECURITY: Non-members can no longer post new topics or replies in restricted forums. #65 (@dparker1005)
* SECURITY: Users who can't access a restricted forum, such as members whose membership ended, no longer get new topic emails for that forum. #65 (@dparker1005)
* SECURITY: The `[bbp-user-activity]` shortcode no longer shows recent forum activity to logged-out visitors, and now skips entries in forums the viewer can't access. #63 (@flintfromthebasement)
* BUG FIX: Fixed the "Hide Member Forums" setting, which had no effect since version 1.7.3. Sites with this setting checked will now hide restricted forums, topics and replies from non-members in forum lists and bbPress search results, whether or not the "Filter searches and archives" setting in PMPro is on. #62 (@flintfromthebasement)
* BUG FIX: Fixed the `[bbp-user-activity]` shortcode showing the forum name instead of the topic title, treating `show_date="false"` and `show_excerpt="false"` as true, and not escaping the title. #63 (@flintfromthebasement)
* BUG FIX: Member Links on the Membership Account page now include every forum the member can access, not just the 5 most recently published forums. #64 (@flintfromthebasement)

= 1.9.2 - 2026-09-29 =
* SECURITY: Improved sanitization and escaping throughout the plugin to resolve Plugin Check security findings. #54 (@dparker1005)
* ENHANCEMENT: The no access message on the forum archive now uses core PMPro message styling, and the Add On no longer loads its own stylesheet. #53 (@andrewlimaza)

= 1.9.1 - 2026-07-20 =
* BUG FIX: Membership level changes no longer overwrite forum roles assigned manually. Levels set to "Preserve Current Forum Role" no longer force members back to the default role, and members with multiple levels now receive the forum role with the most enabled capabilities. #52 (@kimcoleman)

= 1.9 - 2026-06-18 =
* FEATURE: Added a "Memberships" > "Forums" settings page that consolidates all Add On settings: per-forum membership restrictions, the general forum settings previously found on the bbPress > Settings screen, and links to level-specific settings. Compatible with bbPress and BuddyBoss Platform. The bbPress > Settings screen now shows a Paid Memberships Pro section linking to the new page.
* ENHANCEMENT: Visitors without access to a single forum are now redirected to the "Access Restricted" page registered by the PMPro BuddyPress Add On if one is set. Applies on BuddyPress and BuddyBoss sites.
* ENHANCEMENT: When BuddyBoss Platform is active, the no access message is no longer shown for individual restricted forums on the forum archive page.

= 1.8 -2024-10-21 =
* FEATURE: Now updating the plugin from paidmembershipspro.com
* ENHANCEMENT: Added Swedish, Dutch and Portguese (Brazil) language files.

= 1.7.4 - 2023-10-13 =
* ENHANCEMENT: Updating `<h3>` tags to `<h2>` tags for better accessibility. #47 (@michaelbeil)
* BUG FIX/ENHANCEMENT: Added compatibility for Multiple Memberships Per User. #44 (@dparker1005)
* BUG FIX/ENHANCEMENT: Improved escaping of strings. #40 (@rafiahmedd)
* REFACTOR: Now using `get_option()` instead of `pmpro_getOption()`. #46 (@JarrydLong)

= 1.7.3 - 2021-08-13 =
* BUG FIX: Fixed issue that was causing fatal errors when WP_Query didn't contain posts when other plugins were setting the query. Fixes an issue for Formidable Pro/Registrations and improves compatibility with other plugins.

= 1.7.2 - 2021-08-09 =
* BUG FIX: Fixed issue where fatal errors were thrown in the admin when using some other plugins, e.g. WP Form or Formidable Pro. (Thanks, steve-page on GitHub)

= 1.7.1 - 2020-10-03 =
* BUG FIX: Fixed fatal error that occurred if bbPress was not active.

= 1.7 - 2020-09-25 =
* BUG FIX: Fixed a warning that post_type wasn't set in some cases for the pre_get_posts.
* BUG FIX/ENHANCEMENT: Merged two functions that hooked in on 'init' to try and stabilize functionality.
* ENHANCEMENT: Added in a filter to bypass the "Filter searches and archives" settings for forums and topics from search and archive pages. Namely 'pmprobb_filter_forum_queries' and 'pmprobb_filter_topic_queries' (boolean values).
* ENHANCEMENT: Escape and localized strings to allow for translations and additional locales.

= 1.6 - 2020-01-01 =
* FEATURE: Actually changing user's bbPress Roles when changing levels if you've set a specific role for their level.

= 1.5.5 =
* BUG FIX: Fixed issue where the pmprobb_auth_reply_view filter was nuking content filters applied to bbpress replies before it.
* BUG FIX/ENHANCEMENT: Now only calling the pmpro_bbp_error_msg filter if we're going to show the error.
* ENHANCEMENT: Added pmprobbp_check_forum_redirect_url filter to allow filtering of URL to which users without access are redirected.

= 1.5.4 =
* BUG FIX: Fixed issues on edit membership level page when bbPress is not activated.
* BUG FIX: Fixed issue where non-members could access replies in member forums if linked to directly.

= 1.5.3 =
* BUG: Fixed fatal error when bbPress was not activated.

= 1.5.2 =
* ENHANCEMENT: When redirecting members away from protected forums, the referring page is now saved in $_SESSION['pmpro_bbp_redirected_from'].

= 1.5.1 =
* FEATURE: Added new shortcode for member activity (topics or replies).

= 1.5 =
* FEATURE: Added a membership level setting to set the background color of member topics and replies.
* FEATURE: Added an option to the bbPress settings page to change the error message shown when non-members try to access a member forum.
* FEATURE: Added an option to the bbPress settings page to add "member links" linking to forums a user has access to.
* FEATURE: Added an option to the bbPress settings page to hide member forums from the forums list and search results.
* FEATURE: Added an option to the bbPress settings page to hide forum roles in replies.
* FEATURE: Added an option to the bbPress settings page to show membership level in replies.

= 1.4 =
* Removed TGM and using different methods to make sure PMPro and bbPress are activated.
* Changed forum check to use template_redirect instead of wp hook.

= 1.3 =
* Updated TGM Plugin Activation class

= 1.2 =
* Added the "pmpro_bbp_error_msg" filter so you can change the message shown when users try to access forums they don't have access to.

= 1.1.5 =
* Added bbp_is_single_topic() check to search filter to fix issues where main topic is hidden on single topic pages. (Thans, Spence)

= 1.1.4 =
* Updates to name, description, tags. Added link to support and settings on plugins page.

= 1.1.3 =
* Fixed fatal error that would come up if Paid Memberships Pro was not active. (Thanks, Karmyn Tyler Cobb)

= 1.1.2 =
* BUG: Fixed bug in search filter that would hide member forums/topics from members when more than one level had access to a forum.

= 1.1.1 =
* Moved filterqueries code into init function to avoid function not found error.

= 1.1 =
* pmpro_search_filter now hides restricted forums and topics as well.

= 1.0.1 =
* Fixed generation of URLs &noaccess=1. The old URLs could sometimes lead to 404 pages. (Thanks, bfintal on the WordPress.org forums.)

= 1.0 =
* Initial WP.org release.
