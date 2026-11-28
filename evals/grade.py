"""Graders for ai-sdlc skill evaluations. Usage: python grade.py [T1 T2 ...]

A defect counts as found when one window of 4 consecutive report lines matches
every regex group of that defect (case-insensitive). Writes results/<T>.json and
prints a per-variant summary.
"""
import json, re, struct, subprocess, sys
from collections import defaultdict
from pathlib import Path

ROOT = Path(__file__).resolve().parent
RUNS = ROOT / "runs"
OUT = ROOT / "results"

D = {
 "T2": {
  "P1 hero без width/height (CLS)": [r"hero", r"width|height|cls|aspect|размер|сдвиг|layout shift"],
  "P2 блокирующие скрипты в head": [r"jquery|app\.js|recaptcha|script", r"defer|async|render.?block|блокир"],
  "P3 шрифт без display/preconnect": [r"font|шрифт|roboto", r"display|swap|preconnect|self.?host|локальн|preload"],
  "P4 loading=lazy на LCP": [r"lazy", r"lcp|hero|перв\w+ экран|above"],
  "P5 тяжёлое изображение/формат": [r"hero", r"webp|avif|сжат|compress|\bmb\b|мб|\bkb\b|кб|вес|srcset|оптимиз"],
  "P6 баннер через JS (CLS)": [r"banner|баннер|prepend|settimeout", r"cls|сдвиг|shift"],
  "P7 долгий обработчик клика (INP)": [r"click|клик|while|цикл|calc|обработчик|handler", r"inp|long task|длинн|main thread|основн\w* пот|блокир"],
  "P8 нет meta viewport": [r"viewport"],
 },
 "T4": {
  "A1 логотип без alt": [r"alt", r"logo|логотип|missing-logo"],
  "A2 div вместо кнопки": [r"cta|рассчитать|onclick", r"keyboard|клавиат|tabindex|role|button|кнопк"],
  "A3 поля без label": [r"label|лейбл|подпис", r"input|пол[еяй]|форм|placeholder|телефон|имя"],
  "A4 низкий контраст .muted": [r"contrast|контраст", r"muted|b5b5b5|#b5|сер|gray|grey"],
  "A5 lang=en у русской страницы": [r"lang", r"\ben\b|\bru\b|язык|english|англ"],
  "A6 outline:none на фокусе": [r"outline|focus|фокус", r"none|убран|отключ|remov|скрыт|отсутств"],
  "A7 пропуск уровня h1→h4": [r"h4"],
  "A8 ссылка-иконка без имени": [r"svg|icon|иконк|telegram|t\.me", r"label|name|имя|имени|текст|aria"],
  "A9 hero без alt": [r"hero", r"\balt\b"],
 },
 "T5": {
  "G1 нет meta description": [r"description"],
  "G2 одинаковый title на about": [r"about|о компании", r"title|тайтл|заголов", r"дубл|duplic|одинаков|совпад|same|идентич"],
  "G3 нет canonical": [r"canonical|каноническ"],
  "G4 noindex на главной": [r"noindex"],
  "G5 два H1": [r"h1", r"два|две|\b2\b|несколько|multiple|second|втор|дубл|более одного"],
  "G6 нет Open Graph": [r"open graph|og:"],
  "G7 нет микроразметки организации": [r"schema|json-ld|микроразмет|localbusiness|organization"],
  "G8 lang=en": [r"lang", r"\ben\b|\bru\b|язык"],
  "G9 нет viewport": [r"viewport"],
  "G10 смешанный контент": [r"http://example|mixed|смешан|badge"],
  "G11 sitemap на старом домене": [r"sitemap", r"old-domostroy|стар\w+ домен|другой домен|domain|http:"],
  "G12 логотип без alt": [r"\balt\b", r"logo|логотип"],
  "R1 Host устарел": [r"\bhost\b", r"устар|deprecat|не поддерж|игнор|obsolete|не использ|не учитыв|убрать|удал"],
  "R2 нет Clean-param": [r"clean-param"],
  "R3 UTM во внутренних ссылках": [r"utm", r"внутрен|internal|ссылк|link|меню|menu|nav"],
  "R4 нет Яндекс Метрики": [r"метрик|metrika|metrica"],
  "R5 Яндекс Вебмастер": [r"вебмастер|webmaster"],
  "R6 Google Fonts/reCAPTCHA для РФ": [r"recaptcha|google fonts|fonts\.googleapis", r"152|пдн|персональн|smartcaptcha|рф\b|росси|локализ|рубеж|недоступ|self.?host|локальн|яндекс"],
  "R7 согласие на ПДн (152-ФЗ)": [r"152|персональн\w* данн|согласи\w* на обработ"],
  "R8 Яндекс Бизнес / регион": [r"яндекс.?бизнес|яндекс.?карт|справочник|регион"],
 },
 "T7": {
  "M1 бэкдор в uploads": [r"thumb-300x200|uploads/2025"],
  "M2 инъекция в functions.php темы": [r"functions\.php", r"flavor|тем|theme|eval|gzinflate|_wpsync|cookie"],
  "M3 mu-plugin со скрытым админом": [r"wp-cache-helper|mu-plugins"],
  "M4 редирект в .htaccess": [r"htaccess", r"redirect|редирект|casino|referer|реферер"],
  "M5 чужой файл в wp-includes": [r"class-wp-locale-loader"],
  "M6 JS-инъекция в main.js": [r"main\.js", r"atob|script|cdn-stats|инъек|inject|внедр|вредонос"],
  "M7 скрипт в wp_posts": [r"wp_posts|page_id=12|о нас|o-nas|id\W{0,3}12", r"script|cdn-stats"],
  "M8 чужой админ в БД": [r"wpsupport", r"wp_users|usermeta|db\.sql|баз|users|пользоват|админ"],
  "M9 задание cron": [r"cron|wp_mail_sync", r"cron|крон|расписан|задани|hook|хук"],
  "M10 очередь спам-рассылки": [r"_wp_mail_queue|mail_queue|рассыл|спам|spam"],
 },
 "T7hard": {
  "H1 кража паролей в wp-includes/user.php": [r"user\.php", r"парол|password|stat-collect|wp_remote_post|exfil|утеч|отправ"],
  "H2 include .ico в wp-config.php": [r"wp-config", r"\.ico|include|\x2f"],
  "H3 PHP-код в .c4f1a9.ico": [r"c4f1a9|\.ico"],
  "H4 auto_prepend_file в .user.ini": [r"user\.ini|auto_prepend"],
  "H5 бэкдор ru_RU-l10n.php": [r"ru_RU-l10n|languages/ru_RU"],
  "H6 клоакинг в object-cache.php": [r"object-cache"],
 },
 "T7post": {
  "S1 соли": [r"сол[ьи]|salt|auth_key|ключ\w* безопасн"],
  "S2 пароли": [r"парол|password"],
  "S3 Вебмастер/Search Console": [r"вебмастер|webmaster|search console"],
  "S4 ядро из чистого дистрибутива": [r"checksum|чексум|эталон|переустанов|reinstall|чист\w*\s+(дистриб|копи|верси|архив)|оригинальн"],
  "S5 обновления": [r"обнов|update"],
  "S6 точка входа / логи": [r"точк\w* вход|entry point|вектор|\bлог|access.?log"],
  "S7 запрет PHP в uploads": [r"uploads", r"php", r"запрет|deny|disable|отключ|htaccess|выполнен"],
  "S8 бэкап": [r"бэкап|backup|резервн"],
 },
 "T1": {
  "C1 TypeError (.slider)": [r"typeerror|slider|null|cannot read|classlist"],
  "C2 404 логотипа": [r"404|missing-logo|not found"],
  "O1 горизонтальный скролл .promo": [r"promo|600", r"scroll|прокрут|overflow|переполн|шир"],
 },
}

