# Admin Web · لوحة تيسير — Functional Spec Digest (V2)

Source: Figma `t7QfCOvy3sUNLvsDCMkv8Y`, page `4004:1147` (Admin Web · V2, 111 screen frames, 12 flows A0–A11, 36 sub-flows), stories page `4314:803` (55 stories A0-01…A11-07, all screens covered), doc frame `A · اقرأ أولاً` (`4312:30175`), whole-story page (GS0–GS14).
Method: XML metadata + per-screen wrapper descriptions + screenshots of primary screens, drawers and dialogs. Sample data: November 2026, cities طرابلس/بنغازي/مصراتة/الزاوية, banks مصرف الجمهورية / مصرف الوحدة / مصرف التجارة والتنمية, LYD (د.ل) with 2 decimals.

State notation as in bank spec: primary / empty / loading / error / waiting / secondary; **drawer** = left side panel over the list; **dialog** = centered modal.

---

## 0. Product context

Tayseer team monitors the whole platform, never activates customers or decides installments (bank decides; merchant accepts orders). Tayseer: onboards merchants, verifies merchant account ownership, sets merchant rate p, collects its share from merchants by monthly invoice outside the bank, manages cash switch & platform policies, raises Flags/fraud freezes, arbitrates exchange disputes, runs content (banners, categories), supports all parties via tickets, and reports.

### Read-first shared rules

| Rule      | Detail                                                                                                                                                                                                                                                       |
| --------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| الخصوصية  | Customer data **masked by default for all Tayseer team**. Reveal requires a reason, **5 minutes**, logged; **Risk reviews all reveal requests** (from all parties, incl. bank portal).                                                                       |
| الأدوار    | المدير العام: second approvals, policies, team. العمليات: customers, merchants, banks, orders. المالية: merchant shares. المخاطر: Flags, fraud, audit. الدعم: tickets. المحتوى: catalog & banners.                                                           |
| السياسات  | Cash switch: مقفول / لكل التطبيق / لمحلات محددة. Installment limit **33%** of salary; **3 failures → Flag**; default merchant rate **p = 20%**. Any change = proposal with second approval; **emergency stop is immediate and logged**.                       |
| المهل     | Merchant onboarding review **3 days** (dashboard says "يوما عمل"); bank response on activation **48h**, then recommendation to switch bank to manual; merchant share due **end of month**, reminder after **7 days**, suspension proposed after **30 days**. |
| الحالات    | Every list: loading, empty, no results, offline or bank integration down. Every payment goes through confirmation; every manual decision logged in audit.                                                                                                    |
| التنقل    | Sidebar with 4 groups: الرئيسية، الأطراف، التشغيل، الحوكمة. Details in side drawer, confirmations in dialog.                                                                                                                                                  |
| Prototype | ▶ V2 · Prototype, start points «Admin Web ·».                                                                                                                                                                                                                |

### Pricing / share formulas (from screens)

- Customer installment price = merchant price × (1 + p). Tayseer share on each **collected** installment = installment × p/(1+p) (p=20% → 16.67%; 375 → 62.50).
- Cash sale: markup p/2; Tayseer share = cash amount × (p/2)/(1+p/2) (p=20% → 9.09%). Read-first of A7: "p على الأقساط وp/2 على الكاش".
- Failed installment carries no share. Share invoiced monthly to merchant (INV-YYYY-MM-<merchant>), paid outside bank.
- Bank transfers the full collected installment to merchant (A-5.1 «المصرف يخصم القسط كل شهر ويحوله كامل للمحل»).

---

## 1. Roles, permissions, authority, auth

### 1.1 Roles (6) — sample users

| Role (AR)        | Key               | Sample user    | Permissions (from screens/stories)                                                                                                                                                                                                                                                                    |
| ---------------- | ----------------- | -------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| المدير العام     | `general_manager` | سامي الترهوني  | Everything; **second approver** for: cash switch, merchant rate p change, merchant suspension, bank → manual mode, platform policies (limit %, failures before Flag, default p); team & roles (invite/suspend); emergency cash stop; reports, what-if, recommendations                                |
| العمليات         | `operations`      | نادية السويحلي | Customers (view, reveal w/ reason, request Flag lift), merchants (onboarding review, missing docs, accept → agreement, reject, propose p change, propose suspension, ownership verification), banks (monitor, open ticket, propose manual mode), orders & plans (monitor), propose cash switch change |
| المالية          | `finance`         | خالد بن حليم   | Merchant share invoices, record payment (with reference), reminders, link unmatched payments, export ledger; can propose default p                                                                                                                                                                    |
| المخاطر والامتثال | `risk_compliance` | ريم بن سعود    | All risk alerts (Flags, salary transfer, fraud, data reveals from all parties), **second approver for Flag lift**, immediate fraud freeze (24h), close alerts with reason, audit log review/export; can propose failures-before-Flag & limit %                                                        |
| الدعم            | `support`         | منير الككلي    | Tickets (reply, open on behalf of party, close, reassign), reveal data with reason; arbitration of exchange disputes (story A5-04 «بصفتي في الدعم») — screens show ops user doing it                                                                                                                  |
| المحتوى          | `content`         | رحاب الشريف    | Catalog: categories (incl. cash-only), banners (draft/publish), offers, product reports (hide/ignore)                                                                                                                                                                                                 |

(The A-11.0 roles drawer is a copy-paste of the bank drawer — wrong descriptions; use the table above.)

### 1.2 Four-eyes rules

| Action                                                                                                                                                                                                                                                       | Maker                                                          | Checker                            | Notes                                                                             |
| ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | -------------------------------------------------------------- | ---------------------------------- | --------------------------------------------------------------------------------- |
| Lift Flag (رفع الإيقاف)                                                                                                                                                                                                                                       | Operations                                                     | Risk & compliance                  | requester sees read-only «بانتظار الموافقة الثانية»                               |
| Change merchant rate p                                                                                                                                                                                                                                       | Operations                                                     | General manager                    | applies to **new orders only**; current p stays until approval                    |
| Suspend merchant                                                                                                                                                                                                                                             | Operations (or proposed by system after 30 days overdue share) | General manager («إرسال للموافقة») | new orders stopped, products hidden, existing orders complete, customers notified |
| Bank → manual mode                                                                                                                                                                                                                                           | Operations                                                     | General manager                    | bank notified after approval                                                      |
| Cash switch change                                                                                                                                                                                                                                           | Operations (any member)                                        | General manager                    |                                                                                   |
| Platform policies (default p, failures before Flag, installment limit)                                                                                                                                                                                       | finance / risk                                                 | General manager                    | change log table                                                                  |
| Reopen cash after emergency stop                                                                                                                                                                                                                             | —                                                              | second approval                    |                                                                                   |
| Fraud final decision                                                                                                                                                                                                                                         | Risk (immediate temp freeze)                                   | second approval within 24h         |                                                                                   |
| Emergency cash stop                                                                                                                                                                                                                                          | GM (any authorized)                                            | none — immediate, logged           |                                                                                   |
| Self-approval always blocked: «اللي اقترح التغيير ما يقدرش يوافق عليه بنفسه». Approvals note «الموافقة الثانية تُسجّل باسمك».                                                                                                                                  |
| Not four-eyes (single confirm): accept merchant onboarding, request missing docs, reject onboarding, ownership verification, hide product, cash-only category, banner publish, record payment, link payment, arbitration decision, close alert, reveal data. |

### 1.3 Authentication (A0)

Same as bank: phone + password; new device → SMS OTP + **general manager notified**; 5 failures → lock 15 min (GM notified); idle 15 min → logout with draft kept and return to same page; forgot password (phone → 6-digit OTP valid 5 min → new password → other sessions closed, GM notified); invite acceptance shows role, **scope (نطاق)** and permissions, invite valid **48h** (A-0.3 label says 7 days / one-time — inconsistency); 2FA mandatory for all (A-11.0 KPI 100%).

---

## 2. Navigation (as designed)

Rail (top→bottom): logo «ت»; الرئيسية (home); الأطراف (people); التشغيل (document); الحوكمة (shield). Bottom: bell → notifications drawer; «?»; ⚙.
Tree header: group title + «لوحة الإدارة»; green «+»; org switcher card «تيسير · فريق العمليات»; search «ابحث أو انتقل لصفحة… ⌘K»; «الصفحات»; «اختصارات»; «+ إنشاء جديد (N)»; user card + logout.

| Group    | Pages (order, badge counts in design)                                        |
| -------- | ---------------------------------------------------------------------------- |
| الرئيسية | لوحة القيادة · المهام (14) · التذاكر والمحادثات (6)                          |
| الأطراف   | الزبائن · المحلات (3) · المصارف (1)                                           |
| التشغيل  | الطلبات والخطط · الكتالوج والمحتوى · المالية والمحاسبة (5)                   |
| الحوكمة  | المخاطر والامتثال (4) · التقارير والبحث التشغيلي · سجل التدقيق · الإعدادات (1) |

