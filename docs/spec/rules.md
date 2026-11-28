# Tayser V2 (تيسير V2) — Business Rules Digest

Source: Figma file `t7QfCOvy3sUNLvsDCMkv8Y`, read-only extraction, 2026-11-28.
Pages read: `4004:1148` (📜 V2 · القواعد ونموذج العمل, all 11 sections), `2112:246` (display rule `4033:948`), `291:4` (Getting Started), `364:4` (Design System Guide, partial; see note), `6:3145` (Information Architecture), `6:3142` (Flows), `277:4` (Changelog: v2.0 card plus releases 3.0, 3.1 and 3.2).

How to read the tables: each "Doc/Rule Row" has two columns. **القاعدة** (rule name) is on the right and **التفاصيل** (detail) is on the left. Below, each table has the columns `القاعدة | التفاصيل`. The Arabic is verbatim and uses Libyan dialect.

Terms used in the English text:

- **p** = the merchant's agreed Tayser percentage (نسبة التاجر), for example 0.20.
- **LYD** (د.ل) = Libyan dinar.
- **Deduction day** = salary day (يوم نزول المرتب).
- **Available** (المتاح) = the customer's monthly capacity.

---

## Section 0 · اقرأ أولاً · شن هو تيسير V2 (node 4006:858)

**Intro (verbatim):** نموذج ثاني أبسط تحت نفس اسم تيسير. مش مرابحة: التاجر يبيع بالتقسيط مباشرة، والمصرف دوره يخصم القسط من المرتب كل شهر ويحوّله للتاجر. V1 (المرابحة) يبقى نظام منفصل.

| القاعدة        | التفاصيل                                                                                                                          |
| -------------- | --------------------------------------------------------------------------------------------------------------------------------- |
| الفكرة         | الزبون يشري توا ويدفع بعدين. القسط ينخصم من مرتبه كل شهر ويمشي للتاجر مباشرة.                                                     |
| الأطراف         | الزبون · التاجر (وسائقيه) · المصرف · تيسير (الإدارة). ما فيش تأمين ولا ضامن ولا مرابحة في V2.                                        |
| الأنظمة الستة   | تطبيق الزبون · تطبيق التاجر · لوحة التاجر (ويب) · تطبيق السائق · لوحة المصرف (ويب) · لوحة تيسير (ويب).                            |
| المخاطرة       | على التاجر. لو الخصم فشل، التاجر هو اللي ما يستلمش القسط.                                                                         |
| دخل تيسير      | نسبة متفق عليها مع كل تاجر تنضاف على سعره. التاجر يدفعها لتيسير خارج نظام المصرف، والمحاسبة تتابعها.                              |
| كيف نقرا الملف | كل فلو في Section لحاله، مرقّمة 1، 2، 3 جنب بعض من اليمين لليسار. داخل كل Section: المسار الأساسي في صف، والحالات الخاصة في صف تحته. |

**Requirements:**

- R0.1 V2 is direct installment selling, not Murabaha. The merchant is the seller and the creditor. Each month the bank deducts the installment from the customer's salary and transfers it to the merchant. V1 (Murabaha) is a separate system and is out of scope.
- R0.2 There are four party types: **Customer**, **Merchant** (which owns **Drivers**), **Bank**, and **Tayser** (admin/operator). V2 has no insurance/takaful, no guarantor, and no Murabaha entities.
- R0.3 There are six client systems: Customer app (mobile), Merchant app (mobile), Merchant web dashboard, Driver app (mobile), Bank web dashboard, Tayser admin web dashboard.
- R0.4 The merchant carries the credit risk. When a deduction fails, the merchant does not get that installment. Neither Tayser nor the bank covers the loss.
- R0.5 Tayser earns a per-merchant agreed percentage that is added on top of the merchant's price. The merchant pays it to Tayser **outside the bank system**. Tayser's accounting module tracks it as a receivable from the merchant.

_No example box in this section._

---

## Section 1 · الحد الشهري والموافقة (node 4006:898)

**Intro:** كم يقدر الزبون يدفع في الشهر. المصرف يعطينا الرقم الحقيقي، والنظام يتحقق منه أوتوماتيك مع كل طلب.

| القاعدة         | التفاصيل                                                                                                                       |
| --------------- | ------------------------------------------------------------------------------------------------------------------------------ |
| الحد الأساسي     | مجموع كل الأقساط الشهرية ما يتعداش 33% من المرتب.                                                                               |
| المتاح الحقيقي  | المتاح = 33% من المرتب − كل الخصومات الموجودة (تقسيط ثاني، مرابحة، قروض) من تيسير أو من برا. الرقم يجي من نظام المصرف.         |
| موافقة مرة وحدة | المصرف يوافق على الزبون مرة وحدة (أوتوماتيك بالربط أو يدوي حسب المصرف). بعدها كل طلب يتحقق أوتوماتيك بدون خطوة من المصرف.      |
| أكثر من تاجر    | كل تاجر بخطته. لو مجموع الأقساط الجديدة + القديمة فوق المتاح، الطلب ينرفض ونعرضوا للزبون شن يقدر يدير.                          |
| رفع الحد        | استثناء: التاجر يطلب رفع الحد لزبون معيّن، والمصرف يقرر. ممكن يتعدى 50%.                                                        |
| المرتب          | الزبون يتعهد ما يحوّلش مرتبه طول ما عنده خطة شغالة. لو المصرف بلّغ إن المرتب اتحوّل: تنبيه للتاجر وتيسير، ويتوقف الشراء بالتقسيط. |

**Requirements:**

- R1.1 The base cap is: the sum of **all** of the customer's monthly installment obligations must be ≤ 33% of monthly salary.
- R1.2 Available = 0.33 × salary − all existing monthly deductions. Existing deductions include other installment plans, Murabaha, and loans, whether from Tayser or from third parties. The **bank** is the source of truth for this figure: Tayser receives it from the bank system and does not compute it from self-declared data.
- R1.3 The bank approves a customer **once**. Approval is automatic through the bank integration or manual through the bank dashboard, depending on the bank. After that, every order is validated against Available automatically, with no bank action per order. The customer activation state machine follows flow C-2: data → work & salary → pledge & consent → _under bank review_ → _activated_ or _rejected by bank_.
- R1.4 Multi-merchant cart: each merchant's items form a **separate plan**, and the customer picks a plan per merchant. Validation rule: Σ(new monthly installments across all merchants in the order) + Σ(existing installments) ≤ Available. If this fails, reject the order and show the customer what they _can_ do (alternatives such as a longer plan or fewer items; see screen C-4.7 فوق المتاح).
- R1.5 Limit increase is an exception. A **merchant** requests a higher limit for a specific customer, and the **bank** decides. The approved limit may exceed 50% of salary. Section 10 adds that above 50% needs a bank **manager**.
- R1.6 Salary-transfer pledge: during activation the customer pledges not to move their salary to another bank while any plan is active. When the bank reports that the salary was moved:
    - (a) alert the merchant(s) and Tayser;
    - (b) block the customer from new installment purchases.

    There is a bank screen B-8.1 مرتب اتحوّل and a bank nav item تنبيهات المرتب.

**Example · سالم الورفلي** (verbatim):

- المرتب 2,400.00 د.ل · 33% = 792.00 د.ل
- عنده قرض سيارة 380.00 د.ل · المتاح 412.00 د.ل في الشهر
- سامسونج 12 × 375.00 + سماعات 12 × 30.00 = 405.00 ✓ ينقبل

