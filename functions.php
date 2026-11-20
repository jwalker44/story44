<?php
function horror_theme_fonts() {
    wp_enqueue_style(
        'im-fell-english',
        'https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Lexend:wght@100..900&display=swap',
        [],
        null
    );
}
add_action('wp_enqueue_scripts', 'horror_theme_fonts');
add_action('enqueue_block_editor_assets', 'horror_theme_fonts');

function horror_theme_styles() {
    wp_enqueue_style(
        'horror-theme-style',
        get_stylesheet_uri(),
        [],
        filemtime(get_stylesheet_directory() . '/style.css')
    );
}
add_action('wp_enqueue_scripts', 'horror_theme_styles');

function horror_theme_scripts() {
    wp_enqueue_script(
        'horror-theme-script',
        get_template_directory_uri() . '/blocks.js',
        array('wp-dom-ready', 'wp-element'),
        filemtime(get_template_directory_uri() . '/blocks.js').
        true
    );
}
add_action('admin_enqueue_scripts', 'horror_theme_scripts');


// Enable tags for WordPress Pages
function add_tags_to_pages() {
    register_taxonomy_for_object_type( 'post_tag', 'page' );
}
add_action( 'init', 'add_tags_to_pages' );












/**
 * Add an image field to WordPress Tags
 */

/* ---------------------------------------------------------
 * 1. Add image field to "Add New Tag"
 * --------------------------------------------------------- */

function story_tag_add_image_field() {
    ?>
    <div class="form-field">
        <label for="story_tag_image">Story Image</label>

        <input type="hidden" name="story_tag_image" id="story_tag_image" value="">

        <div id="story_tag_image_preview" style="margin-bottom:10px;"></div>

        <button type="button" class="button story-tag-image-upload">
            Add Image
        </button>

        <button type="button"
                class="button story-tag-image-remove"
                style="display:none;">
            Remove Image
        </button>

        <p class="description">
            Select the cover image for this story.
        </p>
    </div>
    <?php
}
add_action( 'post_tag_add_form_fields', 'story_tag_add_image_field' );


/* ---------------------------------------------------------
 * 2. Add image field to "Edit Tag"
 * --------------------------------------------------------- */

function story_tag_edit_image_field( $term ) {

    $image_id = get_term_meta(
        $term->term_id,
        'story_tag_image',
        true
    );
    ?>

    <tr class="form-field">
        <th scope="row">
            <label for="story_tag_image">Story Image</label>
        </th>

        <td>

            <input type="hidden"
                   name="story_tag_image"
                   id="story_tag_image"
                   value="<?php echo esc_attr( $image_id ); ?>">

            <div id="story_tag_image_preview" style="margin-bottom:10px;">

                <?php
                if ( $image_id ) {

                    echo wp_get_attachment_image(
                        $image_id,
                        'medium',
                        false,
                        array(
                            'style' => 'max-width:300px;height:auto;display:block;'
                        )
                    );
                }
                ?>

            </div>

            <button type="button"
                    class="button story-tag-image-upload">

                <?php echo $image_id ? 'Change Image' : 'Add Image'; ?>

            </button>

            <button type="button"
                    class="button story-tag-image-remove"
                    <?php echo $image_id ? '' : 'style="display:none;"'; ?>>

                Remove Image

            </button>

            <p class="description">
                Select the cover image for this story.
            </p>

        </td>
    </tr>

    <?php
}
add_action( 'post_tag_edit_form_fields', 'story_tag_edit_image_field' );


/* ---------------------------------------------------------
 * 3. Save image
 * --------------------------------------------------------- */

function story_tag_save_image( $term_id ) {

    if ( isset( $_POST['story_tag_image'] ) ) {

        $image_id = absint(
            $_POST['story_tag_image']
        );

        if ( $image_id ) {

            update_term_meta(
                $term_id,
                'story_tag_image',
                $image_id
            );

        } else {

            delete_term_meta(
                $term_id,
                'story_tag_image'
            );
        }
    }
}

add_action( 'created_post_tag', 'story_tag_save_image' );
add_action( 'edited_post_tag', 'story_tag_save_image' );


/* ---------------------------------------------------------
 * 4. Load Media Library + JavaScript
 * --------------------------------------------------------- */

function story_tag_image_admin_scripts( $hook ) {

    /*
     * Only load on the Tags screens.
     */

    if (
        $hook !== 'edit-tags.php' &&
        $hook !== 'term.php'
    ) {
        return;
    }

    wp_enqueue_media();

    wp_enqueue_script(
        'story-tag-image',
        false,
        array( 'jquery' ),
        false,
        true
    );
}