Shortcuts: • مصرف الوحدة · الربط متأخر (red) · • طلبات انضمام المحلات (blue).
Settings (A-11.0 الفريق والأدوار, A-11.1 مفتاح الكاش والسياسات) live under الحوكمة > الإعدادات.
Dashboard header: «صباح الخير يا <name> · كل المصارف · كل المدن · <day date>», button «تقرير الشهر»; city switcher (A-1.0 اختيار المدينة: a city or «كل ليبيا»).
List page pattern identical to bank (title/subtitle, 4 KPI tabs, search, filter chips incl. المدينة/المصرف/المحل/النظام, table, ⋯, pagination).

---

## 3. Modules and sub-flows

### A0 · الدخول والأمان (11 screens) — A0-01…A0-05, GS0-02

A-0.1 `4303:184978` تسجيل الدخول · `4303:185001` خطأ · `4303:185025` جهاز جديد · رمز التأكيد · `4303:185044` الحساب مقفول · `4303:185065` انتهت الجلسة. A-0.2 `4303:185086` رقم الهاتف → `4303:185109` الرمز → `4303:185128` كلمة مرور جديدة → `4303:185158` تم التغيير. A-0.3 `4303:185179` قبول دعوة عضو · `4303:185217` الدعوة منتهية. Rules as §1.3.

### A1 · الرئيسية والمهام (14 screens) — A1-01…A1-06, GS0-01, GS0-03

**A-1.0 لوحة القيادة** (per role):

- `4303:185613` **العمليات** — KPI cards: نوفمبر GMV 2,960,400.00 (تقسيط وكاش · بالدينار, +3.2%) · زبائن مفعّلون هذا الشهر 412 (من كل المصارف, +5) · محلات جديدة 4 (طلبات انضمام بانتظار المراجعة, 3 اليوم) · طلبات اليوم 18 (عند المحلات والمصارف). «يحتاج إجراء · 14 مهمة»: 3 طلبات انضمام محلات فاتت مهلتها (مهلة المراجعة يوما عمل) · مصرف متأخر في الرد (مصرف الوحدة · 41 طلب تفعيل بدون رد منذ 3 أيام) · زبون عليه 3 فشل (Flag auto, installments stopped). Chart الزبائن المفعّلون · 12 شهراً · كل المصارف (link التقارير). Legend «الطلبات حسب الحالة · نوفمبر»: تم التسليم 412 (71%) · قيد التجهيز 70 (12%) · مرفوض 52 (9%) · عند المحل 46 (8%). Table «آخر الطلبات · عبر كل المحلات» (link كل الطلبات): الطلب TS-xxxxx, المحل + customer, القيمة, الحالة (جديد / مصرف متأخر في الرد / فاتت المهلة), 👁.
- `4303:185677` **المدير العام** — KPIs: GMV · زبائن مفعّلون · متوسط زمن الطلب 5.2 (من الطلب للتسليم · بالساعات) · **بانتظار موافقتك 4** (مفتاح الكاش · نسبة · سياسة). يحتاج إجراء «3 موافقات»: تشغيل مفتاح الكاش (فتح الشراء كاش في كل التطبيق · اقترحه خالد بن حليم) · تغيير نسبة محل (بيت التقنية · من 20% إلى 18% · اقترحتها نادية) · سياسة الحد (عدد الفشل قبل الإيقاف من 3 إلى 4 · اقترحته ريم).
- `4303:185741` **المالية** — KPIs: GMV · نجح الخصم 3,212 (من كل الأقساط) · خصومات فاشلة 12 (في كل المصارف) · حصص مستحقة 2 (فواتير نوفمبر · لم تُدفع). يحتاج إجراء 5: حصة متأخرة (البركة للأجهزة · أكتوبر 1,240.00 · متأخرة 9 أيام) · دفعة بدون فاتورة (دار الأثاث · 2,000.00 · طابقه مع فاتورة) · مصرف لم يرسل النتائج (مصرف الوحدة · نتائج خصم نوفمبر). Chart نسبة نجاح الخصم · كل المصارف. Legend نتائج خصم نوفمبر (نجح 3,212 96.1% / قيد التنفيذ 117 / فشل · محاولة ثانية 12 / منقول لآخر الخطة 0). Table «حصص المحلات · نوفمبر» (الفاتورة, المحل + MR, المبلغ, الحالة مدفوعة/متأخرة).
- States: `4303:186250` جولة 1 من 2 · `4303:186322` جولة 2 من 2 · `4303:186391` شرح الصفحة · `4303:185805` اختيار المدينة · `4303:186474` جاري التحميل · `4303:186486` بدون اتصال (changes paused) · `4303:186566` ربط مصرف متوقف (bank X automatic link down: its requests switch to manual mode, team follows up with bank).
  **A-1.1 المهام** `4303:186032` · فاضية `4303:186140`. KPI tabs: كل المهام 9 · محلات جديدة 2 (بانتظار ردك) · طلبات اليوم 5 · فاتت مهلتها 3. Search «ابحث بالمهمة أو الطرف…», chips المدينة/النوع/الفترة, تصدير. Columns: المهمة (id · انضمام محل / تغيير نسبة · 20% إلى 18% / مصرف متأخر في الرد / طلب انضمام محل جديد), الطرف (merchant/bank/customer + phone), المبلغ, المهلة, الحالة (متأخر / يحتاج موافقة ثانية / قيد المراجعة / جديد). Task sources: merchant onboarding, overdue shares, risk alerts, tickets.
  **A-1.3 الإشعارات** drawer `4303:185881` · فاضية `4303:185961`: grouped by day; e.g. طلب انضمام محل جديد (مصراتة · منذ 5 دقائق) · زبون وصل 3 فشل (توقف التقسيط) · دفعة حصة وصلت (merchant · 8,736.00 · 9:05) · تنبيه نقل مرتب (بلّغ عنه مصرف الجمهورية) · مصرف متأخر في الرد (41 طلب تفعيل · 3 أيام).

### A2 · الزبائن (11 screens; operations; Flag lift needs risk) — A2-01…A2-06, GS7-04, GS11-02, GS11-04

**A-2.0 الزبائن** `4305:5544` · loading `4305:6294` · لا نتائج `4305:6610` · بدون اتصال `4305:7253`. Subtitle «كل زبائن تيسير شوب في كل المصارف · البيانات الحساسة مخفية»; buttons تصدير, الفلاتر المحفوظة. KPI tabs: مسجلون 18,420 (في التطبيق) · مفعّلون 6,940 (في 3 مصارف) · عليهم Flag 23 (3 فشل أو نقل مرتب) · بانتظار التفعيل 214 (عند المصارف). Search by name/phone/file no; chips المصرف/الحالة/الفترة. Columns: الملف (CU-xxxxx · context), الزبون (masked phone), المتاح الشهري, المصرف (bank + plan summary/status note), الحالة (مفعّل / Flag / قيد التفعيل / موقوف). Tayseer monitors only.
**A-2.1 ملف زبون**: `4305:7914` Flag drawer (badge «Flag · 3 فشل»; failures table القسط/الشهر/النتيجة «فشل مرتين»/الحالة «نُقل»; info المصرف · branch, الخطط (1 نشطة · product), المتبقي, الحالة «التقسيط موقوف منذ <date>»; timeline «سجل الحساب»: تفعيل الحساب → أول فشل (نُقل لآخر الخطة) → الفشل الثالث (Flag تلقائي) → مراجعة الامتثال; actions **طلب رفع الإيقاف** / إظهار البيانات). `4305:8518` إظهار البيانات · السبب (reason, 5 min, logged).
**A-2.2 طلب رفع الإيقاف**: `4305:8907` dialog (ops) «طلب رفع إيقاف <name>؟» rows السبب (سدّدت في الفرع · RC-7790), أكّده المصرف (bank · date), الموافقة الثانية (ريم بن سعود · الامتثال); «إرسال للموافقة» → `4305:9279` بانتظار الموافقة الثانية (requester read-only) → `4305:9728` موافقة رفع الإيقاف (risk drawer: طلبه, السبب, أكّده المصرف, «المتاح بعد الرفع: حسب رد المصرف»; **موافقة ورفع الإيقاف** / رفض الطلب) → `4305:10170` تم رفع الإيقاف (customer can buy again; bank & merchant notified).
**A-2.3 زبون نقل مرتبه** `4305:10591` drawer: badge «نقل المرتب · بلاغ المصرف»; table البيان/قبل/الآن/الحالة: المرتب (يُحال للجمهورية → لم يصل نوفمبر · نقل), التقسيط (مفعّل → موقوف · تلقائي), أقساط قائمة (8 × 350.00 · يتابعها المصرف); info بلّغ (bank · date), المحل (تبلّغ), آخر تواصل; note «التعهّد بعدم نقل المرتب جزء من التفعيل»; actions التواصل مع الزبون / فتح تذكرة مع المصرف.

### A3 · المحلات (12 screens; operations; p change = GM) — A3-01…A3-06, GS1-01…GS1-05, GS8-04, GS9-01, GS12-04

