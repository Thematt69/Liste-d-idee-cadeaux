"""Build a fresh allowlisted release; Composer runs offline, without dev/plugins/scripts.

Private configuration must remain outside this source tree and the artifact.
Local construction is independent of publication, which still requires T8.
"""

import argparse
import json
import os
from pathlib import Path
import shutil
import subprocess
import tempfile


ROOT_FILES = {"index.php", ".htaccess", "LICENSE"}
EXTENSIONS = {
    "pages": {".php"},
    "scripts": {".php"},
    "widgets": {".php"},
    "src": {".php"},
    "templates": {".php"},
    "css": {".css", ".woff", ".woff2", ".ttf", ".eot", ".svg"},
    "js": {".js"},
    "images": {".png", ".jpg", ".jpeg", ".webp", ".svg", ".ico", ".mp4", ".webm"},
}


def application_files(source):
    source = Path(source).resolve(strict=True)
    selected = []
    candidates = [source / name for name in ROOT_FILES]
    for directory in EXTENSIONS:
        folder = source / directory
        if folder.exists():
            if folder.is_symlink():
                raise ValueError("Symlinked application directory")
            candidates.extend(folder.rglob("*"))
    for candidate in candidates:
        if candidate.is_symlink():
            raise ValueError("Symlinked application path")
        if not candidate.is_file():
            continue
        resolved = candidate.resolve(strict=True)
        if not resolved.is_relative_to(source):
            raise ValueError("Application file outside source tree")
        relative = candidate.relative_to(source)
        if any(part.startswith(".") and part != ".htaccess" for part in relative.parts):
            continue
        if len(relative.parts) == 1:
            allowed = relative.name in ROOT_FILES
        else:
            allowed = (
                candidate.suffix.lower() in EXTENSIONS[relative.parts[0]]
                or relative.name == ".htaccess"
                or (relative.parts[0] == "css" and relative.name == "LICENSE")
            )
        if allowed:
            selected.append(relative)
    for required in ("index.php", ".htaccess", "scripts/autoload/index.php", "src/Security/CsrfTokenValidator.php"):
        if Path(required) not in selected:
            raise ValueError("Required application file missing: " + required)
    return sorted(selected)


def build_release(source, output, composer_phar=None):
    source = Path(source).resolve(strict=True)
    output = Path(output).resolve()
    if output.exists():
        raise ValueError("Output must be a fresh directory")
    if output.is_relative_to(source) and output.relative_to(source).parts[0] in EXTENSIONS:
        raise ValueError("Output cannot be inside an application directory")
    files = application_files(source)
    metadata = [source / name for name in ("composer.json", "composer.lock")]
    if not all(path.is_file() and not path.is_symlink() for path in metadata):
        raise ValueError("Composer manifest and lock are required")
    json.loads(metadata[1].read_text(encoding="utf-8"))

    php = shutil.which("php")
    if not php:
        raise ValueError("PHP CLI missing")
    if composer_phar:
        command = [php, str(Path(composer_phar).resolve(strict=True))]
    else:
        composer = shutil.which("composer")
        if not composer:
            raise ValueError("Composer missing; provide --composer-phar")
        command = [composer]
    cache = os.environ.get("COMPOSER_CACHE_DIR")
    if not cache:
        lookup = subprocess.run(command + ["--no-plugins", "--no-scripts", "config", "cache-dir", "--absolute"],
                                cwd=source, capture_output=True, text=True, timeout=30)
        if lookup.returncode:
            raise RuntimeError("Composer cache unavailable; prefetch locked dependencies before building")
        cache = lookup.stdout.strip()
    with tempfile.TemporaryDirectory(prefix="lic-runtime-autoload-") as temporary:
        project = Path(temporary)
        for path in metadata:
            shutil.copyfile(path, project / path.name)
        for relative in files:
            if relative.parts[0] == "src":
                target = project / relative
                target.parent.mkdir(parents=True, exist_ok=True)
                shutil.copyfile(source / relative, target)
        environment = os.environ.copy()
        environment.update(COMPOSER_DISABLE_NETWORK="1", COMPOSER_AUTH="{}",
                           COMPOSER_HOME=str(project / "composer-home"), COMPOSER_CACHE_DIR=cache)
        result = subprocess.run(
            command + ["install", "--no-dev", "--prefer-dist", "--no-interaction", "--no-plugins", "--no-scripts", "--classmap-authoritative"],
            cwd=project, env=environment, capture_output=True, timeout=120,
            creationflags=getattr(subprocess, "CREATE_NO_WINDOW", 0),
        )
        if result.returncode:
            raise RuntimeError("Offline runtime install failed; prefetch locked packages and verify platform extensions")
        output.mkdir(parents=True, exist_ok=False)
        for relative in files:
            target = output / relative
            target.parent.mkdir(parents=True, exist_ok=True)
            shutil.copyfile(source / relative, target)
        shutil.copytree(project / "vendor", output / "vendor")
        (output / "vendor/.htaccess").write_text("Require all denied\n", encoding="utf-8")
    return files


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--source", type=Path, default=Path(__file__).resolve().parents[2])
    parser.add_argument("--output", type=Path, required=True)
    parser.add_argument("--composer-phar", type=Path)
    args = parser.parse_args()
    files = build_release(args.source, args.output, args.composer_phar)
    print(f"Release ready: {len(files)} application files plus production autoload")


if __name__ == "__main__":
    main()
