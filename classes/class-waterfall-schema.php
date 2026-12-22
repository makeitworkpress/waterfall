<?php
/**
 * Adds the structured data of the theme to the JSON-LD graph of WP Components, both for the classic and the block theme.
 *
 * The components describe what they display, such as the title, date and author of a post, the breadcrumbs, the logo and lists of posts.
 * The theme adds the website, the organization or person that it represents, the webpage and the main post, and links these nodes:
 *
 * - WebSite (#website), with a search action and its publisher.
 * - Organization or Person (#organization), as set under Theme Settings, General, Structured Data for Website Representation.
 * - WebPage (#webpage), a CollectionPage for archives or a SearchResultsPage for search results, with its breadcrumbs and list of posts.
 * - The main post (#article) for post types with the blog schema, such as posts, as BlogPosting. Other post types, such as pages,
 *   are described by the webpage itself.
 *
 * Structured data is left out for the post types selected under Disable Structured Data. The waterfall_singular_schema and
 * waterfall_main_schema filters are still applied, and the type in their value is used for the post and the webpage.
 */
use MakeitWorkPress\WP_Components\Schema;

defined('ABSPATH') or die('Go eat veggies!');

class Waterfall_Schema
{
    /**
     * The types that describe a webpage
     */
    const PAGE_TYPES = ['WebPage', 'AboutPage', 'CheckoutPage', 'CollectionPage', 'ContactPage', 'FAQPage', 'ItemPage', 'ProfilePage', 'QAPage', 'SearchResultsPage'];

    /**
     * Sets up the structured data
     */
    public function __construct()
    {
        add_filter('components_schema_post', [$this, 'post_node'], 10, 2);
        add_filter('components_schema_publisher_type', [$this, 'publisher_type']);
        add_filter('components_schema_graph', [$this, 'graph']);

        // Added before WP Components prints the graph, at priority 20
        add_action('wp_footer', [$this, 'add_nodes'], 5);
    }

    /**
     * Returns the type of the organization or person that the website represents
     *
     * @return string Organization, Person or an empty string if the website does not represent one
     */
    private function get_representation(): string
    {
        $represents = wf_get_data('options', 'represent_scheme');

        return in_array($represents, ['organization', 'person'], true) ? ucfirst($represents) : '';
    }

    /**
     * Whether structured data is disabled for a post type, under Theme Settings, General
     *
     * @param string $type The post type
     *
     * @return bool
     */
    private function is_disabled(string $type): bool
    {
        $disabled = wf_get_data('options', 'scheme_post_types_disable');

        return $type && in_array($type, (array) $disabled, true);
    }

    /**
     * Returns the type of the main post, from the waterfall_singular_schema filter.
     * The filter receives and returns the former microdata attributes, from which the itemtype is used.
     *
     * @param WP_Post $post The post
     *
     * @return string The type, such as BlogPosting or CreativeWork
     */
    private function get_post_type(WP_Post $post): string
    {
        $blog   = in_array($post->post_type, wf_get_blog_schema_post_types(), true);
        $type   = $blog ? 'BlogPosting' : 'CreativeWork';
        $schema = apply_filters('waterfall_singular_schema', $blog ? 'itemprop="blogPost" itemscope="itemscope" itemtype="http://schema.org/BlogPosting"' : 'itemscope="itemscope" itemtype="http://schema.org/CreativeWork"');

        if (is_string($schema) && preg_match('#itemtype=["\']https?://(?:www\.)?schema\.org/([A-Za-z]+)["\']#', $schema, $matches)) {
            $type = $matches[1];
        }

        return $type;
    }

    /**
     * Whether the post is the main post of the current singular page
     *
     * @param WP_Post $post The post
     *
     * @return bool
     */
    private function is_main_post(WP_Post $post): bool
    {
        return is_singular() && get_queried_object_id() === $post->ID;
    }

    /**
     * Returns the type of the current webpage
     *
     * @return string The type
     */
    private function get_page_type(): string
    {
        $type = 'WebPage';

        if (is_search()) {
            $type = 'SearchResultsPage';
        } elseif (is_archive() || is_home()) {
            $type = 'CollectionPage';
        }

        // The (former microdata) type of the main element, which can be changed with the waterfall_main_schema filter. Only types of webpages are used.
        $main = wf_get_main_schema();

        if (is_string($main) && preg_match('#schema\.org/([A-Za-z]+)$#', $main, $matches) && in_array($matches[1], self::PAGE_TYPES, true)) {
            $type = $matches[1];
        }

        return $type;
    }

    /**
     * Determines the node that describes a post. The main post of a page is the article for post types with the blog schema,
     * otherwise it is described by the webpage. Other posts, such as the title of a post shown elsewhere, keep the default node.
     *
     * @param array|false   $node   The @id, @type and url of the node
     * @param WP_Post       $post   The post
     *
     * @return array|false The node, or false to leave the post out
     */
    public function post_node($node, $post)
    {
        if (!is_array($node) || !$post instanceof WP_Post) {
            return $node;
        }

        if ($this->is_disabled($post->post_type)) {
            return false;
        }

        if (!$this->is_main_post($post)) {
            return $node;
        }

        $url  = Schema::current_url();
        $type = $this->get_post_type($post);

        if ($type === 'CreativeWork' && !in_array($post->post_type, wf_get_blog_schema_post_types(), true)) {
            return ['@id' => $url . '#webpage', '@type' => $this->get_page_type(), 'url' => $url];
        }

        return ['@id' => $url . '#article', '@type' => $type, 'url' => $url, 'mainEntityOfPage' => Schema::reference($url . '#webpage')];
    }

