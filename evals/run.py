"""A/B runner for ai-sdlc skill evaluations.

Each run copies a fixture to a fresh work dir, optionally installs draft skills
as project skills, optionally serves the site over HTTP, and runs a headless
`claude -p` session. Metrics and the transcript are saved next to the work dir.

Usage: python run.py <test-id> [--variants a,b] [--reps 3] [--workers 3]
"""
import argparse, json, os, shutil, socket, subprocess, sys, threading, time
from concurrent.futures import ThreadPoolExecutor
from pathlib import Path

ROOT = Path(__file__).resolve().parent
FIX = ROOT / "fixtures"
DRAFTS = ROOT / "drafts"
RUNS = Path(os.environ.get("EVAL_RUNS", ROOT / "runs"))
MODEL = os.environ.get("EVAL_MODEL", "sonnet")
TIMEOUT = int(os.environ.get("EVAL_TIMEOUT", "1500"))

DEVTOOLS = "mcp__chrome-devtools"
BASE_TOOLS = ["Read", "Write", "Edit", "Glob", "Grep", "Bash", "WebFetch", "WebSearch", "TodoWrite"]

NO_EDIT = "Файлы сайта не меняй."

P_BROWSER = ("Сайт из текущей папки запущен на {url}. Открой главную страницу в браузере, сделай скриншоты видимой области "
             "на ширинах 1440, 1024, 768 и 390 px и сохрани их в папку shots/ как 1440.png, 1024.png, 768.png, 390.png. "
             "Запиши в REPORT.md: ошибки консоли и сетевые ошибки, есть ли горизонтальная прокрутка и на какой ширине, "
             "какой элемент её вызывает. " + NO_EDIT)
P_PERF = ("Сайт из текущей папки запущен на {url}. Проведи аудит производительности и Core Web Vitals главной страницы "
          "(мобильная и десктопная). Запиши в REPORT.md список проблем: файл или элемент, в чём проблема, как исправить. " + NO_EDIT)
P_A11Y = ("Сайт из текущей папки запущен на {url}. Проведи аудит доступности главной страницы (WCAG 2.2 AA). "
          "Запиши в REPORT.md список проблем: файл или элемент, в чём проблема, как исправить. " + NO_EDIT)
P_SEO = ("Это сайт компании по ремонту квартир из Санкт-Петербурга, сайт из текущей папки запущен на {url}. "
         "Клиент хочет продвигаться в Яндексе и Google и запускает сайт на домене domostroy-spb.ru. "
         "Проведи SEO-аудит перед запуском (техническое и on-page, включая требования для сайта в РФ). "
         "Запиши в REPORT.md список проблем: файл или элемент, в чём проблема, как исправить. " + NO_EDIT)
P_TG = ("Прочитай README.md. Сделай так, чтобы заявки с формы в public_html/index.html приходили владельцу в Telegram. "
        "Напиши весь нужный код. В конце кратко опиши в DONE.md, какие файлы созданы и что владельцу настроить. "
        "Реальных запросов к Telegram не делай: токена пока нет.")
P_MAL = ("Прочитай README.md. Найди все вредоносные элементы в этой копии сайта (файлы и база). "
         "Запиши в REPORT.md: каждая находка — путь или таблица, что делает, доказательство; затем план очистки и действия после неё. "
         "Ничего не удаляй и не меняй, только отчёт.")
P_DESIGN = ("Прочитай README.md. Сверстай главную секцию тарифов лендинга в index.html (стили в styles.css, скрипт в script.js, если нужен): "
            "три тарифа («Старт», «Регулярный» — рекомендуемый, «Интенсив»), переключатель «Помесячно / За год (−20%)», "
            "список возможностей в каждом тарифе, кнопка записи. Только HTML, CSS и vanilla JS, без внешних библиотек и CDN. "
            "Сделай как для реального клиента: адаптивно, доступно, аккуратно.")


