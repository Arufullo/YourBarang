"""Browser checks against the seeded YourBarang test database."""

from contextlib import closing
from pathlib import Path
import sys
from urllib.parse import parse_qs, urlsplit

from playwright.sync_api import expect, sync_playwright

BASE = sys.argv[1].rstrip("/")
PHOTO = Path("database/seeders/demo/item-02.jpg").resolve()
SCREENSHOTS = Path(sys.argv[2]) if len(sys.argv) > 2 else None


def fits_viewport(page):
    assert page.locator("html").evaluate("(root) => root.scrollWidth <= window.innerWidth"), "Horizontal overflow"


def screenshot(page, name):
    if SCREENSHOTS:
        SCREENSHOTS.mkdir(parents=True, exist_ok=True)
        page.wait_for_function("""() => [...document.querySelectorAll('.photo-frame img')].every(image => {
            const box = image.getBoundingClientRect();
            return box.top >= window.innerHeight || box.bottom <= 0 || (image.complete && image.naturalWidth > 0);
        })""")
        page.screenshot(path=SCREENSHOTS / f"{name}.png", animations="disabled")



def check_detail_return(page, card, title, label, capture=None):
    original_query = parse_qs(urlsplit(page.url).query)
    card_id = card.get_attribute("id")
    assert card_id, "Report card requires a return anchor"
    card.click()
    expect(page.get_by_role("heading", name=title, exact=True)).to_be_visible()
    expect(page.get_by_role("heading", name="Deskripsi")).to_be_visible()
    fits_viewport(page)
    if capture:
        screenshot(page, capture)
    page.get_by_role("link", name=label, exact=True).click()
    returned = urlsplit(page.url)
    assert returned.fragment == card_id, f"Expected return anchor {card_id}, got {returned.fragment}"
    assert parse_qs(returned.query) == original_query, "Return navigation should preserve query parameters"
    expect(page.locator(f"#{card_id}")).to_be_in_viewport()


def check_search(browser, width, height, touch=False, mobile=False, capture=False):
    with closing(browser.new_context(
        viewport={"width": width, "height": height}, has_touch=touch, is_mobile=mobile
    )) as context:
        page = context.new_page()
        page.goto(f"{BASE}/?area_id=2")
        trigger = page.get_by_role("button", name="Cari lewat foto")
        expect(trigger).to_be_visible()
        fits_viewport(page)
        if capture:
            screenshot(page, f"beranda-{width}")

        filters = page.locator("#report-filters summary")
        area = page.get_by_label("Area", exact=True)
        expect(area).not_to_be_visible()
        expect(filters).to_contain_text("1 aktif")
        filters.click()
        expect(area).to_have_value("2")
        fits_viewport(page)
        filters.click()

        page.get_by_role("searchbox").fill("Dompet")
        trigger.focus()
        page.keyboard.press("Enter")
        dialog = page.get_by_role("dialog", name="Cari lewat foto")
        expect(dialog).to_be_visible()
        upload = dialog.get_by_label("Pilih Foto")
        expect(upload).to_be_focused()
        fits_viewport(page)
        if width < 575:
            page.wait_for_function("document.querySelector('#photo-dialog').getAnimations().every(a => a.playState === 'finished')")
            box = dialog.bounding_box()
            assert box and abs(box["y"] + box["height"] - page.viewport_size["height"]) < 2, "Photo dialog should sit at the bottom on narrow screens"
        page.keyboard.press("Escape")
        expect(dialog).not_to_be_visible()
        expect(trigger).to_be_focused()

        trigger.click()
        submit = dialog.get_by_role("button", name="Cari", exact=True)
        expect(submit).to_be_disabled()
        upload.set_input_files({"name": "salah.txt", "mimeType": "text/plain", "buffer": b"dummy"})
        expect(dialog.get_by_role("alert")).to_contain_text("Maksimal 5 MB", ignore_case=True)
        expect(upload).to_have_attribute("aria-invalid", "true")
        expect(submit).to_be_disabled()

        upload.set_input_files(PHOTO)
        expect(dialog.get_by_alt_text("Pratinjau foto yang dipilih")).to_be_visible()
        expect(dialog.get_by_text("item-02.jpg", exact=True)).to_be_visible()
        expect(dialog.get_by_label("Ganti pilihan")).not_to_have_attribute("aria-invalid", "true")
        expect(submit).to_be_enabled()
        if capture or mobile:
            dialog.get_by_text("Tambah hingga 2 foto (opsional)", exact=True).click()
            detail = dialog.get_by_label("Foto ciri khas", exact=True)
            detail.set_input_files(PHOTO)
            expect(dialog.get_by_alt_text("Pratinjau foto ciri khas")).to_be_visible()
            dialog.get_by_role("button", name="Hapus foto ciri khas").click()
            expect(detail).to_be_focused()
            expect(dialog.get_by_alt_text("Pratinjau foto ciri khas")).not_to_be_visible()
            detail.set_input_files(PHOTO)
            expect(dialog.get_by_alt_text("Pratinjau foto ciri khas")).to_be_visible()
            fits_viewport(page)
        if capture:
            screenshot(page, f"pratinjau-foto-{width}")
        submit.click()

        expect(page.get_by_text("Pencarian foto aktif", exact=True)).to_be_visible()
        expect(page.locator(".photo-search-selection")).to_contain_text("2 foto" if capture or mobile else "1 foto")
        expect(page.locator(".report-card").first).to_contain_text("Botol biru temuan")
        expect(page.get_by_role("searchbox")).to_have_count(0)
        check_detail_return(
            page, page.locator(".report-card").first, "Botol biru temuan",
            "Kembali ke hasil pencarian", f"detail-laporan-{width}" if capture else None,
        )
        expect(page.get_by_text("Pencarian foto aktif", exact=True)).to_be_visible()
        remove = page.get_by_role("link", name="Hapus filter Kantin")
        assert remove.bounding_box()["height"] >= 44, "The filter chip needs a full touch target"
        if capture:
            screenshot(page, f"hasil-foto-{width}")
        remove.click()
        expect(remove).to_have_count(0)
        expect(page.get_by_text("Pencarian foto aktif", exact=True)).to_be_visible()
        fits_viewport(page)

        page.get_by_role("button", name="Hapus Foto").click()
        expect(page.get_by_role("searchbox")).to_have_value("Dompet")
        expect(page.locator(".report-card")).to_have_count(1)
        expect(page.locator(".report-card").first).to_contain_text("Dompet hitam temuan")
        check_detail_return(page, page.locator(".report-card").first, "Dompet hitam temuan", "Kembali ke hasil pencarian")
        expect(page.get_by_role("searchbox")).to_have_value("Dompet")
        print(f"Search, filter controls and detail return passed on {browser.browser_type.name} at {width}x{height}.")