Arithmetic check:

- 2,400.00 × 0.33 = 792.00 ✓
- 792.00 − 380.00 = 412.00 ✓
- 375.00 + 30.00 = 405.00 ≤ 412.00 ✓, so the order is accepted.
- The 375.00 matches the Section 2 example: customer price 4,500 / 12. The two items are on 12-month plans, possibly from different merchants.

---

## Section 2 · التسعير ونسبة تيسير (node 4006:943)

**Intro:** كل تاجر عنده نسبة متفق عليها تنضاف على أسعاره. التاجر يحط سعرين، والزبون يشوف السعر بعد النسبة.

| القاعدة            | التفاصيل                                                                                                                          |
| ------------------ | --------------------------------------------------------------------------------------------------------------------------------- |
| نسبة كل تاجر       | تنحط وقت فتح حساب التاجر في لوحة تيسير (مثلاً الواثقون 20%). كل تاجر واتفاقه. تعديلها يحتاج موافقة ثانية.                           |
| سعرين لكل منتج     | التاجر يحط سعر الكاش وسعر التقسيط. ينشر المنتج مباشرة بدون موافقة تيسير.                                                          |
| سعر التقسيط للزبون | سعر التاجر للتقسيط × (1 + النسبة). مثال 20%: 3,750 · 4,500.00 د.ل                                                                 |
| سعر الكاش للزبون   | سعر التاجر للكاش × (1 + نص النسبة). مثال 10%: 3,600 · 3,960.00 د.ل                                                                |
| الخطط              | التاجر يحدد الخطط (3، 6، 12…) وأقل وأعلى قسط شهري. القسط = سعر التقسيط للزبون ÷ عدد الشهور، بخانتين عشريتين، وآخر قسط ياخذ الفرق. |
| اللي يشوفه الزبون  | سعر واحد نهائي لكل طريقة. ما يشوفش نسبة تيسير ولا سعر التاجر الأصلي.                                                                |

**Requirements:**

- R2.1 Each merchant has one Tayser percentage `p`. It is set by Tayser admin when the merchant account is created (screen A-3.2 إضافة تاجر). Changing `p` (A-3.3 تعديل النسبة) requires **second-person approval** (maker-checker) and is audit-logged.
- R2.2 Each product has two merchant-entered prices: `merchant_cash_price` and `merchant_installment_price`. The merchant publishes products **without Tayser approval**.
- R2.3 Customer installment price = `merchant_installment_price × (1 + p)`.
- R2.4 Customer cash price = `merchant_cash_price × (1 + p/2)`. The cash uplift is half the percentage.
- R2.5 The merchant configures:
    - the plan durations it offers (examples 3, 6, 12; the Changelog 3.2 restricts this to 3/6/12 only, see Open questions);
    - a **minimum and maximum monthly installment** amount.
- R2.6 Installment schedule: `installment = round(customer_installment_price / months, 2 decimals)`. The **last installment absorbs the rounding difference**, so that the sum of installments equals the customer price exactly.
- R2.7 The customer sees exactly one final price per payment method (cash / installment). The customer never sees `p` or the merchant's base prices. Every API and resource exposed to the customer must hide those fields.

**Example · الريادة للإلكترونيات · نسبة 20%** (verbatim):

- سامسونج A55: سعر التاجر للتقسيط 3,750.00 · للزبون 4,500.00 = 12 × 375.00
- حصة تيسير من كل قسط = 375.00 × 20 ÷ 120 = 62.50 د.ل · صافي التاجر 312.50 د.ل
- نفس المنتج كاش: 3,600.00 · 3,960.00 · حصة تيسير 360.00 د.ل

Arithmetic check:

- 3,750 × 1.20 = 4,500.00 ✓
- 4,500 / 12 = 375.00 ✓. There is no rounding remainder here.
- Tayser share per installment = 375 × 0.20 / 1.20 = 62.50 ✓
- Merchant net = 375 − 62.50 = 312.50 = 3,750 / 12 ✓
- Cash: 3,600 × 1.10 = 3,960.00 ✓, and the Tayser share = 3,960 × 0.10 / 1.10 = 360.00 ✓ (= 3,600 × 0.10).
- Note: the merchant names "الواثقون 20%" in the rules table and "الريادة للإلكترونيات 20%" in the example are both illustrative.

---

## Section 3 · الخصم الشهري والتحويل (node 4006:988)

**Intro:** المصرف يخصم القسط من المرتب يوم نزول المرتب، ويحوّل المبلغ كامل للتاجر. تحويل واحد دائماً.

| القاعدة                       | التفاصيل                                                                                                                                                |
| ----------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------- |
| تحويل واحد                    | المصرف يحوّل القسط كامل لحساب التاجر. ما فيش تقسيم بين التاجر وتيسير عند المصرف.                                                                         |
| الطريقة الأوتوماتيك (المعتمدة) | تيسير يبعت الجدول الشهري بالربط (API). المصرف يخصم ويرجّع النتيجة لكل زبون، والتحويل للتاجر يصير أوتوماتيك.                                              |
| الطريقة اليدوية               | للمصارف بدون ربط: تيسير يطلّع كشف شهري لكل تاجر: كل زبون، كم ينخصم منه، ولمين يمشي. المصرف يخصم في نظامه ويعلّم النتيجة في اللوحة (واحد واحد أو بالجملة). |
| التأكيد                       | في اليدوي ما فيش قسط ينعلّم مدفوع أوتوماتيك. يبقى 'بانتظار تأكيد المصرف' لين المصرف يأكّد.                                                                |
| اللي يشوفه المصرف             | قابل للخصم · تم الخصم · متأخر · فشل · في إعادة المحاولة · تم التحويل للتاجر.                                                                            |
| يوم الخصم                     | يوم نزول المرتب (مثال 25 من كل شهر). أول قسط في أول يوم خصم بعد الاستلام.                                                                                 |

**Requirements:**

- R3.1 The bank sends one transfer per installment. It transfers the **full installment** to the merchant's bank account. The bank never splits money between the merchant and Tayser.
- R3.2 Each bank has an integration mode: `automatic` (API, the preferred mode) or `manual`.
    - **Automatic:** Tayser pushes the monthly deduction schedule to the bank API. The bank deducts and returns a per-customer result. The transfer to the merchant then happens automatically.
    - **Manual:** Tayser generates a monthly statement **per merchant** that lists each customer, the amount to deduct, and the beneficiary. The bank deducts in its own core system, then marks results in the bank dashboard one by one or in bulk (screens B-5.2 الكشف اليدوي, B-5.3 تعليم بالجملة).
- R3.3 In manual mode, no installment is ever auto-marked as paid. It stays in **"بانتظار تأكيد المصرف" (pending bank confirmation)** until the bank confirms.
- R3.4 The installment/deduction statuses shown to the bank are:
    - `قابل للخصم` (due / deductible)
    - `تم الخصم` (deducted)
    - `متأخر` (late)
    - `فشل` (failed)
    - `في إعادة المحاولة` (retrying)
    - `تم التحويل للتاجر` (transferred to merchant)

    Manual mode adds `بانتظار تأكيد المصرف` (pending bank confirmation).

- R3.5 The deduction day is the customer's salary day, for example the 25th of each month. This makes it a per-bank or per-customer attribute. The **first installment** falls on the first deduction day **after the order is received/delivered** (see R7.6).

_No example box in this section._

---

## Section 4 · لو الخصم فشل (node 4006:1028)

