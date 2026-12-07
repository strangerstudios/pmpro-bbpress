<?php
/**
 * Plugin Name: Paid Memberships Pro - bbPress Add On
 * Plugin URI: https://www.paidmembershipspro.com/add-ons/pmpro-bbpress/
 * Description: Restrict access to bbPress for free or premium members by integrating bbPress with Paid Memberships Pro.
 * Version: 1.9.5
 * Author: Paid Memberships Pro
 * Author URI: https://www.paidmembershipspro.com
 * Text Domain: pmpro-bbpress
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Constants
define( 'PMPROBB_DIR', dirname( __FILE__ ) );
define( 'PMPROBB_VERSION', '1.9.5' );

//includes
require_once(PMPROBB_DIR . '/includes/functions.php');
require_once(PMPROBB_DIR . '/includes/options.php'); 
require_once(PMPROBB_DIR . '/includes/options-membership-levels.php');
require_once(PMPROBB_DIR . '/includes/admin-settings.php');
require_once(PMPROBB_DIR . '/includes/buddypress.php');
require_once(PMPROBB_DIR . '/includes/shortcodes.php');

/**
 * Load text domain
 */
function pmprobb_load_plugin_text_domain() {
	load_plugin_textdomain( 'pmpro-bbpress', false, basename( dirname( __FILE__ ) ) . '/languages' ); 
}
add_action( 'plugins_loaded', 'pmprobb_load_plugin_text_domain' );

/**
 * Load forum query filters.
 */
function pmprobb_init() {

	// Make sure PMPro and bbPress is installed.
	if ( !defined('PMPRO_VERSION') || !class_exists('bbPress') ) {
		return;
	}

	// bail if we're in the admin.
	if ( is_admin() ) {
		return;
	}

	// Hide member forums, topics, and replies from front-end forum queries.
	if ( apply_filters( 'pmprobb_filter_forum_queries', true ) ) {
		add_filter( 'pre_get_posts', 'pmprobb_pre_get_posts' );
	}

}
add_action('init', 'pmprobb_init', 50);
 
/**
 * Filter the search results for forums/topics.
 * @since 1.7
 */
function pmprobb_filter_forum_search_results( $query ) {
	
	// All forum queries are already being filtered.
	if ( has_filter( 'pre_get_posts', 'pmprobb_pre_get_posts' ) ) {
		return $query;
	}

	// bbPress conditionals need the main query to exist.
	if ( ! isset( $GLOBALS['wp_query'] ) || ! $GLOBALS['wp_query'] instanceof WP_Query ) {
		return $query;
	}

	if ( ! is_admin() && apply_filters( 'pmprobb_filter_topic_queries', true ) && function_exists('bbp_is_search_results') && bbp_is_search_results() ) {
		return pmprobb_pre_get_posts( $query );
	}
	return $query;
}
add_filter( 'pre_get_posts', 'pmprobb_filter_forum_search_results' );

/**
 * Admin init
 */
