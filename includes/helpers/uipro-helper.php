<?php

defined('UIPRO') or exit();

use UIPro\UIPro;

class UIPro_Helper{
    protected static $cache = array();

    /**
     * Harden a query-args array that was supplied by a (possibly
     * unauthenticated) AJAX request before it is handed to WP_Query / get_posts.
     *
     * The front-end "load more" and "filter" handlers rebuild the query from a
     * base64-encoded payload sent by the browser. Because that payload is fully
     * attacker-controlled, we must make sure it can only ever surface public,
     * published content and can never pull back private, draft, pending, future
     * or password-protected posts.
     *
     * @param mixed $args Decoded query args (expected to be an array).
     *
     * @return array
     */
    public static function sanitize_ajax_query_args( $args ) {
        if ( ! is_array( $args ) ) {
            return array();
        }

        // Never allow the caller to choose the post status: only published,
        // publicly visible content may be returned from a public endpoint.
        $args['post_status'] = 'publish';

        // Exclude password-protected posts; their content is not meant to be
        // disclosed without the password.
        $args['has_password'] = false;

        // Drop a few keys that let the payload read otherwise hidden content or
        // run an unbounded query.
        unset(
            $args['post_password'],
            $args['perm'],
            $args['suppress_filters']
        );

        // Cap the number of returned items so the endpoint cannot be abused to
        // dump the whole table in a single request.
        if ( isset( $args['posts_per_page'] ) ) {
            $per_page = (int) $args['posts_per_page'];
            if ( $per_page <= 0 || $per_page > 100 ) {
                $args['posts_per_page'] = 100;
            }
        }
        if ( isset( $args['numberposts'] ) ) {
            $number = (int) $args['numberposts'];
            if ( $number <= 0 || $number > 100 ) {
                $args['numberposts'] = 100;
            }
        }

        return $args;
    }

    /**
     * Make a value safe to use as an HTML tag name.
     *
     * Widget templates build tags from settings such as "title_tag". Those
     * settings can also arrive through the public AJAX payloads, so only
     * the leading run of letters and digits is kept and tags that can run code are refused.
     * Values some templates use as markers ("lead", "meta") are kept as is.
     *
     * @param mixed  $tag
     * @param string $default
     *
     * @return string
     */
    public static function sanitize_html_tag( $tag, $default = 'div' ) {
        $tag = ( is_string( $tag ) && preg_match( '/^[a-zA-Z][a-zA-Z0-9]*/', trim( $tag ), $match ) ) ? strtolower( $match[0] ) : '';

        $blocked = array( 'script', 'style', 'iframe', 'object', 'embed', 'link', 'base', 'form', 'svg', 'math', 'template', 'noscript' );

        if ( '' === $tag || in_array( $tag, $blocked, true ) ) {
            return $default;
        }

        return $tag;
    }

    /**
     * Sanitize the "page" value used for AJAX pagination.
     *
     * @param mixed $page
     *
     * @return int
     */
    public static function sanitize_ajax_page( $page ) {
        return max( 0, absint( $page ) );
    }

    public static function get_cat_taxonomy( $term = 'category', $cats = false, $vc = false ) {
        if ( ! $cats ) {
            $cats = array();
        }

        $store_id   = __METHOD__;
        $store_id  .= '::'.$term;
        $store_id  .= '::'.serialize($cats);
        $store_id  .= '::'.$vc;
        $store_id   = md5($store_id);

        if(isset(static::$cache[$store_id])){
            return static::$cache[$store_id];
        }

        if ( is_admin() ) {
            $args  = array(
                'pad_counts'   => 1,
                'hierarchical' => 1,
                'hide_empty'   => false,
                'orderby'      => 'name',
                'menu_order'   => false
            );
            $terms = get_terms( $term, $args );
            if ( is_wp_error( $terms ) ) {
            } else {
                if ( empty( $terms ) ) {
                } else {
                    $prefix = '';
                    foreach ( $terms as $term ) {
                        if ( $term->parent > 0 ) {
                            $prefix = "--";
                        }
                        if ( $vc == true ) {
                            $cats[$prefix . $term->name] = $term->term_id;
                        } else {
                            $cats[$term->term_id] = $prefix . $term->name;
                        }
                    }
                }
            }
        }

        if(!empty($cats)){
            static::$cache[$store_id]   = $cats;
        }

        return $cats;
    }