**Intro:** المرتب نزل ناقص أو تأخر. القواعد بسيطة وبدون غرامات.

| القاعدة        | التفاصيل                                                                                    |
| -------------- | ------------------------------------------------------------------------------------------- |
| إعادة المحاولة | المصرف يعاود الخصم في نفس الشهر (مثلاً بعد 3 و7 أيام).                                        |
| خصم جزئي       | لو المرتب يغطي جزء بس من القسط، يتحسب فاشل. ما ناخذوش جزء.                                  |
| آخر الخطة      | لو فشل بعد إعادة المحاولة، القسط يتنقل لآخر الخطة والخطة تطول شهر.                           |
| بدون غرامات    | ما فيش رسوم تأخير.                                                                          |
| التنبيهات      | التاجر والزبون يوصلهم إشعار. مستحق تيسير على هذا القسط يستنى لين ينخصم فعلاً.                 |
| 3 شهور         | بعد 3 أقساط فاشلة، الحساب يتعلّم للمتابعة عند التاجر والمصرف، ويتوقف الشراء بالتقسيط للزبون. |

**Requirements:**

- R4.1 After a failed deduction, the bank retries within the **same month**. The example offsets are +3 and +7 days after the deduction day. Changelog 3.2 fixes this as day 25 for the first attempt and day 28 for the second (see Open questions).
- R4.2 Partial deductions are not allowed. If the available salary covers only part of the installment, the attempt counts as **failed** and nothing is taken. Each attempt is all-or-nothing.
- R4.3 If all retries in the month fail, that installment is **moved to the end of the plan**: the plan grows by one month and gets a new due date one month after the current last installment. There is no rescheduling of amounts.
- R4.4 There are no late fees and no penalties of any kind.
- R4.5 On failure, notify the merchant and the customer. Tayser's share on that installment is **not accrued** until the installment is actually deducted (see R5.1).
- R4.6 After **3 failed installments**, the account is flagged for follow-up in the merchant and bank views, and the customer is **blocked from new installment purchases**. It is unclear whether the 3 failures must be consecutive or are counted cumulatively (see Open questions).

_No example box in this section._

---

## Section 5 · مستحقات تيسير والمحاسبة (node 4007:928)

**Intro:** التاجر يستلم كل شي، وتيسير يتابع كم له عند كل تاجر. الدفع لتيسير يصير برا نظام المصرف، ونظام المحاسبة يسجّله.

| القاعدة            | التفاصيل                                                                                                       |
| ------------------ | -------------------------------------------------------------------------------------------------------------- |
| التقسيط            | مستحق تيسير ينحسب شهر بشهر، على الأقساط اللي المصرف حوّلها فعلاً للتاجر بس. القسط الفاشل ما عليهش مستحق لين ينخصم. |
| حصة تيسير من القسط | القسط × النسبة ÷ (1 + النسبة).                                                                                 |
| الكاش              | مستحق وقت البيع: السعر × نص النسبة ÷ (1 + نص النسبة).                                                          |
| كشف شهري لكل تاجر  | المستحق هذا الشهر · المدفوع · الباقي · المتأخر من شهور قبل. التاجر يشوف نفس الكشف في تطبيقه ولوحته.            |
| تسجيل الدفع        | موظف مالية تيسير يسجّل الدفعة: المبلغ، التاريخ، الطريقة (تحويل، صك، كاش)، وصورة الإيصال. التاجر يوصله إشعار.     |
| التأخير            | تذكير بعد 7 أيام من نهاية الشهر. بعد 30 يوم يتوقف البيع بالتقسيط عند التاجر لين يسدد (المدد قابلة للتعديل).    |

**Requirements:**

- R5.1 Installment sales: Tayser's receivable accrues **monthly**, and only on installments the bank has **actually transferred** to the merchant. Failed or pending installments accrue nothing until they are deducted.
- R5.2 Tayser share per installment = `installment × p / (1 + p)`.
- R5.3 Cash sales: Tayser's receivable is due **at time of sale** and equals `customer_cash_price × (p/2) / (1 + p/2)`. This equals `merchant_cash_price × p/2`.
- R5.4 Each merchant gets a monthly statement with these fields:
    - due this month
    - paid
    - remaining
    - overdue carried from previous months

    The merchant sees the same statement in the Merchant app (M-6.2 مستحقات تيسير) and in Merchant web (MW-4.2 كشف حساب تيسير).

- R5.5 Payment recording: a Tayser **finance staff member** records each merchant payment with:
    - amount
    - date
    - method: one of `transfer` (تحويل), `cheque` (صك), `cash` (كاش)
    - receipt image (upload)

    The merchant is notified when a payment is recorded (screen A-5.3 تسجيل دفعة).

- R5.6 Dunning: send a reminder **7 days after month end** if the statement is unpaid. At **30 days**, the merchant's ability to sell on installments is suspended until the merchant settles. Both durations are configurable, and per Section 10 a change needs second approval.

**Example · الريادة · نوفمبر 2026** (verbatim):

- الأقساط المحوّلة 46,800.00 د.ل · حصة تيسير 7,800.00 د.ل
- مبيعات كاش 19,800.00 د.ل · حصة تيسير 1,800.00 د.ل
- المستحق 9,600.00 · المدفوع 6,000.00 · الباقي 3,600.00 د.ل

Arithmetic check (p = 20%):

- 46,800 × 0.20 / 1.20 = 7,800.00 ✓
- 19,800 × 0.10 / 1.10 = 1,800.00 ✓. Here 19,800 is the customer cash price total and the merchant base is 18,000.
- 7,800 + 1,800 = 9,600.00 ✓
- 9,600 − 6,000 = 3,600.00 ✓
- No prior-month arrears are included.

---

## Section 6 · الشراء كاش ومفتاح التشغيل (node 4007:973)

**Intro:** التقسيط دايماً شغال. الشراء كاش (نقدي أو بطاقة) يقدر تيسير يظهره أو يخفيه للتطبيق كامل.

| القاعدة       | التفاصيل                                                                             |
| ------------- | ------------------------------------------------------------------------------------ |
| مفتاح واحد    | إعداد في لوحة تيسير يشغّل أو يطفّي الشراء كاش لكل التطبيق، مش لتاجر واحد ولا منتج واحد. |
| لما يكون شغال | الزبون يشوف سعرين ويختار: كاش (نقدي عند الاستلام أو بطاقة) أو تقسيط.                   |
| لما يكون مطفي | سعر الكاش وزر 'اشري كاش' يختفوا من كل مكان. الطلبات الكاش المفتوحة تكمّل عادي.        |
| زبون مش مفعّل  | لو الكاش مطفي والزبون ما تفعّلش للتقسيط بعد، يقدر يتصفح ويحط في السلة بس.             |
| الحوكمة       | التغيير يحتاج موافقة مسؤول ثاني، وينسجل في سجل التدقيق.                              |

**Requirements:**

- R6.1 Installment purchasing is always enabled.
- R6.2 One **global** boolean setting, `cash_purchase_enabled`, lives in the Tayser admin (A-7.1 مفتاح الشراء كاش). It applies app-wide and has no per-merchant or per-product variant.
- R6.3 When the setting is ON, the customer sees both prices and chooses one method:
    - cash: cash on delivery/pickup, or card;
    - installment.
- R6.4 When the setting is OFF:
    - the cash price and the "اشري كاش" button are hidden everywhere, in API responses as well as UI (screen C-3.5 المنتج · الكاش مطفي);
    - open cash orders created earlier continue to completion normally.