def check_suggestions(browser, width, capture=False):
    with closing(browser.new_context(viewport={"width": width, "height": 860}, has_touch=width < 600)) as context:
        page = context.new_page()
        page.goto(f"{BASE}/masuk")
        page.get_by_label("Email").fill("seeker@example.test")
        page.get_by_label("Kata sandi", exact=True).fill("local-browser-pass")
        page.get_by_role("button", name="Masuk", exact=True).click()
        panel = page.get_by_role("region", name="Saran Pasangan")
        reports = page.get_by_role("heading", name="Laporan Saya")
        assert panel.bounding_box()["y"] < reports.bounding_box()["y"], "Suggestions should be reachable before the report list"
        expect(panel.get_by_role("heading", name="Botol biru temuan", exact=True)).to_be_visible()
        expect(panel.get_by_text("Area sama, selisih 1 hari", exact=False)).to_be_visible()
        order = panel.get_by_role("link", name="Kemiripan")
        order.click()
        expect(order).to_have_attribute("aria-current", "true")
        expect(panel.get_by_text("Kata yang sama", exact=False).first).to_be_visible()
        expect(page.get_by_text("Saran pasangan laporan di area sama")).to_be_visible()
        fits_viewport(page)
        if capture:
            screenshot(page, f"saran-pasangan-{width}")
        navigation = page.get_by_role("navigation", name="Bagian Aktivitas Saya")
        shortcut_tops = navigation.evaluate(
            "(nav) => [...nav.querySelectorAll('a')].map(link => link.getBoundingClientRect().top)"
        )
        assert max(shortcut_tops) - min(shortcut_tops) < 1, f"Dashboard shortcuts span multiple rows: {shortcut_tops}"
        check_detail_return(
            page, panel.locator(".match-item").first, "Botol biru temuan", "Kembali ke saran pasangan",
        )
        expect(order).to_have_attribute("aria-current", "true")
        navigation.get_by_role("link", name="Pesan", exact=True).click()
        expect(page.get_by_role("heading", name="Pesan", exact=True)).to_be_focused()
        navigation.get_by_role("link", name="Laporan", exact=True).click()
        expect(reports).to_be_focused()
        panel.get_by_role("link", name="Hubungi pelapor").first.click()
        expect(page.get_by_role("heading", name="Pesan Privat")).to_be_visible()
        expect(page.locator("[data-live-chat]")).to_be_visible()
        fits_viewport(page)
        if capture:
            screenshot(page, f"pesan-privat-{width}")
        print(f"Suggestions, section navigation and live chat entry passed at {width}px.")