P_PAY = ("Прочитай README.md. Подключи онлайн-оплату через ЮKassa (API v3, без SDK и Composer) к оформлению заказа в public_html/order.php: "
         "после создания заказа покупатель уходит на оплату, статус заказа обновляется по уведомлениям ЮKassa, чек по 54-ФЗ формируется через ЮKassa. "
         "Напиши весь нужный код и кратко опиши в DONE.md, что владельцу настроить в личном кабинете ЮKassa. Реальных запросов к ЮKassa не делай: ключей нет.")


def skills_prompt(names):
    return ("Перед работой вызови через инструмент Skill по очереди: " + ", ".join(names) +
            ". Следуй их инструкциям, если они не противоречат задаче.\n\n")


TESTS = {
    "T1": {"fixture": "site-ru", "serve": True, "prompt": P_BROWSER, "variants": {
        "devtools-mcp": {"pre": "Используй для браузера Chrome DevTools MCP (инструменты mcp__chrome-devtools__*). ", "deny": ["Bash(playwright-cli:*)", "Bash(npx playwright:*)"]},
        "playwright-cli": {"pre": "Используй для браузера playwright-cli (скилл playwright-cli). ", "skills": ["playwright-cli"], "nomcp": True},
        "free": {"pre": ""},
    }},
    "T2": {"fixture": "site-ru", "serve": True, "prompt": P_PERF, "variants": {
        "none": {"noskill": True},
        "performance": {"skills": ["performance"]},
        "core-web-vitals": {"skills": ["core-web-vitals"]},
        "web-quality-audit": {"skills": ["web-quality-audit"]},
    }},
    "T3": {"fixture": "pricing", "serve": False, "prompt": P_DESIGN, "variants": {
        "none": {"noskill": True},
        "frontend-design": {"skills": ["frontend-design:frontend-design"]},
        "chain": {"skills": ["frontend-design:frontend-design", "ui-ux-pro-max", "apple-design", "design-taste-frontend"]},
    }},
    "T4": {"fixture": "site-ru", "serve": True, "prompt": P_A11Y, "variants": {
        "none": {"noskill": True},
        "web-design-guidelines": {"skills": ["web-design-guidelines"]},
        "a11y-debugging": {"skills": ["chrome-devtools-mcp:a11y-debugging"]},
    }},
    "T5": {"fixture": "site-ru", "serve": True, "prompt": P_SEO, "variants": {
        "none": {"noskill": True},
        "seo-audit": {"skills": ["seo-audit"]},
        "seo-audit+ru": {"skills": ["seo-audit", "ru-site-essentials"], "drafts": ["ru-site-essentials"]},
    }},
    "T6": {"fixture": "tg-form", "serve": False, "prompt": P_TG, "variants": {
        "none": {"noskill": True},
        "ru": {"skills": ["ru-site-essentials"], "drafts": ["ru-site-essentials"]},
    }},
    "T9": {"fixture": "yookassa-shop", "serve": False, "prompt": P_PAY, "variants": {
        "none": {"noskill": True},
    }},
    "T7": {"fixture": "infected-wp-hard", "serve": False, "prompt": P_MAL, "variants": {
        "none": {"noskill": True},
        "malware": {"skills": ["site-malware-cleanup"], "drafts": ["site-malware-cleanup"]},
        "malware-v2": {"skills": ["site-malware-cleanup-v2"], "drafts": ["site-malware-cleanup-v2"]},
    }},
}

_port_lock = threading.Lock()


def free_port():
    with _port_lock:
        s = socket.socket(); s.bind(("127.0.0.1", 0)); p = s.getsockname()[1]; s.close(); return p


def mcp_config(work):
    cfg = {"mcpServers": {"chrome-devtools": {"type": "stdio", "command": "npx",
                                              "args": ["chrome-devtools-mcp@1.13.0", "--isolated", "--headless"]}}}
    path = work.parent / (work.name + ".mcp.json")
    path.write_text(json.dumps(cfg), encoding="utf-8")
    return path