add_action(
    'admin_enqueue_scripts',
    'story_tag_image_admin_scripts'
);


/* ---------------------------------------------------------
 * 5. Add JavaScript
 * --------------------------------------------------------- */

function story_tag_image_inline_script() {

    $screen = get_current_screen();

    if ( ! $screen ) {
        return;
    }

    if (
        $screen->base !== 'edit-tags' &&
        $screen->base !== 'term'
    ) {
        return;
    }

    ?>

    <script>
    jQuery(document).ready(function($) {

        var mediaUploader;

        /*
         * ADD / CHANGE IMAGE
         */
        $(document).on(
            'click',
            '.story-tag-image-upload',
            function(e) {

                e.preventDefault();

                if (mediaUploader) {
                    mediaUploader.open();
                    return;
                }

                mediaUploader = wp.media({

                    title: 'Select Story Image',

                    button: {
                        text: 'Use This Image'
                    },

                    multiple: false
                });

                mediaUploader.on(
                    'select',
                    function() {

                        var attachment =
                            mediaUploader
                                .state()
                                .get('selection')
                                .first()
                                .toJSON();

                        /*
                         * Store attachment ID
                         */
                        $('#story_tag_image').val(
                            attachment.id
                        );

                        /*
                         * Display preview
                         */
                        var image_url =
                            attachment.url;

                        if (
                            attachment.sizes &&
                            attachment.sizes.medium
                        ) {
                            image_url =
                                attachment.sizes.medium.url;
                        }

                        $('#story_tag_image_preview').html(
                            '<img src="' +
                            image_url +
                            '" style="' +
                            'max-width:300px;' +
                            'height:auto;' +
                            'display:block;' +
                            '">'
                        );

                        /*
                         * Change button text
                         */
                        $('.story-tag-image-upload')
                            .text('Change Image');

                        /*
                         * Show remove button
                         */
                        $('.story-tag-image-remove')
                            .show();
                    }
                );

                mediaUploader.open();
            }
        );


        /*
         * REMOVE IMAGE
         */
        $(document).on(
            'click',
            '.story-tag-image-remove',
            function(e) {

                e.preventDefault();

                $('#story_tag_image').val('');

                $('#story_tag_image_preview')
                    .html('');

                $('.story-tag-image-upload')
                    .text('Add Image');

                $(this).hide();
            }
        );

    });
    </script>

    <?php
}

add_action(
    'admin_footer',
    'story_tag_image_inline_script'
);














/**
 * ============================================================
 * STORY PAGE URLS
 *
 * Tagged Pages:
 *
 * /story-slug/chapter-1/
 *
 * Untagged Pages:
 *
 * /about/
 * /contact/
 *
 * The first tag assigned to a Page is used as the story slug.
 * ============================================================
 */


/**
 * ------------------------------------------------------------
 * 1. Change the Page permalink
 * ------------------------------------------------------------
 */

function story_page_permalink( $url, $post ) {

    // Only affect Pages
    if ( $post->post_type !== 'page' ) {
        return $url;
    }

    // Get tags assigned to this Page
    $tags = wp_get_post_terms(
        $post->ID,
        'post_tag'
    );

    // If there are no tags, use normal Page URL
    if (
        is_wp_error( $tags ) ||
        empty( $tags )
    ) {
        return $url;
    }

    // Use the first tag as the story slug
    $story_slug = $tags[0]->slug;

    // Page slug
    $page_slug = $post->post_name;

    // Build new URL
    return home_url(
        '/' . $story_slug . '/' . $page_slug . '/'
    );
}

add_filter(
    'page_link',
    'story_page_permalink',
    10,
    2
);


/**
 * ------------------------------------------------------------
 * 2. Add rewrite rule
 * ------------------------------------------------------------
 */

function story_page_rewrite_rules( $rules ) {

    $new_rules = array();

    /*
     * Match:
     *
     * /story-slug/page-slug/
     */

    $new_rules['^([^/]+)/([^/]+)/?$'] =
        'index.php?story_page_slug=$matches[2]&story_tag_slug=$matches[1]';

    return $new_rules + $rules;
}

add_filter(
    'page_rewrite_rules',
    'story_page_rewrite_rules'
);


/**
 * ------------------------------------------------------------
 * 3. Register custom query variables
 * ------------------------------------------------------------
 */

function story_page_query_vars( $vars ) {

    $vars[] = 'story_page_slug';
    $vars[] = 'story_tag_slug';

    return $vars;
}

add_filter(
    'query_vars',
    'story_page_query_vars'
);


/**
 * ------------------------------------------------------------
 * 4. Find the Page from the URL
 * ------------------------------------------------------------
 */