    public static function get_cat_taxonomy_slug( $term = 'category', $cats = false, $vc = false ) {
        if ( ! $cats ) {
            $cats = array();
        }

        $store_id   = __METHOD__;
        $store_id  .= '::'.$term;
        $store_id  .= '::'.serialize($cats);
        $store_id  .= '::'.$vc;
        $store_id   = md5($store_id);

        if(isset(static::$cache[$store_id])){
            return static::$cache[$store_id];
        }

        if ( is_admin() ) {
            $args  = array(
                'pad_counts'   => 1,
                'hierarchical' => 1,
                'hide_empty'   => false,
                'orderby'      => 'name',
                'menu_order'   => false
            );
            $terms = get_terms( $term, $args );
            if ( is_wp_error( $terms ) ) {
            } else {
                if ( empty( $terms ) ) {
                } else {
                    $prefix = '';
                    foreach ( $terms as $term ) {
                        if ( $term->parent > 0 ) {
                            $prefix = "--";
                        }
                        if ( $vc == true ) {
                            $cats[$prefix . $term->name] = $term->slug;
                        } else {
                            $cats[$term->slug] = $prefix . $term->name;
                        }
                    }
                }
            }
        }

        if(!empty($cats)){
            static::$cache[$store_id]   = $cats;
        }

        return $cats;
    }

    public static function get_post_type() {
        $post_type = array(
            'post'      => esc_html__('Post', 'uipro'),
            'portfolio'      => esc_html__('Portfolio', 'uipro'),
        );

        $post_type  = apply_filters( 'templaza-elements/settings-post-type', $post_type );
        $post_type  = apply_filters( 'uipro/settings-post-type', $post_type );

        return $post_type;
    }

    public static function get_elements() {
        $TB       = UIPro::instance();
        $elements = $TB->get_elements();

        $store_id   = __METHOD__;
        $store_id  .= '::'.serialize($elements);
        $store_id   = md5($store_id);

        if(isset(static::$cache[$store_id])){
            return static::$cache[$store_id];
        }

        // allow unset elements
        $unset = apply_filters( 'uipro/elements-unset', array() );

        foreach ( $elements as $plugin => $_elements ) {
            foreach ( $unset as $item ) {
                $index = array_search( $item, $_elements );

                if ( $index != false ) {
                    unset( $elements[$plugin][$index] );
                }
            }
        }

        if(!empty($elements)){
            static::$cache[$store_id]   = $elements;
        }

        return $elements;
    }

    public static function get_group( $name ) {

        $TB       = UIPro::instance();
        $elements = $TB->get_elements();

        $store_id   = __METHOD__;
        $store_id  .= '::'.serialize($elements);
        $store_id  .= '::'.$name;
        $store_id   = md5($store_id);

        if(isset(static::$cache[$store_id])){
            return static::$cache[$store_id];
        }

        foreach ( $elements as $group => $_elements ) {
            if ( in_array( $name, $_elements ) ) {
                static::$cache[$store_id]   = $group;
                return $group;
            }
        }

        $new_name   = apply_filters( 'uipro/default-group', 'general', $name );

        static::$cache[$store_id]   = $new_name;

        return $new_name;
    }
    
