"""Browser checks against the seeded YourBarang test database."""

from contextlib import closing
from pathlib import Path
import sys

from playwright.sync_api import expect, sync_playwright

BASE = sys.argv[1].rstrip("/")
PHOTO = Path("database/seeders/demo/item-02.jpg").resolve()


def fits_viewport(page):
    assert page.locator("html").evaluate("(root) => root.scrollWidth <= window.innerWidth"), "Horizontal overflow"


def check_search(browser, width):
    with closing(browser.new_context(viewport={"width": width, "height": 900}, has_touch=width < 600)) as context:
        page = context.new_page()
        page.goto(f"{BASE}/?area_id=2")
        trigger = page.get_by_role("button", name="Cari lewat foto")
        expect(trigger).to_be_visible()
        fits_viewport(page)

        page.get_by_role("searchbox").fill("Dompet")
        trigger.focus()
        page.keyboard.press("Enter")
        dialog = page.get_by_role("dialog", name="Cari lewat foto")
        expect(dialog).to_be_visible()
        fits_viewport(page)
        page.keyboard.press("Escape")
        expect(dialog).not_to_be_visible()
        expect(trigger).to_be_focused()
        trigger.click()
        dialog.get_by_label("Pilih Foto").set_input_files(PHOTO)
        expect(dialog.get_by_alt_text("Pratinjau foto yang dipilih")).to_be_visible()
        dialog.get_by_role("button", name="Cari", exact=True).click()

        expect(page.get_by_text("Pencarian foto aktif", exact=True)).to_be_visible()
        expect(page.locator(".report-card").first).to_contain_text("Botol biru temuan")
        expect(page.get_by_role("searchbox")).to_have_count(0)
        fits_viewport(page)
        page.get_by_role("button", name="Hapus Foto").click()
        expect(page.get_by_role("searchbox")).to_have_value("Dompet")
        expect(page.locator(".report-card")).to_have_count(1)
        expect(page.locator(".report-card").first).to_contain_text("Dompet hitam temuan")
        print(f"Photo search and restored text search passed at {width}px.")


def check_suggestions(browser):
    with closing(browser.new_context(viewport={"width": 360, "height": 800}, has_touch=True)) as context:
        page = context.new_page()
        page.goto(f"{BASE}/masuk")
        page.get_by_label("Email").fill("seeker@example.test")
        page.get_by_label("Kata sandi").fill("local-browser-pass")
        page.get_by_role("button", name="Masuk", exact=True).click()
        page.get_by_role("link", name="Saran", exact=True).click()
        panel = page.get_by_role("region", name="Saran Pasangan")
        expect(panel.get_by_text("Botol biru temuan")).to_be_visible()
        expect(panel.get_by_text("Area sama, selisih 1 hari", exact=False)).to_be_visible()
        panel.get_by_role("link", name="Kemiripan").click()
        expect(panel.get_by_text("Dibandingkan lewat teks")).to_be_visible()
        expect(page.get_by_text("Saran laporan baru")).to_be_visible()
        fits_viewport(page)
        print("Matching suggestions and notification passed at 360px.")


def check_no_javascript(browser):
    with closing(browser.new_context(java_script_enabled=False, viewport={"width": 360, "height": 800})) as context:
        page = context.new_page()
        page.goto(f"{BASE}/")
        page.locator("#photo-search-fallback summary").click()
        page.get_by_label("Pilih Foto").set_input_files(PHOTO)
        page.locator("#photo-search-form").get_by_role("button", name="Cari", exact=True).click()
        expect(page.locator(".report-card").first).to_contain_text("Botol biru temuan")
        print("Photo search passed without JavaScript.")


with sync_playwright() as playwright:
    browser = playwright.chromium.launch()
    for width in (360, 1280):
        check_search(browser, width)
    check_suggestions(browser)
    check_no_javascript(browser)
    browser.close()