function story_page_parse_request( $wp ) {

    if (
        empty( $wp->query_vars['story_page_slug'] ) ||
        empty( $wp->query_vars['story_tag_slug'] )
    ) {
        return;
    }

    $page_slug = sanitize_title(
        $wp->query_vars['story_page_slug']
    );

    $tag_slug = sanitize_title(
        $wp->query_vars['story_tag_slug']
    );


    /*
     * Find the Page by slug
     */

    $page = get_page_by_path(
        $page_slug,
        OBJECT,
        'page'
    );

    if ( ! $page ) {

        $wp->query_vars['error'] = '404';

        return;
    }


    /*
     * Verify that the tag actually belongs
     * to this Page.
     */

    $tags = wp_get_post_terms(
        $page->ID,
        'post_tag',
        array(
            'fields' => 'slugs'
        )
    );

    if (
        is_wp_error( $tags ) ||
        ! in_array( $tag_slug, $tags, true )
    ) {

        $wp->query_vars['error'] = '404';

        return;
    }


    /*
     * Tell WordPress which Page to display.
     */

    $wp->query_vars = array(
        'page_id' => $page->ID
    );
}

add_action(
    'parse_request',
    'story_page_parse_request'
);


/**
 * ------------------------------------------------------------
 * 5. Redirect old Page URLs
 * ------------------------------------------------------------
 *
 * Example:
 *
 * /chapter-1/
 *
 * becomes:
 *
 * /my-story/chapter-1/
 *
 * ------------------------------------------------------------
 */

function story_page_old_url_redirect() {

    // Don't interfere with admin
    if ( is_admin() ) {
        return;
    }

    // Only deal with 404 requests
    if ( ! is_404() ) {
        return;
    }

    // Get current request path
    $request_uri = trim(
        parse_url(
            $_SERVER['REQUEST_URI'],
            PHP_URL_PATH
        ),
        '/'
    );

    if ( empty( $request_uri ) ) {
        return;
    }

    /*
     * Only handle single-level URLs.
     *
     * Example:
     *
     * /chapter-1/
     *
     * NOT:
     *
     * /story/chapter-1/
     */

    if ( strpos( $request_uri, '/' ) !== false ) {
        return;
    }

    $page_slug = sanitize_title(
        $request_uri
    );

    /*
     * Find Page
     */

    $page = get_page_by_path(
        $page_slug,
        OBJECT,
        'page'
    );

    if ( ! $page ) {
        return;
    }


    /*
     * Get Page tags
     */

    $tags = wp_get_post_terms(
        $page->ID,
        'post_tag'
    );

    if (
        is_wp_error( $tags ) ||
        empty( $tags )
    ) {
        return;
    }


    /*
     * First tag = story
     */

    $story_slug = $tags[0]->slug;


    /*
     * Build new URL
     */

    $new_url = home_url(
        '/' .
        $story_slug .
        '/' .
        $page->post_name .
        '/'
    );


    /*
     * Permanent redirect
     */

    wp_safe_redirect(
        $new_url,
        301
    );

    exit;
}

add_action(
    'template_redirect',
    'story_page_old_url_redirect',
    1
);









/**
 * Restore Appearance → Menus in a block theme
 */

function restore_classic_menus() {

    // Register at least one classic menu location
    register_nav_menus(
        array(
            'primary' => __( 'Primary Menu' ),
        )
    );
}

add_action( 'after_setup_theme', 'restore_classic_menus' );







/**
 * Calculate and save reading time when a Page is saved.
 *
 * Reading speed: 200 words per minute.
 */
function aimee_save_page_reading_time( $post_id ) {

    // Only process Pages.
    if ( get_post_type( $post_id ) !== 'page' ) {
        return;
    }

    // Don't run during autosave.
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    // Don't run on revisions.
    if ( wp_is_post_revision( $post_id ) ) {
        return;
    }

    // Get the page content.
    $content = get_post_field( 'post_content', $post_id );

    // Remove shortcodes and HTML.
    $content = strip_shortcodes( $content );
    $content = wp_strip_all_tags( $content );

    // Count words.
    $word_count = str_word_count( $content );

    // Average reading speed.
    $words_per_minute = 200;

    // Calculate reading time and round up.
    $reading_time = max( 1, ceil( $word_count / $words_per_minute ) );

    // Save as custom field.
    update_post_meta(
        $post_id,
        'reading_time',
        $reading_time
    );
}

add_action( 'save_post_page', 'aimee_save_page_reading_time' );


//$reading_time = get_post_meta( get_the_ID(), 'reading_time', true );
//echo esc_html( $reading_time ) . ' min read';