- R6.5 When cash is OFF and the customer is not yet activated for installments, the customer can browse and add to cart only. Checkout is blocked until activation.
- R6.6 Changing the setting requires approval by a **second admin** (A-7.2 بانتظار الموافقة) and is written to the audit log.

_No example box in this section._

---

## Section 7 · الاستلام والتوصيل والسائقين (node 4007:1008)

**Intro:** كل طلب: استلام من المحل أو توصيل. التاجر يدير سائقيه من تطبيقه.

| القاعدة         | التفاصيل                                                                                       |
| --------------- | ---------------------------------------------------------------------------------------------- |
| طريقة الاستلام    | الزبون يختار استلام من المحل أو توصيل لعنوانه (حسب اللي يوفره التاجر).                          |
| حسابات السائقين | التاجر يفتح حساب لكل سائق (الاسم، الهاتف). السائق يدخل لتطبيق السائق برمز.                      |
| التوزيع         | التاجر يعيّن الطلب لسائق. الحالات: جاهز · معيّن · في الطريق · تم التسليم · ما تمّش.                |
| رمز التسليم     | الزبون يعطي السائق أو المحل رمز من 4 أرقام. بدونه ما ينعلّمش تم التسليم.                        |
| كاش مع السائق   | طلبات الكاش: السائق يستلم المبلغ ويسلّمه للتاجر، والتاجر يأكّد الاستلام. النظام يبيّن الفرق لو فيه. |
| أول قسط         | الخطة تبدا بعد التسليم. أول قسط في أول يوم خصم بعدها.                                          |

**Requirements:**

- R7.1 Each order (per merchant) has a fulfilment method: `pickup` (from the store) or `delivery` (to a customer address). Only the methods that merchant offers are available, so the merchant needs flags for which methods it supports.
- R7.2 The merchant creates driver accounts with name and phone. Drivers belong to exactly one merchant. A driver logs into the Driver app with a **code** (OTP or PIN; see Open questions).
- R7.3 The merchant assigns a delivery order to a driver. Delivery statuses:
    - `جاهز` (ready)
    - `معيّن` (assigned)
    - `في الطريق` (out for delivery)
    - `تم التسليم` (delivered)
    - `ما تمّش` (failed / not delivered)
- R7.4 Handover code: the customer has a **4-digit code** (screen C-5.3 رمز التسليم). The driver or store enters it, and an order cannot be marked delivered without the correct code. This applies to pickup too.
- R7.5 Cash orders:
    - the driver collects the cash and hands it to the merchant;
    - the merchant confirms receipt (M-5.4 الكاش مع السائقين);
    - the system shows any discrepancy between the expected and the confirmed amount.

    This needs a per-driver cash ledger: collected, handed over, difference.

- R7.6 The installment plan **starts at delivery**. The first installment falls on the first deduction day after the delivery date.

_No example box in this section._

---

## Section 8 · المحاسبة والمساعد المحاسبي (node 4007:1048)

**Intro:** كل حركة فلوس تنسجل كقيد محاسبي أوتوماتيك عند كل طرف، مع مساعد يراجع ويطلّع التنبيهات.

| القاعدة          | التفاصيل                                                                                                                  |
| ---------------- | ------------------------------------------------------------------------------------------------------------------------- |
| القيود           | كل حدث (بيع، تسليم، خصم، تحويل، فشل، دفعة لتيسير) يعمل قيد مزدوج أوتوماتيك. ما فيش إدخال يدوي إلا الدفعات اللي برا النظام. |
| التاجر           | المتوقع يستلمه كل شهر (لكل زبون) · المستلم · حصة تيسير · المتأخر والفاشل · كشف حساب وتصدير.                               |
| المصرف           | جدول الخصم الشهري · المخصوم مقابل المستحق · التحويلات للتجار · المتأخر حسب العمر · إقفال الشهر.                            |
| تيسير            | المستحق من كل تاجر · المدفوع · الباقي · أعمار الديون · مطابقة سجلاتنا مع المصرف · إيراد الشهر.                             |
| المساعد المحاسبي | مطابقة أوتوماتيك وتنبيه على أي فرق · قائمة مهام إقفال الشهر · تنبيهات التأخير · تسأله عن أي رقم ويرد بالمصدر.             |
| الضوابط          | ما ينمسحش قيد، يتعدّل بقيد عكسي. كل تعديل يدوي بسبب ويحتاج موافقة ثانية.                                                   |

**Requirements:**

- R8.1 A double-entry ledger with automatic journal entries for these events:
    - sale
    - delivery
    - deduction
    - transfer
    - failure
    - payment to Tayser

    Entries are kept per party (merchant, bank, Tayser books). The only manual entries allowed are off-system payments, such as merchant → Tayser settlements.

- R8.2 Merchant accounting views:
    - expected receipts per month (per customer)
    - received
    - Tayser share
    - late/failed
    - account statement with export
- R8.3 Bank accounting views:
    - monthly deduction schedule
    - deducted vs due
    - transfers to merchants
    - arrears by age (aging buckets)
    - month-end close (B-6.1 إقفال الشهر)
- R8.4 Tayser accounting views:
    - due per merchant
    - paid
    - remaining
    - debt aging
    - reconciliation of Tayser records vs bank records (A-5.4 المطابقة مع المصارف)
    - monthly revenue
- R8.5 Accounting assistant (present in Merchant web, Bank web and the Tayser surfaces):
    - automatic reconciliation with alerts on any mismatch
    - month-close task checklist
    - late-payment alerts
    - Q&A: the user asks about any figure, and the answer cites its source (traceability from each number to its ledger entries)
- R8.6 Controls:
    - journal entries are immutable and are never deleted;
    - corrections are made by reversing entries;
    - every manual adjustment needs a reason and **second-person approval**.

_No example box in this section._

---

## Section 9 · بحوث العمليات · التحليلات والتوصيات (node 4007:1088)

**Intro:** قسم صغير عند كل طرف: أرقام تهمه، توقعات، وتوصيات عملية مع الأثر المتوقع، ومحاكي "شن لو".

| القاعدة     | التفاصيل                                                                                                                                                    |
| ----------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------- |
| التاجر      | أكثر خطة تبيع وأكثر خطة تفشل · توقع الفلوس الجاية · وقت إعادة التخزين · ضغط السائقين ووقت التوصيل · مبيعات ضاعت بسبب الحد.                                  |
| المصرف      | توقع التحصيل · نسبة الفشل حسب جهة العمل والقطاع والمرتب · استعمال الحد · نتائج رفع الحد · أحسن يوم لإعادة المحاولة · تركّز المخاطر عند التجار · زمن الموافقة. |
| تيسير       | قمع الزبون (تصفح، تفعيل، طلب) · الرفض بسبب الحد · توقع الإيراد · صحة كل تاجر · سرعة كل مصرف · الطلب حسب الفئة.                                               |
| الزبون      | متاحك الشهري، وأحسن خطة لهذا الشراء.                                                                                                                        |
| شكل التوصية | عنوان · ليش (الرقم اللي وراها) · الأثر المتوقع · زر تطبيق أو تجاهل.                                                                                          |
| المحاكي     | غيّر الخطط أو النسبة أو أيام الخصم، وشوف أثرها على المبيعات والتحصيل.                                                                                        |

**Requirements:**

- R9.1 Merchant analytics:
    - best-selling plan and most-failing plan
    - cash-flow forecast
    - restock timing
    - driver load and delivery time
    - sales lost because of the limit

    The last item means rejected orders must be stored with a reason.

