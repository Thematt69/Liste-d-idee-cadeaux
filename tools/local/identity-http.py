"""Bounded HTTP checks, only the isolated Compose web origin and fictitious data."""
from http.cookiejar import CookieJar
import re
import ssl
from urllib.error import HTTPError
from urllib.parse import urlencode
from urllib.request import build_opener, HTTPCookieProcessor, HTTPSHandler, Request

opener = build_opener(HTTPCookieProcessor(CookieJar()), HTTPSHandler(
    context=ssl.create_default_context(cafile="/run/lic/tls.crt")))
origin = "https://localhost:8443"

for path, fields, bound in [
    ("/pages/connexion/", {"Mail": "absent@example.invalid", "MDP": "incorrect fixture phrase"}, 31),
    ("/pages/reset-password/", {"Mail": "absent@example.invalid", "g-recaptcha-response": "fictional"}, 6),
]:
    with opener.open(origin + path, timeout=10) as response:
        html = response.read().decode()
    token = re.search(r'name="_csrf_token" value="([a-f0-9]+)"', html)[1]
    fields["_csrf_token"] = token
    throttled = False
    for _ in range(bound):
        # Client-supplied proxy headers must not permit bypass.
        request = Request(origin + path, data=urlencode(fields).encode(),
                          headers={"X-Forwarded-For": "192.0.2.99"})
        try:
            with opener.open(request, timeout=10) as response:
                assert response.status == 200
        except HTTPError as error:
            assert error.code == 429 and error.headers["Retry-After"] == "900"
            assert "Trop de" in error.read().decode()
            throttled = True
            break
    assert throttled, path
print("OK lot 1 HTTPS: login/recovery bounded quotas, 429, Retry-After, untrusted proxy header")
