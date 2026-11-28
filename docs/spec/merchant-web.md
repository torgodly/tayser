# Merchant Web (ويب المحل / بوابة التاجر) — Functional Spec Digest

Source: Figma `t7QfCOvy3sUNLvsDCMkv8Y`, page `4004:1141` "🏪 Merchant Web · V2" (12 modules MW0–MW11, 62 sub-flows, **329 screens** incl. states; doc frame `4235:960` says v2.1, updated 24 Nov 2026), cross-checked with the "Whole Story" stories (GS0–GS14).
Screen ids below are the inner 1440-wide frame ids (the wrapper id is usually id−3). "Kind" is a heuristic tag (main / side panel / dialog / success / empty / loading / offline / error-edge / responsive) derived from the screen name + its spec caption.

**Extraction limits (important for builders):** most row data lives inside component instances whose overridden text is not in the metadata XML (data-table cells, menu items such as reject-reason lists, KPI card values on some screens, radio-card labels). The Figma MCP daily call limit was hit mid-extraction, so these could not be read. Wherever this digest says _"options not extracted"_, open the node id in Figma. Everything else below is taken verbatim from screen captions, visible texts, KPI strips, the sidebar, and the "اقرأ أولاً" doc frame.

---

## 0. Global conventions (from "MW · اقرأ أولاً" `4235:960`)

| Item         | Rule (verbatim meaning)                                                                                                                                                           |
| ------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Privacy      | Store sees **only customer name, phone, order and plan**. When over the customer's limit, only the **difference** is shown — never the available limit (المتاح) or salary.        |
| Roles        | **Owner (المالك)**: all branches, finance, transfer account. **Branch manager (مدير الفرع)**: own branch, its staff, order acceptance. **Seller (البائع)**: sell, deliver, chats. |
| Pricing      | Customer installment price = **store price × 1.2**. Tayser share = **collected ÷ 6** (= 20% of store price), paid by **monthly invoice**.                                         |
| Deadlines    | Order response **24 h** then auto-reject. Exchange response **2 business days** then escalation. Customer approval of limit increase **48 h**.                                    |
| States       | Every list has: loading, empty, offline, integration error. Every money movement goes through a confirmation; every sensitive change needs an OTP code.                           |
| Navigation   | Portal: grouped side menu; **details open in a side panel (لوحة جانبية); confirmations in a modal (نافذة)**.                                                                      |
| Prototype    | Page "▶ V2 · Prototype"; start points prefixed "Merchant Web ·".                                                                                                                  |
| Size         | 1440×1024, RTL, sidebar on the right; responsive down to 390 (tablet 768–1023: brand panel hidden, form centered 520 wide).                                                       |
| Codes        | Screen code MW-n.m = flow n, section m; the mobile merchant app uses the same numbers prefixed `M` (M-3.2 ≙ MW-3.2).                                                              |
| Badge colors | green = primary state, grey = empty/loading, yellow = waiting, red = error, blue = secondary state.                                                                               |

Screen counts per module (doc): MW0 42 · MW1 35 · MW2 35 · MW3 31 · MW4 29 · MW5 21 · MW6 14 · MW7 23 · MW8 25 · MW9 20 · MW10 25 · MW11 29 (title in doc: "MW11 · المزيد والإعدادات").

### Money/format conventions seen in samples

Currency **د.ل** (LYD) with 2 decimals (`7,787.50 د.ل`, `375.00 د.ل`), plans shown as `12 × 375.00 د.ل`. Masked phone `091 ••• 5678`, masked account `••• 5678`, masked OTP target `092 *** 4410`. Order ids `TS-10531`, exchange `EX-2041`, limit request `LR-2026-0141`, invoice `INV-TS-2026-11`, ticket `TK-2026-0412`, bank transfer ref `JMH-ST-20931`. Customer names abbreviated: "سالم و.", "نوال ر.". Percentages wrapped in LTR isolates (`⁦91%⁩`).

---

## 1. Roles, permissions, auth

### 1.1 Actors

| Role           | Arabic                 | Scope                                                                                                                                                                                                                            | Sample persona                                         |
| -------------- | ---------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------ |
| Owner          | المالك                 | Whole store, all branches (branch switcher incl. "all branches"), finance (installments, Tayser dues, P&L, export), transfer account, store profile/agreement/visibility, staff of all branches.                                 | —                                                      |
| Branch manager | مدير الفرع / مديرة فرع | Own branch: orders & acceptance mode, products add/edit, staff of branch, drivers, support tickets.                                                                                                                              | هدى القماطي · مديرة فرع قرجي (persona on most screens) |
| Seller         | البائع                 | Sell (new sale, link customer), scan/enter pickup code, deliver, chats; **no financial figures**; sees new + ready orders **of his branch only**; products & stock **read-only**; order details **without Tayser share or net**. | نبيل الككلي · بائع · فرع قرجي                          |
| Driver         | السائق                 | **Not a user.** Registry record only (name, phone, branch, vehicle). Gets order details by SMS; relays customer's code by phone to the branch; hands cash to branch.                                                             | فرج ك.                                                 |

Permission evidence per screen:

- MW-1.0 «الرئيسية · البائع»: no money figures; new & ready orders of his branch; sell + scan pickup code.
- MW-1.0 «اختيار الفرع»: owner switches displayed branch or "all branches".
- MW-2.0 «المنتجات · البائع»: seller sees products & stock for selling only; add/edit = owner + branch manager.
- MW-3.1 «تفاصيل · البائع»: no Tayser share, no net.
- MW-10.3: "تذاكر المتجر يراها المالك ومدير الفرع فقط" (tickets visible to owner + branch manager only).
- MW-11.0 store profile: owner only. MW-11.4 transfer account: owner only.
- MW-11.2 «الأدوار والصلاحيات»: in-app read-only matrix "what each role sees and does" (rows not extracted → use table above).
- Guards: each branch must keep ≥1 manager ("لا يمكن إيقاف آخر مدير"); GS12-06 "add by invitation; last manager cannot be suspended; sensitive ops in audit log".
- **Open question:** finance pages (MW6/MW7) are drawn with the branch-manager persona's sidebar (rail «المالية» visible), while the doc says finance = owner. Recommend: owner full; branch manager read-only own-branch installments; seller none. Confirm with owner.

### 1.2 Authentication (MW0.1–0.3, GS0-02, GS0-03)

- Login: **phone number + password** ("سجّل الدخول برقم هاتفك المسجّل لدى متجرك"), "remember me" checkbox, link "متجر جديد؟ قدّم طلب انضمام", forgot password.
- Wrong password: inline "كلمة المرور غير صحيحة. بقيت محاولتان قبل قفل الحساب 15 دقيقة." → after **5 failed attempts account locked 15 minutes** with a path to reset password.
- **New device/browser → 6-digit SMS OTP** ("تأكيد الدخول من جهاز جديد") and **owner is notified**.
- **Idle timeout 30 min** → logged out; unsaved form data kept as draft and user returns to same place.
- Password reset: registered phone (store or staff) → 6-digit OTP → new password (same rules) → **all other sessions/devices signed out + owner notified**.
- Staff invitation: link valid **7 days or single use**; invitee sees store, **role and branch**, then creates password. Expired invite screen.
- Logout confirmation: "تحتاج كلمة المرور أو رمز PIN للدخول مرة أخرى" (PIN is the mobile app quick code).
- Connected devices list with remote sign-out (MW-11.5).
- Onboarding OTP (applicant): 6 digits, **valid 5 min**, **resend after 45 s**, **3 wrong attempts → new code required**, SMS failure → resend or **voice call** with code.
- Number already registered (store or staff) → redirect to login instead of new application.

---

## 2. Navigation (shell)

Shell = right-side **Rail** (icon column) + **Panel** (tree). Panel header: section title + "بوابة التاجر"; **context card** = store name + current branch ("الريادة للإلكترونيات / فرع قرجي", unfold icon = branch/store switcher); command search "ابحث أو انتقل إلى صفحة…" (⌘K); group label **«الصفحات»** (pages of the active rail section); group **«اختصارات»** (shortcuts with status dot): «بانتظار ردّك» (orange), «منتجات قاربت على النفاد» (red); bottom: **«إنشاء جديد»** (N shortcut, quick-create dialog; same as the green "+" in header); user block (name, role · branch, avatar initials, logout icon).

Rail order (top→bottom), with panel pages in order:

1. **الرئيسية** (home-01): الرئيسية · بيع جديد · المحادثات (count badge, e.g. 2) · التقارير
2. **المبيعات** (shopping-cart): الطلبات · التسليم · الاستبدال · رفع الحد (count badge, e.g. 1)
3. **المتجر** (store): المنتجات · الفروع والموظفون
4. **المالية** (wallet): الأقساط · مستحق تيسير شوب · المحاسبة
5. _(spacer)_ **الإشعارات** (bell, red dot when unread) → side panel MW-1.3
6. **المساعدة** (help-square) → page help / FAQ / support (MW-1.0 «شرح الصفحة», MW-10.3 «الدعم»)
7. **الإعدادات** (settings) → MW-11.x

Where sub-pages live (from screens): السائقون (MW-4.4) is under التسليم; الباقات (MW-2.4) is a side panel from المنتجات; استيراد (MW-2.3) from المنتجات; سجل الدفعات/الربح والخسارة/المساعد المحاسبي/التصدير under المالية (المحاسبة); أسئلة المنتجات & دعم تيسير شوب are tabs/filters of المحادثات inbox (list header "كل المحادثات", "أسئلة المنتجات", "دعم تيسير شوب").

Global top bar (Panel Header, every app page): page title, **"تحتاج إجراء · 13"** (global needs-action counter), primary button **«سلّم برمز الاستلام»** (opens pickup-code modal from any page), search field (context-specific placeholder, e.g. "ابحث برقم الطلب أو اسم الزبون…"), bulk-selection bar ("2 محددة" + ✕), "؟" page-help button.

Page pattern: KPI strip (3–4 cards that double as filters, e.g. "جديدة 3 · بانتظار ردك") → filter chips → data table with checkbox selection & bulk actions → pagination → row opens side panel → actions confirm in modal → success toast/modal.

---

## 3. Modules

### MW0 · الدخول والانضمام (Login & onboarding) — `4106:13620`

Stories: **GS0-01, GS0-02, GS0-03, GS1-01, GS1-02, GS1-03, GS1-04, GS1-05, GS12-06** (staff invite).
Intro: store login, password recovery, staff invite acceptance, full store application (CR, owner passport, branches, documents, transfer account, sales settings, review & submit) until the store is activated. Public (unauthenticated) layout: left green brand panel "بِع بالتقسيط، والقسط يصلك كاملاً" + bullets ("نسبة واضحة لتيسير شوب تُحسب على الأقساط المحصّلة فقط"، "يحوّل المصرف القسط كاملاً إلى حسابك كل شهر"، "كل طلب يُسلَّم برمز استلام من الزبون").

#### MW-0.1 · تسجيل الدخول (Login)

Purpose: owner/staff sign-in. Data: phone, password, remember-me. Actions: login → home (MW-1.0, or «قيد التفعيل» variant); forgot password → MW-0.2; "new store" → MW-0.4.
Rules: 5 wrong → lock 15 min (screen shows remaining attempts); new device → SMS OTP + owner notified; 30 min idle → session expired screen, draft preserved. Responsive: 834 (tablet) and 390 (mobile) variants.
Notifications: owner notified on new-device login.

Screens (7):

| Node         | Screen / state          | Kind        | Spec caption                                                                                                 |
| ------------ | ----------------------- | ----------- | ------------------------------------------------------------------------------------------------------------ |
| `4128:39867` | الحساب مقفول            | error/edge  | بعد 5 محاولات خاطئة يُقفل الدخول 15 دقيقة، مع طريق واضح لتغيير كلمة المرور.                                    |
| `4107:16885` | تسجيل الدخول · خطأ      | error/edge  | كلمة المرور غير صحيحة، مع عدد المحاولات المتبقية قبل قفل الحساب 15 دقيقة.                                     |
| `4103:42143` | تسجيل الدخول            | main/state  | دخول المالك والموظفين برقم الهاتف وكلمة المرور. الموظف يدخل بعد قبول الدعوة، والمتجر الجديد يقدّم طلب انضمام. |
| `4107:17769` | تسجيل الدخول · 834      | responsive  | الأجهزة اللوحية (768–1023): تختفي اللوحة الخضراء، والنموذج في المنتصف بعرض 520.                               |
| `4128:41090` | جهاز جديد · رمز التأكيد | dialog/menu | الدخول من متصفح أو جهاز جديد يتطلب رمزاً برسالة نصية، ويُبلَّغ المالك.                                           |
| `4128:40084` | انتهت الجلسة            | error/edge  | بعد 30 دقيقة دون نشاط يُسجَّل الخروج، وتبقى البيانات غير المحفوظة في المسودة.                                   |
| `4107:17845` | تسجيل الدخول · 390      | responsive  |                                                                                                              |

#### MW-0.2 · نسيت كلمة المرور (Password reset)

Steps: phone (registered for store or staff) → 6-digit OTP → new password + confirm (rules text shown under field) → success. On success: other sessions closed, owner notified.

Screens (4):

| Node         | Screen / state                | Kind       | Spec caption                                                             |
| ------------ | ----------------------------- | ---------- | ------------------------------------------------------------------------ |
| `4128:40136` | تم تغيير كلمة المرور          | success    | نجاح تغيير كلمة المرور: تُغلق الجلسات الأخرى ويُرسل إشعار للمالك.           |
| `4106:18069` | كلمة مرور جديدة               | main/state | كلمة مرور بالشروط نفسها، وتُسجَّل الأجهزة الأخرى خروجاً.                       |
| `4106:17984` | نسيت كلمة المرور · الرمز      | main/state | رمز من 6 أرقام على الهاتف المسجّل، ثم كلمة مرور جديدة.                    |
| `4128:41387` | نسيت كلمة المرور · رقم الهاتف | main/state | أول خطوة في استعادة كلمة المرور: رقم الحساب ثم الرمز ثم كلمة مرور جديدة. |

#### MW-0.3 · قبول دعوة موظف (Accept staff invite)

Invitee opens SMS link → sees store (avatar + name), role, branch → creates password → logged in. Link valid 7 days or single use; expired → "الدعوة منتهية" (ask manager to resend).

Screens (2):

| Node         | Screen / state | Kind       | Spec caption                                                 |
| ------------ | -------------- | ---------- | ------------------------------------------------------------ |
| `4128:40188` | الدعوة منتهية  | error/edge | رابط دعوة الموظف صالح 7 أيام أو لمرة واحدة.                  |
| `4106:18165` | قبول دعوة موظف | main/state | يفتح الموظف رابط الدعوة، ويرى دوره وفرعه، ثم ينشئ كلمة مرور. |

#### MW-0.4 · طلب الانضمام (Store application, 8 steps + phone verification)

Header: "طلب انضمام المتجر — نراجع طلبك خلال يومَي عمل، ونبلغك بكل تحديث على الهاتف والبريد." Step bar: 1 السجل التجاري · 2 بيانات النشاط · 3 جواز المالك · 4 الفروع · 5 المستندات · 6 حساب التحويل · 7 إعدادات البيع · 8 المراجعة والإرسال. "8 خطوات قصيرة، ويمكنك الحفظ والإكمال لاحقاً من أي جهاز." Same fields as the mobile app. «حفظ» saves progress (resume from any device); **draft kept 30 days** («استكمال الطلب»).

