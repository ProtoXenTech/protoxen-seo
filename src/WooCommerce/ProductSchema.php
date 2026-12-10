<?php

namespace ProtoXen\SEO\WooCommerce;

use ProtoXen\SEO\Core\Meta;
use ProtoXen\SEO\Core\Options;

defined('ABSPATH') || exit;

/**
 * Emits rich WooCommerce Product JSON-LD inside the ProtoXen SEO @graph.
 */
final class ProductSchema
{
    public function register(): void
    {
        add_filter('protoxen_seo/schema/graph', [$this, 'add_product_node'], 15);
        // Prevent duplicate Product JSON-LD from WooCommerce core when ProtoXen SEO handles it.
        add_filter('woocommerce_structured_data_product', '__return_empty_array', 99);
    }

    /**
     * @param array<string, array<string, mixed>> $graph
     * @return array<string, array<string, mixed>>
     */
    public function add_product_node(array $graph): array
    {
        if (!function_exists('is_product') || !is_product() || !function_exists('wc_get_product')) {
            return $graph;
        }

        $product = wc_get_product(get_queried_object_id());
        if (!$product instanceof \WC_Product) {
            return $graph;
        }

        $permalink = get_permalink($product->get_id());
        $currency  = get_woocommerce_currency();
        $site_url  = home_url('/');

        $brand = (string) Meta::get_post($product->get_id(), 'wc_brand', '');
        if ($brand === '') {
            $brand = (string) Options::get('woocommerce', 'default_brand', '');
        }
        $gtin = (string) Meta::get_post($product->get_id(), 'wc_gtin', '');
        $sku  = $product->get_sku() ?: ('PX-' . $product->get_id());

        $desc = wp_strip_all_tags($product->get_short_description() ?: $product->get_description());
        $desc = wp_trim_words(preg_replace('/\s+/', ' ', trim($desc)) ?? '', 45, '...');

        $entity = [
            '@type'       => 'Product',
            '@id'         => $permalink . '#product',
            'name'        => $product->get_name(),
            'url'         => $permalink,
            'sku'         => $sku,
            'description' => $desc,
        ];

        if ($gtin !== '') {
            $entity['gtin'] = $gtin;
        }

        if ($brand !== '') {
            $entity['brand'] = [
                '@type' => 'Brand',
                'name'  => $brand,
            ];
        }

        $images = $this->collect_images($product);
        if (!empty($images)) {
            $entity['image'] = $images;
        }

        $entity['offers'] = $this->build_offer($product, $permalink, $currency, $site_url);

        if ($product->get_review_count() > 0 && (float) $product->get_average_rating() > 0) {
            $entity['aggregateRating'] = [
                '@type'       => 'AggregateRating',
                'ratingValue' => (string) $product->get_average_rating(),
                'reviewCount' => (int) $product->get_review_count(),
            ];
        }

        $entity = (array) apply_filters('protoxen_seo/schema/product_entity', $entity, $product);
        $graph['product'] = $entity;

        return $graph;
    }

    /**
     * @return string[]
     */
    private function collect_images(\WC_Product $product): array
    {
        $urls = [];
        $main_id = (int) $product->get_image_id();
        if ($main_id > 0) {
            $url = wp_get_attachment_image_url($main_id, 'full');
            if ($url) {
                $urls[] = $url;
            }
        }
        foreach ($product->get_gallery_image_ids() as $gid) {
            $url = wp_get_attachment_image_url((int) $gid, 'full');
            if ($url && !in_array($url, $urls, true)) {
                $urls[] = $url;
            }
        }
        return $urls;
    }

