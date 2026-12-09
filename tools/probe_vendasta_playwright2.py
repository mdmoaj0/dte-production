from playwright.sync_api import sync_playwright

with sync_playwright() as p:
    browser = p.chromium.launch(headless=True)
    page = browser.new_page(viewport={"width": 1440, "height": 900})
    page.goto("https://dogtrainings.wpenginepowered.com/annapolis", wait_until="domcontentloaded", timeout=60000)
    page.wait_for_timeout(6000)

    print("frames", len(page.frames))
    for i, fr in enumerate(page.frames):
        print(i, fr.url[:120] if fr.url else "")

    # Inspect first-name locators
    loc = page.get_by_placeholder("First name")
    print("firstname count", loc.count())
    for i in range(loc.count()):
        el = loc.nth(i)
        print("fn", i, "visible", el.is_visible(), "box", el.bounding_box())

    fn = loc.first
    fn.scroll_into_view_if_needed()
    page.wait_for_timeout(500)
    fn.fill("DTE")
    page.get_by_placeholder("Last name").first.fill("Test-annapolis")
    page.get_by_placeholder("Phone number").first.fill("5551234567")
    page.get_by_placeholder("Email").first.fill("md-rollout-annapolis-20261126-01@example.invalid")
    page.get_by_placeholder("Zip/postal code").first.fill("21401")
    page.get_by_placeholder("Training Golas?").first.fill("DTE WEBSITE TEST — no follow-up needed")

    # SMS checkboxes near first form - leave unchecked
    # Find submit near first form via locator nth(0)
    submits = page.get_by_role("button", name="Submit")
    print("submit count", submits.count())
    for i in range(submits.count()):
        s = submits.nth(i)
        print("submit", i, "visible", s.is_visible(), "box", s.bounding_box())

    # Try clicking first visible Submit
    target = None
    for i in range(submits.count()):
        s = submits.nth(i)
        if s.is_visible():
            target = s
            break
    if target:
        target.click(force=True)
        page.wait_for_timeout(6000)

    # Look for success UI
    body = page.inner_text("body")
    for needle in [
        "Thank you",
        "submission was successful",
        "Your submission",
        "successfully",
        "We will be in touch",
        "received your",
    ]:
        print("HAS", needle, needle.lower() in body.lower())

    # Check if form fields cleared / success element
    html_snip = page.evaluate(
        """() => {
      const nodes = [...document.querySelectorAll('*')].filter(e => /thank you|successful|submission/i.test(e.innerText||'') && (e.innerText||'').length < 300);
      return nodes.slice(0,8).map(n => ({tag:n.tagName, cls:n.className, text:(n.innerText||'').slice(0,180)}));
    }"""
    )
    print("NODES", html_snip)

    # Check values still filled?
    vals = []
    for i in range(page.get_by_placeholder("First name").count()):
        try:
            vals.append(page.get_by_placeholder("First name").nth(i).input_value())
        except Exception as e:
            vals.append(str(e))
    print("FN vals after", vals)

    page.screenshot(path="docs/location-matrix-rollout/probe-annapolis-after-submit.png", full_page=False)
    browser.close()