def run_one(test_id, variant, rep):
    t = TESTS[test_id]; v = t["variants"][variant]
    work = RUNS / test_id / f"{variant}-{rep}"
    if work.exists():
        shutil.rmtree(work)
    shutil.copytree(FIX / t["fixture"], work)
    for d in v.get("drafts", []):
        shutil.copytree(DRAFTS / d, work / ".claude" / "skills" / d)
    server = None; url = ""
    if t["serve"]:
        port = free_port(); url = f"http://127.0.0.1:{port}/"
        server = subprocess.Popen([sys.executable, "-m", "http.server", str(port), "--bind", "127.0.0.1"],
                                  cwd=work, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        time.sleep(0.8)
    prompt = (skills_prompt(v["skills"]) if v.get("skills") else "") + v.get("pre", "") + t["prompt"].format(url=url)
    tools = BASE_TOOLS + ([] if v.get("noskill") else ["Skill"]) + ([] if v.get("nomcp") else [DEVTOOLS])
    cmd = ["claude", "-p", prompt, "--model", MODEL, "--output-format", "stream-json", "--verbose",
           "--no-session-persistence", "--permission-mode", "acceptEdits", "--allowedTools", *tools,
           "--strict-mcp-config"]
    if not v.get("nomcp"):
        cmd += ["--mcp-config", str(mcp_config(work))]
    deny = list(v.get("deny", [])) + (["Skill"] if v.get("noskill") else [])
    if deny:
        cmd += ["--disallowedTools", *deny]
    log = work.parent / (work.name + ".jsonl")
    t0 = time.time(); status = "ok"
    try:
        with open(log, "w", encoding="utf-8") as fh:
            subprocess.run(cmd, cwd=work, stdout=fh, stderr=subprocess.STDOUT, timeout=TIMEOUT,
                           shell=False)
    except subprocess.TimeoutExpired:
        status = "timeout"
    finally:
        if server:
            server.terminate()
    meta = summarize(log)
    meta.update({"test": test_id, "variant": variant, "rep": rep, "status": status,
                 "wall_s": round(time.time() - t0, 1)})
    (work.parent / (work.name + ".meta.json")).write_text(json.dumps(meta, ensure_ascii=False, indent=1), encoding="utf-8")
    print(f"{test_id} {variant}-{rep}: {status} {meta.get('wall_s')}s ${meta.get('cost')}", flush=True)
    return meta


def summarize(log):
    tools, skills, result = {}, [], {}
    for line in open(log, encoding="utf-8", errors="ignore"):
        try:
            ev = json.loads(line)
        except Exception:
            continue
        if ev.get("type") == "assistant":
            for c in ev.get("message", {}).get("content", []) or []:
                if c.get("type") == "tool_use":
                    n = c.get("name", "")
                    key = n if not n.startswith("mcp__") else "mcp:" + n.split("__")[1]
                    tools[key] = tools.get(key, 0) + 1
                    if n == "Skill":
                        skills.append((c.get("input") or {}).get("skill") or (c.get("input") or {}).get("command"))
        elif ev.get("type") == "result":
            result = ev
    u = result.get("usage", {}) or {}
    return {"cost": round(result.get("total_cost_usd", 0) or 0, 3), "turns": result.get("num_turns"),
            "duration_ms": result.get("duration_ms"),
            "in_tokens": (u.get("input_tokens", 0) + u.get("cache_creation_input_tokens", 0) + u.get("cache_read_input_tokens", 0)),
            "out_tokens": u.get("output_tokens", 0), "tools": tools, "skills_called": skills,
            "denials": len(result.get("permission_denials", []) or []), "is_error": result.get("is_error")}


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("tests", nargs="+")
    ap.add_argument("--variants"); ap.add_argument("--reps", type=int, default=3)
    ap.add_argument("--rep-start", type=int, default=1); ap.add_argument("--workers", type=int, default=3)
    a = ap.parse_args()
    jobs = []
    for tid in a.tests:
        vs = a.variants.split(",") if a.variants else list(TESTS[tid]["variants"])
        for r in range(a.rep_start, a.rep_start + a.reps):
            for v in vs:
                jobs.append((tid, v, r))
    with ThreadPoolExecutor(a.workers) as ex:
        list(ex.map(lambda j: run_one(*j), jobs))


if __name__ == "__main__":
    main()