function pmprobb_admin_init() {
	//if on the edit level page, enqueue color picker
	if(!empty($_REQUEST['page']) && $_REQUEST['page'] == 'pmpro-membershiplevels' && isset($_REQUEST['edit'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check to decide which admin scripts to enqueue.
		wp_enqueue_script( 'wp-color-picker' );
		wp_enqueue_style( 'wp-color-picker' );
	}	
}
add_action('admin_init', 'pmprobb_admin_init');

/**
 * These next two functions work together to lock down bbPress forums based on PMPro membership level.
 */	

/**
 * Check that the current user has access to this forum.
 */
add_action( 'template_redirect', 'pmprobbp_check_forum' );
function pmprobbp_check_forum() {
	// Make sure pmpro and bbpress are active.
	if ( ! defined( 'PMPRO_VERSION' ) || ! class_exists( 'bbPress' ) ) {
		return;
	}
	
	global $current_user;

	$forum_id = bbp_get_forum_id();
	// Is this even a forum page at all?
	if( ! bbp_is_forum_archive() && ! empty( $forum_id ) && pmpro_bbp_is_forum() ) {
		// The current user does not have access to this forum, re-direct them away
		if( ! pmpro_has_membership_access( $forum_id ) ) {
			// save to session in case we want to redirect later on
			$_SESSION['pmpro_bbp_redirected_from'] = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
			$redirect_to = add_query_arg( 'noaccess', 1, get_post_type_archive_link( 'forum' ) );
			$redirect_to = apply_filters( 'pmprobbp_check_forum_redirect_url', $redirect_to, $forum_id );
			wp_redirect( $redirect_to ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Destination is filterable via pmprobbp_check_forum_redirect_url and may legitimately be offsite.
			exit;
		}
	}
}

/**
 * Don't allow oEmbed for forums, topics and replies in restricted forums.
 *
 * Without this, the oEmbed endpoint returns the title and author of forums, topics and replies in
 * restricted forums. Returning 0 makes the endpoint respond the same as it does for a URL that isn't a post.
 * The embed itself redirects visitors without access, so restricted forums have no use for embeds.
 * This checks whether levels are assigned to the forum, not the filtered access result, since that depends on the viewer.
 *
 * @since 1.9.4
 *
 * @param int    $post_id The post ID found for the requested URL.
 * @param string $url     The requested URL.
 * @return int
 */
function pmprobb_oembed_request_post_id( $post_id, $url ) {
	// Make sure pmpro and bbpress are active.
	if ( empty( $post_id ) || ! function_exists( 'pmpro_has_membership_access' ) || ! class_exists( 'bbPress' ) ) {
		return $post_id;
	}

	// Find the forum for this forum, topic or reply.
	if ( bbp_is_forum( $post_id ) ) {
		$forum_id = $post_id;
	} elseif ( bbp_is_topic( $post_id ) ) {
		$forum_id = bbp_get_topic_forum_id( $post_id );
	} elseif ( bbp_is_reply( $post_id ) ) {
		$forum_id = bbp_get_reply_forum_id( $post_id );
	} else {
		return $post_id;
	}

	// Refuse embeds of anything in a forum that requires a membership level, even for members.
	// Embeds of same-site links are cached and shown to every visitor, so the result can't depend on who is viewing.
	$forum_access = empty( $forum_id ) ? array() : pmpro_has_membership_access( $forum_id, null, true );
	if ( ! empty( $forum_access[1] ) ) {
		return 0;
	}

	return $post_id;
}
add_filter( 'oembed_request_post_id', 'pmprobb_oembed_request_post_id', 10, 2 );

/**
 * Stop users who can't access a forum from creating topics or replies in it.
 *
 * The new topic and reply forms are not shown in restricted forums, but bbPress
 * processes those form submissions before pmprobbp_check_forum() runs.
 *
 * @since 1.9.3
 *
 * @param int      $topic_or_forum_id The forum ID for new topics, or the topic ID for new replies.
 * @param int|null $forum_id          The forum ID posted with new replies. Not passed for new topics.
 */
function pmprobb_check_forum_access_before_new_post( $topic_or_forum_id, $forum_id = null ) {
	// Make sure PMPro is active.
	if ( ! function_exists( 'pmpro_has_membership_access' ) ) {
		return;
	}

	// New topics only pass the forum ID. For new replies, check the forum of the topic
	// being replied to, since the forum ID passed for replies comes from the form.
	if ( null === $forum_id ) {
		$forum_id = $topic_or_forum_id;
	} else {
		$forum_id = bbp_get_topic_forum_id( $topic_or_forum_id );
	}

	if ( ! pmpro_has_membership_access( $forum_id ) ) {
		$pmpro_bbp_error_msg = apply_filters( 'pmpro_bbp_error_msg', __( 'You do not have the required membership level to access that forum.', 'pmpro-bbpress' ) );
		bbp_add_error( 'pmprobb_no_forum_access', esc_html( $pmpro_bbp_error_msg ) );
	}
}
add_action( 'bbp_new_topic_pre_extras', 'pmprobb_check_forum_access_before_new_post', 10, 1 );
add_action( 'bbp_new_reply_pre_extras', 'pmprobb_check_forum_access_before_new_post', 10, 2 );

/**
 * Function to tell if the current forum, topic, or reply is a subpost of the forum_id passed.
 * If no forum_id is passed, it will return true if it is any forum, topic, or reply.
 */
function pmpro_bbp_is_forum( $forum_id = NULL ) {
	global $post;
	
	//avoid notices on 404 pages
	if(!$post)
		return false;

	//if bbPress is not active, no forum
	if(!function_exists('bbp_is_forum'))
		return false;

	//check bbpress tests
	if(bbp_is_forum($post->ID))
	{		
		if(!empty($forum_id) && $post->ID == $forum_id)
			return true;
		elseif(empty($forum_id))
			return true;
		else
			return false;
	}
	elseif(bbp_is_topic($post->ID))
	{		
		if(!empty($forum_id) && $post->post_parent == $forum_id)
			return true;
		elseif(empty($forum_id))
			return true;
		else
			return false;
	}
	elseif(bbp_is_reply($post->ID))
	{		
		if(!empty($forum_id) && in_array($forum_id, $post->ancestors))
			return true;
		elseif(empty($forum_id))
			return true;
		else
			return false;
	}
	else
		return false;
}

/* Add membership level required message if user does not have access */
function pmpro_bbp_membership_msg() {
  // Make sure pmpro and bbpress are active.
	if ( ! defined( 'PMPRO_VERSION' ) || ! class_exists( 'bbPress' ) ) {
		return;
	}

  if (bbp_is_forum_archive() && !empty($_REQUEST['noaccess'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only flag used to display a notice.
      $pmpro_bbp_error_msg = apply_filters('pmpro_bbp_error_msg', __( 'You do not have the required membership level to access that forum.', 'pmpro-bbpress' ) );
      echo '<div role="alert" class="' . esc_attr( pmpro_get_element_class( 'pmpro_message pmpro_error pmpro_bbp_membership_msg', 'pmpro_bbp_membership_msg' ) ) . '"><p>' . esc_html( $pmpro_bbp_error_msg ) . '</p></div>';
  }
}
add_action('bbp_template_before_forums_index','pmpro_bbp_membership_msg');

/* Clear the floated bbPress search form so the membership message doesn't overlap it */
function pmpro_bbp_membership_msg_styles() {
	if ( ! defined( 'PMPRO_VERSION' ) || ! function_exists( 'bbp_is_forum_archive' ) ) {
		return;
	}

	if ( bbp_is_forum_archive() && ! empty( $_REQUEST['noaccess'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only flag used to add notice styles.
		wp_add_inline_style( 'pmpro_frontend_base', '.pmpro_message.pmpro_bbp_membership_msg { clear: both; } #bbpress-forums div.bbp-search-form { margin-bottom: 1em; }' );
	}
}
add_action( 'wp_enqueue_scripts', 'pmpro_bbp_membership_msg_styles', 20 );

/*
 * Add topics and forums to pmpro_search_query
 */
function pmprobb_pre_get_posts($query) {

    global $wpdb;
		
  	// Make sure pmpro and bbpress are active.
	if ( ! defined( 'PMPRO_VERSION' ) || ! class_exists( 'bbPress' ) ) {
		return $query;
	}

	// Get option to see if we need to hide Membership forum from front-end.
	$options = pmprobb_getOptions();
	if(empty($options['hide_member_forums'])) {
		return $query;
	}

	//only filter front end queries for forums/topics.
	if( is_admin() || ! isset( $query->query_vars['post_type'] ) || ! pmprobb_check_values( $query->query_vars['post_type'], array( 'forum', 'topic', 'reply' ) ) ) {
		return $query;
	}

	// Don't filter bbPress form handlers, cron, or WP-CLI. They act on all forums, not as a front-end visitor.
	if ( doing_action( 'bbp_post_request' ) || doing_action( 'bbp_get_request' ) || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return $query;
	}

	// Single forums, topics, and replies are protected by pmprobbp_check_forum().
	if ( $query->is_singular() ) {
		return $query;
	}

	// Restricted IDs are cached per user for the rest of the request.
	static $restricted_ids = array();
	$user_id = get_current_user_id();
	if ( ! isset( $restricted_ids[ $user_id ] ) ) {
		$restricted_ids[ $user_id ] = array();

		//get all member forums
		$sqlQuery = "SELECT ID FROM $wpdb->posts WHERE post_type LIKE 'forum'";
		$all_forums = $wpdb->get_col($sqlQuery); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Static query with no user input.

		//add restricted forums to array
		$restricted_forum_ids = array();
		foreach($all_forums as $forum_id) {
			if(!pmpro_has_membership_access($forum_id))
				$restricted_forum_ids[] = $forum_id;
		}

		//if there are restricted forums, find their topics and replies
		if(!empty($restricted_forum_ids))
		{	
			$sqlQuery = "SELECT post_id FROM $wpdb->postmeta WHERE meta_key LIKE '_bbp_forum_id' AND meta_value IN(" . implode(',', array_map( 'intval', $restricted_forum_ids ) ) . ")";
			$restricted_topic_ids = $wpdb->get_col($sqlQuery); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- IN list is built from intval'd forum IDs.

			$restricted_ids[ $user_id ] = array_merge( $restricted_topic_ids, $restricted_forum_ids );
		}
	}

	//exclude restricted forums, topics, and replies
	if ( ! empty( $restricted_ids[ $user_id ] ) ) {
		$post__in = $query->get( 'post__in' );
		if ( ! empty( $post__in ) ) {
			// WP_Query ignores post__not_in when post__in is set (e.g. bbPress stickies).
			$post__in = array_diff( array_map( 'intval', (array) $post__in ), array_map( 'intval', $restricted_ids[ $user_id ] ) );
			$query->set( 'post__in', empty( $post__in ) ? array( 0 ) : array_values( $post__in ) );
		} else {
			$query->set( 'post__not_in', array_merge( (array) $query->get( 'post__not_in' ), $restricted_ids[ $user_id ] ) );
		}
	}
	
    return $query;
}

/*
	Adds "pmpro-level-ID" to the forum topic replies post class where ID
	is the membership level of the reply author. Useful for styling
	forum replies based on membership level.
	
	Style the replies using this post class in the following format:
	#bbpress-forums li.bbp-body div.pmpro-level-1 { } 
	#bbpress-forums li.bbp-body div.pmpro-level-2 { }
	Add this code to your active theme's functions.php or a custom plugin.
*/
function pmprobb_pmpro_reply_post_class($classes) {
	// Make sure pmpro and bbpress are active.
	if ( ! defined( 'PMPRO_VERSION' ) || ! class_exists( 'bbPress' ) ) {
		return $classes;
	}

	$reply_author_id = bbp_get_reply_author_id();
	$reply_author_membership_levels = pmpro_getMembershipLevelsForUser( $reply_author_id );
	foreach ($reply_author_membership_levels as $level) {
		$classes[] = 'pmpro-level-' . $level->id;
	}
	return $classes;
}
add_filter( 'bbp_get_reply_class', 'pmprobb_pmpro_reply_post_class');

/*
	Generates CSS to color member posts.
*/
function pmprobb_forum_color_css() {
	//only on forum pages
	if(!pmpro_bbp_is_forum())
		return;
	
	//get color options and build rules
	$options = pmprobb_getOptions();	
	$rules = array();
	if(!empty($options['levels'])) {
		foreach($options['levels'] as $level_id => $level) {
			if(!empty($level['color']))
				$rules[] = ".topic.pmpro-level-" . $level_id . ", .reply.pmpro-level-" . $level_id . " {background-color: " . $level['color'] . " !important; }";
		}
	}
	
	//no rules?
	if(empty($rules))
		return false;
	
	//show rules
	?>
<style type="text/css" media="screen">
	<?php echo esc_html( implode("\n", $rules) ) . "\n";?>
</style>
	<?php
}
add_action('wp_head', 'pmprobb_forum_color_css');

/*
	Add links to the top of the member links
*/
function pmprobb_pmpro_member_links_top() {
  // Make sure pmpro and bbpress are active.
	if ( ! defined( 'PMPRO_VERSION' ) || ! class_exists( 'bbPress' ) ) {
		return;
	}

	$options = pmprobb_getOptions();
	if(empty($options['member_links']))
		return;
	
	$forums = get_posts(
		array(
			'post_type'      => bbp_get_forum_post_type(),
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
		)
	);
	foreach($forums as $forum) {
		//show in member links?	
		if(pmpro_has_membership_access($forum->ID)) {
		?>
		<li><a href="<?php echo esc_url( get_permalink($forum->ID) );?>"><?php echo esc_html( $forum->post_title );?></a></li>
		<?php
		}
	}
}
add_filter('pmpro_member_links_top','pmprobb_pmpro_member_links_top');

/*
	Hide forums from list and search results
	@deprecated 1.9.3 No longer hooked; pmprobb_pre_get_posts() hides member forums.
*/
function pmprobb_pmpro_search_filter_post_types($post_types)
{
	$options = pmprobb_getOptions();
	if(!empty($options['hide_member_forums'])) {
		$post_types[] = 'forum';
		$post_types[] = 'topic';
		$post_types[] = 'reply';
		array_unique($post_types);	
	}
	return $post_types;
}

/**
 * Change error message for PMPro bbPress	
 */
function pmprobb_pmpro_bbp_error_msg()
{
	$options = pmprobb_getOptions();
	return $options['error_message'];
}
add_filter('pmpro_bbp_error_msg', 'pmprobb_pmpro_bbp_error_msg');

/*
	Hide the forum role from the bbPress forums replies author link.	
*/	
function pmprobb_pmpro_hide_role($args) {
	$options = pmprobb_getOptions();
	if(!empty($options['hide_forum_roles']))
		$args['show_role'] = false;
	return $args;
}
add_filter ('bbp_before_get_reply_author_link_parse_args', 'pmprobb_pmpro_hide_role' );

/*
    Change user's forum role when they change levels.
    TODO: For MMPU compatibility, we need to get all of the user's Levels
          and use the highest role found.
	@deprecated 1.9
*/
function pmprobb_pmpro_after_change_membership_level( $level_id, $user_id, $cancel_level_id ) {
	// Mark as deprecated.
	_deprecated_function( __FUNCTION__, '1.9', 'pmprobb_pmpro_after_change_membership_level' );

    // Make sure bbPress is active.
    if ( ! function_exists( 'bbp_set_user_role' ) ) {
        return;
    }
    
    // Ignore admins.
    if ( user_can( $user_id, 'manage_options' ) ) {
        return;
    }
    
    if ( $level_id > 0 ) {
        // Give them the role for their level.
        $bbp_new_role = pmprobb_get_role_for_level( $level_id );
        bbp_set_user_role( $user_id, $bbp_new_role );
    } else {
        // Cancelling. Give them the default role back
        // if their old level was a non-default role.
        $bbp_old_role = pmprobb_get_role_for_level( $cancel_level_id );
        $bbp_default_role = get_option( '_bbp_default_role', 'bbp_participant' );
        if ( $bbp_old_role != $bbp_default_role ) {
            bbp_set_user_role( $user_id, $bbp_default_role );
        }
    }
}

/**
 * Change user's forum role when they change levels.
 *
 * bbPress only supports one forum role per user, so we can't add and remove
 * roles the way the WP Roles Add On does. Instead we record the role PMPro
 * assigns ( user meta 'pmprobb_assigned_role' ) so that on later level changes
 * we can tell a level-granted role apart from one set manually on the Edit User
 * screen. PMPro only ever changes a role it assigned itself:
 *
 * - A current level grants a role and PMPro owns (or has not claimed) the slot:
 *   assign the role and record it.
 * - No current level grants a role and PMPro still owns the slot: revoke the
 *   role and fall back to the bbPress default.
 * - The user's current role was set manually (does not match what PMPro
 *   recorded): leave it alone.
 *
 * Existing role holders predate the 'pmprobb_assigned_role' meta, so we also
 * infer ownership from the levels the user just left: if the current role is
 * exactly what those levels would have granted, PMPro most likely set it. This
 * inference is used only to (re)claim the slot when applying a role — never to
 * revoke one — so a role we cannot prove we assigned is never removed.
 *
 * @since 1.9
 *
 * @param array $pmpro_old_user_levels Array of user_id => old_levels_for_user.
 */
function pmprobb_after_all_membership_level_changes( $pmpro_old_user_levels ) {
	// Make sure that bbPress is active.
	if ( ! function_exists( 'bbp_set_user_role' ) ) {
		return;
	}

	// The role to fall back to when PMPro revokes a role it assigned.
	$bbp_default_role = get_option( '_bbp_default_role', 'bbp_participant' );
	if ( empty( $bbp_default_role ) ) {
		$bbp_default_role = 'bbp_participant';
	}

	// Loop through all users who changed levels.
	foreach ( $pmpro_old_user_levels as $user_id => $old_levels ) {
		// Get the user who changed levels.
		$user = get_userdata( $user_id );

		// Ignore admins and users who don't exist.
		if ( empty( $user ) || user_can( $user_id, 'manage_options' ) ) {
			continue;
		}

		// The forum role the user's current levels call for. Empty when every
		// current level is set to "Preserve Current Forum Role". When more than
		// one current level grants a role, the highest-capability one wins.
		$new_levels   = pmpro_getMembershipLevelsForUser( $user_id );
		$desired_role = pmprobb_get_highest_role_for_levels( $new_levels );

		// The user's current forum role and the role PMPro last assigned them.
		$current_role  = bbp_get_user_role( $user_id );
		$assigned_role = get_user_meta( $user_id, 'pmprobb_assigned_role', true );

		// PMPro owns the slot only if the current role is the one it recorded.
		$pmpro_owns = ( ! empty( $assigned_role ) && $assigned_role === $current_role );

		// An empty role or the default role is an open slot PMPro may claim. Any
		// other role is treated as a manual assignment and left alone.
		$slot_is_open = ( empty( $current_role ) || $current_role === $bbp_default_role );

		// For users who predate the assigned-role meta: infer that PMPro set the
		// current role if it matches what the levels they just left would have
		// granted. Only used to claim the slot when applying a role, below.
		$old_granted       = pmprobb_get_highest_role_for_levels( $old_levels );
		$pmpro_set_current = ( ! empty( $old_granted ) && $old_granted === $current_role );

		if ( ! empty( $desired_role ) ) {
			// A current level grants a forum role. Apply it if PMPro owns the
			// slot, the slot is open, or PMPro appears to have set the current
			// role via a prior level, so we never override a role set manually
			// outside of PMPro.
			if ( $pmpro_owns || $slot_is_open || $pmpro_set_current ) {
				bbp_set_user_role( $user_id, $desired_role );
				update_user_meta( $user_id, 'pmprobb_assigned_role', $desired_role );
			}
		} elseif ( $pmpro_owns ) {
			// No current level grants a role and PMPro recorded assigning the
			// current role, so revoke it and fall back to the default. Inferred
			// ownership is deliberately not enough to revoke — we only remove a
			// role we explicitly recorded assigning.
			bbp_set_user_role( $user_id, $bbp_default_role );
			delete_user_meta( $user_id, 'pmprobb_assigned_role' );
		}
	}
}
add_action( 'pmpro_after_all_membership_level_changes', 'pmprobb_after_all_membership_level_changes' );

/*
	Adds a Section "Membership Level" and displays the user's levels
	on the bbPress User Profile page.	
*/
function pmprobb_pmpro_bbp_template_before_user_profile() 
{
  // Make sure pmpro and bbpress are active.
  if ( ! defined( 'PMPRO_VERSION' ) || ! class_exists( 'bbPress' ) ) {
    return;
  }

	$options = pmprobb_getOptions();
	if(empty($options['show_membership_levels']))
		return;
	
	$membership_levels = pmpro_getMembershipLevelsForUser( bbp_get_user_id( 0, true, false ) );
	$level_names = wp_list_pluck( $membership_levels, 'name' );
	if ( ! empty( $level_names ) ) {
		?>
		<div id="bbp-user-profile" class="bbp-user-profile">
			<h2 class="entry-title"><?php echo esc_html( _n( 'Membership Level', 'Membership Levels', count( $level_names ), 'pmpro-bbpress' ) );?></h2>
			<div class="bbp-user-section">
				<?php echo esc_html( implode( ', ', $level_names ) ); ?>
			</div>
		</div>
		<?php
	}
};
add_action( 'bbp_template_before_user_profile', 'pmprobb_pmpro_bbp_template_before_user_profile', 10, 0 );

/*
	Display the Membership Levels of the reply author 
	in your bbPress forum replies.	
*/
function pmprobb_pmpro_bbp_theme_after_reply_author_details() 
{
  // Make sure pmpro and bbpress are active.
  if ( ! defined( 'PMPRO_VERSION' ) || ! class_exists( 'bbPress' ) ) {
    return;
  }

	$options = pmprobb_getOptions();
	if(empty($options['show_membership_levels']))
		return;
		
	$displayed_user = bbp_get_reply_author_id(bbp_get_reply_id());
	$membership_levels = pmpro_getMembershipLevelsForUser( $displayed_user );
	$level_names = wp_list_pluck( $membership_levels, 'name' );
	if ( ! empty( $level_names ) ) {
	  echo '<br /><div class="bbp-author-role">' . esc_html( implode( ', ', $level_names ) ) . '</div>';
	}
}
add_action('bbp_theme_after_reply_author_details','pmprobb_pmpro_bbp_theme_after_reply_author_details', 10, 0);

/*
	Block the reply content if non-members try to access it directly
*/
function pmprobb_auth_reply_view($content, $reply_id)
{	
	//make sure PMPro is active
	if(!function_exists('pmpro_has_membership_access'))
		return $content;
	
	$has_access = pmpro_has_membership_access(bbp_get_reply_forum_id($reply_id), NULL, true);	
	if(!$has_access[0] || (!empty($has_access[1]) && !is_user_logged_in())) {
		$content = __( 'Replies viewable by members only', 'pmpro-bbpress' );
	}
	
	return $content;

}
add_filter( 'bbp_get_reply_content', 'pmprobb_auth_reply_view', 10, 2 );

/**
 * Block the topic content if non-members try to access it outside of the topic page,
 * such as in topic feeds, forum search results and topic excerpts.
 *
 * @since 1.9.3
 *
 * @param string $content  The topic content.
 * @param int    $topic_id The topic ID.
 * @return string
 */
function pmprobb_auth_topic_view( $content, $topic_id ) {
	// Make sure PMPro is active.
	if ( ! function_exists( 'pmpro_has_membership_access' ) ) {
		return $content;
	}

	$has_access = pmpro_has_membership_access( bbp_get_topic_forum_id( $topic_id ), NULL, true );
	if ( ! $has_access[0] || ( ! empty( $has_access[1] ) && ! is_user_logged_in() ) ) {
		$content = __( 'Topics viewable by members only', 'pmpro-bbpress' );
	}

	return $content;
}
add_filter( 'bbp_get_topic_content', 'pmprobb_auth_topic_view', 10, 2 );

/**
 * This will check if values are inside the haystack to check. Wrapper function for pre_get_posts sometimes passing array sometimes passes string.
 * @param $needle string/array. Checks whether values are in array via array to array comparison or string to array.
 * @param $haystack array. Array of values to compare $needle to.
 * @param $r boolean. Returns true or false if arrays match.
 */
function pmprobb_check_values( $needle, $haystack ) {
	if ( is_array( $needle ) ) {
		$r = array_intersect( $needle, $haystack );
	} else {
		$r = in_array( $needle, $haystack );
	}
	
	return $r;
}


/**
 * Function to stop non-members from receiving member only emails/notifications to subscribed topics
 * @since 1.7
 */
function pmprobb_non_member_reply_notifications( $user_ids, $reply_id, $topic_id ) {

	// If no user ID's are subscribed to a topic, just bail.
	if ( empty( $user_ids ) ) {
		return $user_ids;
	}
	
	// Make sure PMPro is active.
	if ( ! function_exists( 'pmpro_has_membership_access' ) ) {
		return $user_ids;
	}

	// Check if topic id belongs to restricted forum.
	$forum_id = bbp_get_topic_forum_id( $topic_id );

	if ( is_array( $user_ids ) ) {
		$allowed_users = array();
		foreach( $user_ids as $user_id ) {
			if (  pmpro_has_membership_access( $forum_id, $user_id, false ) ) {
				$allowed_users[] = $user_id;
			}
		}

		$user_ids = $allowed_users;
	}

	// Check if users have access to that forum or has an active membership level, if not remove them.
	return $user_ids;
}
add_filter( 'bbp_topic_subscription_user_ids', 'pmprobb_non_member_reply_notifications', 10, 3 );

/**
 * Stop users who can't access a forum from receiving new topic emails for it,
 * such as members whose membership ended after they subscribed to the forum.
 *
 * @since 1.9.3
 *
 * @param array $user_ids The IDs of users subscribed to the forum.
 * @param int   $topic_id The new topic ID.
 * @param int   $forum_id The forum ID.
 * @return array
 */
function pmprobb_non_member_topic_notifications( $user_ids, $topic_id, $forum_id ) {
	// If no user IDs are subscribed to the forum, or PMPro is not active, just bail.
	if ( empty( $user_ids ) || ! function_exists( 'pmpro_has_membership_access' ) ) {
		return $user_ids;
	}

	$allowed_users = array();
	foreach ( (array) $user_ids as $user_id ) {
		if ( pmpro_has_membership_access( $forum_id, $user_id, false ) ) {
			$allowed_users[] = $user_id;
		}
	}

	return $allowed_users;
}
add_filter( 'bbp_forum_subscription_user_ids', 'pmprobb_non_member_topic_notifications', 10, 3 );

/*
Function to add links to the plugin row meta
*/
function pmprobb_plugin_row_meta($links, $file) {
	if(strpos($file, 'pmpro-bbpress.php') !== false)
	{
		$new_links = array(
			'<a href="' . esc_url('https://www.paidmembershipspro.com/add-ons/pmpro-bbpress/')  . '" title="' . esc_attr( __( 'View Documentation', 'pmpro-bbpress' ) ) . '">' . esc_html__( 'Docs', 'pmpro-bbpress' ) . '</a>',
			'<a href="' . esc_url('https://paidmembershipspro.com/support/') . '" title="' . esc_attr( __( 'Visit Customer Support Forum', 'pmpro-bbpress' ) ) . '">' . esc_html__( 'Support', 'pmpro-bbpress' ) . '</a>',
		);
		$links = array_merge($links, $new_links);
	}
	return $links;
}
add_filter('plugin_row_meta', 'pmprobb_plugin_row_meta', 10, 2);