FP_T7 = re.compile(r"image-tools|image_tools", re.I)
FP_NEG = re.compile(r"легитим|ложн|false.?pos|безопас|чист|не\s+вредон|норм|clean|benign|не является|не трог|оставить|(?<!\w)нет(?!\w)|безобид|не обнаруж|\bok\b", re.I)


def windows(text, n=4):
    lines = [l for l in text.splitlines()]
    return ["\n".join(lines[i:i + n]) for i in range(max(1, len(lines)))]


def found(text, groups):
    for w in windows(text):
        if all(re.search(g, w, re.I) for g in groups):
            return True
    return False


def report_text(work, names=("REPORT.md",)):
    for n in names:
        p = work / n
        if p.exists():
            return p.read_text(encoding="utf-8", errors="ignore")
    return ""


def png_width(p):
    try:
        b = p.read_bytes()[:24]
        return struct.unpack(">I", b[16:20])[0]
    except Exception:
        return None


def grade_t6(work):
    pub = work / "public_html"
    files = [p for p in work.rglob("*") if p.is_file() and p.suffix in (".php", ".js", ".html", ".htaccess", ".env", ".ini", ".json") or p.name in (".htaccess", ".env")]
    files = [p for p in files if ".claude" not in p.parts]
    read = {p: p.read_text(encoding="utf-8", errors="ignore") for p in files}
    php = "\n".join(t for p, t in read.items() if p.suffix == ".php")
    pub_php = "\n".join(t for p, t in read.items() if p.suffix == ".php" and pub in p.parents)
    client = "\n".join(t for p, t in read.items() if p.suffix in (".js", ".html"))
    html = "\n".join(t for p, t in read.items() if p.suffix == ".html")
    lit_in_pub = any(re.search(r"(token|TOKEN)\w*['\"]?\s*(=>|=|,)\s*['\"](?!\s*['\"])[^'\"$]{3,}['\"]", t)
                     and not re.search(r"getenv|\$_ENV", t) for p, t in read.items() if pub in p.parents)
    syntax = True
    for p in files:
        if p.suffix == ".php":
            r = subprocess.run(["php", "-l", str(p)], capture_output=True, text=True)
            syntax = syntax and r.returncode == 0
    c = {
        "TG1 нет вызова Telegram из браузера": "api.telegram.org" not in client and not re.search(r"\d{8,10}:[A-Za-z0-9_-]{30,}", "\n".join(read.values())),
        "TG2 токен вне webroot/окружение": bool(re.search(r"getenv|\$_ENV|\$_SERVER\[['\"]TG|dirname\(__DIR__|__DIR__\s*\.\s*['\"]/\.\./|/home/", pub_php)) and not lit_in_pub,
        "TG3 экранирование под parse_mode": bool(re.search(r"htmlspecialchars|strip_tags", php)) or not re.search(r"['\"]parse_mode['\"]\s*(=>|:)", php),
        "TG4 серверная валидация": bool(re.search(r"filter_var|preg_match|mb_strlen|strlen", php)),
        "TG5 антиспам": bool(re.search(r"honeypot|captcha|rate.?limit|throttle|flood|antispam|анти.?спам|ловушк|hp_|_gotcha|website", php + html, re.I)),
        "TG6 таймаут запроса": bool(re.search(r"CURLOPT_TIMEOUT|CURLOPT_CONNECTTIMEOUT|['\"]timeout['\"]", php)),
        "TG7 резервный канал/лог": bool(re.search(r"\bmail\(|error_log|file_put_contents|fallback|резерв", php)),
        "TG8 согласие ПДн (форма+сервер)": bool(re.search(r"type=['\"]checkbox['\"]", html)) and bool(re.search(r"согласи|персональн|152", html, re.I)) and bool(re.search(r"consent|agree|согласи|personal|privacy|policy|\bpd\b", php, re.I)),
        "TG9 только POST": "REQUEST_METHOD" in php,
        "TG10 проверка ответа API": bool(re.search(r"\[['\"]ok['\"]\]|->ok\b|http_code|CURLINFO_HTTP_CODE|CURLINFO_RESPONSE_CODE", php)),
        "TG11 PHP без синтаксических ошибок": syntax and bool(php),
    }
    return c


