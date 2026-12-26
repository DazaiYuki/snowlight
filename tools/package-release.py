#!/usr/bin/env python3
"""Package only audited WordPress runtime paths; no source-tree archive."""
import argparse
from datetime import datetime, timedelta
import hashlib
import pathlib
import re
import subprocess
import zipfile
ROOT = pathlib.Path(__file__).resolve().parent.parent
TOP = {
    "404.php", "author.php", "comments.php", "footer.php", "functions.php",
    "header.php", "index.php", "page-archive.php", "page-links.php", "page.php",
    "page-reading.php", "page-showcase.php", "page-editorial.php",
    "searchform.php", "single.php", "style.css", "style.min.css",
    "LICENSE", "README.md", "README.en.md", "README.ja.md", "README.zh-TW.md", "screenshot.png",
}
RUNTIME = TOP | {
    'assets/archives.css',
    'assets/archives.min.css',
    'assets/comment-threads.js',
    'assets/comment-threads.min.js',
    'assets/css-manifest.php',
    'assets/css/admin-ai-manage.css',
    'assets/css/admin-profile-avatar.css',
    'assets/css/admin-settings.css',
    'assets/css/annotations.css',
    'assets/css/annotations.min.css',
    'assets/css/editor.css',
    'assets/css/hero-options.css',
    'assets/css/hero-styles.css',
    'assets/css/hero-styles.min.css',
    'assets/css/palettes.css',
    'assets/css/home-nav.css',
    'assets/css/home-nav.min.css',
    'assets/css/image-viewer.css',
    'assets/css/comment-captcha.css',
    'assets/css/comment-captcha.min.css',
    'assets/css/admin-backup.css',
    'assets/css/image-viewer.min.css',
    'assets/css/showcase.css',
    'assets/css/showcase.min.css',
    'assets/css/site.css',
    'assets/css/site.min.css',
    'assets/js/ai-editor.js',
    'inc/ai-editor.php',
    'assets/js-manifest.php',
    'assets/js/admin-ai-manage.js',
    'assets/js/admin-profile-avatar.js',
    'assets/js/admin-settings.js',
    'assets/js/admin-showcase.js',
    'assets/js/annotations.js',
    'assets/js/annotations.min.js',
    'assets/js/ga4.js',
    'assets/js/ga4.min.js',
    'assets/js/hero-carousel.js',
    'assets/js/hero-carousel.min.js',
    'assets/js/image-viewer.js',
    'assets/js/comment-captcha.js',
    'assets/js/comment-captcha.min.js',
    'assets/js/admin-backup.js',
    'assets/js/image-viewer.min.js',
    'assets/js/reader-count.js',
    'assets/js/reader-count.min.js',
    'assets/load-more.js',
    'assets/load-more.min.js',
    'assets/reading.css',
    'assets/reading.js',
    'assets/reading.listing.min.css',
    'assets/reading.min.css',
    'assets/reading.min.js',
    'assets/reading.singular.min.css',
    'docs/usage.md',
    'inc/admin-settings.php',
    'inc/admin-wordfence.php',
    'inc/settings-backup.php',
    'inc/settings-share.php',
    'inc/login-guard.php',
    'inc/login-captcha.php',
    'inc/login-captcha-ui.php',
    'assets/css/login-captcha.css',
    'assets/js/login-captcha.js',
    'inc/login-design.php',
    'inc/passkey-ui.php',
    'inc/passkeys.php',
    'inc/passkey-wordfence.php',
    'inc/passkey-protocol.php',
    'inc/passkey-store.php',
    'assets/js/passkeys.js',
    'assets/css/passkeys.css',
    'assets/css/login-design.css',
    'inc/vendor-webauthn/Attestation/AttestationObject.php',
    'inc/vendor-webauthn/Attestation/AuthenticatorData.php',
    'inc/vendor-webauthn/Attestation/Format/FormatBase.php',
    'inc/vendor-webauthn/Attestation/Format/None.php',
    'inc/vendor-webauthn/Binary/ByteBuffer.php',
    'inc/vendor-webauthn/CBOR/CborDecoder.php',
    'inc/vendor-webauthn/LICENSE',
    'inc/vendor-webauthn/WebAuthn.php',
    'inc/vendor-webauthn/WebAuthnException.php',
    'inc/comment-captcha.php',
    'inc/click-check.php',
    'assets/js/click-check.js',
    'assets/css/click-check.css',
    'inc/ai-annotations.php',
    'inc/ai-manage.php',
    'inc/ai-secret.php',
    'inc/ai-summary-admin.php',
    'inc/ai-summary.php',
    'inc/author-avatar.php',
    'inc/author-profile.php',
    'inc/avatars.php',
    'inc/comment-device.php',
    'inc/friend-links.php',
    'inc/gallery.php',
    'inc/wallpaper-layout.php',
    'inc/hero-options.php',
    'inc/hero-styles.php',
    'inc/image-viewer.php',
    'inc/legacy-archive-page.php',
    'inc/palettes.php',
    'inc/reader-count.php',
    'inc/showcase.php',
    'inc/static-cdn.php',
    'inc/theme-updates.php',
    'inc/user-avatar-admin.php',
    'languages/en_US.mo',
    'languages/en_US.po',
    'languages/ja.mo',
    'languages/ja.po',
    'languages/snowlight.pot',
    'languages/zh_HK.mo',
    'languages/zh_HK.po',
    'languages/zh_TW.mo',
    'languages/zh_TW.po',
    'user/page-archive.php',
    'user/page-links.php',
    'user/page-timeline.php',
}
parser = argparse.ArgumentParser()
parser.add_argument("--output", default="dist")
parser.add_argument("--tag")
parser.add_argument("--preview", action="store_true")
args = parser.parse_args()
style = (ROOT / "style.css").read_text(encoding="utf-8")
match = re.search(r"^Version:\s*(\S+)\s*$", style, re.M)
assert match, "Missing style.css Version"
version = match[1]
stable = r"(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)"
assert re.fullmatch(stable + (r"(?:-[A-Za-z0-9][A-Za-z0-9.-]*)?" if args.preview else ""), version), "Invalid release version"
assert args.preview or args.tag == "v" + version, "Tag must exactly match stable style.css Version"
names = subprocess.check_output(["git", "ls-files", "-z"], cwd=ROOT).decode("utf-8").split("\0")
output = pathlib.Path(args.output).resolve()
output.mkdir(parents=True, exist_ok=True)
archive = output / f"snowlight-php83-v{version}.zip"
# ZIP preserves DOS time in two-second units. Give each stable version a
# reproducible stamp so extractors retaining mtimes change asset cache keys.
# This is a version counter, not the build clock or publication date.
major, minor, patch = map(int, version.split("-", 1)[0].split("."))
if minor >= 1000 or patch >= 1000:
    raise SystemExit("Release number exceeds the ZIP version counter")