- R9.2 Bank analytics:
    - collection forecast
    - failure rate by employer, sector and salary band (employer and sector must be captured at activation)
    - limit utilisation
    - limit-increase outcomes
    - best retry day
    - risk concentration by merchant
    - approval lead time (approval timestamps must be stored)
- R9.3 Tayser analytics:
    - customer funnel (browse → activate → order), which requires event tracking
    - rejections due to the limit
    - revenue forecast
    - health per merchant
    - speed per bank
    - demand by category
- R9.4 Customer: show monthly Available and the "best plan for this purchase".
- R9.5 Recommendation object: title, why (the figure behind it), expected impact, and Apply / Dismiss actions. The recommendation state (applied/dismissed) must be persisted.
- R9.6 What-if simulator (Merchant web MW nav "المحاكي"): change the plans, the percentage, or the deduction days, and see the effect on sales and collections. The simulation is read-only and does not change live configuration.

_No example box in this section._

---

## Section 10 · الصلاحيات والحوكمة (node 4007:1128)

**Intro:** قرارات الفلوس والسياسات تحتاج شخصين، وكل شي ينسجل.

| القاعدة                | التفاصيل                                                                      |
| ---------------------- | ----------------------------------------------------------------------------- |
| موافقة ثانية           | تغيير نسبة تاجر · مفتاح الكاش · تعديل قيد محاسبي · تغيير مدد التذكير والإيقاف. |
| المصرف                 | الموافقة على الزبائن ورفع الحد قرار المصرف. رفع الحد فوق 50% يحتاج مدير.      |
| تيسير ما يقررش التمويل | لوحة تيسير تتابع وتصعّد، لكن ما توافقش ولا ترفض زبون.                           |
| البيانات الحساسة       | الرقم الوطني والمرتب مخفيين. الإظهار بسبب، لمدة 5 دقايق، وينسجل.               |
| سجل التدقيق            | كل تغيير فيه: مين، متى، القيمة قبل وبعد، والسبب.                              |

**Requirements:**

- R10.1 Maker-checker (second-person approval) is mandatory for:
    - (a) changing a merchant's percentage `p`;
    - (b) the global cash toggle;
    - (c) manual adjustment of an accounting entry;
    - (d) changing the dunning durations (reminder: 7 days, suspension: 30 days).

    The approver must be a different user from the requester. Pending approvals appear in A nav "الموافقات المعلقة".

- R10.2 Customer approval and limit increases are **bank** decisions. A limit increase above **50%** of salary requires a bank user with the **manager** role (B-4.2 قرار المدير).
- R10.3 Tayser admin can monitor and escalate customers but **cannot approve or reject** a customer. Authorization must enforce this.
- R10.4 Sensitive data: the national ID (الرقم الوطني) and salary are masked by default. To reveal them, the user enters a reason. The reveal lasts **5 minutes** and is logged.
- R10.5 Audit log entries record, for every change: who, when, before value, after value, and reason.

_No example box in this section._

---

## Display rule · قاعدة عرض الشاشات في الصفحات · V2 (page 2112:246, node 4033:948 / table 4033:952)

**Intro:** تنطبق على كل الأنظمة.

| القاعدة          | التفاصيل                                                                                            |
| ---------------- | --------------------------------------------------------------------------------------------------- |
| Section لكل فلو  | اسم الـ Section: 'رقم · العنوان'. الأول '0 · اقرأ أولاً'.                                              |
| الترتيب          | الـ Sections جنب بعض أفقياً. فلو 1 على اليمين، والباقي لليسار (RTL). المسافة بينهم 240.              |
| داخل الـ Section | بطاقة عنوان (رقم الفلو، العنوان، وصف، عدد الشاشات) ثم صف 'المسار الأساسي'، وتحته صف 'الحالات الخاصة'. |
| الشاشة           | عنوان (الكود · الاسم) مع شارة الحالة، سطر وصف، وتحتها الشاشة. جوال 390 × 844، ويب 1440 × 1024.       |
| الصف             | أفقي، أول شاشة على اليمين. الفراغ 40 للجوال و80 للويب.                                              |

These are file-organisation rules for the Figma file. They matter for the backend only through the screen-code convention `<System>-<flow>.<screen>`, which uses the prefixes C, M, MW, D (presumably the driver app), B and A. Mobile frames are 390×844 and web frames are 1440×1024.

---

## Product principles (Getting Started 291:4, Design System Guide 364:4)

Getting Started, المبادئ:

| المبدأ         | المعنى                                                                               |
| -------------- | ------------------------------------------------------------------------------------ |
| واضح           | كل شاشة لها مهمة وحدة. المبلغ والتاريخ والخطوة الجاية دايماً ظاهرين.                  |
| شفاف           | السعر والقسط والإجمالي قبل أي تأكيد. ما فيش رقم مخبّي.                                 |
| هادي           | رمادي وأبيض أغلب الوقت، والأخضر للإجراء الأهم بس. على روح Koala: حدود خفيفة وظلال قليلة. |
| عربي من الأساس  | RTL أولاً، أرقام غربية، ونصوص بلهجة قريبة وواضحة.                                      |
| واحد في الأربعة | نفس المكوّنات ونفس الحالات في تطبيق العميل والتاجر وبوابة البنك ولوحة الإدارة.          |

Getting Started, لما تصمم شاشة (behavior-relevant rows):

| الخطوة           | التفاصيل                                                                                       |
| ---------------- | ---------------------------------------------------------------------------------------------- |
| ابدأ بالإطار      | ويب: Sidebar + Top Bar + Page Header على 1440. موبايل: Status Bar + App Bar + Tab Bar على 390. |
| الحالات           | كل شاشة لها: تحميل (Skeleton)، فاضي (Empty State)، خطأ (Alert أو Empty State).                 |
| الأرقام والبيانات | بيانات ليبية حقيقية: أسماء، مدن، أرقام 091/092/094، مبالغ بالدينار.                            |

Design System Guide, افعل ولا تفعل (behavior-relevant rows):

| افعل                    | ما تفعلش                      |
| ----------------------- | ----------------------------- |
| الخطأ تحت الحقل بالسبب  | زر معطّل بدون ما يبان السبب    |
| حالة فارغة بفعل للأمام   | شاشة فاضية بدون توجيه         |
| القسط الشهري جنب أي سعر | سعر كامل بروحه في تطبيق تقسيط |

Design System Guide, الفحص قبل التسليم: الاتجاه → «البداية يمين، الأسهم معكوسة، الأرقام LTR»; النص → «خط واحد، أرقام غربية، ما فيش أقل من 11»; اللمس → «كل هدف لمس 44×44 على الأقل»; المحتوى → «بيانات حقيقية، والمبالغ متسقة بين الأنظمة الأربعة».

Implementable requirements:

- RP.1 Before any confirmation, the customer must be shown the price, the installment and the total. The API must return all three.
- RP.2 Wherever a price is shown in the customer app, the monthly installment is shown next to it. Product and listing resources must therefore include a computed installment, for example for the longest or default plan.
- RP.3 All numbers use Western digits and amounts are in LYD. Phone numbers follow Libyan mobile prefixes 091/092/094. These are useful for validation rules.
- RP.4 Validation errors are field-level and carry a reason. Disabled actions must expose why they are disabled, for example "over Available" or "cash off".
- RP.5 Every screen has loading, empty (with a forward action) and error states.

