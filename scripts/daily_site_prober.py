#!/usr/bin/env python3
"""
פרובר יומי אוטומטי לאתר מועדון רצי הבירה (cp-runners.com)
בודק:
1. תקינות ותוקף תעודת SSL (מתריע אם נותרו פחות מ-14 ימים לפקיעה)
2. זמינות כל דפי התוכן והכלים הראשיים (עברית + אנגלית + מחשבון קצב + מרתון ירושלים 2027 + מאמרים + מפת אתר)
3. זמינות עמודי מערכת ה-RunLog ומחשבון התזונה (כולל וידוא תוכן, זמני תגובה וכותרות אבטחה)
4. בדיקת עומק (Deep Health Probe) של PHP + חיבור ל-MySQL + קיום מפתח ה-Gemini AI בשרת
5. אימות שהנתיבים החסומים (.env, קובצי סוד ולוגים) נשארו נעולים ב-403/404

הרצה ידנית:
    python3 daily_site_prober.py

התראות אוטומטיות במקרה של תקלה (אופציונלי — דרך משתני סביבה / GitHub Secrets):
    PROBE_TOKEN         - טוקן אופציונלי אם הגדרת RL_HEALTH_PROBE_TOKEN בשרת
    SLACK_WEBHOOK_URL   - שליחת התראה מיידית לערוץ Slack במקרה של כשל
    TELEGRAM_BOT_TOKEN + TELEGRAM_CHAT_ID - שליחת התראה לטלגרם במקרה של כשל
"""
import json
import os
import socket
import ssl
import sys
import time
import urllib.error
import urllib.request
from datetime import datetime, timezone

BASE_URL = os.environ.get("PROBE_BASE_URL", "https://cp-runners.com").rstrip("/")
HOST = BASE_URL.replace("https://", "").replace("http://", "").split("/")[0]
MAX_LATENCY_MS = int(os.environ.get("PROBE_MAX_LATENCY_MS", "6000"))
MIN_SSL_DAYS = int(os.environ.get("PROBE_MIN_SSL_DAYS", "14"))
PROBE_TOKEN = os.environ.get("PROBE_TOKEN", "").strip()

SSL_CTX = ssl.create_default_context()


def check_ssl_expiry(hostname: str, port: int = 443):
    with socket.create_connection((hostname, port), timeout=10) as sock:
        with SSL_CTX.wrap_socket(sock, server_hostname=hostname) as ssock:
            cert = ssock.getpeercert()
            not_after = cert.get("notAfter", "")
            exp_dt = datetime.strptime(not_after, "%b %d %H:%M:%S %Y %Z").replace(tzinfo=timezone.utc)
            days_left = (exp_dt - datetime.now(timezone.utc)).days
            return days_left, exp_dt.strftime("%Y-%m-%d")


def http_fetch(path: str, method: str = "GET", extra_headers=None, data: bytes = None):
    url = BASE_URL + path
    headers = {"User-Agent": "CapitalRunners-DailyProber/1.0"}
    if extra_headers:
        headers.update(extra_headers)
    req = urllib.request.Request(url, data=data, method=method, headers=headers)
    t0 = time.monotonic()
    try:
        with urllib.request.urlopen(req, timeout=15, context=SSL_CTX) as resp:
            raw = resp.read(65536).decode("utf-8", errors="replace")
            ms = int((time.monotonic() - t0) * 1000)
            return resp.status, {k.lower(): v for k, v in resp.headers.items()}, raw, ms
    except urllib.error.HTTPError as e:
        raw = e.read(16384).decode("utf-8", errors="replace") if e.fp else ""
        ms = int((time.monotonic() - t0) * 1000)
        return e.code, {k.lower(): v for k, v in (e.headers or {}).items()}, raw, ms
    except Exception as e:
        ms = int((time.monotonic() - t0) * 1000)
        return 0, {}, f"NETWORK_ERROR: {e}", ms


def send_failure_alerts(failures):
    summary_lines = [f"🚨 *התראת פרובר יומי — cp-runners.com* ({len(failures)} תקלות זוהו):"]
    for name, detail in failures:
        summary_lines.append(f"• *{name}*: {detail}")
    text_msg = "\n".join(summary_lines)

    # 1. Slack Webhook (אם הוגדר)
    slack_url = os.environ.get("SLACK_WEBHOOK_URL", "").strip()
    if slack_url:
        try:
            payload = json.dumps({"text": text_msg}).encode("utf-8")
            req = urllib.request.Request(slack_url, data=payload, method="POST",
                                         headers={"Content-Type": "application/json"})
            urllib.request.urlopen(req, timeout=10, context=SSL_CTX).read()
            print("📨 נשלחה התראה ל-Slack.")
        except Exception as e:
            print(f"⚠️ שליחת התראת Slack נכשלה: {e}")

    # 2. Telegram Bot (אם הוגדר)
    tg_token = os.environ.get("TELEGRAM_BOT_TOKEN", "").strip()
    tg_chat = os.environ.get("TELEGRAM_CHAT_ID", "").strip()
    if tg_token and tg_chat:
        try:
            tg_url = f"https://api.telegram.org/bot{tg_token}/sendMessage"
            payload = json.dumps({"chat_id": tg_chat, "text": text_msg, "parse_mode": "Markdown"}).encode("utf-8")
            req = urllib.request.Request(tg_url, data=payload, method="POST",
                                         headers={"Content-Type": "application/json"})
            urllib.request.urlopen(req, timeout=10, context=SSL_CTX).read()
            print("📨 נשלחה התראה ל-Telegram.")
        except Exception as e:
            print(f"⚠️ שליחת התראת Telegram נכשלה: {e}")


