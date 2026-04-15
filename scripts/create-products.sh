#!/bin/bash

# Create 3 sample products for testing

wp-env run cli wp wc product create \
  --name="Test Product 1" \
  --regular_price="25.00" \
  --status="publish" \
  --porcelain \
  --user=1

wp-env run cli wp wc product create \
  --name="Test Product 2" \
  --regular_price="49.99" \
  --status="publish" \
  --porcelain \
  --user=1

wp-env run cli wp wc product create \
  --name="Test Product 3" \
  --regular_price="99.00" \
  --status="publish" \
  --porcelain \
  --user=1