<?php
/**
 * Global Functions
 *
 * @package     EPL
 * @subpackage  Functions/Global
 * @copyright   Copyright (c) 2020, Merv Barrett
 * @license     http://opensource.org/licenses/gpl-2.0.php GNU Public License
 * @since       1.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get list of all EPL image sizes
 *
 * @since 3.2.3
 * @since 3.6 The medium crop (epl-image-medium-crop) doubled from 300x200 to 600x400, for sharp images on high resolution screens and wider cards. Images uploaded before need their thumbnails regenerated to get the new size; until then the existing 300x200 files are used.
 */
function get_epl_image_sizes() {
	return apply_filters(
		'epl_image_sizes',
		array(
			array(
				'id'     => 'admin-list-thumb',
				'height' => 100,
				'width'  => 100,
				'crop'   => true,
			),
			array(
				'id'     => 'epl-image-medium-crop',
				'height' => 400,
				'width'  => 600,
				'crop'   => true,
			),
		)
	);
}

/**
 * Register image sizes for the admin list of property
 * and a hard cropped medium image (epl-image-medium-crop) for use in archives and widgets
 *
 * @since 1.0
 * @since 3.6 epl-image-medium-crop is 600x400, was 300x200. Sizes come from get_epl_image_sizes().
 */
function epl_image_sizes() {

	$epl_sizes = get_epl_image_sizes();

	foreach ( $epl_sizes as $epl_size ) {
		add_image_size( $epl_size['id'], $epl_size['width'], $epl_size['height'], $epl_size['crop'] );
	}
}
add_action( 'after_setup_theme', 'epl_image_sizes' );

/**
 * Gives the hard cropped image a friendly name
 *
 * @param array $epl_sizes Array of image sizes.
 *
 * @return array
 * @since 1.0
 * @since 3.6 Label says 600x400, the new medium crop size.
 */
function epl_image_size_names_choose( $epl_sizes ) {
	return array_merge(
		$epl_sizes,
		array(
			'epl-image-medium-crop' => __( 'Medium 600x400 hard Crop', 'easy-property-listings' ),
		)
	);
}
add_filter( 'image_size_names_choose', 'epl_image_size_names_choose' );

/**
 * Is this the main query of an author page (or its feed) on the front end?
 *
 * Widgets, menus and plugins can query posts by author too, and the admin lists can be filtered by author.
 * None of those are the author page.
 *
 * @param WP_Query $query WP Query object.
 *
 * @return bool
 * @since 3.6.4
 */
function epl_is_author_archive_query( $query ) {
	return ! is_admin() && $query->is_main_query() && $query->is_author();
}

/**
 * Add Custom Post Types to Author Archives
 *
 * @param WP_Query $query WP Query object.
 * @since 1.0
 * @since 3.6.4 Waits for the author page's own query. It used to run on the first query of any kind and then remove itself, so a query made earlier by another plugin (Elementor, the WP All Import add-on) left the author page without its listings.
 */
function epl_property_author_archives( $query ) {
	// Add 'Rentals' post type to author archives.
	if ( epl_is_author_archive_query( $query ) ) {
		$query->set( 'post_type', array( 'directory', 'rental', 'testimonial', 'property', 'post' ) );
	}
}
add_action( 'pre_get_posts', 'epl_property_author_archives' );

/**
 * Add Custom Post Types to Author Archive Page
 *
 * @param WP_Query $query WP Query object.
 * @since 1.0
 * @since 3.6.4 Waits for the author page's own query, like epl_property_author_archives().
 */
function epl_custom_post_author_archive( $query ) {
	if ( epl_is_author_archive_query( $query ) ) {
		$query->set( 'post_type', array( 'property', 'rental', 'testimonial', 'post', 'commercial', 'land' ) );
	}
}
add_action( 'pre_get_posts', 'epl_custom_post_author_archive' );