- 0.1 Owner phone → 0.2 OTP (6 digits, 5 min, resend 45 s, 3 tries, voice-call fallback). Already-registered number → go to login.
- 1 Commercial register: photo of CR, **OCR autofill** ("مُلئت تلقائياً من صورة السجل", «أعد التصوير»), editable inputs (CR number, legal name, … — field labels in instances). Errors: unreadable image / OCR service down; **CR already linked to an existing store → blocked (no duplicates)**.
- 2 Business data: prefilled from CR ("مُلئت من السجل التجاري · راجعها"); inputs + a select (activity/category) + input.
- 3 Owner passport: OCR of passport page + **MRZ**; inputs + nationality select. Errors: unreadable; **expired passport → cannot continue until a valid one is uploaded**.
- 4 Branches: list of branch cards (Name, Address) + add branch; tag shows count.
- 5 Documents: document rows (upload each); upload failure on connection drop → step not lost, retry.
- 6 Transfer account: bank select + account/IBAN input + alert; **account verified with the bank via integration** («نتحقق من الحساب», can continue meanwhile); **bank reply: holder name doesn't match CR** → blocked.
- 7 Sales settings: order acceptance mode (radio cards: manual with deadline / automatic), **allowed installment durations** (checkboxes), **pickup methods** (checkboxes: branch pickup / store-driver delivery). "يمكنك تغيير هذه الإعدادات لكل فرع لاحقاً."
- 8 Review & submit: summary list cells (edit per step), checkbox; then 8.2 **independent consents** (checkboxes) + **6-digit SMS OTP confirms and submits**. "لا توقيع ولا عقود" (no e-signature/contract upload).
  Outcome: application to Tayser Ops (admin) review. Notifications: SMS + email on every status change.

Screens (24):

| Node          | Screen / state           | Kind        | Spec caption                                                                                 |
| ------------- | ------------------------ | ----------- | -------------------------------------------------------------------------------------------- |
| `4106:18277`  | 1 · السجل التجاري        | main/state  | الخطوة 1 من 8 في طلب الانضمام، بالحقول نفسها في التطبيق. «حفظ» يحفظ التقدّم للإكمال من أي جهاز. |
| `4258:151465` | 0.2 · رمز التأكيد        | dialog/menu | رمز من 6 أرقام صالح 5 دقائق، مع إعادة الإرسال بعد 45 ثانية.                                   |
| `4258:151402` | 0.1 · رقم الهاتف         | main/state  | الخطوة الأولى في طلب الانضمام: رقم هاتف المالك، ويصله رمز تأكيد.                               |
| `4106:18759`  | 4 · الفروع               | main/state  | الخطوة 4 من 8 في طلب الانضمام، بالحقول نفسها في التطبيق. «حفظ» يحفظ التقدّم للإكمال من أي جهاز. |
| `4106:18601`  | 3 · جواز المالك          | main/state  | الخطوة 3 من 8 في طلب الانضمام، بالحقول نفسها في التطبيق. «حفظ» يحفظ التقدّم للإكمال من أي جهاز. |
| `4106:18436`  | 2 · بيانات النشاط        | main/state  | الخطوة 2 من 8 في طلب الانضمام، بالحقول نفسها في التطبيق. «حفظ» يحفظ التقدّم للإكمال من أي جهاز. |
| `4106:19185`  | 7 · إعدادات البيع        | main/state  | الخطوة 7 من 8 في طلب الانضمام، بالحقول نفسها في التطبيق. «حفظ» يحفظ التقدّم للإكمال من أي جهاز. |
| `4106:19037`  | 6 · حساب التحويل         | main/state  | الخطوة 6 من 8 في طلب الانضمام، بالحقول نفسها في التطبيق. «حفظ» يحفظ التقدّم للإكمال من أي جهاز. |
| `4106:18882`  | 5 · المستندات            | main/state  | الخطوة 5 من 8 في طلب الانضمام، بالحقول نفسها في التطبيق. «حفظ» يحفظ التقدّم للإكمال من أي جهاز. |
| `4128:40240`  | الرقم مسجّل مسبقاً         | error/edge  | الرقم مرتبط بحساب متجر أو موظف: نوجهه للدخول بدل طلب جديد.                                   |
| `4107:16966`  | 8.2 · الموافقات والتأكيد | dialog/menu | بعد المراجعة: الموافقات المستقلة، ثم رمز SMS من 6 أرقام يؤكد الطلب ويرسله. لا توقيع ولا عقود.  |
| `4106:19344`  | 8 · المراجعة والإرسال     | main/state  | الخطوة 8 من 8 في طلب الانضمام، بالحقول نفسها في التطبيق. «حفظ» يحفظ التقدّم للإكمال من أي جهاز. |
| `4128:40573`  | 3 · تعذّرت قراءة الجواز   | error/edge  | فشل قراءة صفحة الجواز أو شريط القراءة الآلية.                                                 |
| `4128:40515`  | 1 · السجل مسجّل مسبقاً     | error/edge  | رقم السجل مرتبط بمتجر قائم: منع التكرار.                                                     |
| `4128:40298`  | 1 · تعذّرت قراءة السجل    | error/edge  | فشل القراءة الذكية للسجل (صورة غير واضحة أو خدمة القراءة لا تستجيب).                          |
| `4128:40741`  | 6 · نتحقق من الحساب      | error/edge  | التحقق من الحساب مع المصرف (تكامل). يمكن المتابعة أثناءه.                                    |
| `4128:40683`  | 5 · تعذّر رفع المستند     | offline     | انقطاع الاتصال أثناء الرفع: لا تضيع الخطوة.                                                    |
| `4128:40631`  | 3 · الجواز منتهي الصلاحية | error/edge  | الجواز منتهٍ: لا يمكن المتابعة حتى يُرفع جواز ساري.                                             |
| `4128:41136`  | 0.2 · الرمز غير صحيح     | error/edge  | رمز خاطئ أو منتهٍ (صالح 5 دقائق). بعد 3 محاولات يُطلب رمز جديد.                                 |
| `4128:41021`  | استكمال الطلب            | main/state  | العودة لطلب لم يكتمل: المسودة محفوظة 30 يوماً.                                                |
| `4128:40963`  | 6 · الحساب لا يطابق       | error/edge  | ردّ المصرف: اسم صاحب الحساب لا يطابق السجل.                                                    |
| `4107:18031`  | 3 · جواز المالك · 390    | responsive  |                                                                                              |
| `4107:17927`  | 3 · جواز المالك · 834    | responsive  | الخطوات على الأجهزة اللوحية: النموذج في المنتصف، وشريط الخطوات أعلاه.                          |
| `4128:41182`  | 0.2 · لم يصل الرمز       | error/edge  | تعذّر وصول الرسالة النصية (تكامل مزوّد الرسائل): إعادة إرسال أو مكالمة صوتية بالرمز.           |

#### MW-0.6 · حالة الطلب (Application status)

States: **قيد المراجعة** (expected reply date + next step, timeline; viewable from any device) → **نواقص** (missing items: exact docs + rejection reason per item, one button "complete") → **مرفوض** (clear reason, path to resubmit, data preserved) → **المتجر مفعّل** ("أهلاً بك في تيسير شوب — متجرك مفعّل ويظهر للزبائن بعد إضافة أول منتج"; CTA add products / invite team).

Screens (4):

| Node         | Screen / state            | Kind       | Spec caption                                                       |
| ------------ | ------------------------- | ---------- | ------------------------------------------------------------------ |
| `4107:17443` | الطلب مرفوض               | error/edge | سبب واضح وطريق للإعادة، وبقية البيانات محفوظة.                      |
| `4107:17205` | حالة الطلب · نواقص        | error/edge | المطلوب بالضبط وسبب الرفض، وزر واحد للإكمال.                        |
| `4107:17093` | حالة الطلب · قيد المراجعة | main/state | موعد الرد المتوقع والخطوة التالية، ويمكن متابعة الحالة من أي جهاز. |
| `4107:17540` | المتجر مفعّل               | success    | يمكن البيع من اليوم: إضافة المنتجات ودعوة الفريق.                  |

#### MW-0.5 · اتفاقية التاجر (Merchant agreement)

After Tayser approves: "تم قبول طلبك — بقي تأكيد الاتفاقية بالرمز، ثم يُفعَّل متجرك." Shows Tayser share **p**, how installments are transferred (bank → store monthly), how the share is paid (monthly invoice), checkbox, confirm with OTP → store activated.

Screens (1):

| Node         | Screen / state | Kind       | Spec caption                                                                   |
| ------------ | -------------- | ---------- | ------------------------------------------------------------------------------ |
| `4107:17318` | اتفاقية التاجر | main/state | بعد القبول: نسبة تيسير شوب (p) وطريقة تحويل الأقساط وسداد الحصة، والتأكيد برمز. |

---

### MW1 · الرئيسية والبيع (Home & in-store sale) — `4111:17867`

Stories: **GS0-01, GS0-03, GS4-02 (+GS4-01, GS4-03, GS4-04), GS6-01, GS6-03, GS6-04**.

#### MW-1.0 · الرئيسية (Home dashboard)

Data: KPI cards — **sales, new orders, ready orders, this month's installments**; **«يحتاج إجراء»** list with deadlines (alert style); **annual bar chart** (sales by month, legend rows); **today's orders** table. Branch context: owner can switch branch or "all branches" (menu «اختر الفرع»).
States: first-login **tour** (2 coachmarks: 1 explains "needs action" & acceptance deadline; 2 explains "؟" page help); **«شرح الصفحة»** help rail (3 guide steps + FAQ: "ماذا يحدث إن لم أقبل الطلب خلال 24 ساعة؟", "متى يحوّل المصرف الأقساط؟", "متى يظهر تعديل السعر للزبون؟", «أعد عرض الجولة»); **store pending activation** (4 activation steps checklist "2 من 4 · المراجعة خلال يومَي عمل"; products can be prepared; no orders until active); **offline** (sell & deliver disabled until reconnect, cached lists shown); **store suspended** («متجرك موقوف مؤقتاً»: reason + what to do; open orders and installments continue); **first day** (active, no orders: "ابدأ من هنا" steps); **loading skeleton** (no fake numbers); **seller** variant (no money).

Screens (11):

| Node         | Screen / state                | Kind        | Spec caption                                                                                                     |
| ------------ | ----------------------------- | ----------- | ---------------------------------------------------------------------------------------------------------------- |
| `4103:43398` | الرئيسية · جولة 1 من 2        | main/state  | أول دخول: الخطوة 1 تشرح «يحتاج إجراء» ومهلة القبول.                                                              |
| `4113:24957` | الرئيسية · البائع             | main/state  | البائع: دون أرقام مالية، الطلبات الجديدة والجاهزة للتسليم لفرعه فقط، مع البيع ومسح رمز الاستلام.                   |
| `4103:40202` | الرئيسية                      | main/state  | المؤشرات (المبيعات، الطلبات الجديدة، الجاهزة، أقساط الشهر)، و«يحتاج إجراء» بالمهلة، والرسم السنوي، وطلبات اليوم. |
| `4103:43629` | الرئيسية · جولة 2 من 2        | main/state  | الخطوة 2 تشرح زر «؟» لشرح أي صفحة.                                                                               |
| `4103:43547` | الرئيسية · شرح الصفحة         | main/state  | زر «؟» يفتح شرح الصفحة في 3 خطوات وأسئلة شائعة.                                                                  |
| `4103:43470` | الرئيسية · المتجر قيد التفعيل | main/state  | قبل التفعيل: خطوات التفعيل الأربع، وتجهيز المنتجات متاح، ولا طلبات حتى التفعيل.                                    |
| `4113:18031` | الرئيسية · بدون اتصال         | offline     | انقطاع الاتصال: البيع والتسليم متوقفان حتى عودة الاتصال.                                                           |
| `4113:17834` | الرئيسية · المتجر موقوف       | main/state  | الإيقاف المؤقت: السبب وما يمكن فعله، والطلبات المفتوحة والأقساط مستمرة.                                            |
| `4113:17639` | الرئيسية · أول يوم            | main/state  | متجر مفعّل دون طلبات: نافذة خطوات البداية فوق الرئيسية.                                                           |
| `4132:44158` | الرئيسية · جاري التحميل       | loading     | هيكل تحميل بشكل المحتوى، دون أرقام وهمية.                                                                        |
| `4132:43466` | الرئيسية · اختيار الفرع       | dialog/menu | المالك يبدّل الفرع المعروض أو يرى كل الفروع.                                                                      |

#### MW-1.3 · الإشعارات (Notifications panel)

Side panel from bell: notifications grouped by day (اليوم/أمس…); each opens its target. Empty state explains what will arrive.

Screens (2):

| Node         | Screen / state   | Kind       | Spec caption                                                    |
| ------------ | ---------------- | ---------- | --------------------------------------------------------------- |
| `4132:43732` | الإشعارات · فاضية | empty      | لا إشعارات بعد: لوحة جانبية توضح ما سيصل هنا.                    |
| `4113:17442` | الإشعارات         | side panel | لوحة جانبية من الجرس: الإشعارات حسب اليوم، وكل إشعار يفتح موضعه. |

#### MW-1.2 · بيع جديد (In-store sale on the web)

List page "جلسات البيع اليوم": KPIs **جلسات اليوم 8**, **أكّدها الزبون 5**, **بانتظار الزبون 2 (أُرسل الرمز)**, **انتهت صلاحيتها 1 (الرمز صالح 10 دقائق)**; table columns: status, customer, amount, next action; header "3 مفتوحة · 8 اليوم".
Flow: (1) Cart side panel — search or **barcode reader**, shows items **eligible for installments with stock**; empty cart state. (2) **Link customer** — segmented: **QR on screen scanned from customer app** / **customer phone** (sends link request to the customer app). (3) Availability check against bank → **within limit** ("ضمن متاح الزبون ✓ · القسط 375.00 د.ل شهرياً") → **waiting for customer** (customer picks plan in app and confirms with code). (4) **Customer confirmed** → order passes the check and is **accepted** directly; deliver with pickup code (MW-1.4).
Edge states: **customer not registered** (SMS signup link, nothing reserved); **customer pending activation** (cart saved on customer side, order sent automatically on activation); **over limit** ("القسط أكبر من متاح الزبون بـ 58.00 د.ل شهرياً" — difference only; suggest longer duration / cheaper product / **request limit increase** → MW-8.1 prefilled); **customer rejected** (no reservation, cart editable); **confirmation timeout 30 min** (order cancelled, stock returned); **bank unreachable during check** (not sent, cart saved); **cancel before customer confirms** (modal "إلغاء طلب سالم؟ — نُبلغ الزبون بالإلغاء في تطبيقه، ولا يُحجز المنتج. لا يمكن التراجع.").
Notifications: customer app push (link request, cancellation); SMS signup link for unregistered.

Screens (14):

| Node         | Screen / state          | Kind        | Spec caption                                                           |
| ------------ | ----------------------- | ----------- | ---------------------------------------------------------------------- |
| `4113:18474` | ربط الزبون              | main/state  | رمز QR على الشاشة يمسحه الزبون من تطبيقه، أو رقم الهاتف.               |
| `4113:18228` | بيع جديد · السلة        | side panel  | لوحة جانبية: بحث أو قارئ باركود، والمؤهل للتقسيط مع المخزون.           |
| `4103:43817` | بيع جديد                | main/state  | جلسات البيع في المتجر لليوم: الحالة، والزبون، والمبلغ، والإجراء التالي. |
| `4113:19198` | فوق متاح الزبون         | main/state  | يظهر الفرق فقط دون كشف المتاح، مع اقتراح مدة أطول أو منتج أرخص.        |
| `4113:18949` | بانتظار تأكيد الزبون    | dialog/menu | الطلب عند الزبون يختار الخطة ويؤكد برمز.                               |
| `4113:18709` | ربط الزبون · رقم الهاتف | error/edge  | يُرسل طلب الربط إلى تطبيق الزبون عند تعذّر المسح.                        |
| `4132:40167` | الزبون غير مسجّل         | main/state  | الرقم ليس لزبون في تيسير شوب: رابط تسجيل برسالة، ولا يُحجز شيء.          |
| `4113:19691` | الزبون أكّد              | main/state  | اجتاز الطلب الفحص وأصبح مقبولاً، والتسليم برمز الاستلام.                   |
| `4113:19447` | الزبون قيد التفعيل      | main/state  | حساب الزبون لم يُفعَّل: السلة محفوظة عنده والطلب يُرسل فور التفعيل.        |
| `4132:41696` | انتهت مهلة التأكيد      | error/edge  | 30 دقيقة دون تأكيد: يُلغى الطلب ويعود المنتج للمخزون.                   |
| `4132:41423` | الزبون رفض الطلب        | error/edge  | رفض الزبون من تطبيقه: لا حجز، وتعديل السلة متاح.                        |
| `4132:41170` | تعذّر الاتصال بالمصرف     | error/edge  | نظام المصرف لا يستجيب أثناء فحص المتاح: لا يُرسل الطلب، والسلة محفوظة.    |
| `4132:43922` | بيع جديد · السلة فاضية  | empty       | بداية البيع: السلة فارغة، والبحث أو مسح الباركود لإضافة منتج.           |
| `4132:41966` | إلغاء الطلب · تأكيد     | dialog/menu | إلغاء قبل تأكيد الزبون: يُبلَّغ الزبون، ولا تراجع.                         |