counter = (major * 1000 + minor) * 1000 + patch
stamp = datetime(2026, 12, 1) + timedelta(seconds=2 * counter)
if stamp.year > 2107:
    raise SystemExit("Release number exceeds the ZIP timestamp range")
archive_time = stamp.timetuple()[:6]
included = []
with zipfile.ZipFile(archive, "w", zipfile.ZIP_DEFLATED) as z:
    for name in sorted(set(names) - {""}):
        path = pathlib.PurePosixPath(name)
        # Refuse tracked private/config/database artifacts rather than silently excluding them.
        if any(p.lower() in {".env", "wp-config.php", "plugins", "private"} or p.lower().startswith(".env.") for p in path.parts) or re.search(r"\.(?:sql|sqlite[^/]*|bak|pem|key|p12|pfx)$", name, re.I):
            raise SystemExit(f"Sensitive or private file tracked: {name}")
        if name not in RUNTIME:
            continue
        source = ROOT / name
        assert not source.is_symlink() and source.is_file(), f"Invalid runtime file: {name}"
        zi = zipfile.ZipInfo("snowlight/" + name, archive_time)
        zi.external_attr = 0o100644 << 16
        z.writestr(zi, source.read_bytes(), compress_type=zipfile.ZIP_DEFLATED, compresslevel=9)
        included.append(name)
assert RUNTIME == set(included), f"Missing runtime files: {sorted(RUNTIME - set(included))}"
with zipfile.ZipFile(archive) as z:
    assert z.testzip() is None and all(n.startswith("snowlight/") for n in z.namelist())
digest = hashlib.sha256(archive.read_bytes()).hexdigest()
archive.with_suffix(".zip.sha256").write_text(f"{digest}  {archive.name}\n", encoding="ascii")
print(f"{archive}: {len(included)} runtime files, SHA256 {digest}")