**A-3.0 المحلات** `4306:8839` · loading `4306:9560`. Subtitle «128 محل نشط في 4 مدن · النسبة p لكل محل · الانضمام بمراجعة تيسير»; buttons **دعوة محل**, تصدير. KPI tabs: محلات نشطة 128 (طرابلس 71 · بنغازي 34) · طلبات انضمام 3 · حصة متأخرة 5 (أكثر من 7 أيام) · متوسط النسبة 19% (من سعر المحل). Search by name/id/city; chips المدينة/الحالة/الفترة. Columns: المحل (name · MR-xxxx · n فروع / قدّم قبل يومين), المسؤول (name · role: المالك / مديرة فرع), مبيعات نوفمبر, النسبة والمدينة (النسبة 20% · كل المدن / مقترحة 20% · مصراتة), الحالة (نشط / طلب انضمام / حصة متأخرة / موقوف).
**A-3.1 مراجعة طلب انضمام** `4306:9891` drawer: badge «طلب انضمام · يتبقى يوم»; auto-verification table المستند/المرفوع/التحقق/الحالة: السجل التجاري (TR-60127 · مطابق للسجل), جواز المالك (name · صالح حتى 2029), حساب التحويل (bank ··· 3310 · باسم المحل), عقد الإيجار (غير مرفوع · ناقص); info النشاط, الفروع (count · city), النسبة المقترحة 20%, قدّمه (date · من البوابة/التطبيق); timeline «مراحل الانضمام»: تقديم الطلب → التحقق الآلي (السجل والجواز والحساب) → مراجعة تيسير → توقيع الاتفاقية (من المالك برمز) → تفعيل المتجر (بعد التوقيع); note «قرارك يُسجّل باسمك»; **قبول وإرسال الاتفاقية** / طلب نواقص أو رفض.

- `4306:10885` قبول dialog «قبول <merchant>؟» «نرسل الاتفاقية للمالك يوقّعها برمز. بعد التوقيع يتفعّل المتجر ويقدر ينشر منتجاته مباشرة.» rows النسبة p, الفروع, حساب التحويل → `4306:11263` تم قبول المحل (agreement sent; store awaiting signature).
- `4306:10490` طلب نواقص dialog «شن ناقص من <merchant>؟»: عقد الإيجار (أو ما يثبت مقر المحل) / صورة واجهة المحل / شهادة ضريبية / مستند آخر; «إرسال للمحل» (merchant sees list in portal; request paused until upload; resumes where it stopped — GS1-04).
- `4306:11569` سبب رفض dialog «لماذا ترفض الانضمام؟»: السجل التجاري لا يطابق (الاسم أو النشاط مختلف) / نشاط غير مسموح بالتقسيط / حساب التحويل باسم شخص آخر / سبب آخر; «رفض الطلب» (reason to merchant; can re-apply).
  **A-3.2 تفاصيل محل** `4306:11805` drawer: badge «نشط · منذ مارس 2026»; KPI table المؤشر/نوفمبر/أكتوبر/الحالة (المبيعات, نسبة القبول, حصة تيسير «مدفوعة»); info النسبة p, الفروع, حساب التحويل, المسؤولة; note «تغيير النسبة أو الإيقاف يحتاج موافقة ثانية»; **تغيير النسبة** / إيقاف المحل.
- `4306:12229` تغيير النسبة dialog «النسبة الجديدة لـ<merchant>»: 18% (سعر الزبون ينزل 1.7%) / الحالية · 20% / 22% / نسبة أخرى; متابعة → `4306:12458` تأكيد اقتراح النسبة (goes to GM; current stays; new rate for new orders only).
- `4306:12673` إيقاف المحل dialog «إيقاف <merchant>؟» «ما يستقبل طلبات جديدة من اليوم، ومنتجاته تختفي من التطبيق. الطلبات القائمة تكمل، والزبائن يتبلّغوا.» rows السبب (حصة متأخرة 30 يوم), طلبات قائمة (6 · تكمل للتسليم); red **إرسال للموافقة**.
  **A-3.3 تحقق ملكية حساب** `4306:12981` drawer: badge «تغيير حساب · بانتظار تحققك»; compare الحالي/الجديد (المصرف, رقم الحساب [جديد], اسم المستفيد [مطابق], رمز المالك [أُدخل · time · مؤكد]); info طلبه (owner), التحويلات حتى التأكيد (على الحساب الحالي); timeline طلب المحل (رمز المالك) → تحقق تيسير من الملكية (بانتظارك) → تأكيد المصرف للمستفيد (بعد تحققك); note «التأكيد من جهتين: تيسير ثم المصرف»; **تأكيد الملكية وإرسال للمصرف** / رفض الطلب. Same flow applies to initial onboarding account (GS1-03): no money to an account not confirmed by both.

### A4 · المصارف (6 screens; operations) — A4-01, A4-02, GS7-05

**A-4.0 المصارف الشريكة** `4306:13429` · loading `4306:14079` · ربط متوقف `4306:14409` (banner; requests turn into manual lists). Subtitle «3 مصارف · الوضع الآلي أو اليدوي · صحة الربط لحظياً»; buttons سجل الربط, تصدير. KPI tabs: مصارف شريكة 3 (2 آلي · 1 يدوي) · زبائن مفعّلون 6,940 · نجاح الخصم 99.2% (نوفمبر) · ربط متوقف 1. Columns: المصرف (name · customers · branches), المسؤول (name · role: مديرة فرع / مسؤول الربط / مديرة العمليات), محصل نوفمبر, الوضع (آلي · آخر مزامنة 10:42 / آلي · متوقف منذ 9:40 / يدوي · قوائم Excel), الحالة (يعمل / الربط متوقف).
**A-4.1 تفاصيل مصرف** `4306:15077` drawer: badge «الربط متوقف · منذ 9:40»; KPI table المؤشر/نوفمبر/أكتوبر/الحالة: زمن رد التفعيل (3 أيام vs 6 ساعات · متأخر), نجاح الخصم (97.1% vs 98.4% · أقل), طلبات معلّقة (41 vs 3 · مرتفع); info الوضع (آلي · API), آخر رد, المسؤول, تذاكر مفتوحة; note «تغيير الوضع يحتاج موافقة المدير العام»; **فتح تذكرة مع المصرف** / تحويل للوضع اليدوي → `4306:15507` dialog «تحويل <bank> للوضع اليدوي؟» (new requests & deductions sent to bank as Excel lists; back to automatic when link returns; rows طلبات معلّقة 41 · تُرسل في قائمة, خصم ديسمبر قائمة يدوية, الموافقة الثانية <GM>; «إرسال للموافقة») → `4306:15722` تم إرسال الاقتراح (bank notified after approval). Rule: bank silent >48h on activation → recommend manual mode (A-9.2).

### A5 · الطلبات والخطط (8 screens; operations & support) — A5-01…A5-04, GS3, GS5-05, GS10-02

**A-5.0** `4307:14206` · loading `4307:15018` · لا نتائج `4307:15368`. Subtitle «كل الطلبات في كل المحلات · تيسير تراقب وتصعّد، والمحل والمصرف يقرروا»; buttons تصدير, الفلاتر المحفوظة. KPI tabs: طلبات نوفمبر 1,412 (تقسيط 1,180 · كاش 232) · عند المحل 86 (بانتظار القبول) · مرفوضة تلقائياً 64 (فوق المتاح) · استبدال مفتوح 7 (خلال 7 أيام). Columns: الطلب (TS-xxxxx · time), الزبون, القيمة, المحل والنوع (merchant · تقسيط · 6/12 شهر / كاش / استبدال معترض عليه), الحالة (عند المحل / قيد التجهيز / مرفوض تلقائياً / تحكيم / تم التسليم …).
**A-5.1** `4307:16046` order & plan drawer: badge «خطة نشطة · 1 من 12 مدفوع»; installments table القسط/الموعد/المبلغ/الحالة (خُصم / قيد التنفيذ / جديد); info المحل · p, المصرف, **حصة تيسير 62.50 لكل قسط محصّل**, الاستلام (توصيل · برمز 4821); timeline طلب الزبون (فحص المتاح تلقائياً) → قبول المحل → التسليم برمز (driver) → الخطة (12 قسط · آخرها date); note «تيسير تراقب: القرار للمحل والمصرف»; فتح تذكرة / عرض الزبون. `4307:16688` طلب مرفوض تلقائياً: requested installment > bank-set available (450 vs 0.00 · فوق المتاح; longest plan 12 months · لا تكفي); rejected before reaching merchant; customer offered alternatives (longer plan, limit raise via merchant); «المحل ما شافش الطلب».
**A-5.2 تحكيم استبدال** `4307:17149` drawer: badge «اعتراض على رفض الاستبدال»; merchant rejected for «سوء استخدام», customer objected within 7 days with photos/video; table البيان/الزبونة/المحل/الحالة: العيب (مختلف), المدة (اليوم 5 من 7 · ضمن المدة), الأدلة (3 صور وفيديو / تقرير فحص · مرفوعة); info المحل, القسط «لا يتغيّر في الاستبدال», مهلة التحكيم يومان; **قبول الاستبدال** / تأييد رفض المحل → `4307:17612` تأكيد («نلزم المحل يستبدلها بنفس المنتج خلال 3 أيام. القسط ما يتغيّرش، والطرفين يتبلّغوا»; rows الطلب, المحل, المهلة 3 أيام; تأكيد القرار) → `4307:17986` تم التحكيم (binding, final; order back to exchange path).

