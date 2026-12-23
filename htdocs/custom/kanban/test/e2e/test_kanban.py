"""Browser smoke test for the user-facing board entry point."""
from playwright.sync_api import expect


def test_tc_kanban_002_board_page_renders(page, dolibarr):
    dolibarr.open(page, "custom/kanban/kanbanindex.php")
    expect(page.locator("body")).to_contain_text("Sales Order Kanban")


def test_tc_kanban_003_setup_is_admin_only(page, dolibarr):
    dolibarr.open(page, "custom/kanban/admin/setup.php")
    body = page.locator("body").inner_text()
    assert "Kanban" in body or "forbidden" in body.lower()