/**
 * Gravity Forms Filter for populating contact form with author email address
 *
 * Create a gravity from and add a hidden field and enable "Allow field to be populated dynamically"
 * option on the advanced tab. Use author_email as the Parameter Name and when a form is submitted
 * the email address of the author of that property/page/post will be added to the hidden field.
 * You can then setup the forwarding and notifications directly to the author as their email
 * will be part of the form.
 *
 * @param string $value Form pre populating field.
 *
 * @return string
 * @since 1.0
 * @since 3.5.14 Improvements to author email return values in gravity forms email hook.
 */
function epl_populate_post_author_email( $value ) {

	if ( is_author() ) {
		$author = get_queried_object();
		if ( $author instanceof WP_User ) {
			return $author->user_email;
		}
	}

	global $post;
	if ( $post instanceof WP_Post ) {
		$author_email = get_the_author_meta( 'user_email', $post->post_author );
		if ( ! empty( $author_email ) ) {
			return $author_email;
		}
	}

	return '';
}
add_filter( 'gform_field_value_author_email', 'epl_populate_post_author_email' );

/**
 * Gravity Forms: populate a field with the listing's second agent email
 *
 * Add a hidden field, tick "Allow field to be populated dynamically" on its Advanced tab and
 * use the Parameter Name author_email_secondary. Empty when the listing has no second agent.
 *
 * @param string $value Field value.
 *
 * @return string
 * @since 3.6
 */
function epl_populate_secondary_author_email( $value ) {
	global $property;

	if ( ! $property instanceof EPL_Property_Meta ) {
		return '';
	}

	$agent_id = epl_listing_has_secondary_agent();

	return $agent_id ? (string) get_the_author_meta( 'user_email', $agent_id ) : '';
}
add_filter( 'gform_field_value_author_email_secondary', 'epl_populate_secondary_author_email' );

/**
 * Gravity Forms: populate a field with the primary agent email
 *
 * Parameter Name primary_agent_email. Uses the current EPL author, so it follows the Staff
 * Directory agent on staff pages.
 *
 * @param string $value Field value.
 *
 * @return string
 * @since 3.6
 */
function epl_populate_primary_agent_email( $value ) {
	global $epl_author;

	return ( is_object( $epl_author ) && ! empty( $epl_author->email ) ) ? (string) $epl_author->email : '';
}
add_filter( 'gform_field_value_primary_agent_email', 'epl_populate_primary_agent_email' );

/**
 * Gravity Forms: populate a field with the primary agent name
 *
 * Parameter Name primary_agent_name.
 *
 * @param string $value Field value.
 *
 * @return string
 * @since 3.6
 */
function epl_populate_primary_agent_name( $value ) {
	global $epl_author;

	return ( is_object( $epl_author ) && ! empty( $epl_author->name ) ) ? (string) $epl_author->name : '';
}
add_filter( 'gform_field_value_primary_agent_name', 'epl_populate_primary_agent_name' );

/**
 * Gravity Forms: populate a field with the listing unique ID
 *
 * Parameter Name property_unique_id.
 *
 * @param string $value Field value.
 *
 * @return string
 * @since 3.6
 */
function epl_populate_property_unique_id( $value ) {
	global $property;

	return $property instanceof EPL_Property_Meta ? (string) $property->get_property_meta( 'property_unique_id' ) : '';
}
add_filter( 'gform_field_value_property_unique_id', 'epl_populate_property_unique_id' );

/**
 * Gravity Forms: populate a field with the listing office ID
 *
 * Parameter Name property_office_id.
 *
 * @param string $value Field value.
 *
 * @return string
 * @since 3.6
 */
function epl_populate_property_office_id( $value ) {
	global $property;

	return $property instanceof EPL_Property_Meta ? (string) $property->get_property_meta( 'property_office_id' ) : '';
}
add_filter( 'gform_field_value_property_office_id', 'epl_populate_property_office_id' );
