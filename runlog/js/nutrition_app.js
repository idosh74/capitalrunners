/**
 * אפליקציית יומן תזונה, קלוריות, מעקב משקל והמלצות דו-לשונית לרצים (עברית + English)
 * נתיב בשרת: public_html/runlog/js/nutrition_app.js
 */
(function (window) {
"use strict";

var NE = window.NutritionEngine;
var BOOT = window.NUT_BOOT || {};
var GUEST_KEY = "cpr_nut_guest_token_v1";
var LEARNED_KEY = "cpr_nut_learned_foods_v1";
var LANG_KEY = "cpr_nut_lang_v1";

var MEALS = [
  { id: "breakfast", he: "ארוחת בוקר", en: "Breakfast", budgetKey: "breakfastBudget" },
  { id: "morning_snack", he: "ביניים בוקר", en: "Morning Snack", budgetKey: "morningSnackBudget" },
  { id: "lunch", he: "ארוחת צהריים", en: "Lunch", budgetKey: "lunchBudget" },
  { id: "afternoon_snack", he: "ביניים אחה״צ", en: "Afternoon Snack", budgetKey: "afternoonSnackBudget" },
  { id: "dinner", he: "ארוחת ערב", en: "Dinner", budgetKey: "dinnerBudget" },
  { id: "night_snack", he: "נשנוש לילה", en: "Night Snack", budgetKey: "nightSnackBudget" }
];

var WORKOUT_TYPES = [
  { id: "run", he: "ריצה", en: "Running" },
  { id: "strength", he: "כוח", en: "Strength" },
  { id: "crossfit", he: "קרוספיט", en: "CrossFit" },
  { id: "yoga", he: "פילאטיס/יוגה", en: "Pilates / Yoga" },
  { id: "swim", he: "שחייה", en: "Swimming" },
  { id: "cycling", he: "אופניים", en: "Cycling" },
  { id: "walk", he: "הליכה", en: "Walking" },
  { id: "tennis", he: "טניס", en: "Tennis" },
  { id: "padel", he: "פאדל", en: "Padel" },
  { id: "other", he: "ספורט אחר", en: "Other Sport" }
];

var INTENSITIES = [
  { id: "light", he: "קל", en: "Easy" },
  { id: "moderate", he: "בינוני", en: "Moderate" },
  { id: "hard", he: "חזק / איכות", en: "Hard / Quality" }
];

function detectInitialLang() {
  try {
    var sp = new URLSearchParams(window.location.search || "");
    var qLang = (sp.get("lang") || "").toLowerCase();
    if (qLang === "en" || qLang === "he") {
      localStorage.setItem(LANG_KEY, qLang);
      return qLang;
    }
    var saved = localStorage.getItem(LANG_KEY);
    if (saved === "en" || saved === "he") return saved;
  } catch (_e) {}
  return BOOT.initialLang === "en" ? "en" : "he";
}

function getRlAuthToken() {
  if (BOOT.rlAuth) return BOOT.rlAuth;
  try {
    var sp = new URLSearchParams(window.location.search || "");
    if (sp.get("rl_auth")) return sp.get("rl_auth");
  } catch (_e) {}
  return "";
}

// ניקוי פרמטר rl_auth משורת הכתובת לאחר שהוגדר ב-Cookie ובזיכרון
(function cleanAuthFromAddressBar() {
  try {
    var sp = new URLSearchParams(window.location.search || "");
    if (sp.has("rl_auth") && window.history && history.replaceState) {
      BOOT.rlAuth = BOOT.rlAuth || sp.get("rl_auth") || "";
      sp.delete("rl_auth");
      var q = sp.toString();
      history.replaceState(null, "", window.location.pathname + (q ? "?" + q : "") + (window.location.hash || ""));
    }
  } catch (_e) {}
})();

function todayIso() {
  var d = new Date();
  var p = function (n) { return String(n).padStart(2, "0"); };
  return d.getFullYear() + "-" + p(d.getMonth() + 1) + "-" + p(d.getDate());
}

function shiftIso(iso, days) {
  var d = new Date(iso + "T12:00:00");
  d.setDate(d.getDate() + days);
  var p = function (n) { return String(n).padStart(2, "0"); };
  return d.getFullYear() + "-" + p(d.getMonth() + 1) + "-" + p(d.getDate());
}

function defaultMealByHour() {
  var h = new Date().getHours() + new Date().getMinutes() / 60;
  if (h < 4) return "night_snack";
  if (h < 9.5) return "breakfast";
  if (h < 12) return "morning_snack";
  if (h < 15.5) return "lunch";
  if (h < 18.5) return "afternoon_snack";
  if (h < 21.5) return "dinner";
  return "night_snack";
}

var state = {
  lang: detectInitialLang(),
  date: todayIso(),
  data: null,
  history: null,
  suggestMeal: defaultMealByHour(),
  suggestSeed: 1,
  modalMeal: defaultMealByHour(),
  activeAddTab: "auto",
  searchCat: null,
  pickedFood: null,
  pickedMode: "g",
  customBasis: "100g",
  profSex: "male",
  profGoalMode: "maintain",
  editingWorkout: null,
  woType: "run",
  woIntensity: "moderate",
  pendingEstimate: null,
  photoData: null,
  confirmDeleteId: null
};

function isEn() { return state.lang === "en"; }
function T(he, en) { return isEn() ? en : he; }
function mealLabel(m) { return isEn() ? m.en : m.he; }
function fmt(n) { return Math.round(Number(n) || 0).toLocaleString(isEn() ? "en-US" : "he-IL"); }
function fmtG(n) {
  var v = Number(n) || 0;
  return v < 10 ? String(Math.round(v * 10) / 10) : fmt(v);
}
function esc(s) {
  var d = document.createElement("div");
  d.textContent = String(s == null ? "" : s);
  return d.innerHTML;
}
function prettyDate(iso) {
  try {
    var d = new Date(iso + "T12:00:00");
    return d.toLocaleDateString(isEn() ? "en-US" : "he-IL", { weekday: "long", day: "numeric", month: "long" });
  } catch (_e) { return iso; }
}

function getGuestToken() {
  try {
    var t = localStorage.getItem(GUEST_KEY) || "";
    if (!t) {
      var arr = new Uint8Array(16);
      if (window.crypto && crypto.getRandomValues) crypto.getRandomValues(arr);
      else for (var i = 0; i < 16; i++) arr[i] = Math.floor(Math.random() * 256);
      t = Array.from(arr).map(function (b) { return b.toString(16).padStart(2, "0"); }).join("");
      localStorage.setItem(GUEST_KEY, t);
    }
    return t;
  } catch (_e) { return ""; }
}

function readLearnedFoods() {
  try {
    var raw = localStorage.getItem(LEARNED_KEY);
    if (!raw) return [];
    var arr = JSON.parse(raw);
    return Array.isArray(arr) ? arr : [];
  } catch (_e) { return []; }
}

function saveLearnedEstimate(est) {
  try {
    if (!est || !Array.isArray(est.items)) return;
    var learned = readLearnedFoods();
    est.items.forEach(function (it) {
      if (!(it.quantity > 0) || !(it.calories > 0)) return;
      var nm = String(it.name || "").replace(/\([^)]*\)/g, " ").replace(/\s+/g, " ").trim();
      if (nm.length < 2 || NE.findFood(nm)) return;
      var per = function (v) { return Math.round(((Number(v) || 0) / it.quantity) * 100) / 100; };
      var fObj = it.unit === "unit"
        ? { name: nm, category: "מותאם אישית", kcal100: per(it.calories), macros: { protein: per(it.proteinG), carbs: per(it.carbsG), fat: per(it.fatG) }, unit: { label: it.unitLabel || T("יחידה", "piece"), grams: 100 } }
        : { name: nm, category: "מותאם אישית", kcal100: Math.round((it.calories / it.quantity) * 1000) / 10, macros: { protein: Math.round(((it.proteinG || 0) / it.quantity) * 1000) / 10, carbs: Math.round(((it.carbsG || 0) / it.quantity) * 1000) / 10, fat: Math.round(((it.fatG || 0) / it.quantity) * 1000) / 10 }, liquid: it.unit === "ml" };
      learned = learned.filter(function (x) { return x.name !== nm; });
      learned.push(fObj);
    });
    localStorage.setItem(LEARNED_KEY, JSON.stringify(learned.slice(-150)));
  } catch (_e) {}
}

function showToast(msg) {
  var el = document.getElementById("nutToast");
  if (!el) return;
  el.textContent = msg;
  el.style.display = "block";
  clearTimeout(showToast._t);
  showToast._t = setTimeout(function () { el.style.display = "none"; }, 3400);
}

function apiCall(action, payload) {
  var body = Object.assign({
    action: action,
    lang: state.lang,
    guest_token: getGuestToken(),
    rl_auth: getRlAuthToken()
  }, payload || {});
  return fetch("php/nutrition_api.php", {
    method: "POST",
    credentials: "same-origin",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(body)
  }).then(function (r) { return r.json(); });
}

function applyStaticLangDom() {
  var dir = isEn() ? "ltr" : "rtl";
  var root = document.getElementById("nutAppRoot");
  if (root) root.setAttribute("dir", dir);
  document.querySelectorAll(".nut_modal_backdrop").forEach(function (m) {
    m.setAttribute("dir", dir);
  });

  var pubHdr = document.getElementById("nutPublicHeader");
  if (pubHdr) {
    pubHdr.setAttribute("dir", dir);
    document.getElementById("nutPubBrandLink").setAttribute("href", isEn() ? "../en/" : "../");
    document.getElementById("nutPubBrandTitle").textContent = T("מועדון רצי הבירה", "Capital Runners Jerusalem");
    document.getElementById("nutPubBrandSub").textContent = T("מחשבון תזונה, קלוריות וחלבון לרצים", "Runner Nutrition, Calories & Macros");
    document.getElementById("nutPubLangBtn").textContent = T("🌐 EN", "🌐 עברית");
    document.getElementById("nutPubHomeLink").textContent = T("🏠 דף הבית", "🏠 Home");
    document.getElementById("nutPubHomeLink").setAttribute("href", isEn() ? "../en/" : "../");
    document.getElementById("nutPubPaceLink").textContent = T("⏱️ מחשבון קצב", "⏱️ Pace Calc");
    document.getElementById("nutPubPaceLink").setAttribute("href", isEn() ? "../pace.html?lang=en" : "../pace.html");
    document.getElementById("nutPubLoginLink").textContent = T("🔑 התחברות חברי מועדון (RunLog)", "🔑 Member Login (RunLog)");
  }

  var setTxt = function (id, he, en) {
    var el = document.getElementById(id);
    if (el) el.textContent = T(he, en);
  };
  var setPh = function (id, he, en) {
    var el = document.getElementById(id);
    if (el) el.setAttribute("placeholder", T(he, en));
  };

  setTxt("nutAppLangBtn", "🌐 EN", "🌐 עברית");
  setTxt("nutBtnOpenWeight", "⚖️ שקילה ומגמה", "⚖️ Weight Trend");
  setTxt("nutBtnOpenProfile", "⚙️ פרופיל ויעדים", "⚙️ Profile & Goals");
  setTxt("nutPrevDayBtn", isEn() ? "← Prev Day" : "→ יום קודם", "← Prev Day");
  setTxt("nutNextDayBtn", isEn() ? "Next Day →" : "יום הבא ←", "Next Day →");
  setTxt("nutTodayBtn", "היום", "Today");
  setTxt("nutAddMainBtn", "➕ הוסף מאכל / תאר ארוחה", "➕ Add Food / Describe Meal");
  setTxt("nutAddWoTopBtn", "🏃 + אימון", "🏃 + Workout");
  setTxt("nutHeroRingCap", "מההוצאה", "of burn");
  setTxt("nutKpiBurnLbl", "סך הוצאה", "Total Burn");
  setTxt("nutKpiEatenLbl", "נאכל היום", "Eaten");
  setTxt("nutDailyTargetInlineLbl", "יעד אכילה יומי:", "Daily Eating Target:");
  setTxt("nutRecsHeading", "🎯 תובנות והמלצות תזונה לרצים", "🎯 Runner Fueling & Recovery Insights");
  setTxt("nutMacrosHeading", "חלבון · פחמימות · שומן", "Protein · Carbs · Fat");
  setTxt("nutSuggestHeading", "💡 מה עוד אפשר לאכול היום?", "💡 What Else Can I Eat Today?");
  setTxt("nutRefreshSuggestBtn", "🔄 הצעות אחרות", "🔄 More Ideas");
  setTxt("nutWoSectionHeading", "🏃 אימונים וצעדים ביום זה", "🏃 Workouts & Steps");
  setTxt("nutAddExtraWoBtn", "+ הוסף אימון משלים", "+ Add Workout");
  setTxt("nutStepsTitleLbl", "👣 צעדים יומיים (מחוץ לאימונים מחושבים בנפרד):", "👣 Daily Steps (outside workouts):");
  setTxt("nutSaveStepsBtn", "שמור צעדים", "Save Steps");
  setTxt("nutHistoryHeading", "📅 14 הימים האחרונים", "📅 Last 14 Days");
  setTxt("nutHistorySub", "לחיצה על כל יום פותחת את הפירוט המלא שלו", "Click any day to open its full food & workout log");

  // Modal static labels
  setTxt("nutLblWhichMeal", "לאיזו ארוחה להוסיף?", "Add to which meal?");
  setTxt("nutTabBtnAuto", "⚡ תיאור מהיר", "⚡ Instant Text");
  setTxt("nutTabBtnPhoto", "📸 צילום צלחת (AI)", "📸 AI Meal Photo");
  setTxt("nutTabBtnSearch", "🔍 חיפוש במאגר (395)", "🔍 Food Database (395)");
  setTxt("nutTabBtnCustom", "✍️ הזנה ידנית", "✍️ Custom Entry");
  setTxt("nutLblFreeText", "כתוב חופשי מה אכלת (בעברית או באנגלית — מחשב מיד):", "Type what you ate (in English or Hebrew — instant calculation):");
  setPh("nutAutoText", "למשל: 2 פרוסות לחם מלא עם קוטג' 3% וסלט בלי שמן", "e.g. 2 slices whole wheat bread with cottage 3% and salad without oil");
  setTxt("nutBtnCalcFast", "חשב קלוריות ומאקרו", "Calculate Calories & Macros");
  setTxt("nutDeepTextAiBtn", "✨ פירוק ב-AI", "✨ AI Breakdown");
  setTxt("nutPhotoUploadLbl", "📸 צלם ארוחה או בחר תמונה מהגלריה", "📸 Take Photo or Choose Meal Image");
  setPh("nutPhotoNoteInput", "הערה אופציונלית (למשל: חצי מנה, בלי רוטב)...", "Optional note (e.g. half portion, no dressing)...");
  setTxt("nutRunPhotoAiBtn", "✨ נתח תמונה וחשב קלוריות", "✨ Analyze Photo & Macros");
  setTxt("nutPhotoPrivacyNote", "התמונה מוקטנת מקומית ואינה נשמרת בשרת (מועברת לניתוח חד-פעמי ב-Google Gemini).", "Image is resized locally and never stored on the server (analyzed once via Google Gemini).");
  setPh("nutSearchQuery", "חפש מאכל בעברית או באנגלית... (קוטג', חזה עוף, ג'ל, טונה)", "Search food in English or Hebrew... (chicken breast, cottage 3%, gel, tuna)");
  setTxt("nutLblCustName", "שם המאכל", "Food Name");
  setPh("nutCustName", "למשל: שייק התאוששות ביתי", "e.g. Homemade Recovery Smoothie");
  setTxt("nutCustMode100", "ערכים ל-100 גרם", "Per 100g");
  setTxt("nutCustModeUnit", "ערכים ליחידה / מנה", "Per Unit / Serving");
  setTxt("nutLblCustUnitName", "שם היחידה", "Unit Name (slice / cup / scoop)");
  setTxt("nutLblCustMacros", "חלבון / פחמימות / שומן בגרמים (לא חובה)", "Protein / Carbs / Fat in grams (optional)");
  setTxt("nutLblCustSaveReuse", "שמור ב\"המאכלים שלי\" לשימוש מהיר", "Save to \"My Custom Foods\" for quick reuse");
  setTxt("nutBtnCustSubmit", "הוסף ליומן התזונה", "Add to Diary");

  setTxt("nutProfModalTitle", "⚙️ הפרופיל והיעדים האישיים שלי", "⚙️ My Profile & Nutrition Targets");
  setTxt("nutProfIntroNote",
    "הפרטים נשמרים אוטומטית לפרופיל שלך כך שלא תצטרך להזין אותם שוב, ומשמשים לחישוב שריפת הקלוריות בריצות ויעד החלבון היומי.",
    "Saved automatically to your profile so you won't need to re-enter them — used for run calorie burn and daily protein targets.");
  setTxt("nutLblProfName", "שם תצוגה (אופציונלי לאורחים)", "Display Name");
  setPh("nutProfName", "השם שלך", "Your name");
  setTxt("nutSexMale", "גבר", "Male");
  setTxt("nutSexFemale", "אישה", "Female");
  setTxt("nutLblProfAge", "גיל", "Age");
  setTxt("nutLblProfWeight", "משקל (ק״ג)", "Weight (kg)");
  setTxt("nutLblProfTgtWeight", "משקל יעד", "Goal kg");
  setPh("nutProfTargetWeight", "אופציונלי", "Optional");
  setTxt("nutLblProfHeight", "גובה (ס״מ)", "Height (cm)");
  setTxt("nutLblGoalMode", "מטרה תזונתית עיקרית", "Primary Nutrition Goal");
  setTxt("nutGoalLose", "חיטוב / ירידה מתונה", "Fat Loss / Mild Cut");
  setTxt("nutGoalMaint", "שמירה וביצועי ריצה", "Maintain & Performance");
  setTxt("nutGoalGain", "עלייה במסה / נפח גבוה", "Muscle Gain / High Volume");
  setTxt("nutBtnAutoCalcBmr", "✨ חשב ומלא עבורי שריפת בסיס ויעד מומלץ", "✨ Auto-Calculate Base Burn & Recommended Target");
  setTxt("nutLblBaseBurn", "שריפת בסיס", "Base Burn");
  setTxt("nutLblDailyTarget", "יעד אכילה (קק״ל)", "Eating Target");
  setTxt("nutLblStepsGoal", "יעד צעדים", "Steps Goal");
  setTxt("nutLblAutoSplitMeals", "חלק אוטומטית את תקציב 6 הארוחות לפי יעד האכילה", "Auto-distribute 6 meal budgets from daily target");
  setTxt("nutBtnSaveProfile", "שמור פרופיל אישי", "Save Personal Profile");

  setTxt("nutWeightModalTitle", "⚖️ מעקב משקל וממוצע נע (7 ימים)", "⚖️ Weight Tracker & 7-Day Moving Average");
  setTxt("nutLblWtDate", "תאריך שקילה", "Weigh-in Date");
  setTxt("nutLblWtVal", "משקל (ק״ג)", "Weight (kg)");
  setTxt("nutBtnSaveWeight", "שמור", "Save");

  setTxt("nutLblWoSport", "סוג פעילות", "Activity Type");
  setTxt("nutLblWoCustom", "שם הפעילות", "Sport Name");
  setTxt("nutLblWoDur", "משך (דקות)", "Duration (min)");
  setTxt("nutLblWoDist", "מרחק בק״מ (לריצה/הליכה)", "Distance in km (run/walk)");
  setTxt("nutLblWoInt", "עצימות", "Intensity");
  setTxt("nutLblWoManual", "קלוריות מהשעון (אופציונלי — השאר ריק לחישוב אוטומטי)", "Watch Calories (optional — leave blank for auto)");
  setTxt("nutBtnSaveWo", "שמור אימון", "Save Workout");
  setTxt("nutWoDeleteBtn", "מחק", "Delete");

  // Example chips in Free-Text modal
  var exBox = document.getElementById("nutExampleChips");
  if (exBox) {
    var examples = isEn()
      ? [
          ["Bread & Cottage 3%", "2 slices whole wheat bread with cottage 3% and salad"],
          ["Chicken & Rice", "180g chicken breast with rice and broccoli"],
          ["Omelette & Avocado", "omelette with 2 eggs, avocado and light bread"],
          ["Pre-Run Fuel", "banana, 2 dates and running gel"]
        ]
      : [
          ["לחם מלא וקוטג׳ 3%", "2 פרוסות לחם מלא עם קוטג' 3% וירקות"],
          ["חזה עוף עם אורז", "חזה עוף 180 גרם עם אורז וסלט"],
          ["חביתה ואבוקדו", "חביתה מ-2 ביצים עם אבוקדו ולחם קל"],
          ["תדלוק לריצה", "בננה ו-2 תמרים וג'ל אנרגיה לריצה"]
        ];
    exBox.innerHTML = examples.map(function (pair) {
      return '<button type="button" class="nut_chip" onclick="NutUI.fillExample(\'' + esc(pair[1]).replace(/'/g, "\\'") + '\');">' + esc(pair[0]) + '</button>';
    }).join("");
  }
}

function loadDayAndHistory() {
  applyStaticLangDom();
  var today = todayIso();
  var from14 = shiftIso(today, -13);
  return Promise.all([
    apiCall("get_day", { date: state.date }),
    apiCall("get_history", { from: from14, to: today })
  ]).then(function (resArr) {
    var dRes = resArr[0];
    var hRes = resArr[1];
    if (!dRes || !dRes.ok) {
      showToast((dRes && dRes.error) || T("טעינת הנתונים נכשלה", "Failed to load data"));
      return;
    }
    state.data = dRes.data;
    if (dRes.data.identity && dRes.data.identity.guest_token) {
      try { localStorage.setItem(GUEST_KEY, dRes.data.identity.guest_token); } catch (_e) {}
    }
    if (hRes && hRes.ok) state.history = hRes.data;

    document.getElementById("nutLoadingBox").style.display = "none";
    document.getElementById("nutMainView").style.display = "block";
    renderAll();

    // חברי מועדון מחוברים מזוהים אוטומטית מהיומן — לעולם לא מקפיצים להם חלון שמבקש שם!
    var isMem = !!(state.data.identity && state.data.identity.is_member);
    if (!isMem && !state.data.settings.onboarded && !state._onboardShown) {
      state._onboardShown = true;
      NutUI.openProfileModal();
    }
  }).catch(function () {
    showToast(T("שגיאת רשת בטעינת היומן — בדוק חיבור ונסה שוב", "Network error loading nutrition log — please retry"));
  });
}

function workoutLabel(w) {
  if (w.customName) return w.customName;
  var found = WORKOUT_TYPES.find(function (t) { return t.id === w.type; });
  return found ? (isEn() ? found.en : found.he) : T("אימון", "Workout");
}

function displayFoodName(rawName) {
  return isEn() ? NE.translateFoodName(rawName, "en") : rawName;
}

function renderAll() {
  var d = state.data;
  if (!d) return;
  var s = d.settings;
  var idInfo = d.identity || {};
  var today = todayIso();
  var isToday = (state.date === today);

  // 1. פס זהות
  var idEl = document.getElementById("nutIdentityBadge");
  if (idInfo.is_member) {
    var dispNm = s.profileName || idInfo.member_name || BOOT.memberName || T("מתאמן רצי הבירה", "Capital Runner");
    idEl.innerHTML = isEn()
      ? ("🏃 Logged into RunLog as <strong>" + esc(dispNm) + "</strong> • RunLog workouts sync automatically")
      : ("🏃 מחובר ליומן כ-<strong>" + esc(dispNm) + "</strong> • אימוני RunLog מסתנכרנים אוטומטית");
  } else {
    idEl.innerHTML = isEn()
      ? ((s.profileName ? ("Hi, <strong>" + esc(s.profileName) + "</strong> • ") : "") + "Profile saved on this device (<a href='login.php' style='color:#d91b82; text-decoration:underline;'>Club member? Log in for RunLog sync & AI photo</a>)")
      : ((s.profileName ? ("שלום, <strong>" + esc(s.profileName) + "</strong> • ") : "") + "פרופיל שמור במכשיר זה (<a href='login.php' style='color:#d91b82; text-decoration:underline;'>חבר מועדון? התחבר לסנכרון ריצות וצילום AI</a>)");
  }

  var photoBtn = document.getElementById("nutPhotoTopBtn");
  if (d.ai_quota && d.ai_quota.eligible) {
    photoBtn.innerHTML = T("📸 צלם צלחת (", "📸 AI Meal Photo (") + d.ai_quota.remaining + "/" + d.ai_quota.daily_limit + ")";
  } else {
    photoBtn.innerHTML = T("📸 צלם צלחת (לחברי מועדון)", "📸 AI Photo (Members)");
  }

  // 2. תאריך
  document.getElementById("nutDateTitle").textContent = isToday ? T("היום", "Today") : prettyDate(state.date);
  document.getElementById("nutDateSub").textContent = isToday ? prettyDate(state.date) : state.date;
  document.getElementById("nutTodayBtn").style.display = isToday ? "none" : "inline-flex";
  document.getElementById("nutNextDayBtn").disabled = (state.date >= today);

  // 3. חישובי קלוריות והוצאה
  var entries = d.entries || [];
  var workouts = d.workouts || [];
  var eaten = entries.reduce(function (sum, e) { return sum + (Number(e.calories) || 0); }, 0);
  var workoutBurn = workouts.reduce(function (sum, w) { return sum + (Number(w.calories) || 0); }, 0);
  var stepsCount = d.steps ? d.steps.count : null;
  var sb = NE.stepsBreakdown(stepsCount, workouts, s.weightKg);
  var stepsKcal = sb.stepsKcalOutside;
  var totalBurn = Number(s.baseBurn) + workoutBurn + stepsKcal;
  var deficit = totalBurn - eaten;
  var remaining = Number(s.dailyTarget) - eaten;

  document.getElementById("nutBalanceHeading").textContent = isToday
    ? T("המאזן הקלורי היום", "Today's Calorie Balance")
    : T("המאזן הקלורי ביום זה", "Calorie Balance on This Day");
  var defEl = document.getElementById("nutDeficitNumber");
  var defSub = document.getElementById("nutDeficitSubtitle");
  defEl.textContent = fmt(Math.abs(deficit));
  defEl.style.color = deficit >= 0 ? "#4ade80" : "#fda4af";
  defSub.textContent = deficit >= 0
    ? T("קלוריות בגירעון (שריפה > אכילה)", "kcal in deficit (burn > eaten)")
    : T("קלוריות בעודף מעל ההוצאה", "kcal surplus above burn");
  defSub.style.color = deficit >= 0 ? "#4ade80" : "#fda4af";
  document.getElementById("nutEatenVsBurnLine").textContent = isEn()
    ? ("Eaten " + fmt(eaten) + " of " + fmt(totalBurn) + " kcal total burn")
    : ("נאכל " + fmt(eaten) + " מתוך סך הוצאה " + fmt(totalBurn) + " קק״ל");

  var pctBurn = totalBurn > 0 ? Math.min(100, Math.round((eaten / totalBurn) * 100)) : 0;
  document.getElementById("nutHeroRingPct").textContent = (totalBurn > 0 ? Math.round((eaten / totalBurn) * 100) : 0) + "%";
  var arc = document.getElementById("nutHeroRingArc");
  arc.style.strokeDashoffset = String(314.16 * (1 - (pctBurn / 100)));
  arc.style.stroke = deficit >= 0 ? "#4ade80" : "#fb7185";

  var woSummaryNames = workouts.length
    ? workouts.map(function (w) { return workoutLabel(w) + " (+" + fmt(w.calories) + ")"; }).join(" · ")
    : T("לא נרשם אימון ביום זה", "No workout logged");

  document.getElementById("nutBurnBreakdownList").innerHTML =
    '<li class="nut_burn_row"><span>🟣 ' + T("שריפת בסיס (ללא תנועה ואימונים)", "Base Burn (resting + non-exercise)") + '</span><strong class="nut_num" dir="ltr">' + fmt(s.baseBurn) + '</strong></li>' +
    '<li class="nut_burn_row"><span>🔥 ' + T("אימונים:", "Workouts:") + ' <small style="color:#fde047;">' + esc(woSummaryNames) + '</small></span><strong class="nut_num" dir="ltr">+' + fmt(workoutBurn) + '</strong></li>' +
    '<li class="nut_burn_row"><span>👣 ' + T("צעדים מחוץ לאימונים", "Steps outside workouts") + (stepsCount != null ? ' (' + fmt(sb.stepsOutsideWorkouts) + ')' : '') + '</span><strong class="nut_num" dir="ltr">+' + fmt(stepsKcal) + '</strong></li>';

  document.getElementById("nutKpiTotalBurn").textContent = fmt(totalBurn);
  document.getElementById("nutKpiEaten").textContent = fmt(eaten);
  document.getElementById("nutKpiRemLabel").textContent = remaining >= 0
    ? T("נשאר ליעד אכילה", "Left to Target")
    : T("חריגה מיעד אכילה", "Over Target");
  document.getElementById("nutKpiRemaining").textContent = fmt(Math.abs(remaining));

  document.getElementById("nutTargetStatusLine").textContent = remaining >= 0
    ? (isEn() ? (fmt(remaining) + " kcal remaining to eating target") : ("נשארו " + fmt(remaining) + " קק״ל ליעד האכילה"))
    : (isEn() ? (fmt(-remaining) + " kcal over eating target") : ("חריגה של " + fmt(-remaining) + " קק״ל מיעד האכילה"));
  document.getElementById("nutTargetRatioLine").textContent = fmt(eaten) + " / " + fmt(s.dailyTarget);
  var tPct = s.dailyTarget > 0 ? Math.min(100, (eaten / s.dailyTarget) * 100) : 0;
  var tBar = document.getElementById("nutTargetProgressBar");
  tBar.style.width = tPct + "%";
  tBar.style.background = eaten > s.dailyTarget ? "#fb7185" : "#38bdf8";
  document.getElementById("nutTargetInlineVal").textContent = fmt(s.dailyTarget);

  // 4. המלצות רצים
  var recs = d.recommendations || { tips: [], protein_target_g: Math.round(s.weightKg * 1.6), carbs_target_g: Math.round(s.weightKg * 3.5), weekly_run_km: 0 };
  var wkBadge = document.getElementById("nutWeeklyKmBadge");
  wkBadge.textContent = recs.weekly_run_km > 0
    ? (isEn() ? ("7-Day Running: " + recs.weekly_run_km + " km") : ("ריצה ב-7 ימים אחרונים: " + recs.weekly_run_km + " ק״מ"))
    : (isEn() ? ("Weight: " + s.weightKg + " kg") : ("משקל נוכחי: " + s.weightKg + " ק״ג"));
  var tipsBox = document.getElementById("nutRunnerTipsList");
  if (recs.tips && recs.tips.length) {
    tipsBox.innerHTML = recs.tips.map(function (t) {
      return '<div class="nut_tip_card tone-' + esc(t.tone) + '">' +
        '<span style="font-size:20px; line-height:1.1;">' + esc(t.icon) + '</span>' +
        '<div><strong style="display:block; color:#1e1035;">' + esc(t.title) + '</strong><span>' + esc(t.text) + '</span></div>' +
      '</div>';
    }).join("");
  } else {
    tipsBox.innerHTML = '<div class="nut_tip_card"><span>💡</span><div>' +
      (isEn()
        ? ('Your recommended daily runner protein target is <strong>' + fmt(recs.protein_target_g) + 'g</strong>. Log meals to see live fueling & recovery recommendations.')
        : ('יעד החלבון היומי המומלץ עבורך כרץ הוא <strong>' + fmt(recs.protein_target_g) + ' גרם</strong> חלבון ביום. התחל לתעד ארוחות כדי לקבל המלצות מותאמות בזמן אמת.')) +
    '</div></div>';
  }

  // 5. מאקרו
  var totP = 0, totC = 0, totF = 0;
  entries.forEach(function (e) {
    totP += Number(e.proteinG) || 0;
    totC += Number(e.carbsG) || 0;
    totF += Number(e.fatG) || 0;
  });
  var gPerKg = s.weightKg > 0 ? (Math.round((totP / s.weightKg) * 10) / 10) : 0;
  document.getElementById("nutProteinPerKgBadge").textContent = isEn()
    ? (gPerKg + " g protein / kg body weight")
    : (gPerKg + " ג׳ חלבון לק״ג משקל גוף");

  var macroCards = [
    { label: isEn() ? ("Protein (goal " + recs.protein_target_g + "g)") : ("חלבון (יעד " + recs.protein_target_g + " ג׳)"), val: totP, goal: recs.protein_target_g, color: "var(--nut-prot)" },
    { label: isEn() ? ("Carbs (rec ~" + recs.carbs_target_g + "g)") : ("פחמימות (מומלץ ~" + recs.carbs_target_g + " ג׳)"), val: totC, goal: recs.carbs_target_g, color: "var(--nut-carb)" },
    { label: isEn() ? "Fat" : "שומן", val: totF, goal: Math.max(45, Math.round((s.dailyTarget * 0.25) / 9)), color: "var(--nut-fat)" }
  ];
  document.getElementById("nutMacrosGrid").innerHTML = macroCards.map(function (mc) {
    var mp = mc.goal > 0 ? Math.min(100, Math.round((mc.val / mc.goal) * 100)) : 0;
    return '<div class="nut_macro_card">' +
      '<div style="font-size:13px; font-weight:800; color:' + mc.color + ';">' + esc(mc.label) + '</div>' +
      '<div class="nut_num" style="font-family:\'Rubik\',sans-serif; font-size:24px; font-weight:900; margin:4px 0;">' + fmtG(mc.val) + ' <small style="font-size:13px; color:var(--nut-dim);">' + T("גרם", "g") + '</small></div>' +
      '<div class="nut_bar_track"><div class="nut_bar_fill" style="width:' + mp + '%; background:' + mc.color + ';"></div></div>' +
    '</div>';
  }).join("");

  // 6. הצעות לארוחה הבאה
  var mealTotals = { breakfast: 0, morning_snack: 0, lunch: 0, afternoon_snack: 0, dinner: 0, night_snack: 0 };
  entries.forEach(function (e) { if (mealTotals[e.meal] != null) mealTotals[e.meal] += Number(e.calories) || 0; });

  document.getElementById("nutSuggestMealChips").innerHTML = MEALS.map(function (m) {
    return '<button type="button" class="nut_chip ' + (state.suggestMeal === m.id ? 'is-active' : '') + '" onclick="NutUI.setSuggestMeal(\'' + m.id + '\');">' + esc(mealLabel(m)) + '</button>';
  }).join("");

  var selMealObj = MEALS.find(function (m) { return m.id === state.suggestMeal; }) || MEALS[2];
  var mealLeft = (Number(s[selMealObj.budgetKey]) || 400) - (mealTotals[selMealObj.id] || 0);
  var cap = remaining > 0 ? Math.min(remaining, Math.max(220, mealLeft)) : (deficit > 200 ? Math.min(280, deficit - 50) : 0);
  var suggs = NE.buildSuggestions(cap, state.suggestSeed, state.lang);
  var suggBox = document.getElementById("nutSuggestionsList");
  if (!suggs.length) {
    suggBox.innerHTML = '<div style="font-size:13px; color:var(--nut-dim); font-weight:700;">' +
      T("הגעת לתקציב הקלוריות הפנוי — מים, סודה או חליטת תה יתאימו מעולה כרגע.", "You've reached your remaining calorie budget — water, sparkling water, or herbal tea are great right now.") +
    '</div>';
  } else {
    suggBox.innerHTML = suggs.map(function (sg, idx) {
      return '<div style="display:flex; align-items:center; justify-content:space-between; gap:10px; padding:10px 13px; border-radius:14px; background:#faf7ff; border:1px solid #ede9fe;">' +
        '<div><strong style="font-size:14.5px;">' + esc(sg.title) + '</strong>' +
        '<div class="nut_num" style="font-size:12.5px; color:var(--nut-dim); font-weight:700;">' + esc(sg.kind) + ' · <strong>' + fmt(sg.calories) + ' ' + T("קק״ל", "kcal") + '</strong> · <span style="color:var(--nut-prot);">' + T("חלבון ", "Protein ") + fmtG(sg.proteinG) + T(" ג׳", "g") + '</span></div></div>' +
        '<button type="button" class="nut_btn nut_btn_pill nut_btn_primary" onclick="NutUI.addSuggestionIdx(' + idx + ');">' + T("+ הוסף", "+ Add") + '</button>' +
      '</div>';
    }).join("");
  }
  state._currentSuggs = suggs;

  // 7. כרטיסי 6 הארוחות
  document.getElementById("nutMealsGrid").innerHTML = MEALS.map(function (m) {
    var bdg = Number(s[m.budgetKey]) || 0;
    var tot = mealTotals[m.id] || 0;
    var mEntries = entries.filter(function (e) { return e.meal === m.id; });
    var pct = bdg > 0 ? Math.min(100, Math.round((tot / bdg) * 100)) : 0;
    var barCol = tot > bdg ? "var(--nut-danger)" : "var(--nut-grad)";
    var diff = bdg - tot;

    var rowsHtml = mEntries.map(function (e) {
      var uLblDisp = NE.translateUnit(e.unitLabel || "יחידה", state.lang);
      var qStr = e.unit === "unit"
        ? ((Number.isInteger(e.quantity) ? e.quantity : e.quantity.toFixed(1)) + " × " + uLblDisp)
        : (fmt(e.quantity) + (e.unit === "ml" ? T(" מ״ל", " ml") : T(" גרם", " g")));
      var macroSub = e.proteinG != null
        ? (isEn() ? (" · P " + fmtG(e.proteinG) + " | C " + fmtG(e.carbsG || 0) + " | F " + fmtG(e.fatG || 0)) : (" · ח׳ " + fmtG(e.proteinG) + " | פ׳ " + fmtG(e.carbsG || 0) + " | ש׳ " + fmtG(e.fatG || 0)))
        : "";
      var delBtn = (state.confirmDeleteId === e.id)
        ? '<button type="button" class="nut_btn nut_btn_pill" style="background:var(--nut-danger); color:#fff; border:none; padding:3px 9px; font-size:12px;" onclick="NutUI.deleteEntryNow(' + e.id + ');">' + T("מחק?", "Delete?") + '</button>'
        : '<button type="button" class="nut_btn nut_btn_pill" style="padding:3px 8px; font-size:12px;" onclick="NutUI.armDeleteEntry(' + e.id + ');">🗑️</button>';

      return '<li class="nut_entry_item">' +
        '<div style="min-width:0; flex:1; cursor:pointer;" onclick="NutUI.promptMoveOrEditEntry(' + e.id + ');">' +
          '<strong style="display:block; font-size:14.5px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">' + esc(displayFoodName(e.foodName)) + '</strong>' +
          '<span class="nut_num" style="font-size:12px; color:var(--nut-dim); font-weight:600;">' + esc(qStr + macroSub) + '</span>' +
        '</div>' +
        '<strong class="nut_num" style="font-size:15px;">' + fmt(e.calories) + '</strong>' +
        delBtn +
      '</li>';
    }).join("");

    var diffLine = diff >= 0
      ? (isEn() ? (fmt(diff) + " kcal left in meal budget") : ("נשארו " + fmt(diff) + " קק״ל בתקציב הארוחה"))
      : (isEn() ? (fmt(-diff) + " kcal over meal budget") : ("חריגה של " + fmt(-diff) + " קק״ל מתקציב הארוחה"));

    return '<section class="nut_meal_card">' +
      '<div>' +
        '<div style="display:flex; justify-content:space-between; align-items:baseline; gap:8px;">' +
          '<h3 style="margin:0; font-family:\'Rubik\',sans-serif; font-size:16px; font-weight:800;">' + esc(mealLabel(m)) + '</h3>' +
          '<span class="nut_num" style="font-size:13px; color:var(--nut-dim); font-weight:700;"><strong style="color:var(--nut-ink); font-size:15px;">' + fmt(tot) + '</strong> / ' + fmt(bdg) + ' ' + T("קק״ל", "kcal") + '</span>' +
        '</div>' +
        '<div class="nut_bar_track" style="margin-top:8px;"><div class="nut_bar_fill" style="width:' + pct + '%; background:' + barCol + ';"></div></div>' +
        '<div class="nut_num" style="font-size:12px; margin-top:5px; font-weight:700; color:' + (diff < 0 ? 'var(--nut-danger)' : 'var(--nut-dim)') + ';">' + diffLine + '</div>' +
        (mEntries.length ? ('<ul class="nut_entry_list">' + rowsHtml + '</ul>') : '') +
      '</div>' +
      '<button type="button" class="nut_btn" style="width:100%; margin-top:12px; background:#faf5ff; color:#5b21b6; font-size:13.5px;" onclick="NutUI.openAddFoodModal(\'' + m.id + '\', \'auto\');">' + (isEn() ? ('+ Add to ' + esc(m.en)) : ('+ הוסף ל' + esc(m.he))) + '</button>' +
    '</section>';
  }).join("");

  // 8. אימונים וצעדים
  document.getElementById("nutWorkoutsSubNote").textContent = idInfo.is_member
    ? T("ריצות ואימונים מתוך יומן הריצה (RunLog / Garmin) מופיעים כאן אוטומטית ומעדכנים את השריפה היומית.", "Your RunLog & Garmin runs appear here automatically and update your daily calorie burn.")
    : T("הוסף את הריצה או האימון היומי כדי לחשב במדויק את השריפה הקלורית ואת המאזן.", "Add your run or workout to accurately compute your daily calorie burn and deficit.");

  var woBox = document.getElementById("nutWorkoutsList");
  if (!workouts.length) {
    woBox.innerHTML = '<div style="font-size:13px; color:var(--nut-dim); font-weight:600;">' + T("לא נרשמו אימונים ביום זה.", "No workouts logged for this day.") + '</div>';
  } else {
    woBox.innerHTML = workouts.map(function (w) {
      var isRl = (w.source === "runlog");
      var badge = isRl
        ? '<span style="padding:2px 8px; border-radius:999px; background:#ede9fe; color:#5b21b6; font-size:11px; font-weight:800;">RunLog ✓</span>'
        : '<span style="padding:2px 8px; border-radius:999px; background:#f1f5f9; color:#475569; font-size:11px; font-weight:700;">' + T("ידני", "Manual") + '</span>';
      var details = fmt(w.durationMin) + T(" דק׳", " min") + (w.distanceKm ? (" · " + w.distanceKm + T(" ק״מ", " km")) : "");
      var editAttr = isRl ? "" : (' style="cursor:pointer;" onclick="NutUI.openWorkoutModal(' + w.id + ');"');
      return '<div' + editAttr + ' style="display:flex; align-items:center; justify-content:space-between; gap:10px; padding:9px 12px; border-radius:14px; background:#faf7ff; border:1px solid #ede9fe; margin-bottom:6px;">' +
        '<div><div style="display:flex; align-items:center; gap:7px;"><strong>' + esc(workoutLabel(w)) + '</strong>' + badge + '</div>' +
        '<div class="nut_num" style="font-size:12.5px; color:var(--nut-dim); font-weight:600;">' + esc(details) + '</div></div>' +
        '<strong class="nut_num" style="color:var(--nut-warn); font-size:15px;">−' + fmt(w.calories) + ' ' + T("קק״ל", "kcal") + '</strong>' +
      '</div>';
    }).join("");
  }

  document.getElementById("nutStepsInput").value = stepsCount != null ? stepsCount : "";
  document.getElementById("nutStepsExplain").textContent = stepsCount != null
    ? (isEn()
        ? ("Out of " + fmt(stepsCount) + " steps, ~" + fmt(Math.min(stepsCount, sb.workoutSteps)) + " in-workout steps were deducted; " + fmt(sb.stepsOutsideWorkouts) + " outside steps add +" + fmt(stepsKcal) + " kcal.")
        : ("מתוך " + fmt(stepsCount) + " צעדים, כ-" + fmt(Math.min(stepsCount, sb.workoutSteps)) + " נעשו בתוך האימונים וקוזזו, ו-" + fmt(sb.stepsOutsideWorkouts) + " צעדים מחוץ לאימון מוסיפים +" + fmt(stepsKcal) + " קק״ל."))
    : (isEn()
        ? ("Daily goal: " + fmt(s.stepsGoal) + " steps. Enter your watch/phone steps to add outside-workout movement.")
        : ("יעד יומי: " + fmt(s.stepsGoal) + " צעדים. הזן צעדים מהשעון/טלפון כדי להוסיף אותם לשריפה היומית."));

  renderHistorySection(s);
}

function renderHistorySection(s) {
  var h = state.history;
  if (!h || !Array.isArray(h.days)) return;
  var days = h.days;
  var maxVal = Math.max(s.dailyTarget, 1, Math.max.apply(null, days.map(function (d) { return d.total || 0; })));
  var last7 = days.slice(-7);
  var today = todayIso();
  var loc = isEn() ? "en-US" : "he-IL";

  document.getElementById("nutHistoryBars").innerHTML = last7.map(function (d) {
    var pct = Math.max(4, Math.round(((d.total || 0) / maxVal) * 100));
    var col = d.total === 0 ? "#ede9fe" : (d.total > s.dailyTarget ? "var(--nut-danger)" : "linear-gradient(180deg,#a855f7,#4c1d95)");
    var dayShort = d.date === today ? T("היום", "Today") : new Date(d.date + "T12:00:00").toLocaleDateString(loc, { weekday: "short" });
    return '<div onclick="NutUI.jumpDate(\'' + d.date + '\');" style="flex:1; height:100%; display:flex; flex-direction:column; align-items:center; justify-content:flex-end; gap:4px; cursor:pointer;">' +
      '<span class="nut_num" style="font-size:11px; font-weight:700; color:var(--nut-dim);">' + (d.total > 0 ? fmt(d.total) : '') + '</span>' +
      '<div style="width:100%; max-width:34px; height:' + pct + '%; background:' + col + '; border-radius:8px 8px 3px 3px; opacity:' + (d.date === state.date ? '1' : '0.78') + ';"></div>' +
      '<span style="font-size:11.5px; font-weight:' + (d.date === state.date ? '800' : '600') + ';">' + esc(dayShort) + '</span>' +
    '</div>';
  }).join("");

  document.getElementById("nutHistoryRows").innerHTML = days.slice().reverse().slice(0, 10).map(function (d) {
    var bal = (d.total || 0) - (Number(s.baseBurn) + (d.workoutBurn || 0) + (d.stepsKcal || 0));
    var dtLbl = d.date === today ? T("היום", "Today") : new Date(d.date + "T12:00:00").toLocaleDateString(loc, { weekday: "short", day: "numeric", month: "numeric" });
    var summary = d.total > 0
      ? (isEn()
          ? ("Eaten " + fmt(d.total) + " kcal · Protein " + fmtG(d.proteinG) + "g · Balance " + (bal > 0 ? "+" : "") + fmt(bal))
          : ("נאכל " + fmt(d.total) + " קק״ל · חלבון " + fmtG(d.proteinG) + " ג׳ · מאזן " + (bal > 0 ? "+" : "") + fmt(bal)))
      : (d.workoutBurn > 0 ? (T("אימון +", "Workout +") + fmt(d.workoutBurn) + " kcal") : T("אין רישום", "No entries"));
    return '<div onclick="NutUI.jumpDate(\'' + d.date + '\');" style="display:flex; align-items:center; justify-content:space-between; gap:8px; padding:7px 10px; border-radius:11px; background:' + (d.date === state.date ? '#f3e8ff' : '#faf8ff') + '; cursor:pointer; font-size:13px;">' +
      '<strong>' + esc(dtLbl) + '</strong>' +
      '<span class="nut_num" style="color:var(--nut-dim); font-weight:700;">' + esc(summary) + '</span>' +
    '</div>';
  }).join("");
}

function renderEstimateEditor(targetBoxId, est) {
  state.pendingEstimate = JSON.parse(JSON.stringify(est));
  var box = document.getElementById(targetBoxId);
  if (!box) return;

  function redraw() {
    var pe = state.pendingEstimate;
    var totCal = pe.items.reduce(function (s, i) { return s + (Math.round(Number(i.calories)) || 0); }, 0);
    var totP = pe.items.reduce(function (s, i) { return s + (Number(i.proteinG) || 0); }, 0);
    var totC = pe.items.reduce(function (s, i) { return s + (Number(i.carbsG) || 0); }, 0);
    var totF = pe.items.reduce(function (s, i) { return s + (Number(i.fatG) || 0); }, 0);

    var itemsHtml = pe.items.map(function (it, idx) {
      var uTxt = it.unit === "g" ? T("גרם", "g") : (it.unit === "ml" ? T("מ״ל", "ml") : (NE.translateUnit(it.unitLabel, state.lang) || T("יחידה", "unit")));
      return '<div style="padding:9px 11px; border-radius:13px; border:1px solid var(--nut-border); background:#ffffff; margin-top:7px;">' +
        '<div style="display:flex; justify-content:space-between; align-items:center;">' +
          '<strong>' + esc(it.name) + '</strong>' +
          (pe.items.length > 1 ? '<button type="button" class="nut_btn nut_btn_pill" style="padding:2px 8px; font-size:11px;" onclick="NutUI.removeEstItem(' + idx + ');">✕</button>' : '') +
        '</div>' +
        '<div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-top:6px;">' +
          '<div><span style="font-size:11.5px; color:var(--nut-dim); font-weight:700;">' + T("כמות", "Quantity") + ' (' + esc(uTxt) + ')</span>' +
          '<input type="number" step="0.1" class="nut_input nut_num" style="padding:5px 8px;" value="' + it.quantity + '" onchange="NutUI.changeEstQty(' + idx + ', this.value);"></div>' +
          '<div><span style="font-size:11.5px; color:var(--nut-dim); font-weight:700;">' + T("קלוריות", "Calories") + '</span>' +
          '<input type="number" class="nut_input nut_num" style="padding:5px 8px;" value="' + Math.round(it.calories) + '" onchange="NutUI.changeEstCal(' + idx + ', this.value);"></div>' +
        '</div>' +
        '<div class="nut_num" style="font-size:11.5px; color:var(--nut-dim); margin-top:4px; font-weight:700;">' + T("חלבון ", "P ") + fmtG(it.proteinG) + 'g · ' + T("פחמימות ", "C ") + fmtG(it.carbsG) + 'g · ' + T("שומן ", "F ") + fmtG(it.fatG) + 'g</div>' +
      '</div>';
    }).join("");

    var mealObj = MEALS.find(function (m) { return m.id === state.modalMeal; }) || MEALS[0];
    box.innerHTML =
      '<div style="padding:13px; border-radius:16px; background:#faf5ff; border:1.5px solid #d8b4fe;">' +
        '<div style="text-align:center;">' +
          '<strong>' + esc(pe.title) + '</strong>' +
          '<div class="nut_num" style="font-family:\'Rubik\',sans-serif; font-size:30px; font-weight:900; color:#4c1d95;">' + fmt(totCal) + ' ' + T("קק״ל", "kcal") + '</div>' +
          '<div class="nut_num" style="font-size:13px; font-weight:800;"><span style="color:var(--nut-prot);">' + T("חלבון ", "Protein ") + fmtG(totP) + 'g</span> · <span style="color:var(--nut-carb);">' + T("פחמימה ", "Carbs ") + fmtG(totC) + 'g</span> · <span style="color:var(--nut-fat);">' + T("שומן ", "Fat ") + fmtG(totF) + 'g</span></div>' +
          (pe.assumptions ? '<div style="font-size:11.5px; color:var(--nut-dim); margin-top:4px;">' + esc(pe.assumptions) + '</div>' : '') +
        '</div>' +
        itemsHtml +
        '<button type="button" class="nut_btn nut_btn_primary" style="width:100%; margin-top:11px; padding:11px;" onclick="NutUI.commitPendingEstimate();">' + (isEn() ? ('+ Add to ' + esc(mealObj.en)) : ('+ הוסף ל' + esc(mealObj.he))) + ' (' + fmt(totCal) + ' ' + T("קק״ל", "kcal") + ')</button>' +
      '</div>';
  }

  state.pendingEstimate.items.forEach(function (it) {
    it._calPerQ = it.quantity > 0 ? (it.calories / it.quantity) : 0;
    it._pPerQ   = it.quantity > 0 ? ((it.proteinG || 0) / it.quantity) : 0;
    it._cPerQ   = it.quantity > 0 ? ((it.carbsG || 0) / it.quantity) : 0;
    it._fPerQ   = it.quantity > 0 ? ((it.fatG || 0) / it.quantity) : 0;
  });
  state._redrawEst = redraw;
  redraw();
}

window.NutUI = {
  toggleLang: function () {
    state.lang = isEn() ? "he" : "en";
    try { localStorage.setItem(LANG_KEY, state.lang); } catch (_e) {}
    try {
      var sp = new URLSearchParams(window.location.search || "");
      if (state.lang === "en") sp.set("lang", "en");
      else sp.delete("lang");
      var q = sp.toString();
      if (window.history && history.replaceState) {
        history.replaceState(null, "", window.location.pathname + (q ? "?" + q : ""));
      }
    } catch (_e) {}
    loadDayAndHistory();
  },
  shiftDay: function (delta) {
    var next = shiftIso(state.date, delta);
    if (next > todayIso()) return;
    state.date = next;
    loadDayAndHistory();
  },
  goToday: function () {
    state.date = todayIso();
    loadDayAndHistory();
  },
  jumpDate: function (iso) {
    state.date = iso;
    window.scrollTo({ top: 0, behavior: "smooth" });
    loadDayAndHistory();
  },
  nudgeTarget: function (delta) {
    if (!state.data) return;
    var next = Math.max(800, Math.min(12000, Number(state.data.settings.dailyTarget) + delta));
    state.data.settings.dailyTarget = next;
    renderAll();
    apiCall("set_daily_target", { dailyTarget: next });
  },
  setSuggestMeal: function (mealId) {
    state.suggestMeal = mealId;
    renderAll();
  },
  nextSuggestSeed: function () {
    state.suggestSeed++;
    renderAll();
  },
  addSuggestionIdx: function (idx) {
    var sg = state._currentSuggs && state._currentSuggs[idx];
    if (!sg) return;
    var items = sg.items.map(function (i) {
      return {
        foodName: i.name,
        quantity: i.quantity,
        unit: i.unit,
        unitLabel: i.unitLabel,
        basisKcal: i.basisKcal,
        basisProtein: i.basisProtein,
        basisCarbs: i.basisCarbs,
        basisFat: i.basisFat
      };
    });
    apiCall("add_entries", { date: state.date, meal: state.suggestMeal, items: items }).then(function () {
      showToast(T("נוסף ליומן: ", "Added: ") + sg.title);
      state.suggestSeed++;
      loadDayAndHistory();
    });
  },
  armDeleteEntry: function (id) {
    state.confirmDeleteId = id;
    renderAll();
    clearTimeout(state._delTimer);
    state._delTimer = setTimeout(function () {
      state.confirmDeleteId = null;
      renderAll();
    }, 4000);
  },
  deleteEntryNow: function (id) {
    state.confirmDeleteId = null;
    apiCall("delete_entry", { id: id }).then(function () {
      showToast(T("המאכל נמחק מהיומן", "Removed from diary"));
      loadDayAndHistory();
    });
  },
  promptMoveOrEditEntry: function (id) {
    if (!state.data) return;
    var e = state.data.entries.find(function (x) { return x.id === id; });
    if (!e) return;
    var uDesc = e.unit === "unit" ? NE.translateUnit(e.unitLabel || "יחידה", state.lang) : (e.unit === "ml" ? "ml" : "g");
    var newQty = prompt((isEn() ? "Update quantity for \"" : "עדכון כמות עבור \"") + displayFoodName(e.foodName) + "\" (" + uDesc + "):", e.quantity);
    if (newQty === null) return;
    var q = parseFloat(String(newQty).replace(",", "."));
    if (!isFinite(q) || q <= 0) return;
    apiCall("update_entry", {
      id: e.id, meal: e.meal, foodName: e.foodName, quantity: q, unit: e.unit,
      basisKcal: e.basisKcal, basisProtein: e.basisProtein, basisCarbs: e.basisCarbs, basisFat: e.basisFat
    }).then(function () {
      showToast(T("הכמות עודכנה", "Quantity updated"));
      loadDayAndHistory();
    });
  },
  closeModals: function () {
    document.querySelectorAll(".nut_modal_backdrop").forEach(function (m) { m.classList.remove("is-open"); });
  },
  openAddFoodModal: function (mealId, tab) {
    state.modalMeal = mealId || defaultMealByHour();
    state.pendingEstimate = null;
    state.pickedFood = null;
    document.getElementById("nutEstimateResultBox").innerHTML = "";
    document.getElementById("nutPhotoEstimateBox").innerHTML = "";
    document.getElementById("nutAutoFeedback").textContent = "";
    document.getElementById("nutPhotoErrorBox").style.display = "none";
    this.renderModalMealChips();
    this.switchAddTab(tab || "auto");
    document.getElementById("nutAddFoodModal").classList.add("is-open");
  },
  renderModalMealChips: function () {
    var mObj = MEALS.find(function (m) { return m.id === state.modalMeal; }) || MEALS[0];
    document.getElementById("nutAddFoodTitle").textContent = isEn() ? ("Add to " + mObj.en) : ("הוספה ל" + mObj.he);
    document.getElementById("nutModalMealChips").innerHTML = MEALS.map(function (m) {
      return '<button type="button" class="nut_chip ' + (state.modalMeal === m.id ? 'is-active' : '') + '" onclick="NutUI.selectModalMeal(\'' + m.id + '\');">' + esc(mealLabel(m)) + '</button>';
    }).join("");
  },
  selectModalMeal: function (mId) {
    state.modalMeal = mId;
    this.renderModalMealChips();
    if (state._redrawEst) state._redrawEst();
  },
  switchAddTab: function (tab) {
    state.activeAddTab = tab;
    document.querySelectorAll("[data-nut-tab]").forEach(function (b) {
      b.classList.toggle("is-active", b.getAttribute("data-nut-tab") === tab);
    });
    document.getElementById("nutTabAuto").style.display   = (tab === "auto") ? "block" : "none";
    document.getElementById("nutTabPhoto").style.display  = (tab === "photo") ? "block" : "none";
    document.getElementById("nutTabSearch").style.display = (tab === "search") ? "block" : "none";
    document.getElementById("nutTabCustom").style.display = (tab === "custom") ? "block" : "none";

    if (tab === "photo") this.refreshPhotoTabBanner();
    if (tab === "search") {
      this.renderCategories();
      this.renderSearchList();
    }
  },
  fillExample: function (txt) {
    document.getElementById("nutAutoText").value = txt;
    this.runFastTextEstimate();
  },
  getExtraFoodsForFastEngine: function () {
    var extras = [];
    if (state.data && Array.isArray(state.data.custom_foods)) {
      state.data.custom_foods.forEach(function (cf) {
        var m = { protein: cf.proteinG || 0, carbs: cf.carbsG || 0, fat: cf.fatG || 0 };
        if (cf.kcalPer100g != null) extras.push({ name: cf.name, category: "מותאם אישית", kcal100: cf.kcalPer100g, macros: m });
        else if (cf.kcalPerUnit != null) extras.push({ name: cf.name, category: "מותאם אישית", kcal100: cf.kcalPerUnit, macros: m, unit: { label: cf.unitLabel || "יחידה", grams: 100 } });
      });
    }
    return extras.concat(readLearnedFoods());
  },
  runFastTextEstimate: function () {
    var desc = (document.getElementById("nutAutoText").value || "").trim();
    var fb = document.getElementById("nutAutoFeedback");
    var aiBtn = document.getElementById("nutDeepTextAiBtn");
    fb.textContent = "";
    if (desc.length < 2) {
      fb.textContent = T("נא לכתוב מה אכלת (למשל: שניצל עם אורז וסלט).", "Please type what you ate (e.g. chicken breast with rice and salad).");
      return;
    }
    var fast = NE.fastEstimate(desc, this.getExtraFoodsForFastEngine(), state.lang);
    if (fast) {
      aiBtn.style.display = "none";
      renderEstimateEditor("nutEstimateResultBox", fast);
      return;
    }
    var q = state.data && state.data.ai_quota;
    if (q && q.eligible && q.configured && q.remaining > 0) {
      aiBtn.style.display = "inline-flex";
      fb.style.color = "#5b21b6";
      fb.textContent = T("חלק מהתיאור לא נמצא במאגר המהיר — לחץ על '✨ פירוק ב-AI' או חפש בלשונית המאגר.", "Some words weren't matched in the instant database — click '✨ AI Breakdown' or use the Food Database tab.");
    } else {
      fb.style.color = "#c2410c";
      fb.textContent = T("לא זיהיתי אוטומטית את כל המילים — נסה לרשום שמות מאכלים מופרדים בפסיק או עבור ללשונית 'חיפוש במאגר'.", "Couldn't match every word automatically — try simple food names separated by commas, or search the Food Database tab.");
    }
  },
  runAiTextEstimate: function () {
    var desc = (document.getElementById("nutAutoText").value || "").trim();
    var fb = document.getElementById("nutAutoFeedback");
    fb.style.color = "#5b21b6";
    fb.textContent = T("מנתח את התיאור ב-AI...", "Analyzing meal with AI...");
    apiCall("analyze_text_ai", { description: desc }).then(function (res) {
      if (!res || !res.ok) {
        fb.style.color = "#c2410c";
        fb.textContent = (res && res.error) || T("נגמרה המכסה היומית — נא לחזור מחר או לעבור לחיפוש/תיאור במנוע המהיר.", "Daily AI quota reached — please try again tomorrow or use the instant estimator.");
        return;
      }
      fb.textContent = "";
      if (res.data.ai_quota && state.data) Object.assign(state.data.ai_quota, res.data.ai_quota);
      saveLearnedEstimate(res.data.estimate);
      renderEstimateEditor("nutEstimateResultBox", res.data.estimate);
    }).catch(function () {
      fb.style.color = "#c2410c";
      fb.textContent = T("ניתוח ה-AI לא זמין כרגע — נא לעבור לחיפוש/תיאור במנוע המהיר.", "AI analysis is temporarily unavailable — please use the instant estimator.");
    });
  },
  refreshPhotoTabBanner: function () {
    var q = (state.data && state.data.ai_quota) || { eligible: false, daily_limit: 30, remaining: 0 };
    var banner = document.getElementById("nutPhotoQuotaBanner");
    var ctrls = document.getElementById("nutPhotoControlsBox");
    document.getElementById("nutPhotoErrorBox").style.display = "none";

    if (!q.eligible) {
      ctrls.style.display = "none";
      banner.innerHTML = isEn()
        ? "🔒 <strong>Capital Runners Member Feature:</strong> AI meal photo analysis is open to club runners logged into RunLog (up to 30 photos/day). <a href='login.php' style='color:#d91b82; text-decoration:underline;'>Log into RunLog here</a> or use the free <strong>Instant Text / Food Database</strong> tabs."
        : "🔒 <strong>פיצ׳ר לחברי מועדון רצי הבירה:</strong> צילום צלחת וחישוב קלוריות אוטומטי ב-AI פתוח למתאמנים המחוברים ליומן הריצות (עד 30 ניתוחים ביום). <a href='login.php' style='color:#d91b82; text-decoration:underline;'>התחבר כאן ליומן</a> או השתמש בלשונית <strong>תיאור מהיר / חיפוש במאגר</strong> הפתוחה לכולם.";
      return;
    }

    if (q.remaining <= 0) {
      ctrls.style.display = "none";
      banner.innerHTML = isEn()
        ? "⏳ <strong>Daily AI quota reached (30/30)</strong> — please come back tomorrow or switch to the instant text/search estimator."
        : "⏳ <strong>נגמרה המכסה היומית (30/30)</strong> — נא לחזור מחר או לעבור לחיפוש/תיאור במנוע המהיר.";
      return;
    }

    ctrls.style.display = "block";
    banner.innerHTML = isEn()
      ? ("📸 Remaining AI photo analyses today: <strong>" + q.remaining + " of " + q.daily_limit + "</strong>")
      : ("📸 יתרת ניתוחי תמונה להיום: <strong>" + q.remaining + " מתוך " + q.daily_limit + "</strong>");
  },
  onPickPhoto: function (input) {
    var file = input.files && input.files[0];
    if (!file) return;
    var errBox = document.getElementById("nutPhotoErrorBox");
    errBox.style.display = "none";
    var url = URL.createObjectURL(file);
    var preview = document.getElementById("nutPhotoPreviewImg");
    preview.src = url;
    preview.style.display = "block";

    var img = new Image();
    img.onload = function () {
      var scale = Math.min(1, 1024 / Math.max(img.naturalWidth || 1, img.naturalHeight || 1));
      var canvas = document.createElement("canvas");
      canvas.width = Math.max(1, Math.round(img.naturalWidth * scale));
      canvas.height = Math.max(1, Math.round(img.naturalHeight * scale));
      var ctx = canvas.getContext("2d");
      ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
      var dataUrl = canvas.toDataURL("image/jpeg", 0.82);
      state.photoData = { imageBase64: dataUrl.split(",")[1] || "", mimeType: "image/jpeg" };
      document.getElementById("nutPhotoNoteWrap").style.display = "block";
    };
    img.onerror = function () {
      errBox.textContent = T("לא הצלחתי לקרוא את התמונה — נסה תמונת JPEG/PNG אחרת.", "Could not read image file — please try another JPEG/PNG photo.");
      errBox.style.display = "block";
    };
    img.src = url;
    input.value = "";
  },
  runPhotoAiAnalyze: function () {
    if (!state.photoData) return;
    var btn = document.getElementById("nutRunPhotoAiBtn");
    var errBox = document.getElementById("nutPhotoErrorBox");
    errBox.style.display = "none";
    btn.disabled = true;
    btn.textContent = T("⏳ מנתח את הצלחת ב-AI...", "⏳ Analyzing meal photo...");

    apiCall("analyze_photo_ai", {
      imageBase64: state.photoData.imageBase64,
      mimeType: state.photoData.mimeType,
      note: document.getElementById("nutPhotoNoteInput").value || ""
    }).then(function (res) {
      btn.disabled = false;
      btn.textContent = T("✨ נתח תמונה וחשב קלוריות", "✨ Analyze Photo & Macros");
      if (!res || !res.ok) {
        errBox.innerHTML = esc((res && res.error) || T("נגמרה המכסה היומית — נא לחזור מחר או לעבור לחיפוש/תיאור במנוע המהיר.", "Daily AI quota reached — please try again tomorrow or switch to the instant estimator.")) +
          '<div style="margin-top:8px;"><button type="button" class="nut_btn nut_btn_pill" onclick="NutUI.switchAddTab(\'auto\');">' + T("⚡ עבור למנוע המהיר", "⚡ Switch to Instant Estimator") + '</button></div>';
        errBox.style.display = "block";
        if (res && res.error_code === "QUOTA_EXCEEDED" && state.data && state.data.ai_quota) {
          state.data.ai_quota.remaining = 0;
          NutUI.refreshPhotoTabBanner();
        }
        return;
      }
      if (res.data.ai_quota && state.data) {
        Object.assign(state.data.ai_quota, res.data.ai_quota);
        NutUI.refreshPhotoTabBanner();
      }
      saveLearnedEstimate(res.data.estimate);
      renderEstimateEditor("nutPhotoEstimateBox", res.data.estimate);
    }).catch(function () {
      btn.disabled = false;
      btn.textContent = T("✨ נתח תמונה וחשב קלוריות", "✨ Analyze Photo & Macros");
      errBox.textContent = T("תקלה זמנית בניתוח התמונה — נא לעבור לחיפוש/תיאור במנוע המהיר.", "Temporary error analyzing photo — please switch to the instant estimator.");
      errBox.style.display = "block";
    });
  },
  changeEstQty: function (idx, val) {
    var pe = state.pendingEstimate;
    if (!pe || !pe.items[idx]) return;
    var q = parseFloat(String(val).replace(",", "."));
    if (!isFinite(q) || q <= 0) return;
    var it = pe.items[idx];
    it.quantity = q;
    it.calories = Math.round(it._calPerQ * q);
    it.proteinG = Math.round(it._pPerQ * q * 10) / 10;
    it.carbsG   = Math.round(it._cPerQ * q * 10) / 10;
    it.fatG     = Math.round(it._fPerQ * q * 10) / 10;
    if (state._redrawEst) state._redrawEst();
  },
  changeEstCal: function (idx, val) {
    var pe = state.pendingEstimate;
    if (!pe || !pe.items[idx]) return;
    var c = parseInt(val, 10);
    if (!isFinite(c) || c < 0) return;
    var it = pe.items[idx];
    var ratio = it.calories > 0 ? (c / it.calories) : 1;
    it.calories = c;
    it.proteinG = Math.round((it.proteinG || 0) * ratio * 10) / 10;
    it.carbsG   = Math.round((it.carbsG || 0) * ratio * 10) / 10;
    it.fatG     = Math.round((it.fatG || 0) * ratio * 10) / 10;
    if (state._redrawEst) state._redrawEst();
  },
  removeEstItem: function (idx) {
    var pe = state.pendingEstimate;
    if (!pe || pe.items.length <= 1) return;
    pe.items.splice(idx, 1);
    if (state._redrawEst) state._redrawEst();
  },
  commitPendingEstimate: function () {
    var pe = state.pendingEstimate;
    if (!pe || !pe.items.length) return;
    var items = pe.items.map(function (i) {
      return {
        foodName: i.name, quantity: i.quantity, unit: i.unit, unitLabel: i.unitLabel,
        calories: Math.round(i.calories), proteinG: i.proteinG, carbsG: i.carbsG, fatG: i.fatG
      };
    });
    apiCall("add_entries", { date: state.date, meal: state.modalMeal, items: items }).then(function (res) {
      NutUI.closeModals();
      showToast(T("נוסף ליומן: ", "Added: ") + fmt((res && res.data && res.data.total_calories) || 0) + " kcal");
      loadDayAndHistory();
    });
  },
  renderCategories: function () {
    var cats = NE.CATEGORIES || [];
    document.getElementById("nutCategoryChips").innerHTML =
      '<button type="button" class="nut_chip ' + (state.searchCat === null ? 'is-active' : '') + '" onclick="NutUI.setSearchCat(null);">' + T("הכול", "All") + '</button>' +
      cats.map(function (c) {
        return '<button type="button" class="nut_chip ' + (state.searchCat === c ? 'is-active' : '') + '" onclick="NutUI.setSearchCat(\'' + esc(c) + '\');">' + esc(NE.translateCategory(c, state.lang)) + '</button>';
      }).join("");
  },
  setSearchCat: function (c) {
    state.searchCat = (state.searchCat === c) ? null : c;
    this.renderCategories();
    this.renderSearchList();
  },
  renderSearchList: function () {
    var q = (document.getElementById("nutSearchQuery").value || "").trim().toLowerCase();
    document.getElementById("nutPickedFoodBox").style.display = "none";
    var listEl = document.getElementById("nutSearchResultsList");
    listEl.style.display = "block";

    var cFoods = ((state.data && state.data.custom_foods) || []).filter(function (f) {
      return !q || f.name.toLowerCase().indexOf(q) !== -1;
    });
    var bFoods = NE.FOODS.filter(function (f) {
      if (state.searchCat && f.category !== state.searchCat) return false;
      if (!q) return true;
      var enNm = NE.translateFoodName(f.name, "en").toLowerCase();
      var enCat = NE.translateCategory(f.category, "en").toLowerCase();
      return f.name.indexOf(q) !== -1 || f.category.indexOf(q) !== -1 || enNm.indexOf(q) !== -1 || enCat.indexOf(q) !== -1;
    }).slice(0, 65);

    var html = "";
    cFoods.forEach(function (cf) {
      var kTxt = cf.kcalPer100g != null ? (fmt(cf.kcalPer100g) + " / 100g") : (fmt(cf.kcalPerUnit || 0) + " / " + (cf.unitLabel || T("יחידה", "unit")));
      html += '<div style="display:flex; align-items:center; justify-content:space-between; padding:8px 6px; border-bottom:1px solid #f1eafe;">' +
        '<div style="cursor:pointer; flex:1;" onclick="NutUI.pickCustomSearch(' + cf.id + ');"><strong>' + esc(cf.name) + '</strong> <small style="color:#7c3aed; font-weight:800;">(' + T("המאכלים שלי", "My Foods") + ')</small></div>' +
        '<span class="nut_num" style="font-size:12.5px; color:var(--nut-dim); margin:0 8px;">' + esc(kTxt) + '</span>' +
        '<button type="button" class="nut_btn nut_btn_pill" style="padding:2px 7px; font-size:11px;" onclick="NutUI.deleteCustomFood(' + cf.id + ');">🗑️</button>' +
      '</div>';
    });

    bFoods.forEach(function (f) {
      var dispNm = displayFoodName(f.name);
      var dispCat = NE.translateCategory(f.category, state.lang);
      var uInfo = f.unit ? (" · " + Math.round((f.kcal100 * f.unit.grams) / 100) + "/" + NE.translateUnit(f.unit.label, state.lang)) : "";
      html += '<div onclick="NutUI.pickBuiltinName(\'' + esc(f.name).replace(/'/g, "\\'") + '\');" style="display:flex; align-items:center; justify-content:space-between; gap:8px; padding:9px 6px; border-bottom:1px solid #f1eafe; cursor:pointer;">' +
        '<div><strong>' + esc(dispNm) + '</strong>' +
        '<div class="nut_num" style="font-size:12px; color:var(--nut-dim);">' + esc(dispCat) + ' · P ' + f.macros.protein + 'g | C ' + f.macros.carbs + 'g | F ' + f.macros.fat + 'g</div></div>' +
        '<span class="nut_num" style="font-size:12.5px; font-weight:800; color:#4c1d95; white-space:nowrap;">' + fmt(f.kcal100) + '/100g' + esc(uInfo) + '</span>' +
      '</div>';
    });

    if (!html) {
      html = '<div style="padding:20px; text-align:center; color:var(--nut-dim); font-weight:700;">' + T("לא נמצא במאגר — עבור ללשונית 'הזנה ידנית' כדי להוסיף ולשמור אותו!", "Not found in database — use the 'Custom Entry' tab to add and save it!") + '</div>';
    }
    listEl.innerHTML = html;
  },
  pickBuiltinName: function (hebName) {
    var f = NE.findFood(hebName);
    if (!f) return;
    state.pickedFood = {
      name: displayFoodName(f.name),
      kcal100: f.kcal100,
      kcalPerUnit: f.unit ? ((f.kcal100 * f.unit.grams) / 100) : null,
      macros100: f.macros,
      macrosUnit: f.unit ? { protein: (f.macros.protein * f.unit.grams) / 100, carbs: (f.macros.carbs * f.unit.grams) / 100, fat: (f.macros.fat * f.unit.grams) / 100 } : null,
      unitLabel: f.unit ? NE.translateUnit(f.unit.label, state.lang) : null,
      liquid: !!f.liquid
    };
    state.pickedMode = f.unit ? "unit" : "g";
    state.pickedQty = f.unit ? 1 : (f.liquid ? 240 : 100);
    this.renderPickedBox();
  },
  pickCustomSearch: function (id) {
    var cf = state.data && state.data.custom_foods.find(function (x) { return x.id === id; });
    if (!cf) return;
    var m = { protein: cf.proteinG || 0, carbs: cf.carbsG || 0, fat: cf.fatG || 0 };
    state.pickedFood = {
      name: cf.name,
      kcal100: cf.kcalPer100g,
      kcalPerUnit: cf.kcalPerUnit,
      macros100: cf.kcalPer100g != null ? m : null,
      macrosUnit: cf.kcalPerUnit != null ? m : null,
      unitLabel: cf.unitLabel || T("יחידה", "unit"),
      liquid: false
    };
    state.pickedMode = cf.kcalPerUnit != null ? "unit" : "g";
    state.pickedQty = state.pickedMode === "unit" ? 1 : 100;
    this.renderPickedBox();
  },
  renderPickedBox: function () {
    var pf = state.pickedFood;
    if (!pf) return;
    document.getElementById("nutSearchResultsList").style.display = "none";
    var box = document.getElementById("nutPickedFoodBox");
    box.style.display = "block";

    var qty = Number(state.pickedQty) || 1;
    var basisK = state.pickedMode === "unit" ? (pf.kcalPerUnit || 0) : (pf.kcal100 || 0);
    var factor = state.pickedMode === "unit" ? qty : (qty / 100);
    var cal = Math.round(basisK * factor);
    var bm = state.pickedMode === "unit" ? pf.macrosUnit : pf.macros100;

    var modeSwitch = (pf.kcal100 != null && pf.kcalPerUnit != null)
      ? ('<div style="display:flex; gap:6px; margin-top:8px;">' +
          '<button type="button" class="nut_chip ' + (state.pickedMode === 'unit' ? 'is-active' : '') + '" onclick="NutUI.setPickedMode(\'unit\');">' + esc(pf.unitLabel) + '</button>' +
          '<button type="button" class="nut_chip ' + (state.pickedMode === 'g' ? 'is-active' : '') + '" onclick="NutUI.setPickedMode(\'g\');">' + (pf.liquid ? 'ml' : T('גרמים', 'grams')) + '</button>' +
        '</div>')
      : '';

    box.innerHTML =
      '<div style="padding:14px; border-radius:16px; background:#faf5ff; border:1.5px solid #d8b4fe;">' +
        '<button type="button" class="nut_btn nut_btn_pill" style="font-size:12px; margin-bottom:8px;" onclick="NutUI.renderSearchList();">' + T("→ חזרה לרשימה", "← Back to list") + '</button>' +
        '<div style="font-size:18px; font-weight:800;">' + esc(pf.name) + '</div>' +
        modeSwitch +
        '<div style="margin-top:10px;"><label class="nut_label">' + T("כמות", "Quantity") + ' (' + (state.pickedMode === 'unit' ? esc(pf.unitLabel) : (pf.liquid ? 'ml' : 'g')) + ')</label>' +
        '<input type="number" step="0.1" class="nut_input nut_num" value="' + qty + '" oninput="NutUI.updatePickedQty(this.value);"></div>' +
        '<div style="text-align:center; margin-top:12px;">' +
          '<div id="nutPickedLiveCal" class="nut_num" style="font-family:\'Rubik\',sans-serif; font-size:30px; font-weight:900; color:#4c1d95;">' + fmt(cal) + ' ' + T("קק״ל", "kcal") + '</div>' +
          (bm ? '<div id="nutPickedLiveMac" class="nut_num" style="font-size:13px; font-weight:700; color:var(--nut-dim);">P ' + fmtG(bm.protein * factor) + 'g · C ' + fmtG(bm.carbs * factor) + 'g · F ' + fmtG(bm.fat * factor) + 'g</div>' : '') +
        '</div>' +
        '<button type="button" class="nut_btn nut_btn_primary" style="width:100%; margin-top:12px;" onclick="NutUI.commitPickedFood();">' + T("+ הוסף לארוחה", "+ Add to Meal") + '</button>' +
      '</div>';
  },
  setPickedMode: function (m) {
    state.pickedMode = m;
    state.pickedQty = m === "unit" ? 1 : (state.pickedFood && state.pickedFood.liquid ? 240 : 100);
    this.renderPickedBox();
  },
  updatePickedQty: function (v) {
    var q = parseFloat(String(v).replace(",", "."));
    if (!isFinite(q) || q <= 0 || !state.pickedFood) return;
    state.pickedQty = q;
    var pf = state.pickedFood;
    var basisK = state.pickedMode === "unit" ? (pf.kcalPerUnit || 0) : (pf.kcal100 || 0);
    var factor = state.pickedMode === "unit" ? q : (q / 100);
    var elC = document.getElementById("nutPickedLiveCal");
    if (elC) elC.textContent = fmt(Math.round(basisK * factor)) + " " + T("קק״ל", "kcal");
    var bm = state.pickedMode === "unit" ? pf.macrosUnit : pf.macros100;
    var elM = document.getElementById("nutPickedLiveMac");
    if (bm && elM) elM.textContent = "P " + fmtG(bm.protein * factor) + "g · C " + fmtG(bm.carbs * factor) + "g · F " + fmtG(bm.fat * factor) + "g";
  },
  commitPickedFood: function () {
    var pf = state.pickedFood;
    if (!pf) return;
    var q = Number(state.pickedQty) || 1;
    var isU = (state.pickedMode === "unit");
    var bm = isU ? pf.macrosUnit : pf.macros100;
    apiCall("add_entries", {
      date: state.date, meal: state.modalMeal,
      items: [{
        foodName: pf.name, quantity: q, unit: isU ? "unit" : (pf.liquid ? "ml" : "g"),
        unitLabel: isU ? pf.unitLabel : null, basisKcal: isU ? (pf.kcalPerUnit || 0) : (pf.kcal100 || 0),
        basisProtein: bm ? bm.protein : null, basisCarbs: bm ? bm.carbs : null, basisFat: bm ? bm.fat : null
      }]
    }).then(function () {
      NutUI.closeModals();
      showToast(T("נוסף: ", "Added: ") + pf.name);
      loadDayAndHistory();
    });
  },
  deleteCustomFood: function (id) {
    if (!confirm(T("למחוק מאכל זה מהמאכלים השמורים שלך?", "Delete this saved custom food?"))) return;
    apiCall("delete_custom_food", { id: id }).then(function () {
      loadDayAndHistory().then(function () { NutUI.renderSearchList(); });
    });
  },
  setCustomBasis: function (b) {
    state.customBasis = b;
    document.getElementById("nutCustMode100").classList.toggle("is-active", b === "100g");
    document.getElementById("nutCustModeUnit").classList.toggle("is-active", b === "unit");
    document.getElementById("nutCustKcalLbl").textContent = b === "100g" ? T("קק״ל ל-100 גרם", "kcal per 100g") : T("קק״ל ליחידה", "kcal per unit");
    document.getElementById("nutCustQtyLbl").textContent = b === "100g" ? T("כמות שנאכלה (גרם)", "Amount eaten (g)") : T("מספר יחידות", "Number of units");
    document.getElementById("nutCustQty").value = b === "100g" ? "100" : "1";
    document.getElementById("nutCustUnitLblWrap").style.display = b === "unit" ? "block" : "none";
  },
  submitCustomFood: function () {
    var nm = (document.getElementById("nutCustName").value || "").trim();
    var kc = parseFloat(document.getElementById("nutCustKcal").value || "");
    var qt = parseFloat(document.getElementById("nutCustQty").value || "");
    if (!nm || !isFinite(kc) || kc < 0 || !isFinite(qt) || qt <= 0) {
      showToast(T("נא למלא שם מאכל, קלוריות וכמות תקינים", "Please enter a valid food name, calories, and quantity"));
      return;
    }
    var p = document.getElementById("nutCustP").value !== "" ? parseFloat(document.getElementById("nutCustP").value) : null;
    var c = document.getElementById("nutCustC").value !== "" ? parseFloat(document.getElementById("nutCustC").value) : null;
    var f = document.getElementById("nutCustF").value !== "" ? parseFloat(document.getElementById("nutCustF").value) : null;
    var isU = (state.customBasis === "unit");
    var uLbl = (document.getElementById("nutCustUnitLabel").value || T("יחידה", "serving")).trim();
    var saveCustom = document.getElementById("nutCustSaveReuse").checked
      ? { name: nm, kcalPer100g: isU ? null : kc, kcalPerUnit: isU ? kc : null, proteinG: p, carbsG: c, fatG: f, unitLabel: isU ? uLbl : null }
      : null;

    apiCall("add_entries", {
      date: state.date, meal: state.modalMeal, save_custom: saveCustom,
      items: [{ foodName: nm, quantity: qt, unit: isU ? "unit" : "g", unitLabel: isU ? uLbl : null, basisKcal: kc, basisProtein: p, basisCarbs: c, basisFat: f }]
    }).then(function () {
      NutUI.closeModals();
      showToast(T("המאכל נוסף ליומן", "Custom food added"));
      loadDayAndHistory();
    });
  },
  openProfileModal: function () {
    if (!state.data) return;
    var s = state.data.settings;
    state.profSex = s.sex || "male";
    state.profGoalMode = s.goalMode || "maintain";
    document.getElementById("nutProfName").value = s.profileName || (state.data.identity && state.data.identity.member_name) || BOOT.memberName || "";
    document.getElementById("nutProfAge").value = s.age;
    document.getElementById("nutProfWeight").value = s.weightKg;
    document.getElementById("nutProfTargetWeight").value = s.targetWeightKg != null ? s.targetWeightKg : "";
    document.getElementById("nutProfHeight").value = s.heightCm;
    document.getElementById("nutProfBaseBurn").value = s.baseBurn;
    document.getElementById("nutProfDailyTarget").value = s.dailyTarget;
    document.getElementById("nutProfStepsGoal").value = s.stepsGoal;
    this.setProfSex(state.profSex);
    this.setGoalMode(state.profGoalMode);
    this.updateBmrHint();
    document.getElementById("nutProfileModal").classList.add("is-open");
  },
  setProfSex: function (sx) {
    state.profSex = sx;
    document.getElementById("nutSexMale").classList.toggle("is-active", sx === "male");
    document.getElementById("nutSexFemale").classList.toggle("is-active", sx === "female");
    this.updateBmrHint();
  },
  setGoalMode: function (gm) {
    state.profGoalMode = gm;
    document.querySelectorAll("[data-goal-mode]").forEach(function (b) {
      b.classList.toggle("is-active", b.getAttribute("data-goal-mode") === gm);
    });
    this.updateBmrHint();
  },
  calcDraftBmr: function () {
    var age = parseInt(document.getElementById("nutProfAge").value, 10) || 35;
    var wt = parseFloat(document.getElementById("nutProfWeight").value) || 72;
    var ht = parseFloat(document.getElementById("nutProfHeight").value) || 174;
    var b = 10 * wt + 6.25 * ht - 5 * age;
    return Math.round(state.profSex === "female" ? (b - 161) : (b + 5));
  },
  updateBmrHint: function () {
    var bmr = this.calcDraftBmr();
    var wt = parseFloat(document.getElementById("nutProfWeight").value) || 72;
    var protRec = Math.round(wt * (state.profGoalMode === "lose" ? 1.8 : 1.6));
    document.getElementById("nutBmrFormulaText").textContent = isEn()
      ? ("Resting BMR (Mifflin-St Jeor): ~" + fmt(bmr) + " kcal/day · Recommended runner protein: ~" + protRec + "g/day.")
      : ("חילוף חומרים במנוחה (BMR): כ-" + fmt(bmr) + " קק״ל ביום · חלבון מומלץ לרצים במשקלך: כ-" + protRec + " גרם ביום.");
  },
  applyRecommendedNumbers: function () {
    var bmr = this.calcDraftBmr();
    var baseNoMove = Math.round((bmr * 1.12) / 10) * 10;
    var target = baseNoMove + 350;
    if (state.profGoalMode === "lose") target = Math.max(1200, baseNoMove - 150);
    if (state.profGoalMode === "gain") target = baseNoMove + 600;
    document.getElementById("nutProfBaseBurn").value = baseNoMove;
    document.getElementById("nutProfDailyTarget").value = Math.round(target / 10) * 10;
  },
  saveProfileForm: function () {
    apiCall("save_profile", {
      profileName: document.getElementById("nutProfName").value,
      sex: state.profSex,
      age: parseInt(document.getElementById("nutProfAge").value, 10) || 35,
      weightKg: parseFloat(document.getElementById("nutProfWeight").value) || 72,
      targetWeightKg: document.getElementById("nutProfTargetWeight").value,
      heightCm: parseFloat(document.getElementById("nutProfHeight").value) || 174,
      goalMode: state.profGoalMode,
      baseBurn: parseInt(document.getElementById("nutProfBaseBurn").value, 10) || 1700,
      dailyTarget: parseInt(document.getElementById("nutProfDailyTarget").value, 10) || 2100,
      stepsGoal: parseInt(document.getElementById("nutProfStepsGoal").value, 10) || 10000,
      autoSplitMeals: document.getElementById("nutProfAutoMeals").checked ? 1 : 0
    }).then(function () {
      NutUI.closeModals();
      showToast(T("הפרופיל והיעדים נשמרו בהצלחה ✓", "Profile & targets saved ✓"));
      loadDayAndHistory();
    });
  },
  openWeightModal: function () {
    if (!state.data) return;
    document.getElementById("nutWtDate").value = todayIso();
    document.getElementById("nutWtVal").value = state.data.settings.weightKg;
    this.renderWeightTrend();
    document.getElementById("nutWeightModal").classList.add("is-open");
  },
  renderWeightTrend: function () {
    var list = (state.data && state.data.weight_log) || [];
    var box = document.getElementById("nutWeightTrendBox");
    if (!list.length) {
      box.innerHTML = '<div style="padding:14px; text-align:center; color:var(--nut-dim); font-weight:700;">' +
        T("עדיין אין שקילות שמורות — הזן שקילה למעלה כדי לעקוב אחרי המגמה והממוצע הנע.", "No weigh-ins yet — log your weight above to track your 7-day moving average.") +
      '</div>';
      return;
    }
    box.innerHTML = '<div style="font-size:13px; font-weight:800; color:#5b21b6; margin-bottom:6px;">' + T("השקילות האחרונות (כולל ממוצע נע ל-7 ימים):", "Recent Weigh-Ins (with 7-day moving avg):") + '</div>' +
      list.slice().reverse().map(function (w) {
        return '<div style="display:flex; justify-content:space-between; padding:7px 10px; border-radius:10px; background:#faf7ff; border:1px solid #ede9fe; margin-bottom:5px; font-size:13.5px;">' +
          '<span class="nut_num" style="font-weight:700;">' + esc(w.date) + '</span>' +
          '<span class="nut_num"><strong>' + w.weightKg + ' kg</strong> <small style="color:var(--nut-dim);">(' + T("ממוצע נע: ", "7d avg: ") + w.movingAvg + ')</small></span>' +
        '</div>';
      }).join("");
  },
  submitWeightLog: function () {
    var wt = parseFloat(document.getElementById("nutWtVal").value);
    var dt = document.getElementById("nutWtDate").value || todayIso();
    if (!isFinite(wt) || wt < 30 || wt > 250) {
      showToast(T("נא להזין משקל תקין בק״ג", "Please enter a valid weight in kg"));
      return;
    }
    apiCall("log_weight", { date: dt, weightKg: wt }).then(function () {
      showToast(T("השקילה נשמרה ועודכנה במעקב ✓", "Weigh-in saved ✓"));
      loadDayAndHistory().then(function () { NutUI.renderWeightTrend(); });
    });
  },
  openWorkoutModal: function (woId) {
    var existing = null;
    if (woId && state.data) {
      existing = state.data.workouts.find(function (w) { return w.id === woId; }) || null;
    }
    state.editingWorkout = existing;
    state.woType = existing ? existing.type : "run";
    state.woIntensity = existing ? existing.intensity : "moderate";
    document.getElementById("nutWoModalTitle").textContent = existing
      ? T("עריכת אימון ידני", "Edit Workout")
      : T("🏃 הוספת אימון משלים", "🏃 Add Workout");
    document.getElementById("nutWoDuration").value = existing ? existing.durationMin : 45;
    document.getElementById("nutWoDistance").value = (existing && existing.distanceKm != null) ? existing.distanceKm : "";
    document.getElementById("nutWoCustomName").value = (existing && existing.customName) ? existing.customName : "";
    document.getElementById("nutWoManualKcal").value = (existing && existing.manual) ? existing.calories : "";
    document.getElementById("nutWoDeleteBtn").style.display = existing ? "inline-flex" : "none";
    this.renderWoChips();
    this.updateWoPreview();
    document.getElementById("nutWorkoutModal").classList.add("is-open");
  },
  renderWoChips: function () {
    document.getElementById("nutWoTypeChips").innerHTML = WORKOUT_TYPES.map(function (t) {
      return '<button type="button" class="nut_chip ' + (state.woType === t.id ? 'is-active' : '') + '" onclick="NutUI.setWoType(\'' + t.id + '\');">' + esc(isEn() ? t.en : t.he) + '</button>';
    }).join("");
    document.getElementById("nutWoCustomNameWrap").style.display = state.woType === "other" ? "block" : "none";
    document.getElementById("nutWoIntensityChips").innerHTML = INTENSITIES.map(function (i) {
      return '<button type="button" class="nut_chip ' + (state.woIntensity === i.id ? 'is-active' : '') + '" onclick="NutUI.setWoInt(\'' + i.id + '\');">' + esc(isEn() ? i.en : i.he) + '</button>';
    }).join("");
  },
  setWoType: function (t) { state.woType = t; this.renderWoChips(); this.updateWoPreview(); },
  setWoInt: function (i) { state.woIntensity = i; this.renderWoChips(); this.updateWoPreview(); },
  updateWoPreview: function () {
    if (!state.data) return;
    var dur = parseFloat(document.getElementById("nutWoDuration").value) || 0;
    var dstVal = document.getElementById("nutWoDistance").value;
    var dst = dstVal !== "" ? parseFloat(dstVal) : null;
    var man = document.getElementById("nutWoManualKcal").value;
    var kcal = man !== "" ? (parseInt(man, 10) || 0) : NE.workoutCaloriesCalc(state.woType, state.woIntensity, dur, dst, state.data.settings.weightKg);
    document.getElementById("nutWoPreviewBox").textContent = T("שריפה משוערת לאימון זה: ", "Estimated workout burn: ") + fmt(kcal) + " kcal";
  },
  submitWorkoutForm: function () {
    var dur = parseFloat(document.getElementById("nutWoDuration").value) || 0;
    if (dur <= 0) { showToast(T("נא להזין משך בדקות", "Please enter duration in minutes")); return; }
    var dstVal = document.getElementById("nutWoDistance").value;
    var manVal = document.getElementById("nutWoManualKcal").value;
    apiCall("save_workout", {
      id: state.editingWorkout ? state.editingWorkout.id : 0,
      date: state.date, type: state.woType,
      customName: document.getElementById("nutWoCustomName").value,
      durationMin: dur, intensity: state.woIntensity,
      distanceKm: dstVal !== "" ? parseFloat(dstVal) : null,
      manualCalories: manVal !== "" ? parseInt(manVal, 10) : null
    }).then(function () {
      NutUI.closeModals();
      showToast(T("האימון נשמר ועודכן במאזן", "Workout saved"));
      loadDayAndHistory();
    });
  },
  deleteCurrentWorkout: function () {
    if (!state.editingWorkout) return;
    apiCall("delete_workout", { id: state.editingWorkout.id }).then(function () {
      NutUI.closeModals();
      showToast(T("האימון נמחק", "Workout deleted"));
      loadDayAndHistory();
    });
  },
  saveSteps: function () {
    var v = parseInt(document.getElementById("nutStepsInput").value || "0", 10);
    if (!isFinite(v) || v < 0) { showToast(T("נא להזין מספר צעדים תקין", "Please enter a valid step count")); return; }
    apiCall("set_steps", { date: state.date, steps: v }).then(function () {
      showToast(T("נשמרו ", "Saved ") + fmt(v) + T(" צעדים", " steps"));
      loadDayAndHistory();
    });
  }
};

document.addEventListener("DOMContentLoaded", function () {
  loadDayAndHistory();
});

})(window);
