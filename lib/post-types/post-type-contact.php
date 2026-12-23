<?php
/**
 * Register post type Contact
 *
 * @package     EPL
 * @subpackage  PostTypes/Contact
 * @copyright   Copyright (c) 2020, Merv Barrett
 * @license     http://opensource.org/licenses/gpl-2.0.php GNU Public License
 * @since       3.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and sets up the Contact custom post type
 *
 * @since 3.0
 * @since 3.5.1 Plural for viewing contacts.
 * @since 3.6.5 Contacts have their own permissions (edit_epl_contacts and so on), given by epl_contact_grant_capabilities() to users who pass the Contact Access Level setting. They used the blog post permissions, so Contributors and above could open the standard contact screens.
 *
 * @return void
 */
function epl_register_custom_post_type_contact() {

	$archives = defined( 'EPL_CONTACT_DISABLE_ARCHIVE' ) && EPL_CONTACT_DISABLE_ARCHIVE ? false : true;
	$slug     = defined( 'EPL_CONTACT_SLUG' ) ? EPL_CONTACT_SLUG : 'epl-contact';
	$rewrite  = defined( 'EPL_CONTACT_DISABLE_REWRITE' ) && EPL_CONTACT_DISABLE_REWRITE ? false : array(
		'slug'       => $slug,
		'with_front' => false,
	);

	$labels = apply_filters(
		'epl_contact_labels',
		array(
			'name'               => __( 'Contacts', 'easy-property-listings' ),
			'singular_name'      => __( 'Contact', 'easy-property-listings' ),
			'menu_name'          => __( 'Contact', 'easy-property-listings' ),
			'add_new'            => __( 'Add New', 'easy-property-listings' ),
			'add_new_item'       => __( 'Add New Contact', 'easy-property-listings' ),
			'edit_item'          => __( 'Edit Contact', 'easy-property-listings' ),
			'new_item'           => __( 'New Contact', 'easy-property-listings' ),
			'update_item'        => __( 'Update Contact', 'easy-property-listings' ),
			'all_items'          => __( 'All Contacts', 'easy-property-listings' ),
			'view_item'          => __( 'View Contact', 'easy-property-listings' ),
			'view_items'         => __( 'View Contacts', 'easy-property-listings' ),
			'search_items'       => __( 'Search Contact', 'easy-property-listings' ),
			'not_found'          => __( 'Contact Not Found', 'easy-property-listings' ),
			'not_found_in_trash' => __( 'Contact Not Found in Trash', 'easy-property-listings' ),
			'parent_item_colon'  => __( 'Parent Contact:', 'easy-property-listings' ),
		)
	);

	$contact_args = array(
		'labels'             => $labels,
		'public'             => false,
		'publicly_queryable' => false,
		'show_ui'            => true,
		'show_in_menu'       => false,
		'query_var'          => false,
		'rewrite'            => $rewrite,
		'menu_icon'          => 'dashicons-admin-home',
		'capability_type'    => array( 'epl_contact', 'epl_contacts' ),
		'map_meta_cap'       => true,
		'has_archive'        => $archives,
		'hierarchical'       => false,
		'supports'           => apply_filters( 'epl_contact_supports', array( 'title', 'editor', 'author', 'thumbnail', 'excerpt', 'comments' ) ),
	);
	register_post_type( 'epl_contact', apply_filters( 'epl_contact_post_type_args', $contact_args ) );
}
add_action( 'init', 'epl_register_custom_post_type_contact', 0 );

/**
 * Give contact permissions only to users who pass the Contact Access Level setting.
 *
 * Contacts have their own permissions (see epl_register_custom_post_type_contact()). WordPress asks for them on its
 * own contact screens: the list, edit and trash. EPL's Contacts pages check epl_contact_access().
 *
 * @since 3.6.5
 *
 * @param array   $allcaps The user's capabilities.
 * @param array   $caps    The capabilities being checked.
 * @param array   $args    The capability check, with the object ID when there is one.
 * @param WP_User $user    The user.
 *
 * @return array
 */
function epl_contact_grant_capabilities( $allcaps, $caps, $args, $user ) {
	$contact_caps = epl_contact_capabilities();

	if ( ! array_intersect( $caps, $contact_caps ) ) {
		return $allcaps;
	}

	$allowed = epl_get_option( 'min_contact_access' );
	$allowed = empty( $allowed ) ? 'level_10' : $allowed;
	$can     = ! empty( $allcaps[ $allowed ] );

	/** This filter is documented in lib/includes/admin/contacts/contact-functions.php */
	if ( get_current_user_id() === (int) $user->ID ) {
		$can = (bool) apply_filters( 'epl_contact_access', $can );
	}

	if ( $can ) {
		foreach ( $contact_caps as $cap ) {
			$allcaps[ $cap ] = true;
		}
	}

	return $allcaps;
}
add_filter( 'user_has_cap', 'epl_contact_grant_capabilities', 10, 4 );

/**
 * The permissions of the contact post type, like edit_epl_contacts. Not "read": everyone has it.
 *
 * @since 3.6.5
 *
 * @return array
 */
function epl_contact_capabilities() {
	$post_type = get_post_type_object( 'epl_contact' );
	if ( ! $post_type ) {
		return array();
	}

	return array_values( array_diff( array_unique( array_values( (array) $post_type->cap ) ), array( 'read' ) ) );
}