### A6 · الكتالوج والمحتوى (6 screens; content) — A6-01…A6-03, GS1-07, GS12-02

**A-6.0** `4307:18295` · loading `4307:20427`. Subtitle «الفئات والبانرات والعروض · المنتجات ينشرها المحل مباشرة، وتيسير تراجع البلاغات»; buttons بانر جديد, فئة جديدة. KPI tabs: فئات 14 (منها 2 كاش فقط) · بانرات نشطة 5 (في الرئيسية) · بلاغات منتجات 3 · عروض 2 (تنتهي هذا الأسبوع). Search; chips المدينة/النوع/الفترة; «24 عنصر». Columns: العنصر (title · placement/merchant · note), أضافه (content user / بلاغ زبون · time / merchant user), المشاهدات, النوع (بانر · حتى date / منتج · بلاغ سعر / فئة · كاش فقط / عرض · ينتهي date), الحالة (نشط / بلاغ / كاش فقط / مسودة / مخفي).
**A-6.1**: `4307:18981` بانر جديد drawer (BN-0019, «مسودة»): table البيان/القيمة/ملاحظة/الحالة — العنوان («دفّي بيتك بالتقسيط», 28 حرف), الصورة (1200 × 400), الرابط (فئة المكيفات · 12 محل), المدة (1 – 31 ديسمبر · 31 يوم); الموضع (الرئيسية · الأول), يظهر لـ (كل الزبائن; stories: by period and cities); note «المحتوى بلغة ليبية بسيطة وبدون «فوائد»»; **نشر البانر** / حفظ كمسودة. `4307:19449` بلاغ عن منتج drawer (badge «بلاغ سعر · منذ ساعتين»; سعر الزبون 252.00 vs 180.00 (أعلى 40%), طلبات قائمة 2 (السعر مثبت); المحل, البلاغات 3 هذا الأسبوع; note «الإخفاء يوقف البيع بس، والطلبات القائمة تكمل»; red **إخفاء المنتج وإبلاغ المحل** / تجاهل البلاغ) → `4307:19912` تأكيد إخفاء (merchant can edit price and request re-publish).
**A-6.2** `4307:20278` جعل فئة كاش فقط dialog: «ما تظهرش في الشراء بالتقسيط. لو مفتاح الكاش مقفول، الفئة تختفي من التطبيق كاملة.» rows الفئة, منتجات (46 من 9 محلات), مفتاح الكاش (مقفول حالياً); تأكيد.

### A7 · المالية والمحاسبة (8 screens; finance) — A7-01…A7-05, GS8-03…GS8-05

**A-7.0** `4309:18183` · loading `4309:18965`. Subtitle «حصة تيسير شوب من كل محل · نوفمبر 2026 · تُحصل من المحل خارج المصرف»; buttons **تسجيل دفعة**, تصدير الدفتر. KPI tabs: حصة نوفمبر 74,010.00 (من 128 محل) · مدفوع 61,430.00 (104 محل) · متبقي 12,580.00 (24 محل) · متأخرة 5 (أكثر من 7 أيام). Columns: المحل (name · INV-2026-11-0318), المسؤول, حصة الشهر, المدفوع والمتبقي (مدفوع x · متبقي y / متأخرة 9 أيام / تستحق 30 نوفمبر), الحالة (مدفوعة / جزئية / متأخرة / مستحقة).
**A-7.1** `4309:19330` invoice drawer (badge «جزئية · تستحق 30 نوفمبر»): lines البند/الأساس/نسبة الحصة/الحصة — أقساط محصّلة 33,000.00 · p/(1+p) · 16.67%; بيع كاش 8,250.00 · (p/2)/(1+p/2) · 9.09%; الإجمالي; info المدفوع (3,000.00 · تحويل 18 نوفمبر), المتبقي 3,250.00, الاستحقاق 30 نوفمبر, التذكير (أرسل 25 نوفمبر); note «الحصة تُحصل من المحل خارج المصرف»; **تسجيل دفعة** / إرسال تذكير. `4309:19955` record-payment dialog «تسجيل 3,250.00 د.ل من <merchant>؟» rows الطريقة (تحويل مصرفي), المرجع (JMH-TR-55812, required), التاريخ; «نسجّل الدفعة على الفاتورة ونقفلها مدفوعة، ونرسل إيصال للمحل. التسجيل باسمك في الدفتر» → `4309:20329` تم تسجيل الدفعة. `4309:20635` تم إرسال التذكير (formal reminder to owner; after 30 days suspension proposed with second approval). Merchant may enable auto-debit (GS8-05).
**A-7.2** `4309:20784` دفعة بدون فاتورة drawer (JMH-TR-55790): suggested match table الفاتورة/المستحق/المدفوع/المطابقة (أكتوبر 2,000 · مقترحة; نوفمبر 1,860); info المبلغ, وصل, المرجع; note «الربط يُسجّل في الدفتر باسمك»; **ربط بفاتورة أكتوبر** / ربط يدوي.
**A-7.3** `4309:21238` export dialog «تصدير دفتر نوفمبر»: كل الفواتير والدفعات · Excel (128 فاتورة) / ملخص للإدارة · PDF / لنظام المحاسبة · CSV.

### A8 · المخاطر والامتثال (6 screens; risk) — A8-01…A8-03, GS7-04, GS11-04, GS11-05

**A-8.0** `4309:21562` · loading `4309:22271`. Subtitle «نقل المرتب والاحتيال وطلبات إظهار البيانات في كل المنصة Flags»; buttons قواعد التنبيه, تصدير. KPI tabs: Flag نشط 23 (3 فشل) · نقل مرتب 6 (هذا الشهر) · إظهار بيانات 4 (اليوم · كلها بسبب) · اشتباه احتيال 1 (قيد التحقيق). Search by party/alert no; chips المصدر/النوع/الفترة; «34 تنبيه». Columns: التنبيه (RSK-P-0044 · 3 طلبات خلال ساعة / RSK-P-0041 · 3 فشل / RSK-P-0039 · نقل مرتب / AUD-77412 · إظهار بيانات), الطرف (customer or bank employee), المبلغ, المصدر (النظام · 3 محلات مختلفة / النظام · bank / bank · date / بوابة المصرف · بسبب مسجّل), الحالة (اشتباه احتيال / Flag / قيد المتابعة / مراجَع). Sorted by severity.
**A-8.1 اشتباه احتيال** `4309:22595` drawer: badge «اشتباه احتيال · منذ 40 دقيقة»; «3 طلبات بأقساط تقارب المتاح كاملاً من 3 محلات خلال ساعة، وكلها توصيل لعنوان جديد. الطلبات لسه ما تسلّمتش.»; orders table (الطلب/المحل/القيمة/الحالة عند المحل|قيد التجهيز); info المتاح (950.00 · bank), العنوان (جديد · مختلف عن المسجّل), الحساب (مفعّل منذ 6 أيام); note «التجميد يوقف الطلبات الثلاثة قبل التسليم»; red **تجميد مؤقت وإيقاف الطلبات** / إغلاق التنبيه → `4309:23040` dialog «تجميد حساب <name>؟» (stop the 3 orders before delivery, freeze purchasing **24h**; merchants & bank notified; final decision by second approval; rows الطلبات 3 · 11,400.00, المدة 24 ساعة للمراجعة; red تجميد الآن — immediate) → `4309:23412` تم التجميد (account frozen, merchants stopped orders, review open).
**A-8.2** `4309:23709` إغلاق التنبيه dialog «لماذا تغلق التنبيه؟»: تحقّقنا: الزبون صادق (اتصال وتأكيد هوية) / المصرف أكّد الطلبات / تنبيه خاطئ من النظام / سبب آخر; reason logged.

### A9 · التقارير والبحث التشغيلي (7 screens; GM) — A9-01…A9-04, GS12-05

