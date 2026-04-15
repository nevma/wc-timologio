#!/bin/bash

wp-env run cli wp theme install storefront --activate --allow-root
wp-env run cli wp rewrite structure '/%postname%/' --hard
wp-env run cli wp option update woocommerce_cod_enabled yes --allow-root