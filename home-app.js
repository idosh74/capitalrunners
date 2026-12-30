(function () {
    try {
        if ('scrollRestoration' in history) {
            history.scrollRestoration = 'manual';
        }
        var navEntries = (window.performance && performance.getEntriesByType) ? performance.getEntriesByType('navigation') : [];
        var isReload = (navEntries && navEntries[0] && navEntries[0].type === 'reload') ||
                       (window.performance && performance.navigation && performance.navigation.type === 1);
        var forceTop = function () {
            try { window.scrollTo({ top: 0, left: 0, behavior: 'instant' }); } catch (_e) { window.scrollTo(0, 0); }
            if (document.documentElement) document.documentElement.scrollTop = 0;
            if (document.body) document.body.scrollTop = 0;
        };
        if (isReload) {
            if (window.location.hash && history.replaceState) {
                history.replaceState(null, '', window.location.pathname + window.location.search);
            }
            forceTop();
            document.addEventListener('DOMContentLoaded', forceTop);
            window.addEventListener('load', function () { forceTop(); setTimeout(forceTop, 50); });
        }
    } catch (_e) {}
})();

/**
 * Capital Runners Jerusalem (cp-runners.com) — Homepage App, Tailwind Config, Live RunLog Stats, Podium & GA4 Events
 * Shared external script for `/` (Hebrew) and `/en/` (English)
 */
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());
gtag('config', 'G-T5V02YCFG6');
(function () {
    function detectAiSource() {
        try {
            var params = new URLSearchParams(window.location.search || '');
            var utmSrc = (params.get('utm_source') || '').toLowerCase();
            var ref = (document.referrer || '').toLowerCase();
            var aiHosts = [
                { match: 'chatgpt.com', name: 'ChatGPT' },
                { match: 'chat.openai.com', name: 'ChatGPT' },
                { match: 'openai.com', name: 'OpenAI' },
                { match: 'perplexity.ai', name: 'Perplexity' },
                { match: 'claude.ai', name: 'Claude' },
                { match: 'gemini.google.com', name: 'Gemini' },
                { match: 'copilot.microsoft.com', name: 'Copilot' }
            ];
            for (var i = 0; i < aiHosts.length; i++) {
                if (utmSrc.indexOf(aiHosts[i].match) !== -1 || utmSrc === aiHosts[i].name.toLowerCase() || ref.indexOf(aiHosts[i].match) !== -1) {
                    return aiHosts[i].name;
                }
            }
        } catch (_e) {}
        return '';
    }

    document.addEventListener('DOMContentLoaded', function () {
        var aiSrc = detectAiSource();
        if (aiSrc) {
            gtag('event', 'ai_assistant_visit', {
                ai_platform: aiSrc,
                landing_page: window.location.pathname
            });
        }
    });

    document.addEventListener('click', function (e) {
        var link = e.target && e.target.closest ? e.target.closest('a[href], button[id]') : null;
        if (!link) return;
        var href = String(link.getAttribute('href') || '');
        var elId = String(link.getAttribute('id') || '');

        if (href.indexOf('wa.me/') !== -1 || href.indexOf('api.whatsapp.com') !== -1 || link.getAttribute('data-ga-event') === 'whatsapp_click') {
            var isClubDirect = href.indexOf('972528775680') !== -1;
            var placement = elId || (link.className.indexOf('fixed') !== -1 ? 'floating_whatsapp' : (link.closest('footer') ? 'footer_whatsapp' : 'inline_whatsapp'));
            gtag('event', 'whatsapp_click', {
                event_category: 'engagement',
                link_placement: placement,
                is_club_lead: isClubDirect ? 'yes' : 'share',
                page_path: window.location.pathname
            });
            if (isClubDirect) {
                gtag('event', 'generate_lead', {
                    method: 'whatsapp',
                    link_placement: placement,
                    page_path: window.location.pathname
                });
            }
        } else if (elId === 'btnDownloadBandPng' || elId === 'btnPrintBand') {
            gtag('event', 'pace_band_export', {
                export_type: elId === 'btnPrintBand' ? 'print' : 'png',
                page_path: window.location.pathname
            });
        }
    }, true);

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || !form.tagName) return;
        var fid = String(form.getAttribute('id') || '');
        if (fid === 'join-form' || fid === 'modal-join-form') {
            var goalEl = form.querySelector('#goal, #modalGoal');
            gtag('event', 'trial_form_submit', {
                form_id: fid,
                runner_goal: goalEl ? goalEl.value : '',
                page_path: window.location.pathname
            });
            gtag('event', 'generate_lead', {
                method: 'trial_form',
                form_id: fid,
                page_path: window.location.pathname
            });
        } else if (form.closest && form.closest('#submit-article-modal')) {
            gtag('event', 'member_article_submit', {
                page_path: window.location.pathname
            });
        }
    }, true);
})();