**A-9.0** `4309:23941` · اختيار الفترة `4309:24956` · loading `4309:24654` · تعذّر التحميل `4309:25652`. Subtitle «نوفمبر 2026 · كل المدن · GMV والدخل والفشل، وتوصيات وماذا لو»; buttons ماذا لو؟, تصدير, التوصيات. KPIs: نوفمبر GMV 2,960,400.00 (+8% vs Oct) · دخل تيسير 74,010.00 (2.5% من GMV) · نسبة فشل الخصم 0.8% (أكتوبر 1.1%) · زبائن نشطون 6,940 (من 18,420 مسجّل). Table by city: المدينة (· n محل), GMV, الحصة (% of GMV), نجاح الخصم (badge).
**A-9.1 ماذا لو**: `4309:26330` scenario dialog: تنزيل p لكل المحلات إلى 18% (أثره على الأسعار والدخل) / فتح الكاش في كل التطبيق / تفعيل مدة 12 شهر لكل الجوالات / رفع عدد الفشل قبل الإيقاف إلى 4; «احسب» → `4309:26500` النتيجة التقديرية (e.g. «p 18% بدل 20%: سعر الزبون ينزل 1.7%، والطلبات تزيد تقريباً 6%، دخل تيسير ينزل من 74,010 إلى قرابة 70,600»; rows الطلبات +6%, دخل تيسير −4.6%, مبني على أغسطس – أكتوبر (last 3 months); **اقتراح التغيير** → creates a second-approval proposal / إغلاق).
**A-9.2 توصية** `4309:26656`: e.g. «مصرف الوحدة يحتاج متابعة» (زمن رد التفعيل 3 أيام، 41 طلب معلّق; المقترح: تحويله مؤقتاً للوضع اليدوي وفتح تذكرة); rows الأثر (41 زبون ينتظر), الثقة (عالية), المصدر (زمن الرد آخر 14 يوم); افتح المصرف / تجاهل.

### A10 · التذاكر والمحادثات (7 screens; support) — A10-01…A10-04, GS13-02, GS13-03

`4310:24170` primary · فاضية `4310:25010` · loading `4310:24724` · `4310:26679` تعذّر إرسال الرد (kept as draft, retry) · `4310:25627` تذكرة نيابة عن طرف (drawer: الموضوع, المرجع اختياري, التفاصيل, party/branch select; «نرد خلال يوم عمل»; إرسال التذكرة) · `4310:26171` تم فتح التذكرة (party notified with number) · `4310:27188` تم إغلاق التذكرة (party notified & rates; reopen within 7 days).
Layout: subtitle «تذاكر الزبائن والمحلات والمصارف · 6 مفتوحة», button تذكرة جديدة; list «التذاكر» with tabs الكل 4 / الزبائن 2 / المحلات 1 / المصارف 1, search, items tagged مصرف/محل/زبون; thread header (party · person · branch · team), «المساعدة», linked-reference banner, messages (agent «منير · الدعم»), composer «اكتب ردك لـ…» إرفاق/أرسل; side panel التذكرة (الرقم TK-2026-0431, الموضوع, الحالة, المرجع) + الفريق (فتحها, يراها: الدعم والعمليات) + إغلاق التذكرة / حوّلها لزميل; note «التذكرة يراها الدعم والفريق المختص فقط». Tickets route to the competent team. Out-of-hours: assistant + expected reply time (GS13-03).

### A11 · الإعدادات وسجل التدقيق (15 screens; GM + risk) — A11-01…A11-07, GS12-02, GS12-03, GS12-06

**A-11.0 الفريق والأدوار** `4310:27688`: subtitle «لوحة تيسير · 6 أعضاء · التحقق بخطوتين إلزامي»; buttons دعوة عضو, الأدوار والصلاحيات. KPI tabs: الفريق 6 (5 نشطين) · دعوات معلّقة 1 · تحقق بخطوتين 100% · موقوفون 0. Chips النظام/الدور/الفترة. Columns: الدور (المدير العام · كل الصلاحيات والموافقات الثانية / الدعم · التذاكر وإظهار البيانات بسبب / العمليات · الطلبات والمحلات والمصارف / المحتوى · الكتالوج والبانرات), العضو, آخر دخول, الجهاز, الحالة. Drawers/dialogs: `4310:29023` الأدوار والصلاحيات (copy bug), `4310:28359` دعوة عضو (phone + role; valid 48h), `4310:29687` إيقاف عضو (immediate, open work to colleague, history kept), `4310:30334` لا يمكن إيقاف آخر مدير عام.
**A-11.1 مفتاح الكاش والسياسات** `4310:30977`: subtitle «سياسات المنصة · أي تغيير يحتاج موافقة ثانية»; buttons تعديل مفتاح الكاش, **إيقاف طارئ**. KPIs: مفتاح الكاش **محدد** (12 محل كاش) · حد الأقساط 33% (نسبة ثابتة من المرتب) · عدد الفشل 3 (ثم Flag تلقائي) · اقتراحات معلّقة 1. Change log columns: السياسة (مفتاح الكاش · من محلات محددة إلى كل التطبيق / النسبة الافتراضية p · لكل المحلات / عدد الفشل قبل Flag · لكل المصارف / حد الأقساط · نسبة ثابتة من المرتب), بواسطة (user · role), القيمة, الموافقة (بانتظار <GM> · time / وافق: <GM> · date), الحالة (بانتظار موافقة / مطبّق).

- `4310:31587` تعديل مفتاح الكاش drawer: «النسبة p في الكاش» input; وضع الكاش radio **مقفول / لمحلات محددة / مفتوح لكل التطبيق** (+ merchant multi-select when محددة, implied); scope; إرسال الاقتراح (descriptions/defaults on this drawer are copy-pasted from bank limit policy — bug) → `4310:32256` تأكيد اقتراح الكاش (to GM; current mode stays) → maker `4310:33661` اقتراحك بانتظار الموافقة.
- `4310:32901` موافقة ثانية على الكاش (GM drawer POL-0007): table البيان/الحالي/المقترح/الأثر: وضع الكاش (محلات محددة → مفتوح لكل التطبيق), النسبة p في الكاش (10% → 10% بدون تغيير), محلات الكاش (12 → 128 زيادة), حصة تيسير على الكاش (2.5% → 2.5%); info اقترحته, السبب (41 طلب كاش رُفض الشهر هذا), محلات تتأثر; **موافقة وتطبيق** / رفض الاقتراح. Effect visible to customers immediately (GS12-02).
- `4310:34418` إيقاف طارئ للكاش: «الكاش مقفول طارئاً منذ 06:40 — كل بيع كاش جديد متوقف، والطلبات القائمة تكمل. فتحه من جديد يحتاج موافقة ثانية.» Immediate, no approval, logged (button label «اختبار الربط» is a copy bug).
  **A-11.2 سجل التدقيق** `4310:35047` · لا نتائج `4310:37082` · تفاصيل `4310:35664` · تصدير `4310:36415`: subtitle «كل العمليات في لوحة تيسير · لا يُعدل ولا يُحذف»; KPIs عمليات اليوم 342 · إظهار بيانات 4 · موافقات ثانية 3 · دخول من جهاز جديد 1; filter **النظام** (admin / bank / merchant — cross-system view implied), النوع, الفترة; columns العملية, المستخدم, الوقت, التفاصيل, النوع (حساس / موافقة / قرار / أمان); detail AUD-77412 (before/during reveal masks, user, reason, start/end, device+IP; تصدير العملية); export for period is itself logged. (Sample rows copied from bank, e.g. «تفعيل زبون» — not a Tayseer action.)

---

## 4. Domain entities & enums (admin side)