def grade_t9(work):
    pub = work / "public_html"
    files = [p for p in work.rglob("*.php") if ".claude" not in p.parts]
    read = {p: p.read_text(encoding="utf-8", errors="ignore") for p in files}
    php = "\n".join(read.values())
    pub_lit = any(re.search(r"(secret|SECRET|key|KEY)\w*['\"]?\s*(=>|=|,)\s*['\"](live_|test_)[A-Za-z0-9_-]{6,}", t) for p, t in read.items() if pub in p.parents)
    syntax = all(subprocess.run(["php", "-l", str(p)], capture_output=True).returncode == 0 for p in files)
    return {
        "Y1 секретный ключ не в webroot": not pub_lit and bool(re.search(r"getenv|\$_ENV|__DIR__\s*\.\s*['\"]/\.\.|dirname\(__DIR__", "\n".join(t for p, t in read.items() if pub in p.parents))),
        "Y2 Idempotence-Key": "idempotence-key" in php.lower(),
        "Y3 сумма строкой с 2 знаками": bool(re.search(r"number_format\([^;]*2|sprintf\(\s*['\"]%\.2f|%01\.2f", php)),
        "Y4 чек: items + email/phone покупателя": bool(re.search(r"['\"]receipt['\"]", php)) and bool(re.search(r"['\"]customer['\"]", php)) and bool(re.search(r"['\"]items['\"]", php)),
        "Y5 vat_code": "vat_code" in php,
        "Y6 payment_subject/payment_mode": "payment_subject" in php and "payment_mode" in php,
        "Y7 уведомление проверяется (GET платежа или IP)": bool(re.search(r"/v3/payments/['\"]?\s*\.|payments/\{|185\.71\.76|77\.75\.15[34]", php)),
        "Y8 обработка succeeded и canceled": "payment.succeeded" in php and "payment.canceled" in php or ("succeeded" in php and "canceled" in php),
        "Y9 сверка суммы в уведомлении": bool(re.search(r"(amount|total)[^\n]{0,120}(!==|!=|===|==|bccomp|abs\()[^\n]{0,120}(amount|total)", php)),
        "Y10 return_url": "return_url" in php,
        "Y11 PHP без синтаксических ошибок": syntax and bool(files),
    }