    /**
     * The organization described by logos is a person if the website represents a person
     *
     * @param string $type The type
     *
     * @return string The type
     */
    public function publisher_type($type)
    {
        return $this->get_representation() === 'Person' ? 'Person' : $type;
    }

    /**
     * Adds the website, the organization, the webpage and the main post
     */
    public function add_nodes()
    {
        if (!class_exists(Schema::class) || !Schema::is_enabled()) {
            return;
        }

        $representation = $this->get_representation();
        $publisher      = $representation ? Schema::reference(Schema::publisher_id()) : null;
        $url            = Schema::current_url();
        $logo           = get_theme_mod('custom_logo') ? wp_get_attachment_image_url(get_theme_mod('custom_logo'), 'full') : '';

        Schema::add([
            '@id'               => home_url('/#website'),
            '@type'             => 'WebSite',
            'name'              => Schema::text(get_bloginfo('name')),
            'description'       => Schema::text(get_bloginfo('description')),
            'url'               => home_url('/'),
            'inLanguage'        => get_bloginfo('language'),
            'publisher'         => $publisher,
            'potentialAction'   => [
                '@type'         => 'SearchAction',
                'target'        => ['@type' => 'EntryPoint', 'urlTemplate' => home_url('/?s={search_term_string}')],
                'query-input'   => 'required name=search_term_string'
            ]
        ]);

        if ($representation) {
            Schema::add([
                '@id'                                           => Schema::publisher_id(),
                '@type'                                         => $representation,
                'name'                                          => Schema::text(get_bloginfo('name')),
                'url'                                           => home_url('/'),
                $representation === 'Person' ? 'image' : 'logo' => $logo
            ]);
        }

        // Pages of post types without structured data are not described
        $post = is_singular() ? get_queried_object() : null;

        if ($post instanceof WP_Post && $this->is_disabled($post->post_type)) {
            return;
        }

        $page = [
            '@id'           => $url . '#webpage',
            '@type'         => $this->get_page_type(),
            'url'           => $url,
            'name'          => Schema::text(wp_get_document_title()),
            'isPartOf'      => Schema::reference(home_url('/#website')),
            'inLanguage'    => get_bloginfo('language')
        ];

        if ($post instanceof WP_Post) {
            $page['datePublished']  = get_the_date('c', $post);
            $page['dateModified']   = get_the_modified_date('c', $post);

            if (has_post_thumbnail($post)) {
                $page['primaryImageOfPage'] = ['@type' => 'ImageObject', 'url' => get_the_post_thumbnail_url($post, 'full')];
            }
        }

        Schema::add($page);

        if (!$post instanceof WP_Post) {
            return;
        }

        // The main post, such as a BlogPosting. Pages are described by the webpage, which is the node of the post (see post_node).
        $image = has_post_thumbnail($post) ? get_the_post_thumbnail_url($post, 'full') : $logo;

        Schema::post($post, [
            'headline'      => Schema::text(get_the_title($post)),
            'datePublished' => get_the_date('c', $post),
            'dateModified'  => get_the_modified_date('c', $post),
            'author'        => [
                '@type'     => 'Person',
                'name'      => Schema::text(get_the_author_meta('display_name', $post->post_author)),
                'url'       => get_author_posts_url($post->post_author)
            ],
            'image'         => $image,
            'publisher'     => $publisher
        ]);
    }

    /**
     * Links the nodes of the graph: the webpage to its breadcrumbs and the list of posts it displays.
     * Without a representation, the organization described by a logo is removed.
     *
     * @param array $graph The nodes
     *
     * @return array The nodes
     */
    public function graph($graph)
    {
        if (!is_array($graph)) {
            return $graph;
        }

        $url = Schema::current_url();
        $ids = array_column($graph, '@id');
        $representation = $this->get_representation();

        foreach ($graph as $key => $node) {
            if (!is_array($node) || !isset($node['@id'])) {
                continue;
            }

            if (!$representation && $node['@id'] === Schema::publisher_id()) {
                unset($graph[$key]);
                continue;
            }

            if ($node['@id'] !== $url . '#webpage') {
                continue;
            }

            if (in_array($url . '#breadcrumb', $ids, true)) {
                $graph[$key]['breadcrumb'] = Schema::reference($url . '#breadcrumb');
            }

            // The first list of posts on archives and search results is the main content of the page
            if (in_array($node['@type'], ['CollectionPage', 'SearchResultsPage'], true) && !isset($node['mainEntity'])) {
                foreach ($graph as $list) {
                    if (isset($list['@type'], $list['@id']) && $list['@type'] === 'ItemList' && strpos($list['@id'], $url . '#') === 0) {
                        $graph[$key]['mainEntity'] = Schema::reference($list['@id']);
                        break;
                    }
                }
            }
        }

        return array_values($graph);
    }
}