The "نبرة الكتابة" (voice), "التسمية" (naming), "أي مكوّن؟" and "ورقة التوكنز" tables of the Design System Guide were **not read**, because the Figma MCP call limit was reached. They are visual/copy guidance and probably hold no domain rules, but they should be checked when calls are available again (nodes 364:327, 364:267).

---

## Information Architecture per system (page 6:3145)

Columns are listed in RTL order, so the first listed is the right-most tab or the first sidebar group.

### 1 · 📱 Customer app (جوال · Tab Bar)

- **الرئيسية (Home):** متاحك الشهري · العروض والفئات · الإشعارات
- **تسوّق (Shop):** الفئات · قائمة المنتجات · تفاصيل المنتج (كاش / تقسيط) · صفحة التاجر · البحث
- **طلباتي (My orders):** الطلبات · تفاصيل الطلب وتتبع السائق · رمز التسليم
- **أقساطي (My installments):** المتاح والخطط النشطة · تفاصيل الخطة والجدول · سجل الخصومات · خصم ما تمّش
- **حسابي (My account):** البيانات والعمل والمرتب · تفعيل التقسيط · العناوين · الدعم · الإعدادات
- **خارج التبويبات (outside tabs):** البداية والدخول · السلة · الخطة لكل تاجر · الاستلام أو التوصيل · التأكيد والرمز

### 2 · 🏪 Merchant app (جوال · Tab Bar)

- **الرئيسية:** مستلم هذا الشهر · طلبات جديدة · توصيلات اليوم · مستحق تيسير
- **التوصيل:** لوحة التوصيل · السائقين · إضافة سائق · الكاش مع السائقين
- **الطلبات:** الطلبات · تفاصيل الطلب · تعيين سائق
- **المنتجات:** المنتجات · إضافة منتج بسعرين · خطط التقسيط
- **المزيد:** التحصيل الشهري · مستحقات تيسير · رفع حد لزبون · التحليلات والتوصيات · الحساب المصرفي · الإعدادات

### 3 · 🖥 Merchant web (ويب · Sidebar)

- **الرئيسية:** لوحة الأداء
- **المبيعات:** الطلبات · التوصيل والسائقين · رفع الحد
- **المتجر:** المنتجات والأسعار · إضافة منتج · الخطط
- **المالية:** التحصيل الشهري · كشف حساب تيسير · المساعد المحاسبي
- **التحليلات:** بحوث العمليات · المحاكي
- **الإعدادات:** الحساب المصرفي · المستخدمين. This item implies merchant multi-user accounts; roles are unspecified.

### 4 · Driver app: **missing from the IA page.** Section 4 does not exist; the numbering jumps from 3 to 5.

### 5 · 🏦 Bank web (ويب · Sidebar)

- **لوحة القيادة:** ملخص الشهر
- **العملاء:** طلبات التفعيل · مراجعة زبون · تنبيهات المرتب
- **التجار:** طلبات الربط · تفاصيل التاجر. This means merchants must be linked to/approved by the bank, presumably the bank where their account is held.
- **رفع الحد:** الطلبات · قرار المدير
- **التحصيل:** جدول الخصم (أوتوماتيك) · الكشف اليدوي · الفاشل وإعادة المحاولة · التحويلات للتجار
- **المحاسبة:** إقفال الشهر · المساعد المحاسبي
- **التحليلات:** بحوث العمليات

### 6 · 🛠 Tayser admin web (ويب · Sidebar)

- **الرئيسية:** لوحة القيادة
- **الأطراف:** المصارف · التجار ونسبهم · الزبائن
- **التشغيل:** الطلبات والخطط · الدعم والمحادثات
- **المالية:** مستحقات التجار · كشف تاجر · تسجيل دفعة · المطابقة مع المصارف
- **التحليلات:** بحوث العمليات
- **الإعدادات:** مفتاح الشراء كاش · الموافقات المعلقة · سجل التدقيق

---

## Flows list (page 6:3142)

Format: Flow N · title (screen count) followed by the screens. Screens before "‖" are the main path in order. Screens after "‖" are special cases, the row below the main path in the file.

### 1 · 📱 Customer app (C), 36 screens

1. البداية والدخول (5): C-1.1 البداية → C-1.2 رقم الهاتف → C-1.3 رمز التأكيد → C-1.4 الرئيسية كزائر ‖ C-1.5 الرمز غلط
2. تفعيل التقسيط (7): C-2.1 اشري توا وادفع بعدين → C-2.2 بياناتك → C-2.3 العمل والمرتب → C-2.4 التعهد والموافقة → C-2.5 قيد مراجعة المصرف ‖ C-2.6 تم التفعيل · C-2.7 المصرف رفض. Both outcomes of the bank review are in the special-case row.
3. التسوق (5): C-3.1 الرئيسية → C-3.2 قائمة المنتجات → C-3.3 تفاصيل المنتج → C-3.4 صفحة التاجر ‖ C-3.5 المنتج · الكاش مطفي
4. السلة والطلب (8): C-4.1 السلة → C-4.2 خطة كل تاجر → C-4.3 الاستلام والتوصيل → C-4.4 المراجعة → C-4.5 رمز التأكيد (order confirmation OTP) → C-4.6 تم الطلب ‖ C-4.7 فوق المتاح · C-4.8 الدفع كاش
5. طلباتي والتسليم (4): C-5.1 الطلبات → C-5.2 تفاصيل الطلب → C-5.3 رمز التسليم → C-5.4 تم الاستلام
6. أقساطي (4): C-6.1 أقساطي → C-6.2 تفاصيل الخطة → C-6.3 سجل الخصومات ‖ C-6.4 خصم ما تمّش
7. حسابي والدعم (3): C-7.1 حسابي → C-7.2 العمل والمرتب → C-7.3 الدعم

### 2 · 🏪 Merchant app (M), 23 screens

1. الانضمام (4): M-1.1 بيانات المحل → M-1.2 الحساب المصرفي → M-1.3 قيد المراجعة → M-1.4 تم التفعيل
2. الرئيسية (1): M-2.1 الرئيسية
3. المنتجات والخطط (4): M-3.1 المنتجات → M-3.2 إضافة منتج → M-3.3 خطط التقسيط → M-3.4 تم النشر
4. الطلبات (3): M-4.1 الطلبات → M-4.2 تفاصيل الطلب → M-4.3 تعيين سائق
5. التوصيل والسائقين (4): M-5.1 لوحة التوصيل → M-5.2 السائقين → M-5.3 إضافة سائق → M-5.4 الكاش مع السائقين
6. التحصيل والمحاسبة (3): M-6.1 التحصيل الشهري → M-6.2 مستحقات تيسير ‖ M-6.3 خصم فشل
7. رفع الحد لزبون (2): M-7.1 طلب رفع حد → M-7.2 بانتظار المصرف
8. التحليلات والتوصيات (2): M-8.1 التحليلات → M-8.2 توصية

### 3 · 🖥 Merchant web (MW), 11 screens

1. الرئيسية (1): MW-1.1 لوحة الأداء
2. المتجر والأسعار (3): MW-2.1 المنتجات والأسعار → MW-2.2 إضافة منتج → MW-2.3 الخطط
3. المبيعات والتوصيل (3): MW-3.1 الطلبات → MW-3.2 التوصيل والسائقين → MW-3.3 رفع الحد
4. المالية والمحاسبة (3): MW-4.1 التحصيل الشهري → MW-4.2 كشف حساب تيسير → MW-4.3 المساعد المحاسبي
5. بحوث العمليات (1): MW-5.1 التحليلات والتوصيات

