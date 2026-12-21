"""Black-box HTTPS + MariaDB integration on an ephemeral Compose project."""
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path
import base64
import hashlib
import json
import re
import secrets
import ssl
import subprocess
import sys
import threading
from urllib.error import HTTPError
from urllib.parse import urlencode, urlsplit
from urllib.request import Request, urlopen

from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.common.keys import Keys
from selenium.webdriver.chrome.service import Service
from selenium.webdriver.support.ui import Select, WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

ORIGIN = "https://localhost:8443"
LIMITED = "/pages/idees/?liste=" + "1" * 32
CA = "/run/lic/tls.crt"
TLS = ssl.create_default_context(cafile=CA)
PASSWORD = Path("/run/lic/fixture-password").read_text()
MAIL = "http://mail:8025/api/v1/"

def mail(path):
    with urlopen(MAIL + path, timeout=5) as response:
        return json.load(response)

def verify_print(driver, role):
    """Inspect the actual A4 output, not the DOM from which it was printed."""
    data = driver.execute_cdp_cmd("Page.printToPDF", {"preferCSSPageSize": True})
    folder = Path("/tmp/phase56-print")
    folder.mkdir(exist_ok=True)
    pdf = folder / (role + ".pdf")
    pdf.write_bytes(base64.b64decode(data["data"]))
    content = subprocess.check_output(["pdftotext", "-layout", str(pdf), "-"]).decode()
    words = " ".join(content.split())
    for label in ("Liste limite", "Nom", "Commentaire", "Prix", "Infos", "Puzzle", "Cerf-volant"):
        assert label in words, (role, label)
    if role == "owner":
        assert "Réserv" not in words and "Reader" not in words
    else:
        assert "Réservé par Reader" in words, role
    info = subprocess.check_output(["pdfinfo", str(pdf)]).decode()
    assert re.search(r"^Pages:\s+1$", info, re.M) and "(A4)" in info, role
    subprocess.run(["pdftoppm", "-singlefile", "-scale-to", "850", "-png",
                    str(pdf), str(folder / role)], check=True)
    print(f"OK PDF A4: texte, confidentialité et raster {role}", flush=True)

