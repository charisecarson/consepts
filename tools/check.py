import re
import sys
from pathlib import Path
from playwright.sync_api import sync_playwright

ROOT = Path(__file__).resolve().parent.parent
CONCEPTS = ROOT / "concepts"
ORIGIN = "http://concept.local"
ALLOWED_HOSTS = ("fonts.googleapis.com", "fonts.gstatic.com")

PROBE = """() => {
  const out = [];
  const vw = innerWidth, vh = innerHeight;
  for (const el of [document.documentElement, document.body]) {
    const s = getComputedStyle(el);
    if ([s.overflow, s.overflowX, s.overflowY].includes('hidden')) out.push('overflow:hidden на ' + el.tagName.toLowerCase());
  }
  if (document.documentElement.scrollWidth > vw + 1) out.push('горизонтальная прокрутка: ' + document.documentElement.scrollWidth + 'px');
  for (const el of document.querySelectorAll('body *')) {
    const s = getComputedStyle(el);
    const z = parseInt(s.zIndex, 10);
    const name = el.tagName.toLowerCase() + (el.id ? '#' + el.id : '') + (el.classList[0] ? '.' + el.classList[0] : '');
    if (z > 1000) out.push('z-index ' + z + ': ' + name);
    if (s.position === 'fixed' && s.display !== 'none' && s.visibility !== 'hidden') {
      const r = el.getBoundingClientRect();
      if (r.width && r.height && r.right > vw * 0.6 && r.bottom > vh * 0.6 && r.top > vh * 0.3) out.push('fixed в правом нижнем углу: ' + name);
    }
  }
  return out;
}"""


def static_checks(html, slug):
    out = []
    if re.search(r"<title\b", html, re.I):
        out.append("есть <title>")
    for m in re.finditer(r"<a\b[^>]*\bhref\s*=\s*[\"']([^\"']*)", html, re.I):
        if not m.group(1).startswith("#"):
            out.append("ссылка не на якорь: " + m.group(1))
    for m in re.finditer(r"<form\b[^>]*>", html, re.I):
        if re.search(r"\baction\s*=|method\s*=\s*[\"']?post", m.group(0), re.I):
            out.append("форма с отправкой: " + m.group(0))
    for m in re.finditer(r"(?:src|srcset|poster)\s*=\s*[\"']([^\"']+)|url\(\s*[\"']?([^\"')]+)", html, re.I):
        url = (m.group(1) or m.group(2)).strip()
        if url.startswith(("data:", "#")) or any(h in url for h in ALLOWED_HOSTS):
            continue
        if not url.startswith(f"/wp-content/concepts/{slug}/"):
            out.append("путь к файлу не /wp-content/concepts/<slug>/: " + url)
    if re.search(r"prefers-reduced-motion", html, re.I):
        out.append("есть prefers-reduced-motion")
    if re.search(r"<marquee\b", html, re.I):
        out.append("бегущая строка <marquee>")
    if re.search(r":hover[^{]*\{[^}]*transform", html, re.I):
        out.append("transform при :hover")
    if re.search(r"<!--", html):
        out.append("комментарий в HTML")
    return out


def route(route_obj):
    url = route_obj.request.url
    if url.startswith(ORIGIN + "/wp-content/concepts/"):
        path = CONCEPTS / url[len(ORIGIN + "/wp-content/concepts/"):].split("?")[0]
        if path.is_file():
            return route_obj.fulfill(path=str(path))
        return route_obj.fulfill(status=404, body="")
    if any(h in url for h in ALLOWED_HOSTS):
        return route_obj.continue_()
    return route_obj.abort()


def main(slug):
    file = CONCEPTS / f"{slug}.html"
    html = file.read_text(encoding="utf-8")
    problems = static_checks(html, slug)
    shots = CONCEPTS / slug / "_check"
    shots.mkdir(parents=True, exist_ok=True)
    missing, errors = set(), []
    with sync_playwright() as p:
        browser = p.chromium.launch()
        for width, height in ((375, 812), (1440, 900)):
            page = browser.new_page(viewport={"width": width, "height": height})
            page.route("**/*", route)
            page.on("pageerror", lambda e: errors.append(str(e)))
            page.on("response", lambda r: r.status == 404 and missing.add(r.url))
            page.goto(f"{ORIGIN}/wp-content/concepts/{slug}.html", wait_until="load")
            page.wait_for_timeout(800)
            problems += [f"{width}px: {x}" for x in page.evaluate(PROBE)]
            page.screenshot(path=str(shots / f"{width}.png"), full_page=True)
            page.close()
        browser.close()
    problems += ["нет файла: " + u for u in sorted(missing)]
    problems += ["ошибка JS: " + e for e in dict.fromkeys(errors)]
    print("\n".join(dict.fromkeys(problems)) or "OK")
    print(f"скриншоты: {shots}")
    return 1 if problems else 0


if __name__ == "__main__":
    sys.exit(main(sys.argv[1]))
