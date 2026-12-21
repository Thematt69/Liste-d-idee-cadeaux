"""Stage only the public application. Rewrite service origins ONLY in its container copy."""
from pathlib import Path
import shutil
import re
import sys

source, dest = map(Path, sys.argv[1:])
files = [source / "index.php", source / ".htaccess"]
for folder in ("css", "js", "images", "pages", "widgets", "scripts", "src", "templates", "build/phase3-vendor"):
    files.extend(p for p in (source / folder).rglob("*") if p.is_file())
for original in files:
    target = dest / original.relative_to(source)
    target.parent.mkdir(parents=True, exist_ok=True)
    if original.suffix != ".php":
        shutil.copyfile(original, target)
        continue
    page = original.read_text(encoding="utf-8").replace(
        "https://family.matthieudevilliers.fr", "https://localhost:8443")
    page = page.replace("https://spa.matthieudevilliers.fr/images/", "/images/")
    page = page.replace("webmaster@matthieudevilliers.fr", "webmaster@example.invalid")
    page = re.sub(r'href="https://(?!localhost:8443(?:[/#?]|"))[^"]+"', 'href="#external-link-disabled"', page)
    if original.relative_to(source).as_posix() == "pages/reset-password/index.php":
        old, new = "https://www.google.com/recaptcha/api/siteverify", "http://captcha:8080/verify"
        if page.count(old) != 1:
            raise RuntimeError("CAPTCHA verification integration changed")
        page = page.replace(old, new)
    if original.relative_to(source).as_posix() == "templates/reset-password/index.php":
        old, new = "https://www.google.com/recaptcha/api.js", "/fixture-captcha.js"
        if page.count(old) != 1:
            raise RuntimeError("CAPTCHA script integration changed")
        page = page.replace(old, new)
        page = page.replace('src="/fixture-captcha.js" async defer', 'src="/fixture-captcha.js" defer')
    target.write_text(page, encoding="utf-8")
shutil.copyfile(source / "tools/local/fixture-captcha.js", dest / "fixture-captcha.js")