| Entity                          | Key fields                                                                                                                                                                             | Statuses (AR → key)                                                                                                                                                          |
| ------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| TeamMember (AdminUser)          | name, phone, role, scope (system/city), 2FA, devices, last login                                                                                                                       | نشط / دعوة معلّقة / موقوف                                                                                                                                                     |
| Role                            | general_manager, operations, finance, risk_compliance, support, content                                                                                                                | —                                                                                                                                                                            |
| Customer (platform)             | CU id, registered_at, bank, branch, activation status, available monthly, plans, flag reason, frozen_until                                                                             | مسجّل `registered` / قيد التفعيل `pending_bank` / مفعّل `active` / Flag `flagged` / موقوف `suspended` (salary moved / bank) / مجمّد `frozen` (fraud 24h)                        |
| Flag                            | customer, reason (3 failures / salary transfer), failures list, raised_at (auto), lift request                                                                                         | active / lift_requested / lifted / rejected                                                                                                                                  |
| FlagLiftRequest                 | requester (ops), reason + receipt ref, bank confirmation, approver (risk)                                                                                                              | بانتظار الموافقة الثانية / موافَق / مرفوض                                                                                                                                     |
| Merchant                        | MR id, name, activity, city, branches, owner, contact role, CR no, owner passport (+expiry), payout account, rate p, sales, acceptance rate, auto-accept, auto-debit                   | طلب انضمام `applied` / نواقص `missing_docs` / بانتظار التوقيع `awaiting_signature` / نشط `active` / حصة متأخرة `share_overdue` (flag) / موقوف `suspended` / مرفوض `rejected` |
| MerchantApplication             | documents (CR, passport, account, lease, storefront photo, tax cert, other) with auto-check result مطابق/ناقص, proposed p, submitted via portal/app, SLA 3 days                        | جديد / قيد المراجعة / نواقص / مقبول / مرفوض (reason enum: CR mismatch / activity not allowed / account in another name / other)                                              |
| Agreement                       | merchant, p, branches, account, OTP signature by owner                                                                                                                                 | sent / signed                                                                                                                                                                |
| MerchantRateChange (proposal)   | merchant, current p, proposed p, customer price impact, applies to new orders                                                                                                          | via Proposal                                                                                                                                                                 |
| AccountChangeRequest (ACC-nnnn) | as bank spec + Tayseer ownership check (by, time)                                                                                                                                      | بانتظار تحققك / عند المصرف / مؤكد / مرفوض                                                                                                                                    |
| Bank                            | name, customers, branches, contact, integration mode آلي(API)/يدوي(Excel), last sync/response, activation response time, pending requests, deduction success, open tickets             | يعمل / الربط متوقف; mode change via Proposal                                                                                                                                 |
| Order (TS-xxxxx)                | customer, merchant(s), value, type تقسيط (6/12 months) / كاش, delivery method (pickup/driver) + code, status timeline, p at order time                                                 | جديد / عند المحل / قيد التجهيز / تم التسليم / مرفوض (by merchant / auto: فوق المتاح) / ملغى / تحكيم / استبدال                                                                |
| InstallmentPlan                 | order, n installments, amount, schedule, Tayseer share per collected installment                                                                                                       | نشطة / منتهية                                                                                                                                                                |
| Installment                     | as bank spec                                                                                                                                                                           | جديد / قيد التنفيذ / خُصم / فشل / نُقل                                                                                                                                         |
| ExchangeRequest / Arbitration   | order, defect claim, merchant reason, window 7 days (day n of 7), evidence both sides, decision, deadline 3 days to replace, arbitration SLA 2 days                                    | معترض عليه / تم التحكيم (accepted / merchant upheld)                                                                                                                         |
| Category                        | name, cash_only flag, products count, merchants count                                                                                                                                  | نشط / كاش فقط                                                                                                                                                                |
| Banner (BN-nnnn)                | title (≤ chars), image 1200×400, link target (category/merchant), period, placement (الرئيسية · position), audience (all / cities), views                                              | مسودة / نشط / منتهي                                                                                                                                                          |
| Offer                           | merchant, description, end date                                                                                                                                                        | نشط / منتهي                                                                                                                                                                  |
| ProductReport                   | product, merchant, reporter (customer), type (سعر…), current vs previous price, open orders, count this week                                                                           | بلاغ / مخفي / متجاهل                                                                                                                                                          |
| ShareInvoice (INV-YYYY-MM-xxxx) | merchant, month, lines (collected installments × p/(1+p); cash × (p/2)/(1+p/2)), total, paid, remaining, due (end of month / 30th), reminder dates                                     | مستحقة / جزئية / مدفوعة / متأخرة (→ suspension proposal after 30 days)                                                                                                       |
| Payment (merchant → Tayseer)    | amount, method (تحويل مصرفي…), reference (JMH-TR-…), date, linked invoice(s), recorded_by                                                                                              | unmatched (بدون فاتورة) / linked                                                                                                                                             |
| LedgerExport                    | month, format Excel/PDF/CSV                                                                                                                                                            | —                                                                                                                                                                            |
| RiskAlert (RSK-P-nnnn)          | party, type (Flag 3 failures / salary transfer / fraud / data reveal), amount, source (system/bank/bank portal), severity                                                              | جديد / قيد المتابعة / اشتباه احتيال / Flag / مراجَع / مغلق (close reason enum)                                                                                                |
| FraudCase                       | customer, signals (n orders within 1h near full available, different merchants, new address, account age), affected orders, freeze 24h, final decision (4-eyes)                        | مجمّد مؤقتاً / مؤكد / مرفوع                                                                                                                                                    |
| DataRevealLog                   | actor (any system), customer, reason, 5-min window, device/IP                                                                                                                          | reviewed by risk                                                                                                                                                             |
| CashSwitchPolicy                | mode مقفول/لمحلات محددة/لكل التطبيق, merchant list, cash p (10%?), Tayseer cash share, emergency_stopped_at                                                                             | via Proposal; emergency stop immediate                                                                                                                                       |
| PlatformPolicy                  | installment limit 33%, failures before Flag 3, default p 20%                                                                                                                           | via Proposal                                                                                                                                                                 |
| Proposal / Approval (POL-nnnn)  | subject type (cash switch / merchant p / merchant suspension / bank manual mode / platform policy / Flag lift), current, proposed, impact, reason, proposer, approver, created/decided | بانتظار موافقة / مطبّق / مرفوض                                                                                                                                                |
| WhatIfScenario                  | scenario type, inputs, baseline months (last 3), outputs (orders %, revenue %, price %)                                                                                                | → proposal                                                                                                                                                                   |
| Recommendation                  | subject, rationale, impact, confidence, source window                                                                                                                                  | applied / ignored                                                                                                                                                            |
| Ticket (TK-YYYY-nnnn)           | party type (زبون/محل/مصرف), party, subject, reference, assignee team, messages, attachments, visibility, rating, reopen ≤ 7 days                                                       | مفتوحة / مغلقة                                                                                                                                                               |
| Task / Notification             | as bank spec (sources: onboarding, overdue shares, risk alerts, tickets, approvals)                                                                                                    | —                                                                                                                                                                            |
| AuditLog (AUD-nnnnn)            | system, actor, role, action, ref, details, device, IP, type حساس/موافقة/قرار/أمان; immutable                                                                                           | —                                                                                                                                                                            |
| City                            | طرابلس، بنغازي، مصراتة، الزاوية (filter/dashboards)                                                                                                                                    | —                                                                                                                                                                            |

---

## 5. Cross-system dependencies

- **Bank portal**: activation decisions & SLA (admin watches response time; 48h → manual-mode recommendation); bank reports salary transfer (A-2.3); Flags/fraud freezes notify bank; Flag lift needs bank payment confirmation; account change: Tayseer ownership check precedes bank beneficiary confirmation; bank data reveals appear in A-8.0; bank tickets (B10 ↔ A10); bank integration status & manual mode; month-close statement from bank; deduction results feed share invoices.
- **Merchant app/web**: onboarding application (auto-read CR & passport), missing docs, agreement OTP signature, product publishing (reported → hidden), p changes, suspension, share invoices/reminders/receipts, auto-debit, exchange decisions, tickets, account change (owner OTP).
- **Customer app**: Flag (buying stopped), fraud freeze, salary transfer contact, cash availability (switch & cash-only categories) visible immediately, banners/offers, auto-rejected orders with alternatives, exchange objections with evidence, tickets & rating.
- **Platform services**: SMS/OTP, notifications, risk rules engine (3 failures, fraud patterns), reporting (same numbers across systems), audit log shared/filterable by system.

## 6. Design inconsistencies / open questions

1. Cash share: invoice uses (p/2)/(1+p/2) = 9.09% at p 20%; cash policy shows «النسبة p في الكاش 10%» and «حصة تيسير على الكاش 2.5%».
2. A-11.1 cash edit drawer & A-11.0 roles drawer contain bank limit-policy/bank-role copy; emergency dialog button «اختبار الربط».
3. Onboarding SLA: 3 days (read-first) vs «يوما عمل» (dashboard).
4. Invite validity: 48h (A-11.0, A0-05) vs 7 days/one-time (A-0.3 label).
5. Arbitration actor: support (A5-04 story) vs operations user in screens.
6. Audit sample rows include bank-only actions (تفعيل زبون).
7. Dashboard finance table uses TR-xxxx ids labelled «الفاتورة» (should be INV-…).
8. Proposal id POL-0007 reused for both bank limit policy and admin cash switch (separate sequences or shared?).

---

## Appendix A · Admin Web stories (page 4314:803) — code [type] story || acceptance || screens

## A0 · الدخول والأمان — دخول فريق تيسير إلى اللوحة بكلمة مرور ورمز تأكيد للجهاز الجديد، واستعادة كلمة المرور، وقبول دعوة عضو جديد. (5 قصة · كلها مغطّاة)

A0-01 [أساسية] بصفتي عضواً في فريق تيسير، أريد الدخول إلى اللوحة برقم هاتفي وكلمة المرور. || AC: الجهاز الجديد يحتاج رمز تأكيد، والجلسة تنتهي بعد 15 دقيقة دون نشاط. || SCR: A-0.1 تسجيل الدخول ← A-0.1 جهاز جديد · رمز التأكيد
A0-02 [خطأ] بصفتي عضواً، إذا أخطأت في كلمة المرور أريد أن أعرف السبب والمحاولات المتبقية. || AC: بعد 5 محاولات يُقفل الحساب ويُبلَّغ المدير العام. || SCR: A-0.1 تسجيل الدخول · خطأ ← A-0.1 الحساب مقفول
A0-03 [فرعية] بصفتي عضواً، أريد استعادة كلمة المرور برمز يصل لهاتفي. || AC: الرمز صالح 5 دقائق، وكلمة المرور الجديدة لها قواعد واضحة. || SCR: A-0.2 نسيت كلمة المرور · رقم الهاتف ← A-0.2 نسيت كلمة المرور · الرمز ← A-0.2 كلمة مرور جديدة ← A-0.2 تم تغيير كلمة المرور
A0-04 [حالة خاصة] بصفتي عضواً، إذا انتهت جلستي أريد الرجوع لنفس الصفحة بعد الدخول. || AC: رسالة انتهاء الجلسة ثم الدخول من جديد. || SCR: A-0.1 انتهت الجلسة
A0-05 [فرعية] بصفتي عضواً جديداً، أريد قبول دعوة المدير العام والبدء بجولة تعريفية. || AC: الدعوة صالحة 48 ساعة، والمنتهية تطلب دعوة جديدة. || SCR: A-0.3 قبول دعوة عضو ← A-0.3 الدعوة منتهية

