from pathlib import Path
import json
import re
import shutil


ROOT = Path(__file__).resolve().parents[1]
DIST = ROOT / "dist"
ROOM_KEY = "hervandisipada"
DEFAULT_STATE = json.loads(
    (ROOT / "netlify" / "functions" / "lib" / "default-state.json").read_text(encoding="utf-8")
)


def php_output(path):
    source = path.read_text(encoding="utf-8")
    _, separator, output = source.partition("?>")
    if not separator:
        raise ValueError(f"Expected a PHP template: {path}")
    return output


def render_sidebar(active_page):
    template = php_output(ROOT / "includes" / "sidebar.php")
    conditions = {
        "$sidebarActive === 'home' || $sidebarActive === 'free'": active_page in {"home", "free"},
        "$sidebarActive === 'vip'": active_page == "vip",
        "$sidebarActive === 'overlay'": active_page == "overlay",
        "$sidebarActive === 'admin'": active_page == "admin",
    }

    def replace_condition(match):
        condition = match.group(1).strip()
        if condition not in conditions:
            raise ValueError(f"Unsupported sidebar condition: {condition}")
        return match.group(2) if conditions[condition] else ""

    template = re.sub(
        r"<\?php if \((.*?)\): \?>\s*(.*?)\s*<\?php endif; \?>",
        replace_condition,
        template,
        flags=re.DOTALL,
    )

    def replace_echo(match):
        expression = match.group(1).strip()
        conditional = re.fullmatch(r"\((.*?)\)\s*\?\s*'active'\s*:\s*''", expression)
        if conditional:
            expression = conditional.group(1).strip()
        if expression in conditions:
            return "active" if conditions[expression] else ""
        if expression == "htmlspecialchars($currentRoomKey, ENT_QUOTES, 'UTF-8')":
            return ROOM_KEY
        raise ValueError(f"Unsupported sidebar expression: {expression}")

    template = re.sub(r"<\?=\s*(.*?)\s*\?>", replace_echo, template)
    template = template.replace('class="koth-sidebar-badge">PHP', 'class="koth-sidebar-badge">HTML')
    template = template.replace("Server: <b>MySQL Native</b>", "Server: <b>Netlify Blobs</b>")
    return rewrite_page_links(template)


def render_header(subtitle):
    template = php_output(ROOT / "includes" / "header.php")
    template = re.sub(
        r"<\?php if \(!empty\(\$headerSubtitle\)\): \?>\s*(.*?)\s*<\?php endif; \?>",
        lambda match: match.group(1) if subtitle else "",
        template,
        flags=re.DOTALL,
    )
    template = re.sub(
        r"<\?php if \(!empty\(\$headerRightHtml\)\): \?>.*?<\?php endif; \?>",
        "",
        template,
        flags=re.DOTALL,
    )
    expressions = {
        "htmlspecialchars($headerBadge, ENT_QUOTES, 'UTF-8')": "KOTH",
        "htmlspecialchars($headerTitle, ENT_QUOTES, 'UTF-8')": "NARUTO STORM CONNECTIONS",
        "htmlspecialchars($headerSubtitle, ENT_QUOTES, 'UTF-8')": subtitle or "",
    }

    def replace_echo(match):
        expression = match.group(1).strip()
        if expression not in expressions:
            raise ValueError(f"Unsupported header expression: {expression}")
        return expressions[expression]

    template = re.sub(r"<\?=\s*(.*?)\s*\?>", replace_echo, template)
    return rewrite_page_links(template)


def rewrite_page_links(content):
    for source, target in (
        ("index.php", "index.html"),
        ("vip.php", "vip.html"),
        ("admin.php", "admin.html"),
        ("overlay.php", "overlay.html"),
        ("overlay-landscape.php", "overlay-landscape.html"),
        ("overlay-pengumuman.php", "overlay-pengumuman.html"),
    ):
        content = content.replace(source, target)
    return content