    public static function get_list_image_size($vc = false) {
        global $_wp_additional_image_sizes;

        $sizes                        = array();
        $get_intermediate_image_sizes = get_intermediate_image_sizes();

        // Create the full array with sizes and crop info
        foreach ( $get_intermediate_image_sizes as $_size ) {

            if ( in_array( $_size, array( 'thumbnail', 'medium', 'large' ) ) ) {

                $sizes[$_size]['width']  = get_option( $_size . '_size_w' );
                $sizes[$_size]['height'] = get_option( $_size . '_size_h' );
                $sizes[$_size]['crop']   = (bool) get_option( $_size . '_crop' );

            } elseif ( isset( $_wp_additional_image_sizes[$_size] ) ) {

                $sizes[$_size] = array(
                    'width'  => $_wp_additional_image_sizes[$_size]['width'],
                    'height' => $_wp_additional_image_sizes[$_size]['height'],
                    'crop'   => $_wp_additional_image_sizes[$_size]['crop']
                );

            }

        }

        $image_size                                        = array();
        if($vc) {
            $image_size[esc_html__("No Image", 'uipro')] = 'none';
            $image_size[esc_html__("Custom Image", 'uipro')] = 'custom_image';
        }else{
            $image_size['none']         = esc_html__("No Image", 'uipro');
            $image_size['custom_image'] = esc_html__("Custom Image", 'uipro');
        }
        if ( ! empty( $sizes ) ) {
            foreach ( $sizes as $key => $value ) {
                if ( $value['width'] && $value['height'] ) {
                    if($vc) {
                        $image_size[$value['width'] . 'x' . $value['height']] = $key;
                    }else{
                        $image_size[$key]   = $value['width'] . 'x' . $value['height'];
                    }
                } else {
                    $image_size[$key] = $key;
                }

            }
        }

        return $image_size;
    }

    public static function get_feature_image( $attachment_id, $size_type = null, $width = null, $height = null,
                                              $alt = null, $title = null, $no_lazyload = null ) {

        if ( ! $size_type ) {
            $size_type = 'full';
        }
        $style = '';
        if ( $width && $height ) {
            $src   = wp_get_attachment_image_src( $attachment_id, array( $width, $height ) );
            $style = ' width="' . $width . '" height="' . $height . '"';
        } else {
            $src = wp_get_attachment_image_src( $attachment_id, $size_type );
            if ( ! empty( $src[1] ) && ! empty( $src[2] ) ) {
                $style = ' width="' . $src[1] . '" height="' . $src[2] . '"';
            }
        }

        if ( ! $src ) {
            $query_args    = array(
                'post_type'   => 'attachment',
                'post_status' => 'inherit',
                'meta_query'  => array(
                    array(
                        'key'     => '_wp_attached_file',
                        'compare' => 'LIKE',
                        'value'   => 'demo_image.jpg'
                    )
                )
            );
            $attachment_id = get_posts( $query_args );
            if ( ! empty( $attachment_id ) && $attachment_id[0] ) {
                $attachment_id = $attachment_id[0]->ID;
                $src           = wp_get_attachment_image_src( $attachment_id, 'full' );
            }
        }


        if ( ! $alt ) {
            $alt = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) ? get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) : get_the_title( $attachment_id );
        }
        if ( $no_lazyload == 1 ) {
            $style .= ' data-skip-lazy';
        }
        if ( ! $title ) {
            $title = get_the_title( $attachment_id );
        }

        if ( empty( $src ) ) {
            return '<img src="' . esc_url( get_template_directory_uri() . '/images/demo_images/demo_image.jpg' ) . '" alt="' . esc_attr( $alt ) . '" title="' . esc_attr( $title ) . '" ' . $style . '>';
        }

        return '<img src="' . esc_url( $src[0] ) . '" alt="' . esc_attr( $alt ) . '" title="' . esc_attr( $title ) . '" ' . $style . '>';

    }

    public static function excerpt( $limit ) {
        $excerpt = explode( ' ', get_the_excerpt(), $limit );
        if ( count( $excerpt ) >= $limit ) {
            array_pop( $excerpt );
            $excerpt = implode( " ", $excerpt ) . '...';
        } else {
            $excerpt = implode( " ", $excerpt );
        }
        $excerpt = preg_replace( '`\[[^\]]*\]`', '', $excerpt );

        return '<p>' . wp_strip_all_tags( $excerpt ) . '</p>';
    }
}