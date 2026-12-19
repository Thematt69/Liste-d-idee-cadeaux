set -eu
php /opt/source/tools/local/prepare.php
if ! openssl x509 -checkend 86400 -noout -in /run/lic/tls.crt >/dev/null 2>&1; then
    umask 077
    openssl req -x509 -newkey rsa:2048 -nodes -days 90 -subj /CN=localhost \
        -addext subjectAltName=DNS:localhost,IP:127.0.0.1 \
        -keyout /run/lic/tls.key -out /run/lic/tls.crt 2>/dev/null
fi
