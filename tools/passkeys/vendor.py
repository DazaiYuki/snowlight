#!/usr/bin/env python3
"""Check vendored files offline, or rebuild the locked WebAuthn subset from upstream."""
import argparse
import hashlib
import io
import json
from pathlib import Path
import re
from urllib.request import urlopen
from zipfile import ZipFile

HERE = Path(__file__).resolve().parent
DEST = HERE.parents[1] / 'inc' / 'vendor-webauthn'
LOCK = json.loads((HERE / 'webauthn.lock.json').read_text(encoding='utf8'))
REV = LOCK['commit']


def check(ok, detail):
    if not ok:
        raise SystemExit('WebAuthn verification failed: ' + detail)


def digest(data):
    return hashlib.sha256(data).hexdigest()


def fetch(url, limit):
    with urlopen(url, timeout=25) as res:
        data = res.read(limit + 1)
    check(len(data) <= limit, 'download size')
    return data


def audit():
    package = LOCK['package']
    api = 'https://repo.packagist.org/p2/' + package + '.json'
    versions = json.loads(fetch(api, 2**21))['packages'][package]
    stable = [r for r in versions if re.fullmatch(r'v?\d+\.\d+\.\d+', r['version'])]
    actual = next(r for r in stable if r['version'] == LOCK['version'])
    check(actual['source']['reference'] == REV, 'Packagist source reference')
    print('Packagist latest stable:', stable[0]['version'], 'locked:', actual['version'])
    api = 'https://packagist.org/api/security-advisories/?packages%5B%5D=' + package.replace('/', '%2F')
    notices = json.loads(fetch(api, 2**21))['advisories'][package]
    print('Packagist advisories:', len(notices))
    check(notices == [], 'review advisory applicability before release')


def transform(name, data):
    if name == 'LICENSE':
        return data
    text = data.decode('utf8').replace('\r\n', '\n')
    text = text.replace(r'lbuchs\WebAuthn', r'Snowlight\Passkeys\V220\WebAuthn')
    check(text.count('namespace Snowlight') == 1, name + ': namespace')
    text = re.sub(r'^(namespace Snowlight[^;]*;)$', r"\1" + "\ndefined('ABSPATH') || exit;", text, flags=re.M)
    if name == 'WebAuthn.php':
        # No attestation certificates. Load only the none format and its dependencies.
        def include(m):
            path = m.group(1)
            if path not in LOCK['sources']:
                check(path.startswith('Attestation/Format/'), 'unexpected include ' + path)
                return ''
            return "require_once __DIR__ . '/" + path + "';\n"
        text = re.sub(r"^require_once '([^']+)';\n", include, text, flags=re.M)
        check(text.count("require_once __DIR__") == 7, 'dependency list')
    # Normalize upstream whitespace only. Do not patch any protocol logic.
    text = re.sub(r'^[ \t]+$', '', text, flags=re.M)
    text = re.sub(r'^    \t', '        ', text, flags=re.M)
    return text.encode('utf8')


def rebuild():
    check(re.fullmatch(r'[0-9a-f]{40}', REV), 'revision')
    url = 'https://api.github.com/repos/lbuchs/WebAuthn/zipball/' + REV
    raw = fetch(url, 2**23)
    print('Source ZIP SHA-256:', digest(raw))
    outputs = {}
    with ZipFile(io.BytesIO(raw)) as z:
        root = z.namelist()[0]
        for name, expected in LOCK['sources'].items():
            check(re.fullmatch(r'LICENSE|(?:[a-zA-Z]+/)*[a-zA-Z]+\.php', name), name)
            member = root + ('LICENSE' if name == 'LICENSE' else 'src/' + name)
            check(z.getinfo(member).file_size <= 2**18, member)
            data = z.read(member)
            check(digest(data) == expected, member)
            outputs[name] = transform(name, data)
    check({k: digest(v) for k, v in outputs.items()} == LOCK['outputs'], 'generated hashes')
    for name, data in outputs.items():
        dest = DEST / name
        dest.parent.mkdir(parents=True, exist_ok=True)
        dest.write_bytes(data)


def verify():
    expected = LOCK['outputs']
    check(set(LOCK['sources']) == set(expected), 'lock entries')
    files = {p.relative_to(DEST).as_posix() for p in DEST.rglob('*') if p.is_file()}
    check(files == set(expected), 'file set')
    for name, value in sorted(expected.items()):
        path = DEST / name
        check(not path.is_symlink() and digest(path.read_bytes()) == value, name)
    print('Verified', len(expected), 'files for', LOCK['package'], LOCK['version'], REV)


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--audit', action='store_true', help='check Packagist online')
    parser.add_argument('--rebuild', action='store_true', help='fetch the pinned source, verify and install')
    args = parser.parse_args()
    if args.audit:
        audit()
    if args.rebuild:
        rebuild()
    verify()