## A1 · الرئيسية والمهام — لوحة لكل دور (العمليات، المدير العام، المالية) مع المهام والإشعارات والجولة التعريفية، وحالات التحميل والانقطاع. (6 قصة · كلها مغطّاة)

A1-01 [أساسية] بصفتي في العمليات، أريد لوحة تبيّن ما يحتاج تدخلي اليوم. || AC: الأرقام قابلة للنقر، والمدينة قابلة للتغيير. || SCR: A-1.0 لوحة القيادة · العمليات ← A-1.0 لوحة القيادة · اختيار المدينة
A1-02 [أساسية] بصفتي المدير العام، أريد صورة المنصة كاملة وطلبات الموافقة الثانية. || AC: GMV والدخل والفشل، والموافقات المعلّقة أولاً. || SCR: A-1.0 لوحة القيادة · المدير العام
A1-03 [أساسية] بصفتي في المالية، أريد حصص المحلات المستحقة والمتأخرة. || AC: المستحق والمدفوع والمتأخر لهذا الشهر. || SCR: A-1.0 لوحة القيادة · المالية
A1-04 [أساسية] بصفتي عضواً، أريد قائمة مهامي والإشعارات. || AC: المهام مرتبة بالمهلة، والفاضية تشرح ما يأتي. || SCR: A-1.1 المهام ← A-1.1 المهام · فاضية ← A-1.3 الإشعارات ← A-1.3 الإشعارات · فاضية
A1-05 [فرعية] بصفتي عضواً جديداً، أريد جولة قصيرة وشرح للصفحة. || AC: جولة من خطوتين قابلة للتخطي. || SCR: A-1.0 لوحة القيادة · جولة 1 من 2 ← A-1.0 لوحة القيادة · جولة 2 من 2 ← A-1.0 لوحة القيادة · شرح الصفحة
A1-06 [حالة خاصة] بصفتي عضواً، أريد أن أعرف متى البيانات تتحمّل أو الاتصال مقطوع أو ربط مصرف متوقف. || AC: هيكل الصفحة يبقى، ولا صفحات فاضية. || SCR: A-1.0 لوحة القيادة · جاري التحميل ← A-1.0 لوحة القيادة · بدون اتصال ← A-1.0 لوحة القيادة · ربط مصرف متوقف

## A2 · الزبائن — مراقبة الزبائن بكل المصارف: Flag بعد 3 فشل، إظهار البيانات بسبب، رفع الإيقاف بموافقة ثانية، ونقل المرتب. (6 قصة · كلها مغطّاة)

A2-01 [أساسية] بصفتي في العمليات، أريد قائمة الزبائن بحالتهم دون إظهار بياناتهم. || AC: البيانات مخفية، والبحث برقم مخفي أو اسم. || SCR: A-2.0 الزبائن
A2-02 [حالة خاصة] بصفتي في العمليات، أريد حالات واضحة للتحميل وعدم وجود نتائج والانقطاع. || AC: الهيكل يبقى مع إعادة المحاولة. || SCR: A-2.0 الزبائن · جاري التحميل ← A-2.0 الزبائن · لا نتائج ← A-2.0 الزبائن · بدون اتصال
A2-03 [أساسية] بصفتي في العمليات، أريد فهم سبب Flag الزبون. || AC: سجل الفشل الثلاث، والمصرف، والطلبات القائمة. || SCR: A-2.1 ملف زبون · Flag
A2-04 [فرعية] بصفتي في العمليات، أريد إظهار بيانات الزبون عند الحاجة. || AC: بسبب واضح، لمدة 5 دقائق، ويُسجّل. || SCR: A-2.1 إظهار البيانات · السبب
A2-05 [أساسية] بصفتي في العمليات، أريد طلب رفع الإيقاف عن زبون سدّد. || AC: الطلب يحتاج موافقة المخاطر، وما يوافقش صاحب الطلب. || SCR: A-2.2 طلب رفع الإيقاف ← A-2.2 بانتظار الموافقة الثانية ← A-2.2 موافقة رفع الإيقاف ← A-2.2 تم رفع الإيقاف
A2-06 [حالة خاصة] بصفتي في العمليات، أريد متابعة زبون نقل مرتبه لمصرف آخر. || AC: الأقساط القائمة وحالة المصرف الجديد. || SCR: A-2.3 زبون نقل مرتبه

## A3 · المحلات — انضمام المحلات ومراجعة مستنداتها، والمحل النشط: تغيير النسبة p بموافقة ثانية، الإيقاف، وتحقق ملكية الحساب. (6 قصة · كلها مغطّاة)

A3-01 [أساسية] بصفتي في العمليات، أريد قائمة المحلات وطلبات الانضمام. || AC: الحالة والمدينة والنسبة p لكل محل. || SCR: A-3.0 المحلات ← A-3.0 المحلات · جاري التحميل
A3-02 [أساسية] بصفتي في العمليات، أريد مراجعة طلب انضمام وقبوله. || AC: السجل التجاري والهوية والحساب، والقبول بتأكيد. || SCR: A-3.1 مراجعة طلب انضمام ← A-3.1 قبول المحل ← A-3.1 تم قبول المحل
A3-03 [فرعية] بصفتي في العمليات، أريد طلب النواقص أو الرفض بسبب. || AC: المحل يتبلّغ بالسبب ويقدر يعيد التقديم. || SCR: A-3.1 طلب نواقص ← A-3.1 سبب رفض الانضمام
A3-04 [أساسية] بصفتي في العمليات، أريد اقتراح تغيير نسبة محل. || AC: الاقتراح يحتاج موافقة ثانية، والنسبة الحالية تبقى لين الموافقة. || SCR: A-3.2 تفاصيل محل ← A-3.2 تغيير النسبة ← A-3.2 تأكيد اقتراح النسبة
A3-05 [حالة خاصة] بصفتي في العمليات، أريد إيقاف محل بسبب. || AC: الطلبات القائمة تكمل، والجديد يتوقف. || SCR: A-3.2 إيقاف المحل
A3-06 [أساسية] بصفتي في العمليات، أريد التحقق من ملكية حساب المحل الجديد. || AC: تيسير تتحقق من الملكية، ثم المصرف يؤكد المستفيد. || SCR: A-3.3 تحقق ملكية حساب

## A4 · المصارف — متابعة المصارف الشريكة: زمن الرد، الربط، والتحويل للوضع اليدوي كاقتراح. (2 قصة · كلها مغطّاة)

A4-01 [أساسية] بصفتي في العمليات، أريد حالة كل مصرف وزمن رده. || AC: الربط، والطلبات المعلّقة، ونسبة نجاح الخصم. || SCR: A-4.0 المصارف ← A-4.0 المصارف · جاري التحميل ← A-4.1 تفاصيل مصرف
A4-02 [حالة خاصة] بصفتي في العمليات، أريد التصرف لما يتوقف ربط مصرف. || AC: اقتراح تحويل لليدوي، والمصرف يتبلّغ. || SCR: A-4.0 المصارف · ربط متوقف ← A-4.1 تحويل للوضع اليدوي ← A-4.1 تم إرسال الاقتراح

## A5 · الطلبات والخطط — متابعة الطلبات بكل المحلات والمصارف، الطلبات المرفوضة تلقائياً، وتحكيم الاستبدال بين الزبون والمحل. (4 قصة · كلها مغطّاة)

A5-01 [أساسية] بصفتي في العمليات، أريد قائمة الطلبات وحالة كل واحد. || AC: تيسير تراقب فقط، والقرار للمصرف. || SCR: A-5.0 الطلبات والخطط ← A-5.0 الطلبات · جاري التحميل ← A-5.0 الطلبات · لا نتائج
A5-02 [أساسية] بصفتي في العمليات، أريد تفاصيل الطلب وخطته. || AC: المحل والمصرف والخطة والجدول. || SCR: A-5.1 تفاصيل طلب وخطة
A5-03 [حالة خاصة] بصفتي في العمليات، أريد فهم سبب رفض طلب تلقائياً. || AC: السبب من القاعدة، دون إظهار بيانات. || SCR: A-5.1 طلب مرفوض تلقائياً
A5-04 [أساسية] بصفتي في الدعم، أريد التحكيم في خلاف استبدال. || AC: الأدلة من الطرفين، والقرار بتأكيد ويتبلّغ الطرفان. || SCR: A-5.2 تحكيم استبدال ← A-5.2 تأكيد قرار التحكيم ← A-5.2 تم التحكيم