#### MW-1.4 · رمز الاستلام (Pickup code / handover)

Modal from any page (top-bar «سلّم برمز الاستلام»): enter code manually (OTP input) or via barcode/camera. Outcomes: **correct** → shows order + product to verify → confirm handover → **«تم التسليم»: installments start, bank transfers monthly** (plan activated at bank); **wrong** → remaining attempts; **3 wrong → locked 15 min on that order**; **code belongs to another branch's order** → transfer order to current branch then deliver; **camera unavailable** → manual entry always available; **delivery impossible after acceptance** (reason, customer notified to choose an alternative within 24 h; timeline).

Screens (8):

| Node         | Screen / state        | Kind       | Spec caption                                                        |
| ------------ | --------------------- | ---------- | ------------------------------------------------------------------- |
| `4113:20316` | الرمز غلط             | error/edge | الرمز غير مطابق مع عدد المحاولات المتبقية.                           |
| `4113:20116` | الرمز صحيح            | main/state | يظهر الطلب والمنتج للتأكد قبل التسليم.                              |
| `4113:19927` | رمز الاستلام · إدخال    | main/state | نافذة إدخال الرمز يدوياً أو بقارئ الباركود من أي صفحة.               |
| `4113:20896` | تعذّر التسليم          | error/edge | سبب تعذّر التسليم بعد القبول، ويُبلَّغ الزبون ليختار بديلاً خلال 24 ساعة.  |
| `4113:20696` | الرمز لطلب في فرع آخر | main/state | الطلب لفرع آخر: تحويله إلى الفرع الحالي ثم التسليم.                 |
| `4113:20506` | الرمز مقفول           | error/edge | بعد 3 محاولات خاطئة: قفل 15 دقيقة على الطلب.                         |
| `4132:43253` | تم التسليم            | success    | بعد إتمام التسليم: تبدأ الأقساط ويحوّل المصرف شهرياً.                  |
| `4132:42301` | الكاميرا غير متاحة    | main/state | المتصفح لا يسمح بالكاميرا أو لا توجد: الإدخال اليدوي للرمز متاح دائماً. |

---

### MW2 · المنتجات والباقات (Catalog & bundles) — `4118:22711`

Stories: **GS1-06, GS1-07, GS3-04, GS3-05**.

#### MW-2.0 · المنتجات (Product list)

KPI/filters: **الكل 214** (آخر تحديث 9:00 ص), **مسودات 6** (لم تُنشر بعد), **غير متاحة للتقسيط 3** (كاش فقط), **قاربت على النفاد 7** (أقل من 3 قطع), **منشورة 198** (من 214 منتجاً). Search by name or SKU. Table with checkbox selection: bulk **price edit**, **hide**; stock column = **available after reserved**. Row → quick-edit side panel (per variant: cash price, stock qty, status متوفر/خالص — e.g. 512GB·أسود 4,900; 256GB·أسود 4,500; 128GB·أخضر 4,200 خالص) with name, old price, price, installment preview.
States: empty store (add manually or Excel + **publishing conditions**: images ≥1; price in LYD incl. tax; allowed categories per Tayser policy; item must physically exist; no selling unavailable items); loading; **price updated** (new price live immediately; **already-sent orders keep their price**); **price warning when change > 30%** (confirm, not blocking); filters out/low stock (edit qty inline), drafts, archived (12; restore from row); no results ("آيفون 15 برو · 0 نتائج": edit search/clear filters/add product); offline; before store activation (prepare now, visible after activation); seller read-only.

Screens (13):

| Node          | Screen / state              | Kind       | Spec caption                                                                        |
| ------------- | --------------------------- | ---------- | ----------------------------------------------------------------------------------- |
| `4103:41479`  | المنتجات · فاضية            | empty      | متجر بلا منتجات: إضافة يدوية أو ملف Excel، وشروط النشر.                              |
| `4234:56383`  | المنتجات · جاري التحميل     | loading    | هيكل مؤقت بشكل الصفحة أثناء التحميل.                                                |
| `4103:41324`  | المنتجات                    | main/state | جدول المنتجات: الفلترة، التعديل الجماعي للسعر، الإخفاء، والمخزون المتاح بعد المحجوز. |
| `4119:25763`  | المنتجات · تعديل سريع       | side panel | لوحة جانبية: السعر والمخزون لكل خيار دون مغادرة الجدول.                             |
| `4103:43242`  | المنتجات · تم تعديل السعر   | success    | السعر الجديد يظهر فوراً، والطلبات المرسلة تبقى بسعرها.                               |
| `4103:43087`  | المنتجات · تنبيه سعر        | main/state | تغيير كبير في السعر (أكثر من ⁦30%⁩): تنبيه للتأكد، دون إيقاف النشر.                   |
| `4134:49853`  | المنتجات · نفد وقارب        | main/state | فلتر المخزون: ما نفد أو بقي منه أقل من 3، مع تعديل الكمية من السطر.                 |
| `4134:49222`  | المنتجات · مسودات           | main/state | فلتر المسودات: منتجات لم تُنشر بعد، تُكمل ثم تُنشر.                                    |
| `4234:128064` | بدون اتصال                  | offline    | بدون اتصال: ما يُعرض، وما لا يمكن فعله حتى يعود الاتصال.                               |
| `4134:51754`  | المنتجات · قبل تفعيل المتجر | main/state | المتجر قيد التفعيل: تُجهّز المنتجات الآن وتظهر للزبائن بعد التفعيل.                    |
| `4134:51115`  | المنتجات · لا نتائج          | empty      | بحث بلا نتائج: اقتراح تعديل البحث أو إزالة الفلاتر أو إضافة المنتج.                   |
| `4134:50484`  | المنتجات · مؤرشف            | main/state | المنتجات المؤرشفة: لا تظهر للزبائن، وتُستعاد من السطر.                                |
| `4134:52390`  | المنتجات · البائع           | main/state | البائع يرى المنتجات والمخزون للبيع فقط؛ الإضافة والتعديل للمالك ومدير الفرع.         |

#### MW-2.1 · تعديل منتج (Edit product)

Side panel/page "تعديل منتج — سامسونج Galaxy A55 · SM-A556": name, category select, price, alert, **stock per branch table (updates instantly)** with per-branch availability toggle, files/images, "آخر تعديل: نبيل الككلي · اليوم 9:00 ص" (audit).
Sub-panels: **أسعار إضافية** — cash price, compare-at (before discount), **cost price**, delivery fee, **allowed installment durations for this product** (checkboxes); **الخيارات والمخزون** — variants (color, capacity tags) each with price & stock, plus specs.
Rules: **price change with open orders** → "السعر الجديد للطلبات الجديدة فقط — لهذا المنتج طلبان قائمان يبقى سعرهما كما هو"; **archive instead of delete** ("يختفي من المتجر فوراً، وتكمل الطلبات القائمة بسعرها. تستعيده متى شئت من تبويب «مؤرشف»").

Screens (5):

| Node         | Screen / state            | Kind        | Spec caption                                                                |
| ------------ | ------------------------- | ----------- | --------------------------------------------------------------------------- |
| `4119:26168` | أسعار إضافية              | side panel  | لوحة جانبية: الكاش، والسعر قبل التخفيض، والتكلفة، والتوصيل، والمدد.         |
| `4119:25967` | الخيارات والمخزون         | side panel  | لوحة جانبية: الخيارات (اللون والسعة) لكل منها سعر ومخزون، والمواصفات.       |
| `4103:41129` | تعديل منتج                | main/state  | تعديل الاسم والسعر والمخزون لكل فرع، مع تنبيه الطلبات المرسلة بالسعر القديم. |
| `4133:44881` | تعديل السعر · طلبات قائمة | main/state  | تغيير سعر منتج عليه طلبات: القائمة مقفلة بسعرها، والجديد للطلبات الجديدة.   |
| `4133:44594` | أرشفة المنتج · تأكيد      | dialog/menu | أرشفة بدل الحذف: يختفي المنتج، والطلبات القائمة تكمل.                       |

#### MW-2.2 · منتج جديد (New product)

Single page: images (≥1, white background preferred), name, category, condition checks, price & stock (table per branch/variant), collapsible optional sections (variants; extra prices: cash, compare-at, cost, delivery; details: description, specs). "يُنشر فوراً، ويمكنك التعديل لاحقاً". **Pre-publish review modal**: conditions + customer price + installments preview. **Category not eligible for installments** → cash-only (only if cash is enabled by Tayser) with reason.

Screens (3):

| Node         | Screen / state            | Kind       | Spec caption                                                             |
| ------------ | ------------------------- | ---------- | ------------------------------------------------------------------------ |
| `4119:26537` | قبل النشر · فئة غير متاحة | main/state | فئة خارج التقسيط: كاش فقط إن كان مفعّلاً، والسبب واضح.                      |
| `4119:26344` | قبل النشر                 | main/state | نافذة مراجعة سريعة قبل النشر: الشروط، وسعر الزبون والأقساط.               |
| `4103:42271` | منتج جديد                 | main/state | الحقول الأساسية في صفحة واحدة، ومعاينة سعر الزبون والقسط، والنشر المباشر. |

#### MW-2.3 · استيراد منتجات (Excel import)

Modal: download template, upload file, explains what updates (names, prices, quantities). Processing ("can continue in background"). Result page KPIs: **صفوف الملف 120 · جاهزة 112 · فيها أخطاء 8 · منتجات جديدة 37 · تحديث سعر/مخزون 75**; error table by row with fix + downloadable corrected file; successful rows published. Matching of existing products **by name**. Invalid file (not Excel / columns changed) → nothing imported. All rows bad → nothing changes.

Screens (7):

| Node         | Screen / state                 | Kind       | Spec caption                                                                  |
| ------------ | ------------------------------ | ---------- | ----------------------------------------------------------------------------- |
| `4133:45886` | رفع الملف                      | main/state | نافذة الاستيراد: تحميل القالب، ورفع الملف، وما يُحدَّث (الأسماء والأسعار والكميات). |
| `4119:26732` | نتيجة الاستيراد                 | success    | نتيجة الاستيراد: الناجح يُنشر، والأخطاء بالسطر مع ملف للتصحيح.                   |
| `4103:41515` | استيراد منتجات                 | main/state | رفع ملف Excel: منتجات جديدة وتحديث أسعار وكميات، مع جدول الأخطاء والحلول.      |
| `4133:46720` | نتيجة الاستيراد · تمت كلها      | success    | كل الأسطر سليمة: إضافة الجديد وتحديث الموجود بالاسم.                            |
| `4133:46448` | الملف غير صالح                 | error/edge | ملف ليس Excel أو أعمدته تغيّرت: لا يُستورد شيء.                                  |
| `4133:46166` | جاري الاستيراد                  | main/state | قراءة الملف والتحقق من كل سطر؛ يمكن المتابعة في الخلفية.                      |
| `4133:47002` | نتيجة الاستيراد · لم يُستورد شيء | success    | كل الأسطر فيها أخطاء: لا يتغير شيء في المتجر.                                   |

#### MW-2.4 · الباقات (Bundles)

Side panel list of bundles with status; **max 3 active bundles**. New/edit bundle: name, **2–5 products**, your price (amount field), installment preview, duration select, active toggle. Stop bundle confirm ("تختفي من العروض فوراً، وتكمل الطلبات القائمة بسعرها"); **auto-stopped when a contained product runs out** (+ notification) until restocked; editing price applies to new orders only; at limit → stop one first.

Screens (7):

| Node         | Screen / state          | Kind        | Spec caption                                                               |
| ------------ | ----------------------- | ----------- | -------------------------------------------------------------------------- |
| `4119:27269` | الباقات · بلغت الحد     | main/state  | 3 باقات نشطة: أوقف واحدة لإنشاء أخرى.                                       |
| `4119:27082` | باقة جديدة              | side panel  | لوحة جانبية: اسم الباقة، والمنتجات من 2 إلى 5، وسعرك، ومعاينة القسط.       |
| `4119:26914` | الباقات · فاضية         | empty       | لا باقات بعد: شرح وزر إنشاء، والحد 3 باقات نشطة.                            |
| `4133:43962` | إيقاف الباقة · تأكيد    | dialog/menu | إيقاف باقة نشطة: تختفي من العروض، والطلبات القائمة تكمل.                   |
| `4133:43691` | الباقات · توقفت تلقائياً | main/state  | نفد منتج داخل باقة: تتوقف تلقائياً حتى يتوفر، ويصل إشعار.                   |
| `4133:42701` | الباقات                 | side panel  | لوحة جانبية: باقات المتجر وحالتها، وإيقاف أو تعديل كل باقة. الحد 3 نشطة.   |
| `4133:44307` | تعديل باقة              | side panel  | لوحة جانبية: تعديل باقة قائمة مع الإيقاف؛ السعر الجديد للطلبات الجديدة فقط. |

---

### MW3 · الطلبات (Orders) — `4147:36087`

Stories: **GS5-01, GS5-02, GS5-03, GS5-04, GS5-05, GS5-06, GS5-07, GS3-01, GS3-03, GS3-04**.

#### MW-3.0 · الطلبات (Orders list)

KPI/filters: **جديدة 3 (بانتظار ردك)**, **قيد التجهيز/مقبولة 2**, **جاهزة 1 (للتسليم برمز الاستلام)**, **مسلّمة 46 (هذا الشهر)**; extra filter **ملغاة** ("3 ملغاة هذا الأسبوع", with reason). Search by order # or customer name. New first with countdown. Columns (instances; inferred): order #, customer, items, plan/amount, source (app / in-store), branch, deadline, status.
States: auto-accept ON banner (orders accepted instantly, start in «قيد التجهيز»); **deadline approaching (< 2 h)** warning before auto-reject; empty; no results; loading; offline.

Screens (11):

| Node          | Screen / state            | Kind       | Spec caption                                                           |
| ------------- | ------------------------- | ---------- | ---------------------------------------------------------------------- |
| `4147:61367`  | الطلبات · قيد التجهيز     | main/state | المقبولة (يدوياً أو تلقائياً) حتى تُعلَّم «جاهز».                           |
| `4234:68423`  | الطلبات · جاري التحميل    | loading    | هيكل مؤقت بشكل الصفحة أثناء التحميل.                                   |
| `4147:60894`  | الطلبات                   | side panel | جدول الطلبات: الجديدة أولاً مع المهلة، والقرار والتفاصيل في لوحة جانبية. |
| `4147:62786`  | الطلبات · ملغاة           | error/edge | المرفوضة والملغاة مع السبب.                                            |
| `4147:62313`  | الطلبات · مسلّمة           | main/state | المسلّمة هذا الشهر وحالة الأقساط.                                        |
| `4147:61840`  | الطلبات · جاهزة           | main/state | جاهزة للتسليم برمز الاستلام أو مع السائق (M4).                           |
| `4147:64281`  | الطلبات · القبول التلقائي | main/state | القبول التلقائي مفعّل: الطلبات تُقبل فوراً وتبدأ في «قيد التجهيز».        |
| `4147:63259`  | الطلبات · فاضية           | empty      | لا طلبات جديدة: ما الذي يجلب الطلبات.                                   |
| `4234:128343` | بدون اتصال                | offline    | بدون اتصال: ما يُعرض، وما لا يمكن فعله حتى يعود الاتصال.                  |
| `4147:65240`  | الطلبات · لا نتائج         | empty      | بحث بلا نتائج برقم الطلب أو اسم الزبون.                                 |
| `4147:64759`  | الطلبات · مهلة تقترب      | error/edge | طلب تنتهي مهلته خلال ساعتين: تنبيه قبل الرفض التلقائي.                  |