    /**
     * @return array<string, mixed>
     */
    private function build_offer(\WC_Product $product, string $permalink, string $currency, string $site_url): array
    {
        $created    = $product->get_date_created();
        $valid_from = $created ? $created->date('c') : gmdate('c');

        $offer = [
            '@type'         => 'Offer',
            'url'           => $permalink,
            'priceCurrency' => $currency,
            'availability'  => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'itemCondition' => 'https://schema.org/NewCondition',
            'validFrom'     => $valid_from,
            'priceValidUntil'=> gmdate('Y-12-31', strtotime('+1 year')),
            'seller'        => [
                '@type' => 'Organization',
                '@id'   => $site_url . '#organization',
                'name'  => (string) Options::get('general', 'org_name', get_bloginfo('name')),
            ],
        ];

        if ($product->is_type('variable') && $product instanceof \WC_Product_Variable) {
            $min = $product->get_variation_price('min', true);
            $max = $product->get_variation_price('max', true);
            if ($min !== '' && $max !== '' && $min !== $max) {
                $offer['@type']     = 'AggregateOffer';
                $offer['lowPrice']  = (string) $min;
                $offer['highPrice'] = (string) $max;
                $offer['offerCount']= count($product->get_children());
            } else {
                $offer['price'] = (string) ($min !== '' ? $min : $product->get_price());
            }
        } else {
            $offer['price'] = (string) $product->get_price();
        }

        $return_days = (int) Options::get('woocommerce', 'return_policy_days', 0);
        if ($return_days > 0) {
            $policy = [
                '@type'                => 'MerchantReturnPolicy',
                'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
                'merchantReturnDays'   => $return_days,
                'returnMethod'         => 'https://schema.org/ReturnByMail',
            ];
            $country = (string) Options::get('woocommerce', 'return_country', '');
            if ($country !== '') {
                $policy['applicableCountry'] = $country;
            }
            $return_url = (string) Options::get('woocommerce', 'return_policy_url', '');
            if ($return_url !== '') {
                $policy['merchantReturnLink'] = $return_url;
            }
            $offer['hasMerchantReturnPolicy'] = apply_filters('protoxen_seo/schema/return_policy', $policy);
        }

        if (Options::get('woocommerce', 'include_shipping', false)) {
            $shipping = $this->build_shipping_details($currency);
            if (!empty($shipping)) {
                $offer['shippingDetails'] = apply_filters('protoxen_seo/schema/shipping_details', $shipping);
            }
        }

        return $offer;
    }

    /**
     * Derive OfferShippingDetails from active WooCommerce flat-rate shipping zones.
     *
     * @return array<int, array<string, mixed>>
     */
    private function build_shipping_details(string $currency): array
    {
        if (!class_exists('WC_Shipping_Zones')) {
            return [];
        }

        $delivery_time = [
            '@type'        => 'ShippingDeliveryTime',
            'handlingTime' => [
                '@type'    => 'QuantitativeValue',
                'minValue' => (int) Options::get('woocommerce', 'handling_min_days', 0),
                'maxValue' => (int) Options::get('woocommerce', 'handling_max_days', 1),
                'unitCode' => 'DAY',
            ],
            'transitTime'  => [
                '@type'    => 'QuantitativeValue',
                'minValue' => (int) Options::get('woocommerce', 'transit_min_days', 1),
                'maxValue' => (int) Options::get('woocommerce', 'transit_max_days', 5),
                'unitCode' => 'DAY',
            ],
        ];

        $details = [];
        foreach (\WC_Shipping_Zones::get_zones() as $zone) {
            if (empty($zone['shipping_methods'])) {
                continue;
            }
            $country = '';
            if (!empty($zone['zone_locations'])) {
                foreach ($zone['zone_locations'] as $loc) {
                    if ($loc->type === 'country') {
                        $country = $loc->code;
                        break;
                    }
                    if ($loc->type === 'state' && str_contains($loc->code, ':')) {
                        $country = explode(':', $loc->code)[0];
                        break;
                    }
                }
            }

            foreach ($zone['shipping_methods'] as $method) {
                if ($method->id !== 'flat_rate' || $method->enabled !== 'yes') {
                    continue;
                }
                $cost = isset($method->instance_settings['cost']) ? (float) $method->instance_settings['cost'] : 0.0;
                $entry = [
                    '@type'        => 'OfferShippingDetails',
                    'shippingRate' => [
                        '@type'    => 'MonetaryAmount',
                        'value'    => $cost,
                        'currency' => $currency,
                    ],
                    'deliveryTime' => $delivery_time,
                ];
                if ($country !== '') {
                    $entry['shippingDestination'] = [
                        '@type'          => 'DefinedRegion',
                        'addressCountry' => $country,
                    ];
                }
                $details[] = $entry;
                break; // One representative flat rate per zone.
            }
        }

        return $details;
    }
}
