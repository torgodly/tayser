# Gaps, kit-rule conflicts, and keeping design and code in sync

Contents
- 1. Gap classes
- 2. The designer question
- 3. Kit-rule conflicts
- 4. Recording answers
- 5. Sync procedure
- 6. A design without variables or components

## 1. Gap classes

| Class | Examples | What you do meanwhile |
| --- | --- | --- |
| Missing | Dark value for a role; hover, focus, disabled, or error state; a size used on screens but absent from the library; RTL guidance for a directional icon; Arabic font; app icon sizes; a component screens use but the library lacks | Kit rule requires it (focus, async states, RTL) → registry default with existing tokens, reported as "kit default, confirm". Otherwise build nothing for it |
| Inconsistent | Raw unbound colors or spacing; near-duplicates (`#1F2937` and `#1E2936`); off-grid values; two names for one role; one name with two values; detached instances; variants of one component with different structure; `ALL_SCOPES` variables with unclear roles | Map the dominant, bound value. Put the rest on the list with counts and node links. Never average or "clean up" values |
| Conflicts with a kit rule | Text contrast below 4.5:1; icons or meaningful borders below 3:1; targets below 24 px; no visible focus; placeholder as the only label; color as the only signal; text inside images; letter spacing or uppercase applied to Arabic | §3 |
| Ambiguous | Which page is canonical; WIP or exploration pages; a library component no screen uses (in v1?); unpublished components; sample photos vs real assets | Exclude from the kit until answered |
| Scope | The design defines a mode, brand, or density the product may not ship | Kit proposal item for the owner |

Never invent to fill a gap: no guessed dark palette, no new color "close to the brand", no
icon from another set, no state styling beyond the registry default.

## 2. The designer question

One combined list per round, sent with the kit proposal (the owner forwards it or answers). Use
the same IDs everywhere (docs, code comments, PR).

| ID | Area | Figma link | Finding | Evidence | Options (recommended first) | Blocks |
| --- | --- | --- | --- | --- | --- | --- |
| DS-01 | Color | `node-id=12:40` | `color/bg/success` has no Dark value | Color collection, Dark mode empty | a) designer supplies it · b) ship success in light only | Badge, Toast |
| DS-02 | Spacing | `node-id=33:7` | Card padding 18 px, off the 4 px grid | 14 cards, unbound | a) 16 px (`p-4`) · b) 20 px (`p-5`) · c) add a step | Card |
| DS-03 | Contrast | `node-id=8:2` | `muted-foreground` on `muted` is 3.2:1 | Light mode | a) darken to `gray/600` (4.7:1) · b) keep for large text only | Every muted label |

Rules: one finding per row; evidence says where and how many; options use existing tokens where
possible; "Blocks" names the kit pieces waiting on it. Keep the list short by grouping identical
findings (one row: "7 raw grays near `gray/500`", with the node list).

## 3. Kit-rule conflicts

Same policy as `design-implementation`: flag, never silently "fix".

1. Put the design value, the rule, and a compliant alternative (an existing token or size) on the
   question list.
2. Tokens: a failing role pair is raised in the kit proposal, because it affects every screen.
   Write the compliant alternative into the theme and name the designer's value beside it in
   the mapping table.
3. Don't wait for the answer: build the compliant version and list it under *Needs owner* in
   the report.
4. If the owner keeps the design value, record it in the docs decisions table.
5. Touch targets: keep the visual size and enlarge the hit area. This needs no approval but is
   reported.

## 4. Recording answers

- Answered gaps move to the decisions table in `docs/design-system.md`: date, ID, decision,
  approved by (owner or designer, through the owner), and the resulting change.
- Open gaps stay in the "Gaps (blocked on design)" section only while a kit piece waits on them.
  That section states what the kit lacks, not a task list.

## 5. Sync procedure

Triggers: the owner or designer says the design changed, a screen finds a mismatch, or a new
library version is published.

1. Re-run the Step 1 default reads on the changed areas (`get_variable_defs` per mode frame,
   `get_context_for_code_connect` for changed sets); the fallback scripts only when they leave a hole.
2. Diff against the mapping table and the component map. They record names and values per mode,
   so no extra snapshot file is needed.
3. Classify each difference and act:

| Change | Action |
| --- | --- |
| Token value changed | Update the theme value and the table row. No component change. Visual check of affected components |
| Token added | Map it (token-mapping §3) and add the row; components adopt it only where the design uses it |
| Token renamed in Figma, same meaning | Update the Figma column only. The code name stays |
| Token meaning changed (a role split in two) | New code token; migrate usages in one change; owner review if screens change |
| Token removed | Find usages. Unused → remove it from the theme. Used → gap row (what replaces it?) |
| New mode | Scope decision for the owner, then token-mapping §5–6 |
| Component option added or renamed | Update the variant map, the value map, and Code Connect in the same change |
| Component structure changed | Treat it as a kit component change: tests, visual check, Code Connect |
| Component removed from the library | Keep the kit component while code uses it; gap row for the replacement |
| New component | Skill Steps 2 and 6–7 |
| Icon, font, or asset changed | assets-icons-fonts; re-download, never patch by hand |

4. Breaking changes to a kit component's props (a renamed or removed variant that screens use):
   owner approval, then update every caller in the same change.
5. Update the docs header: synced date and the designer's version label.
6. Code → design (pushing kit changes into Figma) only on the owner's request, with
   `figma-generate-library`'s reconciliation path.

## 6. A design without variables or components

Some files are drawings: raw colors, no styles, no components. Then:

1. Read the actual values used (`get_variable_defs` lists styles and raw values per node; the
   components script lists unbound colors and spacing per page).
2. Cluster them into a *proposed* token set (roles, scale steps) and a proposed component list
   from repeated patterns, with counts and node links per proposal.
3. Send it to the designer as a gap list ("confirm these roles and values"). Build only the
   registry defaults and confirmed tokens.
4. Recommend, through the owner, that the designer turn the confirmed set into variables and
   components, so later syncs have something stable to diff.