#### MW-3.1 · تفاصيل الطلب (Order side panel)

Content: order id, status tag, product cards with **locked price**, plan (e.g. 12 × 375.00), deadline, **your net** (store revenue after Tayser share — hidden for seller), timeline; decision bar at bottom. Variants: new; preparing; ready; **cash order** (pay on delivery, no installments); **split order from two stores** (show this store's part only); seller view.

Screens (6):

| Node         | Screen / state        | Kind       | Spec caption                                                                          |
| ------------ | --------------------- | ---------- | ------------------------------------------------------------------------------------- |
| `4148:54817` | تفاصيل · طلب من محلين | main/state | جزء المتجر فقط من طلب من متجرين.                                                      |
| `4148:54499` | تفاصيل · طلب كاش      | main/state | طلب كاش: الدفع عند الاستلام، ولا أقساط.                                                  |
| `4148:53626` | تفاصيل · جديد         | side panel | لوحة جانبية: المنتجات بسعرها المقفل، والخطة، والمهلة، وصافيك؛ والقرار من أسفل اللوحة. |
| `4148:55765` | تفاصيل · البائع       | main/state | البائع: بلا حصة تيسير شوب ولا صافي.                                                     |
| `4148:55450` | تفاصيل · جاهز         | main/state | جاهز للتسليم برمز الاستلام (M4).                                                        |
| `4148:55135` | تفاصيل · قيد التجهيز  | main/state | بعد القبول: التجهيز ثم «جاهز».                                                        |

#### MW-3.2 · تأكيد التوفر / القرار (Accept / reject)

- **Confirm availability** modal: per-item availability, "نحجز المنتجات من مخزون فرع قرجي ونُبلغ الزبون بالقبول، ويبدأ التجهيز" → **accepted**: stock reserved, customer notified, **installment locked at bank** (GS5-01).
- **Partial reject**: pick item(s) → "نرفض المنتج المختار ونقبل الباقي. يُعاد حساب قسط الزبون، ويمكنه إلغاء الطلب كاملاً خلال 24 ساعة." → customer gets new installment.
- **Full reject**: choose reason (menu «لماذا ترفض الطلب؟», options not extracted) → confirm "نُبلغ الزبون بالسبب، ويعود له المتاح فوراً، ويُلغى حجز المنتجات. لا يمكن التراجع." → customer's limit restored; customer may switch store.

Screens (7):

| Node         | Screen / state  | Kind        | Spec caption                              |
| ------------ | --------------- | ----------- | ----------------------------------------- |
| `4148:57669` | سبب الرفض       | error/edge  | اختيار سبب الرفض؛ يصل للزبون.             |
| `4148:57413` | تم قبول الطلب   | success     | بعد القبول: حجز المخزون وإبلاغ الزبون.     |
| `4148:56632` | تأكيد التوفر    | dialog/menu | نافذة قبل القبول: توفر كل منتج وحجزه.     |
| `4148:58392` | تم الرفض الجزئي | error/edge  | القبول الجزئي وصل للزبون مع القسط الجديد. |
| `4148:58152` | رفض جزئي        | error/edge  | رفض منتج وقبول الباقي مع القسط الجديد.    |
| `4148:57912` | تأكيد الرفض     | error/edge  | تأكيد الرفض الكلي مع السبب.               |
| `4148:59189` | تم رفض الطلب    | error/edge  | بعد الرفض: السبب وصل وعاد المتاح.         |

#### MW-3.3 · جاهز (Mark ready)

Confirm "الطلب جاهز؟ — نُبلغ الزبون أن طلبه جاهز، وينتقل إلى «جاهزة» للتسليم أو تعيين سائق. تأكد من فحص المنتج وتغليفه."

Screens (1):

| Node         | Screen / state | Kind        | Spec caption       |
| ------------ | -------------- | ----------- | ------------------ |
| `4148:59436` | جاهز · تأكيد   | dialog/menu | تعليم الطلب جاهزاً. |

#### MW-3.4 · قبل القبول (Things that change before acceptance)

- **Auto-rejected** — no reply in 24 h; customer notified; Tayser sees cause.
- **Customer cancelled** before preparation.
- **Customer limit changed** — show difference only; order on hold.
- **Out of stock before acceptance** — transfer to another branch or reject → «تم تحويل الطلب» (e.g., to فرع الظهرة).
- **Bank not responding** — plan pinning failed; **deadline paused**; retry.

Screens (6):

| Node         | Screen / state                | Kind       | Spec caption                                   |
| ------------ | ----------------------------- | ---------- | ---------------------------------------------- |
| `4148:60713` | المتاح تغيّر                   | main/state | تغيّر متاح الزبون: الفرق فقط، والطلب معلّق.      |
| `4148:60463` | ألغاه الزبون                  | main/state | الزبون ألغى قبل التجهيز.                       |
| `4148:59672` | رُفض تلقائياً · انتهت المهلة    | error/edge | لم يُرد خلال 24 ساعة: رفض تلقائي.                |
| `4148:61469` | تعذّر القبول · المصرف لا يستجيب | error/edge | تكامل المصرف: تثبيت الخطة فشل، والمهلة متوقفة. |
| `4148:61219` | تم تحويل الطلب                | success    | بعد التحويل لفرع الظهرة.                       |
| `4148:60963` | المنتج نفد قبل القبول         | error/edge | نفاد المخزون: تحويل لفرع آخر أو رفض.           |

---

### MW4 · التسليم والسائقين (Delivery & drivers) — `4158:44348`

Stories: **GS6-01, GS6-02, GS6-03, GS6-04, GS6-05, GS1-06**.

#### MW-4.0 · التسليم (Delivery board)

KPI/filters: **في الفرع 1 (استلام برمز الزبون)**, **مع السائقين 1 (في الطريق الآن)**, **بانتظار الكاش 1 (من السائقين)**, **بانتظار سائق 1 (عيّن سائقاً من الجدول)**; "4 للتسليم"; search by order #, customer or driver. Empty, loading, offline.

Screens (5):

| Node          | Screen / state         | Kind       | Spec caption                                                                      |
| ------------- | ---------------------- | ---------- | --------------------------------------------------------------------------------- |
| `4234:79389`  | التسليم · جاري التحميل | loading    | هيكل مؤقت بشكل الصفحة أثناء التحميل.                                              |
| `4258:150913` | التسليم · فاضية        | empty      | لا طلبات جاهزة للتسليم الآن: متى تظهر هنا.                                          |
| `4158:66976`  | التسليم                | main/state | جدول التسليم: الجاهزة للتوصيل أو في الفرع، والسائق المعيّن، وما ينتظر استلام الكاش. |
| `4234:128592` | بدون اتصال             | offline    | بدون اتصال: ما يُعرض، وما لا يمكن فعله حتى يعود الاتصال.                             |
| `4158:67473`  | التسليم · بانتظار سائق | main/state | فلتر «بانتظار سائق»: الطلبات التي تحتاج تعيين سائق.                               |

#### MW-4.1 · تفاصيل التسليم / تعيين سائق

- Ready delivery order w/o driver → **assign driver** modal: active drivers with current load; "نرسل للسائق رسالة نصية برقم الطلب والعنوان وهاتف الزبون" (e.g., "توصيل إلى الظهرة · تلفزيون TCL 55") → «تم التعيين» status **مع السائق**.
- No active drivers → add a driver or convert to branch pickup.
- SMS to driver failed (integration) → assignment kept; resend or call.
- With driver → enter **code relayed by driver** ("الرمز من السائق") → delivered; for cash orders cash collection remains pending.

Screens (8):

| Node         | Screen / state            | Kind       | Spec caption                                                                             |
| ------------ | ------------------------- | ---------- | ---------------------------------------------------------------------------------------- |
| `4159:62234` | رمز الاستلام · من السائق    | main/state | نافذة إدخال رمز الزبون الذي يقرؤه السائق عند الباب.                                      |
| `4159:61919` | تفاصيل · مع السائق        | error/edge | الطلب مع السائق: إدخال الرمز الذي يبلّغه السائق، أو تعذّر التوصيل.                         |
| `4159:61170` | تفاصيل · بانتظار سائق     | side panel | لوحة جانبية: طلب توصيل جاهز بلا سائق، والتعيين من هنا.                                    |
| `4160:66965` | تعيين سائق · لا سائقين     | main/state | لا سائقين نشطين: إضافة سائق أولاً، أو تحويل الطلب لاستلام من الفرع.                           |
| `4160:66271` | تعيين سائق                | main/state | اختيار سائق نشط للطلب، مع عدد ما معه الآن. نرسل له رسالة نصية بالتفاصيل (لا تطبيق للسائق). |
| `4159:62415` | تم التسليم · مع السائق    | success    | تأكيد التسليم؛ وفي الكاش يبقى استلام المبلغ من السائق.                                    |
| `4160:67393` | تعذّر إرسال الرسالة للسائق | error/edge | تكامل الرسائل: التعيين تم لكن الرسالة لم تصل؛ إعادة الإرسال أو الاتصال بالسائق.            |
| `4160:67142` | تم تعيين السائق           | success    | بعد التعيين: الطلب «مع السائق» ووصلت للسائق رسالة نصية.                                  |

#### MW-4.2 · تعذّر التوصيل (Failed delivery)

Reason menu (logged + sent to customer; options not extracted) → reschedule (choose second-attempt slot or let customer choose) → back to «بانتظار سائق». **After 2 failed attempts → returns to branch; customer has 3 days to pick up.**

Screens (4):

| Node         | Screen / state       | Kind       | Spec caption                             |
| ------------ | -------------------- | ---------- | ---------------------------------------- |
| `4159:63583` | تمت إعادة الجدولة    | success    | يعود الطلب «بانتظار سائق».               |
| `4159:63344` | إعادة الجدولة        | main/state | موعد المحاولة الثانية أو يختاره الزبون.  |
| `4159:62671` | تعذّر التوصيل · السبب | error/edge | سبب تعذّر التوصيل؛ يُسجَّل ويصل للزبون.      |
| `4159:63833` | تعذّر التوصيل مرتين   | error/edge | بعد محاولتين: يعود للفرع، 3 أيام للاستلام. |

#### MW-4.3 · استلام الكاش (Cash handover from driver)

Cash order delivered but cash not received → confirm "استلام الكاش من فرج — عُدّ المبلغ أمام السائق. إن كان أقل من المطلوب اختر «المبلغ مختلف» ليُسجَّل الفرق عليه." → completed, or **discrepancy recorded against driver** (settled in MW-4.4).

Screens (4):

| Node         | Screen / state         | Kind        | Spec caption                               |
| ------------ | ---------------------- | ----------- | ------------------------------------------ |
| `4159:65068` | تم استلام الكاش         | success     | اكتمل طلب الكاش.                           |
| `4159:64398` | استلام الكاش · تأكيد    | dialog/menu | تسجيل استلام المبلغ أو الإبلاغ عن فرق.        |
| `4159:64083` | تفاصيل · بانتظار الكاش | main/state  | طلب كاش سُلّم ولم يُستلم مبلغه من السائق بعد. |
| `4159:65318` | فرق في الكاش           | main/state  | فرق يُسجَّل على السائق ويُسوّى من «السائقون».   |

#### MW-4.4 · السائقون (Drivers registry)

KPIs: **نشطون 3 (يمكن التعيين لهم)**, **معهم طلبات الآن 1 (في الطريق)**, **موقوفون 1 (لا يُعيَّن لهم)**, **كاش بعهدتهم 6,050 د.ل لم يُسلَّم للفرع**; "4 سائقين"; search by name/phone.
Add/edit driver side panel: **name + phone (required)**, branch (select), vehicle (optional). "للتنظيم فقط: لا ينشئ حساباً ولا تطبيقاً للسائق. نستخدم الرقم لإرسال تفاصيل الطلبات برسالة نصية." **Duplicate phone not allowed.** Edits don't affect assigned orders.
Driver details: data, today's orders, cash in custody, **settle cash difference** (menu: handed over / deducted by agreement; saved to **audit log with your name**). **Suspend driver** → not assignable; current order back to «بانتظار سائق»; cash stays in his custody until handed over.

Screens (8):

| Node          | Screen / state          | Kind        | Spec caption                                                                                 |
| ------------- | ----------------------- | ----------- | -------------------------------------------------------------------------------------------- |
| `4160:67650`  | إضافة سائق              | side panel  | لوحة جانبية: الاسم والهاتف (إلزامي)، والفرع، والمركبة (اختياري).                              |
| `4158:68453`  | السائقون · فاضية        | empty       | لا سائقين بعد: إضافة أول سائق ليُعيَّن لطلبات التوصيل.                                           |
| `4158:67962`  | السائقون                | main/state  | سجل سائقي المتجر للتنظيم فقط: الهاتف والمركبة، وما معه اليوم، والكاش بعهدته. لا تطبيق للسائق. |
| `4160:68685`  | تفاصيل سائق             | side panel  | لوحة جانبية: بيانات السائق، وطلباته اليوم، والكاش بعهدته وتسوية الفروق.                      |
| `4160:68375`  | إضافة سائق · الرقم مسجّل | main/state  | رقم مكرر: لا يُسمح بسائقين برقم واحد.                                                          |
| `4165:167414` | تعديل سائق              | main/state  | تعديل بيانات سائق مسجّل: الاسم والهاتف والفرع والمركبة. لا يؤثر على الطلبات المسندة له.         |
| `4160:69136`  | تسوية فرق الكاش         | main/state  | تسوية فرق مسجّل على السائق (سلّمه أو خُصم بالاتفاق)، ويُسجَّل في السجل.                             |
| `4160:68954`  | إيقاف سائق · تأكيد      | dialog/menu | إيقاف سائق معه طلبات: تعود طلباته «بانتظار سائق» لتُعيَّن لغيره.                                |

---

### MW5 · الاستبدال (Exchanges) — `4168:58894`

Stories: **GS10-01, GS10-02, GS10-03**.

#### MW-5.0 · الاستبدال (Exchange list)

KPI/filters: **جديدة 2 (ردّ خلال يومَي عمل)**, **قيد الفحص 1 (المنتج في الفرع)**, **تم الاستبدال 1 (هذا الشهر)**, **مرفوضة 1 (هذا الشهر)**. New first with response deadline. Empty, loading, offline.

Screens (7):

| Node          | Screen / state          | Kind       | Spec caption                                                             |
| ------------- | ----------------------- | ---------- | ------------------------------------------------------------------------ |
| `4168:80370`  | الاستبدال · قيد الفحص    | main/state | منتجات في الفرع تنتظر نتيجة الفحص.                                       |
| `4234:86925`  | الاستبدال · جاري التحميل | loading    | هيكل مؤقت بشكل الصفحة أثناء التحميل.                                     |
| `4168:79883`  | الاستبدال                | side panel | جدول طلبات الاستبدال: الجديدة أولاً مع مهلة الرد، والتفاصيل في لوحة جانبية. |
| `4168:81837`  | الاستبدال · فاضية        | empty      | لا طلبات استبدال.                                                         |
| `4168:81348`  | الاستبدال · مرفوضة       | error/edge | طلبات رُفضت بسبب واضح.                                                    |
| `4168:80859`  | الاستبدال · مكتملة       | error/edge | طلبات انتهت بتسليم البديل.                                               |
| `4234:128841` | بدون اتصال              | offline    | بدون اتصال: ما يُعرض، وما لا يمكن فعله حتى يعود الاتصال.                    |

#### MW-5.1 · تفاصيل (Exchange side panel)

EX-2041: defect description + **customer photos**, remaining time (exchange window **7 days from delivery**), decision. Variants: in inspection (replace or reject); replacement ready (reserved, delivered by pickup code).

Screens (3):

| Node         | Screen / state       | Kind       | Spec caption                                              |
| ------------ | -------------------- | ---------- | --------------------------------------------------------- |
| `4169:72444` | تفاصيل · البديل جاهز | main/state | البديل محجوز ويُسلَّم برمز الاستلام.                           |
| `4169:72129` | تفاصيل · قيد الفحص   | error/edge | نتيجة الفحص: استبدال أو رفض بسبب.                         |
| `4169:71272` | تفاصيل · جديد        | side panel | لوحة جانبية: العيب وصور الزبون، والمدة المتبقية، والقرار. |

#### MW-5.2 · قبول للفحص / الرفض

Accept for inspection → choose **how the product reaches inspection** (menu; e.g., customer brings to branch / driver pickup — not extracted) → customer notified; **inspection window 2 business days**. Reject → reason menu → confirm with **inspection photos**: "نُبلغ الزبون بالسبب وصور الفحص، ويُعاد له المنتج كما هو. يمكنه الاعتراض لدى دعم تيسير شوب خلال 48 ساعة."

Screens (4):

| Node         | Screen / state            | Kind        | Spec caption                       |
| ------------ | ------------------------- | ----------- | ---------------------------------- |
| `4169:73787` | سبب الرفض                 | error/edge  | سبب رفض الاستبدال.                  |
| `4169:73537` | تم قبول الطلب للفحص       | success     | أُبلغ الزبون، ومهلة الفحص يومَا عمل. |
| `4169:72756` | قبول للفحص · طريقة الاستلام | dialog/menu | كيف يصل المنتج للفحص.              |
| `4169:74026` | تأكيد الرفض               | error/edge  | تأكيد الرفض مع صور الفحص.          |

#### MW-5.3 · تأكيد الاستبدال

"نحجز تلفزيوناً جديداً من المنتج نفسه من المخزون، ونُبلغ الزبون. **القسط لا يتغير**، ويبقى المعيب لديك." → replacement delivered (pickup code).

Screens (2):

| Node         | Screen / state | Kind        | Spec caption              |
| ------------ | -------------- | ----------- | ------------------------- |
| `4169:74498` | تم الاستبدال    | success     | سُلّم البديل والقسط كما هو. |
| `4169:74262` | تأكيد الاستبدال | dialog/menu | حجز بديل من المنتج نفسه.  |

#### MW-5.4 · حالات خاصة

- **No replacement in stock** → transfer from another branch or order from supplier.
- **Request outside 7-day window** → goodwill acceptance or manufacturer/agent warranty.
- **Store didn't respond in time** → escalated to Tayser support.
- **Customer disputes rejection** → Tayser support/arbitration reviews; store attaches inspection photos; decision final, all notified.
- **Server error sending decision** → decision saved locally, retry.

Screens (5):

| Node          | Screen / state         | Kind       | Spec caption                                   |
| ------------- | ---------------------- | ---------- | ---------------------------------------------- |
| `4169:76088`  | لا يتوفر بديل           | main/state | تحويل من فرع آخر أو طلب من المورد.             |
| `4169:75290`  | طلب خارج مدة الاستبدال  | main/state | بعد 7 أيام: قبول ودي أو ضمان الوكيل.           |
| `4234:130072` | تعذّر إرسال القرار      | error/edge | خطأ في الخادم: القرار محفوظ مع إعادة المحاولة. |
| `4169:76600`  | انتهت مهلة الرد        | error/edge | أُحيل الطلب للدعم.                              |
| `4169:76344`  | اعترض الزبون على الرفض | error/edge | مراجعة الدعم وإرفاق صور الفحص.                 |

---

### MW6 · الأقساط والتحصيل (Installments & collection) — `4176:57004`

Stories: **GS7-01, GS7-02, GS7-03, GS7-05, GS8-01, GS8-02, GS11-02, GS14-01**.
Context: bank deducts installments from salaries on **day 25**, retry on **day 28**; partial deduction counts as failed; failed installment moves to the **end of the plan** (plan extends 1 month) or marked paid if paid; 3 failures → Tayser flag (store not involved).

#### MW-6.0 · الأقساط (This month's installments)

KPIs: **متوقعة 46,320 (124 قسطاً)**, **محصّلة 44,865 (120 قسطاً)**, **محاولة ثانية 1,095 (3 أقساط)**, **نُقلت لآخر الخطة 360 (قسط واحد)**. Ordering: needs follow-up first (failed, salary moved, moved-to-end), then collected. Search by order # / customer. States: loading; empty ("starts after first installment delivery"); offline; **stale data** (bank integration failed to refresh results; shows last saved + badge).

Screens (6):

| Node          | Screen / state            | Kind       | Spec caption                                                        |
| ------------- | ------------------------- | ---------- | ------------------------------------------------------------------- |
| `4176:80427`  | الأقساط · المحصّلة          | main/state | فلتر المحصّلة هذا الشهر.                                             |
| `4234:91799`  | الأقساط · جاري التحميل     | loading    | هيكل مؤقت بشكل الصفحة أثناء التحميل.                                |
| `4176:79935`  | الأقساط                    | main/state | أقساط الشهر: ما يحتاج متابعة أولاً (فشل، نقل مرتب، منقول)، ثم المحصّل. |
| `4234:129090` | بدون اتصال                | offline    | بدون اتصال: ما يُعرض، وما لا يمكن فعله حتى يعود الاتصال.               |
| `4176:81415`  | الأقساط · بيانات غير محدّثة | error/edge | تكامل المصرف: تعذّر تحديث نتائج الخصم، ونعرض آخر بيانات محفوظة.      |
| `4176:80920`  | الأقساط · فاضية            | empty      | لا أقساط بعد: تبدأ بعد أول تسليم بالتقسيط.                           |

#### MW-6.2 · أقساط زبون (Customer schedule side panel)

"سالم و. · TS-10482": installment schedule list (month, amount, status) **without salary or available limit**. Variants: **installment moved to end** (plan +1 month, e.g. "نوري ح. · TS-10431"); **customer moved salary to another bank** (no new purchases; bank follows up; "عادل ك. · TS-10455").

Screens (3):

| Node         | Screen / state         | Kind       | Spec caption                                        |
| ------------ | ---------------------- | ---------- | --------------------------------------------------- |
| `4176:84065` | أقساط زبون · نقل مرتبه | main/state | زبون نقل مرتبه: لا شراء جديد والمصرف يتابع.          |
| `4176:83813` | أقساط زبون · نُقل قسط   | main/state | قسط نُقل لآخر الخطة وامتدت شهراً.                      |
| `4176:82907` | أقساط زبون             | side panel | لوحة جانبية: جدول أقساط الزبون، دون مرتبه أو متاحه. |

#### MW-6.3 · تحويلات المصرف (Bank transfers to store)

KPIs: **متوسط الشهر 30,800 (آخر 3 أشهر)**, **آخر تحويل 38,640 (1 نوفمبر)**, **هذا العام 92,400**, **التحويل القادم 44,865 (متوقع 1 ديسمبر)**; "4 تحويلات". Table: month, amount, reference, installment count, status. Detail panel ("تحويل نوفمبر"): installments included, reference, **download statement**. **Late transfer** state (alert + follow-up with bank; GS8-02 also covers transfers paused while account change pending).

Screens (3):

| Node         | Screen / state              | Kind       | Spec caption                                                 |
| ------------ | --------------------------- | ---------- | ------------------------------------------------------------ |
| `4176:84317` | تفاصيل تحويل                | side panel | لوحة جانبية: أقساط التحويل ومرجعه، وتحميل الكشف.             |
| `4176:82405` | تحويلات المصرف · تحويل متأخر | error/edge | التحويل لم يصل في موعده: تنبيه ومتابعة مع المصرف.            |
| `4176:81914` | تحويلات المصرف               | main/state | تحويلات المصرف الشهرية بمرجعها وعدد أقساطها، والتحويل القادم. |

#### MW-6.4 · فشل خصم قسط

Failed deduction: "no action needed" — second attempt then moved to end. **Bank in manual mode** → awaiting bank-entered results.

Screens (2):

| Node         | Screen / state       | Kind       | Spec caption                                     |
| ------------ | -------------------- | ---------- | ------------------------------------------------ |
| `4176:85469` | بانتظار نتيجة المصرف | success    | المصرف بالوضع اليدوي يسجّل النتائج بنفسه.         |
| `4176:84571` | فشل خصم قسط          | main/state | فشل الخصم: لا إجراء مطلوب؛ محاولة ثانية ثم النقل. |

---

### MW7 · مستحق تيسير شوب والمحاسبة (Tayser dues & accounting) — `4180:60474`

Stories: **GS8-03, GS8-04, GS8-05, GS8-06, GS12-05**.
Model: Tayser invoices its share **p** monthly, computed **on actually collected installments (and cash orders)**; store pays outside the bank flow (transfer) or via auto-debit from the bank's monthly transfer.

#### MW-7.0 · مستحق تيسير شوب (Invoices)

KPIs: **مستحق نوفمبر 7,787.50 (تصدر 1 ديسمبر)**, **متأخر 0 (لا فواتير متأخرة)** / late variant 7,787.50, **المدفوع هذا العام 24,180 (10 فواتير)**, **طريقة السداد: تحويل مصرفي**. Table "4 فواتير": invoice, month, amount, due date, status. States: overdue invoice (alert + pay), loading, offline, **no dues** (no collected installments and no cash orders).

Screens (5):

| Node          | Screen / state                  | Kind       | Spec caption                                                               |
| ------------- | ------------------------------- | ---------- | -------------------------------------------------------------------------- |
| `4180:82634`  | مستحق تيسير شوب · فاتورة متأخرة | main/state | فاتورة تجاوزت موعدها: تنبيه وزر دفع.                                       |
| `4234:100302` | مستحق تيسير شوب · جاري التحميل  | loading    | هيكل مؤقت بشكل الصفحة أثناء التحميل.                                       |
| `4180:82139`  | مستحق تيسير شوب                 | main/state | الفواتير الشهرية لتيسير شوب: القادمة والمدفوعة، وطريقة الحساب في التفاصيل. |
| `4234:129339` | بدون اتصال                      | offline    | بدون اتصال: ما يُعرض، وما لا يمكن فعله حتى يعود الاتصال.                      |
| `4180:83137`  | مستحق تيسير شوب · لا مستحق       | empty      | لا مستحق: لم تُحصّل أقساط ولا طلبات كاش.                                       |

#### MW-7.1 · تفاصيل فاتورة (Invoice side panel)

INV-TS-2026-11: calculation breakdown (collected installments, cash orders, rate p, share), payment reference, download. Status variants: **مستحقة** (pay button), **متأخرة** (reminder + pay), **مدفوعة** (INV-TS-2026-10, payment ref, download).

Screens (3):

| Node         | Screen / state         | Kind       | Spec caption                                     |
| ------------ | ---------------------- | ---------- | ------------------------------------------------ |
| `4181:82816` | تفاصيل فاتورة · متأخرة | main/state | فاتورة متأخرة: تذكير وطريق للدفع.                |
| `4181:82562` | تفاصيل فاتورة · مستحقة | main/state | فاتورة مستحقة: الحساب وزر الدفع.                 |
| `4181:81654` | تفاصيل فاتورة · مدفوعة | side panel | لوحة جانبية: حساب الفاتورة ومرجع الدفع وتحميلها. |

#### MW-7.2 · طريقة السداد (Payment)

Menu "كيف تسدّد الفاتورة؟": (a) **bank transfer**: "حوّل 7,787.50 د.ل — حوّل المبلغ من حساب متجرك واكتب رقم الفاتورة مرجعاً، ثم أكّد هنا. نتحقق خلال يوم عمل." → «تم تسجيل الدفع» (pending verification) → if not found → **upload receipt**; (b) **auto-debit**: "نطلب من مصرف الجمهورية خصم مستحق تيسير شوب من تحويل الأقساط الشهري. تصلك الفاتورة قبل الخصم بـ 5 أيام، ويمكنك الإيقاف متى شئت." confirmed with **OTP** → enabled. (GS8-05: transfer without invoice number is matched by Tayser finance.)

Screens (6):

| Node         | Screen / state          | Kind        | Spec caption                    |
| ------------ | ----------------------- | ----------- | ------------------------------- |
| `4181:84190` | تفعيل الخصم التلقائي    | main/state  | موافقة الخصم التلقائي بالرمز.   |
| `4181:83959` | تأكيد الدفع · تحويل     | dialog/menu | بيانات التحويل والمرجع.         |
| `4181:83071` | طريقة السداد            | dialog/menu | اختيار طريقة السداد.            |
| `4181:84906` | تعذّر التحقق من التحويل  | error/edge  | لم يُعثر على التحويل: رفع إيصال. |
| `4181:84665` | تم تفعيل الخصم التلقائي | success     | الخصم التلقائي مفعّل.            |
| `4181:84421` | تم تسجيل الدفع          | success     | الدفعة قيد التحقق.              |

#### MW-7.3 · سجل الدفعات (Payments log)

Each payment to Tayser with reference and method ("3 دفعات").

Screens (1):

| Node         | Screen / state | Kind       | Spec caption                         |
| ------------ | -------------- | ---------- | ------------------------------------ |
| `4180:83632` | سجل الدفعات    | main/state | كل دفعة لتيسير شوب بمرجعها وطريقتها. |

#### MW-7.4 · الربح والخسارة (P&L)

KPIs: **الإيرادات المحصّلة 48,275 (أقساط وكاش)**, **تكلفة البضاعة 33,600 (من سعر التكلفة)**, **حصة تيسير شوب 7,787.50 (فاتورة نوفمبر)**, **صافي الربح 6,887.50 (أعلى من أكتوبر 14%)** — net = revenue − COGS − Tayser share. Table by category ("3 فئات"). State: **missing cost prices** → profit approximate + link to complete cost price (MW-2.1).

Screens (2):

| Node         | Screen / state                  | Kind       | Spec caption                                              |
| ------------ | ------------------------------- | ---------- | --------------------------------------------------------- |
| `4180:84618` | الربح والخسارة · سعر تكلفة ناقص | main/state | منتجات بلا سعر تكلفة: الربح تقريبي، مع طريق لإكماله.        |
| `4180:84125` | الربح والخسارة                  | main/state | الربح من سعر التكلفة لكل فئة، والمساعد المحاسبي والتصدير. |

#### MW-7.5 · المساعد المحاسبي (Accounting assistant)

Prepared questions menu ("اسأل المساعد المحاسبي") → answer using store numbers. (AI/LLM or templated; data scoped to store.)

Screens (2):

| Node         | Screen / state           | Kind       | Spec caption                  |
| ------------ | ------------------------ | ---------- | ----------------------------- |
| `4181:86766` | المساعد المحاسبي · إجابة | main/state | إجابة بأرقام المتجر.          |
| `4181:85802` | المساعد المحاسبي         | main/state | أسئلة جاهزة للمساعد المحاسبي. |

#### MW-7.6 · التصدير (Export)

"ماذا تريد أن تصدّر؟" (statements: invoices, transfers, installments, P&L — options not extracted) as **PDF or Excel** → file ready → **saved** (file name + location; shared result screen for every "download" in the portal) → **share** (or copy link **valid 7 days**).

Screens (4):

| Node         | Screen / state | Kind        | Spec caption                          |
| ------------ | -------------- | ----------- | ------------------------------------- |
| `4181:87321` | الملف جاهز     | success     | الملف جاهز للتحميل.                   |
| `4181:87011` | التصدير        | dialog/menu | تصدير الكشوف PDF أو Excel.            |
| `4230:10402` | تم حفظ الملف   | success     | نتيجة أي «تحميل»: اسم الملف ومكانه.   |
| `4230:9761`  | مشاركة الملف   | dialog/menu | مشاركة الملف أو نسخ رابط صالح 7 أيام. |

---

### MW8 · طلب رفع الحد (Limit-increase requests) — `4193:82947`

Stories: **GS4-04, GS4-05, GS4-06, GS4-07, GS3-02**.
Flow: store requests → **customer approves in app (48 h)** → bank decides (**employee up to 50%** increase; larger needs **bank manager second approval**). Store only ever sees the **requested increase**, not the customer's limit.

#### MW-8.0 · طلبات رفع الحد (List)

KPIs: **المفتوحة 4 (قيد المتابعة الآن)**, **تحتاج إجراءً منك 1 (موافقة لم يُكمل طلبها)**, **عند المصرف 2 (منها 1 بانتظار المدير)**, **المنتهية 5 (آخر 60 يوماً)**. Open first (needs-your-action, then waiting customer/bank). Closed filter: approved, partially approved, expired, rejected, withdrawn. Empty explains when to use + new-request button.

Screens (4):

| Node          | Screen / state                | Kind       | Spec caption                                                                                                       |
| ------------- | ----------------------------- | ---------- | ------------------------------------------------------------------------------------------------------------------ |
| `4193:85992`  | طلبات رفع الحد · المنتهية     | error/edge | الطلبات المحسومة: موافقة، موافقة جزئية، انتهاء المهلة، رفض، أو سحب.                                                |
| `4234:110529` | طلبات رفع الحد · جاري التحميل | loading    | هيكل مؤقت بشكل الصفحة أثناء التحميل.                                                                               |
| `4193:85372`  | طلبات رفع الحد                | main/state | الطلبات المفتوحة: ما يحتاج إجراءً منك أولاً ثم ما ينتظر الزبون أو المصرف. تظهر الزيادة المطلوبة فقط، دون متاح الزبون. |
| `4193:86650`  | طلبات رفع الحد · فاضية        | empty      | لا طلبات بعد: متى يُستخدم رفع الحد، وزر لطلب جديد.                                                                   |

#### MW-8.1 · طلب رفع حد (New request)

Opened from "new request" or from an over-limit sale/order (customer, order and difference prefilled). Fields: customer (select — **only customers who have a cart or order with this store**; e.g. "سلة TS-10482 · تجاوزت المتاح بـ 58.00 د.ل"), amount/increase input, **reason** (single choice; "الأكثر شيوعاً عند البيع"; «سبب آخر» opens short text), alert. Review modal: "إرسال طلب رفع حد لسالم — السبب: القسط أعلى من المتاح. يصل الزبون إشعار ليوافق أولاً، ثم يدرسه مصرفه." Nothing sent before «إرسال الطلب». Sent → cart kept until decision.

Screens (5):

| Node          | Screen / state           | Kind        | Spec caption                                                                          |
| ------------- | ------------------------ | ----------- | ------------------------------------------------------------------------------------- |
| `4194:105619` | سبب الطلب                | dialog/menu | سبب واحد يساعد المصرف. «سبب آخر» يفتح حقلاً قصيراً.                                      |
| `4194:105361` | طلب رفع حد · اختر الزبون | dialog/menu | من القائمة: يختار من زبائن لهم سلة أو طلب معك فقط.                                    |
| `4194:104873` | طلب رفع حد               | main/state  | يُفتح من «طلب رفع حد جديد» أو من الطلب الذي تجاوز المتاح، بالزبون والطلب والفرق معبأة. |
| `4194:106132` | تم إرسال الطلب           | success     | أُرسل للزبون أولاً، والسلة محفوظة حتى القرار.                                            |
| `4194:105877` | مراجعة الطلب             | main/state  | تأكيد قبل الإرسال. لا يُرسل شيء قبل «إرسال الطلب».                                       |

#### MW-8.2 · تفاصيل (Request side panel, LR-2026-xxxx)

Statuses: **بانتظار موافقة الزبون** (48 h; actions: remind — push + SMS, **max once per 12 h**; withdraw), **عند المصرف** (no action), **بانتظار مدير المصرف** (large increases), **مقبول** ("complete the linked order before the limit changes"), **موافقة جزئية** (less than requested → suggest longer duration), **مرفوض** (generic reason + **earliest date for a new request**), **انتهت المهلة** (customer didn't respond in 48 h → resend), **مسحوب** (withdraw confirm: "يُلغى الطلب عند الزبون والمصرف").

Screens (10):

| Node          | Screen / state                 | Kind       | Spec caption                                         |
| ------------- | ------------------------------ | ---------- | ---------------------------------------------------- |
| `4194:106968` | تفاصيل · بانتظار مدير المصرف   | main/state | الزيادات الكبيرة تحتاج موافقة ثانية من مدير المصرف.  |
| `4194:106790` | تفاصيل · عند المصرف            | main/state | وافق الزبون والطلب عند مصرفه. لا إجراء مطلوب.         |
| `4194:106278` | تفاصيل · بانتظار موافقة الزبون | main/state | الزبون يوافق من تطبيقه خلال 48 ساعة. تذكير أو سحب.    |
| `4194:107510` | تفاصيل · مرفوض                 | error/edge | رفض بسبب عام، وموعد أقرب طلب جديد.                   |
| `4194:107324` | تفاصيل · موافقة جزئية          | main/state | موافقة أقل من المطلوب: اقترح مدة أطول.               |
| `4194:107146` | تفاصيل · مقبول                 | main/state | وافق المصرف: أكمل الطلب المرتبط قبل أن يتغيّر المتاح. |
| `4194:108493` | تم سحب الطلب                   | success    | تأكيد السحب، والسلة ما زالت أعلى من المتاح.          |
| `4194:108214` | سحب الطلب                      | main/state | تأكيد قبل السحب: يُلغى عند الزبون والمصرف.            |
| `4194:108028` | تفاصيل · انتهت المهلة          | error/edge | لم يرد الزبون خلال 48 ساعة: إعادة الإرسال.             |
| `4194:108636` | تم تذكير الزبون                | success    | إشعار ورسالة نصية. التذكير مرة كل 12 ساعة.           |

#### MW-8.3 · حالات المنع (Blocking cases)

**One open request per customer** (link to existing); **customer not eligible** (account suspended or salary transfer in progress; generic reason for privacy); **customer rejected** in app (never reached bank; alternatives: longer duration/cheaper product); **bank not responding** (customer approved, saved and auto-resent); **offline** (kept as draft, retry); **rejected recently → wait 30 days** for same customer.

Screens (6):

| Node          | Screen / state            | Kind       | Spec caption                                                                  |
| ------------- | ------------------------- | ---------- | ----------------------------------------------------------------------------- |
| `4194:109462` | الزبون غير مؤهل           | error/edge | الحساب موقوف أو قيد نقل المرتب: لا يُرسل الطلب. السبب عام لحماية خصوصية الزبون. |
| `4194:109319` | الزبون رفض الطلب          | error/edge | رفض الزبون من تطبيقه، فلم يصل الطلب للمصرف. البديل: مدة أطول أو منتج أرخص.    |
| `4194:108843` | يوجد طلب قائم             | main/state | طلب واحد مفتوح لكل زبون. يظهر عند محاولة طلب ثانٍ، مع طريق للطلب القائم.       |
| `4194:109889` | بدون اتصال                | offline    | لم يُرسل الطلب بسبب الشبكة. يبقى كمسودة مع إعادة المحاولة.                     |
| `4194:109747` | المصرف لا يستجيب           | error/edge | تكامل: وافق الزبون لكن تعذّر الوصول للمصرف. الطلب محفوظ ويُعاد إرساله تلقائياً.  |
| `4194:109604` | رُفض مؤخراً · انتظر 30 يوماً | error/edge | بعد رفض المصرف لا يُقبل طلب جديد لنفس الزبون قبل 30 يوماً.                       |

---

### MW9 · التقارير (Reports) — `4204:93095`

Stories: **GS12-05** (reports & what-if before decisions; same numbers across systems).

#### MW-9.0 · التقارير (Overview)

KPIs: **المبيعات 186,400.00 د.ل (أعلى من أكتوبر بـ 12%)**, **الطلبات 52 (نسبة القبول 91%)**, **متوسط الطلب 3,584.62 د.ل (أكتوبر 3,410.00)**, **ضاع بسبب الحد 48,600.00 د.ل (14 طلباً · يمكن إنقاذ 9)**; sales by category table ("5 فئات"); entries to lost-by-limit, recommendations, what-if. **Period picker** (menu, "حتى اليوم", applies to all reports).

Screens (3):

| Node          | Screen / state          | Kind        | Spec caption                                                                  |
| ------------- | ----------------------- | ----------- | ----------------------------------------------------------------------------- |
| `4204:121587` | اختيار الفترة           | dialog/menu | الفترة تُطبّق على كل التقارير.                                                  |
| `4258:150392` | التقارير · جاري التحميل | loading     | هيكل مؤقت بشكل صفحة التقارير أثناء تحميل الأرقام.                              |
| `4204:96322`  | التقارير                | main/state  | مؤشرات الشهر والمبيعات حسب الفئة، ومداخل ضاع بسبب الحد والتوصيات و«ماذا لو؟». |

#### MW-9.1 · المنتجات الأكثر مبيعاً

Best sellers and slowest movers with stock ("6 منتجات") — decide what to restock/promote.

Screens (1):

| Node         | Screen / state       | Kind       | Spec caption                                                    |
| ------------ | -------------------- | ---------- | --------------------------------------------------------------- |
| `4204:96976` | المنتجات الأكثر مبيعاً | main/state | الأكثر مبيعاً والأبطأ حركة مع المخزون، لتقرر ماذا تزيد وماذا تعرض. |

#### MW-9.2 · ضاع بسبب الحد (Lost due to limit)

KPIs: **ضاع 48,600.00 د.ل (14 طلباً)**, **يمكن إنقاذها 9 (32,400.00 د.ل بمدة أطول)**, **طلبت لها رفع حد 3 (قُبل 2)**, **متوسط الفرق 62.00 د.ل شهرياً**. Rows show difference only + suggested fix (longer duration / limit increase / cheaper item). Detail panel (TS-10482): why lost, alternatives, CTA. Empty state.

Screens (3):

| Node          | Screen / state        | Kind        | Spec caption                                                                    |
| ------------- | --------------------- | ----------- | ------------------------------------------------------------------------------- |
| `4204:124282` | ضاع بسبب الحد · لا شيء | empty       | لا طلبات ضاعت بسبب الحد.                                                         |
| `4204:122388` | تفاصيل طلب ضائع       | main/state  | لماذا ضاع الطلب بالفرق فقط، والبدائل.                                           |
| `4204:97667`  | ضاع بسبب الحد         | dialog/menu | طلبات لم تتم لأن القسط أعلى من متاح الزبون، بالفرق فقط، مع الحل المقترح لكل طلب. |

#### MW-9.3 · التوصيات (Recommendations)

KPIs: **الأثر المتوقع +42,300.00 د.ل شهرياً · تقديري**, **توصيات جديدة 3 (آخر تحديث اليوم 6:00 ص)**, **طُبّقت 2 من 5**, **دقة التوقعات 84%**. Based on last **90 days**; new first, then applied with actual impact. Detail: expected impact + how computed + what will change → apply → "what changed and when impact is measured".

Screens (3):

| Node          | Screen / state   | Kind       | Spec caption                                                            |
| ------------- | ---------------- | ---------- | ----------------------------------------------------------------------- |
| `4204:122754` | تم تطبيق التوصية | success    | ما تغيّر وموعد قياس الأثر.                                                |
| `4204:122571` | تفاصيل توصية     | main/state | الأثر المتوقع وكيف حُسب، وما سيتغيّر.                                      |
| `4204:98323`  | التوصيات         | main/state | توصيات من آخر 90 يوماً بأثر متوقع، الجديدة أولاً ثم المطبّقة بأثرها الفعلي. |

#### MW-9.4 · ماذا لو؟ (What-if simulator)

Choose one of **4 scenarios** (e.g. longer duration "للطلبات التي ضاعت بسبب الحد", **auto-accept**, **price discount**, **longer working hours**) + inputs → result compared to current state. Insufficient data state.

Screens (7):

| Node          | Screen / state              | Kind        | Spec caption                       |
| ------------- | --------------------------- | ----------- | ---------------------------------- |
| `4204:123908` | ماذا لو؟ · النتيجة          | success     | النتيجة مقارنة بالوضع الحالي.      |
| `4204:123643` | اختيار السيناريو            | dialog/menu | أربعة قرارات يمكن تجربتها.         |
| `4204:122904` | ماذا لو؟                    | dialog/menu | تجربة قرار على بياناتك قبل تطبيقه. |
| `4214:129073` | ماذا لو؟ · القبول التلقائي  | dialog/menu | Text                               |
| `4214:128458` | ماذا لو؟ · خصم على السعر    | dialog/menu | Text                               |
| `4204:124091` | ماذا لو؟ · بيانات غير كافية | empty       | لا طلبات كافية لهذا السيناريو.      |
| `4214:129688` | ماذا لو؟ · ساعات عمل أطول   | dialog/menu | Text                               |

#### MW-9.5 · حالات التقارير

Offline (last cached copy with timestamp), server error (retry), **insufficient data** (new store: KPIs shown, but recommendations & what-if only after **30 days or 20 orders**; e.g. "21,300.00 د.ل · أول 9 أيام · نسبة القبول 100%").

Screens (3):

| Node          | Screen / state              | Kind       | Spec caption                                                            |
| ------------- | --------------------------- | ---------- | ----------------------------------------------------------------------- |
| `4204:125149` | بدون اتصال                  | offline    | آخر نسخة محفوظة مع وقتها.                                               |
| `4204:125008` | تعذّر تحميل التقرير          | error/edge | خطأ في الخادم مع إعادة المحاولة.                                        |
| `4204:98979`  | التقارير · بيانات غير كافية | main/state | متجر جديد: المؤشرات تظهر، والتوصيات و«ماذا لو؟» بعد 30 يوماً أو 20 طلباً. |

---

### MW10 · التواصل (Communication) — `4209:99731`

Stories: **GS13-01, GS13-03, GS13-02** (ticket pattern), **GS8-04**.
Inbox layout: list (left tabs: كل المحادثات / أسئلة المنتجات / دعم تيسير شوب; search) · conversation · context panel. KPIs (inbox header): **بانتظار ردّك**, **أسئلة بلا إجابة**, **تذاكر مفتوحة**, **متوسط وقت الرد (آخر 30 يوماً)**.

#### MW-10.0 / 10.1 · محادثات الزبائن

Shared inbox, customers waiting first. Context panel: linked order TS-10482, product, stage (قيد التجهيز), plan 12 × 375.00 د.ل, team, assigned to (هدى القماطي), visible to "فريق فرع قرجي (3)". Privacy note: "يظهر لك اسم الزبون وهاتفه وطلبه فقط. تُحفظ المحادثة في سجل الطلب." Customer opens chat from order. Actions: send (delivered ticks), **attach** (image / file / order card), **canned replies** (editable before send, e.g. "من فرع قرجي، أحضر رمز الاستلام"), **transfer to colleague** (history kept). **After hours**: auto-reply with opening time ("نرد عليك من 9:00 ص"; edit in branch settings).

Screens (3):

| Node          | Screen / state           | Kind       | Spec caption                                                               |
| ------------- | ------------------------ | ---------- | -------------------------------------------------------------------------- |
| `4209:106314` | المحادثات · فاضية        | empty      | لا رسائل بعد: من أين تصل الرسائل.                                           |
| `4234:117998` | المحادثات · جاري التحميل | loading    | هيكل مؤقت بشكل الصفحة أثناء التحميل.                                       |
| `4209:101831` | المحادثات                | main/state | صندوق مشترك: القائمة، المحادثة، وما يرتبط بها. الزبائن أولاً بما ينتظر الرد. |

Screens (6):

| Node          | Screen / state       | Kind        | Spec caption                                 |
| ------------- | -------------------- | ----------- | -------------------------------------------- |
| `4230:28912`  | إرفاق                | dialog/menu | إرفاق صورة أو ملف أو بطاقة الطلب.            |
| `4230:28526`  | محادثة · أُرسلت       | success     | بعد الإرسال: الرسالة بعلامة الوصول.            |
| `4209:102439` | محادثة · خارج الدوام | main/state  | رسالة بعد إغلاق الفرع: رد تلقائي بموعد الفتح. |
| `4210:125367` | الردود الجاهزة       | dialog/menu | ردود محفوظة تُعدّل قبل الإرسال.                 |
| `4230:29904`  | تم تحويل المحادثة    | success     | المحادثة صارت عند الزميل.                    |
| `4230:29408`  | تحويل لزميل          | dialog/menu | تحويل المحادثة لزميل مع بقاء السجل.          |

#### MW-10.4 · حالات المحادثة

Failed send (kept, tap to retry); offline (cached messages, outgoing queued); **chat closed 7 days after delivery** (read-only; can write to Tayser instead); **notification settings** (what arrives as push vs SMS).

Screens (4):

| Node          | Screen / state     | Kind       | Spec caption                                        |
| ------------- | ------------------ | ---------- | --------------------------------------------------- |
| `4210:126985` | إعدادات الإشعارات   | main/state | ما يصل كإشعار وما يصل برسالة نصية.                  |
| `4209:103605` | المحادثة مغلقة     | main/state | بعد 7 أيام من التسليم: للقراءة فقط.                 |
| `4209:103014` | تعذّر إرسال الرسالة | error/edge | الرسالة لم تصل: تبقى في المحادثة مع إعادة المحاولة. |
| `4210:127120` | بدون اتصال         | offline    | آخر الرسائل المحفوظة، والجديد يُرسل عند عودة الاتصال. |

#### MW-10.2 · أسئلة المنتجات (Product Q&A)

Question about product (e.g. سامسونج Galaxy A55, price for customer 4,500.00 د.ل); answer is **public on product page** under store name ("الريادة للإلكترونيات"); asker notified; customer full name not shown publicly. **Hide question** with logged reason (e.g. order-specific question → converted to chat).

Screens (3):

| Node          | Screen / state | Kind       | Spec caption                                     |
| ------------- | -------------- | ---------- | ------------------------------------------------ |
| `4210:126046` | إخفاء سؤال     | main/state | إخفاء سؤال لا يخص المنتج أو مكرر، بسبب يُسجَّل.      |
| `4210:125936` | تم نشر الإجابة  | success    | الإجابة منشورة وأُبلغ صاحب السؤال.                 |
| `4209:104196` | أسئلة المنتجات | main/state | سؤال عن منتج: الإجابة تظهر في صفحة المنتج للجميع. |

#### MW-10.3 · دعم تيسير شوب (Support tickets)

Help center: search, quick actions, FAQ sections → FAQ answer → contact if not enough. New ticket: **subject** (e.g. التحويلات والأقساط), **reference** (order/transfer ref), details; reply within **1 business day**. Ticket panel: number TK-2026-0412, subject, status (مفتوحة / بانتظار الفريق / مغلقة), reference (JMH-ST-20931), opened by, expected reply. Ops team hours **9:00–21:00**; **after hours: bot replies and auto-opens a ticket** for morning. Close with quick rating; closed ticket read-only (reopen if recurs). **Visible to owner + branch manager only.**

Screens (9):

| Node          | Screen / state          | Kind       | Spec caption                                     |
| ------------- | ----------------------- | ---------- | ------------------------------------------------ |
| `4230:30303`  | محادثة مع الدعم · أُرسلت | success    | بعد الإرسال في محادثة الدعم.                      |
| `4209:105730` | محادثة · خارج الدوام    | main/state | خارج الدوام يرد المساعد الآلي وتُفتح تذكرة للصباح. |
| `4209:104764` | محادثة مع الدعم         | main/state | محادثة مربوطة بتذكرة مع فريق تيسير شوب.          |
| `4210:126230` | الدعم                   | main/state | الأسئلة الشائعة والتذاكر قبل التواصل.             |
| `4230:31027`  | تم إغلاق التذكرة         | success    | إغلاق التذكرة مع تقييم سريع.                      |
| `4230:30674`  | تذكرة مغلقة             | main/state | تذكرة مغلقة للقراءة فقط.                         |
| `4210:126491` | تم فتح التذكرة          | success    | رقم التذكرة وموعد الرد.                          |
| `4230:31411`  | إجابة سؤال شائع         | main/state | الإجابة ثم التواصل إن لم تكفِ.                     |
| `4210:126367` | تذكرة جديدة             | main/state | موضوع ومرجع وتفاصيل، والرد خلال يوم عمل.          |

---

### MW11 · الإعدادات (Settings) — `4219:105832`

Stories: **GS9-01, GS9-02, GS12-06, GS5-07, GS1-06, GS0-02**.
Settings home cards (also entries): **الفروع 3 (2 نشطة · 1 قيد التجهيز)**, **الموظفون 4 (+ دعوة معلّقة)**, **قبول الطلبات: يدوي (قرجي تلقائي · مهلة 24 ساعة)**, **حساب التحويل ••• 5678 · مصرف الجمهورية**.

#### MW-11.1 · الفروع (Branches)

Table of branches with hours and acceptance mode. Branch detail: name, **working hours**, **after-hours auto-reply** toggle/text. Save → confirmation + effect on customers. **Cannot deactivate a branch with open orders** (finish or transfer first).

Screens (5):

| Node          | Screen / state                 | Kind       | Spec caption                                                                 |
| ------------- | ------------------------------ | ---------- | ---------------------------------------------------------------------------- |
| `4219:134358` | تفاصيل الفرع                   | main/state | الاسم وساعات العمل والرد التلقائي خارج الدوام.                                |
| `4234:127823` | الفروع · جاري التحميل          | loading    | هيكل مؤقت بشكل الصفحة أثناء التحميل.                                         |
| `4219:107232` | الفروع                         | main/state | إعدادات المتجر: الفروع بساعاتها وطريقة القبول. البطاقات مداخل باقي الإعدادات. |
| `4219:134649` | لا يمكن إيقاف فرع بطلبات مفتوحة | error/edge | حماية: تُنهى الطلبات أو تُحوّل أولاً.                                             |
| `4219:134514` | تم حفظ الفرع                   | success    | التأكيد وأثره على الزبائن.                                                   |

#### MW-11.2 · الموظفون (Staff)

Table "5 حسابات": staff with role and branch + pending invites. **Invite**: phone, role (radio cards: مدير فرع / بائع), branch; invite valid 7 days; sent by **SMS**. Roles & permissions sheet. **Suspend staff** ("يُلغى دخوله فوراً من التطبيق والبوابة. يمكنك إعادة تفعيله لاحقاً"; open orders/chats reassigned). **Cannot suspend last manager** of a branch. Empty state (invite first seller or manager).

Screens (7):

| Node          | Screen / state          | Kind        | Spec caption                                 |
| ------------- | ----------------------- | ----------- | -------------------------------------------- |
| `4219:134785` | دعوة موظف               | main/state  | الهاتف والدور والفرع، والدعوة صالحة 7 أيام.  |
| `4234:130550` | الموظفون · لا موظفين بعد | empty       | متجر بلا موظفين: دعوة أول بائع أو مدير فرع.   |
| `4219:107832` | الموظفون                | main/state  | الموظفون بأدوارهم وفروعهم، والدعوات المعلّقة. |
| `4219:135481` | إيقاف موظف              | dialog/menu | الإيقاف يلغي الدخول وتنتقل الطلبات المفتوحة.  |
| `4219:135313` | الأدوار والصلاحيات        | main/state  | ما يراه ويفعله كل دور.                       |
| `4219:135164` | تم إرسال الدعوة         | success     | الدعوة أُرسلت برسالة نصية.                    |
| `4219:135702` | لا يمكن إيقاف آخر مدير   | error/edge  | حماية: لكل فرع مدير واحد على الأقل.           |

#### MW-11.0 · ملف المتجر ورمز المتجر

Store profile (owner only): logo (square, **shown after Tayser review**), name, agreement view, **visibility to customers toggle**. **Store QR code** for print/share (opens store page in customer app).

Screens (4):

| Node          | Screen / state | Kind       | Spec caption                                          |
| ------------- | -------------- | ---------- | ----------------------------------------------------- |
| `4219:133982` | ملف المتجر     | main/state | الاسم والاتفاقية وإظهار المتجر للزبائن. للمالك فقط.     |
| `4234:129588` | بدون اتصال     | offline    | بدون اتصال: ما يُعرض، وما لا يمكن فعله حتى يعود الاتصال. |
| `4230:32152`  | رمز المتجر     | main/state | رمز QR للمتجر للطباعة والمشاركة.                      |
| `4230:31542`  | تغيير الشعار   | main/state | صورة مربعة، تظهر بعد المراجعة.                        |

#### MW-11.3 · قبول الطلبات (Acceptance mode)

Per branch: **manual with deadline** or **automatic**. Enable auto confirm: "تفعيل القبول التلقائي في قرجي؟ يبدأ من الطلب التالي. الطلبات المعلّقة الآن تبقى يدوية."

Screens (3):

| Node          | Screen / state           | Kind       | Spec caption                  |
| ------------- | ------------------------ | ---------- | ----------------------------- |
| `4219:139833` | تم تفعيل القبول التلقائي | success    | التأكيد.                      |
| `4219:139585` | تفعيل القبول التلقائي    | main/state | تأكيد قبل التفعيل.            |
| `4219:139220` | قبول الطلبات             | main/state | يدوي بمهلة أو تلقائي لكل فرع. |

#### MW-11.4 · حساب التحويل (Transfer account; owner only)

Current account; change → new account (bank select, account input) **in the store's name** → **OTP to owner** → **under review** (Tayser verifies ownership, then bank confirms beneficiary) → active; **not effective before approval; transfers paused/kept on old account until confirmed** (GS9). Holder name ≠ CR → rejected.

Screens (5):

| Node          | Screen / state              | Kind        | Spec caption                                     |
| ------------- | --------------------------- | ----------- | ------------------------------------------------ |
| `4219:140262` | تغيير الحساب · رمز التأكيد  | dialog/menu | رمز على هاتف المالك قبل المراجعة.                |
| `4219:140115` | تغيير الحساب                | main/state  | بيانات الحساب الجديد باسم المتجر.                |
| `4219:139968` | حساب التحويل                | main/state  | الحساب الحالي والتغيير برمز ومراجعة. للمالك فقط. |
| `4219:140778` | الحساب لا يطابق السجل        | error/edge  | اسم صاحب الحساب يختلف عن السجل.                  |
| `4219:140643` | تغيير الحساب · قيد المراجعة | main/state  | لا يسري قبل الاعتماد.                              |

#### MW-11.5 · الأمان والإعدادات

Sections: password, devices, notifications, **language** (segmented control, AR/EN). Change password (current + new with clear rules) → others logged out. Connected devices with sign-out. Logout confirm.

Screens (5):

| Node          | Screen / state       | Kind        | Spec caption                          |
| ------------- | -------------------- | ----------- | ------------------------------------- |
| `4219:141454` | تم تغيير كلمة المرور | success     | التأكيد وخروج الأجهزة الأخرى.           |
| `4219:141293` | تغيير كلمة المرور    | main/state  | الحالية ثم الجديدة بشروط واضحة.       |
| `4219:140914` | الأمان والإعدادات      | main/state  | كلمة المرور والأجهزة والإشعارات واللغة. |
| `4219:141740` | تسجيل الخروج         | dialog/menu | تأكيد قبل الخروج.                     |
| `4219:141586` | الأجهزة المتصلة       | main/state  | الأجهزة والخروج منها.                  |

---

## 4. Domain entities implied by Merchant Web

Money in integer minor units (LYD has 3 decimals officially — design shows 2; decide `amount_dirham` vs 2-dp). All ids exposed as public ids; human references shown in UI given below.

| Entity                                     | Key fields (from screens)                                                                                                                                                                                                                                                                                                                                                       | Status enum → Arabic label                                                                                                                                                                                                                                                                                                                                                                                                                                    |
| ------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Merchant (Store)**                       | name (الريادة للإلكترونيات), logo (pending review), CR number, legal name, activity/category, owner, visibility toggle, Tayser share rate **p**, cash enabled (Tayser key), auto-debit enabled, agreement accepted_at (+OTP), status                                                                                                                                             | `pending_activation` قيد التفعيل · `active` مفعّل · `suspended` موقوف مؤقتاً (reason)                                                                                                                                                                                                                                                                                                                                                                           |
| **MerchantApplication** (onboarding)       | owner phone (verified), CR data (OCR), business data, passport data (OCR/MRZ, expiry), branches[], documents[], transfer account, sales settings (acceptance mode, durations[], pickup methods[]), consents[], submitted_at (OTP), step, draft expires (30 d), review notes/missing items, rejection reason                                                                     | `draft` مسودة · `submitted/under_review` قيد المراجعة · `missing_info` نواقص · `rejected` مرفوض · `approved` تم قبول طلبك (await agreement) · `activated` المتجر مفعّل                                                                                                                                                                                                                                                                                         |
| **ApplicationDocument**                    | type, file, status (uploaded / required / rejected reason)                                                                                                                                                                                                                                                                                                                      | —                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| **Branch**                                 | name (فرع قرجي, فرع الظهرة), address, working hours, after-hours auto-reply text/toggle, acceptance mode, response deadline (24 h), active                                                                                                                                                                                                                                      | `active` نشطة · `setting_up` قيد التجهيز · `inactive` موقوف                                                                                                                                                                                                                                                                                                                                                                                                   |
| **StaffMember (User)**                     | name, phone, role, branch, password, last device, status                                                                                                                                                                                                                                                                                                                        | role: `owner` المالك · `branch_manager` مدير الفرع · `seller` البائع; status: `invited` دعوة معلّقة · `active` · `suspended` موقوف                                                                                                                                                                                                                                                                                                                             |
| **StaffInvitation**                        | phone, role, branch, token, expires_at (7 d), used_at                                                                                                                                                                                                                                                                                                                           | `pending` · `accepted` · `expired` الدعوة منتهية                                                                                                                                                                                                                                                                                                                                                                                                              |
| **Device / Session**                       | user, device name/browser, first seen, last active, trusted (after OTP)                                                                                                                                                                                                                                                                                                         | —                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| **OtpChallenge**                           | phone, purpose (login_new_device, reset_password, onboarding, application_submit, agreement, auto_debit, account_change), code hash, expires (5–10 min), attempts (3), resend_after (45 s), channel sms/voice                                                                                                                                                                   | —                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| **LoginAttempt / Lockout**                 | user, failures (5 → 15 min lock)                                                                                                                                                                                                                                                                                                                                                | —                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| **Product**                                | name, SKU, category, description, specs, images (≥1), price (store cash price), compare-at price, cost price, delivery fee, allowed durations[], eligible_for_installments (category policy), cash_only, hidden by Tayser (report), last edited by/at, status                                                                                                                   | `draft` مسودة · `published` منشور · `archived` مؤرشف · `hidden` مخفي (by Tayser) ; stock badges: `in_stock` متوفر · `low` قاربت على النفاد (<3) · `out` خالص/نفد                                                                                                                                                                                                                                                                                              |
| **ProductVariant**                         | product, options (color, capacity), price, per-branch stock                                                                                                                                                                                                                                                                                                                     | —                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| **BranchStock**                            | variant, branch, qty, reserved, available (= qty − reserved), branch toggle                                                                                                                                                                                                                                                                                                     | —                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| **Category**                               | name, installments allowed (Tayser policy), cash-only                                                                                                                                                                                                                                                                                                                           | —                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| **Bundle**                                 | name, products (2–5), bundle price, duration(s), installment preview, active (max 3 active per store)                                                                                                                                                                                                                                                                           | `active` نشطة · `stopped` موقوفة · `auto_stopped` توقفت تلقائياً (item out of stock)                                                                                                                                                                                                                                                                                                                                                                           |
| **ProductImport**                          | file, rows 120, ready, errors, new count, updated count, error file                                                                                                                                                                                                                                                                                                             | `processing` جاري الاستيراد · `completed` · `partial` · `failed` (لم يُستورد شيء / الملف غير صالح)                                                                                                                                                                                                                                                                                                                                                              |
| **ProductQuestion**                        | product, customer (masked), question, answer (public, as store), answered_by, hidden reason                                                                                                                                                                                                                                                                                     | `unanswered` بلا إجابة · `published` منشورة · `hidden`                                                                                                                                                                                                                                                                                                                                                                                                         |
| **SaleSession** (in-store sale)            | branch, seller, cart items, customer (phone or QR link), plan chosen by customer, amount, link code (valid 10 min), confirm timeout (30 min)                                                                                                                                                                                                                                    | `cart` · `awaiting_customer` بانتظار الزبون (أُرسل الرمز) · `confirmed` أكّدها الزبون · `expired` انتهت صلاحيتها · `rejected_by_customer` · `cancelled` · `customer_not_registered` · `customer_pending_activation` · `over_limit` فوق متاح الزبون · `bank_unreachable`                                                                                                                                                                                          |
| **Order** (store part)                     | public ref TS-10531, customer (name, masked phone), branch, source (app / in-store / bundle), items, payment type (installments / cash), plan (months × installment), totals, Tayser share, merchant net, pickup method (branch / store driver), delivery address, response deadline, accepted_at, auto_accepted, ready_at, delivered_at, pickup code, parent multi-store order | `new` جديدة / بانتظار ردك · `accepted` مقبولة · `preparing` قيد التجهيز · `ready` جاهزة · `with_driver` مع السائق · `delivered` مسلّمة · `awaiting_cash` بانتظار الكاش · `completed` · `rejected` مرفوضة (reason) · `partially_rejected` قبول جزئي · `auto_rejected` رفض تلقائي · `cancelled_by_customer` إلغاء من الزبون · `on_hold_limit_changed` تغيّر المتاح · `transferred` تم تحويل الطلب · `delivery_failed` تعذّر التسليم/التوصيل · `returned_to_branch` |
| **OrderItem**                              | product/variant/bundle, qty, locked unit price (customer price = store × 1.2 for installments), status (accepted / rejected + reason), reserved stock                                                                                                                                                                                                                           | `accepted` · `rejected`                                                                                                                                                                                                                                                                                                                                                                                                                                       |
| **OrderEvent (timeline)**                  | order, type, actor, at, payload                                                                                                                                                                                                                                                                                                                                                 | —                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| **PickupCode attempt**                     | order, attempts (3), locked_until (15 min), branch mismatch                                                                                                                                                                                                                                                                                                                     | —                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| **Delivery / DeliveryAttempt**             | order, driver, assigned_at, SMS status, attempt #, failure reason, rescheduled slot, max 2 attempts → return to branch, pickup window 3 days                                                                                                                                                                                                                                    | `awaiting_driver` بانتظار سائق · `with_driver` مع السائق/في الطريق · `in_branch` في الفرع · `delivered` · `failed` تعذّر التوصيل · `rescheduled` · `returned`                                                                                                                                                                                                                                                                                                  |
| **Driver**                                 | name, phone (unique per store), branch, vehicle, cash in custody                                                                                                                                                                                                                                                                                                                | `active` نشط · `suspended` موقوف                                                                                                                                                                                                                                                                                                                                                                                                                              |
| **CashCollection**                         | order, driver, expected, received, difference, received_by                                                                                                                                                                                                                                                                                                                      | `awaiting_cash` بانتظار الكاش · `received` تم استلام الكاش · `discrepancy` فرق في الكاش                                                                                                                                                                                                                                                                                                                                                                        |
| **DriverCashSettlement**                   | driver, order, amount, method (handed over / deducted by agreement), by, at (audit)                                                                                                                                                                                                                                                                                             | —                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| **ReplacementRequest (Exchange)**          | ref EX-2041, order, item, defect description, customer photos, delivered_at (7-day window), response deadline (2 business days), inspection method, inspection photos, replacement item, rejection reason, appeal (48 h)                                                                                                                                                        | `new` جديدة · `accepted_for_inspection` قبول للفحص · `inspecting` قيد الفحص · `replacement_ready` البديل جاهز · `replaced` تم الاستبدال · `rejected` مرفوضة · `disputed` اعتراض الزبون · `escalated` أُحيل للدعم (timeout) · `out_of_window` خارج المدة · `no_replacement` لا يتوفر بديل                                                                                                                                                                         |
| **InstallmentPlan**                        | order, customer, months, monthly amount, start (on delivery), end (extends when installment moved)                                                                                                                                                                                                                                                                              | `active` · `completed` · (customer flags: salary moved, suspended)                                                                                                                                                                                                                                                                                                                                                                                            |
| **Installment**                            | plan, due month, amount, deduction attempts (25th, 28th), result                                                                                                                                                                                                                                                                                                                | `expected` متوقعة · `collected` محصّلة · `second_attempt` محاولة ثانية · `failed` فشل خصم · `moved_to_end` نُقلت لآخر الخطة · `paid` · `awaiting_bank` بانتظار نتيجة المصرف                                                                                                                                                                                                                                                                                      |
| **BankTransfer** (bank → store)            | month, amount, reference, installment count, expected date (1st), received date, statement file                                                                                                                                                                                                                                                                                 | `expected/upcoming` التحويل القادم · `received` · `late` متأخر · `paused` (account change)                                                                                                                                                                                                                                                                                                                                                                    |
| **TayserInvoice**                          | INV-TS-YYYY-MM, period, collected base (installments + cash), rate p, amount, issue date (1st of next month), due date, auto-debit date (invoice 5 days before)                                                                                                                                                                                                                 | `upcoming` تصدر · `due` مستحقة · `overdue` متأخرة · `paid` مدفوعة                                                                                                                                                                                                                                                                                                                                                                                             |
| **MerchantPayment** (to Tayser)            | invoice, method (bank transfer / auto-debit), reference, receipt upload, verified_at (≤1 business day)                                                                                                                                                                                                                                                                          | `pending_verification` قيد التحقق · `verified` · `not_found` تعذّر التحقق (upload receipt)                                                                                                                                                                                                                                                                                                                                                                     |
| **AutoDebitMandate**                       | merchant, bank, enabled (OTP), enabled_at, stopped_at                                                                                                                                                                                                                                                                                                                           | `active` · `stopped`                                                                                                                                                                                                                                                                                                                                                                                                                                          |
| **PnLReport** (derived)                    | per category: revenue collected, COGS (cost price), Tayser share, net                                                                                                                                                                                                                                                                                                           | —                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| **Export**                                 | type, format (PDF/Excel), file, share link (7 d)                                                                                                                                                                                                                                                                                                                                | `generating` · `ready`                                                                                                                                                                                                                                                                                                                                                                                                                                        |
| **LimitIncreaseRequest**                   | ref LR-2026-0141, customer, linked cart/order, requested increase (monthly difference), reason (+other text), customer approval deadline (48 h), reminders (≤1/12 h), bank decision (employee ≤50% / manager), approved amount, rejection reason (generic), next allowed date (+30 d)                                                                                           | `awaiting_customer` بانتظار موافقة الزبون · `customer_rejected` رفض الزبون · `at_bank` عند المصرف · `awaiting_bank_manager` بانتظار مدير المصرف · `approved` مقبول · `partially_approved` موافقة جزئية · `rejected` مرفوض · `expired` انتهت المهلة · `withdrawn` مسحوب · `draft` (offline/bank down)                                                                                                                                                          |
| **LostSale** (derived)                     | order/cart, difference, suggested fix, limit request link                                                                                                                                                                                                                                                                                                                       | —                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| **Recommendation**                         | type, expected monthly impact, method, generated_at (90-day window), applied_at, measured impact                                                                                                                                                                                                                                                                                | `new` جديدة · `applied` طُبّقت                                                                                                                                                                                                                                                                                                                                                                                                                                  |
| **WhatIfScenario**                         | type (longer duration / auto-accept / discount / longer hours), inputs, result vs baseline                                                                                                                                                                                                                                                                                      | —                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| **Conversation**                           | type (customer / product question / support), linked order or ticket, branch team, assignee, status (open / closed after 7 d from delivery), after-hours auto-reply                                                                                                                                                                                                             | `open` · `closed` للقراءة فقط                                                                                                                                                                                                                                                                                                                                                                                                                                 |
| **Message**                                | conversation, sender (store user / customer / Tayser / bot), body, attachments (image, file, order card), delivery status                                                                                                                                                                                                                                                       | `sending` · `sent` · `delivered` · `failed` تعذّر الإرسال                                                                                                                                                                                                                                                                                                                                                                                                       |
| **CannedReply**                            | text, owner/branch                                                                                                                                                                                                                                                                                                                                                              | —                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| **SupportTicket**                          | TK-YYYY-NNNN, subject category, reference, details, opened by, expected reply, rating                                                                                                                                                                                                                                                                                           | `open` مفتوحة · `awaiting_team` بانتظار الفريق · `closed` مغلقة                                                                                                                                                                                                                                                                                                                                                                                               |
| **Notification**                           | user, type, title, target link, read_at, channel (in-app/push/SMS/email)                                                                                                                                                                                                                                                                                                        | —                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| **NotificationPreference**                 | user, event type, push/SMS                                                                                                                                                                                                                                                                                                                                                      | —                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| **AuditLog**                               | actor, action, subject, before/after, at (cash settlements, price edits "آخر تعديل", staff suspension, account change, hidden questions)                                                                                                                                                                                                                                        | —                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| **TransferAccount / AccountChangeRequest** | bank (مصرف الجمهورية), account/IBAN (masked ••• 5678), holder name, Tayser ownership check, bank beneficiary confirmation                                                                                                                                                                                                                                                       | `pending_otp` · `under_review` قيد المراجعة · `bank_confirming` · `active` · `rejected` (الحساب لا يطابق السجل)                                                                                                                                                                                                                                                                                                                                                |
| **OnboardingTour / HelpContent**           | per-page 3 guide steps + FAQ, tour completed flag                                                                                                                                                                                                                                                                                                                               | —                                                                                                                                                                                                                                                                                                                                                                                                                                                             |

### Notifications the merchant web triggers or receives (from captions)

Receives: new order (with 24 h deadline), deadline < 2 h, auto-reject, customer cancelled, limit changed, customer confirmed in-store sale, sale session expired, customer rejected, limit-request updates (customer approved/rejected, bank decision), exchange request, exchange escalated, customer dispute, bank transfer received/late, failed deductions, invoice issued (and 5 days before auto-debit), invoice overdue reminder, bundle auto-stopped, low stock, new chat/question, ticket reply, new-device login (owner), password changed (owner), application status changes (SMS + email), store suspended.
Triggers to others: customer push on accept / partial reject (new installment) / full reject (reason, limit restored) / ready / pickup delivered / delivery failed (choose alternative in 24 h) / rescheduled / exchange decisions; SMS to driver on assignment; SMS invite to staff; SMS signup link to unregistered customer; customer push+SMS reminder for limit approval; asker notified on product answer.

---

## 5. Cross-system dependencies

| Merchant Web action                  | Depends on / triggers in other system                                                                                                                                                                                                                                                 |
| ------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Store application submit             | **Admin (Tayser Ops)** reviews: approve / request missing items / reject; then merchant agreement OTP. **Bank** confirms transfer-account beneficiary; **Tayser** verifies ownership (GS1-02, GS1-03, GS1-05).                                                                        |
| Transfer account change (MW-11.4)    | Owner OTP → **Admin** ownership check → **Bank portal** beneficiary confirmation; bank pauses/keeps transfers on old account until done (GS9).                                                                                                                                        |
| In-store sale (MW-1.2)               | **Customer app**: scan QR / accept link, choose plan, confirm with code; customer must be activated by **Bank** (GS2); availability check against **Bank** limit (integration); unregistered → customer signup.                                                                       |
| Accept order (MW-3.2)                | **Bank**: pin/lock installment plan (integration; failure pauses deadline). **Customer app** notified. Auto-reject at 24 h visible in **Admin** (GS5-05). Cash orders only if **Admin** cash key enabled for store (GS12-02/03).                                                      |
| Partial reject                       | **Customer app**: recalculated installment, can cancel within 24 h.                                                                                                                                                                                                                   |
| Pickup code handover (MW-1.4/4.1)    | Code generated in **Customer app**; delivery **starts plan at Bank** (installment schedule, monthly deductions).                                                                                                                                                                      |
| Limit increase (MW-8)                | **Customer app** approval (48 h) → **Bank portal** employee (≤50%) / manager second approval → new limit to customer + store.                                                                                                                                                         |
| Installments (MW-6)                  | **Bank** deduction file (25th/28th), manual mode, reconciliation; month close; failures → moved to end; 3 failures → **Admin** flag. Salary transfer alerts from **Bank/Admin** (GS11-02). Fraud freeze from **Admin** stops orders before delivery (GS11-05).                        |
| Bank transfers (MW-6.3)              | **Bank** monthly transfer to store with reference.                                                                                                                                                                                                                                    |
| Tayser invoice (MW-7)                | **Admin finance** issues invoice monthly on collected base, verifies transfers (≤1 business day), links transfers without invoice #, sends reminders; after 30 days overdue proposes suspension with second approval (GS8-04). Auto-debit executed by **Bank** from monthly transfer. |
| Store suspension / share rate change | **Admin** (second approval) → shown on MW-1.0 suspended state (GS12-04).                                                                                                                                                                                                              |
| Catalog policy                       | **Admin** sets category eligibility (cash-only), hides reported products → store notified (GS1-07).                                                                                                                                                                                   |
| Exchange dispute                     | **Customer app** appeal within 48 h → **Admin/support** arbitration; final decision to both (GS10-02). Timeouts escalate to support.                                                                                                                                                  |
| Chats / Q&A                          | **Customer app** opens chat from order; product answers shown in customer app product page; ratings from customer (GS6-06) shown on store page.                                                                                                                                       |
| Support tickets                      | **Admin support** inbox; routed to the right team; bot after hours (GS13-03).                                                                                                                                                                                                         |
| SMS/voice provider                   | OTPs, driver SMS, invites, signup links (integration with failure states).                                                                                                                                                                                                            |
| OCR service                          | CR & passport reading (failure state).                                                                                                                                                                                                                                                |
| Mobile merchant app                  | Same features with `M-` codes; drafts resumable cross-device; staff use both (suspension revokes both).                                                                                                                                                                               |

---

## 6. Open questions / gaps for the owner

1. Finance visibility for branch manager (persona sees «المالية» rail) vs doc "finance = owner".
2. Pricing sample: plan 12 × 375.00 = 4,500 equals the variant "cash price" 4,500 in quick edit — conflicts with "customer price = store × 1.2". Also invoice 7,787.50 ≠ 48,275 ÷ 6. Need the exact share base (installments collected + cash? rate p per store vs fixed 1/6).
3. Reject reasons (orders, exchanges, delivery failure), limit-request reasons, export types, inspection-arrival methods, what-if scenario inputs, staff roles radio labels: only present as instance overrides — read in Figma when MCP quota resets (node ids in tables).
4. In-store link code validity: KPI says "الرمز صالح 10 دقائق" while confirmation timeout screen says 30 min.
5. Activation checklist "4 steps" content (2 of 4 shown) not extractable.
6. Language toggle (MW-11.5) implies AR + EN UI.