def run(layout_only=False, edit_layout=False, identity_layout=False):
    # Trust ONLY the public key of this project's generated certificate in Chromium.
    pub = subprocess.check_output(["openssl","x509","-in",CA,"-pubkey","-noout"])
    der = subprocess.check_output(["openssl","pkey","-pubin","-outform","DER"], input=pub)
    options = webdriver.ChromeOptions()
    options.add_experimental_option("prefs", {"credentials_enable_service": False,
                                               "profile.password_manager_enabled": False})
    for flag in ("--headless","--window-size=1440,1000","--no-sandbox","--disable-background-networking","--disable-dev-shm-usage",
                 "--ignore-certificate-errors-spki-list=" + base64.b64encode(hashlib.sha256(der).digest()).decode()):
        options.add_argument(flag)
    driver = webdriver.Chrome(service=Service("/usr/bin/chromedriver"), options=options)
    driver.set_page_load_timeout(15)
    driver.implicitly_wait(3)
    def viewport(width, scale=1):
        driver.execute_cdp_cmd("Emulation.setDeviceMetricsOverride", {
            "width": width, "height": 1000, "deviceScaleFactor": scale, "mobile": False})
        assert driver.execute_script("return innerWidth") == width
    def visit(path):
        driver.get(ORIGIN + path)
        assert urlsplit(driver.current_url).netloc == "localhost:8443"
    def field(name):
        return driver.find_element(By.NAME, name)
    def submit(form_field):
        driver.execute_script("window.licTestSubmitting = true")
        button = form_field.find_element(By.XPATH, "./ancestor::form").find_element(By.CSS_SELECTOR, "button[type=submit]")
        driver.execute_script("arguments[0].scrollIntoView({block:'center',behavior:'instant'})", button)
        button.click()
        WebDriverWait(driver, 10).until(lambda _: driver.execute_script(
            "return !window.licTestSubmitting && document.readyState === 'complete'"))
    def login(role, password=PASSWORD):
        driver.delete_all_cookies()
        visit("/pages/connexion/")
        before = driver.get_cookie("PHPSESSID")
        field("Mail").clear()
        field("MDP").clear()
        field("Mail").send_keys(role+"@example.invalid")
        field("MDP").send_keys(password)
        submit(field("MDP"))
        WebDriverWait(driver, 5).until(lambda _: urlsplit(driver.current_url).path == "/pages/listes/",
                                       "Login did not redirect: " + role)
        after = driver.get_cookie("PHPSESSID")
        assert after["secure"] and after["httpOnly"] and after["sameSite"] == "Strict"
        assert before["value"] != after["value"]
        return after["value"]
    def body():
        return driver.find_element(By.TAG_NAME, "body").text
    def actor(role):
        cookie = login(role)
        visit(LIMITED)
        csrf = driver.find_element(By.CSS_SELECTOR,'meta[name=csrf-token]').get_attribute("content")
        return cookie, csrf
    def tab_to(selector, outline_on=None):
        target = driver.find_element(By.CSS_SELECTOR, selector)
        driver.find_element(By.TAG_NAME, "body").send_keys(Keys.TAB)
        for _ in range(60):
            active = driver.switch_to.active_element
            if active == target:
                assert driver.execute_script("""
                    const [element, parent] = arguments;
                    return getComputedStyle(parent ? element.closest(parent) : element).outlineStyle;
                """, active, outline_on) != "none"
                return active
            active.send_keys(Keys.TAB)
        raise AssertionError("Action inaccessible au clavier: " + selector)
    def check_focus_contrast(indicator, background, include_shadow=False):
        ratios = driver.execute_script(r"""
            const [element, background, includeShadow] = arguments;
            const style = getComputedStyle(element);
            const linear = c => { c /= 255; return c <= .04045 ? c / 12.92 : ((c + .055) / 1.055) ** 2.4; };
            const lum = value => { const c = value.match(/[\d.]+/g).slice(0, 3).map(Number).map(linear);
                return .2126*c[0] + .7152*c[1] + .0722*c[2]; };
            const colors = [getComputedStyle(background).backgroundColor];
            // The positive offset places the outline outside the card, next to its shadow.
            if (includeShadow && style.boxShadow !== 'none') {
                colors.push(style.boxShadow.match(/rgba?\([^)]+\)/)[0]);
            }
            return [style.outlineWidth, ...colors.map(color => {
                const a = lum(color), b = lum(style.outlineColor);
                return (Math.max(a,b)+.05)/(Math.min(a,b)+.05);
            })];
        """, indicator, background, include_shadow)
        assert ratios[0] == "3px" and min(ratios[1:]) >= 3, ratios
    def check_form_layout():
        for width in (320, 390, 768, 1440):
            viewport(width)
            assert driver.execute_script("return document.documentElement.scrollWidth <= window.innerWidth"), width
        for theme in ("light", "dark"):
            driver.execute_cdp_cmd("Emulation.setEmulatedMedia", {
                "features": [{"name": "prefers-color-scheme", "value": theme}]})
            WebDriverWait(driver, 5).until(lambda _: driver.execute_script(
                "return document.documentElement.dataset.bsTheme") == theme)
            ratios = driver.execute_script("""
                const linear = c => { c /= 255; return c <= .04045 ? c / 12.92 : ((c + .055) / 1.055) ** 2.4; };
                const lum = value => { const c = value.match(/[\\d.]+/g).slice(0, 3).map(Number).map(linear);
                    return .2126*c[0] + .7152*c[1] + .0722*c[2]; };
                const ratio = (a,b) => { const x=lum(a), y=lum(b); return (Math.max(x,y)+.05)/(Math.min(x,y)+.05); };
                const background = el => {
                    while (el) {
                        const bg = getComputedStyle(el).backgroundColor;
                        if (bg !== 'rgba(0, 0, 0, 0)') return bg;
                        el = el.parentElement;
                    }
                    return 'rgb(255, 255, 255)';
                };
                return [...document.querySelectorAll('.management-panel .form-label, .management-panel input:not([type=hidden]):not([type=checkbox]):not(:disabled), .management-panel select:not(:disabled), .management-actions .btn:not(:disabled)')]
                    .map(el => ratio(getComputedStyle(el).color, background(el)));
            """)
            assert ratios and min(ratios) >= 4.5, (theme, ratios)
            checkbox_ratios = driver.execute_script("""
                const linear = c => { c /= 255; return c <= .04045 ? c / 12.92 : ((c + .055) / 1.055) ** 2.4; };
                const lum = value => { const c = value.match(/[\\d.]+/g).slice(0, 3).map(Number).map(linear);
                    return .2126*c[0] + .7152*c[1] + .0722*c[2]; };
                return [...document.querySelectorAll('.identity-page input[type=checkbox]:not(:disabled)')].map(el => {
                    const style = getComputedStyle(el), bg = getComputedStyle(el.closest('.card')).backgroundColor;
                    const color = el.checked ? style.backgroundColor : style.borderColor;
                    const x = lum(color), y = lum(bg);
                    return (Math.max(x,y)+.05)/(Math.min(x,y)+.05);
                });
            """)
            assert not checkbox_ratios or min(checkbox_ratios) >= 3, (theme, checkbox_ratios)
        driver.execute_cdp_cmd("Emulation.setEmulatedMedia", {"features": []})
        viewport(1440)
    def check_identity_layout():
        check_form_layout()
        for theme in ("light", "dark"):
            driver.execute_cdp_cmd("Emulation.setEmulatedMedia", {
                "features": [{"name": "prefers-color-scheme", "value": theme}]})
            WebDriverWait(driver, 5).until(lambda _: driver.execute_script(
                "return document.documentElement.dataset.bsTheme") == theme)
            ratios = driver.execute_script("""
                const linear = c => { c /= 255; return c <= .04045 ? c / 12.92 : ((c + .055) / 1.055) ** 2.4; };
                const lum = value => { const c = value.match(/[\\d.]+/g).slice(0, 3).map(Number).map(linear);
                    return .2126*c[0] + .7152*c[1] + .0722*c[2]; };
                const ratio = (a,b) => { const x=lum(a), y=lum(b); return (Math.max(x,y)+.05)/(Math.min(x,y)+.05); };
                const background = el => {
                    while (el) {
                        const bg = getComputedStyle(el).backgroundColor;
                        if (bg !== 'rgba(0, 0, 0, 0)') return bg;
                        el = el.parentElement;
                    }
                    return 'rgb(255, 255, 255)';
                };
                return [...document.querySelectorAll('.identity-page h1, .identity-page h2, .identity-page p, .identity-page a, .identity-page .form-hint, .identity-page .field-error, .identity-page .form-check-label, .identity-page .alert, .identity-page th, .identity-page td')]
                    .map(el => ratio(getComputedStyle(el).color, background(el)));
            """)
            assert ratios and min(ratios) >= 4.5, (theme, ratios)
        driver.execute_cdp_cmd("Emulation.setEmulatedMedia", {"features": []})
    def check_remaining_layout(selector):
        for width in (320, 390, 768, 1440):
            viewport(width)
            assert driver.execute_script("return document.documentElement.scrollWidth <= window.innerWidth"), (selector, width)
        for theme in ("light", "dark"):
            driver.execute_cdp_cmd("Emulation.setEmulatedMedia", {
                "features": [{"name": "prefers-color-scheme", "value": theme}]})
            WebDriverWait(driver, 5).until(lambda _: driver.execute_script(
                "return document.documentElement.dataset.bsTheme") == theme)
            ratios = driver.execute_script("""
                const root = document.querySelector(arguments[0]);
                const linear = c => { c /= 255; return c <= .04045 ? c / 12.92 : ((c + .055) / 1.055) ** 2.4; };
                const lum = value => { const c = value.match(/[\\d.]+/g).slice(0, 3).map(Number).map(linear);
                    return .2126*c[0] + .7152*c[1] + .0722*c[2]; };
                const background = el => {
                    while (el) {
                        const bg = getComputedStyle(el).backgroundColor;
                        if (bg !== 'rgba(0, 0, 0, 0)') return bg;
                        el = el.parentElement;
                    }
                    return 'rgb(255, 255, 255)';
                };
                return [...root.querySelectorAll('h1,h2,h3,p,a,label,input:not([type=hidden]),textarea,select,button,strong,small,th,td')]
                    .filter(el => el.getClientRects().length && !el.disabled)
                    .map(el => {
                        const fg=getComputedStyle(el).color, bg=background(el), x=lum(fg), y=lum(bg);
                        return {tag: el.tagName, id: el.id, ratio: (Math.max(x,y)+.05)/(Math.min(x,y)+.05), fg, bg};
                    });
            """, selector)
            assert ratios and all(item["ratio"] >= 4.5 for item in ratios), (
                selector, theme, [item for item in ratios if item["ratio"] < 4.5])
        driver.execute_cdp_cmd("Emulation.setEmulatedMedia", {"features": []})
        viewport(1440)
    def check_dialog_layout(dialog):
        for width in (320, 390, 768, 1440):
            viewport(width)
            assert driver.execute_script("""
                const r = arguments[0].getBoundingClientRect();
                return r.left >= 0 && r.right <= innerWidth && r.top >= 0 && r.bottom <= innerHeight;
            """, dialog), width
        for theme in ("light", "dark"):
            driver.execute_cdp_cmd("Emulation.setEmulatedMedia", {
                "features": [{"name": "prefers-color-scheme", "value": theme}]})
            WebDriverWait(driver, 5).until(lambda _: driver.execute_script(
                "return document.documentElement.dataset.bsTheme") == theme)
            ratios = driver.execute_script("""
                const linear = c => { c /= 255; return c <= .04045 ? c / 12.92 : ((c + .055) / 1.055) ** 2.4; };
                const lum = value => { const c = value.match(/[\\d.]+/g).slice(0, 3).map(Number).map(linear);
                    return .2126*c[0] + .7152*c[1] + .0722*c[2]; };
                const ratio = (a,b) => { const x=lum(a), y=lum(b); return (Math.max(x,y)+.05)/(Math.min(x,y)+.05); };
                const dialog = arguments[0], background = getComputedStyle(dialog).backgroundColor;
                return [...dialog.querySelectorAll('h2, p, button')].map(el => {
                    const style = getComputedStyle(el);
                    return ratio(style.color, style.backgroundColor === 'rgba(0, 0, 0, 0)' ? background : style.backgroundColor);
                });
            """, dialog)
            assert min(ratios) >= 4.5, (theme, ratios)
        driver.execute_cdp_cmd("Emulation.setEmulatedMedia", {"features": []})
        viewport(1440)
    def check_list_layout():
        main = driver.find_element(By.ID, "main-content")
        cards = main.find_elements(By.CSS_SELECTOR, ".list-card .list-card-link")
        assert [card.text.splitlines()[0] for card in cards] == ["Liste limite", "Liste prive", "Liste public"]
        assert [card.get_attribute("href") for card in cards] == [
            ORIGIN + "/pages/idees/?liste=" + digit * 32 for digit in "132"]
        assert [link.get_attribute("href") for link in main.find_elements(By.CSS_SELECTOR, ".btn")] == [
            ORIGIN + "/pages/modif-listes/?type=" + kind for kind in ("solo", "duo")]
        driver.find_element(By.TAG_NAME, "body").send_keys(Keys.TAB)
        assert driver.switch_to.active_element.get_attribute("href").endswith("#main-content")
        ratios = driver.execute_script("""
            const rgb = value => value.match(/[\\d.]+/g).slice(0, 3).map(Number).map(v => {
              v /= 255; return v <= .04045 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4;
            });
            const lum = c => { const v = rgb(c); return .2126*v[0] + .7152*v[1] + .0722*v[2]; };
            const ratio = (a,b) => { const x=lum(a), y=lum(b); return (Math.max(x,y)+.05)/(Math.min(x,y)+.05); };
            const card = document.querySelector('.list-card-link');
            const style = getComputedStyle(card), parent = getComputedStyle(card.closest('.list-card'));
            const nav = getComputedStyle(document.querySelector('.site-navbar'));
            return [ratio(style.color, parent.backgroundColor), ratio(nav.color, nav.backgroundColor)];
        """)
        assert min(ratios) >= 4.5, ratios
        assert driver.execute_script("return getComputedStyle(document.querySelector('.list-card')).borderWidth") == "2px"
        for width in (320, 390, 768, 1440):
            viewport(width)
            driver.execute_async_script("document.fonts.ready.then(arguments[0])")
            boxes = [card.find_element(By.XPATH, "./ancestor::article").rect for card in cards]
            axis = "x" if width <= 390 else "y"
            assert len({box[axis] for box in boxes}) == 1
            assert len({box["y" if axis == "x" else "x"] for box in boxes}) == len(cards)
            print(f"Mes listes {width}px: " + hashlib.sha256(main.screenshot_as_png).hexdigest(), flush=True)
        # Equivalent reflow of a 1280px display at 200% and 400%, not native OS zoom.
        for scale in (2, 4):
            viewport(1280 // scale, scale)
            assert driver.execute_script("return document.documentElement.scrollWidth <= innerWidth")
            assert all(card.is_displayed() for card in cards)
        folder = Path("/tmp/phase56-screen")
        folder.mkdir(exist_ok=True)
        for theme, width in (("dark", 320), ("light", 1440)):
            viewport(width)
            driver.execute_cdp_cmd("Emulation.setEmulatedMedia", {
                "features": [{"name": "prefers-color-scheme", "value": theme}]})
            WebDriverWait(driver, 5).until(lambda _: driver.execute_script(
                "return document.documentElement.dataset.bsTheme") == theme)
            driver.execute_script("document.activeElement.blur(); window.scrollTo(0,0)")
            card = tab_to(".list-card-link", outline_on=".list-card").find_element(By.XPATH, "./ancestor::article")
            check_focus_contrast(card, driver.find_element(By.TAG_NAME, "body"), include_shadow=True)
            assert driver.save_screenshot(str(folder / (theme + ".png")))
        driver.execute_cdp_cmd("Emulation.setEmulatedMedia", {
            "features": [{"name": "forced-colors", "value": "active"}]})
        assert driver.execute_script("""
            const card = document.activeElement.closest('.list-card');
            return matchMedia('(forced-colors: active)').matches
                && getComputedStyle(card).outlineWidth === '3px'
                && getComputedStyle(card).outlineStyle === 'solid';
        """)
        driver.execute_cdp_cmd("Emulation.setEmulatedMedia", {"features": []})

    try:
        if identity_layout:
            for path, state in (
                ("/pages/connexion/", "connexion"),
                ("/pages/inscription/", "inscription"),
                ("/pages/reset-password/", "recuperation"),
                ("/pages/reset-password/?reset=invalid", "lien-invalide"),
            ):
                driver.delete_all_cookies()
                visit(path)
                for width in (390, 1440):
                    viewport(width)
                    driver.execute_async_script("document.fonts.ready.then(arguments[0])")
                    capture = driver.find_element(By.ID, "main-content").screenshot_as_png
                    print(f"identity-layout {state} {width}px: " + hashlib.sha256(capture).hexdigest(), flush=True)
            login("owner")
            visit("/pages/compte/")
            driver.execute_script(
                "const rows = document.querySelectorAll('tbody tr');"
                "rows.forEach((row, index) => { if (index) { row.remove(); return; }"
                "row.cells[0].textContent = '01/01/2020 00:00:00';"
                "row.cells[1].textContent = '127.0.0.1';})"
            )
            for width in (390, 1440):
                viewport(width)
                driver.execute_async_script("document.fonts.ready.then(arguments[0])")
                capture = driver.find_element(By.ID, "main-content").screenshot_as_png
                print(f"identity-layout compte {width}px: " + hashlib.sha256(capture).hexdigest(), flush=True)
            return
        if edit_layout:
            for role, paths in (
                ("owner", ("/pages/modif-listes/?type=solo", "/pages/modif-listes/?type=duo",
                           LIMITED.replace("/idees/", "/modif-listes/"),
                           LIMITED.replace("/idees/", "/modif-idees/"), "/pages/modif-idees/?idee=2")),
                ("moderator", ("/pages/modif-idees/?idee=2",)),
                ("reader", (LIMITED.replace("/idees/", "/modif-listes/"), "/pages/modif-idees/?idee=2")),
            ):
                login(role)
                for path in paths:
                    visit(path)
                    for width in (390, 1440):
                        viewport(width)
                        driver.execute_async_script("document.fonts.ready.then(arguments[0])")
                        capture = driver.find_element(By.ID, "main-content").screenshot_as_png
                        print(f"edit-layout {role} {path.split('?')[0]} {path.split('?')[1].split('=')[0]}"
                              f" {width}px: " + hashlib.sha256(capture).hexdigest(), flush=True)
            return
        driver.delete_all_cookies()
        for path, title in (
            ("/pages/plan-site/", "Plan du site"),
            ("/pages/accessibilite/", "Déclaration d’accessibilité"),
            ("/pages/cgu/", "Conditions générales d'utilisation"),
            ("/pages/mentions-legales/", "Mentions légales"),
            ("/pages/erreur/401.php", "Erreur 401"),
            ("/pages/erreur/403.php", "Erreur 403"),
            ("/pages/erreur/404.php", "Erreur 404"),
        ):
            visit(path)
            assert driver.find_element(By.CSS_SELECTOR, "main h1").text == title
            check_remaining_layout("main")
        visit("/pages/erreur/404.php")
        return_link = driver.find_element(By.LINK_TEXT, "Revenir au site")
        assert return_link.get_attribute("href") == ORIGIN + "/"
        driver.execute_cdp_cmd("Emulation.setEmulatedMedia", {
            "features": [{"name": "prefers-reduced-motion", "value": "reduce"}]})
        assert not driver.find_element(By.CSS_SELECTOR, ".error-video").is_displayed()
        driver.execute_cdp_cmd("Emulation.setEmulatedMedia", {"features": []})
        viewport(320)
        trigger = tab_to(".navbar-toggler")
        trigger.send_keys(Keys.ENTER)
        menu = driver.find_element(By.ID, "navbarSupportedContent")
        WebDriverWait(driver, 5).until(lambda _: "show" in menu.get_attribute("class").split())
        tab_to_menu = menu.find_element(By.CSS_SELECTOR, ".btn-close")
        tab_to_menu.send_keys(Keys.TAB)
        assert driver.switch_to.active_element in menu.find_elements(By.CSS_SELECTOR, "a")
        driver.switch_to.active_element.send_keys(Keys.ESCAPE)
        WebDriverWait(driver, 5).until(lambda _: driver.switch_to.active_element == trigger)
        viewport(1440)
        for width in (1440, 390):
            viewport(width)
            for theme in ("light", "dark"):
                driver.execute_cdp_cmd("Emulation.setEmulatedMedia", {
                    "features": [{"name": "prefers-color-scheme", "value": theme}]})
                visit("/pages/connexion/")
                WebDriverWait(driver, 5).until(lambda _: driver.execute_script(
                    "return document.documentElement.dataset.bsTheme") == theme)
                brand = driver.find_element(By.CSS_SELECTOR, ".navbar-brand")
                assert brand.get_attribute("href") == ORIGIN + "/"
                if width < 768:
                    tab_to(".navbar-toggler").send_keys(Keys.ENTER)
                    menu = driver.find_element(By.ID, "navbarSupportedContent")
                    WebDriverWait(driver, 5).until(lambda _: "show" in menu.get_attribute("class").split())
                    menu.find_element(By.CSS_SELECTOR, ".btn-close").send_keys(Keys.TAB)
                    background = menu
                else:
                    background = driver.find_element(By.CSS_SELECTOR, ".site-navbar")
                    tab_to(".site-navbar .nav-link:not(.active)")
                inactive = driver.switch_to.active_element
                assert "active" not in inactive.get_attribute("class").split()
                check_focus_contrast(inactive, background)
                inactive.send_keys(Keys.TAB)
                active = driver.switch_to.active_element
                assert active.get_attribute("aria-current") == "page"
                check_focus_contrast(active, background)
                active.send_keys(Keys.SHIFT, Keys.TAB)
                assert driver.switch_to.active_element == inactive
                check_focus_contrast(inactive, background)
        driver.execute_cdp_cmd("Emulation.setEmulatedMedia", {"features": []})
        viewport(1440)
        visit("/pages/accessibilite/")
        assert "partiellement conforme" in body() and "73%" in body()
        visit("/pages/plan-site/")
        assert not driver.find_elements(By.CSS_SELECTOR, "nav[aria-label='Pages de votre compte']")
        tab_to("main nav a")

        driver.delete_all_cookies()
        visit("/pages/connexion/")
        check_identity_layout()
        assert field("Mail").get_attribute("autocomplete") == "username"
        assert field("MDP").get_attribute("autocomplete") == "current-password"
        tab_to("input[name='Mail']")
        field("Mail").send_keys("owner@example.invalid")
        field("MDP").send_keys("wrong-password")
        submit(field("MDP"))
        assert "incorrect" in body()
        assert field("Mail").get_attribute("value") == "owner@example.invalid"
        assert not field("MDP").get_attribute("value")
        assert driver.switch_to.active_element.get_attribute("id") == "erreur-connexion"
        assert field("Mail").get_attribute("aria-describedby") == "erreur-connexion"
        check_identity_layout()

        visit("/pages/inscription/")
        check_identity_layout()
        assert field("Prénom").get_attribute("autocomplete") == "given-name"
        assert field("Nom").get_attribute("autocomplete") == "family-name"
        assert field("Mail").get_attribute("autocomplete") == "email"
        assert field("MDP").get_attribute("autocomplete") == "new-password"
        field("Prénom").send_keys("A &amp; <B>")
        field("Nom").send_keys("Compte")
        field("Mail").send_keys("owner@example.invalid")
        field("MDP").send_keys("fixture-password")
        field("CGU").click()
        submit(field("MDP"))
        assert field("Prénom").get_attribute("value") == "A &amp; <B>"
        assert field("CGU").is_selected() and not field("MDP").get_attribute("value")
        assert field("Mail").get_attribute("aria-invalid") == "true"
        assert field("Mail").get_attribute("aria-describedby") == "ErreurMail"
        assert "Création indisponible" in driver.find_element(By.ID, "ErreurMail").text
        assert driver.switch_to.active_element.get_attribute("id") == "erreur-inscription"
        check_identity_layout()

        for role in ("owner", "moderator", "reader"):
            login(role)
            visit("/pages/compte/")
            check_identity_layout()
            assert "Historique de connexion" in body()
            assert field("MDP").get_attribute("autocomplete") == "current-password"
            assert field("NewMDP").get_attribute("autocomplete") == "new-password"
            tab_to("input[name='Prénom']")
        print("OK identity forms: responsive, light/dark contrast, keyboard, autocomplete and roles", flush=True)

        # Compare these fixture captures before/after a read-page extraction.
        driver.execute_cdp_cmd("Page.addScriptToEvaluateOnNewDocument",
            {"source":"window.print=()=>{document.documentElement.dataset.printed='yes'}"})
        for role in ("owner", "moderator", "reader"):
            login(role)
            for page, selector in (("idees", "main"), ("print-liste", ".container")):
                visit(LIMITED.replace("/idees/", "/" + page + "/"))
                assert "Cerf-volant" in body()
                if page == "idees":
                    assert ("Réservé par vous" in body()) == (role == "reader")
                    assert ("Réservé par Reader" in body()) == (role == "moderator")
                    assert bool(driver.find_elements(By.CSS_SELECTOR, ".idea-card a[href*='modif-idees']")) == (role != "reader")
                    assert bool(driver.find_elements(By.CSS_SELECTOR, ".idea-card form")) == (role == "reader")
                else:
                    assert ("Réservé par Reader" in body()) == (role != "owner")
                if page == "print-liste":
                    assert driver.execute_script("return document.documentElement.dataset.printed") == "yes"
                    assert driver.find_element(By.TAG_NAME, "h1").text == "Liste limite"
                    verify_print(driver, role)
                for width in (320, 390, 768, 1440):
                    viewport(width)
                    driver.execute_async_script("document.fonts.ready.then(arguments[0])")
                    if page == "idees":
                        assert driver.execute_script("return document.documentElement.scrollWidth <= window.innerWidth")
                        ratios = driver.execute_script("""
                            const linear = c => { c /= 255; return c <= .04045 ? c / 12.92 : ((c + .055) / 1.055) ** 2.4; };
                            const lum = value => { const c = value.match(/[\\d.]+/g).slice(0, 3).map(Number).map(linear);
                                return .2126*c[0] + .7152*c[1] + .0722*c[2]; };
                            const ratio = (a,b) => { const x=lum(a), y=lum(b); return (Math.max(x,y)+.05)/(Math.min(x,y)+.05); };
                            return [...document.querySelectorAll('.idea-card')].map(card => {
                                const style = getComputedStyle(card);
                                return ratio(style.color, style.backgroundColor);
                            });
                        """)
                        assert ratios and min(ratios) >= 4.5, ratios
                    capture = driver.find_element(By.CSS_SELECTOR, selector).screenshot_as_png
                    print(f"{page} {role} {width}px: " + hashlib.sha256(capture).hexdigest(), flush=True)
                if page == "idees":
                    for theme in ("light", "dark"):
                        driver.execute_cdp_cmd("Emulation.setEmulatedMedia", {
                            "features": [{"name": "prefers-color-scheme", "value": theme}]})
                        WebDriverWait(driver, 5).until(lambda _: driver.execute_script(
                            "return document.documentElement.dataset.bsTheme") == theme)
                        ratios = driver.execute_script("""
                            const linear = c => { c /= 255; return c <= .04045 ? c / 12.92 : ((c + .055) / 1.055) ** 2.4; };
                            const lum = value => { const c = value.match(/[\\d.]+/g).slice(0, 3).map(Number).map(linear);
                                return .2126*c[0] + .7152*c[1] + .0722*c[2]; };
                            const ratio = (a,b) => { const x=lum(a), y=lum(b); return (Math.max(x,y)+.05)/(Math.min(x,y)+.05); };
                            const pairs = [...document.querySelectorAll('.idea-card h2, .idea-card .idea-status, .idea-actions .btn:not(:disabled)')];
                            return pairs.map(el => {
                                const style = getComputedStyle(el), card = getComputedStyle(el.closest('.idea-card'));
                                const bg = style.backgroundColor === 'rgba(0, 0, 0, 0)' ? card.backgroundColor : style.backgroundColor;
                                return ratio(style.color, bg);
                            });
                        """)
                        assert ratios and min(ratios) >= 4.5, (role, theme, ratios)
                        driver.execute_script("document.activeElement.blur()")
                        focused = tab_to(".idea-actions .btn:not(:disabled)")
                        check_focus_contrast(focused, focused.find_element(By.XPATH, "./ancestor::article"))
                    driver.execute_cdp_cmd("Emulation.setEmulatedMedia", {"features": []})
            if role == "reader":
                visit(LIMITED)
                reserve = tab_to(".idea-card button[aria-label^='Réserver']")
                reserve.send_keys(Keys.ENTER)
                WebDriverWait(driver, 10).until(lambda _: len(driver.find_elements(By.CSS_SELECTOR, ".idea-card button[aria-label^='Annuler']")) == 2)
                cancel = tab_to(".idea-card button[aria-label*='Puzzle']")
                cancel.send_keys(Keys.ENTER)
                WebDriverWait(driver, 10).until(lambda _: len(driver.find_elements(By.CSS_SELECTOR, ".idea-card button[aria-label^='Annuler']")) == 1)
                assert driver.find_element(By.CSS_SELECTOR, ".idea-card button[aria-label*='Puzzle']").text == "Réserver"
        if layout_only:
            return
        login("owner")
        check_list_layout()
        assert all(name in body() for name in ("Liste limite", "Liste prive", "Liste public"))
        for path, expected in (("/src/Repository/AccessibleListRepository.php", 403),
                               ("/src/Controller/ListIndexController.php", 403),
                               ("/templates/listes/index.php", 403),
                               ("/src/Controller/IdeaListController.php", 403),
                               ("/templates/idees/index.php", 403),
                               ("/templates/idees/acces-public.php", 403),
                               ("/templates/print-liste/index.php", 403),
                               ("/src/Controller/ListFormController.php", 403),
                               ("/src/Controller/IdeaFormController.php", 403),
                               ("/templates/modif-listes/index.php", 403),
                               ("/templates/modif-idees/index.php", 403),
                               ("/src/Controller/ProfileController.php", 403),
                               ("/templates/connexion/index.php", 403),
                               ("/templates/inscription/index.php", 403),
                               ("/templates/compte/index.php", 403),
                               ("/templates/admin/index.php", 403),
                               ("/templates/reset-password/index.php", 403),
                               ("/build/phase3-vendor/autoload.php", 403),
                               ("/composer.json", 403), ("/composer.lock", 403)):
            try:
                urlopen(ORIGIN + path, context=TLS, timeout=5)
                raise AssertionError("Internal path accessible: " + path)
            except HTTPError as error:
                assert error.code == expected, (path, error.code, expected)
        check_remaining_layout(".notification")
        assert driver.execute_script("""
            const notes = document.querySelector(".notification-container").getBoundingClientRect();
            return notes.bottom <= document.querySelector(".site-footer").getBoundingClientRect().top + 1;
        """)
        notif = tab_to(".notif-close-btn")
        driver.execute_script("window.fetch = () => Promise.reject(new Error('fixture network failure'))")
        notif.send_keys(Keys.ENTER)
        WebDriverWait(driver, 5).until(lambda _: driver.find_element(By.CSS_SELECTOR, ".notification-error").is_displayed())
        assert notif.is_displayed() and notif.is_enabled()
        check_remaining_layout(".notification")
        driver.refresh()
        notif = tab_to(".notif-close-btn")
        driver.execute_script("document.querySelector('.notification-read-form [name=_csrf_token]').value = 'invalid'")
        notif.send_keys(Keys.ENTER)
        WebDriverWait(driver, 5).until(lambda _: driver.find_element(By.CSS_SELECTOR, ".notification-error").is_displayed())
        assert notif.is_displayed()
        driver.refresh()
        notif = tab_to(".notif-close-btn")
        notif.send_keys(Keys.ENTER)
        WebDriverWait(driver,5).until(lambda _: not notif.is_displayed())
        assert driver.switch_to.active_element.get_attribute("id") == "main-content"
        driver.refresh()
        assert "Notification fictive" not in body()
        assert not driver.find_elements(By.CSS_SELECTOR, ".notification")
        visit(LIMITED)
        assert "Cerf-volant" in body() and "Réservé par" not in body()
        visit(LIMITED.replace("/idees/", "/print-liste/"))
        assert driver.execute_script("return document.documentElement.dataset.printed") == "yes"
        assert "Cerf-volant" in body() and "Réservé par" not in body()
        pdf = driver.execute_cdp_cmd("Page.printToPDF", {})
        assert base64.b64decode(pdf["data"]).startswith(b"%PDF")
        print("OK HTTPS, session rotation, notification, owner privacy and print PDF", flush=True)

        login("visitor")
        visit(LIMITED)
        assert urlsplit(driver.current_url).path == "/pages/erreur/404.php"
        visit("/pages/idees/?liste="+"2"*32)
        WebDriverWait(driver,5).until(lambda _: "Ballon" in body())
        visit("/pages/idees/?liste="+"3"*32)
        assert "Dominos" not in body() and urlsplit(driver.current_url).path == "/pages/erreur/404.php"
        actors = [actor(role) for role in ("reader","second")]
        assert "Réservé par Reader" in body()
        gate = threading.Barrier(2)
        def reserve(credentials):
            cookie, csrf = credentials
            req = Request(ORIGIN + LIMITED, data=urlencode({"AchatFrom":1,"reservation":"1","_csrf_token":csrf}).encode(),
                          headers={"Cookie":"PHPSESSID="+cookie})
            gate.wait(timeout=10)
            try:
                with urlopen(req, context=TLS, timeout=15) as result:
                    return result.status
            except HTTPError as error:
                return error.code
        with ThreadPoolExecutor(2) as pool:
            result = list(pool.map(reserve, actors))
        assert sorted(result) == [200,409], "Expected exactly one reservation"
        driver.refresh()
        puzzle = driver.find_element(By.XPATH, "//article[contains(@class, 'idea-card')][h2='Puzzle']")
        assert ("Réservé par Reader" if result[0] == 200 else "Réservé par vous") in puzzle.text
        print("OK public/private/limited lists, concurrent reservation on MariaDB", flush=True)

        old_session = login("visitor")
        driver.delete_all_cookies()
        visit("/pages/reset-password/")
        check_identity_layout()
        assert field("Mail").get_attribute("autocomplete") == "email"
        tab_to("input[name='Mail']")
        field("Mail").send_keys("visitor@example.invalid")
        submit(field("Mail"))
        assert not mail("messages")["messages"]
        assert field("Mail").get_attribute("value") == "visitor@example.invalid"
        assert driver.switch_to.active_element.get_attribute("id") == "erreur-recuperation"
        check_identity_layout()
        field("Mail").clear()
        field("Mail").send_keys("visitor@example.invalid")
        field("g-recaptcha-response").click()
        submit(field("Mail"))
        messages = mail("messages")["messages"]
        assert len(messages) == 1
        message = mail("message/"+messages[0]["ID"])
        assert [x["Address"] for x in message["To"]] == ["visitor@example.invalid"]
        assert not message.get("Cc") and not message.get("Bcc")
        link = re.search(r'https://localhost:8443(/pages/reset-password/\?reset=[0-9a-f]{64})', message["HTML"])
        assert link
        visit(link[1])
        check_identity_layout()
        assert field("MDP").get_attribute("autocomplete") == "new-password"
        new_password = secrets.token_hex(18)
        field("Mail").send_keys("visitor@example.invalid")
        field("MDP").send_keys("court")
        submit(field("MDP"))
        assert field("MDP").is_enabled() and "Demander un nouveau lien" not in body()
        field("Mail").clear()
        field("Mail").send_keys("other@example.invalid")
        field("MDP").send_keys(new_password)
        submit(field("MDP"))
        assert field("MDP").is_enabled() and "Demander un nouveau lien" not in body()
        field("Mail").clear()
        field("Mail").send_keys("visitor@example.invalid")
        field("MDP").send_keys(new_password)
        submit(field("MDP"))
        assert "bien été modifié" in body()
        visit(link[1])
        assert not field("MDP").is_enabled()
        assert "Demander un nouveau lien" in body()
        check_identity_layout()
        driver.add_cookie({"name":"PHPSESSID","value":old_session,"path":"/","secure":True})
        visit("/pages/listes/")
        assert urlsplit(driver.current_url).path == "/pages/connexion/"
        login("visitor",new_password)
        print("OK CAPTCHA, Mailpit, reset transaction, replay and old session invalidation", flush=True)

        login("moderator")
        visit("/pages/modif-idees/?idee=2")
        assert field("Nom").get_attribute("value") == "Cerf-volant"
        assert not driver.find_elements(By.NAME, "delete")
        visit("/pages/admin/")
        assert urlsplit(driver.current_url).path == "/pages/listes/"
        login("owner")
        visit("/pages/modif-listes/?type=duo")
        assert field("Co-propriétaire").tag_name == "input"
        assert not driver.find_elements(By.CSS_SELECTOR, "datalist, select[name='Co-propriétaire']")
        assert "reader@example.invalid" not in driver.page_source and "second@example.invalid" not in driver.page_source
        visit("/pages/modif-idees/?idee=2")
        assert field("delete").is_displayed()
        field("Achat").click()
        submit(field("Nom"))
        assert len(mail("messages")["messages"]) == 1, "The owner's HTTP request sent a reservation email"
        subprocess.run(["php", "tools/mail/retry.php"], check=True, capture_output=True)
        messages = mail("messages")["messages"]
        assert len(messages) == 2
        cancelled = mail("message/"+messages[0]["ID"])
        assert [x["Address"] for x in cancelled["To"]] == ["reader@example.invalid"]
        assert not cancelled.get("Cc") and not cancelled.get("Bcc")
        login("admin")
        visit("/pages/admin/")
        check_form_layout()
        check_remaining_layout("main")
        tab_to("select[name='Comptes[]']")
        field("Comptes[]").send_keys(Keys.ARROW_DOWN)
        assert any(option.is_selected() and option.get_attribute("value") != "tous"
                   for option in Select(field("Comptes[]")).options)
        # Invalid selection must retain form, escaped content, context and accessible focus.
        field("Titre").send_keys("Test administratif")
        field("Message").send_keys("Brouillon &lt;test&gt;")
        recipients = Select(field("Comptes[]"))
        recipients.deselect_all()
        recipients.select_by_value("tous")
        recipients.select_by_value("2")
        submit(field("Titre"))
        assert "Vérifiez les destinataires" in body()
        assert field("Titre").get_attribute("value") == "Test administratif"
        assert field("Message").get_attribute("value") == "Brouillon &lt;test&gt;"
        assert len(Select(field("Comptes[]")).all_selected_options) == 2
        assert driver.execute_script("return document.activeElement.id") == "erreur-admin"
        check_form_layout()
        field("Titre").clear()
        field("Message").clear()
        field("Titre").send_keys("Test administratif")
        text_plain = "Été &copy; &amp; <strong>Message</strong>"
        # Chromium WebDriver send_keys does not accept non-BMP characters.
        driver.execute_script("arguments[0].value = arguments[1]", field("Message"), text_plain + " 🎁")
        recipients = Select(field("Comptes[]"))
        recipients.deselect_all()  # "Tous les comptes" is selected by default.
        recipients.select_by_value("3")
        recipients.select_by_value("6")
        subprocess.run(["php", "tools/local/lot2.php", "retire-recipient"], check=True, capture_output=True)
        try:
            for _ in range(2):
                submit(field("Titre"))
                assert "Un destinataire est indisponible" in body()
                assert {option.get_attribute("value") for option in Select(field("Comptes[]")).all_selected_options} == {"3", "6"}
                assert len(mail("messages")["messages"]) == 2
            Select(field("Comptes[]")).deselect_by_value("6")
            submit(field("Titre"))
        finally:
            subprocess.run(["php", "tools/local/lot2.php", "restore-recipient"], check=True, capture_output=True)
        assert "Notifications enregistrées." in body()
        assert "mis en attente" in body()
        assert len(mail("messages")["messages"]) == 2, "HTTP admin a atteint le transport"
        subprocess.run(["php", "tools/mail/retry.php"], check=True, capture_output=True)
        messages = mail("messages")["messages"]
        assert len(messages) == 3
        admin_mail = mail("message/"+messages[0]["ID"])
        assert [x["Address"] for x in admin_mail["To"]] == ["second@example.invalid"]
        assert [x["Address"] for x in admin_mail["Bcc"]] == ["admin@example.invalid"]
        assert "Été &amp;copy; &amp;amp; &lt;strong&gt;Message&lt;/strong&gt; 🎁" in admin_mail["HTML"]
        login("second")
        visit("/pages/compte/")
        assert text_plain + " 🎁" in driver.find_element(By.CSS_SELECTOR, ".notification .toast-body p").text
        driver.execute_cdp_cmd("Emulation.setScriptExecutionDisabled", {"value": True})
        visit("/pages/compte/")
        tab_to(".notif-close-btn").send_keys(Keys.ENTER)
        WebDriverWait(driver, 5).until(lambda _: urlsplit(driver.current_url).path == "/pages/listes/")
        assert not driver.find_elements(By.CSS_SELECTOR, ".notification")
        driver.execute_cdp_cmd("Emulation.setScriptExecutionDisabled", {"value": False})
        print("OK moderator/admin roles, reservation mail without copy and administrative Bcc", flush=True)

        driver.delete_all_cookies()
        visit("/pages/inscription/")
        field("Prénom").send_keys("Nouveau")
        field("Nom").send_keys("Compte")
        field("Mail").send_keys("new@example.invalid")
        new_account_password = secrets.token_hex(18)
        field("MDP").send_keys(new_account_password)
        field("CGU").click()
        submit(field("MDP"))
        assert urlsplit(driver.current_url).path == "/pages/listes/"
        login("new", new_account_password)
        print("OK signup and subsequent login on MariaDB", flush=True)

        visit("/pages/compte/")
        field("Prénom").clear()
        field("Prénom").send_keys("Modifie")
        field("MDP").send_keys("wrong-password")
        submit(field("MDP"))
        assert "Mot de passe incorrect" in body()
        assert field("Prénom").get_attribute("value") == "Modifie"
        assert field("MDP").get_attribute("aria-invalid") == "true"
        assert "ErreurMDP" in field("MDP").get_attribute("aria-describedby")
        assert "mot de passe actuel" in driver.find_element(By.ID, "ErreurMDP").text
        assert not field("MDP").get_attribute("value")
        assert driver.switch_to.active_element.get_attribute("id") == "erreur-compte"
        check_identity_layout()
        field("Prénom").clear()
        field("Prénom").send_keys("Modifie")
        field("Mail").clear()
        field("Mail").send_keys("modified@example.invalid")
        field("MDP").send_keys(new_account_password)
        changed_password = secrets.token_hex(18)
        field("NewMDP").send_keys(changed_password)
        submit(field("MDP"))
        assert "Vos informations ont bien été modifiées." in body()
        assert field("Prénom").get_attribute("value") == "Modifie"
        check_identity_layout()
        login("modified", changed_password)
        print("OK profile password check, update and new login on MariaDB", flush=True)

        visit("/pages/modif-listes/?type=solo")
        field("Nom").send_keys("Liste de verification &copy;")
        Select(field("Partage")).select_by_value("prive")
        submit(field("Nom"))
        assert urlsplit(driver.current_url).path == "/pages/idees/"
        assert "Liste de verification" in body()
        list_query = urlsplit(driver.current_url).query
        visit("/pages/listes/")
        assert "Liste de verification" in body()
        visit("/pages/modif-listes/?" + list_query)
        field("Nom").clear()
        field("cancel").click()
        WebDriverWait(driver, 10).until(lambda _: urlsplit(driver.current_url).path == "/pages/idees/")
        visit("/pages/modif-listes/?" + list_query)
        assert field("Nom").get_attribute("value") == "Liste de verification &copy;"
        Select(field("Partage")).select_by_value("limite")
        submit(field("Nom"))
        assert "Liste de verification &copy;" in body()
        visit("/pages/modif-listes/?" + list_query)
        field("share_email").send_keys("reader@example.invalid")
        submit(field("share_email"))
        assert "Demande traitée." in body()
        login("reader")
        visit("/pages/idees/?" + list_query)
        assert "Liste de verification" in body()
        print("OK list creation, visibility transition and reader sharing on MariaDB", flush=True)

        login("modified", changed_password)
        visit("/pages/modif-listes/?" + list_query)
        check_form_layout()
        tab_to(".management-page input[name='Nom']")
        field("share_email").send_keys("unknown@example.invalid")
        submit(field("share_email"))
        assert "Demande traitée." in body()
        assert field("share_email").get_attribute("value") == ""
        field("share_email").clear()
        field("share_email").send_keys("moderator@example.invalid")
        submit(field("share_email"))
        assert "Demande traitée." in body()
        row = driver.find_element(By.XPATH, "//tr[th[contains(., 'Moderator Fixture')]]")
        Select(row.find_element(By.NAME, "new_droit")).select_by_value("moderateur")
        role_button = row.find_element(By.NAME, "new_droit_auth_id")
        driver.execute_script("arguments[0].scrollIntoView({block:'center',behavior:'instant'})", role_button)
        role_button.click()
        WebDriverWait(driver, 10).until(EC.staleness_of(role_button))
        saved = driver.find_element(By.XPATH, "//tr[th[contains(., 'Moderator Fixture')]]//select")
        assert Select(saved).first_selected_option.get_attribute("value") == "moderateur"
        for visibility in ("public", "limite"):
            Select(field("Partage")).select_by_value(visibility)
            submit(field("Nom"))
            visit("/pages/modif-listes/?" + list_query)
            assert Select(field("Partage")).first_selected_option.get_attribute("value") == visibility

        login("moderator")
        visit("/pages/modif-idees/?" + list_query)
        check_form_layout()
        field("Nom").send_keys("Idée de vérification")
        field("AchatFrom").click()
        field("Lien").send_keys("https://user@example.invalid/")
        field("Commentaire").send_keys("Conservé après erreur")
        submit(field("Nom"))
        assert "Informations invalides" in body()
        assert field("Nom").get_attribute("value") == "Idée de vérification"
        assert field("Commentaire").get_attribute("value") == "Conservé après erreur"
        assert field("AchatFrom").is_selected()
        assert field("Lien").get_attribute("aria-invalid") == "true"
        assert driver.switch_to.active_element == field("Lien")
        field("Lien").clear()
        submit(field("Nom"))
        idea_link = driver.find_element(By.CSS_SELECTOR, ".idea-card a[href*='modif-idees']").get_attribute("href")
        idea_path = urlsplit(idea_link).path + "?" + urlsplit(idea_link).query
        visit(idea_path)
        assert field("AchatFrom").is_selected() and not driver.find_elements(By.NAME, "delete")
        field("Commentaire").clear()
        field("Commentaire").send_keys("Modifiée")
        submit(field("Nom"))
        login("reader")
        visit(idea_path)
        assert urlsplit(driver.current_url).path == "/pages/erreur/403.php"
        login("modified", changed_password)
        visit(idea_path)
        assert "réserv" not in driver.find_element(By.ID, "main-content").text.lower()
        check_form_layout()
        field("Nom").clear()
        field("Nom").send_keys("Brouillon idée")
        field("Prix").send_keys("x" * 256)
        submit(field("Nom"))
        assert field("Nom").get_attribute("value") == "Brouillon idée"
        delete = tab_to(".management-page button[name='delete']")
        delete.send_keys(Keys.ENTER)
        dialog = driver.find_element(By.ID, "management-confirm")
        assert dialog.is_displayed() and "Idée de vérification" in dialog.text
        assert driver.switch_to.active_element == dialog.find_element(By.CSS_SELECTOR, "[data-confirm-cancel]")
        check_dialog_layout(dialog)
        driver.switch_to.active_element.send_keys(Keys.TAB)
        assert driver.switch_to.active_element == dialog.find_element(By.CSS_SELECTOR, "[data-confirm-accept]")
        driver.switch_to.active_element.send_keys(Keys.SHIFT, Keys.TAB)
        assert driver.switch_to.active_element == dialog.find_element(By.CSS_SELECTOR, "[data-confirm-cancel]")
        driver.switch_to.active_element.send_keys(Keys.ESCAPE)
        assert not dialog.is_displayed() and driver.switch_to.active_element == delete
        delete.send_keys(Keys.ENTER)
        dialog.find_element(By.CSS_SELECTOR, "[data-confirm-cancel]").click()
        assert not dialog.is_displayed() and driver.switch_to.active_element == delete
        assert field("Nom").get_attribute("value") == "Brouillon idée"
        driver.execute_cdp_cmd("Emulation.setScriptExecutionDisabled", {"value": True})
        visit(idea_path)
        assert not driver.find_element(By.CSS_SELECTOR, ".confirmation-js[name='delete']").is_displayed()
        details = driver.find_element(By.CSS_SELECTOR, ".confirmation-fallback")
        summary = details.find_element(By.TAG_NAME, "summary")
        summary.send_keys(Keys.ENTER)
        assert details.get_attribute("open") == "true"
        summary.send_keys(Keys.TAB)
        assert driver.switch_to.active_element == details.find_element(By.CSS_SELECTOR, "button[name='delete']")
        driver.switch_to.active_element.send_keys(Keys.ENTER)
        WebDriverWait(driver, 10).until(lambda _: urlsplit(driver.current_url).path == "/pages/idees/")
        assert "Idée de vérification" not in body()
        driver.execute_cdp_cmd("Emulation.setScriptExecutionDisabled", {"value": False})

        visit("/pages/modif-listes/?" + list_query)
        row = driver.find_element(By.XPATH, "//tr[th[contains(., 'Reader Fixture')]]")
        remove = row.find_element(By.NAME, "share_delete")
        driver.execute_script("arguments[0].scrollIntoView({block:'center',behavior:'instant'})", remove)
        remove.click()
        dialog = driver.find_element(By.ID, "management-confirm")
        assert "Reader Fixture" in dialog.text
        dialog.find_element(By.CSS_SELECTOR, "[data-confirm-cancel]").click()
        assert driver.switch_to.active_element == remove
        driver.execute_cdp_cmd("Emulation.setScriptExecutionDisabled", {"value": True})
        visit("/pages/modif-listes/?" + list_query)
        row = driver.find_element(By.XPATH, "//tr[th[contains(., 'Reader Fixture')]]")
        assert not row.find_element(By.CSS_SELECTOR, ".confirmation-js").is_displayed()
        details = row.find_element(By.CSS_SELECTOR, ".confirmation-fallback")
        summary = details.find_element(By.TAG_NAME, "summary")
        summary.send_keys(Keys.ENTER)
        summary.send_keys(Keys.TAB)
        confirmation = details.find_element(By.CSS_SELECTOR, "button[name='share_delete']")
        assert driver.switch_to.active_element == confirmation
        driver.execute_script("arguments[0].scrollIntoView({block:'center',behavior:'instant'})", confirmation)
        confirmation.click()
        WebDriverWait(driver, 10).until(lambda _: not driver.find_elements(By.XPATH, "//tr[th[contains(., 'Reader Fixture')]]"))
        driver.execute_cdp_cmd("Emulation.setScriptExecutionDisabled", {"value": False})
        Select(field("Partage")).select_by_value("prive")
        submit(field("Nom"))
        login("moderator")
        visit("/pages/idees/?" + list_query)
        assert urlsplit(driver.current_url).path == "/pages/erreur/404.php"

        login("modified", changed_password)
        visit("/pages/modif-listes/?" + list_query)
        field("Nom").clear()
        driver.execute_script("arguments[0].form.noValidate = true", field("Nom"))
        submit(field("Nom"))
        assert field("Nom").get_attribute("value") == ""
        driver.find_element(By.CSS_SELECTOR, "button.confirmation-js[name='delete']").click()
        assert "Liste de verification &copy;" in driver.find_element(By.ID, "management-confirm").text
        driver.find_element(By.CSS_SELECTOR, "#management-confirm [data-confirm-accept]").click()
        WebDriverWait(driver, 10).until(lambda _: urlsplit(driver.current_url).path == "/pages/listes/")
        assert "Liste de verification &copy;" not in body()
        visit("/pages/modif-listes/?type=duo")
        assert "Créer une liste en duo" in body()
        field("Nom").send_keys("   ")
        Select(field("Partage")).select_by_value("limite")
        field("Co-propriétaire").send_keys("second@example.invalid")
        submit(field("Nom"))
        assert "Saisissez un nom de liste valide" in body()
        assert field("Nom").get_attribute("value") == "   "
        assert field("Nom").get_attribute("aria-invalid") == "true"
        assert driver.switch_to.active_element == field("Nom")
        assert Select(field("Partage")).first_selected_option.get_attribute("value") == "limite"
        assert field("Co-propriétaire").get_attribute("value") == "second@example.invalid"
        field("Nom").clear()
        field("Nom").send_keys("Liste duo vérification")
        submit(field("Nom"))
        duo_query = urlsplit(driver.current_url).query
        login("second")
        visit("/pages/modif-listes/?" + duo_query)
        assert field("Nom").get_attribute("value") == "Liste duo vérification"
        # Budget is shared with earlier duo/share requests; proxy headers cannot reset it.
        fields = {"_csrf_token": field("_csrf_token").get_attribute("value"),
                  "share": field("save").get_attribute("value"), "share_email": "absent@example.invalid"}
        cookie = driver.get_cookie("PHPSESSID")
        request = Request(ORIGIN + "/pages/modif-listes/?" + duo_query,
                          data=urlencode(fields).encode(),
                          headers={"Cookie": cookie["name"] + "=" + cookie["value"], "X-Forwarded-For": "192.0.2.222"})
        try:
            urlopen(request, context=TLS, timeout=10)
            raise AssertionError("Expected sharing quota refusal")
        except HTTPError as error:
            assert error.code == 429 and error.headers["Retry-After"] == "900"
            html = error.read().decode()
            assert "Trop de demandes" in html and "<main" in html
        field("delete").click()
        dialog = driver.find_element(By.ID, "management-confirm")
        assert "Liste duo vérification" in dialog.text
        dialog.find_element(By.CSS_SELECTOR, "[data-confirm-cancel]").click()
        assert field("Nom").get_attribute("value") == "Liste duo vérification"
        field("delete").click()
        dialog.find_element(By.CSS_SELECTOR, "[data-confirm-accept]").click()
        WebDriverWait(driver, 10).until(lambda _: urlsplit(driver.current_url).path == "/pages/listes/")
        assert "Liste duo vérification" not in body()
        print("OK forms: responsive, contrast, keyboard, errors, sharing, roles, duo and deletion", flush=True)
    finally:
        driver.quit()

if __name__ == "__main__":
    run(layout_only=sys.argv[1:] == ["--read-layout"], edit_layout=sys.argv[1:] == ["--edit-layout"],
        identity_layout=sys.argv[1:] == ["--identity-layout"])
