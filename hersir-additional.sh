#!/bin/bash
# Install the fixture module Yireo_CustomerValidatorPoolTestFixture, needed by the Playwright tests (never in production)
set -e
MODULE_DIR=$(cd "$(dirname "$(readlink -f "$0")")" && pwd)

composer config repositories.yireo-customer-validator-pool-test-fixture path "$MODULE_DIR/Test/Fixture/CustomerValidatorPoolTestFixture"
composer show yireo/customer-validator-pool-test-fixture >/dev/null 2>&1 \
  || composer require -n -- yireo/customer-validator-pool-test-fixture:@dev
bin/magento module:enable Yireo_CustomerValidatorPoolTestFixture
