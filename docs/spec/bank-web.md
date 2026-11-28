# Bank Web · بوابة المصرف — Functional Spec Digest (V2)

Source: Figma `t7QfCOvy3sUNLvsDCMkv8Y`, page `4004:1145` (🏦 Bank Web · V2, 155 screen frames, 12 flows B0–B11, 38 sub-flows), stories page `4299:803` (80 stories B0-01…B11-07, "all 155 screens covered", logic review dated 24 Nov 2026), doc frame `B · اقرأ أولاً` (`4294:60438`), whole-story page (GS0–GS14).
Method: XML metadata + per-screen wrapper descriptions + screenshots of every primary screen/drawer/dialog (instances hide text in XML). Sample values below are design sample data (bank = مصرف الجمهورية · فرع طرابلس, month = نوفمبر 2026, currency د.ل with 2 decimals).

Notation: screen ids are Figma frame ids of the 1440-wide screen; state types: **primary** (green badge), **empty/loading** (grey), **waiting** (yellow), **error** (red), **secondary** (blue), plus **drawer** (left side panel over the list, RTL) and **dialog** (centered modal). "Read-first" = the page's `اقرأ أولاً` doc.

---

## 0. Product context (from read-first + GS stories)

- The bank portal is used by bank staff to: activate Tayseer customers (KYC match against bank file), decide limit raises, run monthly salary deduction (API or Excel), transfer collected installments to merchants, confirm merchant beneficiary-account changes, handle salary-transfer/risk alerts, post accounting entries, report, open tickets with Tayseer, manage users and the limit policy.
- Tayseer never activates customers; activation is a bank decision. Bank cannot add merchants (Tayseer activates them). Bank sees its customers' full data (masked by default), never merchants' internal data.
- Bank transfers the full collected installment to the merchant; Tayseer's share (p) is invoiced to the merchant and paid outside the bank (see admin spec).

### Read-first shared rules (verbatim intent)
| Rule | Detail |
|---|---|
| الخصوصية | Bank sees its customers' data in full but **masked by default**. Reveal requires a reason, lasts **5 minutes**, is logged. No access to merchants' internal data. |
| الأدوار | مديرة الفرع: second approvals, limit policy, users. موظف التفعيل: activation, customers, limit raise **up to 50%**. موظف التحصيل: deduction, transfers, accounting. |
| سياسة الحد | Changeable: بدون حد / نسبة ثابتة (**33% default**) / يختارها المصرف. Any change = proposal needing a **second person's approval**. |
| المهل | Activation **24h**, limit raise **48h**, document **5 days**, then escalation to manager. Deduction **day 25** (salary day), second attempt **day 28**; **partial = failed**. |
| الحالات | Every list has: loading, empty, no-results, offline / integration-down. Every money movement goes through a confirmation; every manual decision is written to the audit log. |
| التنقل | Sidebar with 5 groups: الرئيسية، الزبائن، التحصيل، المحلات، الإعدادات. Details in a side drawer, confirmations in a dialog. |
| Layout | 1440 wide, height by content, RTL, sidebar on the right, content inside a framed panel; tokens from "Taysir" variables. Components: Sidebar · Tree, Data Table, Panel Header, Drawer, Dialog, KPI Card, Alert, Bar Chart, Legend Row, Timeline Step, Filter Chip, Pagination, OTP Input. |
| Prototype | Page ▶ V2 · Prototype, start points prefixed «Bank Web ·». |

---

## 1. Roles, permissions, authority, auth

### 1.1 Roles (4)
| Role (AR) | Key | Scope | Can | Cannot |
|---|---|---|---|---|
| مديرة/مدير الفرع | `branch_manager` | whole branch (can switch branch / all branches) | All second approvals (limit raise >50%, adjustment journal entries), approve final ratio (full/partial), reopen rejected activation within 7 days, receive activation/limit escalations, propose limit policy, manage branch users (invite/suspend), reports, audit log | Approve own proposals/entries |
| موظف التفعيل | `activation_officer` | branch | Review/accept/reject activation, request documents, extend doc deadline once, customers list/profile, reveal data (with reason), salary update approval, suspend/reactivate customer, limit raises **≤ 50% of salary** (decide directly), recommend >50% to manager, risk alerts (salary transfer: contact, legal collection, close) | Decide on raise >50%; approve own escalation; decide on a request assigned to a colleague |
| موظف التحصيل | `collection_officer` | branch | Monthly deduction view, upload Excel deduction files, review discrepancies, approve file, failed deductions (mark paid in branch with receipt, move to end of plan), close month, merchants list, execute/stop merchant transfers, confirm/reject merchant beneficiary change, accounting (create adjustment entry, export statement) | Approve own adjustment entry |
| مدير النظام | `system_admin` (bank-wide) | all branches of the bank | **Second approval of limit-policy proposals** (POL-xxxx), integration settings (test link) | — |

Notes:
- Roles drawer (B-11.0 الأدوار والصلاحيات) lists exactly 3 branch roles + a "needs reason & logged" section: «إظهار بيانات الزبون الكاملة · 5 دقائق فقط، لكل الأدوار». مدير النظام appears in B-11.1 (approver of POL-0007) and in stories B11-04.
- Invite drawer offers only موظف التفعيل / موظف التحصيل (manager role not invitable from branch UI).
- Merchant beneficiary confirmation shows on the manager dashboard as "بانتظار موافقتك" but screens put it in collection officer's B-6.2; treat as collection officer action visible to manager (open question).

### 1.2 Authority limits
- Limit raise: officer decides if resulting installment ratio ≤ **50%** of approved salary; above → officer recommends, manager decides (second approval). Requested ratio shown e.g. 58%.
- Manager may approve full, partial (e.g. 50%, 45%) or other ratio "ضمن سياسة الحد".
- Policy type "يختارها المصرف": default 33%, officer may raise up to 40%, higher with manager approval (B-11.1 copy) — **conflicts with the 50% officer authority elsewhere; open question** (POL-0007 proposal table: officer max 33→40, manager max 33→50).
- Re-request after limit-raise rejection only after **30 days**.

### 1.3 Four-eyes / second approval rules
| Action | Maker | Checker | Self-approval |
|---|---|---|---|
| Limit raise > 50% | activation officer (recommendation) | branch manager | blocked: maker sees read-only "بانتظار موافقة المدير" |
| Adjustment journal entry (قيد تسوية) | any staff (e.g. collection officer) | branch manager | blocked: maker sees "قيدك بانتظار الاعتماد", can only **withdraw** |
| Limit policy change | branch manager | مدير النظام | blocked: "اقتراحك بانتظار الموافقة" |
| Merchant account change | Tayseer (ownership) | bank (beneficiary) | two parties ("التأكيد من جهتين") |
| Reopen rejected activation | manager only (within 7 days) | — | n/a (logged) |
Every approval note: «الموافقة الثانية تُسجّل باسمك».

### 1.4 Authentication & session (B0)
- Login: registered phone number + password; "تذكرني" checkbox; link "موظف جديد؟ اطلب دعوة من مدير الفرع". No self-signup: staff join via invite.
- New device/browser → **SMS OTP** (OTP input) + branch manager notified. 2FA shown as **mandatory** for all users (B-11.0 KPI "تحقق بخطوتين 100% · إلزامي للكل").
- Wrong password → message with remaining attempts ("بقيت محاولتان قبل قفل الحساب 15 دقيقة"); **5 failures → locked 15 minutes**, manager notified, clear path to reset password.
- Session idle timeout **15 minutes** → logout; unsaved decision kept as **draft**; after re-login return to the same page.
- Forgot password: phone → **6-digit OTP (valid 5 min)** → new password (same rules) → success: other sessions/devices logged out, notification to branch manager.
- Invite acceptance: link valid **48h** (B-11.0 / stories; one screen says "7 أيام أو لمرة واحدة" — open question), single use; page shows bank, inviter, role, branch, permissions, expiry; phone prefilled/locked; set password; "انضم إلى الفريق" / "رفض الدعوة". Expired invite → ask manager for a new one.
- Login hero copy: «فعّل الزبائن وتابع الخصم من مكان واحد» + bullets: field-by-field match with bank file; automatic monthly deduction or Excel auto-matched; every sensitive decision with second approval and audit log. Locked/expired screens: «بيانات الزبائن محمية: كل إظهار لبيانات حساسة يحتاج سبباً ويُسجَّل».

---

## 2. Navigation (as designed)

Shell: right **icon rail** + **tree panel** + content panel.
- Rail (top→bottom): logo «ت»; الرئيسية (home); الزبائن (people); التحصيل (cash/camera icon); المحلات (store). Bottom: notifications bell (red dot) → B-1.3 drawer; «?» help → page explainer; ⚙ الإعدادات.
- Tree panel header: group title + «بوابة المصرف»; green «+» (create); **bank/branch switcher** card («مصرف الجمهورية · فرع طرابلس», chevron) → B-1.0 اختيار الفرع; search «ابحث أو انتقل إلى صفحة… ⌘K»; section «الصفحات»; section «اختصارات»; footer «+ إنشاء جديد» (shortcut N); user card (name, role) + logout icon.

| Group (rail) | Pages (order, with count badges in design) |
|---|---|
| الرئيسية | لوحة القيادة · مهامي (9) · المحادثات (1) · التقارير |
| الزبائن | طلبات التفعيل (14) · الزبائن · رفع الحد (4) · المخاطر ونقل المرتب (7) |
| التحصيل | الخصم الشهري · ملفات الخصم (1) · الخصومات الفاشلة (12) · التحويلات للمحلات |
| المحلات | المحلات · تغيير الحسابات (1) · المحاسبة |
| الإعدادات (⚙) | المستخدمين والأدوار · الربط وسياسة الحد · سجل التدقيق |

Shortcuts (all roles in design): • طلبات تفعيل فاتت مهلتها (orange) · • رفع حد فوق 50% · يحتاج مدير (red).
Page header pattern: grid icon + title + subtitle line (scope · rule), right-side secondary buttons; then 4 **KPI tabs** (first selected, acts as filter), table card with search, filter chips (الفرع، <type/status> الكل، الفترة نوفمبر, «+» add filter), row count, table with avatar cells, status badge, row «⋯» menu, pagination «عرض 1-4 من N», السابق/التالي.
Common page states: جاري التحميل (skeleton of same layout, no fake numbers), فاضية (explains what appears and when, keeps month numbers), لا نتائج (search found nothing), بدون اتصال (last saved data + banner; decisions/actions paused), الربط متوقف (banner; manual/Excel mode).

---

## 3. Modules and sub-flows