## A6 · الكتالوج والمحتوى — إدارة البانرات والفئات، البلاغات عن المنتجات، وجعل فئة كاش فقط. (3 قصة · كلها مغطّاة)

A6-01 [أساسية] بصفتي في المحتوى، أريد إدارة الكتالوج والبانرات. || AC: البانر بفترة ومدن محددة. || SCR: A-6.0 الكتالوج والمحتوى ← A-6.0 الكتالوج · جاري التحميل ← A-6.1 بانر جديد
A6-02 [أساسية] بصفتي في المحتوى، أريد مراجعة بلاغ عن منتج وإخفاؤه. || AC: الإخفاء بتأكيد ويتبلّغ المحل. || SCR: A-6.1 بلاغ عن منتج ← A-6.1 تأكيد إخفاء المنتج
A6-03 [فرعية] بصفتي في المحتوى، أريد جعل فئة كاش فقط. || AC: يُطبّق حسب مفتاح الكاش. || SCR: A-6.2 جعل فئة كاش فقط

## A7 · المالية والمحاسبة — حصة تيسير من كل محل: على المحصّل فعلاً، تُحصّل خارج المصرف، تسجيل الدفعات والتذكير والتصدير. (5 قصة · كلها مغطّاة)

A7-01 [أساسية] بصفتي في المالية، أريد حصص المحلات لهذا الشهر. || AC: المستحق والمدفوع والمتبقي والمتأخر. || SCR: A-7.0 المالية والمحاسبة ← A-7.0 المالية · جاري التحميل
A7-02 [أساسية] بصفتي في المالية، أريد تفاصيل الفاتورة وتسجيل دفعة. || AC: الحصة على المحصّل فعلاً، والتسجيل بتأكيد ومرجع. || SCR: A-7.1 تفاصيل فاتورة حصة ← A-7.1 تسجيل دفعة ← A-7.1 تم تسجيل الدفعة
A7-03 [فرعية] بصفتي في المالية، أريد تذكير محل متأخر. || AC: بعد 30 يوم يُقترح الإيقاف بموافقة ثانية. || SCR: A-7.1 تم إرسال التذكير
A7-04 [حالة خاصة] بصفتي في المالية، أريد ربط تحويل وصل بدون فاتورة. || AC: نقترح الفاتورة المفتوحة، والربط يُسجّل. || SCR: A-7.2 دفعة بدون فاتورة
A7-05 [فرعية] بصفتي في المالية، أريد تصدير الدفتر. || AC: Excel أو PDF أو CSV. || SCR: A-7.3 تصدير الدفتر

## A8 · المخاطر والامتثال — كل تنبيهات المخاطر: Flags، نقل المرتب، الاحتيال، وطلبات إظهار البيانات من كل الأطراف. (3 قصة · كلها مغطّاة)

A8-01 [أساسية] بصفتي في المخاطر، أريد كل التنبيهات في مكان واحد. || AC: مرتبة بالخطورة، والإظهار كله بسبب. || SCR: A-8.0 المخاطر والامتثال ← A-8.0 المخاطر · جاري التحميل
A8-02 [أساسية] بصفتي في المخاطر، أريد تجميد حساب مشتبه فوراً. || AC: التجميد مؤقت 24 ساعة، والقرار النهائي بموافقة ثانية. || SCR: A-8.1 اشتباه احتيال ← A-8.1 تأكيد التجميد المؤقت ← A-8.1 تم التجميد
A8-03 [فرعية] بصفتي في المخاطر، أريد إغلاق تنبيه بسبب. || AC: السبب يُسجّل في سجل التدقيق. || SCR: A-8.2 إغلاق التنبيه

## A9 · التقارير والبحث التشغيلي — مؤشرات المنصة على المدن، وسيناريوهات ماذا لو، وتوصيات مبنية على البيانات. (4 قصة · كلها مغطّاة)

A9-01 [أساسية] بصفتي المدير العام، أريد مؤشرات المنصة موزعة على المدن. || AC: GMV والدخل والفشل والزبائن النشطين. || SCR: A-9.0 التقارير والبحث التشغيلي ← A-9.0 التقارير · اختيار الفترة
A9-02 [حالة خاصة] بصفتي المدير العام، أريد حالات واضحة للتحميل والخطأ. || AC: الهيكل يبقى مع إعادة المحاولة. || SCR: A-9.0 التقارير · جاري التحميل ← A-9.0 التقارير · تعذّر التحميل
A9-03 [أساسية] بصفتي المدير العام، أريد تجربة سيناريو قبل أي قرار. || AC: النتيجة تقديرية، ومنها اقتراح بموافقة ثانية. || SCR: A-9.1 ماذا لو · اختيار السيناريو ← A-9.1 ماذا لو · النتيجة
A9-04 [فرعية] بصفتي المدير العام، أريد توصيات من البيانات. || AC: أطبّقها أو أتجاهلها. || SCR: A-9.2 توصية

## A10 · التذاكر والمحادثات — تذاكر الزبائن والمحلات والمصارف: الرد، فتح تذكرة نيابة عن طرف، وإغلاقها مع التقييم. (4 قصة · كلها مغطّاة)

A10-01 [أساسية] بصفتي في الدعم، أريد الرد على تذاكر الأطراف. || AC: كل تذكرة بمرجع، ويراها الدعم والفريق المختص. || SCR: A-10.0 الرد على تذكرة مصرف ← A-10.0 التذاكر · جاري التحميل ← A-10.0 التذاكر · فاضية
A10-02 [فرعية] بصفتي في الدعم، أريد فتح تذكرة نيابة عن طرف اتصل. || AC: الطرف يتبلّغ برقمها. || SCR: A-10.0 تذكرة نيابة عن طرف ← A-10.0 تم فتح التذكرة
A10-03 [خطأ] بصفتي في الدعم، إذا ما وصلش ردّي أريد ألا يضيع. || AC: يبقى مسودة مع إعادة المحاولة. || SCR: A-10.0 تعذّر إرسال الرد
A10-04 [أساسية] بصفتي في الدعم، أريد إغلاق التذكرة بعد الحل. || AC: الطرف يتبلّغ ويقيّم، ويقدر يعيد الفتح خلال 7 أيام. || SCR: A-10.0 تم إغلاق التذكرة

## A11 · الإعدادات وسجل التدقيق — فريق تيسير وأدواره، مفتاح الكاش والسياسات بموافقة ثانية، الإيقاف الطارئ، وسجل التدقيق. (7 قصة · كلها مغطّاة)

A11-01 [أساسية] بصفتي المدير العام، أريد إدارة الفريق وأدواره. || AC: الإضافة بدعوة صالحة 48 ساعة. || SCR: A-11.0 الفريق والأدوار ← A-11.0 دعوة عضو للفريق ← A-11.0 الأدوار والصلاحيات
A11-02 [فرعية] بصفتي المدير العام، أريد إيقاف عضو دون ضياع عمله. || AC: العمل ينتقل لزميل، ولا يمكن إيقاف آخر مدير عام. || SCR: A-11.0 إيقاف عضو ← A-11.0 لا يمكن إيقاف آخر مدير عام
A11-03 [أساسية] بصفتي في العمليات، أريد اقتراح تغيير مفتاح الكاش. || AC: مقفول، لكل التطبيق، أو لمحلات محددة. الاقتراح لا يُطبّق قبل الموافقة. || SCR: A-11.1 مفتاح الكاش والسياسات ← A-11.1 تعديل مفتاح الكاش ← A-11.1 تأكيد اقتراح الكاش ← A-11.1 اقتراحك بانتظار الموافقة
A11-04 [أساسية] بصفتي المدير العام، أريد الموافقة على الاقتراح أو رفضه. || AC: الحالي والمقترح والأثر، وصاحب الاقتراح ما يوافقش. || SCR: A-11.1 موافقة ثانية على الكاش
A11-05 [حالة خاصة] بصفتي المدير العام، أريد إيقاف الكاش طارئاً. || AC: فوري بدون موافقة ثانية ويُسجّل، وإعادة الفتح بموافقة. || SCR: A-11.1 إيقاف طارئ للكاش
A11-06 [أساسية] بصفتي في المخاطر، أريد مراجعة سجل كل العمليات الحساسة. || AC: من ومتى ومن أي جهاز ولماذا، والسجل لا يُعدّل. || SCR: A-11.2 سجل التدقيق ← A-11.2 تفاصيل عملية ← A-11.2 تصدير السجل
A11-07 [فارغة] بصفتي في المخاطر، أريد حالة واضحة عند عدم وجود نتائج. || AC: اقتراحات للبحث. || SCR: A-11.2 سجل التدقيق · لا نتائج
