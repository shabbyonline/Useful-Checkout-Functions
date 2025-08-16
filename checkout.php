//  Set the Province (State) field on checkout page to default to whatever is set in WooCommerce -> settings -> store address
add_filter( 'default_checkout_billing_state', function( $state ) {
    // Get the store's base location (e.g., "CA:BC")
    $base_location = wc_get_base_location();

    if ( isset( $base_location['state'] ) && ! empty( $base_location['state'] ) ) {
        $state = $base_location['state'];
    }

    return $state;
});
add_filter( 'default_checkout_shipping_state', function( $state ) {
    // Same logic for shipping state
    $base_location = wc_get_base_location();

    if ( isset( $base_location['state'] ) && ! empty( $base_location['state'] ) ) {
        $state = $base_location['state'];
    }

    return $state;
});

// Lock the Province / State field on the WooCommerce checkout page so customers can’t change it, but still submit it.
add_action( 'wp_footer', function() {
    if ( is_checkout() ) : ?>
        <style>
            #shipping_state {
                pointer-events: none; /* Can't click */
                background-color: #f5f5f5; /* Gray background */
            }
            .select2-selection {
                pointer-events: none !important; /* Disable select2 clicks */
                background-color: #f5f5f5 !important;
            }
        </style>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var provinceSelect = jQuery('#shipping_state');
            if (provinceSelect.length) {
                // Force a value if needed
                if (!provinceSelect.val()) {
                    provinceSelect.val('BC').trigger('change'); // Example: BC
                }
            }
        });
        </script>
    <?php endif;
});

// Validate phone number length at checkout
add_action( 'woocommerce_after_checkout_validation', function( $data, $errors ) {
    if ( isset( $data['shipping_phone'] ) ) {
        // Remove anything that's not a digit
        $phone_digits = preg_replace( '/\D/', '', $data['shipping_phone'] );

        if ( strlen( $phone_digits ) < 10 ) {
            $errors->add( 'validation', __( 'Please enter a valid phone number with at least 10 digits.', 'woocommerce' ) );
        }
    }
}, 10, 2 );


// Change shipping method name on cart and checkout from pickup to Local pickup for clarity
add_filter( 'woocommerce_cart_shipping_method_full_label', function( $label, $method ) {
    // $method->id will be like "local_pickup:11"
    if ( $method->id === 'cantec_local_pickup:1' ) {
        $label = 'Local pickup';
    }
    return $label;
}, 10, 2 );

// Change WooCommerce "No shipping methods available" message
add_filter( 'woocommerce_no_shipping_available_html', function( $message ) {
    return 'Sorry we do not currently offer any local delivery services to your region. Please contact customer support for more information. We apologize for any inconveniences this may have caused.';
}, 10 );

// Also update the message for the cart page
add_filter( 'woocommerce_cart_no_shipping_available_html', function( $message ) {
    return 'Sorry we do not currently offer any local delivery services to your region. Please contact customer support for more information. We apologize for any inconveniences this may have caused.';
}, 10 );

// Make Shipping address fields optional if pickup is chosen
add_filter( 'woocommerce_checkout_fields', function( $fields ) {
    // Check if on checkout and shipping method is set in session
    if ( is_checkout() && WC()->session ) {
        $chosen_methods = WC()->session->get( 'chosen_shipping_methods' );
        if ( ! empty( $chosen_methods[0] ) && in_array( $chosen_methods[0], [ 'cantec_local_pickup:1', 'curbside_pickup:9' ] ) ) {
            foreach ( $fields['shipping'] as &$field ) {
                $field['required'] = false;
            }
        }
    }
    return $fields;
});