### B0 · الدخول والأمان (11 screens, all roles) — stories B0-01…B0-06, GS0-02
**B-0.1 تسجيل الدخول**: `4271:188770` primary · `4271:188793` خطأ (error) · `4271:189619` جهاز جديد · رمز التأكيد (OTP) · `4271:189327` الحساب مقفول (error, Title/Desc + button to reset) · `4271:189348` انتهت الجلسة (secondary, button to log in again).
**B-0.2 نسيت كلمة المرور**: `4271:189677` رقم الهاتف → `4271:188817` الرمز (6 digits) → `4271:188836` كلمة مرور جديدة (new + confirm, rule hints) → `4271:189368` تم تغيير كلمة المرور (success).
**B-0.3 قبول دعوة موظف**: `4271:188866` primary (see 1.4) · `4271:189388` الدعوة منتهية (error).
Audit: login from new device, lockouts, password change, invite acceptance (audit type «أمان»). Notifications: manager on new-device login, lock, password change.

### B1 · الرئيسية ومهامي (14 screens) — B1-01…B1-08, GS0-01, GS0-03
**B-1.0 لوحة القيادة** (role-specific; header «صباح الخير يا <name> · مصرف · فرع · day date», button «تقرير الشهر»):
- `4272:14556` · **موظف التفعيل** — KPI cards (with sparkline): خصم نوفمبر المتوقع 1,226,250.00 (يُنفّذ يوم 25 · بالدينار, +3.2% عن أكتوبر); فُعلوا هذا الشهر 412 (+5 من أمس); رفع الحد 4 (منها طلب فوق 50%, 3 اليوم); طلبات التفعيل 18 (بانتظار المطابقة والقرار). «يحتاج إجراء · 9 مهام» alert cards: 3 طلبات تفعيل فاتت مهلتها (KYC ids, «مهلة القرار يوماً عمل», «افتح»), فرق في المرتب (سالم الورفلي · المكتوب 2,600 ومرتبه لدينا 2,400), رفع حد يحتاج مدير (58% من المرتب). Bar chart «الزبائن المفعّلون · آخر 12 شهراً» (link التقارير). Legend «نتائج المطابقة · نوفمبر»: مقبول 412 (71%) · مقبول بفرق في المرتب 70 (12%) · مرفوض 52 (9%) · بانتظار مستند 46 (8%). Table «آخر طلبات التفعيل · 18 بانتظارك» (link كل الطلبات): الطلب, جهة العمل + customer, المرتب المكتوب, الحالة (جديد/فرق في المرتب/فاتت المهلة), 👁 open.
- `4275:5172` · **المدير** — KPIs: خصم نوفمبر المتوقع; فُعلوا هذا الشهر; متوسط زمن القرار 5.2 (تفعيل · بالساعات); **بانتظار موافقتك 4** (رفع حد · تغيير حساب · سياسة). يحتاج إجراء: رفع حد فوق 50% (اقترحه محمد الحاسي), تغيير حساب تحويل محل (اعتمدته تيسير · بانتظار تسجيل المستفيد), سياسة الحد (اقتراح رفع الحد الأقصى من 33% إلى 40%). Same chart/legend/table.
- `4275:4740` · **موظف التحصيل** — KPIs: خصم نوفمبر المتوقع; نجح الخصم 3,212 (من 3,341 قسطاً); خصومات فاشلة 12 (المحاولة الثانية يوم 28); ملفات الخصم 2 (الوضع اليدوي · بانتظار الرفع). يحتاج إجراء: ملف خصم لم يُرفع (merchant list, آخر موعد 26 نوفمبر); خصم جزئي يُحسب فشلاً (خُصم 200 من 360); مرتب لم يصل. Chart «نسبة نجاح الخصم · 12 شهراً». Legend «نتائج خصم نوفمبر»: نجح 3,212 (96.1%) · قيد التنفيذ 117 (3.5%) · فشل · محاولة ثانية 12 (0.4%) · منقول لآخر الخطة 0. Table «التحويلات للمحلات (نوفمبر)»: التحويل TR-xxxx, المحل + MR id, المبلغ, الحالة (حُوّل / بانتظار الملف).
- States: `4272:14684` جولة 1 من 2 (explains «يحتاج إجراء» and deadlines) → `4272:14914` جولة 2 من 2 (explains «?» help), skippable; `4272:14832` شرح الصفحة (3 steps + FAQ); `4272:17615` اختيار الفرع (manager switches branch or «كل الفروع»; all numbers follow); `4272:17878` جاري التحميل; `4272:15225` بدون اتصال (last saved data, decisions paused); `4272:15143` الربط متوقف dialog «الربط الآلي متوقف مؤقتاً»: no response since 9:40; progress توقف الربط ✓ → ملف الخصم → يعود الربط; «فريق تقنية المصرف يعالج»; «لا تضيع أي عملية: كل ما يتم يدوياً يُطابق تلقائياً عند عودة الربط»; actions: قرّر طلبات التفعيل يدوياً (18) / نفّذ الخصم بملف Excel / تواصل مع تيسير شوب / سجل الربط (آخر محاولة اتصال 10:05).

**B-1.1 مهامي** `4277:124522` primary · `4277:125179` فاضية. Sorted by deadline. KPI tabs: كل المهام 9 (لك اليوم) · رفع الحد 2 (بانتظار قرارك) · طلبات التفعيل 5 (بانتظار المطابقة) · فاتت مهلتها 3 (ابدأ بها). Search «ابحث برقم الطلب أو اسم الزبون…», chips الفرع/النوع/الفترة, «تصدير». Columns: المهمة (id + type: طلب تفعيل / رفع حد · 58% من المرتب / فرق في المرتب / مستند وصل), الزبون (masked phone `092 ··· 5521`), المبلغ, المهلة (فاتت بـ 3 ساعات red / يتبقى يوم / يتبقى 20 ساعة), الحالة (فاتت المهلة / يحتاج مدير / قيد المطابقة / جديد), ⋯.
**B-1.3 الإشعارات** (drawer from bell) `4272:14983` · `4272:17691` فاضية. Grouped by day (اليوم/أمس); each opens its target. Examples: طلب تفعيل جديد · رفع حد جديد من <merchant> (زيادة 58.00 د.ل شهرياً) · وصل مستند طلبته · تنبيه نقل مرتب · طلب تفعيل فاتت مهلته.

### B2 · تفعيل الزبائن (25 screens; activation officer; reopen = manager) — B2-01…B2-13, GS2-03…GS2-07, GS3-06
**B-2.0 طلبات التفعيل** `4280:5633` primary · `4280:6382` loading · `4280:6705` فاضية · `4280:7355` لا نتائج · `4280:8646` بدون اتصال · `4280:8002` مهلة تقترب (banner: 2 requests < 4h left).
Subtitle «فرع طرابلس · الرد خلال 24 ساعة من وصول الطلب»; buttons **توزيع الطلبات** (assignment), تصدير. KPI tabs: جديدة 14 (بانتظار المراجعة) · قيد المراجعة 6 (عندك الآن) · بانتظار مستند 3 (طلبناه من الزبون) · تم اليوم 21 (تفعيل ورفض). Search by request no / name / account no; chips الفرع, النتيجة, الفترة. Columns: الطلب (KYC-20941 · اليوم 08:12 · تطبيق الزبون), الزبون (name + masked phone), المرتب المكتوب, المهلة (يتبقى ساعتان red), الحالة = auto-match result (مطابق / فرق في المرتب / الاسم لا يطابق / حساب مشترك / ليس زبوناً …). Default sort: closest to deadline first.

**B-2.1 مراجعة الطلب** (drawer) — variants: `4282:7165` مطابق · `4282:7818` فرق في المرتب · `4282:8295` الاسم لا يطابق · `4282:8775` حساب مشترك · `4282:9255` ليس زبوناً في المصرف · `4282:9718` مُسند لزميل · `4285:13649` فاتت المهلة.
Drawer content: request id, badge (result · time left), title «طلب تفعيل <name>», explanation; **match table** (الحقل / من الزبون / ملف المصرف / النتيجة مطابق|مختلف): الاسم, رقم الهوية (masked `2051 ··· 1198`), رقم الحساب, نوع الحساب (فردي/مشترك), جهة العمل, المرتب, الهاتف. Summary: مصدر البيانات (ربط آلي · time), **المرتب المعتمد** (always bank figure), سياسة الحد (33% من المرتب), أقساط قائمة على الحساب, **المتاح الشهري للأقساط** = approved salary × policy % − existing installments (e.g. 2,400×33%=792; 3,100×33%−200=823; 2,900×33%=957; 2,750×33%=907.50). Timeline «مراحل الطلب»: طلب الزبون → المطابقة الآلية → مراجعتك والقرار → تفعيل الحساب في تيسير → إبلاغ الزبون. Footer note + actions:
- مطابق: «قرارك يُسجّل باسمك في سجل التدقيق» · **قبول وتفعيل** · رفض أو طلب مستند.
- فرق في المرتب: «يُبلَّغ الزبون بأن المتاح محسوب على مرتب المصرف» · **قبول على مرتب المصرف** · رفض أو طلب مستند (GS2-04: customer sees difference, accepts or corrects).
- الاسم لا يطابق: «التفعيل مقفول لين يطابق الاسم» · **طلب مستند** · رفض الطلب (accept disabled).
- حساب مشترك: allowed if salary is paid in customer's own name.
- ليس زبوناً: only rejection possible, clear reason to customer.
- مُسند لزميل: read-only; info مسند إلى / منذ; «يوصل طلب النقل لخديجة ولمديرة الفرع» · **اطلب نقله لي**.
- فاتت المهلة (>24h): escalated to manager, appears in sidebar shortcut, decision still allowed.

**B-2.2 قبول وتفعيل**: `4284:9148` تأكيد (dialog «تفعيل حساب <name>؟» — rows المرتب المعتمد · ملف المصرف / سياسة الحد / المتاح الشهري للأقساط; «القرار يُسجّل باسمك»; تأكيد التفعيل / تراجع) → `4284:9566` تم التفعيل (result + jump to next request). Reject: `4284:9836` سبب الرفض (dialog «لماذا ترفض الطلب؟» radio: البيانات لا تطابق ملف المصرف (الاسم أو الهوية أو الحساب) / ليس زبوناً في المصرف / الحساب موقوف أو عليه حجز / المرتب لا يُحال على الحساب / سبب آخر → free text) → `4284:10199` تأكيد الرفض (customer can re-apply after correcting) → `4284:10561` تم الرفض (shows reason sent to customer). Error `4284:10822` تعذّر التفعيل · النظام لا يستجيب: decision saved, auto-retry, SLA paused.
**B-2.3 طلب مستند**: `4284:11182` dialog «أي مستند تطلب من <name>؟»: إثبات هوية (جواز/بطاقة) / كشف مرتب آخر 3 أشهر / إفادة من جهة العمل / إثبات إحالة المرتب / مستند آخر; «إرسال الطلب للزبونة» → `4284:11423` تم طلب المستند (status بانتظار مستند, SLA paused; customer uploads in app within **5 days**) → `4285:12769` وصل المستند (request returns to «مهامي», SLA resumes, decision possible) or `4285:13211` انتهت مهلة المستند (drawer: «إغلاق الطلب» red with reason «لم يكتمل» / «تمديد المهلة يومين» — once; customer may re-apply anytime).
**B-2.4 إعادة فتح طلب مرفوض** (manager): `4284:11572` dialog «إعادة فتح طلب <name>؟» (rejected yesterday for name mismatch, doc arrived later; reopening returns it to review with a **new 24h SLA**; rows الطلب, رفضه <officer> · time) → `4284:11930` تمت إعادة الفتح (back in list under the same officer; customer notified «قيد المراجعة»). Only within **7 days** of rejection; reason logged.
Notifications: customer (activated with available amount; rejected with reason; document requested; difference in salary), manager (escalation). Audit: every accept/reject/doc request/reopen (type «قرار»).

