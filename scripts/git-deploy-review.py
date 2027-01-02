#!/usr/bin/env python3
"""Compare a staged Git archive with a site's current files."""

import json
import hashlib
import os
import pathlib
import stat
import sys


PROTECTED = (('storage', 'logs'), ('storage', 'framework', 'sessions'))


def allowed(name):
    parts = pathlib.PurePosixPath(name).parts
    if any(part in ('.env', '.well-known', '.xpanel-errors') for part in parts):
        return False
    return not any(parts[index:index + len(block)] == block for block in PROTECTED for index in range(len(parts)))


def regular(path):
    try:
        return stat.S_ISREG(path.lstat().st_mode)
    except FileNotFoundError:
        return False


def digest(path):
    if not regular(path):
        return None
    result = hashlib.sha256()
    with path.open('rb') as source:
        for chunk in iter(lambda: source.read(1024 * 1024), b''):
            result.update(chunk)
    return result.hexdigest()


def files(staging, target):
    for root, dirs, names in os.walk(staging, followlinks=False):
        relative_root = pathlib.Path(root).relative_to(staging).as_posix()
        dirs[:] = [name for name in dirs if allowed(name if relative_root == '.' else relative_root + '/' + name)]
        for name in names:
            relative = name if relative_root == '.' else relative_root + '/' + name
            if not allowed(relative):
                continue
            source = staging / relative
            destination = target / relative
            parent = destination.parent
            while parent != target:
                if parent.is_symlink():
                    raise ValueError('El sitio contiene un enlace simbólico en: ' + relative)
                parent = parent.parent
            if not regular(source):
                raise ValueError('Git contiene un archivo no regular: ' + relative)
            if destination.is_symlink():
                raise ValueError('El sitio contiene un enlace simbólico en: ' + relative)
            if destination.exists() and not regular(destination):
                raise ValueError('El sitio contiene un tipo de archivo incompatible en: ' + relative)
            if not destination.exists() or digest(source) != digest(destination):
                yield relative, 'modified' if destination.exists() else 'new', source, destination


def content(path):
    if not regular(path):
        return None
    if path.stat().st_size > 200_000:
        return None
    raw = path.read_bytes()
    if b'\0' in raw:
        return None
    try:
        return raw.decode('utf-8')
    except UnicodeDecodeError:
        return None


def main():
    mode, staging_arg, target_arg, *args = sys.argv[1:]
    staging, target = pathlib.Path(staging_arg), pathlib.Path(target_arg)
    changes = list(files(staging, target))
    if len(changes) > 5_000:
        raise ValueError('Hay demasiados archivos para revisar en un solo despliegue.')
    if mode == 'manifest':
        print(json.dumps([{'path': name, 'status': status, 'local_hash': digest(destination)} for name, status, _, destination in changes]))
    elif mode == 'file' and len(args) == 1:
        match = next((item for item in changes if item[0] == args[0]), None)
        if match is None:
            raise ValueError('El archivo ya no está entre los cambios pendientes.')
        name, status, source, destination = match
        print(json.dumps({'path': name, 'status': status, 'local': content(destination), 'incoming': content(source)}))
    elif mode == 'selected':
        selected = json.load(sys.stdin)
        available = {name: destination for name, _, _, destination in changes}
        if not isinstance(selected, list) or len(selected) > 5_000 or any(not isinstance(item, dict) or not isinstance(item.get('path'), str) or item['path'] not in available or item.get('local_hash') != digest(available[item['path']]) for item in selected):
            raise ValueError('La selección no coincide con los archivos revisados.')
        for name in dict.fromkeys(item['path'] for item in selected):
            print(name, end='\0')
    else:
        raise ValueError('Acción de revisión inválida.')


if __name__ == '__main__':
    try:
        main()
    except (OSError, ValueError, json.JSONDecodeError) as exc:
        print(str(exc), file=sys.stderr)
        sys.exit(1)