if ((document.documentElement.lang || '').toLowerCase() === 'en') {
if (typeof tailwind !== 'undefined') {
tailwind.config = {
theme: {
extend: {
fontFamily: {
sans: ['Plus Jakarta Sans', 'Rubik', 'sans-serif'],
display: ['Rubik', 'Plus Jakarta Sans', 'sans-serif'],
},
colors: {
plum: {
950: '#120721',
900: '#1A0B2E',
800: '#261044',
700: '#3B1968',
},
club: {
purpleDark: '#4C1D95',
purple: '#5B21B6',
violet: '#6D28D9',
magenta: '#D91B82',
pink: '#EC4899',
lilac: '#C084FC',
lavender: '#F3E8FF',
surface: '#FAF8FF',
ink: '#1E1035'
}
},
boxShadow: {
'glow-club': '0 12px 32px -6px rgba(217, 27, 130, 0.45)',
'glow-purple': '0 14px 36px -8px rgba(109, 40, 217, 0.45)',
}
}
}
}
}
function navToSection(secId, fallbackUrl, ev) {
var el = document.getElementById(secId);
var mm = document.getElementById('mobile-menu');
if (mm && !mm.classList.contains('hidden')) {
mm.classList.add('hidden');
var io = document.getElementById('menu-icon-open');
var ic = document.getElementById('menu-icon-close');
if (io) io.classList.remove('hidden');
if (ic) ic.classList.add('hidden');
}
if (el) {
if (ev && ev.preventDefault) ev.preventDefault();
var topY = Math.max(0, el.getBoundingClientRect().top + window.pageYOffset - 88);
window.scrollTo({ top: topY, behavior: 'smooth' });
if (secId === 'hero' && history.replaceState && window.location.hash) { history.replaceState(null, '', window.location.pathname + window.location.search); }
return false;
}
if (fallbackUrl) {
if (ev && ev.preventDefault) ev.preventDefault();
window.location.href = fallbackUrl;
return false;
}
return true;
}
function openJoinModal(ev) {
if (ev && ev.preventDefault) ev.preventDefault();
var m = document.getElementById('join-trial-modal');
if (m) {
m.classList.remove('hidden');
m.style.display = 'flex';
document.body.style.overflow = 'hidden';
var mm = document.getElementById('mobile-menu');
if (mm && !mm.classList.contains('hidden')) mm.classList.add('hidden');
setTimeout(function () {
var inp = document.getElementById('modalFullName');
if (inp) inp.focus();
}, 80);
}
return false;
}
function closeJoinModal() {
var m = document.getElementById('join-trial-modal');
if (m) {
m.classList.add('hidden');
m.style.display = 'none';
document.body.style.overflow = '';
}
}
function submitJoinModalForm(ev) {
if (ev && ev.preventDefault) ev.preventDefault();
var fullName = (document.getElementById('modalFullName').value || '').trim();
var phone = (document.getElementById('modalPhone').value || '').trim();
var goal = document.getElementById('modalGoal').value || '';
var message = (document.getElementById('modalMessage').value || '').trim();
if (!fullName || !phone) return false;
var fb = document.getElementById('modal-form-feedback');
var sum = document.getElementById('modal-feedback-summary');
if (sum) sum.textContent = 'Hi ' + fullName + ', opening WhatsApp to coordinate your trial workout (' + goal + ')...';
if (fb) fb.classList.remove('hidden');
var waMsg = encodeURIComponent('Hi Capital Runners Jerusalem! My name is ' + fullName + ' (' + phone + '). I would love to join a trial workout. Goal: ' + goal + '. ' + message);
window.open('https://wa.me/972528775680?text=' + waMsg, '_blank');
document.getElementById('modal-join-form').reset();
return false;
}
document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeJoinModal(); });
function openLightbox(imgSrc, captionText) {
const modal = document.getElementById('lightbox-modal');
const img = document.getElementById('lightbox-img');
const caption = document.getElementById('lightbox-caption');
img.src = imgSrc;
img.alt = captionText || 'Capital Runners Jerusalem';
caption.textContent = captionText || '';
modal.classList.remove('hidden');
document.body.style.overflow = 'hidden';
}
function closeLightbox() {
const modal = document.getElementById('lightbox-modal');
modal.classList.add('hidden');
document.body.style.overflow = '';
}
document.addEventListener('keydown', (e) => {
if (e.key === 'Escape') closeLightbox();
});
const HEB_NAME_MAP = {
'איל': 'Eyal', 'אייל': 'Eyal', 'עידו': 'Ido', 'אבי': 'Avi', 'איציק': 'Itzik', 'רמי': 'Rami',
'יונתן': 'Yonatan', 'מאיר': 'Meir', 'קרן': 'Keren', 'רוברטו': 'Roberto', 'רונית': 'Ronit',
'רונן': 'Ronen', 'אסף': 'Asaf', 'גאולית': 'Geulit', 'אריאל': 'Ariel', 'ברכי': 'Brachi',
'מתן': 'Matan', 'אילנה': 'Ilana', 'דוד': 'David', 'דני': 'Dani', 'חגי': 'Hagai',
'חיים': 'Haim', 'ליאור': 'Lior', 'יאיר': 'Yair', 'ידידיה': 'Yedidya', 'יוסי': 'Yossi',
'יעקב': 'Yaakov', 'חי': 'Hai', 'ארז': 'Erez', 'סילבי': 'Silvie', 'אבידן': 'Avidan',
'עלי': 'Eli', 'עמיחי': 'Amichai', 'אמיל': 'Emil', 'דבורה': 'Dvora', 'דן': 'Dan',
'הלן': 'Helen', 'עמנואל': 'Emanuel', 'עמית': 'Amit', 'אביב': 'Aviv', 'יותם': 'Yotam',
'גילת': 'Gilat', 'סיריל': 'Cyril', 'אתי': 'Eti', 'קשי': 'Kashi'
};
const HEB_LETTER_MAP = {
'א': 'A', 'ב': 'B', 'ג': 'G', 'ד': 'D', 'ה': 'H', 'ו': 'V', 'ז': 'Z', 'ח': 'H', 'ט': 'T',
'י': 'Y', 'כ': 'K', 'ך': 'K', 'ל': 'L', 'מ': 'M', 'ם': 'M', 'נ': 'N', 'ן': 'N', 'ס': 'S',
'ע': 'A', 'פ': 'P', 'ף': 'P', 'צ': 'Tz', 'ץ': 'Tz', 'ק': 'K', 'ר': 'R', 'ש': 'S', 'ת': 'T'
};
function formatRunnerNameEn(rawName) {
const clean = String(rawName || '').trim();
if (!clean) return 'Runner';
const parts = clean.split(/\s+/);
const first = HEB_NAME_MAP[parts[0]] || parts[0];
if (parts.length > 1) {
const initRaw = parts[1].replace(/\./g, '');
let initEn = '';
for (let i = 0; i < initRaw.length; i++) {
const ch = initRaw.charAt(i);
initEn += HEB_LETTER_MAP[ch] ? (i === 0 ? HEB_LETTER_MAP[ch] : HEB_LETTER_MAP[ch].toLowerCase()) : ch;
}
if (initEn) return first + ' ' + initEn + '.';
}
return first;
}
function formatWeekTitleEn(offset) {
if (offset === 0) return 'Current Week';
if (offset === 1) return 'Last Week';
return offset + ' Weeks Ago';
}
document.addEventListener('DOMContentLoaded', () => {
const mobileMenuBtn = document.getElementById('mobile-menu-btn');
const mobileMenu = document.getElementById('mobile-menu');
const iconOpen = document.getElementById('menu-icon-open');
const iconClose = document.getElementById('menu-icon-close');
function toggleMobileMenu() {
if (!mobileMenu) return;
const isHidden = mobileMenu.classList.contains('hidden');
mobileMenu.classList.toggle('hidden', !isHidden);
if (iconOpen) iconOpen.classList.toggle('hidden', isHidden);
if (iconClose) iconClose.classList.toggle('hidden', !isHidden);
}
if (mobileMenuBtn) mobileMenuBtn.addEventListener('click', toggleMobileMenu);
document.querySelectorAll('a[href^="#"]:not([onclick])').forEach(anchor => {
anchor.addEventListener('click', (e) => {
const hash = anchor.getAttribute('href');
if (!hash || hash === '#') return;
const targetEl = document.querySelector(hash);
if (!targetEl) return;
e.preventDefault();
if (mobileMenu && !mobileMenu.classList.contains('hidden')) toggleMobileMenu();
const topY = Math.max(0, targetEl.getBoundingClientRect().top + window.pageYOffset - 88);
window.scrollTo({ top: topY, behavior: 'smooth' });
});
});
const faqItems = document.querySelectorAll('.faq-item');
faqItems.forEach(item => {
item.querySelector('.faq-trigger').addEventListener('click', () => {
const isActive = item.classList.contains('active');
faqItems.forEach(other => other.classList.remove('active'));
if (!isActive) item.classList.add('active');
});
});
const WHATSAPP_NUMBER = '972528775680';
const joinForm = document.getElementById('join-form');
const feedbackBox = document.getElementById('form-feedback');
const feedbackSummary = document.getElementById('feedback-summary');
if (joinForm) {
joinForm.addEventListener('submit', (e) => {
e.preventDefault();
const fullName = document.getElementById('fullName').value.trim();
const phone = document.getElementById('phone').value.trim();
const goal = document.getElementById('goal').value;
const message = document.getElementById('message').value.trim();
feedbackSummary.textContent = `Hi ${fullName}, opening WhatsApp to connect you with Capital Runners Jerusalem (${goal}).`;
feedbackBox.classList.remove('hidden');
const waMsg = encodeURIComponent(`Hi Capital Runners Jerusalem! My name is ${fullName} (${phone}). I'd love to join a trial workout. Goal: ${goal}. ${message}`);
window.open(`https://wa.me/${WHATSAPP_NUMBER}?text=${waMsg}`, '_blank');
joinForm.reset();
});
}
const kpiKmEl = document.getElementById('live-kpi-km');
const kpiWorkoutsEl = document.getElementById('live-kpi-workouts');
const kpiHoursEl = document.getElementById('live-kpi-hours');
const lblPeriodYear = document.getElementById('lbl-period-year');
const periodBtns = document.querySelectorAll('.stats-period-btn');
const podiumMainTitleEl = document.getElementById('podium-main-title');
const podiumModeBtns = document.querySelectorAll('.podium-mode-btn');
const weeklyNavBar = document.getElementById('weekly-navigator-bar');
const weekSelectEl = document.getElementById('podium-week-select');
const btnWeekOlder = document.getElementById('btn-week-older');
const btnWeekNewer = document.getElementById('btn-week-newer');
const podiumRangeEl = document.getElementById('podium-date-range');
const podiumStageEl = document.getElementById('podium-stage');
const weeksBattleEl = document.getElementById('weeks-battle-container');
const podiumEmptyEl = document.getElementById('podium-empty-msg');
let clubStatsCache = null;
let currentMode = 'weekly';
let selectedWeekIdx = 0;
function animateCounter(el, targetNum) {
if (!el) return;
const finalVal = Math.max(0, Math.round(Number(targetNum) || 0));
const duration = 550;
const startTime = performance.now();
function step(now) {
const progress = Math.min(1, (now - startTime) / duration);
const eased = 1 - Math.pow(1 - progress, 3);
el.textContent = Math.round(finalVal * eased).toLocaleString('en-US');
if (progress < 1) requestAnimationFrame(step);
else el.textContent = finalVal.toLocaleString('en-US');
}
requestAnimationFrame(step);
}
function renderPeriodTotals(periodKey) {
periodBtns.forEach(btn => {
const active = btn.dataset.statsPeriod === periodKey;
btn.className = active
? 'stats-period-btn px-3.5 py-1.5 rounded-xl text-xs sm:text-sm font-extrabold transition bg-club-gradient text-white shadow-sm whitespace-nowrap'
: 'stats-period-btn px-3.5 py-1.5 rounded-xl text-xs sm:text-sm font-bold transition text-slate-600 hover:text-club-purple whitespace-nowrap';
});
if (!clubStatsCache || !clubStatsCache.totals || !clubStatsCache.totals[periodKey]) return;
const t = clubStatsCache.totals[periodKey];
animateCounter(kpiKmEl, t.km);
animateCounter(kpiWorkoutsEl, t.workouts);
animateCounter(kpiHoursEl, t.hours);
}
function drawPodiumBars(leaders, rangeSubtitle) {
if (podiumRangeEl) podiumRangeEl.textContent = rangeSubtitle || '';
weeksBattleEl.classList.add('hidden');
if (!leaders || !leaders.length) {
podiumStageEl.classList.add('hidden');
podiumEmptyEl.classList.remove('hidden');
return;
}
podiumEmptyEl.classList.add('hidden');
podiumStageEl.classList.remove('hidden');
const topKm = Math.max(1, Number(leaders[0].km) || 1);
const topHeight = 146;
[1, 2, 3].forEach(rank => {
const slot = document.getElementById('podium-slot-' + rank);
const valEl = document.getElementById('podium-val-' + rank);
const barEl = document.getElementById('podium-bar-' + rank);
const nameEl = document.getElementById('podium-name-' + rank);
const subEl = document.getElementById('podium-sub-' + rank);
const runner = leaders[rank - 1];
if (!runner) {
slot.classList.add('invisible');
return;
}
slot.classList.remove('invisible', 'opacity-0', 'translate-y-3');
const kmNum = Number(runner.km) || 0;
valEl.textContent = (kmNum % 1 === 0 ? kmNum.toFixed(0) : kmNum.toFixed(1)) + ' km';
nameEl.textContent = formatRunnerNameEn(runner.name);
if (subEl) subEl.textContent = runner.workouts ? (runner.workouts + ' runs') : '';
barEl.style.height = (rank === 1 ? topHeight : Math.round(topHeight * Math.max(0.45, Math.min(0.86, kmNum / topKm)))) + 'px';
});
}
function populateWeeksDropdown() {
if (!weekSelectEl || !clubStatsCache) return;
const weeks = clubStatsCache.weeks_history || [];
weekSelectEl.innerHTML = '';
weeks.forEach((w, idx) => {
const opt = document.createElement('option');
opt.value = String(idx);
const kmTxt = w.club_km ? (' • ' + Number(w.club_km).toLocaleString('en-US') + ' km') : '';
opt.textContent = formatWeekTitleEn(w.offset) + ' (' + w.dates_short + ')' + kmTxt;
weekSelectEl.appendChild(opt);
});
weekSelectEl.value = String(selectedWeekIdx);
}
function updateWeekNavButtons() {
const weeks = (clubStatsCache && clubStatsCache.weeks_history) ? clubStatsCache.weeks_history : [];
if (weekSelectEl) weekSelectEl.value = String(selectedWeekIdx);
if (btnWeekNewer) btnWeekNewer.disabled = (selectedWeekIdx <= 0);
if (btnWeekOlder) btnWeekOlder.disabled = (selectedWeekIdx >= weeks.length - 1);
}
function renderWeeksBattleView() {
podiumStageEl.classList.add('hidden');
podiumEmptyEl.classList.add('hidden');
weeksBattleEl.classList.remove('hidden');
const weeks = (clubStatsCache && clubStatsCache.weeks_history) ? clubStatsCache.weeks_history : [];
if (!weeks.length) return;
let maxClubKm = 1, recordWeekOffset = -1;
weeks.forEach(w => {
if (w.club_km > maxClubKm) { maxClubKm = w.club_km; recordWeekOffset = w.offset; }
});
if (podiumRangeEl) podiumRangeEl.textContent = 'Which week had the highest total team mileage? Click any week to inspect its Top 3 podium';
let html = '';
weeks.slice(0, 10).forEach((w, idx) => {
const isRecord = (w.offset === recordWeekOffset && w.club_km > 0);
const isCurrent = (w.offset === 0);
const pct = Math.max(6, Math.round((w.club_km / maxClubKm) * 100));
const king = (w.leaders && w.leaders[0]) ? w.leaders[0] : null;
const kingTxt = king
? ('👑 ' + formatRunnerNameEn(king.name) + ' (' + (Number(king.km) % 1 === 0 ? Number(king.km).toFixed(0) : Number(king.km).toFixed(1)) + ' km)')
: 'In progress';
const borderCls = isRecord
? 'border-pink-300 bg-gradient-to-r from-purple-50/90 via-pink-50/60 to-white shadow-sm'
: 'border-purple-100 bg-club-surface/70 hover:bg-purple-50/60';
const barGrad = isRecord
? 'bg-club-gradient'
: (isCurrent ? 'bg-gradient-to-r from-amber-500 to-club-magenta' : 'bg-gradient-to-r from-club-purple to-club-lilac');
html += `
<button type="button" data-jump-week="${idx}" class="week-battle-row w-full text-left p-3.5 sm:p-4 rounded-2xl border ${borderCls} transition flex flex-col gap-2 group cursor-pointer">
<div class="flex flex-wrap items-center justify-between gap-2">
<div class="flex items-center gap-2">
<span class="font-display font-extrabold text-sm sm:text-base text-club-ink group-hover:text-club-purple">${formatWeekTitleEn(w.offset)}</span>
<span class="text-xs font-semibold text-slate-500">${w.dates_short}</span>
${isRecord ? '<span class="px-2 py-0.5 rounded-full bg-club-magenta text-white text-[10.5px] font-extrabold">🏆 Quarter Record!</span>' : ''}
${isCurrent ? '<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10.5px] font-extrabold">Live</span>' : ''}
</div>
<div class="flex items-center gap-3">
<span class="text-xs font-bold text-slate-600">${kingTxt}</span>
<span class="font-display font-black text-base sm:text-lg text-club-purple">${Number(w.club_km).toLocaleString('en-US')} km</span>
</div>
</div>
<div class="w-full h-3 rounded-full bg-purple-100/80 overflow-hidden">
<div class="h-full rounded-full ${barGrad} transition-all duration-700" style="width:${pct}%"></div>
</div>
<div class="flex items-center justify-between text-[11.5px] text-slate-500 font-semibold">
<span>${w.active_runners} active runners • ${w.club_workouts} workouts</span>
<span class="text-club-violet font-bold group-hover:underline">View week podium &rarr;</span>
</div>
</button>`;
});
weeksBattleEl.innerHTML = html;
weeksBattleEl.querySelectorAll('.week-battle-row').forEach(btn => {
btn.addEventListener('click', () => {
selectedWeekIdx = parseInt(btn.getAttribute('data-jump-week'), 10) || 0;
switchPodiumMode('weekly');
});
});
}
function switchPodiumMode(mode) {
currentMode = mode;
podiumModeBtns.forEach(btn => {
const active = btn.dataset.podiumMode === mode;
btn.className = active
? 'podium-mode-btn px-4 py-1.5 rounded-xl text-xs sm:text-sm font-extrabold transition bg-club-purple text-white shadow-sm whitespace-nowrap'
: 'podium-mode-btn px-4 py-1.5 rounded-xl text-xs sm:text-sm font-bold transition text-slate-600 hover:text-club-purple whitespace-nowrap';
});
if (!clubStatsCache) return;
if (mode === 'weekly') {
if (podiumMainTitleEl) podiumMainTitleEl.textContent = 'Weekly Mileage King — Top 3';
weeklyNavBar.classList.remove('hidden');
updateWeekNavButtons();
const weeks = clubStatsCache.weeks_history || [];
if (weeks.length && weeks[selectedWeekIdx]) {
const w = weeks[selectedWeekIdx];
const sub = formatWeekTitleEn(w.offset) + ' • ' + w.dates_short + (w.club_km ? (' • Team Total: ' + Number(w.club_km).toLocaleString('en-US') + ' km') : '');
drawPodiumBars(w.leaders, sub);
}
} else if (mode === 'quarter') {
if (podiumMainTitleEl) podiumMainTitleEl.textContent = 'Last Quarter Mileage Leaders — Top 3';
weeklyNavBar.classList.add('hidden');
const qp = clubStatsCache.quarter_podium || { leaders: [], range_text: '' };
const m = String(qp.range_text || '').match(/(\d{2}\/\d{2}\s*[–\-]\s*\d{2}\/\d{2}\/\d{4})/);
drawPodiumBars(qp.leaders, 'Last 90 Days' + (m ? (' • ' + m[1]) : ''));
} else if (mode === 'battle') {
if (podiumMainTitleEl) podiumMainTitleEl.textContent = 'Week vs. Week — Team Mileage Battle';
weeklyNavBar.classList.add('hidden');
renderWeeksBattleView();
}
}
periodBtns.forEach(btn => btn.addEventListener('click', () => renderPeriodTotals(btn.dataset.statsPeriod)));
podiumModeBtns.forEach(btn => btn.addEventListener('click', () => switchPodiumMode(btn.dataset.podiumMode)));
if (weekSelectEl) weekSelectEl.addEventListener('change', () => { selectedWeekIdx = parseInt(weekSelectEl.value, 10) || 0; switchPodiumMode('weekly'); });
if (btnWeekOlder) btnWeekOlder.addEventListener('click', () => {
const weeks = (clubStatsCache && clubStatsCache.weeks_history) ? clubStatsCache.weeks_history : [];
if (selectedWeekIdx < weeks.length - 1) { selectedWeekIdx++; switchPodiumMode('weekly'); }
});
if (btnWeekNewer) btnWeekNewer.addEventListener('click', () => {
if (selectedWeekIdx > 0) { selectedWeekIdx--; switchPodiumMode('weekly'); }
});
function fetchCandidate(url, timeoutMs) {
return new Promise((resolve, reject) => {
const controller = new AbortController();
const timer = setTimeout(() => { controller.abort(); reject(new Error('timeout')); }, timeoutMs);
fetch(url, { cache: 'no-store', signal: controller.signal })
.then(res => { if (!res.ok) throw new Error('HTTP ' + res.status); return res.json(); })
.then(json => {
clearTimeout(timer);
if (json && json.status && Number(json.status.ecode) === 0 && json.data) resolve(json.data);
else reject(new Error('Invalid'));
})
.catch(err => { clearTimeout(timer); reject(err); });
});
}
const isLocal = window.location.protocol === 'file:' || window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1';
const candidates = isLocal
? ['https://cp-runners.com/runlog/php/public_club_stats_api.php']
: ['../runlog/php/public_club_stats_api.php', '../public_club_stats_api.php'];
Promise.any(candidates.map(u => fetchCandidate(u, 4500)))
.then(data => {
clubStatsCache = data;
if (lblPeriodYear && data.year_label) {
lblPeriodYear.textContent = data.year_label.indexOf('12') !== -1 ? 'Last 12M' : String(new Date().getFullYear());
}
selectedWeekIdx = (typeof data.default_week_offset === 'number') ? data.default_week_offset : 0;
populateWeeksDropdown();
renderPeriodTotals('year');
switchPodiumMode('weekly');
})
.catch(() => {});
});
} else {
if (typeof tailwind !== 'undefined') {
tailwind.config = {
theme: {
extend: {
fontFamily: {
sans: ['Heebo', 'sans-serif'],
display: ['Rubik', 'Heebo', 'sans-serif'],
},
colors: {
plum: {
950: '#120721',
900: '#1A0B2E',
800: '#261044',
700: '#3B1968',
},
club: {
purpleDark: '#4C1D95',
purple: '#5B21B6',
violet: '#6D28D9',
magenta: '#D91B82',
pink: '#EC4899',
lilac: '#C084FC',
lavender: '#F3E8FF',
surface: '#FAF8FF',
ink: '#1E1035'
}
},
boxShadow: {
'glow-club': '0 12px 32px -6px rgba(217, 27, 130, 0.45)',
'glow-purple': '0 14px 36px -8px rgba(109, 40, 217, 0.45)',
}
}
}
}
}
function navToSection(secId, fallbackUrl, ev) {
var el = document.getElementById(secId);
var mm = document.getElementById('mobile-menu');
if (mm && !mm.classList.contains('hidden')) {
mm.classList.add('hidden');
var io = document.getElementById('menu-icon-open');
var ic = document.getElementById('menu-icon-close');
if (io) io.classList.remove('hidden');
if (ic) ic.classList.add('hidden');
}
if (el) {
if (ev && ev.preventDefault) ev.preventDefault();
var topY = Math.max(0, el.getBoundingClientRect().top + window.pageYOffset - 88);
window.scrollTo({ top: topY, behavior: 'smooth' });
if (secId === 'hero' && history.replaceState && window.location.hash) { history.replaceState(null, '', window.location.pathname + window.location.search); }
return false;
}
if (fallbackUrl) {
if (ev && ev.preventDefault) ev.preventDefault();
window.location.href = fallbackUrl;
return false;
}
return true;
}
function openJoinModal(ev) {
if (ev && ev.preventDefault) ev.preventDefault();
var m = document.getElementById('join-trial-modal');
if (m) {
m.classList.remove('hidden');
m.style.display = 'flex';
document.body.style.overflow = 'hidden';
var mm = document.getElementById('mobile-menu');
if (mm && !mm.classList.contains('hidden')) {
mm.classList.add('hidden');
}
setTimeout(function () {
var inp = document.getElementById('modalFullName');
if (inp) inp.focus();
}, 80);
} else {
var sec = document.getElementById('contact');
if (sec && sec.scrollIntoView) sec.scrollIntoView({ behavior: 'smooth' });
}
return false;
}
function closeJoinModal() {
var m = document.getElementById('join-trial-modal');
if (m) {
m.classList.add('hidden');
m.style.display = 'none';
document.body.style.overflow = '';
}
}
function submitJoinModalForm(ev) {
if (ev && ev.preventDefault) ev.preventDefault();
var fullName = (document.getElementById('modalFullName').value || '').trim();
var phone = (document.getElementById('modalPhone').value || '').trim();
var goal = document.getElementById('modalGoal').value || '';
var message = (document.getElementById('modalMessage').value || '').trim();
if (!fullName || !phone) return false;
var fb = document.getElementById('modal-form-feedback');
var sum = document.getElementById('modal-feedback-summary');
if (sum) {
sum.textContent = 'היי ' + fullName + ', פותח שיחת וואטסאפ לתיאום אימון ניסיון (' + goal + ')...';
}
if (fb) fb.classList.remove('hidden');
var waMsg = encodeURIComponent('שלום מועדון רצי הבירה! שמי ' + fullName + ' (' + phone + '). אשמח להגיע לאימון ניסיון. יעד: ' + goal + '. ' + message);
window.open('https://wa.me/972528775680?text=' + waMsg, '_blank');
document.getElementById('modal-join-form').reset();
return false;
}
document.addEventListener('keydown', function (e) {
if (e.key === 'Escape') closeJoinModal();
});
function openLightbox(imgSrc, captionText) {
const modal = document.getElementById('lightbox-modal');
const img = document.getElementById('lightbox-img');
const caption = document.getElementById('lightbox-caption');
img.src = imgSrc;
img.alt = captionText || 'מועדון רצי הבירה';
caption.textContent = captionText || '';
modal.classList.remove('hidden');
document.body.style.overflow = 'hidden';
}
function closeLightbox() {
const modal = document.getElementById('lightbox-modal');
modal.classList.add('hidden');
document.body.style.overflow = '';
}
document.addEventListener('keydown', (e) => {
if (e.key === 'Escape') closeLightbox();
});
document.addEventListener('DOMContentLoaded', () => {
const mobileMenuBtn = document.getElementById('mobile-menu-btn');
const mobileMenu = document.getElementById('mobile-menu');
const iconOpen = document.getElementById('menu-icon-open');
const iconClose = document.getElementById('menu-icon-close');
function toggleMobileMenu() {
if (!mobileMenu) return;
const isHidden = mobileMenu.classList.contains('hidden');
mobileMenu.classList.toggle('hidden', !isHidden);
if (iconOpen) iconOpen.classList.toggle('hidden', isHidden);
if (iconClose) iconClose.classList.toggle('hidden', !isHidden);
}
if (mobileMenuBtn) {
mobileMenuBtn.addEventListener('click', toggleMobileMenu);
}
document.querySelectorAll('a[href^="#"]:not([onclick])').forEach(anchor => {
anchor.addEventListener('click', (e) => {
const hash = anchor.getAttribute('href');
if (!hash || hash === '#') return;
const targetEl = document.querySelector(hash);
if (!targetEl) return;
e.preventDefault();
if (mobileMenu && !mobileMenu.classList.contains('hidden')) {
toggleMobileMenu();
}
const navHeight = 88;
const topY = Math.max(0, targetEl.getBoundingClientRect().top + window.pageYOffset - navHeight);
window.scrollTo({ top: topY, behavior: 'smooth' });
if (hash === '#hero' && history.replaceState && window.location.hash) {
history.replaceState(null, '', window.location.pathname + window.location.search);
}
if (hash === '#contact') {
setTimeout(() => {
const nameInput = document.getElementById('fullName');
if (nameInput) nameInput.focus({ preventScroll: true });
}, 550);
}
});
});
if (window.location.hash) {
const initTarget = document.querySelector(window.location.hash);
if (initTarget) {
setTimeout(() => {
const topY = Math.max(0, initTarget.getBoundingClientRect().top + window.pageYOffset - 88);
window.scrollTo({ top: topY, behavior: 'smooth' });
}, 120);
}
}
const faqItems = document.querySelectorAll('.faq-item');
faqItems.forEach(item => {
const trigger = item.querySelector('.faq-trigger');
if (!trigger) return;
trigger.addEventListener('click', () => {
const isActive = item.classList.contains('active');
faqItems.forEach(other => other.classList.remove('active'));
if (!isActive) item.classList.add('active');
});
});
const OPTIONAL_WHATSAPP_NUMBER = '972528775680';
const OPTIONAL_CONTACT_EMAIL = '';
const joinForm = document.getElementById('join-form');
const feedbackBox = document.getElementById('form-feedback');
const feedbackSummary = document.getElementById('feedback-summary');
if (joinForm) {
joinForm.addEventListener('submit', (e) => {
e.preventDefault();
const fullName = document.getElementById('fullName').value.trim();
const phone = document.getElementById('phone').value.trim();
const goal = document.getElementById('goal').value;
const message = document.getElementById('message').value.trim();
feedbackSummary.textContent = `היי ${fullName}, קיבלנו את הפנייה שלך (${goal}) ונחזור אליך בהקדם למספר ${phone}.`;
feedbackBox.classList.remove('hidden');
if (OPTIONAL_WHATSAPP_NUMBER) {
const waMsg = encodeURIComponent(`שלום מועדון רצי הבירה! שמי ${fullName} (${phone}). אשמח להגיע לאימון ניסיון. יעד: ${goal}. ${message}`);
window.open(`https://wa.me/${OPTIONAL_WHATSAPP_NUMBER}?text=${waMsg}`, '_blank');
} else if (OPTIONAL_CONTACT_EMAIL) {
const subj = encodeURIComponent(`פנייה לאימון ניסיון ברצי הבירה - ${fullName}`);
const body = encodeURIComponent(`שם: ${fullName}\nטלפון: ${phone}\nיעד: ${goal}\nהודעה: ${message}`);
window.location.href = `mailto:${OPTIONAL_CONTACT_EMAIL}?subject=${subj}&body=${body}`;
}
joinForm.reset();
});
}
});
document.addEventListener('DOMContentLoaded', function () {
(function () {
const kpiKmEl = document.getElementById('live-kpi-km');
const kpiWorkoutsEl = document.getElementById('live-kpi-workouts');
const kpiHoursEl = document.getElementById('live-kpi-hours');
const lblPeriodYear = document.getElementById('lbl-period-year');
const periodBtns = document.querySelectorAll('.stats-period-btn');
const podiumMainTitleEl = document.getElementById('podium-main-title');
const podiumModeBtns = document.querySelectorAll('.podium-mode-btn');
const weeklyNavBar = document.getElementById('weekly-navigator-bar');
const weekSelectEl = document.getElementById('podium-week-select');
const btnWeekOlder = document.getElementById('btn-week-older');
const btnWeekNewer = document.getElementById('btn-week-newer');
const podiumRangeEl = document.getElementById('podium-date-range');
const podiumStageEl = document.getElementById('podium-stage');
const weeksBattleEl = document.getElementById('weeks-battle-container');
const podiumEmptyEl = document.getElementById('podium-empty-msg');
let clubStatsCache = null;
let currentMode = 'weekly'; // 'weekly' | 'quarter' | 'battle'
let selectedWeekIdx = 0;
function animateCounter(el, targetNum) {
if (!el) return;
const finalVal = Math.max(0, Math.round(Number(targetNum) || 0));
const duration = 550;
const startTime = performance.now();
function step(now) {
const progress = Math.min(1, (now - startTime) / duration);
const eased = 1 - Math.pow(1 - progress, 3);
el.textContent = Math.round(finalVal * eased).toLocaleString('en-US');
if (progress < 1) {
requestAnimationFrame(step);
} else {
el.textContent = finalVal.toLocaleString('en-US');
}
}
requestAnimationFrame(step);
}
function renderPeriodTotals(periodKey) {
periodBtns.forEach(btn => {
const active = btn.dataset.statsPeriod === periodKey;
btn.className = active
? 'stats-period-btn px-3.5 py-1.5 rounded-xl text-xs sm:text-sm font-extrabold transition bg-club-gradient text-white shadow-sm whitespace-nowrap'
: 'stats-period-btn px-3.5 py-1.5 rounded-xl text-xs sm:text-sm font-bold transition text-slate-600 hover:text-club-purple whitespace-nowrap';
});
if (!clubStatsCache || !clubStatsCache.totals || !clubStatsCache.totals[periodKey]) return;
const t = clubStatsCache.totals[periodKey];
animateCounter(kpiKmEl, t.km);
animateCounter(kpiWorkoutsEl, t.workouts);
animateCounter(kpiHoursEl, t.hours);
}
function drawPodiumBars(leaders, rangeSubtitle) {
if (podiumRangeEl) podiumRangeEl.textContent = rangeSubtitle || '';
weeksBattleEl.classList.add('hidden');
if (!leaders || !leaders.length) {
podiumStageEl.classList.add('hidden');
podiumEmptyEl.classList.remove('hidden');
return;
}
podiumEmptyEl.classList.add('hidden');
podiumStageEl.classList.remove('hidden');
const topKm = Math.max(1, Number(leaders[0].km) || 1);
const topHeight = 146;
[1, 2, 3].forEach(rank => {
const slot = document.getElementById('podium-slot-' + rank);
const valEl = document.getElementById('podium-val-' + rank);
const barEl = document.getElementById('podium-bar-' + rank);
const nameEl = document.getElementById('podium-name-' + rank);
const subEl = document.getElementById('podium-sub-' + rank);
const runner = leaders[rank - 1];
if (!runner) {
slot.classList.add('invisible');
return;
}
slot.classList.remove('invisible', 'opacity-0', 'translate-y-3');
const kmNum = Number(runner.km) || 0;
valEl.textContent = (kmNum % 1 === 0 ? kmNum.toFixed(0) : kmNum.toFixed(1)) + ' ק״מ';
nameEl.textContent = runner.name;
if (subEl) {
subEl.textContent = runner.workouts ? (runner.workouts + ' ריצות') : '';
}
barEl.style.height = (rank === 1 ? topHeight : Math.round(topHeight * Math.max(0.45, Math.min(0.86, kmNum / topKm)))) + 'px';
});
}
function populateWeeksDropdown() {
if (!weekSelectEl || !clubStatsCache) return;
const weeks = clubStatsCache.weeks_history || [];
weekSelectEl.innerHTML = '';
weeks.forEach((w, idx) => {
const opt = document.createElement('option');
opt.value = String(idx);
const kmTxt = w.club_km ? (' • ' + Number(w.club_km).toLocaleString('en-US') + ' ק״מ קבוצתי') : '';
opt.textContent = w.short_label + ' (' + w.dates_short + ')' + kmTxt;
weekSelectEl.appendChild(opt);
});
weekSelectEl.value = String(selectedWeekIdx);
}
function updateWeekNavButtons() {
const weeks = (clubStatsCache && clubStatsCache.weeks_history) ? clubStatsCache.weeks_history : [];
if (weekSelectEl) weekSelectEl.value = String(selectedWeekIdx);
if (btnWeekNewer) btnWeekNewer.disabled = (selectedWeekIdx <= 0);
if (btnWeekOlder) btnWeekOlder.disabled = (selectedWeekIdx >= weeks.length - 1);
}
function renderWeeksBattleView() {
podiumStageEl.classList.add('hidden');
podiumEmptyEl.classList.add('hidden');
weeksBattleEl.classList.remove('hidden');
const weeks = (clubStatsCache && clubStatsCache.weeks_history) ? clubStatsCache.weeks_history : [];
if (!weeks.length) {
weeksBattleEl.innerHTML = '<p class="text-center text-sm text-slate-500 py-6">טוען נתוני השוואת שבועות...</p>';
return;
}
let maxClubKm = 1;
let recordWeekOffset = -1;
weeks.forEach(w => {
if (w.club_km > maxClubKm) {
maxClubKm = w.club_km;
recordWeekOffset = w.offset;
}
});
if (podiumRangeEl) {
podiumRangeEl.textContent = 'איזה שבוע היה החזק ביותר של המועדון? לחצו על כל שבוע כדי לפתוח את הפודיום שלו';
}
let html = '';
weeks.slice(0, 10).forEach((w, idx) => {
const isRecord = (w.offset === recordWeekOffset && w.club_km > 0);
const isCurrent = (w.offset === 0);
const pct = Math.max(6, Math.round((w.club_km / maxClubKm) * 100));
const king = (w.leaders && w.leaders[0]) ? w.leaders[0] : null;
const kingTxt = king
? ('👑 ' + king.name + ' (' + (Number(king.km) % 1 === 0 ? Number(king.km).toFixed(0) : Number(king.km).toFixed(1)) + ' ק״מ)')
: 'טרם הוזנו ריצות';
const borderCls = isRecord
? 'border-pink-300 bg-gradient-to-l from-purple-50/90 via-pink-50/60 to-white shadow-sm'
: 'border-purple-100 bg-club-surface/70 hover:bg-purple-50/60';
const barGrad = isRecord
? 'bg-club-gradient'
: (isCurrent ? 'bg-gradient-to-l from-amber-500 to-club-magenta' : 'bg-gradient-to-l from-club-purple to-club-lilac');
html += `
<button type="button" data-jump-week="${idx}"
class="week-battle-row w-full text-right p-3.5 sm:p-4 rounded-2xl border ${borderCls} transition flex flex-col gap-2 group cursor-pointer">
<div class="flex flex-wrap items-center justify-between gap-2">
<div class="flex items-center gap-2">
<span class="font-display font-extrabold text-sm sm:text-base text-club-ink group-hover:text-club-purple">${w.short_label}</span>
<span class="text-xs font-semibold text-slate-500" dir="ltr">${w.dates_short}</span>
${isRecord ? '<span class="px-2 py-0.5 rounded-full bg-club-magenta text-white text-[10.5px] font-extrabold">🏆 שיא הרבעון!</span>' : ''}
${isCurrent ? '<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10.5px] font-extrabold">חי עכשיו</span>' : ''}
</div>
<div class="flex items-center gap-3">
<span class="text-xs font-bold text-slate-600">${kingTxt}</span>
<span class="font-display font-black text-base sm:text-lg text-club-purple" dir="ltr">${Number(w.club_km).toLocaleString('en-US')} ק״מ</span>
</div>
</div>
<div class="w-full h-3 rounded-full bg-purple-100/80 overflow-hidden">
<div class="h-full rounded-full ${barGrad} transition-all duration-700" style="width:${pct}%"></div>
</div>
<div class="flex items-center justify-between text-[11.5px] text-slate-500 font-semibold">
<span>${w.active_runners} רצים פעילים • ${w.club_workouts} אימונים</span>
<span class="text-club-violet font-bold group-hover:underline">לפודיום השבוע &larr;</span>
</div>
</button>`;
});
weeksBattleEl.innerHTML = html;
weeksBattleEl.querySelectorAll('.week-battle-row').forEach(btn => {
btn.addEventListener('click', () => {
selectedWeekIdx = parseInt(btn.getAttribute('data-jump-week'), 10) || 0;
switchPodiumMode('weekly');
});
});
}
function switchPodiumMode(mode) {
currentMode = mode;
podiumModeBtns.forEach(btn => {
const active = btn.dataset.podiumMode === mode;
btn.className = active
? 'podium-mode-btn px-4 py-1.5 rounded-xl text-xs sm:text-sm font-extrabold transition bg-club-purple text-white shadow-sm whitespace-nowrap'
: 'podium-mode-btn px-4 py-1.5 rounded-xl text-xs sm:text-sm font-bold transition text-slate-600 hover:text-club-purple whitespace-nowrap';
});
if (!clubStatsCache) return;
if (mode === 'weekly') {
if (podiumMainTitleEl) podiumMainTitleEl.textContent = 'מלך השבוע בקילומטראז׳ — טופ 3';
weeklyNavBar.classList.remove('hidden');
updateWeekNavButtons();
const weeks = clubStatsCache.weeks_history || [];
if (weeks.length && weeks[selectedWeekIdx]) {
const w = weeks[selectedWeekIdx];
const sub = w.range_text + (w.club_km ? (' • סה״כ קבוצתי: ' + Number(w.club_km).toLocaleString('en-US') + ' ק״מ') : '');
drawPodiumBars(w.leaders, sub);
} else {
const legacyKey = selectedWeekIdx === 0 ? 'current_week' : 'previous_week';
const p = (clubStatsCache.podium && clubStatsCache.podium[legacyKey]) || { leaders: [], range_text: '' };
drawPodiumBars(p.leaders, p.range_text);
}
} else if (mode === 'quarter') {
if (podiumMainTitleEl) podiumMainTitleEl.textContent = 'מלך הרבעון האחרון בקילומטראז׳ — טופ 3';
weeklyNavBar.classList.add('hidden');
const qp = clubStatsCache.quarter_podium || (clubStatsCache.podium && clubStatsCache.podium.quarter) || { leaders: [], range_text: 'רבעון אחרון (90 יום)' };
drawPodiumBars(qp.leaders, qp.range_text);
} else if (mode === 'battle') {
if (podiumMainTitleEl) podiumMainTitleEl.textContent = 'תחרות בין שבועות — הקילומטראז׳ הקבוצתי';
weeklyNavBar.classList.add('hidden');
renderWeeksBattleView();
}
}
periodBtns.forEach(btn => btn.addEventListener('click', () => renderPeriodTotals(btn.dataset.statsPeriod)));
podiumModeBtns.forEach(btn => btn.addEventListener('click', () => switchPodiumMode(btn.dataset.podiumMode)));
if (weekSelectEl) {
weekSelectEl.addEventListener('change', () => {
selectedWeekIdx = parseInt(weekSelectEl.value, 10) || 0;
switchPodiumMode('weekly');
});
}
if (btnWeekOlder) {
btnWeekOlder.addEventListener('click', () => {
const weeks = (clubStatsCache && clubStatsCache.weeks_history) ? clubStatsCache.weeks_history : [];
if (selectedWeekIdx < weeks.length - 1) {
selectedWeekIdx++;
switchPodiumMode('weekly');
}
});
}
if (btnWeekNewer) {
btnWeekNewer.addEventListener('click', () => {
if (selectedWeekIdx > 0) {
selectedWeekIdx--;
switchPodiumMode('weekly');
}
});
}
function fetchCandidate(url, timeoutMs) {
return new Promise((resolve, reject) => {
const controller = new AbortController();
const timer = setTimeout(() => { controller.abort(); reject(new Error('timeout')); }, timeoutMs);
fetch(url, { cache: 'no-store', signal: controller.signal })
.then(res => {
if (!res.ok) throw new Error('HTTP ' + res.status);
return res.json();
})
.then(json => {
clearTimeout(timer);
if (json && json.status && Number(json.status.ecode) === 0 && json.data) {
resolve(json.data);
} else {
reject(new Error('Invalid payload'));
}
})
.catch(err => {
clearTimeout(timer);
reject(err);
});
});
}
const isLocal = window.location.protocol === 'file:' || window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1';
const candidates = isLocal
? [
'https://cp-runners.com/runlog/php/public_club_stats_api.php',
'https://cp-runners.com/public_club_stats_api.php'
]
: [
'./runlog/php/public_club_stats_api.php',
'./public_club_stats_api.php'
];
Promise.any(candidates.map(u => fetchCandidate(u, 4500)))
.then(data => {
clubStatsCache = data;
if (lblPeriodYear && data.year_label) {
lblPeriodYear.textContent = data.year_label;
}
if (!data.totals.quarter && data.totals.year) {
data.totals.quarter = {
km: Math.round(data.totals.year.km / 4),
workouts: Math.round(data.totals.year.workouts / 4),
hours: Math.round(data.totals.year.hours / 4)
};
}
selectedWeekIdx = (typeof data.default_week_offset === 'number')
? data.default_week_offset
: (data.default_podium === 'current_week' ? 0 : 1);
populateWeeksDropdown();
renderPeriodTotals('year');
switchPodiumMode('weekly');
})
.catch(() => {
clubStatsCache = {
totals: {
year:     { km: 130205,  workouts: 10474,  hours: 6336 },
quarter:  { km: 33400,   workouts: 2680,   hours: 1620 },
week:     { km: 1420,    workouts: 118,    hours: 124 },
all_time: { km: 2176449, workouts: 167382, hours: 181370 }
},
weeks_history: [],
quarter_podium: { range_text: 'רבעון אחרון', leaders: [] }
};
renderPeriodTotals('year');
podiumStageEl.classList.add('hidden');
podiumEmptyEl.classList.remove('hidden');
});
})();
(function () {
const filterBtns = document.querySelectorAll('.home-art-filter-btn');
const gridEl = document.getElementById('home-articles-grid');
let activeCat = 'all';

function escH(s) {
return String(s == null ? '' : s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
function initials(nm) {
const p = String(nm || 'ר').trim().split(/\s+/);
return p.length >= 2 ? (p[0].charAt(0) + p[p.length - 1].charAt(0)) : p[0].slice(0, 2);
}
function applyFilterToDom() {
document.querySelectorAll('.home-art-card').forEach(card => {
const cCat = card.getAttribute('data-art-cat') || '';
card.style.display = (activeCat === 'all' || cCat.indexOf(activeCat) !== -1) ? '' : 'none';
});
}
filterBtns.forEach(btn => {
btn.addEventListener('click', () => {
activeCat = btn.getAttribute('data-art-filter') || 'all';
filterBtns.forEach(b => {
const active = b.getAttribute('data-art-filter') === activeCat;
b.className = active
? 'home-art-filter-btn px-4 py-2 rounded-xl text-xs sm:text-sm font-extrabold transition bg-club-gradient text-white shadow-sm cursor-pointer'
: 'home-art-filter-btn px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition text-slate-600 hover:text-club-purple cursor-pointer';
});
applyFilterToDom();
});
});

function isOffsiteUrl(u) {
if (!u) return false;
const s = String(u).trim();
return /^https?:\/\//i.test(s) && !/^https?:\/\/(?:www\.)?cp-runners\.com(?:\/|$)/i.test(s);
}
function getHomeLinkLabel(u) {
const s = String(u || '').toLowerCase();
if (s.indexOf('shvoong.co.il') !== -1) return 'לקריאת הכתבה בשוונג ↗';
if (isOffsiteUrl(u)) return 'לקריאת הכתבה המלאה ↗';
return 'לקריאת המאמר &larr;';
}
const SHVOONG_HOME_ARTICLE = {
id: 900217608,
slug: 'how-fast-do-you-lose-running-fitness',
category: 'guides',
badge_label: '🎯 פיזיולוגיה ואימון • שוונג',
title: 'לא מה שחשבתם: כמה מהר מאבדים כושר ריצה?',
author_name: 'מגזין שוונג (Shvoong)',
author_photo: '',
read_minutes: 5,
external_url: 'https://www.shvoong.co.il/%d7%9c%d7%90-%d7%9e%d7%94-%d7%a9%d7%97%d7%a9%d7%91%d7%aa%d7%9d-%d7%9b%d7%9e%d7%94-%d7%9e%d7%94%d7%a8-%d7%9e%d7%90%d7%91%d7%93%d7%99%d7%9d-%d7%9b%d7%95%d7%a9%d7%a8-%d7%a8%d7%99%d7%a6%d7%94/217608/',
excerpt: 'חופשה, מחלה קלה או שבוע עמוס גרמו לכם לפספס כמה אימונים ואתם בטוחים שכל הכושר נעלם? מה באמת קורה לצח״מ (VO2max), לנפח הפלזמה ולסיבולת השרירית אחרי שבוע, שבועיים וחודש ללא ריצה — ומתי באמת מתחילה ירידה בכושר.',
reactions: {}
};

if (gridEl) {
fetch('./runlog/php/public_articles_api.php?action=list_public&home_only=1', { cache: 'no-store' })
.then(r => r.json())
.then(res => {
if (!res || !res.status || Number(res.status.ecode) !== 0 || !res.data || !res.data.articles || !res.data.articles.length) return;
const rawArr = res.data.articles.slice();
const hasShvoong = rawArr.some(x => String(x.external_url || '').toLowerCase().indexOf('217608') !== -1 || String(x.slug || '').toLowerCase() === 'how-fast-do-you-lose-running-fitness');
if (!hasShvoong) {
rawArr.splice(Math.min(2, rawArr.length), 0, SHVOONG_HOME_ARTICLE);
}
const items = rawArr.slice(0, 6);
let html = '';
items.forEach(a => {
const href = a.external_url ? a.external_url : ('./articles.html#' + (a.slug || ('article-' + a.id)));
const offsite = isOffsiteUrl(href);
const targetAttr = offsite ? ' target="_blank" rel="noopener noreferrer"' : '';
const readLbl = getHomeLinkLabel(href);
const isMem = a.category === 'members';
const pillCls = isMem ? 'bg-pink-100 text-club-magenta' : 'bg-purple-100 text-club-purple';
const linkCls = isMem ? 'text-club-magenta' : 'text-club-purple';
const avatarHtml = a.author_photo
? '<img src="' + escH(a.author_photo) + '" alt="' + escH(a.author_name) + '" class="w-7 h-7 rounded-full object-cover border border-purple-300 shrink-0" width="28" height="28">'
: '<span class="w-7 h-7 rounded-full bg-club-gradient text-white text-[10.5px] font-extrabold inline-flex items-center justify-center shrink-0">' + escH(initials(a.author_name)) + '</span>';
let reactSum = 0;
if (a.reactions) { Object.keys(a.reactions).forEach(k => { reactSum += Number(a.reactions[k].count || 0); }); }
const metaRight = reactSum > 0 ? ('🔥 ' + reactSum) : (a.read_minutes + ' דק׳ קריאה');
html += '<article data-art-cat="' + escH(a.category) + '" class="home-art-card rounded-3xl bg-club-surface hover:bg-white border border-purple-100 hover:border-club-pink/60 p-6 shadow-sm hover:shadow-xl transition-all duration-300 flex flex-col justify-between group">' +
'<div class="space-y-3">' +
'<div class="flex items-center justify-between gap-2">' +
'<span class="px-3 py-1 rounded-full ' + pillCls + ' text-xs font-extrabold">' + escH(a.badge_label || 'מאמר רצי הבירה') + '</span>' +
'<span class="text-xs font-semibold text-slate-400">' + escH(metaRight) + '</span>' +
'</div>' +
'<h3 class="font-display font-extrabold text-xl text-club-ink group-hover:text-club-purple transition leading-snug"><a href="' + escH(href) + '"' + targetAttr + '>' + escH(a.title) + '</a></h3>' +
'<p class="text-slate-600 text-sm leading-relaxed">' + escH(a.excerpt || '') + '</p>' +
'</div>' +
'<div class="mt-6 pt-4 border-t border-purple-100 flex items-center justify-between text-xs font-extrabold">' +
'<div class="flex items-center gap-2 text-slate-600">' + avatarHtml + '<span class="truncate max-w-[140px]">' + escH(a.author_name || 'מועדון רצי הבירה') + '</span></div>' +
'<a href="' + escH(href) + '"' + targetAttr + ' class="' + linkCls + ' group-hover:underline">' + readLbl + '</a>' +
'</div></article>';
});
gridEl.innerHTML = html;
applyFilterToDom();
})
.catch(() => {});
}
})();
});
}


/* ==========================================================================
   Capital Runners — Dynamic Event Albums Gallery & WebP Auto-Upgrade
   ========================================================================== */
(function () {
    var isEn = ((document.documentElement.lang || '').toLowerCase() === 'en');
    var rootPrefix = isEn ? '../' : './';
    var apiUrl = rootPrefix + 'runlog/php/public_gallery_api.php?action=list_public&include_photos=1';

    var state = {
        albums: [],
        filter: 'all',
        activeAlbumIdx: -1,
        activePhotoIdx: 0,
        isAdmin: false
    };

    function esc(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
    }

    function resolveImg(rel) {
        if (!rel) return rootPrefix + 'hero.jpeg';
        if (/^https?:\/\//i.test(rel)) return rel;
        return rootPrefix + String(rel).replace(/^\.\.?\//, '');
    }

    function upgradeCoreImagesToWebp(coreMap) {
        if (!coreMap) return;
        document.querySelectorAll('img[src]').forEach(function (img) {
            var s = img.getAttribute('src') || '';
            if (coreMap.hero && /(^|\/)hero\.jpe?g$/i.test(s)) {
                img.setAttribute('src', s.replace(/hero\.jpe?g$/i, 'hero.webp'));
            } else if (coreMap.team1 && /(^|\/)team1\.jpe?g$/i.test(s)) {
                img.setAttribute('src', s.replace(/team1\.jpe?g$/i, 'team1.webp'));
            } else if (coreMap.race && /(^|\/)race\.jpe?g$/i.test(s)) {
                img.setAttribute('src', s.replace(/race\.jpe?g$/i, 'race.webp'));
            } else if (coreMap.logo && /(^|\/)logo\.jpe?g$/i.test(s)) {
                img.setAttribute('src', s.replace(/logo\.jpe?g$/i, 'logo.webp'));
            }
        });
    }

    function getFilteredAlbums() {
        return state.albums.filter(function (a) {
            if (!a.show_on_home && state.filter === 'all') return false;
            if (state.filter === 'all') return true;
            return a.category_key === state.filter;
        });
    }

    function renderFilterPills() {
        var bar = document.getElementById('home-gallery-filters');
        if (!bar) return;
        var cats = isEn ? [
            { k: 'all',             lbl: 'All Events' },
            { k: 'world_marathons', lbl: '🌍 Marathons Abroad' },
            { k: 'races',           lbl: '🏁 Races in Israel' },
            { k: 'workouts',        lbl: '🏟️ Workouts' },
            { k: 'community',       lbl: '💜 Community' }
        ] : [
            { k: 'all',             lbl: 'כל האירועים' },
            { k: 'world_marathons', lbl: '🌍 מרתונים בעולם' },
            { k: 'races',           lbl: '🏁 תחרויות בישראל' },
            { k: 'workouts',        lbl: '🏟️ אימונים בירושלים' },
            { k: 'community',       lbl: '💜 הווי וקהילה' }
        ];
        var html = '';
        cats.forEach(function (c) {
            var active = (state.filter === c.k);
            var cls = active
                ? 'px-4 py-2 rounded-xl text-xs sm:text-sm font-extrabold transition bg-club-gradient text-white shadow-sm cursor-pointer'
                : 'px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition text-slate-600 hover:text-club-purple cursor-pointer';
            html += '<button type="button" data-gal-cat="' + c.k + '" class="gal-filter-btn ' + cls + '">' + c.lbl + '</button>';
        });
        bar.innerHTML = html;
        bar.querySelectorAll('.gal-filter-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                state.filter = btn.getAttribute('data-gal-cat') || 'all';
                renderFilterPills();
                renderAlbumsGrid();
            });
        });

        var admSlot = document.getElementById('home-gallery-admin-slot');
        if (admSlot) {
            if (state.isAdmin) {
                admSlot.innerHTML = '<a href="' + rootPrefix + 'runlog/gallery_admin.php" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-amber-400 hover:bg-amber-300 text-[#1E1035] font-extrabold text-xs sm:text-sm shadow transition">' +
                    (isEn ? '⚙️ Manage Albums & Upload Folder' : '⚙️ ניהול גלריה והעלאת תיקיית אירוע') + '</a>';
            } else {
                admSlot.innerHTML = '';
            }
        }
    }

    function renderAlbumsGrid() {
        var grid = document.getElementById('home-gallery-grid');
        if (!grid || !state.albums.length) return;
        var list = getFilteredAlbums();
        if (!list.length) {
            grid.innerHTML = '<div class="col-span-full text-center py-10 text-slate-500 font-bold text-sm">' +
                (isEn ? 'No albums in this category yet — switch to All Events above.' : 'עדיין אין תיקיות אירועים בקטגוריה זו — בחרו "כל האירועים" למעלה.') +
            '</div>';
            return;
        }
        var alignCls = isEn ? 'text-left' : 'text-right';
        var html = '';
        list.forEach(function (a) {
            var catTxt = isEn ? (a.category_label_en || a.category_label) : a.category_label;
            var titleTxt = isEn ? (a.title_en || a.title) : a.title;
            var dateBadge = a.date_display ? (' • ' + a.date_display) : '';
            var countTxt = (a.photo_count || (a.photos ? a.photos.length : 1));
            var countPill = isEn ? (countTxt + (countTxt === 1 ? ' photo' : ' photos')) : (countTxt + (countTxt === 1 ? ' תמונה' : ' תמונות'));
            var coverSrc = resolveImg(a.cover_thumb_path || a.cover_path);

            html += '<button type="button" data-open-album="' + a.id + '" class="gal-album-card group relative rounded-3xl overflow-hidden shadow-lg border-2 border-white h-72 ' + alignCls + ' focus:outline-none cursor-pointer">' +
                '<img src="' + esc(coverSrc) + '" alt="' + esc(titleTxt) + '" width="' + (a.cover_w || 1200) + '" height="' + (a.cover_h || 800) + '" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">' +
                '<div class="absolute inset-0 bg-gradient-to-t from-plum-950/90 via-plum-950/25 to-transparent"></div>' +
                '<span class="absolute top-3.5 left-3.5 px-2.5 py-1 rounded-full bg-plum-950/75 backdrop-blur-sm border border-white/20 text-white text-[11px] font-extrabold">📸 ' + esc(countPill) + '</span>' +
                '<div class="absolute bottom-4 inset-x-5 flex items-end justify-between gap-2 text-white">' +
                    '<div class="min-w-0">' +
                        '<span class="block text-[11px] font-extrabold text-club-lilac uppercase tracking-wider truncate">' + esc(catTxt + dateBadge) + '</span>' +
                        '<p class="font-display font-extrabold text-base sm:text-lg leading-snug truncate">' + esc(titleTxt) + '</p>' +
                    '</div>' +
                    '<span class="w-9 h-9 rounded-xl bg-white/20 backdrop-blur-sm flex items-center justify-center group-hover:bg-club-magenta transition shrink-0">' +
                        '<svg class="w-4 h-4"><use href="#cr-icon-zoom"/></svg>' +
                    '</span>' +
                '</div>' +
            '</button>';
        });
        grid.innerHTML = html;
        grid.querySelectorAll('.gal-album-card').forEach(function (card) {
            card.addEventListener('click', function () {
                var aid = parseInt(card.getAttribute('data-open-album'), 10);
                openAlbumModalById(aid, 0);
            });
        });
    }

    function ensureAlbumModalDom() {
        var existing = document.getElementById('album-viewer-modal');
        if (existing) return existing;
        var wrap = document.createElement('div');
        wrap.id = 'album-viewer-modal';
        wrap.className = 'fixed inset-0 z-[70] hidden bg-plum-950/95 backdrop-blur-md flex flex-col overflow-y-auto p-3 sm:p-6';
        wrap.innerHTML =
            '<div class="max-w-6xl w-full mx-auto my-auto bg-[#1A0B2E] border border-purple-400/25 rounded-3xl shadow-2xl overflow-hidden text-white" onclick="event.stopPropagation()">' +
                '<div class="px-5 sm:px-7 py-4 bg-[#120721] border-b border-purple-400/20 flex flex-wrap items-center justify-between gap-3">' +
                    '<div class="min-w-0">' +
                        '<div id="avm-cat" class="text-xs font-extrabold text-club-lilac uppercase tracking-wider"></div>' +
                        '<h3 id="avm-title" class="font-display font-black text-lg sm:text-2xl text-white leading-tight"></h3>' +
                        '<p id="avm-desc" class="text-xs sm:text-sm text-purple-200/85 mt-0.5"></p>' +
                    '</div>' +
                    '<div class="flex items-center gap-2 shrink-0">' +
                        '<span id="avm-counter" class="px-3 py-1 rounded-full bg-white/10 text-xs font-extrabold text-purple-200" dir="ltr"></span>' +
                        '<button type="button" id="avm-close-btn" class="w-9 h-9 rounded-xl bg-white/15 hover:bg-club-magenta text-white font-extrabold flex items-center justify-center transition cursor-pointer">✕</button>' +
                    '</div>' +
                '</div>' +
                '<div class="p-4 sm:p-6 space-y-5">' +
                    '<div class="relative flex items-center justify-center bg-[#120721] rounded-2xl border border-white/10 overflow-hidden min-h-[260px] sm:min-h-[420px]">' +
                        '<button type="button" id="avm-prev-photo" aria-label="Previous photo" class="absolute right-3 z-10 w-10 h-10 rounded-full bg-plum-950/80 hover:bg-club-magenta border border-white/25 text-white font-black flex items-center justify-center transition cursor-pointer">❯</button>' +
                        '<img id="avm-main-img" src="" alt="" class="max-h-[64vh] w-auto max-w-full object-contain block mx-auto">' +
                        '<button type="button" id="avm-next-photo" aria-label="Next photo" class="absolute left-3 z-10 w-10 h-10 rounded-full bg-plum-950/80 hover:bg-club-magenta border border-white/25 text-white font-black flex items-center justify-center transition cursor-pointer">❮</button>' +
                    '</div>' +
                    '<p id="avm-caption" class="text-center text-sm font-bold text-purple-100 empty:hidden"></p>' +
                    '<div id="avm-thumbs-strip" class="flex items-center gap-2.5 overflow-x-auto pb-2 pt-1"></div>' +
                    '<div class="pt-4 border-t border-purple-400/20 space-y-2.5">' +
                        '<div class="text-xs font-extrabold text-purple-300 uppercase tracking-wider">' + (isEn ? 'Switch to another event album:' : 'מעבר מהיר לעוד אירועים ותחרויות:') + '</div>' +
                        '<div id="avm-other-albums" class="flex flex-wrap items-center gap-2"></div>' +
                    '</div>' +
                '</div>' +
            '</div>';
        document.body.appendChild(wrap);

        wrap.addEventListener('click', closeAlbumModal);
        document.getElementById('avm-close-btn').addEventListener('click', closeAlbumModal);
        document.getElementById('avm-prev-photo').addEventListener('click', function () { stepPhoto(-1); });
        document.getElementById('avm-next-photo').addEventListener('click', function () { stepPhoto(1); });
        document.addEventListener('keydown', function (e) {
            if (wrap.classList.contains('hidden')) return;
            if (e.key === 'Escape') closeAlbumModal();
            else if (e.key === 'ArrowLeft') stepPhoto(isEn ? -1 : 1);
            else if (e.key === 'ArrowRight') stepPhoto(isEn ? 1 : -1);
        });
        return wrap;
    }

    function closeAlbumModal() {
        var m = document.getElementById('album-viewer-modal');
        if (m) m.classList.add('hidden');
        document.body.style.overflow = '';
    }

    function stepPhoto(delta) {
        var alb = state.albums[state.activeAlbumIdx];
        if (!alb || !alb.photos || !alb.photos.length) return;
        var n = alb.photos.length;
        state.activePhotoIdx = (state.activePhotoIdx + delta + n) % n;
        renderModalContent();
    }

    function openAlbumModalById(albumId, photoIdx) {
        var idx = -1;
        for (var i = 0; i < state.albums.length; i++) {
            if (Number(state.albums[i].id) === Number(albumId)) { idx = i; break; }
        }
        if (idx === -1) return;
        state.activeAlbumIdx = idx;
        state.activePhotoIdx = photoIdx || 0;
        var m = ensureAlbumModalDom();
        renderModalContent();
        m.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function renderModalContent() {
        var alb = state.albums[state.activeAlbumIdx];
        if (!alb) return;
        var photos = (alb.photos && alb.photos.length)
            ? alb.photos
            : [{ id: 0, file_path: alb.cover_path, thumb_path: alb.cover_thumb_path, caption: alb.title }];
        if (state.activePhotoIdx >= photos.length) state.activePhotoIdx = 0;
        var cur = photos[state.activePhotoIdx];

        var catTxt = isEn ? (alb.category_label_en || alb.category_label) : alb.category_label;
        var titleTxt = isEn ? (alb.title_en || alb.title) : alb.title;
        document.getElementById('avm-cat').textContent = catTxt + (alb.date_display ? (' • ' + alb.date_display) : '');
        document.getElementById('avm-title').textContent = titleTxt;
        document.getElementById('avm-desc').textContent = alb.description || '';
        document.getElementById('avm-counter').textContent = (state.activePhotoIdx + 1) + ' / ' + photos.length;

        var mainImg = document.getElementById('avm-main-img');
        var fullUrl = resolveImg(cur.file_path);
        var thumbUrl = resolveImg(cur.thumb_path || cur.file_path);
        mainImg.onerror = function () {
            if (thumbUrl && mainImg.src.indexOf(cur.thumb_path) === -1 && fullUrl !== thumbUrl) {
                mainImg.onerror = null;
                mainImg.src = thumbUrl;
            }
        };
        mainImg.src = fullUrl;
        mainImg.alt = cur.caption || titleTxt;
        document.getElementById('avm-caption').textContent = cur.caption || '';

        var prevBtn = document.getElementById('avm-prev-photo');
        var nextBtn = document.getElementById('avm-next-photo');
        prevBtn.style.display = photos.length > 1 ? 'flex' : 'none';
        nextBtn.style.display = photos.length > 1 ? 'flex' : 'none';

        // Thumbnails strip
        var strip = document.getElementById('avm-thumbs-strip');
        if (photos.length > 1) {
            var thHtml = '';
            photos.forEach(function (p, pIdx) {
                var act = (pIdx === state.activePhotoIdx);
                var bCls = act ? 'border-pink-400 ring-2 ring-pink-400 opacity-100' : 'border-white/20 opacity-60 hover:opacity-100';
                thHtml += '<button type="button" data-pidx="' + pIdx + '" class="avm-thumb-btn shrink-0 w-16 h-16 sm:w-20 sm:h-16 rounded-xl overflow-hidden border-2 ' + bCls + ' transition cursor-pointer">' +
                    '<img src="' + esc(resolveImg(p.thumb_path || p.file_path)) + '" alt="" class="w-full h-full object-cover">' +
                '</button>';
            });
            strip.innerHTML = thHtml;
            strip.style.display = 'flex';
            strip.querySelectorAll('.avm-thumb-btn').forEach(function (b) {
                b.addEventListener('click', function () {
                    state.activePhotoIdx = parseInt(b.getAttribute('data-pidx'), 10) || 0;
                    renderModalContent();
                });
            });
        } else {
            strip.innerHTML = '';
            strip.style.display = 'none';
        }

        // Switcher for other event albums
        var othersEl = document.getElementById('avm-other-albums');
        var oHtml = '';
        state.albums.forEach(function (other) {
            var isCur = (Number(other.id) === Number(alb.id));
            var oTitle = isEn ? (other.title_en || other.title) : other.title;
            var oCat = isEn ? (other.category_label_en || other.category_label) : other.category_label;
            var cls = isCur
                ? 'px-3.5 py-1.5 rounded-full bg-club-gradient text-white text-xs font-extrabold shadow cursor-default'
                : 'px-3.5 py-1.5 rounded-full bg-white/10 hover:bg-white/20 border border-purple-300/25 text-purple-100 text-xs font-bold transition cursor-pointer';
            oHtml += '<button type="button" data-switch-alb="' + other.id + '" class="avm-alb-chip ' + cls + '">' +
                esc(oCat + ' — ' + oTitle) + ' (' + (other.photo_count || 1) + ')' +
            '</button>';
        });
        othersEl.innerHTML = oHtml;
        othersEl.querySelectorAll('.avm-alb-chip').forEach(function (chip) {
            chip.addEventListener('click', function () {
                var nextId = parseInt(chip.getAttribute('data-switch-alb'), 10);
                if (nextId && nextId !== Number(alb.id)) {
                    openAlbumModalById(nextId, 0);
                }
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (!document.getElementById('home-gallery-grid')) return;
        fetch(apiUrl, { cache: 'no-store', credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res || !res.status || Number(res.status.ecode) !== 0 || !res.data) return;
                upgradeCoreImagesToWebp(res.data.core_webp);
                state.isAdmin = !!(res.data.viewer && res.data.viewer.is_admin);
                state.albums = res.data.albums || [];
                if (state.albums.length) {
                    renderFilterPills();
                    renderAlbumsGrid();
                }
            })
            .catch(function () {});
    });
})();