### B3 · الزبائن (14 screens; activation officer) — B3-01…B3-07, GS11-01, GS11-03, GS11-04
**B-3.0 الزبائن** `4287:13700` · loading `4287:14295` · لا نتائج `4287:14510` · بدون اتصال `4287:15052` (suspend & reveal paused).
Subtitle «فرع طرابلس · 3,341 زبون مفعّل في تيسير»; buttons تحديث المرتبات, تصدير. KPI tabs: مفعّلون 3,341 · تغيّر مرتبهم 9 (يحتاج تحديث المتاح) · متأخرون 12 (قسط فشل خصمه) · موقوفون 4 (لا يشترون جديد). Search by name/account/phone. Columns: الملف (CU-20935 · مفعّل اليوم), الزبون, المتاح الشهري, الأقساط (لا أقساط بعد / قسط واحد 375.00 د.ل شهرياً / قسطان 990.00), الحالة (مفعّل / متأخر / موقوف).
**B-3.1 ملف الزبون** drawer `4287:15612`: badge «مفعّل · منذ 12 أكتوبر»; compare table البيان/في تيسير/في المصرف/الحالة (الاسم، رقم الهوية، الحساب، المرتب، الهاتف) — "permanent match"; summary (المرتب المعتمد, سياسة الحد, أقساط قائمة TS-10482 · 375.00, المتاح الشهري 417.00); account timeline (تفعيل · by officer → شراء <product> · 12 قسط · merchant → خصم القسط n من 12 · result → آخر قسط date). Actions: **إظهار البيانات**, **إيقاف الزبون**.
Reveal: `4287:16147` dialog «لماذا تحتاج البيانات كاملة؟»: التحقق من هوية زبون متصل (على الهاتف أو في الفرع) / مراجعة خصم فاشل / طلب رسمي من جهة مختصة / تدقيق داخلي / سبب آخر → «إظهار لمدة 5 دقائق» → `4287:16428` البيانات ظاهرة (countdown, auto-hide after 5 min). Logged (audit type «حساس») and visible to Tayseer risk (A-8.0).
**B-3.2 تحديث المرتب** drawer `4287:16922`: triggered when bank salary file changes (e.g. ملف المرتبات · 25 نوفمبر). Table البيان/السابق/الجديد/التغيير: المرتب 3,000→2,600; المتاح الشهري 990→858; أقساط قائمة 600 (unchanged); المتاح للشراء 390→258. Note «التغيير يطبّق على الشراء الجديد فقط» (existing plans unaffected). Actions: **اعتماد المرتب الجديد** / إبقاء السابق وتوثيق السبب → `4287:17395` تم تحديث المتاح (customer notified in app).
**B-3.3 إيقاف الزبون**: `4287:17582` dialog «لماذا توقف الزبون؟»: حجز على الحساب (قرار رسمي يمنع الخصم) / الحساب أُغلق في المصرف / طلب الزبون / اشتباه احتيال / سبب آخر (some reasons auto-notify Tayseer risk) → `4287:17823` تأكيد (impact: cannot buy new from today; existing installment continues deduction; open merchant orders **cancelled** and all notified; rows السبب, طلبات مفتوحة n · تُلغى; red «إيقاف الزبون») → `4287:18089` تم الإيقاف. Guard `4287:18266` لا يمكن الإيقاف الآن: blocked while a deduction is running. `4287:18530` إعادة التفعيل: after cause removed, same available recomputed from salary.

### B4 · رفع الحد (14 screens; officer ≤50%, manager above) — B4-01…B4-06, GS4-04…GS4-07, GS3-02
**B-4.0 طلبات رفع الحد** `4288:18137` · loading `4288:18730` · فاضية `4288:18945` (keeps month numbers). Subtitle «الرد خلال 48 ساعة · فوق 50% من المرتب يحتاج المدير»; buttons سياسة الحد, تصدير. KPI tabs: جديدة 4 · بانتظار المدير 2 (فوق 50%) · مقبولة هذا الشهر 17 (كلياً أو جزئياً) · مرفوضة 5. Columns: الطلب (LR-2026-0141 · من <merchant> · <product> / من الزبون), الزبون, المتاح المطلوب (1,740.00), النسبة بعد الرفع (58% من المرتب · 33% الحالية), الحالة (يحتاج المدير / جديد / مقبول جزئياً / مرفوض). Requests originate from merchant (after customer consent in app) or from customer.
**B-4.1 مراجعة طلب** drawer: `4288:19488` ضمن الصلاحية (≤50%, officer decides) · `4288:20008` يحتاج المدير. Table البيان/الحالي/بعد الرفع/الحالة: نسبة الاستقطاع 33%→58% (فوق صلاحيتك); المتاح الشهري 990→1,740 (+750); أقساط قائمة 990; القسط الجديد —→750 (<product>). Info: المرتب المعتمد 3,000; **سجل السداد** (فشل خصم مرة · أكتوبر); طلبه (merchant · اليوم); **موافقة الزبون** (وافق · 09:05). Timeline: طلب الرفع (من المحل) → موافقة الزبون → مراجعة الموظف → تطبيق الحد الجديد. Actions above authority: **رفع للمدير بتوصية** / رفض الطلب → `4288:20485` توصية للمدير (recommendation e.g. «قبول جزئي 50%»; appears in manager tasks).
**B-4.2 موافقة المدير**: `4288:20759` manager drawer (badge «بانتظار موافقتك · يتبقى 20 ساعة»; recommendation shown; «الموافقة الثانية تُسجّل باسمك»; **موافقة** / رفض أو تعديل النسبة) · `4288:21256` maker's read-only view «بانتظار موافقة المدير».
**B-4.3 قبول كامل أو جزئي**: `4288:21747` dialog «النسبة المعتمدة لـ<name>»: قبول جزئي · 50% (المتاح 1,500.00) / قبول كامل · 58% / قبول جزئي · 45% / نسبة أخرى → `4288:22146` تأكيد القبول (new available + impact on merchant order) → `4288:22568` تم القبول (sent to customer & merchant). Reject: `4288:22919` «لماذا ترفض الرفع؟»: نسبة الاستقطاع عالية / سجل سداد فيه تأخير / المرتب غير مستقر / رُفض له طلب قبل أقل من 30 يوم / سبب آخر → `4288:23318` تم الرفض (reason to customer + merchant; re-request after 30 days). `4288:23660` فاتت المهلة: >48h escalates to manager; merchant sees «قيد المراجعة».
Math: ratio = total monthly installments ÷ approved salary; available = salary × approved ratio (3,000×50% = 1,500).

### B5 · الخصم الشهري (18 screens; collection officer) — B5-01…B5-09, GS7-01…GS7-06, GS14-01
**B-5.0 الخصم الشهري** `4289:22649` · loading `4289:23470` · الربط متوقف `4289:23827` (work continues with Excel; matching automatic). Subtitle «نوفمبر 2026 · يوم الخصم 27 · ربط آلي وملف Excel عند الحاجة» (**design says 27; rules say 25 — open question**); buttons رفع ملف خصم, إغلاق الشهر. KPI tabs: المطلوب هذا الشهر 3,341 قسط (1,226,250.00) · نجح 3,212 (1,178,400.00) · قيد التنفيذ 117 · فشل 12 (محاولة ثانية 28 نوفمبر). Columns: القسط (INS-10482-02 · القسط 2 من 12 · TS-10482), الزبون, المبلغ, طريقة الخصم (ربط آلي · time / ملف Excel · DED-2026-11-B), الحالة (نجح / فشل / قيد التنفيذ / قيد المطابقة).
**B-5.1 ملفات الخصم** `4289:24529`: subtitle «كل ملف يُطابق تلقائياً مع الأقساط»; buttons رفع ملف خصم, تحميل القالب. KPI tabs: ملفات هذا الشهر 6 · مطابقة كلها 4 · فيها فروق 1 (7 صفوف تحتاج قرارك) · قيد المطابقة 1. Columns: الملف (DED-2026-11-C.xlsx · time), رفعه (user · role), إجمالي الملف, الصفوف (412 صف · 405 مطابق · 7 فروق), الحالة (فيها فروق / قيد المطابقة / مطابق / معتمد). Upload dialog `4289:25206`: step 1 template «قالب خصم تيسير.xlsx» columns **رقم الحساب، رقم القسط، المبلغ المخصوم، التاريخ**; step 2 file (name · rows · size, «إعادة»); «ابدأ المطابقة» → `4289:25516` جاري المطابقة (background; user can keep working). `4289:25764` الملف غير صالح: wrong format/columns → stop before matching, ask for template.
**B-5.2 نتيجة المطابقة** `4289:26010`: header file name · uploader · time · rows; buttons **اعتماد 405 خصم**, تحميل الفروق, رفع ملف ثاني. Stepper: رفع الملف → المطابقة التلقائية → مراجعة الفروق → الاعتماد. Stats: صفوف 412 · مطابقة 405 · فيها فروق 7 · خصم جزئي 3 · حساب غير معروف 2. Discrepancy table «7 صفوف تحتاج قرارك قبل الاعتماد · الخصم الجزئي يُسجّل فاشل»: الصف, القسط والزبون, الفرق, الإجراء, tag — types: **جزئي = فاشل** (خُصم 300 من 375 → يُسجّل فاشل ويُعاد يوم 28), **غير معروف** (account without installment → تأكد من رقم الحساب), **مكرر** (same installment twice → يُحتسب مرة واحدة), **مبلغ أعلى** (400 vs 350 → الزيادة تُرد للزبون). Row drawer `4289:26504` تفاصيل فرق · خصم جزئي: compare الحساب/المبلغ/التاريخ/المرجع; policy: partial = failed, refund 300.00 to customer, second attempt 28 Nov for full 375.00; «قرارك يُسجّل في سجل التدقيق»; **اعتماد كفاشل وإعادة يوم 28** / استبعاد الصف. Approve dialog `4289:26994` «اعتماد DED-2026-11-C؟»: خصومات ناجحة 405 · 149,880.00; تُسجّل فاشلة 3 · تُعاد يوم 28; صفوف مستبعدة 4 (unknown/duplicate) → `4289:27159` تم اعتماد الملف (installments updated, failed customers notified; merchants see results).
**B-5.3 الخصومات الفاشلة** `4289:27346`: subtitle «محاولة ثانية يوم 28. وبعدها ينقل القسط لآخر الخطة»; buttons تعليم كمدفوع, تصدير. KPI tabs: فشل هذا الشهر 12 (4,500.00) · المحاولة الثانية 9 · نُقلت لآخر الخطة 2 · دُفعت في الفرع 1. Columns: القسط, الزبون, المبلغ, السبب (رصيد غير كافٍ · المحاولة 1 من 2 / خصم جزئي 300.00 / فشلت المحاولتان), الحالة (محاولة ثانية 28 / نُقل لآخر الخطة / مدفوع في الفرع). Drawer `4289:28023`: attempts table (الأولى/الثانية · date · amount · result: رصيد غير كافٍ / مجدولة); after 2 failures → moved to end of plan; customer notification time; «لا رسوم ولا ربح إضافي على التأخير»; actions **تعليم كمدفوع في الفرع** / نقل لآخر الخطة الآن. Mark-paid dialog `4289:28695` (bulk): «تعليم 3 أقساط كمدفوعة؟» rows الأقساط 3 · 1,290.00; الإيصالات RC-7781 · RC-7782 · RC-7790 (receipt no. per installment, required); الطريقة نقداً في الفرع; second attempt cancelled; logged under user. Move-to-end `4289:28486`: no fees; customer told new date; plan updated everywhere (GS7-03). 3 failures (months) → Tayseer Flag (GS7-04, admin side).
**B-5.4 إغلاق الشهر**: `4289:28845` غير ممكن بعد (dialog: 117 قيد التنفيذ, 3 فروق بدون قرار, آخر موعد للإغلاق **30 نوفمبر**; عرض المعلّق / العودة) · `4289:29031` تأكيد («نثبّت النتائج ونرسل كشف الشهر لتيسير والمحلات. بعد الإغلاق، أي تصحيح يتم بقيد تسوية»; نجح 3,329 · 1,221,750.00; فشل ونُقل 12 · 4,500.00; نسبة النجاح 99.6%) → `4289:29180` تم إغلاق الشهر (statement to Tayseer & accounting). Close blocked while any file unapproved / deductions running / undecided discrepancies (GS7-06).

