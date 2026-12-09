from playwright.sync_api import sync_playwright

with sync_playwright() as p:
    browser = p.chromium.launch(headless=True)
    page = browser.new_page(viewport={"width": 1440, "height": 900})
    page.goto("https://dogtrainings.wpenginepowered.com/annapolis", wait_until="domcontentloaded", timeout=60000)
    page.wait_for_timeout(5000)
    info = page.evaluate(
        """() => {
      const inputs = [...document.querySelectorAll('input,textarea')].map(i => ({
        type: i.type, name: i.name, placeholder: i.placeholder, id: i.id,
        visible: !!(i.offsetParent || i.getClientRects().length),
        value: i.value
      }));
      const buttons = [...document.querySelectorAll('button,input[type=submit]')].map(b => ({
        tag: b.tagName, type: b.type, text: (b.innerText||b.value||'').slice(0,40),
        visible: !!(b.offsetParent || b.getClientRects().length)
      }));
      return {inputs, buttons: buttons.filter(b=>b.visible).slice(0,20)};
    }"""
    )
    print("INPUTS", len(info["inputs"]))
    for i in info["inputs"]:
        print(i)
    print("BUTTONS")
    for b in info["buttons"]:
        print(b)
    # try fill first visible first-name
    fn = page.get_by_placeholder("First name").first
    print("fn count", page.get_by_placeholder("First name").count())
    if page.get_by_placeholder("First name").count():
        fn.scroll_into_view_if_needed()
        fn.fill("DTE")
        page.get_by_placeholder("Last name").first.fill("Test")
        page.get_by_placeholder("Phone number").first.fill("5551234567")
        page.get_by_placeholder("Email").first.fill("md-probe-annapolis@example.invalid")
        page.get_by_placeholder("Zip/postal code").first.fill("21401")
        page.get_by_placeholder("Training Golas?").first.fill("DTE WEBSITE TEST — no follow-up needed")
        # uncheck SMS if checked
        boxes = page.locator("input[type=checkbox]")
        print("checkboxes", boxes.count())
        for i in range(boxes.count()):
            box = boxes.nth(i)
            try:
                if box.is_visible() and box.is_checked():
                    box.uncheck(force=True)
            except Exception as e:
                print("cb", i, e)
        page.get_by_role("button", name="Submit").first.click(force=True)
        page.wait_for_timeout(4000)
        text = page.inner_text("body")
        print("THANK", "Thank you" in text or "successful" in text.lower())
        print("SNIP", text[text.lower().find("thank"):text.lower().find("thank")+120] if "thank" in text.lower() else "no thank")
    browser.close()
