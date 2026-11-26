<?php
/**
 * Plugin Name: Service Menu
 * Description: Publish a restaurant menu grouped by course using [service_menu].
 * Version: 1.0.0
 * Requires PHP: 7.4
 */
defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
    register_post_type( 'sm_dish', array(
        'label' => 'Menu dishes',
        'public' => false,
        'show_ui' => true,
        'show_in_rest' => true,
        'menu_icon' => 'dashicons-carrot',
        'supports' => array( 'title', 'excerpt', 'page-attributes' ),
    ) );
    register_taxonomy( 'sm_course', 'sm_dish', array(
        'label' => 'Courses',
        'public' => false,
        'show_ui' => true,
        'show_in_rest' => true,
        'hierarchical' => true,
        'show_admin_column' => true,
    ) );
} );

add_shortcode( 'service_menu', function ( $attributes ) {
    $options = shortcode_atts( array( 'course' => '' ), $attributes, 'service_menu' );
    $query = array(
        'post_type' => 'sm_dish',
        'post_status' => 'publish',
        'has_password' => false,
        'posts_per_page' => -1,
        'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC', 'ID' => 'ASC' ),
        'no_found_rows' => true,
    );
    if ( '' !== $options['course'] ) {
        $query['tax_query'] = array( array(
            'taxonomy' => 'sm_course',
            'field' => 'slug',
            'terms' => sanitize_title( $options['course'] ),
            'include_children' => false,
        ) );
    }
    $groups = array();
    foreach ( get_posts( $query ) as $dish ) {
        $courses = get_the_terms( $dish, 'sm_course' );
        $labels = array( 'Other dishes' );
        if ( $courses && ! is_wp_error( $courses ) ) {
            $labels = array();
            foreach ( $courses as $course ) {
                if ( '' === $options['course'] || $course->slug === sanitize_title( $options['course'] ) ) {
                    $labels[] = $course->name;
                }
            }
        }
        foreach ( $labels as $label ) {
            $groups[ $label ][] = $dish;
        }
    }
    if ( ! $groups ) {
        return '<p>No dishes available.</p>';
    }
    ksort( $groups, SORT_NATURAL | SORT_FLAG_CASE );
    $html = '';
    foreach ( $groups as $label => $dishes ) {
        $html .= '<section><h2>' . esc_html( $label ) . '</h2><ul>';
        foreach ( $dishes as $dish ) {
            $html .= '<li><strong>' . esc_html( $dish->post_title ) . '</strong>';
            if ( '' !== $dish->post_excerpt ) {
                $html .= '<p>' . esc_html( $dish->post_excerpt ) . '</p>';
            }
            $html .= '</li>';
        }
        $html .= '</ul></section>';
    }
    return $html;
} );

/** Provide a paginated menu feed for restaurant sites and digital signs. */
add_action( 'rest_api_init', function () {
    register_rest_route( 'service-menu/v1', '/dishes', array(
        'methods' => WP_REST_Server::READABLE,
        'permission_callback' => '__return_true',
        'args' => array(
            'page' => array( 'default' => 1, 'type' => 'integer', 'minimum' => 1,
                'maximum' => 10000, 'validate_callback' => 'rest_validate_request_arg' ),
        ),
        'callback' => function ( WP_REST_Request $request ) {
            $query = new WP_Query( array(
                'post_type' => 'sm_dish', 'post_status' => 'publish', 'has_password' => false,
                'posts_per_page' => 20, 'paged' => (int) $request['page'],
                'orderby' => array( 'menu_order' => 'ASC', 'ID' => 'ASC' ),
            ) );
            $items = array();
            foreach ( $query->posts as $dish ) {
                $items[] = array( 'id' => $dish->ID, 'name' => $dish->post_title,
                    'description' => wp_strip_all_tags( $dish->post_excerpt ) );
            }
            $response = rest_ensure_response( $items );
            $response->header( 'X-WP-TotalPages', (string) $query->max_num_pages );
            return $response;
        },
    ) );
} );