### B6 · المحلات والتحويلات (15 screens; collection officer) — B6-01…B6-07, GS8-01, GS8-02, GS9-01, GS9-02, GS1-03, GS1-05
**B-6.0 المحلات** `4290:28034` · loading `4290:28772`. Subtitle «المحلات اللي تبيع لزبائن الفرع بالتقسيط · التحويل كل أحد»; buttons التحويلات, تصدير. KPI tabs: محلات نشطة 128 (في كل ليبيا) · تبيع لزبائن الفرع 46 · تحويل هذا الشهر 4 (1 ديسمبر) · حساب قيد التغيير 1. Columns: المحل (name · city · MR-0318), المسؤول (هدى القماطي · مديرة فرع قرجي / المالك), مبيعات الشهر لزبائن الفرع, حساب التحويل (مصرف ··· 5678 / ··· 0193 · قيد التغيير), الحالة (نشط / حساب قيد التغيير / موقوف). Drawer `4290:29087` (read-only): badge «نشط · منذ مارس 2026»; compare «في تيسير / في المصرف»: السجل التجاري, المستفيد, الحساب; مبيعات الشهر, آخر تحويل, التحويل القادم; note «أي تغيير في الحساب يحتاج تأكيد من تيسير والمصرف»; «عرض التحويلات». Bank cannot add merchants.
**B-6.1 التحويلات للمحلات** `4290:29555`: subtitle «شهرياً بعد اعتماد ملف الخصم · أقساط زبائن كل محل المخصومة فعلاً» (stories/B6 intro say **weekly**, merchant drawer «كل أحد» — **cadence open question**); buttons **تنفيذ الجاهزة** (bulk), تصدير. KPI tabs: هذا الشهر 4 (96,210.00) · جاهزة للتنفيذ 2 · موقوفة 1 (حساب قيد التغيير) · منفّذة هذا الشهر 16 (124,880.00). Columns: التحويل (TR-1187 · date), المحل, المبلغ, الطلبات (3 طلبات مسلّمة · 375.00 لم يُخصم / الحساب قيد التغيير / bank ref JMH-ST-20931), الحالة (جاهز / موقوف / منفّذ / تعذّر). Drawer `4290:30270`: per-order lines (الطلب / القسط / غير مخصوم / الحالة: خُصم / لآخر الخطة); totals الإجمالي, غير مخصوم, «إلى مصرف ··· 5678», **صافي التحويل**; note «التحويل يظهر للمحل في بوابته فور التنفيذ»; **تنفيذ التحويل** / إيقاف التحويل. Confirm `4290:30732`: beneficiary, account, amount, date → `4290:30986` تم التحويل (reference no.). Errors: `4290:31633` تعذّر التحويل (payments system no response: nothing debited, back to جاهز, retry); `4290:31172` تحويل موقوف · الحساب قيد التغيير (stays on old account until new beneficiary confirmed). Transfer amount = sum of installments **actually deducted** (failed ones excluded, moved to end of plan). No Tayseer share deducted.
**B-6.2 تغيير الحسابات** `4290:31820`: subtitle «تأكيد من جهتين: تيسير تتحقق من الملكية، والمصرف يأكد المستفيد»; buttons السياسة, تصدير. KPI tabs: بانتظار تأكيدك 1 (تحققت منها تيسير) · عند تيسير 2 · مؤكدة هذا الشهر 3 · مرفوضة 1. Columns: الطلب (ACC-0042 · منذ يوم), المحل, الحساب الجديد (··· 8820), تحقق تيسير (تحقق من الملكية · time / قيد التحقق · عند فريق تيسير / تحقق · الحساب باسم شخص), الحالة (بانتظار تأكيدك / عند تيسير / مؤكد / مرفوض). Drawer `4290:32455`: compare الحالي/الجديد (المصرف, رقم الحساب [جديد], المستفيد [مطابق], السجل التجاري [مطابق]); info تحقق تيسير من الملكية (تم · time), رمز تأكيد المالك (أُدخل · time), التحويلات لين التأكيد (على الحساب الحالي); timeline طلب المحل (رمز للمالك) → تحقق تيسير → تأكيد المصرف للمستفيد → نقل التحويلات; **تأكيد المستفيد** / رفض أو طلب مستند → `4290:32886` تأكيد (all future transfers to new account; merchant & Tayseer notified) → `4290:33106` تم تأكيد الحساب (paused transfer back to جاهز). Errors: `4290:33255` الحساب لا يطابق السجل (account in a person's name → cannot confirm; reject or request document) → `4290:33695` سبب رفض (to merchant & Tayseer; transfers stay on current account).

### B7 · المخاطر ونقل المرتب (9 screens; activation officer) — B7-01…B7-05, GS11-02
**B-7.0** `4291:32690` · loading `4291:33283` · لا تنبيهات `4291:33498` · بدون اتصال `4291:34040`. Subtitle «تنبيهات تلقائية من الخصم وملف المرتبات · لكل تنبيه إجراء»; buttons قواعد التنبيه, تصدير. KPI tabs: تنبيهات مفتوحة 7 · نقل مرتب 2 (لمصرف آخر) · حجز على الحساب 1 (قرار رسمي) · تأخر متكرر 4 (فشل خصم شهرين). Columns: التنبيه (RSK-0218 · type), الزبون, الأقساط المتبقية (14,375.00), الإشارة (المرتب ما نزلش نوفمبر · آخر مرتب 27 أكتوبر / قرار حجز رسمي · منذ 20 نوفمبر / فشل خصم شهرين / نقص 400.00 · ملف 25 نوفمبر), الحالة (جديد / قيد المتابعة / مغلق).
Alert types: نقل المرتب لمصرف آخر · حجز على الحساب · تأخر متكرر · انخفاض المرتب.
**B-7.1 تفاصيل نقل المرتب** drawer `4291:34598`: salary history table (الشهر/المتوقع/الوارد/الحالة نزل|ما نزلش); remaining 23 × 625.00 = 14,375.00; المتاح للشراء: **مجمّد تلقائياً**; آخر تواصل. Actions: **التواصل مع الزبون** → `4291:35104` dialog (channel: التطبيق ورسالة نصية; deadline **7 أيام**; after: يُقترح التحويل للتحصيل; إرسال) → `4291:35358` تم الإرسال (alert → قيد المتابعة); **تحويل للتحصيل القانوني**.
**B-7.2**: `4291:35545` تحويل للتحصيل القانوني (dialog: file goes to bank collection department with installment statement; Tayseer notified; merchant unaffected; rows المتبقي, السبب نقل المرتب بدون تسوية; red «تحويل الملف») · `4291:35799` إغلاق التنبيه (reason required; available restored if cause removed).
Cross: salary transfer alert also visible to Tayseer (A-2.3/A-8.0) and merchant; customer pledged not to move salary (GS3).

### B8 · المحاسبة (7 screens; maker ≠ checker) — B8-01…B8-04, GS8-06
**B-8.0** `4291:36069` · loading `4291:36713`. Subtitle «قيود نوفمبر 2026 · كل قيد تسوية يحتاج اعتماد شخص ثاني»; buttons **قيد تسوية** (create), تصدير الكشف. KPI tabs: المحصّل من الزبائن 1,221,750.00 · المحوّل للمحلات 1,148,300.00 (16 تحويل) · المردود للزبائن 850.00 (خصم جزئي) · قيود بانتظار الاعتماد 2. Columns: القيد (JV-2026-1142 · description), أنشأه (النظام · قيد آلي / user · role), المبلغ, النوع (تحصيل · date / تحويل للمحلات / تسوية · ref), الحالة (مُرحّل / بانتظار الاعتماد).
**B-8.1 اعتماد قيد تسوية** (manager) `4291:37028`: lines الحساب/مدين/دائن (أقساط تحت التحصيل Dr 850 / حسابات الزبائن Cr 850 with per-customer sub-lines); السبب, المرجع (DED-2026-11-C · صفوف 14، 22، 31), أنشأه; **اعتماد القيد** / رفض مع سبب → `4291:37465` تأكيد (before posting). Maker view `4291:37808` «قيدك بانتظار الاعتماد» (can withdraw only).
**B-8.2 تصدير كشف الشهر** `4291:38239`: كل القيود · Excel (48 قيد مع المراجع) / ملخص الشهر · PDF / لنظام المحاسبة · CSV → `4291:38402` الملف جاهز (download; export logged).

### B9 · التقارير (6 screens; branch manager) — B9-01…B9-04, GS12-05
`4292:37284` primary · `4292:38292` اختيار الفترة (month or custom range) · `4292:38005` loading · `4292:40258` بدون اتصال (last report, export paused) · `4292:39594` تعذّر التحميل (retry) · `4292:38974` بيانات غير كافية (explains instead of blank).
Subtitle «نوفمبر 2026 · فرع طرابلس · بيانات المصرف فقط، بدون بيانات المحلات الداخلية»; buttons مقارنة بالأشهر, تصدير, جدولة التقرير. KPIs: المحصّل 1,221,750.00 (+1.2% vs Oct) · زبائن مفعّلون 3,341 (86 جديد) · نسبة نجاح الخصم 99.6% (أكتوبر 98.9%) · المتأخرات 61,300.00 (38 زبون). Table by employer (جهة العمل · customers count, المحصّل, الحصة % of collection, نسبة النجاح badge). Same numbers as other systems (GS12-05).

### B10 · التواصل (7 screens; all roles) — B10-01…B10-04, GS13-02
**B-10.0 المحادثات** `4292:40928` · فاضية `4292:41717` · loading `4292:41423`. Subtitle «تواصل الفرع مع تيسير · 1 بانتظارك»; button **تذكرة جديدة**. 3-pane: list «دعم تيسير» with tabs الكل/التحصيل/المحلات/تيسير, search, items (agent, ticket no · subject, last message, time, unread badge, tag «دعم تيسير»); thread (header agent · team · hours «يرد من 9:00 ص إلى 9:00 م», «المساعدة»; banner «مربوطة بـ: TK-… · subject»; system event; bubbles; composer with إرفاق / أرسل); side panel التذكرة (الرقم, الموضوع, الحالة مفتوحة, المرجع DED-…) + الفريق (فتحها, يراها: الفرع ومديرته) + **إغلاق التذكرة** / حوّلها لزميل; note «تذاكر الفرع يراها فريق الفرع ومديرته فقط».
New ticket drawer `4292:42335`: الموضوع (select), المرجع (اختياري: file/transfer/request), التفاصيل (attachments after send), الفرع (select); info «نرد خلال يوم عمل»; إرسال التذكرة → `4292:42885` تم فتح التذكرة (number + expected reply). `4292:44387` تعذّر إرسال الرسالة (kept, retry). `4292:43882` تم إغلاق التذكرة (stays in log; can reopen within 7 days; rate).

### B11 · الإعدادات (15 screens; manager + system admin) — B11-01…B11-07, GS12-01, GS12-06
**B-11.0 المستخدمين والأدوار** `4293:40233`: subtitle «فرع طرابلس · 6 مستخدمين · التحقق بخطوتين إلزامي»; buttons دعوة مستخدم, الأدوار والصلاحيات. KPI tabs: المستخدمون 6 (5 نشطين) · دعوات معلّقة 1 (تنتهي بعد يومين) · تحقق بخطوتين 100% · موقوفون 0. Columns: الدور (+ scope description), المستخدم (name, masked phone), آخر دخول, الجهاز (جهاز معروف · تحقق بخطوتين / جهاز جديد · تحقق برمز / لم تقبل الدعوة · أُرسلت date), الحالة (نشط / دعوة معلّقة / موقوف). Drawers: `4293:41278` الأدوار والصلاحيات; `4293:40963` دعوة مستخدم (phone, role radio, branch select; «إرسال الدعوة»; valid 48h). `4293:41551` إيقاف مستخدم (immediate; open work reassigned to a colleague; history kept). `4293:41809` لا يمكن إيقاف آخر مدير (branch must keep a manager for second approvals).
**B-11.1 الربط وسياسة الحد** `4293:42061`: subtitle «الربط مع نظام المصرف وسياسة حساب المتاح · أي تغيير يحتاج موافقة ثانية»; buttons تعديل سياسة الحد, اختبار الربط. KPIs: حالة الربط **يعمل** (آخر مزامنة 10:42) · سياسة الحد الحالية 33% (نسبة ثابتة) · اقتراح بانتظار الموافقة 1 · أخطاء الربط اليوم 0 (آخر خطأ 21 نوفمبر). Change log table: التغيير (سياسة الحد / ملف المرتبات · تحديث شهري / وضع الربط · آلي مع Excel احتياطي), بواسطة, القيمة, الموافقة (بانتظار <approver> / آلي · 9 مرتبات تغيّرت / وافقت: <name> · date), الحالة (بانتظار موافقة / مطبّق). Edit drawer `4293:42696` «سياسة الحد»: النسبة الافتراضية (33% من المرتب; applies to new customers and to existing on salary update); نوع الحد: **بدون حد** (المتاح = المرتب ناقص الأقساط القائمة) / **نسبة ثابتة** (same ratio for all) / **يختارها المصرف** (default 33%, officer up to 40%, higher with manager); تُطبق على (كل فروع المصرف / branch); إرسال الاقتراح → `4293:42974` تأكيد (goes to system admin; current stays until approval) → maker `4293:43642` اقتراحك بانتظار الموافقة. Approver `4293:43160` «POL-0007 · اقتراح تغيير سياسة الحد»: الحالي/المقترح/الأثر per field (نوع الحد, النسبة الافتراضية, أعلى نسبة للموظف, أعلى نسبة بموافقة المدير), اقترحته, السبب, زبائن يتأثرون; **موافقة وتطبيق** / رفض الاقتراح. On apply, available recalculated for customers (GS12-01). `4293:44075` الربط متوقف (continue with Excel; Tayseer notified automatically).
**B-11.2 سجل التدقيق** `4293:44729` · لا نتائج `4293:45983`. Subtitle «كل عملية في البوابة باسم صاحبها · لا يُعدل ولا يُحذف»; buttons تصدير السجل, الفلاتر المحفوظة. KPIs: عمليات اليوم 342 · إظهار بيانات 4 (كلها بسبب مسجّل) · موافقات ثانية 3 · دخول من جهاز جديد 1. Columns: العملية (+ref), المستخدم, الوقت, التفاصيل (reason/device/IP, amount, policy), النوع (**حساس / موافقة / قرار / أمان**). Detail drawer `4293:45364` AUD-77412 (before/during-reveal table, user, reason, time start/end, device+IP; «السجل لا يُعدّل ولا يُحذف»; تصدير العملية). Export `4293:45782` for period; export itself logged.

---

## 4. Domain entities & enums implied (bank side)

| Entity | Key fields | Status enum (AR → key) |
|---|---|---|
| Bank | name, logo initial, integration mode (آلي API / يدوي Excel), link status, last sync, deduction day | link: يعمل `up` / متوقف `down` |
| Branch | bank, name/city | — |
| BankUser | name, phone, role, branch(es), 2FA, devices, last login, invited_by | نشط `active` / دعوة معلّقة `invited` / موقوف `suspended` |
| Invitation | phone, role, branch, expires_at (48h), single-use | pending / accepted / expired / declined |
| Device / Session | user, browser/OS, IP, trusted flag, last activity (15-min idle) | known / new |
| Customer (bank view) | CU id, name, national id (masked), account no (masked), account type فردي/مشترك, employer, phone (masked), approved salary, policy %, existing installments, monthly capacity, available to buy, activated_at/by | مفعّل `active` / متأخر `overdue` / موقوف `suspended` (+ مجمّد freeze of available) |
| ActivationRequest (KYC-xxxxx) | customer, submitted (time, channel تطبيق الزبون), declared fields, bank-file fields, match result per field, approved salary, SLA due (24h), assignee, escalated | جديد `new` / قيد المراجعة `in_review` / بانتظار مستند `awaiting_document` / فاتت المهلة `overdue` / مفعّل `activated` / مرفوض `rejected` / مغلق لم يكتمل `closed_incomplete` / أُعيد فتحه `reopened`; match: مطابق / فرق في المرتب / الاسم لا يطابق / حساب مشترك / ليس زبوناً |
| ActivationRejectionReason | البيانات لا تطابق / ليس زبوناً / الحساب موقوف أو عليه حجز / المرتب لا يُحال / سبب آخر(text) | — |
| DocumentRequest | request, doc type (إثبات هوية، كشف مرتب 3 أشهر، إفادة جهة العمل، إثبات إحالة المرتب، آخر), due 5 days, extended_once | requested / received / expired / closed |
| SalaryRecord / SalaryChange | customer, month, expected, received, source (ملف المرتبات date / ربط), previous → new | pending_review / applied / kept_previous (with reason) |
| LimitPolicy | type بدون حد/نسبة ثابتة/يختارها المصرف, default ratio 33%, officer max, manager max, scope | via Proposal |
| LimitIncreaseRequest (LR-YYYY-nnnn) | customer, source (merchant/customer), merchant order/product, customer consent time, current/requested ratio & available, new installment, repayment history, recommendation (by, ratio), approved ratio, SLA 48h, reject reason, retry_after (30d) | جديد / يحتاج المدير `needs_manager` / بانتظار موافقة المدير / مقبول `approved` / مقبول جزئياً `partially_approved` / مرفوض `rejected` / فاتت المهلة `overdue` |
| Installment (INS-<plan>-nn) | plan (TS-xxxxx), n of N, due date, amount, method | جديد / قيد التنفيذ / قيد المطابقة / نجح (خُصم) / فشل / محاولة ثانية / نُقل لآخر الخطة / مدفوع في الفرع (receipt RC-xxxx) |
| DeductionRun (month) | month, deduction day 25, retry day 28, expected count/amount | open / closed |
| DeductionFile (DED-YYYY-MM-X.xlsx) | uploader, rows, total, matched/discrepancies | قيد المطابقة / فيها فروق / مطابق / معتمد / غير صالح |
| DeductionFileRow / DeductionResult | row no, account, installment ref, amount, date, match outcome | مطابق / جزئي=فاشل / غير معروف / مكرر / مبلغ أعلى; decision: اعتماد كفاشل / استبعاد |
| DeductionAttempt | installment, attempt 1/2, date, amount, result reason (رصيد غير كافٍ…) | scheduled / succeeded / failed |
| MonthClose | month, succeeded count/amount, failed/moved, success rate, closed_by, deadline 30th | blocked / closed |
| Merchant (bank view) | MR id, name, city, CR no, beneficiary name, account (masked), contact, sales to branch customers | نشط / حساب قيد التغيير / موقوف |
| MerchantTransfer (TR-nnnn) | merchant, period, lines (order, installment, not-deducted), gross, not-deducted, net, account, scheduled date, bank reference | جاهز / موقوف / منفّذ / تعذّر |
| AccountChangeRequest (ACC-nnnn) | merchant, current/new bank & account, beneficiary, CR, owner OTP time, Tayseer ownership check (by/time), bank confirmation | عند تيسير / بانتظار تأكيدك / مؤكد / مرفوض (reason) |
| RiskAlert / SalaryTransferAlert (RSK-nnnn) | customer, type, signal, remaining installments, frozen available, last contact, message deadline 7d | جديد / قيد المتابعة / محوّل للتحصيل / مغلق (reason) |
| LegalCollectionCase | customer, remaining amount, reason, statement | sent |
| JournalEntry (JV-YYYY-nnnn) | type تحصيل/تحويل للمحلات/تسوية, lines Dr/Cr per account/customer, amount, reference, created_by (system/user), approved_by | مُرحّل / بانتظار الاعتماد / مرفوض / مسحوب |
| StatementExport | month, format Excel/PDF/CSV, requested_by | ready |
| Ticket (TK-YYYY-nnnn) | subject, reference (file/transfer/request), branch, opener, assignee team, messages, attachments, visibility (branch + manager), SLA 1 business day, rating | مفتوحة / مغلقة (reopen ≤7d) |
| Notification | recipient, type, target link, day group | read/unread |
| Task (مهامي) | type, ref, customer, amount, SLA due | per source status |
| Proposal / Approval (POL-nnnn) | subject (limit policy), current vs proposed values, impact, reason, proposer, approver | بانتظار موافقة / مطبّق / مرفوض |
| DataRevealLog | user, customer, reason, start/end (5 min), device, IP | — |
| AuditLog (AUD-nnnnn) | actor, role, action, ref, details, device, IP, time, type حساس/موافقة/قرار/أمان; immutable | — |

Money: LYD with 2 decimals (store minor units). Percentages: salary ratios.

---

## 5. Cross-system dependencies

- **Customer app** → activation request (employment/salary/bank data, OTP consent, pledge not to move salary); receives activation/rejection/doc request; uploads documents; sees salary difference; gets available updates, suspension, failed/moved installment notices, salary-transfer messages (7-day deadline); consents to limit raise.
- **Merchant app/web** → limit-raise requests (after customer consent); sees bank decision/«قيد المراجعة»; sees transfers in finance (immediately on execution) and delays/reasons; requests account change (owner OTP); sees deduction results per order.
- **Admin web (Tayseer)** → ownership verification for account change (before bank); monitors activation SLA (48h → recommend manual mode), Flags after 3 failures, salary-transfer alerts, data reveals (risk reviews all bank reveals), fraud freezes (bank notified), tickets (B10 ↔ A10), receives month-close statement, notified on integration down; bank integration mode switch proposals.
- **Bank core systems** (integration): customer/KYC file (field match), salary file (monthly), accounts system (activation write; can time out → retry), deduction API (or Excel fallback), payments system (merchant transfers; can time out), SMS gateway (OTP, customer messages).
- Shared numbers: reports must reconcile with Tayseer/merchant reports (GS12-05).

## 6. Design inconsistencies / open questions
1. Deduction day: rules/stories say 25 (retry 28); B-5.0 subtitle says 27; installment dates show 27.
2. Merchant transfer cadence: weekly («كل أحد», B6 stories) vs monthly after file approval (B-6.1 subtitle).
3. Invite validity: 48h (B-11.0, B0-05) vs 7 days/one-time (B-0.3 label).
4. Officer limit authority: 50% (rules) vs "up to 40% / higher with manager" in policy option and POL-0007.
5. Transfer confirm dialog title amount (9,120.00) ≠ drawer net (44,865.00).
6. Failed deduction drawer «تحويل المحل: لا يتأثر» vs transfer only includes deducted installments.
7. Who confirms merchant beneficiary: screens = collection officer; manager dashboard lists it as awaiting manager.

---

## Appendix A · Bank Web stories (page 4299:803) — code [type] story || acceptance || screens

## B0 · الدخول والأمان — دخول موظفي المصرف إلى البوابة بكلمة مرور ورمز تأكيد للجهاز الجديد، واستعادة كلمة المرور، وقبول دعوة موظف جديد. (6 قصة · كلها مغطّاة)
B0-01 [أساسية] بصفتي موظفاً في المصرف، أريد الدخول إلى البوابة برقم هاتفي وكلمة المرور. || AC: الدخول من جهاز جديد يحتاج رمز تأكيد، والجلسة تنتهي بعد 15 دقيقة دون نشاط. || SCR: B-0.1 تسجيل الدخول ← B-0.1 جهاز جديد · رمز التأكيد ← B-1.0 لوحة القيادة · موظف التفعيل
B0-02 [خطأ] بصفتي موظفاً، إذا أخطأت في كلمة المرور أريد أن أعرف السبب وعدد المحاولات المتبقية. || AC: بعد 5 محاولات يُقفل الحساب ويُبلَّغ مدير الفرع. || SCR: B-0.1 تسجيل الدخول · خطأ ← B-0.1 الحساب مقفول
B0-03 [فرعية] بصفتي موظفاً، أريد استعادة كلمة المرور برمز يصل إلى هاتفي. || AC: الرمز صالح 5 دقائق، وكلمة المرور الجديدة تخضع لقواعد واضحة. || SCR: B-0.2 نسيت كلمة المرور · رقم الهاتف ← B-0.2 نسيت كلمة المرور · الرمز ← B-0.2 كلمة مرور جديدة ← B-0.2 تم تغيير كلمة المرور
B0-04 [حالة خاصة] بصفتي موظفاً، إذا انتهت جلستي أريد العودة إلى العمل دون فقدان ما كنت فيه. || AC: تظهر رسالة انتهاء الجلسة، وبعد الدخول يعود إلى الصفحة نفسها. || SCR: B-0.1 انتهت الجلسة ← B-0.1 تسجيل الدخول
B0-05 [فرعية] بصفتي موظفاً جديداً، أريد قبول دعوة مدير الفرع وتعيين كلمة المرور. || AC: الدعوة صالحة 48 ساعة، والدور محدد مسبقاً من المدير. || SCR: B-0.3 قبول دعوة موظف ← B-1.0 لوحة القيادة · جولة 1 من 2
B0-06 [خطأ] بصفتي موظفاً، إذا انتهت صلاحية الدعوة أريد أن أعرف ماذا أفعل. || AC: رسالة واضحة بطلب دعوة جديدة من المدير. || SCR: B-0.3 الدعوة منتهية

## B1 · الرئيسية ومهامي — لوحة قيادة لكل دور، وقائمة مهام مرتبة حسب المهلة، والإشعارات، وجولة أول دخول، وحالات التحميل والانقطاع. (8 قصة · كلها مغطّاة)
B1-01 [أساسية] بصفتي موظف تفعيل، أريد أن أرى ما ينتظرني اليوم في لوحة واحدة. || AC: طلبات التفعيل ورفع الحد وفروق المرتب ظاهرة بأرقامها ومهلها. || SCR: B-1.0 لوحة القيادة · موظف التفعيل ← B-1.1 مهامي
B1-02 [أساسية] بصفتي مديرة الفرع، أريد أن أرى ما يحتاج موافقتي الثانية. || AC: طلبات رفع الحد فوق ⁦50%⁩، وتغيير حسابات المحلات، واقتراحات السياسة. || SCR: B-1.0 لوحة القيادة · المدير
B1-03 [أساسية] بصفتي موظف تحصيل، أريد متابعة الخصم والملفات والتحويلات من لوحتي. || AC: نسبة نجاح الخصم، والخصومات الفاشلة، والتحويلات الجاهزة. || SCR: B-1.0 لوحة القيادة · موظف التحصيل
B1-04 [ميزة] بصفتي موظفاً في أكثر من فرع، أريد التبديل بين الفروع. || AC: كل الأرقام تتغير حسب الفرع المختار. || SCR: B-1.0 لوحة القيادة · اختيار الفرع
B1-05 [فرعية] بصفتي موظفاً، أريد متابعة الإشعارات المهمة. || AC: الإشعار يفتح الصفحة المرتبطة به، وحالة فارغة واضحة. || SCR: B-1.3 الإشعارات ← B-1.3 الإشعارات · فاضية
B1-06 [فارغة] بصفتي موظفاً، إذا لم تكن لدي مهام أريد أن أعرف ذلك بوضوح. || AC: حالة فارغة تعرض آخر ما تم إنجازه. || SCR: B-1.1 مهامي · فاضية
B1-07 [ميزة] بصفتي موظفاً جديداً، أريد جولة قصيرة تشرح البوابة. || AC: جولة من خطوتين قابلة للتخطي، وشرح للصفحة عند الطلب. || SCR: B-1.0 لوحة القيادة · جولة 1 من 2 ← B-1.0 لوحة القيادة · جولة 2 من 2 ← B-1.0 لوحة القيادة · شرح الصفحة
B1-08 [حالة خاصة] بصفتي موظفاً، أريد أن تبقى الصفحة واضحة أثناء التحميل أو الانقطاع. || AC: هيكل تحميل، وآخر بيانات محفوظة عند الانقطاع، والعمل اليدوي عند توقف الربط. || SCR: B-1.0 لوحة القيادة · جاري التحميل ← B-1.0 لوحة القيادة · بدون اتصال ← B-1.0 لوحة القيادة · الربط متوقف

## B2 · تفعيل الزبائن — مراجعة طلبات تفعيل الزبائن بالمطابقة الآلية مع ملف المصرف، ثم القبول أو الرفض أو طلب مستند، مع إعادة فتح الطلب المرفوض. (13 قصة · كلها مغطّاة)
B2-01 [أساسية] بصفتي موظف تفعيل، أريد رؤية طلبات التفعيل مرتبة حسب المهلة مع نتيجة المطابقة. || AC: الأقرب لانتهاء المهلة أولاً، ونتيجة المطابقة ظاهرة لكل طلب. || SCR: B-2.0 طلبات التفعيل ← B-2.1 مراجعة الطلب · مطابق
B2-02 [أساسية] بصفتي موظف تفعيل، أريد تفعيل زبون بياناته مطابقة بمتاح محسوب من مرتب المصرف. || AC: المتاح حسب سياسة الحد، وتأكيد قبل التنفيذ، والقرار يُسجّل باسمي. || SCR: B-2.1 مراجعة الطلب · مطابق ← B-2.2 قبول وتفعيل · تأكيد ← B-2.2 تم التفعيل
B2-03 [حالة خاصة] بصفتي موظف تفعيل، إذا اختلف المرتب المكتوب عن ملف المصرف أريد اعتماد رقم المصرف. || AC: الفرق ظاهر، والمتاح يُحسب من مرتب المصرف، والزبون يُبلَّغ. || SCR: B-2.1 مراجعة الطلب · فرق في المرتب ← B-2.2 قبول وتفعيل · تأكيد
B2-04 [حالة خاصة] بصفتي موظف تفعيل، إذا لم يطابق الاسم أريد طلب مستند أو الرفض. || AC: التفعيل مقفول حتى يطابق الاسم. || SCR: B-2.1 مراجعة الطلب · الاسم لا يطابق ← B-2.3 طلب مستند ← B-2.3 تم طلب المستند
B2-05 [فرعية] بصفتي موظف تفعيل، أريد رفض طلب بسبب محدد يصل للزبون. || AC: أسباب محددة، وتأكيد قبل الرفض. || SCR: B-2.2 سبب الرفض ← B-2.2 تأكيد الرفض ← B-2.2 تم الرفض
B2-06 [حالة خاصة] بصفتي موظف تفعيل، أريد التعامل مع الحساب المشترك حسب السياسة. || AC: يجوز التفعيل إذا كان المرتب يُحال باسم الزبون. || SCR: B-2.1 مراجعة الطلب · حساب مشترك
B2-07 [خطأ] بصفتي موظف تفعيل، إذا لم يكن الشخص زبوناً في المصرف أريد رفضاً واضحاً. || AC: لا قرار غير الرفض، والسبب يصل للزبون. || SCR: B-2.1 مراجعة الطلب · ليس زبوناً في المصرف ← B-2.2 تأكيد الرفض
B2-08 [حالة خاصة] بصفتي موظف تفعيل، إذا كان الطلب عند زميل أريد رؤيته دون اتخاذ قرار. || AC: القرار لصاحب الإسناد، ويمكن طلب نقله. || SCR: B-2.1 مراجعة الطلب · مُسند لزميل
B2-09 [حالة خاصة] بصفتي موظف تفعيل، أريد أن أعرف عندما تفوت مهلة الطلب. || AC: يتصعّد للمدير ويبقى القرار ممكناً. || SCR: B-2.0 طلبات التفعيل · مهلة تقترب ← B-2.1 مراجعة الطلب · فاتت المهلة
B2-10 [فرعية] بصفتي موظف تفعيل، أريد إكمال الطلب بعد وصول المستند أو إغلاقه بعد انتهاء مهلته. || AC: المهلة تتوقف أثناء انتظار المستند، ويمكن التمديد مرة واحدة. || SCR: B-2.3 مراجعة الطلب · وصل المستند ← B-2.3 مراجعة الطلب · انتهت مهلة المستند
B2-11 [ميزة] بصفتي مديرة الفرع، أريد إعادة فتح طلب مرفوض خلال 7 أيام. || AC: يرجع للمراجعة بمهلة جديدة، والإجراء يُسجّل. || SCR: B-2.4 إعادة فتح طلب مرفوض ← B-2.4 تمت إعادة الفتح
B2-12 [خطأ] بصفتي موظف تفعيل، إذا لم يستجب نظام الحسابات أريد ألا يضيع قراري. || AC: القرار محفوظ والمحاولة تلقائية والمهلة متوقفة. || SCR: B-2.2 تعذّر التفعيل · النظام لا يستجيب
B2-13 [فارغة] بصفتي موظف تفعيل، أريد صفحة واضحة أثناء التحميل أو عند عدم وجود طلبات أو نتائج. || AC: هيكل تحميل، وحالة فارغة، ولا نتائج، وبدون اتصال. || SCR: B-2.0 طلبات التفعيل · جاري التحميل ← B-2.0 طلبات التفعيل · فاضية ← B-2.0 طلبات التفعيل · لا نتائج ← B-2.0 طلبات التفعيل · بدون اتصال

## B3 · الزبائن — زبائن الفرع المفعّلون: الملف والمطابقة الدائمة، وإظهار البيانات بسبب، وتحديث المرتب، والإيقاف وإعادة التفعيل. (7 قصة · كلها مغطّاة)
B3-01 [أساسية] بصفتي موظف تفعيل، أريد رؤية زبائن الفرع وحالتهم والمتاح لكل منهم. || AC: البحث بالاسم أو الحساب، والبيانات الحساسة مخفية. || SCR: B-3.0 الزبائن ← B-3.1 ملف الزبون
B3-02 [ميزة] بصفتي موظفاً، أريد إظهار بيانات الزبون الكاملة عند الحاجة فقط. || AC: سبب إلزامي، ومدة 5 دقائق، وتسجيل في سجل التدقيق. || SCR: B-3.1 ملف الزبون ← B-3.1 إظهار البيانات · السبب ← B-3.1 ملف الزبون · البيانات ظاهرة
B3-03 [فرعية] بصفتي موظف تفعيل، أريد مراجعة تغيّر مرتب الزبون قبل تحديث متاحه. || AC: الفرق ظاهر، والأقساط القائمة لا تتأثر. || SCR: B-3.2 تحديث المرتب ← B-3.2 تم تحديث المتاح
B3-04 [فرعية] بصفتي موظفاً، أريد إيقاف زبون بسبب محدد. || AC: أثر الإيقاف ظاهر قبل التأكيد، والطلبات المفتوحة تُلغى. || SCR: B-3.3 سبب الإيقاف ← B-3.3 تأكيد الإيقاف ← B-3.3 تم الإيقاف
B3-05 [خطأ] بصفتي موظفاً، لا أريد إيقاف زبون أثناء خصم جارٍ. || AC: الإيقاف ممنوع حتى تصل نتيجة الخصم. || SCR: B-3.3 لا يمكن الإيقاف الآن
B3-06 [فرعية] بصفتي موظفاً، أريد إعادة تفعيل زبون بعد زوال السبب. || AC: يعود بنفس المتاح المحسوب من مرتبه. || SCR: B-3.3 إعادة التفعيل
B3-07 [فارغة] بصفتي موظفاً، أريد صفحة واضحة أثناء التحميل أو عند عدم وجود نتائج أو اتصال. || AC: هيكل تحميل، ولا نتائج، وبدون اتصال. || SCR: B-3.0 الزبائن · جاري التحميل ← B-3.0 الزبائن · لا نتائج ← B-3.0 الزبائن · بدون اتصال

## B4 · رفع الحد — طلبات رفع الحد من الزبون أو المحل بعد موافقة الزبون: الموظف يقرر حتى ⁦50%⁩، وما فوقها توصية وموافقة ثانية من المدير. (6 قصة · كلها مغطّاة)
B4-01 [أساسية] بصفتي موظف تفعيل، أريد مراجعة طلب رفع حد ضمن صلاحيتي واتخاذ القرار. || AC: حتى ⁦50%⁩ من المرتب، مع سجل السداد وموافقة الزبون. || SCR: B-4.0 طلبات رفع الحد ← B-4.1 مراجعة طلب · ضمن الصلاحية ← B-4.3 تم القبول
B4-02 [أساسية] بصفتي موظف تفعيل، أريد رفع طلب فوق ⁦50%⁩ للمدير مع توصيتي. || AC: الطلب يظهر في مهام المدير، ولا أستطيع اعتماده بنفسي. || SCR: B-4.1 مراجعة طلب · يحتاج المدير ← B-4.1 توصية للمدير ← B-4.2 بانتظار موافقة المدير
B4-03 [أساسية] بصفتي مديرة الفرع، أريد اعتماد الطلب كلياً أو جزئياً. || AC: التوصية ظاهرة، والنسبة المعتمدة قابلة للتعديل، والموافقة الثانية تُسجّل. || SCR: B-4.2 موافقة المدير ← B-4.3 قبول كامل أو جزئي ← B-4.3 تأكيد القبول ← B-4.3 تم القبول
B4-04 [فرعية] بصفتي مديرة الفرع، أريد رفض الطلب بسبب واضح. || AC: السبب يصل للزبون والمحل، ويمكن الطلب مجدداً بعد 30 يوماً. || SCR: B-4.3 سبب الرفض ← B-4.3 تم الرفض
B4-05 [حالة خاصة] بصفتي موظفاً، أريد أن أعرف عندما تفوت مهلة 48 ساعة. || AC: يتصعّد للمدير ويظهر قيد المراجعة للمحل. || SCR: B-4.3 فاتت المهلة
B4-06 [فارغة] بصفتي موظفاً، أريد صفحة واضحة أثناء التحميل أو عند عدم وجود طلبات. || AC: هيكل تحميل وحالة فارغة مع أرقام الشهر. || SCR: B-4.0 طلبات رفع الحد · جاري التحميل ← B-4.0 طلبات رفع الحد · فاضية

## B5 · الخصم الشهري — خصم الأقساط يوم 25 بالربط الآلي أو بملفات Excel مع مطابقة تلقائية، والخصم الجزئي يُعتبر فاشلاً، ثم المحاولة الثانية وإغلاق الشهر. (9 قصة · كلها مغطّاة)
B5-01 [أساسية] بصفتي موظف تحصيل، أريد متابعة نتيجة خصم كل قسط هذا الشهر. || AC: الحالة لكل قسط، وطريقة الخصم ظاهرة. || SCR: B-5.0 الخصم الشهري
B5-02 [أساسية] بصفتي موظف تحصيل، أريد رفع ملف Excel بنتائج الخصم ومطابقته تلقائياً. || AC: قالب ثابت، ومطابقة بالحساب والمبلغ والتاريخ، والعمل يكمل في الخلفية. || SCR: B-5.1 ملفات الخصم ← B-5.1 رفع ملف خصم ← B-5.1 جاري المطابقة ← B-5.2 نتيجة المطابقة
B5-03 [أساسية] بصفتي موظف تحصيل، أريد مراجعة الفروق ثم اعتماد الملف. || AC: الخصم الجزئي فاشل، والصفوف غير المعروفة تُستبعد. || SCR: B-5.2 نتيجة المطابقة ← B-5.2 تفاصيل فرق · خصم جزئي ← B-5.2 اعتماد الملف ← B-5.2 تم اعتماد الملف
B5-04 [خطأ] بصفتي موظف تحصيل، إذا كان الملف غير صالح أريد معرفة السبب. || AC: لا تبدأ أي مطابقة، ويُطلب القالب الصحيح. || SCR: B-5.1 الملف غير صالح
B5-05 [فرعية] بصفتي موظف تحصيل، أريد متابعة الخصومات الفاشلة وما سيحدث بعدها. || AC: محاولة ثانية يوم 28، ثم النقل لآخر الخطة دون رسوم. || SCR: B-5.3 الخصومات الفاشلة ← B-5.3 تفاصيل خصم فاشل ← B-5.3 نقل لآخر الخطة
B5-06 [ميزة] بصفتي موظف تحصيل، أريد تعليم أقساط مدفوعة نقداً في الفرع، فردياً أو بالجملة. || AC: رقم إيصال لكل قسط، والعملية تُسجّل باسمي. || SCR: B-5.3 تعليم كمدفوع
B5-07 [أساسية] بصفتي موظف تحصيل، أريد إغلاق الشهر بعد اكتمال النتائج. || AC: الإغلاق ممنوع مع وجود معلّق، وبعده التصحيح بقيد تسوية. || SCR: B-5.4 إغلاق الشهر · غير ممكن بعد ← B-5.4 تأكيد إغلاق الشهر ← B-5.4 تم إغلاق الشهر
B5-08 [حالة خاصة] بصفتي موظف تحصيل، إذا توقف الربط الآلي أريد الاستمرار بالملفات. || AC: تنبيه واضح وزر رفع ملف مباشرة. || SCR: B-5.0 الخصم الشهري · الربط متوقف ← B-5.1 رفع ملف خصم
B5-09 [فارغة] بصفتي موظف تحصيل، أريد هيكلاً واضحاً أثناء التحميل. || AC: هيكل الجدول حتى تصل النتائج. || SCR: B-5.0 الخصم الشهري · جاري التحميل

## B6 · المحلات والتحويلات — المحلات التي تبيع لزبائن الفرع، وتحويلاتها الأسبوعية، وتأكيد تغيير حساب المحل من جهتين: تيسير والمصرف. (7 قصة · كلها مغطّاة)
B6-01 [أساسية] بصفتي موظف تحصيل، أريد رؤية المحلات وحسابات تحويلها. || AC: المبيعات لزبائن الفرع والحساب المؤكد لكل محل. || SCR: B-6.0 المحلات ← B-6.0 تفاصيل محل
B6-02 [أساسية] بصفتي موظف تحصيل، أريد تنفيذ تحويل المحل الأسبوعي بعد مراجعته. || AC: الطلبات والإرجاع والصافي ظاهرة، وتأكيد قبل التحويل. || SCR: B-6.1 التحويلات للمحلات ← B-6.1 تفاصيل تحويل ← B-6.1 تأكيد تنفيذ التحويل ← B-6.1 تم التحويل
B6-03 [حالة خاصة] بصفتي موظف تحصيل، إذا كان حساب المحل قيد التغيير أريد إبقاء التحويل على الحساب القديم. || AC: لا يُحوّل أي مبلغ لحساب جديد قبل تأكيد المصرف. || SCR: B-6.1 تحويل موقوف · الحساب قيد التغيير ← B-6.2 مراجعة تغيير الحساب
B6-04 [أساسية] بصفتي موظفاً، أريد تأكيد المستفيد بعد تحقق تيسير من الملكية. || AC: التأكيد من جهتين، والتحويلات تنتقل بعد التأكيد. || SCR: B-6.2 تغيير الحسابات ← B-6.2 مراجعة تغيير الحساب ← B-6.2 تأكيد المستفيد ← B-6.2 تم تأكيد الحساب
B6-05 [خطأ] بصفتي موظفاً، إذا كان الحساب الجديد باسم شخص آخر أريد رفضه. || AC: لا تأكيد دون مستند، والسبب يصل للمحل وتيسير. || SCR: B-6.2 الحساب لا يطابق السجل ← B-6.2 سبب رفض تغيير الحساب
B6-06 [خطأ] بصفتي موظف تحصيل، إذا تعذّر التحويل أريد التأكد أنه لم يُخصم شيء. || AC: التحويل يعود جاهزاً وإعادة المحاولة متاحة. || SCR: B-6.1 تعذّر التحويل
B6-07 [فارغة] بصفتي موظفاً، أريد هيكلاً واضحاً أثناء التحميل. || AC: هيكل الجدول حتى تصل البيانات. || SCR: B-6.0 المحلات · جاري التحميل

## B7 · المخاطر ونقل المرتب — تنبيهات تلقائية عند عدم نزول المرتب أو الحجز أو التأخر المتكرر، مع تجميد المتاح والتواصل والتحويل للتحصيل. (5 قصة · كلها مغطّاة)
B7-01 [أساسية] بصفتي موظفاً، أريد رؤية تنبيهات المخاطر مع إجراء واضح لكل منها. || AC: نوع التنبيه والأقساط المتبقية والإشارة ظاهرة. || SCR: B-7.0 المخاطر ونقل المرتب ← B-7.1 تفاصيل نقل المرتب
B7-02 [أساسية] بصفتي موظفاً، إذا لم ينزل المرتب أريد التواصل مع الزبون بمهلة محددة. || AC: المتاح مجمّد تلقائياً، ورسالة بمهلة 7 أيام. || SCR: B-7.1 تفاصيل نقل المرتب ← B-7.1 التواصل مع الزبون ← B-7.1 تم الإرسال
B7-03 [فرعية] بصفتي موظفاً، أريد تحويل الملف للتحصيل القانوني بعد فشل التواصل. || AC: تأكيد بالمبلغ المتبقي والسبب. || SCR: B-7.2 تحويل للتحصيل القانوني
B7-04 [فرعية] بصفتي موظفاً، أريد إغلاق التنبيه بسبب واضح. || AC: يعود المتاح إذا زال السبب. || SCR: B-7.2 إغلاق التنبيه
B7-05 [فارغة] بصفتي موظفاً، أريد صفحة واضحة عند عدم وجود تنبيهات أو أثناء التحميل أو الانقطاع. || AC: حالة فارغة بالأرقام، وهيكل تحميل، وبدون اتصال. || SCR: B-7.0 المخاطر · لا تنبيهات ← B-7.0 المخاطر · جاري التحميل ← B-7.0 المخاطر · بدون اتصال

## B8 · المحاسبة — قيود الشهر الآلية واليدوية، وقيود التسوية التي تحتاج اعتماد شخص ثانٍ، وتصدير كشف الشهر. (4 قصة · كلها مغطّاة)
B8-01 [أساسية] بصفتي موظف تحصيل، أريد رؤية قيود الشهر وحالتها. || AC: القيود الآلية مرحّلة، والتسويات بانتظار الاعتماد. || SCR: B-8.0 المحاسبة ← B-8.1 قيدك بانتظار الاعتماد
B8-02 [أساسية] بصفتي مديرة الفرع، أريد اعتماد قيد تسوية أنشأه موظف آخر. || AC: المدين والدائن والمرجع ظاهرة، والاعتماد موافقة ثانية. || SCR: B-8.1 اعتماد قيد تسوية ← B-8.1 تأكيد اعتماد القيد
B8-03 [ميزة] بصفتي موظفاً، أريد تصدير كشف الشهر بالصيغة المناسبة. || AC: Excel أو PDF أو CSV، والتصدير يُسجّل. || SCR: B-8.2 تصدير كشف الشهر ← B-8.2 الملف جاهز
B8-04 [فارغة] بصفتي موظفاً، أريد هيكلاً واضحاً أثناء التحميل. || AC: هيكل الجدول حتى تصل القيود. || SCR: B-8.0 المحاسبة · جاري التحميل

## B9 · التقارير — أداء الفرع في تيسير: التحصيل والزبائن ونجاح الخصم والمتأخرات حسب جهة العمل. (4 قصة · كلها مغطّاة)
B9-01 [أساسية] بصفتي مديرة الفرع، أريد متابعة أداء التحصيل حسب جهة العمل. || AC: الأرقام مقارنة بالشهر السابق، وتصدير التقرير. || SCR: B-9.0 التقارير ← B-9.0 التقارير · اختيار الفترة
B9-02 [حالة خاصة] بصفتي مديرة الفرع، إذا لم تكفِ البيانات للمقارنة أريد معرفة السبب. || AC: توضيح بدل صفحة فارغة. || SCR: B-9.0 التقارير · بيانات غير كافية
B9-03 [خطأ] بصفتي مديرة الفرع، إذا تعذّر تحميل التقرير أريد إعادة المحاولة. || AC: الهيكل يبقى مع تنبيه، وآخر نسخة محفوظة عند الانقطاع. || SCR: B-9.0 التقارير · تعذّر التحميل ← B-9.0 التقارير · بدون اتصال
B9-04 [فارغة] بصفتي مديرة الفرع، أريد هيكلاً واضحاً أثناء التحميل. || AC: هيكل الصفحة حتى تصل الأرقام. || SCR: B-9.0 التقارير · جاري التحميل

## B10 · التواصل — تذاكر الفرع مع فريق تيسير، مربوطة بمرجع (ملف أو تحويل أو طلب) وتبقى في سجل الفرع. (4 قصة · كلها مغطّاة)
B10-01 [أساسية] بصفتي موظفاً، أريد فتح تذكرة مع تيسير مربوطة بمرجع. || AC: الموضوع والمرجع، ووقت الرد المتوقع. || SCR: B-10.0 تذكرة جديدة ← B-10.0 تم فتح التذكرة ← B-10.0 محادثة مع تيسير
B10-02 [فرعية] بصفتي موظفاً، أريد إغلاق التذكرة بعد حل المشكلة. || AC: تبقى في السجل ويمكن إعادة فتحها خلال 7 أيام. || SCR: B-10.0 محادثة مع تيسير ← B-10.0 تم إغلاق التذكرة
B10-03 [خطأ] بصفتي موظفاً، إذا لم تُرسل رسالتي أريد ألا تضيع. || AC: محفوظة كمسودة وإعادة الإرسال متاحة. || SCR: B-10.0 تعذّر إرسال الرسالة
B10-04 [فارغة] بصفتي موظفاً، أريد صفحة واضحة عند عدم وجود تذاكر أو أثناء التحميل. || AC: حالة فارغة تشرح متى أفتح تذكرة. || SCR: B-10.0 المحادثات · فاضية ← B-10.0 المحادثات · جاري التحميل

## B11 · الإعدادات — المستخدمون والأدوار، والربط مع نظام المصرف وسياسة الحد القابلة للتغيير بموافقة ثانية، وسجل التدقيق. (7 قصة · كلها مغطّاة)
B11-01 [أساسية] بصفتي مديرة الفرع، أريد إدارة مستخدمي الفرع وأدوارهم. || AC: الإضافة بدعوة صالحة 48 ساعة، والصلاحيات واضحة لكل دور. || SCR: B-11.0 المستخدمين والأدوار ← B-11.0 دعوة مستخدم ← B-11.0 الأدوار والصلاحيات
B11-02 [فرعية] بصفتي مديرة الفرع، أريد إيقاف مستخدم دون ضياع عمله. || AC: العمل المفتوح ينتقل لزميل، ولا يمكن إيقاف آخر مدير. || SCR: B-11.0 إيقاف مستخدم ← B-11.0 لا يمكن إيقاف آخر مدير
B11-03 [أساسية] بصفتي مديرة الفرع، أريد اقتراح تغيير سياسة الحد. || AC: ثلاثة خيارات: بدون حد، نسبة ثابتة، أو يختارها المصرف. التغيير اقتراح لا يُطبّق قبل الموافقة. || SCR: B-11.1 الربط وسياسة الحد ← B-11.1 تعديل سياسة الحد ← B-11.1 تأكيد اقتراح السياسة ← B-11.1 اقتراحك بانتظار الموافقة
B11-04 [أساسية] بصفتي مدير النظام، أريد الموافقة على اقتراح السياسة أو رفضه. || AC: الحالي والمقترح والأثر ظاهرة، ولا يوافق صاحب الاقتراح بنفسه. || SCR: B-11.1 موافقة ثانية على السياسة
B11-05 [حالة خاصة] بصفتي مديرة الفرع، أريد معرفة حالة الربط وما يحدث عند توقفه. || AC: العمل يكمل بملفات Excel وتيسير تُبلَّغ. || SCR: B-11.1 الربط متوقف
B11-06 [أساسية] بصفتي مديرة الفرع، أريد مراجعة سجل كل العمليات الحساسة. || AC: من ومتى ومن أي جهاز ولماذا، والسجل لا يُعدّل. || SCR: B-11.2 سجل التدقيق ← B-11.2 تفاصيل عملية ← B-11.2 تصدير السجل
B11-07 [فارغة] بصفتي مديرة الفرع، أريد حالة واضحة عند عدم وجود نتائج. || AC: اقتراحات للبحث. || SCR: B-11.2 سجل التدقيق · لا نتائج