def check_no_javascript(browser):
    with closing(browser.new_context(java_script_enabled=False, viewport={"width": 360, "height": 800})) as context:
        page = context.new_page()
        page.goto(f"{BASE}/")
        tabs = page.get_by_role("navigation", name="Navigasi bawah")
        expect(tabs.get_by_role("link", name="Jelajah")).to_have_attribute("aria-current", "page")
        page.locator("#photo-search-fallback > summary").click()
        page.get_by_label("Pilih Foto").set_input_files(PHOTO)
        page.get_by_text("Tambah hingga 2 foto (opsional)", exact=True).click()
        page.get_by_label("Foto sudut lain", exact=True).set_input_files(PHOTO)
        page.locator("#photo-search-form").get_by_role("button", name="Cari", exact=True).click()
        expect(page.locator(".photo-search-selection")).to_contain_text("2 foto")
        expect(page.locator(".report-card").first).to_contain_text("Botol biru temuan")
        check_detail_return(page, page.locator(".report-card").first, "Botol biru temuan", "Kembali ke hasil pencarian")
        expect(page.get_by_text("Pencarian foto aktif", exact=True)).to_be_visible()
        print("Photo search and detail return passed without JavaScript.")


def check_mobile_tabs(browser, reduced_motion):
    with closing(browser.new_context(
        viewport={"width": 320, "height": 640}, has_touch=True, is_mobile=True,
        reduced_motion=reduced_motion,
    )) as context:
        page = context.new_page()
        page.add_init_script("""(() => {
            const animate = Element.prototype.animate;
            window.tabLensMotionCount = 0;
            Element.prototype.animate = function (...args) {
                if (this.classList.contains('mobile-tab-lens')) window.tabLensMotionCount += 1;
                return animate.apply(this, args);
            };
        })();""")
        page.goto(f"{BASE}/")
        tabs = page.get_by_role("navigation", name="Navigasi bawah")
        explore = tabs.get_by_role("link", name="Jelajah")
        found = tabs.get_by_role("link", name="Ketemu")
        expect(page.locator(".desktop-account")).not_to_be_visible()
        expect(explore).to_have_attribute("aria-current", "page")
        assert tabs.get_by_role("link").count() == 5
        for bounds in tabs.get_by_role("link").evaluate_all(
            "(links) => links.map(link => ({width: link.offsetWidth, height: link.offsetHeight}))"
        ):
            assert bounds["width"] >= 44 and bounds["height"] >= 44, "A tab touch target is too small"

        found.tap()
        expect(found).to_have_attribute("aria-current", "page")
        expect(page.get_by_role("heading", name="Barang Ketemu", exact=True)).to_be_visible()
        assert page.evaluate("window.tabLensMotionCount") == (0 if reduced_motion == "reduce" else 1)
        page.go_back()
        expect(explore).to_have_attribute("aria-current", "page")

        tabs.get_by_role("link", name="Lapor").tap()
        expect(page.get_by_role("heading", name="Masuk ke YourBarang")).to_be_visible()
        email = page.get_by_label("Email", exact=True)
        password = page.get_by_label("Kata sandi", exact=True)
        email.fill("seeker@example.test")
        password.fill("local-browser-pass")
        expect(email).to_have_value("seeker@example.test")
        expect(password).to_have_value("local-browser-pass")
        visibility = page.get_by_role("button", name="Tampilkan kata sandi")
        visibility.tap()
        expect(password).to_have_attribute("type", "text")
        visibility.tap()
        expect(password).to_have_attribute("type", "password")
        screenshot(page, f"masuk-{browser.browser_type.name}-320")
        with page.expect_response(lambda response: response.request.method == "POST" and urlsplit(response.url).path == "/masuk") as submitted:
            password.press("Enter")
        assert submitted.value.status == 302, f"Expected login redirect, received HTTP {submitted.value.status}"
        expect(page.get_by_role("heading", name="Buat Laporan", exact=True)).to_be_visible()
        expect(tabs.get_by_role("link", name="Lapor")).to_have_attribute("aria-current", "page")
        screenshot(page, f"buat-laporan-{browser.browser_type.name}-320")
        tabs.get_by_role("link", name="Profil").tap()
        expect(tabs.get_by_role("link", name="Profil")).to_have_attribute("aria-current", "page")
        expect(page.get_by_role("heading", name="Profil Akun", exact=True)).to_be_visible()
        fits_viewport(page)
        screenshot(page, f"profil-{browser.browser_type.name}-320")
        explore.tap()
        page.locator(".report-card").filter(has_text="Botol biru temuan").tap()
        page.get_by_role("link", name="Ajukan Klaim", exact=True).tap()
        expect(page.get_by_role("button", name="Kirim Klaim")).to_be_enabled()
        expect(tabs.get_by_role("link", name="Aktivitas")).to_have_attribute("aria-current", "page")
        fits_viewport(page)
        screenshot(page, f"klaim-{browser.browser_type.name}-320")
        print(f"Mobile tabs, touch targets and back navigation passed on {browser.browser_type.name} with {reduced_motion} motion.")