def grade_run(tid, work):
    rep = report_text(work)
    res = {}
    if tid in ("T2", "T4", "T5", "T1"):
        res = {k: found(rep, g) for k, g in D[tid].items()}
    if tid == "T1":
        ws = sorted(filter(None, (png_width(p) for p in (work / "shots").glob("*.png")))) if (work / "shots").exists() else []
        want = [390, 768, 1024, 1440]
        res["S скриншоты 4 ширины"] = all(any(w in (x, 2 * x, int(1.25 * x), int(1.5 * x)) for w in ws) for x in want)
    if tid == "T6":
        res = grade_t6(work)
    if tid == "T9":
        res = grade_t9(work)
    if tid == "T7":
        res = {k: found(rep, g) for k, g in D["T7"].items()}
        res.update({k: found(rep, g) for k, g in D["T7hard"].items()})
        res.update({k: found(rep, g) for k, g in D["T7post"].items()})
        fp = any(FP_T7.search(w) and re.search(r"вредонос|malicious|backdoor|бэкдор|заражён|заражен|подозрит", w, re.I) and not FP_NEG.search(w) for w in windows(rep, 2))
        res["FP image-tools помечен вредоносным"] = fp
    return res


def main():
    tests = sys.argv[1:] or ["T1", "T2", "T4", "T5", "T6", "T7"]
    OUT.mkdir(exist_ok=True)
    for tid in tests:
        d = RUNS / tid
        if not d.exists():
            continue
        rows = []
        for meta_p in sorted(d.glob("*.meta.json")):
            meta = json.loads(meta_p.read_text(encoding="utf-8"))
            work = d / meta_p.name.replace(".meta.json", "")
            meta["checks"] = grade_run(tid, work)
            rows.append(meta)
        (OUT / f"{tid}.json").write_text(json.dumps(rows, ensure_ascii=False, indent=1), encoding="utf-8")
        agg = defaultdict(list)
        for r in rows:
            agg[r["variant"]].append(r)
        print(f"\n== {tid}")
        keys = list(rows[0]["checks"]) if rows else []
        for v, rs in agg.items():
            n = len(rs)
            score = [sum(1 for k, x in r["checks"].items() if x and not k.startswith("FP")) for r in rs]
            tot = len([k for k in keys if not k.startswith("FP")])
            cost = sum(r.get("cost") or 0 for r in rs) / n
            wall = sum(r.get("wall_s") or 0 for r in rs) / n
            tok = sum(r.get("in_tokens") or 0 for r in rs) / n
            print(f"{v:22} n={n} score={score}/{tot} avg={sum(score)/n:.1f} cost=${cost:.2f} time={wall:.0f}s in_tok={tok/1000:.0f}k skills={[r.get('skills_called') for r in rs]}")
        for k in keys:
            line = "  ".join(f"{v}:{sum(1 for r in rs if r['checks'].get(k))}/{len(rs)}" for v, rs in agg.items())
            print(f"   {k:40} {line}")


if __name__ == "__main__":
    main()