def main():
    failures = []
    passed = 0

    def record(name: str, ok: bool, detail: str):
        nonlocal passed
        if ok:
            passed += 1
            print(f"✅ PASS | {name} — {detail}")
        else:
            failures.append((name, detail))
            print(f"❌ FAIL | {name} — {detail}")

    print(f"=== פרובר בריאות יומי עבור {BASE_URL} ({datetime.now().strftime('%Y-%m-%d %H:%M:%S')}) ===\n")

    # 1. בדיקת תוקף תעודת SSL
    try:
        days_left, exp_str = check_ssl_expiry(HOST)
        record("תעודת SSL (HTTPS)", days_left >= MIN_SSL_DAYS,
               f"בתוקף עד {exp_str} ({days_left} ימים נותרו)")
    except Exception as e:
        record("תעודת SSL (HTTPS)", False, f"שגיאה בבדיקת התעודה: {e}")

    # 2. בדיקת זמינות ותוכן של כל העמודים הציבוריים והמחשבונים
    pages_to_check = [
        ("דף הבית (עברית)", "/", "רצי הבירה"),
        ("דף הבית (English)", "/en/", "Capital Runners"),
        ("מחשבון קצב וצמיד ספליטים", "/pace.html", "מחשבון קצב"),
        ("עמוד הכנה מרתון ירושלים 2027 (עברית)", "/jerusalem-marathon-2027.html", "מרתון ירושלים"),
        ("עמוד הכנה מרתון ירושלים 2027 (English)", "/en/jerusalem-marathon-2027.html", "Jerusalem Marathon"),
        ("מדריך קצבים מרתון ירושלים", "/jerusalem-marathon-pace.html", "ירושלים"),
        ("מגזין מאמרים ומסלולים", "/articles.html", "רצי הבירה"),
        ("מפת אתר לגוגל (sitemap.xml)", "/sitemap.xml", "<urlset"),
        ("מסך התחברות ליומן (RunLog)", "/runlog/login.php", "<form"),
        ("מחשבון תזונה וקלוריות (עברית)", "/runlog/nutrition.php", "מחשבון תזונה"),
        ("מחשבון תזונה וקלוריות (English)", "/runlog/nutrition.php?lang=en", "Runner Nutrition"),
    ]

    for label, path, expected_snippet in pages_to_check:
        code, hdrs, body, ms = http_fetch(path)
        has_snippet = expected_snippet.lower() in body.lower()
        has_php_fatal = any(err in body for err in ("Fatal error:", "Parse error:", "PDOException"))
        fast_enough = ms <= MAX_LATENCY_MS
        ok = (code == 200) and has_snippet and (not has_php_fatal) and fast_enough
        detail = f"HTTP {code} | {ms}ms | תוכן תקין: {has_snippet}"
        if has_php_fatal:
            detail += " | זוהתה שגיאת PHP בדף!"
        if not fast_enough:
            detail += f" | איטי מהסף ({MAX_LATENCY_MS}ms)"
        record(label, ok, detail)

    # 3. בדיקת כותרות אבטחה בדף הראשי (.htaccess נשאר פעיל ולא נדרס)
    _, root_hdrs, _, _ = http_fetch("/")
    sec_ok = (root_hdrs.get("x-content-type-options", "").lower() == "nosniff") and ("x-frame-options" in root_hdrs)
    record("כותרות אבטחה (.htaccess)", sec_ok,
           f"nosniff={root_hdrs.get('x-content-type-options', 'missing')}, frame={root_hdrs.get('x-frame-options', 'missing')}")

    # 4. בדיקת עומק למסד הנתונים, טבלאות היומן ומפתח ה-Gemini (health_probe.php)
    probe_headers = {"X-Probe-Token": PROBE_TOKEN} if PROBE_TOKEN else None
    h_code, _, h_body, h_ms = http_fetch("/runlog/php/health_probe.php", extra_headers=probe_headers)
    try:
        h_json = json.loads(h_body)
        checks = h_json.get("checks", {})
        h_ok = (h_code == 200) and bool(h_json.get("ok"))
        record("בדיקת עומק שרת (DB + טבלאות + מפתח Gemini)", h_ok,
               f"HTTP {h_code} | {h_ms}ms | DB={checks.get('db_connected')} | Tables={checks.get('tables_ready')} | GeminiKey={checks.get('gemini_key_set')}")
    except Exception:
        record("בדיקת עומק שרת (health_probe.php)", False,
               f"HTTP {h_code} | תשובה לא תקינה (ודא שהעלית את runlog/php/health_probe.php): {h_body[:120]}")

    # 5. בדיקת API תזונה חי (שליפת יום לאורח מול MySQL)
    n_code, _, n_body, n_ms = http_fetch("/runlog/php/nutrition_api.php?action=get_day")
    n_ok = (n_code == 200) and ('"ok":true' in n_body.replace(" ", ""))
    record("זמינות API מחשבון תזונה", n_ok, f"HTTP {n_code} | {n_ms}ms")

    # 6. וידוא שקבצים רגישים נותרו חסומים
    for blocked_path in ("/.env", "/runlog/php/nutrition_config.php", "/php_server.log"):
        b_code, _, _, _ = http_fetch(blocked_path)
        record(f"נעילת נתיב רגיש {blocked_path}", b_code in (403, 404), f"HTTP {b_code}")

    print(f"\n=== סיכום פרובר: {passed} עברו בהצלחה, {len(failures)} נכשלו ===")

    if failures:
        send_failure_alerts(failures)
        sys.exit(1)
    sys.exit(0)


if __name__ == "__main__":
    main()
