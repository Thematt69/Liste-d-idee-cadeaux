set -eu
php -r 'exit(PHP_VERSION === "8.2.35" ? 0 : 1);'
find pages scripts widgets src templates tools/local -name '*.php' -print0 | xargs -0 -n1 php -l >/dev/null
php -l index.php
php /opt/phpstan.phar analyse -c tools/local/phpstan.neon --no-progress --memory-limit=512M
for suite in security reset web; do
    python3 -B "tools/tests/${suite}_regressions.py"
done
php tools/local/identity-security.php
php tools/local/transactions.php
php tools/local/list-repository.php
php tools/local/notification-repository.php
php tools/local/notification-mailer.php
php tools/local/validation.php
php tools/local/service-validation.php
python3 -B tools/local/browser.py
python3 -B tools/local/identity-http.py

php tools/local/lot2.php

php tools/local/privacy.php
php tools/local/retention.php