def build_page(source_name, output_name, active_page, subtitle=None, characters=False, body_class=""):
    content = php_output(ROOT / source_name)

    sidebar_pattern = re.compile(
        r"<\?php\s*\$sidebarActive\s*=\s*'([^']+)';\s*"
        r"include __DIR__ \. '/includes/sidebar\.php';\s*\?>",
        re.DOTALL,
    )
    content, sidebar_count = sidebar_pattern.subn(
        lambda _match: render_sidebar(active_page), content
    )
    if sidebar_count != 1:
        raise ValueError(f"Expected one sidebar include in {source_name}, got {sidebar_count}")

    if subtitle is not None:
        header_pattern = re.compile(
            r"<\?php\s*\$headerSubtitle\s*=\s*'([^']*)';\s*"
            r"include __DIR__ \. '/includes/header\.php';\s*\?>",
            re.DOTALL,
        )
        content, header_count = header_pattern.subn(
            lambda match: render_header(match.group(1)), content
        )
        if header_count != 1:
            raise ValueError(f"Expected one header include in {source_name}, got {header_count}")

    if characters:
        characters_script = php_output(ROOT / "includes" / "characters.php")
        content = content.replace(
            "<?php include __DIR__ . '/includes/characters.php'; ?>",
            characters_script,
        )

    replacements = (
        (r"<\?=\s*\$initialStateJson\s*\?>", "{}"),
        (r"<\?=\s*\$overlayLayoutClass\s*\?>", body_class),
        (r"<\?=\s*json_encode\(\$roomKey\)\s*\?>", f'"{ROOM_KEY}"'),
        (r"<\?=\s*json_encode\(\$appBaseUrl\)\s*\?>", '"/"'),
        (r"<\?=\s*\$isAdmin\s*\?\s*'true'\s*:\s*'false'\s*\?>", "false"),
        (
            r"<\?=\s*json_encode\(\$urlTier\)\s*\?>",
            "(new URLSearchParams(window.location.search).get('tier') || '')",
        ),
    )
    for pattern, replacement in replacements:
        content = re.sub(pattern, replacement, content)

    if source_name == "admin.php":
        default_json = json.dumps(DEFAULT_STATE, ensure_ascii=False, separators=(",", ":"))
        content = content.replace("let state = {};", f"let state = {default_json};", 1)

    content = content.replace("api/state.php", ".netlify/functions/state")
    content = content.replace("api/auth.php", ".netlify/functions/auth")
    content = content.replace("api/register.php", ".netlify/functions/register")
    content = content.replace("const KOTH_STATIC_DEPLOY = false;", "const KOTH_STATIC_DEPLOY = true;")
    content = content.replace(
        "`https://hervandisipada.github.io/naruto-koth/overlay.html?room=${encodeURIComponent(STREAM_KEY)}`",
        "`${appBaseUrl}overlay.html?room=${encodeURIComponent(STREAM_KEY)}`",
    )
    content = content.replace("PHP api/auth.php", "Netlify Functions")
    content = content.replace("MySQL", "Netlify Blobs")
    content = rewrite_page_links(content)
    if "<?" in content:
        raise ValueError(f"Unconverted PHP syntax remains in {source_name}")

    DIST.mkdir(exist_ok=True)
    (DIST / output_name).write_text(content, encoding="utf-8")


def copy_assets():
    assets_src = ROOT / "assets"
    if not assets_src.exists():
        return
    assets_dst = DIST / "assets"
    if assets_dst.exists():
        shutil.rmtree(assets_dst)
    shutil.copytree(assets_src, assets_dst)


def main():
    build_page("index.php", "index.html", "free", "FREE VIEWER", characters=True)
    build_page("vip.php", "vip.html", "vip", "VIP & SROBOT", characters=True)
    build_page("admin.php", "admin.html", "admin", "ADMIN")
    build_page("overlay.php", "overlay.html", "overlay")
    build_page("overlay.php", "overlay-landscape.html", "overlay", body_class="landscape-overlay")
    build_page("overlay-pengumuman.php", "overlay-pengumuman.html", "overlay")
    copy_assets()
    print("Built static pages in dist/")


if __name__ == "__main__":
    main()