### 4 · Driver app: **missing from the Flows page.** The Changelog v2.0 says it has 9 screens.

### 5 · 🏦 Bank web (B), 17 screens

1. لوحة القيادة (1): B-1.1 ملخص الشهر
2. تفعيل الزبائن (3): B-2.1 طلبات التفعيل → B-2.2 مراجعة زبون → B-2.3 تأكيد القرار
3. ربط التجار (2): B-3.1 طلبات الربط → B-3.2 تفاصيل التاجر
4. رفع الحد (2): B-4.1 طلبات رفع الحد → B-4.2 قرار المدير
5. الخصم الشهري (5): B-5.1 الجدول · أوتوماتيك → B-5.2 الكشف اليدوي → B-5.3 تعليم بالجملة → B-5.4 الفاشل وإعادة المحاولة → B-5.5 التحويلات للتجار
6. المحاسبة (2): B-6.1 إقفال الشهر → B-6.2 المساعد المحاسبي
7. بحوث العمليات (1): B-7.1 التحليلات والتوصيات
8. تنبيهات المرتب (1): B-8.1 مرتب اتحوّل

### 6 · 🛠 Tayser admin (A), 16 screens

1. لوحة القيادة (1): A-1.1 لوحة القيادة
2. المصارف (2): A-2.1 المصارف → A-2.2 إضافة مصرف
3. التجار ونسبهم (3): A-3.1 التجار → A-3.2 إضافة تاجر → A-3.3 تعديل النسبة
4. الزبائن والطلبات (2): A-4.1 الزبائن → A-4.2 الطلبات والخطط
5. المحاسبة · مستحقات تيسير (4): A-5.1 مستحقات التجار → A-5.2 كشف تاجر → A-5.3 تسجيل دفعة → A-5.4 المطابقة مع المصارف
6. بحوث العمليات (1): A-6.1 التحليلات والتوصيات
7. الإعدادات (2): A-7.1 مفتاح الشراء كاش → A-7.2 بانتظار الموافقة
8. الدعم (1): A-8.1 المحادثات

Screen totals check against the Changelog v2.0 counts:

- customer 36 ✓
- merchant 23 ✓
- merchant web 11 ✓
- bank 17 ✓
- Tayser 16 ✓
- driver 9 (not present on these pages)

The total is 112 ✓.

---

## Changelog entries relevant to rules (page 277:4)

**v2.0 · تيسير V2 (نموذج بسيط)** (section 4033:915). Intro: «ملف جديد منسوخ من V1. V1 (المرابحة) يبقى في ملفه.»

| التغيير               | التفاصيل                                                                                                                                                                       |
| --------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| حذف                   | قصص V1، التأمين والتكافل، الضامن، دورة المرابحة، النماذج الأولية واختبارات المستخدم، الأرشيف، وصفحات شاشات V1                                                                    |
| جديد                  | صفحة القواعد ونموذج العمل، IA وFlows لستة أنظمة، تطبيق السائق                                                                                                                  |
| مكوّنات                | Capacity Meter · Price Pair · Recommendation Card · Ledger Summary في Kit                                                                                                      |
| طريقة العرض           | كل فلو في Figma Section لحاله، جنب بعض أفقياً ومرقّم من اليمين. المسار الأساسي صف، والحالات الخاصة صف تحته. بدل الصفحات العمودية                                                   |
| الشاشات               | 112 شاشة: زبون 36، تاجر 23، لوحة تاجر 11، سائق 9، مصرف 17، تيسير 16                                                                                                            |
| v2.1 · بروتوتايب      | صفحة ▶ V2 · Prototype: كل الشاشات مربوطة بالترتيب، والحالات الخاصة ترجع لأول شاشة في الفلو                                                                                       |
| v2.1 · تنظيف          | Murabaha Summary تبدّل بـ Price Pair، وCredit Limit Card تبدّل بـ Capacity Meter (الاثنين انحذفوا). Request Card ولّت بطاقة طلب تفعيل. نصوص الأنماط والأدلة ودليل الهوية تحدّثت لـ V2 |
| v2.1 · الشريط الجانبي | المجموعة الحالية تنفتح وتبيّن الصفحة النشطة في لوحات التاجر والمصرف وتيسير                                                                                                      |

**3.2 · 25 نوفمبر 2026 · ترتيب صفحات الويب ومراجعة المنطق** (4337:617005). Status: تم / قيد المراجعة. Rule-changing rows:

| البند               | التغيير                                                                                                                                            |
| ------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------- |
| تحويلات المصرف للمحل | صارت شهرية بالأقساط المخصومة فعلاً (مش أسبوعية بقيمة الطلبات)، والقسط اللي ما انخصمش ما يدخلش. الأرقام والتاريخ (1 ديسمبر) والحساب مطابقة لشاشات المحل |
| يوم الخصم           | يوم 25 (يوم المرتب) في المصرف زي ما في تطبيق الزبون، والمحاولة الثانية يوم 28                                                                      |
| مدد التقسيط         | 3 و6 و12 شهر بس: توصيات «18 شهر» في تقارير المحل صارت «فعّل 12 شهر للجوالات»                                                                         |
| حصة تيسير           | نسبة الحصة في فاتورة المحل مكتوبة بالمعادلة الصحيحة: p/(1+p) للأقساط و(p/2)/(1+p/2) للكاش                                                           |
| بقايا V1            | شلنا طبقات مخفية للمقدّم والغرامة والتوقيع بالإصبع، ونقلنا أقسام التسويات والمزيد القديمة للأرشيف                                                     |
| تأكيد الزبون        | «بانتظار توقيع الزبون» صارت «بانتظار تأكيد الزبون بالرمز»                                                                                          |

These rows give the following requirements:

- The bank → merchant transfer is a **monthly batch**, for example on 1 December, that covers only installments actually deducted.
- The deduction day is the 25th and the retry is on the 28th.
- Plan durations are **only 3, 6 or 12 months**.
- The share formulas confirm R5.2 and R5.3.
- There is no down payment (مقدّم), no penalty, and no signature.
- The customer confirms an order by **OTP code**, and the order state is "awaiting customer code confirmation".

**3.0 · 22 نوفمبر 2026 · Taysir Shop · تطبيق الزبون** (4077:51408). Rule rows:

| البند                  | التغيير                                                                                                        |
| ---------------------- | -------------------------------------------------------------------------------------------------------------- |
| المحتوى                | شلت المرابحة والضامن والتكافل والمقدّم والغرامات. الخطط 3/6/12، والمتاح 33% ناقص الخصومات.                      |
| تفعيل المصرف           | KYC بـ 5 خطوات، وراجع قبل الإرسال، ونتيجة المطابقة حقل بحقل.                                                    |
| زيادة المبيعات         | الرئيسية تحت، عروض اليوم، قارن، تقييمات وأسئلة، ينشروا مع بعض، نبّهني، السعر نزل، محفوظة لبعدين، شارك، تذكيرات. |
| شاشات جديدة            | أضف عنوان، محادثة مع المحل، إلغاء الطلب، تم الإلغاء، كيف يزيد متاحك، المصرف رفع متاحك، قيّم طلبك، الشراء كاش.    |
| الترتيب والـ Prototype | كل فلو Section أفقية (C0–C6) بترتيب الرحلة، و183 شاشة مربوطة في الـ Prototype.                                 |

This adds:

- KYC in 5 steps, with a review-before-submit step and a field-by-field match result. The bank's per-field verification result must be stored.
- Order cancellation, chat with the store, ratings, Q&A, wishlist, price-drop alerts, and the "bank increased your Available" event.

