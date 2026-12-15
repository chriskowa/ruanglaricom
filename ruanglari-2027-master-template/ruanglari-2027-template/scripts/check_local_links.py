#!/usr/bin/env python3
"""Check local href/src references in the RuangLari static HTML prototype."""
from pathlib import Path
from html.parser import HTMLParser
from urllib.parse import urlparse, unquote
import sys

ROOT = Path(__file__).resolve().parents[1]
ATTRS = {"href", "src", "poster"}

class RefParser(HTMLParser):
    def __init__(self):
        super().__init__()
        self.refs = []
    def handle_starttag(self, tag, attrs):
        for key, value in attrs:
            if key in ATTRS and value:
                self.refs.append((tag, key, value))

def is_external(value):
    parsed = urlparse(value)
    return bool(parsed.scheme or parsed.netloc) or value.startswith(("#", "data:", "mailto:", "tel:", "javascript:"))

errors = []
for html in ROOT.rglob("*.html"):
    if "references/miles-beyond-challenge" in html.as_posix():
        continue
    parser = RefParser()
    parser.feed(html.read_text(encoding="utf-8", errors="replace"))
    for tag, attr, value in parser.refs:
        if is_external(value):
            continue
        path = unquote(value.split("#", 1)[0].split("?", 1)[0])
        if not path:
            continue
        target = (html.parent / path).resolve()
        try:
            target.relative_to(ROOT.resolve())
        except ValueError:
            errors.append((html.relative_to(ROOT), value, "path escapes project root"))
            continue
        if not target.exists():
            errors.append((html.relative_to(ROOT), value, "target not found"))

if errors:
    print("Broken local references:")
    for page, ref, reason in errors:
        print(f"- {page}: {ref} ({reason})")
    sys.exit(1)
print("All local href/src/poster references resolve.")
