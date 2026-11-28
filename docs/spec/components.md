# Tayser Web UI Kit — Figma Component Inventory & Build Spec

Source: Figma file `t7QfCOvy3sUNLvsDCMkv8Y` (read-only; inspected via get_metadata / get_design_context / get_variable_defs, 2026-11-28).
Scope: web/core component pages + `566:1152` Web · App Shell. Mobile pages skipped (mobile-only sets on the web pages are listed but flagged).

## 0. Global findings (read first)

1. **Code Connect: none.** `get_code_connect_map` returned `{}` for Button set `303:869` and Input set `305:923`. Nothing is mapped; we need our own mapping table (section 3), or Code Connect could be added later (not by us, since Figma is read-only).
2. **Tokens (Figma variables)** follow `Group/Name` paths: `Background/*`, `Text/*`, `Icon/*`, `Border/*`, `Component/<Comp>/*`, `Space/*`, `Radius/*`, `Size/*`, `Line/*`, `Font/*`, `Effect/*`. The text styles are `Body/{XS,SM,MD,LG}/{Regular,Medium,Bold}`, `Heading/{XS,SM,MD,LG,XL}` and `Number/{SM,MD,LG,XL}`. Effects are `Shadow/{XS,SM,MD,LG,XL}` and `Focus/Brand` (a 0 0 0 3px ring in `Effect/Focus` #19a8633d).
   - Type scale: 2xs 11/16 · xs 12/18 · sm 14/22 · md 16/26 · lg 18/28 · xl 20/30 · 2xl 24/34 · 3xl 30/40. Font: **"thmanyah sans"** (Regular/Medium/Bold). `app.css` currently uses Geist + IBM Plex Sans Arabic, so the font needs to be added (it is an asset decision for the owner).
   - Core palette: Brand #137144 (hover #105836, pressed #0e422a), Border/Brand and Icon/Brand #168c53, Brand-Subtle #f1faf6, Brand-Muted #dff3e9. Text/Primary and Text/Secondary #3e4d54, Text/Tertiary #58656b, Placeholder #768085, Disabled #bfc4c6. Borders: Default #dddfe1, Subtle #eeeff0, Strong #bfc4c6. Surfaces: Surface #fff, Subtle/Hover #f6f7f7, Muted #eeeff0, Inverse #1a2629. Intents (subtle/text/icon-solid/border): Success #f1faf6/#137144/#168c53/#bae5d0; Warning #fffaeb/#b54708/#f79009/#fedf89; Danger #fef3f2/#b42318/#d92d20 (solid #d92d20, hover #b42318, border #f04438, subtle border #fecdca); Info #eff8ff/#175cd3/#1570ef/#b2ddff.
   - Radius: md 8 (controls), lg 12 (cards/menus/alerts), xl 16 (dialog, KPI cards), 20 (shell panel), full 999 (badges/pills).
   - Shadows (all use `Effect/Shadow` #1a262914 unless noted): XS 0 1 2 0 (`Effect/Shadow-Soft` #1a26290a), SM 0 2 4 -1, MD 0 6 12 -2, LG 0 12 24 -4, XL 0 24 48 -12. Shell: 0 4 16 0 `Component/Shell/Shadow` #0f171a14.
   - Shell tokens: `Component/Shell/{Bg #f6f7f7, Panel #fff, Card #fff, Card-Border #dddfe1, Ambient #13714414, Nav-Active, Field, Frame-Stroke}`, `Component/Nav/Item-Active-{Bg #f1faf6, Fg #137144}`. Chart tokens: `Component/Chart/{Grid, Brand-Area, Brand-Fade, Brand-Glow}`.
   - Current `resources/css/app.css` has only the neutral shadcn defaults (oklch greys, `--radius: .625rem`). **The kit's first task is mapping these Figma variables onto `@theme` / shadcn CSS vars** (primary to Brand, destructive to Danger, ring to Effect/Focus, plus success/warning/info tokens and the shell/nav/chart tokens). A dark variant exists in Figma (the "Panel · Shell (Dark)" chart examples), so the variable modes should be checked with `design-system-kit`.
3. **Icons: the design uses Hugeicons** (stroke-rounded; each icon has a description like "Hugeicons · loading-03 (was circle-notch)"). The project's `components.json` and `package.json` use `lucide-react`. **This needs an owner decision:** either add `@hugeicons/react` + `@hugeicons/core-free-icons`, or map each Hugeicons name to its Lucide equivalent. Icons seen: loading-03, tick-02, cancel-01, alert-circle, alert-02, checkmark-circle-02, cancel-circle, view, pencil-edit-02, arrow-{up,down,left,right}-01/02, arrow-up-down, search-01, filter, share-08, plus-sign, more-vertical, more-horizontal, money-03, call, location-01, calendar-03, calendar-check-in-01, clock-01, invoice-03, file-02, files-01, image-01, upload-04, notification-01, bubble-chat, menu-01, dashboard-square-01, agreement-01.
4. **RTL conventions in the design:** the icon-start slot sits on the right. Chevrons and arrows are mirrored (breadcrumb separator arrow-left-01; "Next" pagination uses arrow-left). Primary actions in dialog/drawer footers are at the inline-end (left). OTP digits and numbers are always LTR. The calendar week starts on **Saturday**. Digits are Western. Money is shown as `4,500.00 د.ل` (2 decimals plus the "د.ل" suffix), so `lib/format.ts` must produce that format.
5. **Size policy (from the Button description):** md is the web default (36px controls); sm (32) is for tables and filters; lg (44) and xl (52) are for mobile. Inputs and selects follow the same pattern (md h36 on the web).
6. **Existing `components/ui/`** (shadcn **base-nova**, built on `@base-ui/react`, `rtl: true`): `button, dialog, direction, dropdown-menu, empty, field, input, label, separator, skeleton, sonner, spinner, tooltip`. Their stock sizes don't match the Figma sizes (Button default is h-8 with no xl/tinted/danger-solid variant), so each one must be restyled to the Figma spec. Registry adds must use the **Base UI flavour** of each component (base-nova). Note that `button.tsx` imports `cn` from `"cn"` rather than `@/lib/utils`. That may be a bad import; check it.
7. **"ApprovalBanner — يحتاج موافقة ثانية"** (requires a second approval) has **no dedicated component in the scanned web pages**. Build it from `Alert` (Warning, With description, actions) or from `Banner` (Warning). Treat it as a composite and flag the gap to the designer.
8. Several sets are labelled "· Shell" or "من Global DS" (from Global DS). They are the newer canonical versions used by the four portal systems (**Bank, Admin, Merchant, Insurance**: see Sidebar `System=` and Chat `Party=`). Prefer them over the older doc-page versions where both exist (e.g. use KPI Card · Shell rather than plain Card for stats).
9. Sets that look mobile-only although they sit on web pages: Capacity Meter V2, Request Card, Product Card*, Price Pair, Available/Recommendation/Ledger cards (these use `Component/Mobile/Card-Bg` and `Radius/Mobile/*` tokens). Build them only when a web screen needs them.

## 1. Detailed component spec (per Figma page)
## Button — page 303:4, set `303:869`
Props: Style = Primary | Secondary | Tinted | Outline | Ghost | Danger | Link ; Size = sm(32) | md(36, web default) | lg(44, mobile) | xl(52, mobile bottom CTA); State = Default | Hover | Pressed | Focused | Disabled | Loading. Boolean: iconStart, iconEnd (swap slots, 16px icons at sm/md), label text.
Figma description: "الزر يبدأ إجراء. Primary واحد بس في كل منطقة..."
md: h36, px Space/12 (12), gap Space/6 (6), radius Radius/md (8), text Body/MD/Medium (14/22, 500). xl: px Space/20, gap 8, radius Radius/xl(16)? lg: px16, radius Radius/lg(12), Body/LG/Medium (16/26). sm: h32, px10, gap4, Body/SM/Medium (12/18)? (tokens Space/10, Space/4, Size/xs present).
Colors: Primary bg Background/Brand #137144, hover Background/Brand-Hover #105836, pressed Background/Brand-Pressed #0e422a, text/icon Text/On-Brand #fff; disabled bg Component/Button/Primary-Disabled-Bg #dff3e9 fg Primary-Disabled-Fg #52be8a.
Secondary bg Component/Button/Secondary-Bg #eeeff0, hover Secondary-Bg-Hover #dddfe1, text Text/Primary #3e4d54.
Tinted bg Component/Button/Tinted-Bg #dff3e9, hover Tinted-Bg-Hover #bae5d0, fg Tinted-Fg #105836.
Outline bg Component/Button/Outline-Bg #fff, border Border/Default #dddfe1, Shadow/XS, hover Outline-Bg-Hover #f6f7f7; focused border Border/Focus #168c53.
Ghost transparent, hover Background/Hover #f6f7f7, pressed Background/Pressed #eeeff0.
Danger bg Background/Danger #d92d20, hover Background/Danger-Hover #b42318.
Link: text Text/Brand #137144, no padding bg.
Disabled (non-primary): bg Background/Disabled #eeeff0, text Text/Disabled #bfc4c6.
Focused: Focus/Brand ring = 0 0 0 3px Effect/Focus #19a8633d (rgba(25,168,99,.24)).
Loading: icon "loading-03" (Hugeicons) spinner at icon-start position + label kept (width grows by ~22px).
Icons: Hugeicons set (component descriptions say "Hugeicons · loading-03 (was circle-notch)") – NOTE project uses lucide in components.json.

## Icon Button — set `303:64130`
Style = Primary | Secondary | Outline | Ghost; Size = sm 32 | md 36 | lg 44 (square); State = Default | Hover | Focused | Disabled. Icon 20px (md). Radius/md 8. Outline: border Border/Default + Shadow/XS. Description: must always have a Tooltip.

## Input — page 305:4, set `305:923`
Add-on = None | Search | Currency | Phone | Password; Size = md (field h36, web) | lg (field h44?, mobile); State = Placeholder | Filled | Hover | Focused | Disabled | Error.
Booleans: showLabel, required (red "*" Text/Danger #b42318), helpIcon (14px), showHelper, iconStart (16px).
Anatomy: column gap 6: Label (Body/SM/Medium 12/18, Text/Secondary) → Field → Helper (Body/SM/Regular 12/18, Text/Tertiary #58656b; error = Text/Danger + alert-circle 14px Icon/Danger #d92d20).
Field md: h36, px Space/10 (10), gap 8, radius Radius/md 8, bg Component/Input/Bg #fff, border Component/Input/Border #dddfe1, Shadow/XS; hover border Component/Input/Border-Hover #bfc4c6; focus border Border/Focus #168c53 + Focus/Brand ring 3px; disabled bg Component/Input/Bg-Disabled #f6f7f7 text Text/Disabled; error border Border/Danger #f04438. Value Body/MD/Regular 14/22 Text/Primary; placeholder Text/Placeholder #768085. lg uses Body/LG/Regular 16/26, px12.
Currency add-on: "د.ل" suffix (Text/Tertiary) + 1px x 20px divider Border/Default, at inline-end; money-03 icon at start. Phone add-on: "+218" + chevron 12px + divider (country code picker) at end, call icon. Search: search icon. Password: eye toggle.
Description: label above, helper below; error explains fix. lg mobile, md web.

## Text Area — set `306:128`
State = Placeholder | Filled | Focused | Disabled | Error; 320x160 (label+field+helper; likely counter).

## OTP Input — set `306:198` (+ `.OTP Digit` `306:145`)
Length = 4 | 6; State = Typing | Error. Digits row gap 8, column gap 12, caption Body/SM/Regular Text/Tertiary centered ("أرسلنا رمز ... إعادة الإرسال بعد 0:45").
Digit: Size lg 52x56 radius Radius/lg 12 | md 44x44; State Empty (border Component/Input/Border, "·" placeholder) | Filled (border Border/Strong #bfc4c6, Heading/LG 24/34 bold) | Focused (1.5px Border/Focus + focus ring + 1.5x24 caret) | Error. Always LTR ("الأرقام من اليسار لليمين حتى في العربي").

## Select — page 314:4, set `314:417`
Size = md (field h36) | lg; State = Placeholder | Filled | Open | Disabled | Error. Booleans showLabel, showHelper, iconStart (16px, e.g. location-01). 280 wide sample.
Same anatomy as Input (label 12/18 medium Text/Secondary, gap 6, helper 12/18 Text/Tertiary). Field: px10, gap8, radius 8, chevron 16px (arrow-down-01; arrow-up-01 when Open) at inline-end (left in RTL). Open = Border/Focus + 3px focus ring.

## Menu — set `314:326`
Type = Simple | Search (search input at top, 280x255) | Multi-select (checkbox items + footer "مسح" / "تطبيق (2)").
Container: bg Background/Surface, border Border/Default, radius 12, p6, gap2, Shadow/MD (0 6 12 -2 Effect/Shadow rgba(26,38,41,.08)), w280. Divider 1px Border/Subtle. Footer pt6 pb2 px4: clear (Body/SM/Medium Text/Tertiary) + apply (Body/SM/Bold Text/Brand).

## Menu Item — set `314:210`
Leading = None | Icon | Avatar (h40) | Checkbox; State = Default | Hover | Selected | Disabled. h38, px10 py8, gap10, radius 6. Label Body/MD/Medium 14/22 Text/Primary, optional description Body/SM/Regular Text/Tertiary. Hover bg Background/Hover; Selected = tick-02 check / brand; Disabled Text/Disabled.

## Checkbox · Radio · Toggle — page 308:4
Atoms:
- `.Checkbox Box` `308:61`: Size md 20 | lg 24; Value Unchecked | Checked | Indeterminate; State Default | Hover | Focused | Disabled. radius 6, border 1.5px Border/Strong #bfc4c6 on Component/Input/Bg; checked bg Background/Brand + tick-02 14px white; hover checked Background/Brand-Hover; disabled bg Background/Disabled border Border/Subtle; focus = Focus/Brand ring.
- `.Radio Dot` `308:86`: Size md 20 | lg 24; Value Off | On; State Default | Hover | Focused | Disabled. On = Border/Brand ring with brand dot.
- `.Toggle Switch` `308:111`: Size md 36x20 | lg 44x24; Value Off | On; State Default | Focused | Disabled. Track off Component/Toggle/Track-Off #dddfe1, on Background/Brand; knob Component/Toggle/Knob #fff.
Labeled (320x42): `Checkbox` `308:136`, `Radio` `308:159`, `Toggle` `308:184`: Value × State Default|Disabled. Label Body/MD/Medium 14/22 Text/Primary + description Body/SM/Regular Text/Tertiary.
- `Radio Card` `308:219`: Value Off|On, State Default|Hover; 340 wide, px16 py14, gap12, radius Radius/Mobile/Card 16, bg Surface; On = 2px Border/Brand #168c53. Radio dot + title (Body/MD/Bold) + description (Body/SM/Regular Text/Secondary, e.g. "375.00 د.ل شهرياً · إجمالي 4,500.00 د.ل") + optional 40px icon tile (bg Background/Brand-Muted #dff3e9, radius 12, 20px icon). Usage: installment duration, payment method.
Rules: Toggle = immediate on/off setting; Radio = single from group; don't use toggle for two opposite options.

## Badge — page 312:4, set `312:275`
Color = Neutral | Success | Warning | Danger | Info; Style = Subtle | Outline | Solid; Size = md (h22; outline h24) | sm (h18; outline h20); Add-on = None | Dot (6px) | Icon. px8 py2, gap4, radius 999, Body/SM/Medium 12/18.
Subtle: bg <Intent>-Subtle + Text/<Intent> (Neutral: Background/Muted #eeeff0 + Text/Secondary). Outline: bg Surface + border Border/<Intent> (Success #bae5d0, Warning #fedf89, Danger Border/Danger-Subtle #fecdca, Info #b2ddff, Neutral Border/Default). Solid: Background/<Intent> + Text/On-Brand (Neutral solid = Background/Inverse #1a2629 + Text/Inverse).
Intent tokens: Success bg-subtle #f1faf6 text #137144 icon #168c53 solid #168c53; Warning #fffaeb/#b54708/#f79009/#f79009; Danger #fef3f2/#b42318/#d92d20/#d92d20; Info #eff8ff/#175cd3/#1570ef/#1570ef.
"Status map" doc (313:52) groups Tayser statuses into Info/Danger/Warning/Success/Neutral.

## Status Badge — set `2112:141` (CANONICAL for domain statuses)
Status = Draft | In Progress | In Review | Completed | Blocked; Type = Icon (28x28 circle, 16px icon) | Label (h28, ps10/pe8 (RTL: pr10 pl8), gap6, radius 999, Body/SM/Medium).
Draft: Background/Muted + Text/Secondary, icon pencil-edit-02 "مسودة". In Progress: Info-Subtle + Text/Info, loading-03 "قيد التنفيذ". In Review: Warning-Subtle + Text/Warning, view (eye) "قيد المراجعة". Completed: Success-Subtle + Text/Success, checkmark-circle-02 "مكتمل". Blocked: Danger-Subtle + Text/Danger, cancel-circle "متوقف".
Usage map: Completed ← مدفوع·نشط·مقبول·موقّع·مطابق·ساري; In Progress ← جديد·مجدول·في المسار·قيد الشحن; In Review ← بانتظارك·باقي 3 س·سماح·للاعتماد; Blocked ← مرفوض·متأخر·موقوف·فاتت المهلة·فشل; Draft ← مسودة only (other neutral = Tag Soft Neutral). Tables/cards in all four systems use these automatically ("cellOf · swapBadge").

## Count Badge — set `312:282`
Type = Dot (8x8) | Count (h16, min-w18); Color = Danger | Brand.

## Tag (chip / filter) — set `312:355`
Size = sm h28 | md h32 | lg h36; State = Default | Hover | Selected | Disabled. Bg Component/Chip/Bg #f6f7f7, hover Chip/Bg-Hover #eeeff0; selected bg Chip/Selected-Bg #f1faf6 + border Chip/Selected-Border #168c53 + fg Chip/Selected-Fg #137144 (+ check icon, width +3); disabled Background/Disabled + Text/Disabled. Text Body/SM/Medium (sm) / Body/MD/Medium.
## Tag · Styled — set `2112:221`
Style = Outline (h36) | Soft (h32) | Soft Large (h44; e.g. offers); Color = Neutral | Brand | Success | Warning | Danger | Info. Examples: product categories (Outline), service perks (Outline colored), order data (Soft), offers (Soft Large).
## Filter Pill · Shell `468:227` (State Default | Active | Hover, h30/32) and Chip · Shell `468:214` (83x26) — used in app shell filter bars.

## Avatar — set `312:406`
Type = Initials | Icon | Merchant (logo); Size = xs 24 | sm 32 | md 40 | lg 48 | xl 64. Circle. Initials on Background/Brand-Muted #dff3e9 / Text/Brand, bold (Body/SM/Bold → Heading/MD 20/30 at xl). Icon bg Background/Muted + Icon/Secondary. Merchant: Surface + Border/Subtle ring.

## Alert — page 315:4, set `315:77`
Type = Info | Success | Warning | Danger; Layout = With description (560x106) | Single line (h44). Booleans: closable (cancel-01 16px at inline-end/left), actions.
px16 py14, gap12, radius 12, bg Background/<Intent>-Subtle + 1px Border/<Intent>. Icon 20px at inline-start (e.g. clock-01 for warning). Title Body/MD/Bold 14/22 Text/Primary, description Body/MD/Regular Text/Secondary, gap4. Actions row pt6 gap16: secondary text link Body/SM/Medium Text/Tertiary ("لاحقاً") + primary Body/SM/Bold Text/Brand ("ادفع الآن").

## Toast — set `315:93`
Type = Neutral | Success | Danger; 420 wide, h46. bg Background/Inverse #1a2629, px16 py12, gap12, radius 12, Shadow/LG (0 12 24 -4 Effect/Shadow). Icon 20px (checkmark-circle-02 success). Message Body/MD/Medium Text/Inverse; optional action Body/MD/Bold Text/Inverse 90% opacity ("تراجع" undo) at inline-end.
→ sonner (existing) styled dark inverse.

## Banner — set `315:130`
Type = Brand | Warning | Danger | Info; full-width (1200), px24 py10, gap12, centered content, no radius, bg <Intent>-Subtle. Icon 18px + message Body/MD/Medium Text/Primary + underlined bold link CTA ("كمّل الآن") + closable 16px X at far end. Example: "حسابك ناقصه صورة الهوية. كمّل التحقق عشان تقدر تقسّط."

## Notification Card (from Global DS) — set `2184:740`, off-page section
Type = Message | Success | Warning | Danger | Info; Style = Card | Toast; 360x80.

## Tabs — page 316:4, set `316:132` (+ `Tab Item` `316:77`)
Style = Underline (h44, gap24, bottom border Border/Default; for page sections) | Pill (h44 container, items h36/32; to switch views of same data). Description: "Underline لتقسيم محتوى الصفحة، Pill للتبديل بين عروض نفس البيانات."
Tab Item: Style Underline|Pill; Size md (44 / pill 36) | sm (36 / pill 32); State Active | Inactive | Hover. Underline item: px4, gap6, label Body/MD/Medium, inactive Text/Tertiary #58656b, active Text/Brand + 2px bottom Border/Brand #168c53. Count pill (px6, radius 999, Body/SM/Medium): inactive Background/Muted + Text/Tertiary; active Background/Brand-Muted + Text/Brand.

## Segmented Control — set `316:175`
Segments = 2 | 3 | 4; Size = md (300w) | lg (358w), h40. Track Component/Segmented/Track #eeeff0, radius full 999; active segment Background/Brand + Component/Segmented/Active-Fg #fff; inactive Text/Secondary Body/MD/Medium.

## Progress · Loading · Empty — page 317:4
- Spinner `317:69`: Tone = Brand | Neutral | Inverse; Size = sm 16 | md 24 | lg 32 (loading-03 icon rotated). → existing spinner.tsx.
- Progress Bar `317:41`: Tone = Brand | Warning | Danger; Size = md (h8) | sm (h4); Value 25|60|100; 240 wide sample, full radius, track Background/Muted.
- Steps `317:188` (+ `.Step` `317:101`): Current = 1..4; h32, gap12, connectors flex-1 h2 (done = Background/Brand, else Border/Default). Step: gap8, dot 28 circle: Done = Background/Brand + tick-02 14px white, label Body/MD/Medium Text/Primary; Current = Surface + 2px Border/Brand, number Body/SM/Bold Text/Brand, label Body/MD/Bold; Upcoming = Background/Muted, number Text/Tertiary, label Text/Tertiary. "الخطوة الأولى على اليمين" (RTL start). Example steps: البيانات الشخصية → صورة الهوية → الدخل → التوقيع.
- Step Item · Shell `483:52`: State = Done | Current | Upcoming | Attention | Waiting; 248w, px12 py10, gap12, radius 12, bg Component/Shell/Nav-Active (#fff) + border Component/Shell/Card-Border #dddfe1 (current); title Body/MD/Bold + meta Body/SM/Regular (Text/Brand "بانتظار تأكيدك"); 28px number badge radius 14 (current: Brand-Subtle bg + 1.5px Background/Brand border). Used in wizard side rail.
- Step Rail · Shell `483:145`: 280x820 vertical rail of Step Items (wizard sidebar).
- Check Row · Shell `483:89`: Result = Pass | Fail | Warn | Pending; 560w, py12 px4, gap12, bottom border Border/Subtle; 28px result icon circle (Pass: Brand-Subtle + tick-02), label Body/MD/Bold + detail Body/SM/Regular ("تطابق 96% · الحد الأدنى 85%"), source at far end Body/SM/Regular Text/Tertiary ("منظومة التحقق"). KYC/verification check lists.
- Skeleton `317:87`: Type = Line (240x12) | Circle (40) | Block (240x120) | List row (358x56) | Card (240x236). → existing skeleton.tsx + compositions.
- Empty State `317:253`: Type = Empty | No results | Error | Offline; Size = Page (400w) | Section (320w). Column gap12, py24, centered; 48px circle icon wrap Background/Brand-Subtle with 24px icon (invoice-03 for orders); title Body/LG/Bold 16/26 Text/Primary; description Body/MD/Regular Text/Secondary; optional primary button (md). Page size larger icon. → existing empty.tsx.
(Avatar description 312:406: "الشخص (عميل، موظف بنك) دائري بالأحرف الأولى. التاجر مربع بزوايا (radius 8). النقطة الخضراء = متصل أو متجر مفتوح" → optional 8px status dot. Initials sm: Background/Brand-Subtle + 1px Border/Subtle + Body/SM/Bold Text/Brand. Merchant: Background/Brand-Muted, radius 8.)

## Dialog — page 319:225, set `319:346`
Type = Confirm (480x285) | Destructive (270) | Form (425) | Success (250). 480w, bg Surface, radius 16, Shadow/XL (0 24 48 -12 Effect/Shadow), overflow clip.
Header pt20 px24 gap12: close X 20px (cancel-01) at inline-end(left), text column gap6 [title Heading/SM 18/28 bold Text/Primary; description Body/MD/Regular Text/Secondary], 44px circle icon wrap at inline-start (Destructive: Background/Danger-Subtle + alert-02 22px; Success: success-subtle).
Footer pt16 pb20 px24 gap12, buttons md aligned to inline-end (left in RTL): secondary ("تراجع") + danger/primary ("إلغاء الطلب"). Copy must state result (no "نعم/لا").
## Drawer (Sheet) — symbol `319:347`
480x800, side panel, bg Surface, Shadow/XL. Header pt20 pb16 px24 gap12 + bottom border Border/Subtle (close 20px, title Heading/SM "الطلب TS-10482", subtitle Body/MD/Regular "سالم أحمد الورفلي · طرابلس"). Body px24 py20 gap16 scroll: status Badge + key/value rows (py10, bottom border Border/Subtle, label Body/MD/Regular Text/Secondary at start, value Body/MD/Medium Text/Primary at end). Footer border-top, pt16 pb20 px24 gap12: Danger "رفض" + Secondary "طلب مستندات" + Primary "قبول الطلب".
## Overlay Header · Shell — `483:90` (480x89) header used by overlays in shell.

## Table · Pagination — page 320:199
Example: `321:136` "Requests table" 1356w: Toolbar(60) → Tabs (Underline with counts, 45) → Header row 44 → rows 60 → Pagination 60.
- Table Header Cell `320:212`: Type = Text | Sortable | Sorted | Checkbox(48w). h44, px16, gap4, bg Component/Table/Header-Bg #f6f7f7, bottom border Border/Default, label Body/SM/Medium 12/18 Text/Primary (sortable Text/Secondary?), sort icon 14px (arrow-down-02 when sorted; arrow-up-down when sortable).
- Table Cell `320:337`: Type = Text | Text + Sub | Person | Merchant | Amount | Badge | Date | Actions (96w) | Checkbox (48w); State = Default | Hover | Selected. h60, px16, bg Surface, bottom border Border/Subtle. Text: Body/MD/Regular (IDs like TS-10482). Text+Sub: Body/MD/Medium + Body/SM/Regular Text/Tertiary. Person: Avatar sm 32 circle initials + name/phone, gap10. Merchant: square avatar radius 8 + name/location. Amount: Number/SM (14/22 medium, tabular) "4,500.00 د.ل". Badge: Badge md subtle (or Status Badge). Date: date + time sub ("19 أكتوبر 2026" / "10:24 ص"). Actions: ghost Icon Buttons sm 32 (view, more-vertical), gap4. Hover bg Background/Hover; Selected bg Background/Brand-Subtle.
- Table Toolbar `320:338`: h60, px16 py12, gap8, bg Surface, bottom border Border/Default. Inline-start: Primary md "طلب جديد" (+plus-sign) + Outline "تصدير" (share-08). Spacer. Inline-end: Outline "ترتيب" (arrow-up-down), Outline "فلتر" (filter), Search Input 280w (search-01 + ⌘K shortcut kbd: border Border/Default radius 4 px6, Body/SM/Regular Text/Tertiary).
- Pagination `320:439`: Type = Numbers | Simple. h60, px16 py12, gap12. Outline md "السابق"/"التالي" buttons with arrow-right-02/arrow-left-02 (RTL), page numbers gap4; result count text "عرض 1–10 من 118 طلب" Body/SM/Regular Text/Tertiary at far end.
- .Page Number `320:391`: State Default | Hover | Current; 36x36, radius 8, Body/MD/Medium Text/Secondary; Current: Background/Brand-Subtle + 1px Border/Brand + Text/Brand. Ellipsis "…".
- Data Table (from Global DS) `2108:381`: Data Table/Tag (color dots 20px; Success|Info|Neutral|Brand|Warning), Filter Chip (Type Filter 151x32 | Add 32x32), Header Cell (h52 Text|Sortable|Sorted|Checkbox), Avatar Group (Count 1|2|3|4+, 28px overlapped), Cell (h64; Text, Text+Icon, Person, Avatars, Badge, Amount, Date, Progress, Checkbox, Actions, Text+Sub, Product × Default|Hover|Selected), Toolbar (1248x123, two-row w/ filter chips), Add Row (h52).
- Edit Cell (Global DS) `2184:576`: Type Text|Number|Select|Date|Checkbox × State Default|Hover|Editing|Error|Disabled, 160x48 (inline-editable grid).
Rules: Status column uses Status Badge ("cellOf · swapBadge").

## Navigation · Web — page 324:192
- Nav Item `324:223`: Level = 1 (h40) | 2 (h36); State = Default | Hover | Active; Caret = None | Closed | Open (Level 1 only). 232w, px12, gap10, radius 8. Icon 20px at inline-start (right), label flex-1 ellipsis Body/MD/Medium (active Body/MD/Bold Component/Nav/Item-Active-Fg #137144), active bg Component/Nav/Item-Active-Bg #f1faf6; optional count pill (Background/Brand, 2px Surface border, 11/16 bold white, min-w18 px5); caret 14px (arrow-down-01 open / arrow-left-01 closed) at inline-end. Level 2 = tree children (Leaf h30 with guide line + tick in "B · Light" sample).
- Sidebar · Ultimate `565:773`: System = Bank | Admin | Merchant | Insurance; Layout = Full (260x1024) | Rail (72x1024). Full anatomy (Bank 565:70): Top 182 [Brand row y20 h28: collapse icon 20 (inline-end/left) + horizontal logo 79x28 (inline-start/right); Context card y64 228x54 (portal name "بوابة المصرف" Body/SM/Bold + org "مصرف الجمهورية · فرع طرابلس" Body/SM/Regular, chevron 14 → org switcher); Search Input md y134 228x36 ("انتقل إلى..." + ⌘K kbd)]; Nav 633 [px16; Group "عام" items h40 gap2; Divider 1px; collapsible Nav Groups h40]; Bottom 209 [Nav items المحادثات (count) · الإعدادات · المساعدة h40 gap2; User row 228x54: avatar 40 + name Body/MD/Bold + role Body/SM/Regular + logout 18px icon]. Optional Gauge Widget · Shell `470:63` (224x161, hidden by default).
- Nav Groups `584:811` per system (Bank: التمويل/المحفظة/الشركاء والمنتجات; Admin: الأطراف/التشغيل/الحوكمة; Merchant: المبيعات/المتجر/المالية): State = Closed (h40) | Open | Current.
- Rail Item `564:190`: State Default | Hover | Active, 44x40 (icon-only, needs tooltip).
- Breadcrumbs `324:492`: Length 2 | 3 | 4; gap6, separator arrow-left-01 12px (RTL), ancestors Body/SM/Regular Text/Tertiary (links), current Body/SM/Medium Text/Primary.
- Top Bar · Shell `516:35774`: for ≤768 (tablet portrait/mobile). h64, px16 py12, gap6, bg Component/Shell/Panel, bottom border Component/Shell/Card-Border. Inline-start: menu button 40 (opens sidebar as drawer from right) + logo 79x28; spacer; inline-end: search 40, chat 40 (bubble-chat), bell 40 (notification-01), avatar 36 initials.
- Panel Header · Shell `470:279`: h84, px24 py18, gap14, bottom border Border/Subtle. Inline-start: icon box 48 (Component/Shell/Card + 1px Card-Border, radius 12, 24px icon) + title block gap4 [title Heading/MD 20/30 bold + optional count Badge sm subtle; sub Body/MD/Regular Text/Tertiary e.g. "مصرف الجمهورية · فرع طرابلس · آخر تحديث 3:10 م"]. Spacer. Inline-end actions gap8: Primary (Action 1), Outline (Action 2), Ghost (Action 3), outline Icon Button sm 32 (bell). = PageHeader.
- Page Title · Shell `470:322` (1116x44) — lighter in-content title row.

## Web · App Shell — pattern page 566:1152, set `566:1935`
Size = 1440 | 1280 | 1024 | 768 (all h1024).
- 1440: page bg Component/Shell/Bg #f6f7f7 (+ "Ambient glow" ellipse 700x420 Component/Shell/Ambient #13714414 at top near sidebar, y -260). Sidebar Full 260w flush at inline-start (right, x1180), full height, no card. Panel = card at x16 y16, 1164x992 → margins 16 all around (except sidebar side touching), bg Component/Shell/Panel #fff, 1px Component/Shell/Card-Border #dddfe1, radius 20, shadow 0 4 16 0 Component/Shell/Shadow #0f171a14, overflow clip. Panel Header 84h. Content: pt22 pb24 px24 (content area 1114x860).
- 1280: sidebar 260 Full, panel 1004w (same structure).
- 1024: Sidebar Rail 72w; panel 936x992 at 16/16; content 886w.
- 768: no sidebar; Top Bar 64h full-width; panel at x16 y72 (64+8), 736x936; content 686w. Menu opens sidebar drawer from right.
- Content Slot `566:1323`: placeholder (dashed 1.5px Border/Subtle, radius 16).
- Mobile app shell (Global DS) `2200:702`: Tab Bar | Stack | Modal (390x844) — out of web scope.
Breakpoints: ≥1280 full sidebar, 1024–1279 rail, ≤768 (and <1024?) top bar + drawer.

## Card · Stat — page 326:4
- Card `326:26`: State = Default | Interactive (Shadow/SM 0 2 4 -1, hover lift; clickable) | Selected (brand border). Description: "حد 1px وزاوية 12 وحشوة 20". bg Surface, 1px Border/Default, radius 12, p20, gap12; header row: title Heading/XS (16/26 bold) at inline-start + more-horizontal 20px at inline-end; content area bg Background/Subtle #f6f7f7 radius 8.
- KPI Card · Shell `470:393`: Tone = Brand | Warning | Info | Danger; 264x152, p18, gap6, bg Component/Shell/Card + 1px Card-Border, radius 16, overflow clip. label Body/LG/Bold 16/26; sub Body/SM/Regular Text/Tertiary ("بالدينار · هذا الشهر"); value Number/LG (24/34 bold) integer Text/Primary + decimals ".00" Text/Tertiary (pt6); delta row gap6: tail Body/SM/Regular Text/Tertiary ("عن الشهر الماضي") + delta Body/SM/Bold Text/<Tone> ("+12.4%"). Sparkline 84x52 tone-colored at bottom inline-end corner (absolute). → StatCard.
- Task Card · Shell `483:144`: Tone = Brand | Warning | Danger | Info; 270x168, p18, gap6, radius 16, card border. Top row: arrow-left-02 18px (go) at inline-end + 32px tile radius 9 bg <Tone>-Subtle with 18px icon at inline-start; count Heading/XL 30/40 bold; label Body/MD/Bold; hint Body/SM/Regular Text/<Tone> ("أقدمها من 9 ساعات"). Clickable link card → TaskCard.
- Card Header · Shell `468:434`: Trailing = None | Link ("عرض الكل" Body/SM/Bold Text/Brand) | Badge | Action; title Heading/XS 16/26 + sub Body/SM/Regular Text/Tertiary gap3. → CardHeader slot of Card.
- Chart Card `326:63` (560x284): Card Header + chart area.
- Detail Row (Global DS) `2113:172`: Tone Default | Muted (318x55, label/value pair). Detail Card `2113:173` (358x459): titled key-value list (like Drawer body).
- Stat cards (Global DS, off-page `2194:8`): Stat · Activity Card Chart = Ring | Bars | Line (220x224); Stat · Breakdown Card (360x204, segmented bar + legend); Stat · Gauge Card Status = Normal | Warning | Critical (300x176).

## Tooltip · Popover — page 327:4
- Tooltip `327:41`: Position = Top | Bottom | Right | Left; Size = sm (single line, ~82x37) | md (title + 2-line body, 155x83). Box bg Component/Tooltip/Bg #1a2629, fg Component/Tooltip/Fg #fff, px12 py10, gap2, radius 8, Shadow/MD; md title Body/SM/Bold + body Body/SM/Regular 80% opacity; arrow 12x7. → existing tooltip.tsx (restyle).
- Popover `327:42`: 300w, bg Surface, 1px Border/Default, radius 12, p16, gap12, Shadow/LG. Header: title Body/MD/Bold at inline-start + close 16px at inline-end; body Body/SM/Regular Text/Secondary; link Body/SM/Bold Text/Brand ("اقرأ عن المرابحة"). Example: explains installment calc.
- Coachmark · Shell `518:35838`: Arrow = Right | Left | Top | Bottom | None, 320x189 (onboarding tips). Coach Tooltip (off-page `2250:155`): Arrow = Top Right | Top Left | Bottom Right | Bottom Left, 300x250.

## File Upload — page 327:83
- Dropzone `327:108`: State = Default | Hover | Error. 400w, px24 py28, gap8, centered column; bg Background/Subtle #f6f7f7, 1.5px dashed Border/Strong #bfc4c6, radius 12 (hover = brand dashed + brand-subtle bg; error = danger). 44px circle icon wrap (Surface + Border/Default) with upload-04 20px; line: CTA Body/MD/Bold Text/Brand ("ارفع صورة الهوية") + Body/MD/Regular Text/Secondary ("أو اسحبها هنا"); constraint Body/SM/Regular Text/Tertiary ("JPG أو PNG أو PDF · حتى 5 ميجا").
- File Item `327:139`: State = Uploading | Done | Error. 400x64, px14 py12, gap12, bg Surface, 1px Border/Default, radius 10. 40px file icon tile (Background/Brand-Subtle radius 8, image-01/file icon 20px) at inline-start; text: filename Body/MD/Medium + progress row (percent Body/SM/Medium Text/Tertiary + 4px track Background/Muted with Background/Brand fill, radius full) — Done shows size/check, Error shows danger message; action 18px (cancel-01 / delete / retry) at inline-end.

## Date Picker — page 337:4
- Calendar `337:24`: 338x428 popover; bg Surface, 1px Border/Default, radius 12, p16, gap8, Shadow/LG. Header: month "أكتوبر 2026" Body/LG/Bold centered; prev/next 18px arrows (arrow-right-01 / arrow-left-01, RTL-mirrored). Weekday row h24 cells 40w gap4, Body/SM/Medium Text/Tertiary (س أح إث ث أر خ ج — week starts Saturday). 6 week rows gap4. Footer pt8 gap8 at inline-end: Ghost sm "مسح" + Primary sm "تطبيق". Description: "الأسبوع يبدأ يوم السبت. الأرقام غربية. للفترات (التقارير) والتواريخ المفردة (تاريخ الميلاد)."
- .Day `337:23`: State = Default | Hover | Today | Selected | Range start | In range | Range end | Disabled | Outside. 40x40 radius 8; Default Body/MD/Regular Text/Primary; Today 1px Border/Brand + Body/MD/Bold Text/Brand; Selected/Range start/end Background/Brand + Text/On-Brand bold; In range Background/Brand-Subtle (no radius) + Text/Brand; Disabled/Outside Text/Disabled; Hover Background/Hover.
- Date Range Field `337:188`: 300x36 input (Component/Input/Bg, border, radius 8, px10 gap8, Shadow/XS): calendar-03 16px at inline-start, value "10 أكتوبر – 17 أكتوبر 2026" Body/MD/Regular, chevron arrow-down-01 14px at inline-end. Opens Calendar in popover.

## Kit · Installments — page 334:136 (Tayser domain composites)
- Installment Row `334:212`: Status = Paid | Due soon | Upcoming | Overdue. 358w, px16 py14, gap12, bottom border Border/Subtle. Inline-start: 36px circle index (tone-subtle bg + Body/MD/Bold tone text, e.g. "4"); text: date Body/MD/Medium ("22 أكتوبر 2026") + "القسط 4 من 12" Body/SM/Regular Text/Tertiary; inline-end amount column: Number/MD 16/26 medium ("375.00 د.ل") + Badge md subtle w/ dot ("بعد 3 أيام"). Tones: Paid=success, Due soon=warning, Upcoming=neutral, Overdue=danger. Description: same states in customer app and bank portal.
- Capacity Meter · V2 `4010:1652`: State = Healthy | Near limit | Over. 358x164, bg Component/Mobile/Card-Bg #f6f7f7, radius 20, p20, gap12. Row: label Body/MD/Medium Text/Secondary ("متاحك الشهري للأقساط") + state text Body/SM/Bold tone ("قريب يخلص"); value Number/XL 30/40 bold + currency "د.ل" Body/MD/Medium (baseline gap6); 8px track Background/Muted radius 4, fill tone (Background/Warning for near limit; brand healthy; danger over); meta Body/SM/Medium Text/Secondary ("مستخدم 380.00 من 792.00 · 33% من المرتب"). Rule: available = 33% of salary − existing deductions.
- Timeline Step `334:280`: State = Done | Current | Upcoming; Last = No (h62) | Yes (h42). gap12; rail 14x42 (dot + connector line) at inline-start; text pb20: title Body/MD/Bold, time Body/SM/Regular Text/Tertiary. Steps: أُرسل، وافق البنك، وقّعت العقد، التاجر يجهّز، تم التسليم.
- Price Pair · V2 `4010:1667`: Cash = On | Off. 358w two tiles gap12, each p16 radius 16 gap4. Cash tile: 1px Border/Default, label Body/SM/Medium Text/Secondary "كاش · نقدي أو بطاقة", price Heading/SM 18/28 bold, sub "مرة وحدة". BNPL tile: Background/Brand-Subtle + 2px Background/Brand border, all Text/Brand: "تقسيط من المرتب" / "375.00 د.ل / شهر" / "12 شهر · الإجمالي 4,500.00 د.ل". Cash=Off hides cash tile.
- Request Card `334:365`: Status = Pending | Approved | Rejected. 400w, bg Component/Mobile/Card-Bg #f6f7f7, radius Radius/Mobile/Card-Lg 20, p16, gap14. Header: customer (avatar 40 + name Body/MD/Bold + "طلب تفعيل · منذ ساعتين") + status Badge. Details box bg Surface radius 12 p12 gap8 (key/value rows Body/SM). Actions: Outline lg "رفض" + Primary lg "قبول" flex-1 h44 radius 12. Approved shows monthly available; Rejected shows reason.
- Recommendation Card · V2 `4010:1761`: Tone Brand | Warning | Info (358x218). Ledger Summary · V2 `4010:1762` (358x104). Available Card `4083:42146`: State Default | Low | Estimate (358x178). Account Status Card `2268:784` (358x180).
- Product Card `334:163` (Layout Grid 176x316 | List 358x144 | Compact 132x184); Product Card · Final `2244:594` (Eligibility = Within | Over | Guest | Pending, 180w) — final chosen version; V2/Product Card `2219:21044` (Default | Out of stock). Mostly customer/mobile storefront; merchant web may reuse in catalog.
- Numbers rules section `335:72` ("قواعد الأرقام في تيسير"): Western digits, 2 decimals, "د.ل" currency suffix, LTR numerals.

## Charts — page 557:63454 (tokens: Component/Chart/Grid #eeeff0, Chart/Brand-Area #13714447, Brand-Fade #13714400, Brand-Glow #13714438; axis labels Body/XS/Bold 11/16)
- Line Chart `557:63704`: Tone = Brand | Info | Warning | Danger; Tooltip = On | Off; 640x200 area+line with fade gradient, horizontal grid lines, vertical guide + Marker + Chart Tooltip when On.
- Sparkline `468:403`: Tone Brand | Warning | Info | Danger, 120x40.
- Bar Chart `557:63896`: Tone Brand | Info | Warning; Highlight On | Off (one bar emphasised), 640x202.
- Segment `468:205` (State Off|Brand|Warning|Danger|Info, 24x6 pill) + Segment Row `470:394` (344x18: label + N segments; SLA/step deadlines "مهلة الخطوات").
- Split Bar `557:63918`: Parts = 2 | 3 | 4, 320x10 stacked proportion bar.
- Gauge `470:55` (230x128 semicircle).
- Legend Row `468:328`: Tone Brand|Info|Warning|Danger|Muted (340x18 dot + label + value). Trend Row `557:63961` (Tone ×4, 342x32). Chart Footer `557:64071` (390x224; period + average + delta, e.g. "المتوسط اليومي 64,225.00 د.ل +4.1%").
- Chart Tooltip `468:206` (96x26 dark pill) + Marker `468:210` (10x10 ring).
- Timeline Node `468:371` (Done|Current|Upcoming × Last No|Yes, 300x58) and Stage `468:387` (Done|Current|Upcoming, 104x56).
- Libya Map `568:63584` (480x493 choropleth) + City Row `568:63609` (300x40: city, value, pct, 6px bar).
- Funnel `568:63627` (640x240 request funnel). Source Bar `568:63659` (420x56). Trend Badge `568:63870` Direction Up | Down (72x22).
- KPI · Mini Bars `568:63922` Tone Brand|Warning|Info (320x110). Goal Progress `568:63953` Tone ×3 (320x46: label, value/target, pct + 8px bar). Channel Split `568:63963` (380x116).
- Example panels (Light + Dark shell variants exist: "Panel · Shell (Dark)" 557:122389, "Panel · Dark" 570:482) → a dark theme exists for shell/charts.

## Chat — page 557:63453
- Chat Bubble `518:35871`: Side = Me (Background/Brand, white text, radius 16/16/16/4 — tail corner at bottom-left in RTL; my messages on the LEFT) | Them (surface/muted, sender name, on the RIGHT). 360w (max 420), pt10 pb8 px14, gap4; optional sender Body/SM/Bold; message Body/MD/Regular; optional file attachment row (radius 10, Background/Brand-Hover on Me; name Body/SM/Bold + size Body/XS/Medium 11/16 + download 22px); meta row: time Body/XS/Medium + read tick-02 14px.
- Chat Conversation `518:35962` (inbox row): State = Default | Active; Party = Bank | Insurance | Taysir. 340w, p12, gap12, radius 14 (active bg Component/Shell/Nav-Active). Avatar 44 circle initials at inline-start; text: name Body/MD/Bold + party Badge sm subtle ("فريق المصرف"); context Body/SM/Medium Text/Brand ("TS-10482 · سالم الورفلي"); last message Body/SM/Regular Text/Tertiary ellipsis; meta at inline-end: time Body/XS/Medium + unread pill (Background/Brand, radius 10, px7, Body/XS/Bold white).

## 2. Layout spec — Web App Shell (exact)

| Breakpoint | Sidebar | Top bar | Panel (card) | Panel header | Content padding |
|---|---|---|---|---|---|
| ≥1280 (1440 / 1280 frames) | Full, **260w**, full height, at inline-start (right), no card, on `Shell/Bg` #f6f7f7 | none | inset **16px** top/bottom/inline-end; touches the sidebar; radius **20**; 1px `Shell/Card-Border`; shadow 0 4 16 `Shell/Shadow`; 1164×992 at 1440 | **84h**, px24 py18, gap14, bottom border Border/Subtle | pt **22**, pb **24**, px **24** (content 1114 wide at 1440) |
| 1024–1279 | Rail **72w** (Rail Item 44×40) | none | 936×992 at 1024 | 84h | 24 |
| ≤768 (and probably <1024 on touch) | hidden; opens as a drawer from the right via the menu button | **64h**, px16 py12, gap6, bottom border | x16, y72 (64 + 8), 736×936 at 768 | 84h | 24 |

Full sidebar internals (260w, items 228w at px16): **Top 182** [brand row y20 h28 (logo 79×28 + 20px collapse button); context/org switcher card y64 h54; search input y134 h36 with "⌘K"]. **Nav** [group "عام" (general) with items h40 and gap 2; 1px divider; collapsible Nav Groups h40 that expand to Level-2 items h36]. **Bottom 209** [conversations (with count), settings and help at h40; user row h54 (avatar 40, name, role, logout)]. There is also an optional Gauge Widget 224×161.
Page background has an "ambient glow" ellipse (700×420, `Shell/Ambient` brand at 8% alpha) blurred near the top on the sidebar side. It is decorative and should be built with CSS radial-gradient.

## 3. Final mapping table

Legend: **existing** = file already in `resources/js/components/ui/`; **add** = `npx shadcn add <name>` (base-nova / Base UI); **—** = no shadcn base. Composite paths are suggestions: `components/ui/*` for kit primitives, `components/*` for shared composites, `features/<domain>/*` for domain-only pieces.

| Component | Figma id | shadcn base (existing/add) | custom composite name (file) | notes |
|---|---|---|---|---|
| Button | 303:869 | button (existing) | components/ui/button.tsx (restyle) | Variants primary/secondary/tinted/outline/ghost/danger(solid)/link; sizes sm32/md36/lg44/xl52; loading state (spinner at icon-start); Focus/Brand 3px ring; md default |
| Icon Button | 303:64130 | button (existing, icon sizes) | components/ui/button.tsx `size="icon-*"` + components/icon-button.tsx (Button + Tooltip) | Square 32/36/44; Figma requires a Tooltip on every one |
| Input | 305:923 | input, field, label (existing) | components/ui/input.tsx (restyle) + components/form-field.tsx | Label/helper/error/required star; md h36 px10 r8; add-ons via input-group |
| Input add-ons (search/currency/phone/password) | 305:179/353/539/749 | input-group (add), kbd (add) | components/money-input.tsx, components/phone-input.tsx, components/password-input.tsx, components/search-input.tsx | Currency suffix "د.ل" + divider; phone "+218" picker; ⌘K kbd on search |
| Text Area | 306:128 | textarea (add) | components/ui/textarea.tsx | Same field states as Input |
| OTP Input | 306:198 (+306:145) | input-otp (add) | components/ui/input-otp.tsx (restyle) | 4/6 digits; lg 52×56 r12, md 44; always LTR; resend countdown caption |
| Select | 314:417 | select (add) | components/ui/select.tsx | md h36; open = focus ring; chevron at inline-end |
| Menu / Menu Item | 314:326 / 314:210 | dropdown-menu (existing), combobox/command (add) | components/ui/dropdown-menu.tsx (restyle), components/filter-menu.tsx (multi-select with Clear/Apply footer) | Menu r12 p6 Shadow/MD; item h38 r6; Search type = command/combobox |
| Checkbox | 308:61 / 308:136 | checkbox (add) | components/ui/checkbox.tsx | 20/24, r6, 1.5px border; indeterminate |
| Radio | 308:86 / 308:159 | radio-group (add) | components/ui/radio-group.tsx | 20/24 |
| Radio Card | 308:219 | radio-group (add) | components/radio-card.tsx | Installment term / payment method; On = 2px brand border |
| Toggle Switch | 308:111 / 308:184 | switch (add) | components/ui/switch.tsx | md 36×20, lg 44×24 |
| Badge | 312:275 | badge (add) | components/ui/badge.tsx | color × style(subtle/outline/solid) × size md/sm × dot/icon |
| Status Badge | 2112:141 | badge (add) | components/status-badge.tsx | 5 canonical statuses (Draft/In Progress/In Review/Completed/Blocked) + domain-status map; Icon-only (28) or Label (h28) |
| Count Badge | 312:282 | badge (add) | components/ui/badge.tsx `variant="count"` | Dot 8 / Count h16; brand/danger |
| Tag / Filter chip | 312:355, 468:227, 2108:405 | toggle (add) or badge | components/filter-chip.tsx | Selectable chip sm/md/lg; Filter Pill · Shell; Data Table Filter Chip (+Add) |
| Tag · Styled | 2112:221 | badge (add) | components/ui/badge.tsx `variant="tag"` | Outline/Soft/Soft Large × 6 colors (same cva as Badge) |
| Avatar | 312:406 | avatar (add) | components/ui/avatar.tsx + components/party-avatar.tsx | Initials/Icon/Merchant(square r8); 24–64; status dot |
| Avatar Group | 2110:467 | avatar (add) | components/avatar-group.tsx | 1/2/3/4+ overlapped 28 |
| Alert | 315:77 | alert (add) | components/ui/alert.tsx | 4 intents; title/description/actions/closable |
| Approval banner "يحتاج موافقة ثانية" | — (not in Figma) | alert (add) | components/approval-banner.tsx | Compose Alert Warning + actions; **design gap, ask designer** |
| Toast | 315:93 | sonner (existing) | components/ui/sonner.tsx (restyle) | Inverse #1a2629, r12, 420w, undo action |
| Banner | 315:130 | alert (add) | components/page-banner.tsx | Full-width strip, centred, intent bg, underlined CTA, closable |
| Notification Card | 2184:740 | — | components/notification-card.tsx | Card/Toast styles × 5 types (Global DS) |
| Tabs (Underline/Pill) + Tab Item | 316:132 / 316:77 | tabs (add) | components/ui/tabs.tsx (variants underline/pill, count slot) | Underline h44 gap24, 2px brand indicator; counts |
| Segmented Control | 316:175 | toggle-group (add) | components/ui/segmented-control.tsx | 2–4 segments, h40, track #eeeff0, active brand |
| Spinner | 317:69 | spinner (existing) | components/ui/spinner.tsx (restyle) | brand/neutral/inverse; 16/24/32 |
| Progress Bar | 317:41 | progress (add) | components/ui/progress.tsx | brand/warning/danger; h8/h4 |
| Steps (horizontal) | 317:188 | — | components/stepper.tsx | Done/Current/Upcoming dots 28 + connectors; first step on the right |
| Step Rail / Step Item · Shell | 483:145 / 483:52 | — | components/wizard-step-rail.tsx | Vertical wizard rail; 5 states incl. Attention/Waiting |
| Check Row · Shell | 483:89 | — | components/check-row.tsx | KYC checks Pass/Fail/Warn/Pending |
| Skeleton | 317:87 | skeleton (existing) | components/ui/skeleton.tsx + components/skeletons.tsx (line/circle/block/list-row/card) | Deferred-prop loading states |
| Empty State | 317:253 | empty (existing) | components/ui/empty.tsx (restyle) + components/empty-state.tsx | Empty/No results/Error/Offline × Page/Section |
| Dialog | 319:346 | dialog (existing) | components/ui/dialog.tsx (restyle) + components/confirm-dialog.tsx | 480w r16 Shadow/XL; Confirm/Destructive/Form/Success; icon wrap 44 |
| Drawer (side panel) | 319:347 | sheet (add) | components/ui/sheet.tsx + components/detail-sheet.tsx | 480w full height; header/body/footer borders; key-value rows |
| Overlay Header · Shell | 483:90 | — | (part of sheet/dialog header) | 480×89 |
| Table cells/header | 320:212 / 320:337 | table (add) | components/ui/table.tsx + components/data-table/cells.tsx (TextSub, PersonCell, MerchantCell, AmountCell, DateCell, StatusCell, ActionsCell) | Header h44 bg #f6f7f7; row h60; hover/selected |
| Data Table (Global DS) | 2108:381, 2184:576 | table (add) (+ @tanstack/react-table needs **owner approval**) | components/data-table/data-table.tsx | h52 header / h64 cell variant; Product/Progress/Avatars cells; Edit Cell states |
| Table Toolbar / FilterBar | 320:338, 2110:646 | input-group, button | components/data-table/table-toolbar.tsx (FilterBar) | h60 px16 gap8: primary + export at inline-start; sort, filter, search 280 at inline-end |
| Pagination | 320:439 / 320:391 | pagination (add) | components/ui/pagination.tsx + components/data-table/table-pagination.tsx | Numbers/Simple; page 36 r8 current brand-subtle; "عرض 1–10 من 118" |
| Nav Item / Nav Group | 324:223 / 584:811 | sidebar (add), collapsible (add) | components/ui/sidebar.tsx (restyle) + layouts/app-sidebar/nav-item.tsx | L1 h40 / L2 h36, r8, active bg #f1faf6, count pill, caret |
| Sidebar · Ultimate (Full/Rail) | 565:773 | sidebar (add) | layouts/app-sidebar/app-sidebar.tsx (+ org-switcher, nav-user) | 260 / 72; per-system nav config (Bank/Admin/Merchant/Insurance) |
| Rail Item | 564:190 | sidebar (add) + tooltip | (sidebar collapsed mode) | 44×40 |
| Breadcrumbs | 324:492 | breadcrumb (add) | components/ui/breadcrumb.tsx | gap6, 12px mirrored chevron |
| Top Bar · Shell | 516:35774 | — | layouts/app-shell/app-topbar.tsx | ≤768; menu, logo, search/chat/bell, avatar |
| Panel Header · Shell (PageHeader) | 470:279 / 470:322 | — | components/page-header.tsx | 84h; icon box 48, title Heading/MD + count badge, sub, actions (≤1 primary) |
| App Shell | 566:1935 | sidebar (add) | layouts/app-layout.tsx (+ layouts/app-shell/app-panel.tsx) | See section 2; ambient glow; panel r20 |
| Card | 326:26 | card (add) | components/ui/card.tsx | r12 p20 1px; Interactive/Selected |
| Card Header · Shell | 468:434 | card (add) | components/ui/card.tsx `CardHeader` + `CardAction` | Trailing none/link/badge/action |
| KPI Card · Shell (StatCard) | 470:393 | card (add) | components/stat-card.tsx | 264×152 r16 p18; value + muted decimals; delta tone; sparkline |
| Task Card · Shell | 483:144 | card (add) | components/task-card.tsx | Count Heading/XL; tone tile; link card |
| Detail Row / Detail Card | 2113:172 / 2113:173 | — | components/description-list.tsx | Key/value rows (also used in Drawer, Request Card) |
| Stat cards (Activity/Breakdown/Gauge) | 2202:135 / 2202:136 / 2211:164 | card + chart | components/charts/*-card.tsx | Global DS dashboards |
| Tooltip | 327:41 | tooltip (existing) | components/ui/tooltip.tsx (restyle) | #1a2629 r8 px12 py10; sm/md (title + body) |
| Popover | 327:42 | popover (add) | components/ui/popover.tsx + components/info-popover.tsx | 300w r12 p16 Shadow/LG; title/close/body/link |
| Coachmark / Coach Tooltip | 518:35838 / 2250:155 | popover (add) | components/coachmark.tsx | Onboarding; 5 arrow positions |
| Dropzone (FileDrop) | 327:108 | — | components/file-drop.tsx | Dashed 1.5px r12, default/hover/error; types and size limit |
| File Item | 327:139 | progress (add) | components/file-item.tsx | Uploading % / Done / Error; 400×64 r10 |
| Calendar / Day | 337:24 / 337:23 | calendar (add; brings react-day-picker + date-fns, **needs owner approval**) | components/ui/calendar.tsx (restyle) | Week starts Saturday; Western digits; range; footer Clear/Apply |
| Date Range Field (DatePicker) | 337:188 | popover + calendar (add) | components/date-range-picker.tsx | 300×36 trigger |
| Line / Bar / Sparkline | 557:63704 / 557:63896 / 468:403 | chart (add; brings **recharts, needs owner approval**) | components/charts/line-chart.tsx, bar-chart.tsx, sparkline.tsx | Tones; fade area; tooltip and marker |
| Segments / Split Bar / Gauge / Goal / Mini Bars / Channel Split / Source Bar / Funnel | 468:205, 557:63918, 470:55, 568:63953, 568:63922, 568:63963, 568:63659, 568:63627 | chart (add) or plain divs | components/charts/{segment-row,split-bar,gauge,goal-progress,mini-bars,channel-split,source-bar,funnel}.tsx | Most are simple flex/div bars (no lib needed) |
| Legend / Trend Row / Trend Badge / Chart Footer / Chart Tooltip | 468:328, 557:63961, 568:63870, 557:64071, 468:206 | chart (add) | components/charts/{legend-row,trend-row,trend-badge,chart-footer}.tsx | Trend badge Up/Down tone |
| Timeline Node / Stage (charts) | 468:371 / 468:387 | — | components/timeline.tsx (shared with Kit Timeline Step) | Done/Current/Upcoming × Last |
| Libya Map + City Row | 568:63584 / 568:63609 | — | features/analytics/libya-map.tsx, city-row.tsx | SVG choropleth asset |
| Chat Bubble | 518:35871 | — | features/chat/chat-bubble.tsx | Me = brand on LEFT (RTL); Them = right; file attachment; read tick |
| Chat Conversation (inbox row) | 518:35962 | — | features/chat/conversation-row.tsx | Party Bank/Insurance/Taysir; unread pill; context link |
| Installment Row | 334:212 | — | components/installment-row.tsx (InstallmentPlan list) | Paid/Due soon/Upcoming/Overdue; index 36 |
| Installment plan (Radio Card + Price Pair) | 308:219 + 4010:1667 | radio-group | components/installment-plan-card.tsx, components/price-pair.tsx | Term selection; cash vs BNPL tiles |
| Capacity Meter · V2 | 4010:1652 | progress | components/capacity-meter.tsx | Healthy/Near limit/Over; 33% of salary rule (mobile-styled) |
| Timeline Step | 334:280 | — | components/timeline.tsx | Order stages: sent, bank approved, contract signed, merchant preparing, delivered |
| Request Card | 334:365 | card | features/requests/request-card.tsx | Pending/Approved/Rejected; accept/reject actions |
| Product Card (Final) | 2244:594 (334:163, 2219:21044) | card | features/catalog/product-card.tsx | Eligibility Within/Over/Guest/Pending; mostly storefront |
| Recommendation / Ledger / Available / Account Status cards | 4010:1761, 4010:1762, 4083:42146, 2268:784 | card | features/*/… | Mobile-first; build on demand |
| MoneyText | (all amounts, e.g. 320:273, Number/* styles) | — | components/money-text.tsx (uses lib/format.ts) | "4,500.00 د.ل"; muted decimals variant (KPI); tabular LTR digits |
| Separator / Divider | many | separator (existing) | components/ui/separator.tsx | Border/Subtle 1px |
| Scroll areas (drawer body, menus) | 319:354 | scroll-area (add) | components/ui/scroll-area.tsx | Optional |