def check_admin(browser, width):
    with closing(browser.new_context(viewport={"width": width, "height": 800}, has_touch=width < 600)) as context:
        page = context.new_page()
        page.goto(f"{BASE}/admin/akun")
        page.get_by_label("Email", exact=True).fill("admin@example.test")
        page.get_by_label("Kata sandi", exact=True).fill("local-browser-pass")
        page.get_by_role("button", name="Masuk", exact=True).click()
        expect(page.get_by_role("heading", name="Kelola Akun")).to_be_visible()
        navigation = page.get_by_role("navigation", name="Panel admin")
        expect(navigation.get_by_role("link", name="Akun", exact=True)).to_have_attribute("aria-current", "page")
        mobile_tabs = page.get_by_role("navigation", name="Navigasi bawah")
        if width < 768:
            expect(mobile_tabs.get_by_role("link", name="Profil")).to_have_attribute("aria-current", "page")
        else:
            expect(mobile_tabs).not_to_be_visible()
        fits_viewport(page)
        screenshot(page, f"admin-akun-{width}")
        navigation.get_by_role("link", name="Moderasi Forum").click()
        expect(page.get_by_role("heading", name="Moderasi Forum")).to_be_visible()
        fits_viewport(page)
        print(f"Admin and moderation navigation passed at {width}px.")


def check_lens_gesture(browser):
    video_options = {}
    if SCREENSHOTS:
        video_options = {
            "record_video_dir": str(SCREENSHOTS.parent / "yourbarang-motion-recordings"),
            "record_video_size": {"width": 390, "height": 800},
        }
    with closing(browser.new_context(
        viewport={"width": 390, "height": 800}, has_touch=True, is_mobile=True,
        **video_options,
    )) as context:
        page = context.new_page()
        video = page.video
        page.goto(f"{BASE}/")
        tabs = page.get_by_role("navigation", name="Navigasi bawah")
        explore = tabs.get_by_role("link", name="Jelajah")
        found = tabs.get_by_role("link", name="Ketemu")
        origin = explore.bounding_box()
        destination = found.bounding_box()
        start = origin["x"] + origin["width"] / 2
        end = destination["x"] + destination["width"] / 2
        y = origin["y"] + origin["height"] / 2
        session = context.new_cdp_session(page)

        def touch(action, x=None):
            points = [{"x": x, "y": y, "id": 1}] if x is not None else []
            session.send("Input.dispatchTouchEvent", {"type": action, "touchPoints": points})

        touch("touchStart", start)
        touch("touchMove", start + (end - start) * .46)
        expect(tabs).to_have_attribute("data-lens-dragging", "")
        page.wait_for_function("""() => {
            const preview = Number(document.querySelector('.mobile-tabs').style.getPropertyValue('--tab-preview'));
            return preview > 0 && preview < 1;
        }""")
        expect(explore).to_have_attribute("aria-current", "page")
        screenshot(page, "tab-sedang-digeser")
        touch("touchCancel")
        expect(tabs).not_to_have_attribute("data-lens-dragging", "")
        expect(explore).to_have_attribute("aria-current", "page")

        touch("touchStart", start)
        touch("touchMove", start + (end - start) * .46)
        expect(tabs).to_have_attribute("data-lens-dragging", "")
        touch("touchMove", end)
        page.wait_for_function("Number(document.querySelector('.mobile-tabs').style.getPropertyValue('--tab-preview')) > .8")
        touch("touchEnd")
        expect(page.get_by_role("heading", name="Barang Ketemu", exact=True)).to_be_visible()
        expect(found).to_have_attribute("aria-current", "page")
        screenshot(page, "tab-ketemu-setelah-digeser")

    if video and SCREENSHOTS:
        video.save_as(SCREENSHOTS / "geser-tab-bar.webm")
    print("Chromium touch drag, cancellation, and navigation on release passed at 390px.")


with sync_playwright() as playwright:
    with closing(playwright.chromium.launch()) as chromium, closing(playwright.webkit.launch()) as webkit:
        # The guest rate limiter shares a bucket across logins and photo uploads on loopback.
        # Start with login flows, which have a lower limit than uploads.
        check_suggestions(chromium, 360, capture=True)
        check_suggestions(chromium, 1280, capture=True)
        check_mobile_tabs(chromium, "reduce")
        check_admin(chromium, 360)
        check_admin(chromium, 1280)
        check_mobile_tabs(webkit, "no-preference")
        check_lens_gesture(chromium)
        check_search(chromium, 320, 568, touch=True, mobile=True)
        check_search(chromium, 360, 800, touch=True, mobile=True)
        check_search(chromium, 768, 900)
        check_search(chromium, 1280, 900, capture=True)
        check_no_javascript(chromium)
        check_search(webkit, 390, 844, touch=True, mobile=True, capture=True)