**3.1 · 24 نوفمبر 2026 · المصرف وتيسير والقصة الكاملة** (4322:770860). This entry has no new rules. It covers the scope of the Bank portal (155 screens / 12 flows: التفعيل، الزبائن، رفع الحد، الخصم، التحويلات، المخاطر، المحاسبة، الإعدادات) and the Tayser dashboard (111 screens / 12 flows, adding الكتالوج، المخاطر، التقارير، التذاكر), plus 80 + 55 stories and a 15-stage, 77-story end-to-end narrative.

---

## Open questions / contradictions

1. **Retry schedule.** Section 4 says retries happen "in the same month, e.g. after 3 and 7 days" (two retries). Changelog 3.2 says day 25 plus a second attempt on day 28 (one retry). Day 25 + 7 = day 32, which falls in the next month, so it contradicts "same month". Decide how many retries there are, and whether the offsets are configurable per bank.
2. **Transfer timing.** Section 3 says the transfer to the merchant "happens automatically" after deduction. Changelog 3.2 makes transfers a **monthly batch** (e.g. 1 December) of the installments actually deducted. Decide whether the transfer is per installment or one monthly batch per merchant, and on which date. This also drives the R5.1 accrual timing and the dunning clock ("7 days after month end").
3. **Plan durations.** Section 2 says "3، 6، 12…", implying the merchant can define others. Changelog 3.0/3.2 says only 3/6/12. Recommendation: use a fixed enum {3, 6, 12}, with each merchant enabling a subset. Needs confirmation.
4. **Multiple Changelog tracks.** The 3.x releases are labelled "Taysir Shop" and describe much bigger screen sets (customer 183, bank 155, Tayser 111) than the V2 rules/IA pages (112 screens total). It is unclear whether 3.x is the same V2 model at higher fidelity in another file or page, and which one is authoritative. Version numbering (v2.0 versus 3.2) is also inconsistent.
5. **Driver app** is one of the "six systems" (Section 0, Changelog v2.0: 9 screens), but it has no IA or Flows section; sections 4 are missing on both pages. Needed details:
    - the driver login code type (OTP by SMS or a merchant-issued PIN);
    - the driver screens;
    - how the "ما تمّش" (failed delivery) state is resolved: re-assign, cancel, or return to store.
6. **3 failures rule.** The row is titled "3 شهور" but the detail says "3 أقساط فاشلة". Unresolved points:
    - whether the count is consecutive or cumulative;
    - whether it is per plan or per customer;
    - whether it counts once per month or once per failed attempt;
    - whether the account can be unflagged, how, and by whom.
7. **Moved installment.** When a failed installment moves to the end of the plan, it is unclear:
    - whether it gets retries again;
    - whether the customer's Available stays reserved for the extra month;
    - whether the merchant expected-receipt forecast is recalculated.
8. **Limit thresholds.** The base cap is 33%. A limit increase "may exceed 50%", and above 50% needs a bank manager. Unresolved points:
    - who approves 33–50% (presumably a regular bank officer);
    - whether there is an absolute maximum;
    - whether the increase is per customer globally or per merchant request only.
9. **Available is sourced from the bank.** Unresolved points:
    - whether it is refreshed per order (live API) or periodically;
    - what is used for manual (no-API) banks, perhaps a value entered at approval;
    - how Tayser's own new plans reduce Available between bank refreshes. Tayser must subtract its own not-yet-reported installments.
10. **First installment timing.** It falls on the "first deduction day after delivery". There is no cut-off: an order delivered on the 24th would be deducted on the 25th. Manual banks need the statement in advance. Decide whether a minimum lead time applies (e.g. delivered ≥ N days before the deduction day).
11. **Deduction day ownership.** Section 3 says "salary day (e.g. 25)". Decide whether it is per bank, per employer, or per customer.
12. **Rounding and currency.**
    - Customer prices: price × (1 + p) and × (1 + p/2) have no rounding rule.
    - The Tayser share per installment (installment × p/(1+p)) has no rounding rule. When installments are rounded and the last one absorbs the difference, the per-installment shares will not sum exactly to the total.
    - The design uses 2 decimals, but the LYD ISO minor unit is the dirham with **3 decimals** (1 LYD = 1000 dirham). Confirm whether the integer minor unit is 1/100 or 1/1000.
13. **Rate change effect.** Changing `p` needs second approval. Decide whether it applies only to new orders (rate snapshot on order and plan) or to existing plans. Recommendation: snapshot `p`, prices and the schedule on the order.
14. **Cash sale recognition.** The Tayser cash share is "due at time of sale". For cash on delivery, decide whether this is order placement, delivery, or merchant confirmation of the cash handover. Card payments imply a payment gateway, which none of these pages specify.
15. **Cancellations, returns and refunds** are not covered by the rules. Changelog 3.0 adds "إلغاء الطلب / تم الإلغاء" screens. Undefined points:
    - the cancel window (before or after delivery);
    - the effect on an active plan and on deductions already transferred;
    - the effect on Tayser's accrued share;
    - the reversing ledger entries.
16. **Multi-merchant order confirmation.** The OTP confirmation (C-4.5) seems to be per checkout. Decide whether one cart spanning several merchants produces one order with N sub-orders/plans or N orders, and whether a partial merchant reject is allowed.
17. **Merchant onboarding approval.** Merchants self-onboard (M-1.1 → M-1.3 "under review"). The bank also has "طلبات الربط" (merchant link requests), and Tayser has "إضافة تاجر" where `p` is set. It is unclear who approves activation (Tayser, the bank, or both) and in what order.
18. **Bank relationships.** Unresolved points:
    - whether a customer has exactly one salary bank;
    - whether a merchant's bank account must be at a participating bank;
    - whether transfers can cross banks (customer at bank X, merchant account at bank Y), and which bank performs the transfer.
19. **Salary moved.** New installment purchases stop. Unresolved points:
    - what happens to active plans;
    - whether deduction attempts continue at the old bank (likely failing);
    - how the block is lifted.
20. **Merchant installment suspension** (unpaid after 30 days): decide whether it blocks only new installment sales or also cash sales, and who lifts it (automatically on full payment, or manually).
21. **Min/max monthly installment per merchant** (R2.5): it is unclear whether a plan outside the bounds is hidden or blocked, and whether the bounds apply per order or per product.
22. **Second-approval list.** Section 10 lists four cases, but Section 8 says "every manual adjustment" needs second approval. Decide whether recording a merchant payment (a manual off-system entry) also needs a checker.
23. **Sensitive data reveal** (5 minutes): it is unclear which roles may reveal (bank officers, Tayser staff, the merchant?). The merchant presumably never sees the salary or national ID.
24. **Tayser scope on customers.** Tayser "monitors and escalates" but cannot approve. It is unclear what escalation does (a ticket to the bank?) and whether Tayser can suspend a customer for abuse.
25. **Statuses not fully enumerated.** The following state machines are partly undefined:
    - Order: awaiting customer code → placed → ready/assigned/en route → delivered or not delivered; cancelled.
    - Plan: active / completed / flagged.
    - Customer activation: draft / under bank review / activated / rejected.
    - Limit request: pending / approved / rejected / awaiting manager.
    - Merchant: under review / active / suspended.
26. **Design System Guide "نبرة الكتابة" and "التسمية" tables were not read** because the Figma MCP call limit was reached. The Design System Guide is otherwise skimmed only.
