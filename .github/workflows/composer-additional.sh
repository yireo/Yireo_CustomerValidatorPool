# The Playwright tests need the fixture module Yireo_CustomerValidatorPoolTestFixture, which sets the minimum length of the first name to 4
case "${GITHUB_JOB:-$CI_JOB_NAME}" in playwright*)
  composer config repositories.local-source path /tmp/magento/package-source
  composer config repositories.local-source-fixture path /tmp/magento/package-source/Test/Fixture/CustomerValidatorPoolTestFixture
  composer require -n -- yireo/customer-validator-pool:@dev yireo/customer-validator-pool-test-fixture:@dev
  ;;
esac
