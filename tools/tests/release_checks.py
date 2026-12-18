"""Test release construction and the PSR-4 logout route on synthetic files only."""

from http.cookies import SimpleCookie
import http.client
import importlib.util
import json
from pathlib import Path
import os
import shutil
import socket
import subprocess
import tempfile
import time


ROOT = Path(__file__).resolve().parents[2]
SPEC = importlib.util.spec_from_file_location("release_builder", ROOT / "tools/ci/build_release.py")
BUILDER = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(BUILDER)


def run_checks():
    with tempfile.TemporaryDirectory(prefix="lic-release-test-") as temporary:
        base = Path(temporary)
        source = base / "source"
        source.mkdir()
        for name in ("composer.json", "composer.lock", "LICENSE"):
            shutil.copyfile(ROOT / name, source / name)
        for name in ("scripts/autoload/index.php", "scripts/deconnexion/index.php", "scripts/session/index.php",
                     "scripts/csrf/index.php", "src/Security/CsrfTokenValidator.php"):
            destination = source / name
            destination.parent.mkdir(parents=True, exist_ok=True)
            shutil.copyfile(ROOT / name, destination)
        for name, content in {
            "index.php": "<?php // synthetic entry\n",
            ".htaccess": "Options -Indexes\n",
            "scripts/verif/index.php": "<?php // synthetic bootstrap; no credentials\n",
            "css/style.css": "body {}",
            ".env": "fictional",
            "scripts/.env.php": "<?php // must not be published",
            "pages/export.sql": "-- fictional",
            "docs/private.md": "fictional",
            "js/bundle.js.map": "{}",
            "tests/Unit/Test.php": "<?php",
            "templates/listes/content.php": "<?php // synthetic template",
            "config/application.example.json": "{}",
            "vendor/phpunit/Fiction.php": "<?php",
        }.items():
            destination = source / name
            destination.parent.mkdir(parents=True, exist_ok=True)
            destination.write_text(content, encoding="utf-8")
        output = base / "release"
        phar = ROOT / "composer.phar"
        BUILDER.build_release(source, output, phar if phar.is_file() else None)
        assert (output / "vendor/autoload.php").is_file()
        assert (output / "vendor/sentry/sentry/src/Client.php").is_file()
        assert (output / "vendor/.htaccess").read_text(encoding="utf-8") == "Require all denied\n"
        assert (output / "templates/listes/content.php").is_file()
        for forbidden in (".env", "scripts/.env.php", "pages/export.sql", "docs", "tests", "composer.json", "composer.lock",
                          "js/bundle.js.map", "vendor/phpunit", "config"):
            assert not (output / forbidden).exists(), "Internal file in release: " + forbidden
        try:
            BUILDER.build_release(source, output, phar if phar.is_file() else None)
        except ValueError:
            pass
        else:
            raise AssertionError("Existing output accepted")
        previous_cache = os.environ.get('COMPOSER_CACHE_DIR')
        empty_cache = base / 'empty-cache'
        empty_cache.mkdir()
        os.environ['COMPOSER_CACHE_DIR'] = str(empty_cache)
        try:
            try:
                BUILDER.build_release(source, base / 'uncached-release', phar if phar.is_file() else None)
            except RuntimeError:
                pass
            else:
                raise AssertionError('Offline runtime install accepted an empty cache')
            assert not (base / 'uncached-release').exists()
        finally:
            if previous_cache is None:
                os.environ.pop('COMPOSER_CACHE_DIR', None)
            else:
                os.environ['COMPOSER_CACHE_DIR'] = previous_cache
        sessions = base / "sessions"
        sessions.mkdir()
        # No real configuration, SQL or SMTP code enters this fixture.
        router = r'''<?php
        if (($_SERVER['HTTP_X_FIXTURE_TLS'] ?? '') === 'on') { $_SERVER['HTTPS'] = 'on'; }
        $route = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        if ($route === '/fixture/missing-autoload') { require __DIR__ . '/missing/scripts/autoload/index.php'; return true; }
        if ($route === '/fixture/seed' || $route === '/fixture/state') {
            require __DIR__ . '/release/scripts/session/index.php';
            require __DIR__ . '/release/scripts/csrf/index.php';
            if ($route === '/fixture/seed') { $_SESSION['id_compte'] = 42; csrf_token(); }
            header('Content-Type: application/json'); echo json_encode($_SESSION); return true;
        }
        return false;
        '''
        router_path = base / "router.php"
        router_path.write_text(router, encoding="utf-8")
        missing_loader = base / "missing/scripts/autoload/index.php"
        missing_loader.parent.mkdir(parents=True)
        shutil.copyfile(ROOT / "scripts/autoload/index.php", missing_loader)
        with socket.socket() as bound:
            bound.bind(("127.0.0.1", 0))
            port = bound.getsockname()[1]
        php = shutil.which("php")
        command = [php, "-d", "auto_prepend_file=", "-d", "auto_append_file=", "-d", "session.save_path=" + str(sessions),
                   "-S", f"127.0.0.1:{port}", "-t", str(output), str(router_path)]
        server = subprocess.Popen(command, cwd=base, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
                                  creationflags=getattr(subprocess, "CREATE_NO_WINDOW", 0))
        try:
            for _ in range(100):
                assert server.poll() is None, "Fixture server stopped"
                try:
                    with socket.create_connection(("127.0.0.1", port), timeout=0.1):
                        break
                except OSError:
                    time.sleep(0.05)
            else:
                raise AssertionError("Fixture server unavailable")

            def request(method, path, cookie=None, body=None, tls=True):
                headers = {"X-Fixture-TLS": "on"} if tls else {}
                if cookie:
                    headers["Cookie"] = cookie
                if body is not None:
                    headers["Content-Type"] = "application/x-www-form-urlencoded"
                connection = http.client.HTTPConnection("127.0.0.1", port, timeout=5)
                connection.request(method, path, body=body, headers=headers)
                response = connection.getresponse()
                result = response.status, dict(response.getheaders()), response.read()
                connection.close()
                return result

            status, headers, body = request("GET", "/fixture/seed")
            assert status == 200
            jar = SimpleCookie()
            jar.load(headers["Set-Cookie"])
            session = next(iter(jar.values()))
            cookie = session.key + "=" + session.value
            token = json.loads(body)["csrf_token"]
            route = "/scripts/deconnexion/"
            assert request("POST", "/fixture/missing-autoload", cookie, "_csrf_token=" + token)[0] == 503
            assert request("GET", route, cookie)[0] == 405
            assert request("POST", route, cookie, "")[0] == 403
            assert request("POST", route, cookie, "_csrf_token=wrong")[0] == 403
            assert json.loads(request("GET", "/fixture/state", cookie)[2])["id_compte"] == 42
            assert request("POST", route, cookie, "_csrf_token=" + token, tls=False)[0] == 307
            status, headers, _ = request("POST", route, cookie, "_csrf_token=" + token)
            assert status == 303 and headers["Location"].endswith("/pages/connexion/")
            assert "max-age=0" in headers["Set-Cookie"].lower()
            assert not (sessions / ("sess_" + session.value)).exists()
            assert request("POST", route, cookie, "_csrf_token=" + token)[0] == 403
        finally:
            server.terminate()
            server.wait(timeout=5)
    print("OK: allowlisted release without dev tools, PSR-4 logout with production autoload, no SQL or mail")


if __name__ == "__main__":
    run_checks()
