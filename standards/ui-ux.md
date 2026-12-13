# Zana UI/UX standard

This is the one design standard for the user interfaces of Zana applications:
websites, back offices, business applications, and the frontends that use a
Zana API. People and AI coding agents follow it, so every application looks and
behaves like one family. `AGENTS.md` points here (2.42, `make:agents`); the
rules live only on this page.

**must** is a rule; **should** is the default, which a project changes only for a
reason it writes down; **may** is a choice.

Contents:

1. [Purpose and scope](#1-purpose-and-scope)
2. [Design references](#2-design-references)
3. [Principles](#3-principles)
4. [Application shell and navigation](#4-application-shell-and-navigation)
5. [Typography and hierarchy](#5-typography-and-hierarchy)
6. [Colour and design tokens](#6-colour-and-design-tokens)
7. [Spacing and layout](#7-spacing-and-layout)
8. [Components](#8-components)
9. [Forms and validation](#9-forms-and-validation)
10. [Tables, filters and records](#10-tables-filters-and-records)
11. [Dashboards and charts](#11-dashboards-and-charts)
12. [Dialogs and contextual actions](#12-dialogs-and-contextual-actions)
13. [Loading, empty, success and error states](#13-loading-empty-success-and-error-states)
14. [Responsive design](#14-responsive-design)
15. [Accessibility](#15-accessibility)
16. [Implementation rules](#16-implementation-rules)
17. [Workflow and checklist for agents](#17-workflow-and-checklist-for-agents)

## 1. Purpose and scope

- **Applies to** every screen a Zana application shows: public pages, signed-in
  applications, back offices, settings, error pages, and a separate frontend
  (a single-page or mobile application) that uses a Zana API.
- **Fully** for applications and back offices. **Public marketing pages** may
  take their own brand colours and fonts, through the tokens (section 6); the
  structure, states, responsive and accessibility rules still apply.
- **Technology-independent.** Sections 3 to 15 say what to build; section 16
  says how, in Zana's templates and in other frontends.
- **Versioned** with the framework: each Zana version's documentation holds the
  standard of that version, and `AGENTS.md` links the installed one.
- **Not checked by `check`.** Zana does not parse an application's templates or
  styles. People and agents apply the [checklist](#17-workflow-and-checklist-for-agents);
  the tests of `make:crud` prove its back office follows it.

## 2. Design references

The standard learns from five products and systems. They are **patterns
only**: study how they solve a problem, then apply the rule written here.

| Reference | What to learn from it | Where it shows up here |
|---|---|---|
| [Linear](https://linear.app/) | Application shell, navigation hierarchy, information density, keyboard use, contextual actions | Sections 3, 4, 12 |
| [Stripe's dashboard](https://stripe.com/) | Lists of records, filters, record details, settings, reports | Sections 10, 11 |
| [Material Design 3](https://m3.material.io/) | Colour roles, type scale, tokens, interaction states, accessibility | Sections 5, 6, 8, 15 |
| [Untitled UI](https://www.untitledui.com/) | Component anatomy and variants, page layouts, forms and tables | Sections 7, 8, 9 |
| [Vercel's dashboard](https://vercel.com/dashboard) | Technical resources, environments, deployments, logs, technical settings | Sections 10, 11 |

Rules:

- **must not** copy another product's name, logo, illustrations, icons,
  screenshots, wording, colours as a whole, or code. Zana's look comes from
  its own tokens.
- **must not** adopt a component library because a reference uses one. This
  standard names none; a project that chooses one follows section 16.
- When a reference and this page disagree, this page wins.

## 3. Principles

1. **Content first.** The user's data is the largest, highest-contrast thing
   on the screen. Chrome (navigation, borders, backgrounds) is quiet: neutral
   colours, thin borders, no decoration.
2. **Calm density.** Show enough to work without scrolling: compact rows
   (section 10), 14 px text in tables, generous space between groups rather
   than inside them. Density never goes below the touch and contrast rules.
3. **One primary action per view.** It is the only filled accent button
   on the screen. Everything else is secondary, a link, or in a menu.
4. **Consistency over novelty.** The same thing looks and works the same
   everywhere: one button, one table, one way to confirm, one place for the
   primary action. Reuse before you create (section 8).
5. **State is always visible.** The user always knows what is loading, what
   is empty, what failed and what was saved (section 13).
6. **Keyboard and assistive technology are first-class.** Everything works
   with the keyboard; everything has a name a screen reader can say.
7. **Fast by default.** Server-rendered HTML, little CSS, no blocking script.
   Perceived speed matters: show the layout at once, fill it in, never jump.
8. **Plain words.** Say what happened and what to do next, in the user's
   language, in sentence case, without jargon, blame or exclamation marks.

## 4. Application shell and navigation

**Signed-in applications and back offices:**

```
┌────────────┬──────────────────────────────────────────────┐
│ Product    │ Top bar: page context, search, account menu  │
│            ├──────────────────────────────────────────────┤
│ Sidebar    │ Page header: title, description, actions     │
│ navigation │                                              │
│            │ Content (max --content-width)                │
│ ── group   │                                              │
│ ── group   │                                              │
└────────────┴──────────────────────────────────────────────┘
```

- **Sidebar** (`--sidebar-width`, 15 rem) holds the sections of the
  application, grouped under short labels; **at most two levels**. The current
  item is marked visually and with `aria-current="page"`. Below 64 rem the
  sidebar becomes a menu button in the top bar.
- **Top bar** holds where you are (breadcrumbs or the section name), search
  if the application has it, and the account menu (profile, settings, sign
  out) at the right.
- **Page header**: one `h1`, an optional one-line description under it, the
  primary action at the right, secondary actions beside it or in a "More"
  menu.
- **Breadcrumbs** when a page is three or more levels deep (Customers ›
  Acme › Invoice 2041). The last item is the current page, not a link.
- **Settings** are a section of their own, with a sub-navigation of their
  groups (section 10).
- **Keyboard shortcuts** may be added for frequent actions, and a command
  menu (Ctrl+K / ⌘K) for large applications. Every shortcut must also be a
  visible control, shown in its tooltip or menu, and must not override the
  browser's or the screen reader's own keys.
- **A skip link** ("Skip to content") is the first focusable element and jumps
  to `<main id="main">`.

**Public websites:** a top navigation of at most seven items, the brand at
the left, the primary call to action at the right, a footer with the
secondary links. The language switcher, when there is one, names each
language in that language.

**Landmarks** are required everywhere: `header`, `nav` (with an
`aria-label` when there are several), `main` (once), `footer`.

## 5. Typography and hierarchy

Use the type tokens; never a size in pixels in a component.

| Token | Size | Use |
|---|---|---|
| `--text-2xl` | 28 px | The page title (`h1`), one per page |
| `--text-xl` | 22 px | Section titles (`h2`) |
| `--text-lg` | 18 px | Card and panel titles (`h3`), KPI values may be larger |
| `--text-md` | 16 px | Body text, form fields |
| `--text-sm` | 14 px | Tables, labels, secondary text, buttons |
| `--text-xs` | 12 px | Badges, timestamps, metadata only, never content |

- **Weights:** `--weight-regular` (400) for text, `--weight-medium` (500) for
  labels, buttons and table headers, `--weight-semibold` (600) for titles.
  No other weights, no bold body text for emphasis beyond a few words.
- **Fonts:** `--font-sans`, the system's own interface font, so nothing is
  downloaded; `--font-mono` for code, identifiers, logs and keys. A brand
  font may replace `--font-sans` on public pages, self-hosted (section 16),
  with at most two families on a site.
- **Line length** of running text: at most `--reading-width` (about 70
  characters). **Line height**: `--leading` (1.5) for text, `--leading-tight`
  (1.25) for titles.
- **Hierarchy** comes from size, weight and space, then colour
  (`--color-text-muted` for secondary text). Headings go in order (`h1`,
  `h2`, `h3`), never chosen for their size.
- **Case:** sentence case for titles, buttons, labels and menu items. No text
  in capitals, except abbreviations.
- **Numbers** in tables and KPIs use tabular figures
  (`font-variant-numeric: tabular-nums`) and are right-aligned.

## 6. Colour and design tokens

The tokens are CSS custom properties in **`public/assets/tokens.css`**, the
single source of every colour, size, space, radius, shadow and duration. The
web skeleton has it; `make:crud` writes it when it is missing. Every other
stylesheet uses `var(--…)`; a raw value in a component is a defect.

**Colour roles** (each has a light and a dark value; the dark theme follows
the visitor's system, and `data-theme="light"` or `"dark"` on `<html>` forces
one):

| Token | Role |
|---|---|
| `--color-bg` | The page |
| `--color-surface` | Panels, the sidebar, table headers, hovered rows |
| `--color-surface-raised` | Cards, fields' containers, menus, dialogs |
| `--color-border` | Dividers and card edges (decorative) |
| `--color-border-strong` | Edges of controls: fields, checkboxes, secondary buttons (3:1) |
| `--color-text` | Text |
| `--color-text-muted` | Secondary text, descriptions, metadata |
| `--color-accent`, `--color-accent-hover`, `--color-on-accent` | The primary action, links, selection; text on the accent |
| `--color-accent-subtle` | Selected rows and items |
| `--color-focus` | The focus ring |
| `--color-success`, `--color-warning`, `--color-danger`, `--color-info` | Status text, icons and edges |
| `--color-…-subtle` | The background of a message of that status |

Rules:

- **Use a colour for its role,** never for its look: no `--color-danger` on a
  button because red looks urgent, unless the action destroys something.
- **The accent is scarce:** the primary action, links, the current item,
  selection and focus. Not headings, not icons for decoration.
- **Colour never carries meaning alone:** a status has a word or an icon, an
  error has a message, a chart has labels (WCAG 1.4.1).
- **Contrast** (WCAG 2.2 AA): text 4.5:1 against its background, large text
  (24 px, or 19 px semibold) and the edges of controls and focus 3:1. Every
  pair of the shipped tokens meets this in both themes; Zana's tests check it.
- **Brand colours** change only the accent tokens (and, for public pages,
  `--font-sans`). Check the new pairs (accent on each background, text on the
  accent) with a contrast checker before committing.
- **A new token** is added to `tokens.css` in both themes, named
  `--{category}-{role}[-{variant}]` (`--color-chart-2`, `--space-16`), before
  it is used twice. Agents propose new colour tokens; a person approves them.

**Other tokens:** `--space-*` (section 7), `--radius-sm|md|lg|full`
(4, 6, 10 px, pill), `--shadow-sm|md|lg` (overlays only), `--duration-fast`
and `--duration` (120 and 200 ms; zero when the visitor prefers reduced
motion), `--control-height` (36 px), `--focus-ring`, `--content-width`,
`--reading-width`, `--sidebar-width`.

**Choosing the theme** (2.43). An application with a dark theme follows the
visitor's system setting by default and lets the visitor choose: a theme
switch with **System, Light and Dark**, in the header of the site and of the
back office (a row of the menu on small screens).

- The choice is kept in the browser (`localStorage`), and System removes it.
  It sets `data-theme` on `<html>`; tokens.css does the rest.
- **No flash of the other theme:** a small script file, `theme.js`, loaded
  in `<head>` before the stylesheets and without `defer`, applies a saved
  choice before the first paint. It is a file, not inline code, so the
  Content-Security-Policy is unchanged.
- The switch is a button that opens a menu of three radio items
  (`role="menuitemradio"`, `aria-checked`), with the keys of a menu
  (section 8); its icon shows the current choice and its name is "Theme".
  It is hidden without JavaScript, where the system setting applies.
- A `<meta name="theme-color">` follows the choice, and other open tabs
  follow it too.

The web skeleton has the switch (`public/assets/theme.js` and
`theme-switch.js`), and `make:crud` writes both files when they are missing.
Reuse them; do not write another.

## 7. Spacing and layout

Spacing is a **4 px grid**: `--space-1` (4) to `--space-12` (48).

| Between | Tokens |
|---|---|
| An icon and its label; a label and its field | `--space-1`, `--space-2` |
| Fields of a form; items of a list; table cell padding | `--space-3`, `--space-4` |
| Groups (fieldsets, cards); the page header and its content | `--space-6`, `--space-8` |
| Sections of a page | `--space-10`, `--space-12` |
| Page padding: desktop / below 40 rem | `--space-6` / `--space-4` |

- **More space between groups than inside them**: that is what shows what
  belongs together.
- **Content width:** applications use up to `--content-width` (72 rem);
  forms and text up to `--reading-width` (42 rem); tables and dashboards may
  use the full width.
- **Alignment:** one left edge per column of content. Labels, fields and
  buttons of a form share it.
- **Cards** are a border (`--color-border`) on `--color-surface-raised` with
  `--radius-lg`, no shadow. **Shadows** are for what floats above the page:
  menus, popovers, dialogs, toasts.
- **Radii:** `--radius-md` for controls, `--radius-lg` for cards and
  dialogs, `--radius-full` for badges and avatars.

## 8. Components

**Before you create a component, look for one** in the application (its
layouts, partials and stylesheets). Reuse it, or extend it with a variant.
A new component must have every state: default, hover, focus-visible,
active, disabled and, where it applies, loading, selected and error.

The standard set, and the rules of each:

- **Button.** Variants: *primary* (filled accent, one per view), *secondary*
  (bordered, the default), *tertiary* (text only, for low-emphasis actions),
  *danger* (only for actions that destroy or cannot be undone). Height
  `--control-height`; label is a verb ("Save changes", "Invite member"), never
  "OK" or "Submit". A loading button keeps its width and shows progress; a
  disabled button says why nearby. Use `<button>` for actions, `<a>` for
  navigation, never the reverse.
- **Link.** Accent colour, underlined in running text. A link that opens a
  new tab says so (an icon with a text alternative).
- **Text field, select, textarea.** Label above (never only a placeholder),
  hint under the label, error under the field (section 9). Width fits the
  expected content (a postcode field is short).
- **Checkbox, radio, switch.** Checkboxes for independent choices, radios for
  one of a few (up to about five; more is a select), a switch only for a
  setting that applies at once. The whole label is clickable.
- **Badge (status).** Short text, `--text-xs`, a border or subtle background
  of the status colour; the word carries the meaning.
- **Card / panel.** A titled group of content (section 7).
- **Tabs.** For views of the same record, not for steps. At most about seven;
  the selected tab is in the URL when it is a page.
- **Menu (dropdown).** Opens on click, not hover; arrow keys move, Escape
  closes and returns focus; destructive items last, separated.
- **Tooltip.** Only for a short name or a shortcut of an icon button; never
  the only place of important information; on focus as well as hover.
- **Alert / banner.** A message about the page or the application, with the
  status colour and a word ("Error:", "Saved"). Inline, not floating.
- **Toast.** A short confirmation of an action done elsewhere on the page,
  5 seconds, `role="status"`, pausable; never for errors that need action.
- **Pagination**, **breadcrumbs**, **empty state** and **skeleton**: sections
  10 and 13.
- **Dialog** and **side panel**: section 12.
- **Icons.** One icon set per application, SVG, a 1.5 to 2 px stroke style,
  sized with the text (1 em to 1.25 em). A decorative icon has
  `aria-hidden="true"`; an icon-only button has a text name.

### Decoration

Every visual element carries meaning: a state, a group, an action or the
brand. Effects added only to look designed make an interface generic and
interchangeable, so they are not used:

| Do not use | Use instead |
|---|---|
| An accent stripe along one edge of a card, tile, alert, step or table row (a one-sided border wider than 1 px, or an inset shadow that draws one) | A full 1 px border; for a state, a badge (section 8) or a subtle background tint of the status colour |
| Glows, blurred colour blobs or decorative gradients behind sections | A flat surface token. Brand artwork and photographs may have their own colours |
| Gradient text (`background-clip: text`) | Text in a text token; emphasis from size and weight |
| A small uppercase label ("eyebrow") above every heading | A label only when it adds information the heading does not have: a category, a type, a date, a status |
| An icon on every card, each in a tinted square or circle | An icon where it helps people scan or recognise; the icon alone, in the text or accent colour |
| Emoji as icons | The application's icon set |

A quote's rule (`blockquote`) and strokes that draw a glyph, such as a check
mark or an arrow, are not stripes. Distinctiveness comes from the brand (its
logo, its colours, its photography and its words), not from effects. The
application's style tests should fail on the patterns a stylesheet can show:
a one-sided border wider than 1 px, an inset shadow with an offset, gradient
text, and gradients outside brand artwork.

## 9. Forms and validation

- **One column**, labels above fields, in the order the user thinks. Group
  related fields in a `fieldset` with a `legend`.
- **Mark the optional fields** ("(optional)") rather than the required ones,
  and ask only for what is needed.
- **Use the right input:** `type="email"`, `tel`, `url`, `number` only for
  quantities, `date` for dates; `autocomplete` values (`name`, `email`,
  `new-password`, `one-time-code`…); `inputmode` for codes.
- **The server decides.** Zana validates on the server and answers a
  validation error with **422** and the page again, with what the user
  entered kept (never a redirect, so a corrected form is not taken for a
  repeat). Browser checks only help, and never hide a server error.
- **Errors in words,** under the field: what is wrong and how to fix it ("Enter
  a date after the start date"), the field marked `aria-invalid="true"` and
  linked with `aria-describedby`. With more than one error, a summary at the
  top lists them, each a link to its field, and receives focus.
- **Buttons at the end**, left-aligned with the fields: the primary first,
  then "Cancel" as a secondary or a link. The button stays where it is while
  the form is sent, and is disabled until the answer, so it is not sent twice
  (with an idempotency key where a repeat would cost money: see the
  [Idempotency guide](../guides/idempotency.md)).
- **Destructive actions** are not in the same form as "Save"; they confirm
  (section 12).
- **Long forms** are split into sections on one page, or steps with a
  progress indicator ("Step 2 of 4") and a way back without losing data.
- **Security:** every form that changes data has CSRF protection; public
  forms follow the `AGENTS.md` rules on rate limits, spam rules and bot
  checks.

## 10. Tables, filters and records

**Lists of records** (customers, invoices, deployments):

- **A table** when records are compared by several fields; a list of cards
  only when each record is mostly an image or text.
- **Columns:** the record's name first, as the link to it; at most about seven
  by default, the rest on the detail page or in a column chooser. Text
  left-aligned; numbers, amounts and durations right-aligned with tabular
  figures, the unit or currency stated; dates in one format, with the full
  date and time in a `title` or on the detail page.
- **Rows** are compact (`--space-3` vertical padding, `--text-sm`), with a
  border between rows, a hover background, and the selected row in
  `--color-accent-subtle`. Header cells use `<th scope="col">`.
- **Row actions** go in the last column: one visible action and a "More" menu.
  They are buttons reachable with the keyboard, never shown only on hover.
- **Bulk actions:** a checkbox column, and a bar above the table with the count
  ("3 selected") and the actions, when the application needs them.
- **Sorting:** a sortable header is a button; the sorted column has
  `aria-sort`. Sort and filters go through `orderByAllowed()` and
  `whereLike()` on the server.
- **Filters** above the table: a search field, then filters as buttons that
  open a menu, the active ones shown as removable chips, and "Clear filters".
  The search, filters, sort and page are **in the URL**, so a view can be
  shared, bookmarked and reached with the back button.
- **Pagination** at the bottom: "1–25 of 312", previous and next, page size
  25 by default (50 and 100 offered). Very large or live lists use "Load more"
  or cursor pages.
- **Wide tables** scroll horizontally inside their frame, never the page.
  Below 40 rem, a table of more than four columns becomes a stacked list
  (name, then two or three key fields).
- **States:** skeleton rows while loading; an empty state that tells first use
  ("No invoices yet" and the action to create one) from no results ("No
  invoices match these filters" and "Clear filters") (section 13).
- **Export** (CSV) is an action of the page header, of what the filters show.

**Record details:** a page header with the name, its status badge and its
actions; the key fields in a definition list (`dl`) or a two-column grid of
label and value; related records in tabs or sections, each a compact table;
the history (who changed what, when, from mj-zana/audit) at the end.
Identifiers and keys in `--font-mono`, with a copy button.

**Settings:** a page per group (General, Members, Billing, API keys). Each
section has a title and a one-line description, then its controls, and is
saved on its own with a clear confirmation. Secrets are shown once, then
masked, with copy and regenerate. A **danger zone** comes last, bordered in
`--color-danger`: deleting or transferring requires typing the name of what
is deleted.

**Technical resources** (environments, deployments, jobs, webhooks): each
item shows its state as a badge with a word (Ready, Building, Failed), when
it last changed, and who or what changed it; the detail page shows its logs.
**Logs** are monospaced, one event per line, with the time (and its time
zone), a level badge, and the message; they can be filtered by level and
searched, a live view can be paused, and a line can be copied with its
correlation id.

## 11. Dashboards and charts

- **Start from the questions** the dashboard answers ("Are sales up this
  month?"). Each card answers one; nothing is shown because it is available.
- **KPI cards** at the top, at most four to six: a label, the value, the
  change against the previous period in words and sign ("+12% vs last
  month"), and the period. A change is green or red only when up is good or
  bad without doubt, and the sign and words still say it.
- **One time range** for the page, at the top right, in the URL.
- **Chart types:** a line for a value over time; bars for comparing
  categories (starting at zero); a stacked bar for parts of a whole; a table
  when exact values matter. No pie with more than three parts, no 3D, no
  dual axes.
- **Labels:** a title that says what is measured, axis units, direct labels
  rather than a distant legend where possible, readable at `--text-xs`.
- **Colour:** series colours are tokens (`--color-chart-1` … added to
  `tokens.css` when the first chart needs them, checked at 3:1 against the
  background); the accent for the main series, neutrals for comparison.
  Never colour alone: labels or patterns tell series apart.
- **Accessible data:** each chart has a text summary ("Sales rose 12% in
  November") and its data as a table or a download.
- **States per card:** a skeleton while loading, "No data for this period"
  when empty, and an error with a retry, without breaking the other cards.

## 12. Dialogs and contextual actions

- **Actions live where their object is:** on the row, in the record's
  header, in a selection bar. A page-wide action goes in the page header.
- **A modal dialog** only for a short, focused task (rename, a confirmation,
  three or four fields) that must be finished or cancelled before going on.
  Use `<dialog>` opened with `showModal()`: a title that names it
  (`aria-labelledby`), focus moved into it and kept there, Escape and a Cancel
  button that close it, focus returned to the control that opened it. Below
  40 rem it takes the full screen.
- **A side panel** (drawer) to view or edit a record without leaving a list;
  the same focus rules; its URL changes when it shows a record.
- **Confirming:** an action that destroys data or cannot be undone asks first,
  names the object and the consequence ("Delete invoice 2041? Its payments are
  kept. This cannot be undone."), and its button repeats the verb ("Delete
  invoice") in the danger variant, with Cancel focused first. High-impact
  deletions (a project, an account) require typing the name.
- **Prefer undo to confirm** for reversible actions (archive, move): do it,
  then offer "Undo" in a toast.
- **Without JavaScript** a confirmation is a page with the question and a
  form, as the back office of `make:crud` does; dialogs enhance it.
- **Never** a dialog on page load, a dialog over a dialog, or an action only
  reachable by right-click or hover.

## 13. Loading, empty, success and error states

Every view designs each of these. In words the user understands, never a
stack trace, an exception name or "Oops".

| State | What to show |
|---|---|
| **Loading** | The page's layout at once; skeletons (grey blocks of the content's shape) where data comes, after 300 ms, so fast answers do not flicker. A spinner only inside the button that started the action. Never a blank page. |
| **Empty, first use** | What will be here, why it is useful, and the primary action to create the first one ("No customers yet. Add your first customer."). |
| **Empty, no results** | That nothing matches, the filters or search in use, and "Clear filters". |
| **Success** | After a form: back on the page, a message `role="status"` ("Invoice sent to Acme") or a toast. Never a page that only says "Success". |
| **Error, of the user's input** | 422, the form again with its values, errors per field (section 9). |
| **Error, of the system** | What failed, whether anything was saved, what to do (retry, come back later), and the request's correlation id for support. The rest of the page keeps working. |
| **Not allowed (403)** | That the user cannot see this, and whom to ask; never a hint of what the page holds. |
| **Not found (404)** | That the page does not exist or was removed, with a way back (search, the list it belonged to). |
| **Offline or partial** | What is out of date and since when; actions that cannot run now are disabled with the reason. |

Messages: short sentences, the outcome first ("Payment failed: the card was
declined. Try another card."), no blame, no exclamation marks, translated with
the rest of the interface.

## 14. Responsive design

- **Mobile first:** styles for the small screen, then `min-width` media
  queries at the standard breakpoints: **40 rem** (640 px), **64 rem**
  (1024 px) and **80 rem** (1280 px). (Custom properties cannot be used in
  media queries; use these values.)
- **From 320 px wide,** nothing is cut off and the page does not scroll
  sideways (WCAG 1.4.10), except a wide table inside its frame.
- **Every function on every size.** Small screens rearrange, they do not
  remove: the sidebar becomes a menu, tables become stacked lists, dialogs
  take the full screen, toolbars wrap or move into a "More" menu.
- **Touch targets** at least 24 × 24 px with space around them (WCAG 2.5.8),
  and 44 × 44 px for primary controls on touch screens.
- **Text zoom:** the layout holds at 200 % zoom and with larger text spacing;
  sizes are in `rem`, never fixed heights on text containers.
- **Images** have `width` and `height` (no layout shift), responsive sources
  (`srcset`, see the [Media guide](../guides/media.md)), and `loading="lazy"`
  below the first screen.
- **Check** at 320, 768 and 1280 px or wider, in portrait and landscape.

## 15. Accessibility

**WCAG 2.2 level AA is required.** The rules most often broken, all required:

- **Semantics first:** `button`, `a`, `label`, `table`, `nav`, `main`,
  headings in order; ARIA only when no HTML element fits, and then complete
  (role, name, state).
- **Every control has a name:** a visible label, or `aria-label` for an icon
  button. Placeholders are never labels.
- **Keyboard:** every action works with Tab, Shift+Tab, Enter, Space, the
  arrows where expected and Escape; the order follows the page; nothing
  traps focus except an open dialog.
- **Visible focus:** `:focus-visible` with `--focus-ring` and an offset. Never
  remove an outline without this replacement.
- **Contrast:** section 6. Do not put text over images without a solid
  backing.
- **Changes are announced:** messages that appear after an action use
  `role="status"` (or `role="alert"` for errors that need action); content
  that loads moves focus only when the user asked for it.
- **Images:** `alt` text that says what the image means; `alt=""` for
  decorative ones.
- **Language:** `<html lang>`, and `lang` on passages in another language.
- **Motion:** nothing flashes; animations last at most `--duration` and stop
  when the visitor prefers reduced motion (the tokens do this).
- **Time limits:** warn before a session expires and offer to extend it.
- **Authentication:** do not block pasting into password or code fields;
  passkeys and password managers must work (`autocomplete`).

**Test** each new screen with the keyboard alone, at 200 % zoom, and with an
automated checker (axe or Lighthouse) when one is available; for important
flows, once with a screen reader (NVDA, VoiceOver).

## 16. Implementation rules

**For every technology:**

- **`tokens.css` is the only source of design values.** Load it first, then
  the application's styles. A component library or a CSS framework, if a
  project uses one, is themed from these tokens; there is never a second set
  of colours, sizes or spacing.
- **No new design dependency without a recorded decision:** a CSS framework,
  a component library, an icon set or a web font is chosen by a person and
  written down (the application's `README.md` or an ADR). An agent proposes,
  it does not add.
- **The Content-Security-Policy holds** (Zana's `SecurityHeadersMiddleware`
  allows only the application's own files by default): styles and scripts in
  files the application serves, or a `<script>` with the page's nonce; no
  `style="…"` attributes and no inline event handlers (`onclick`); no
  fonts, stylesheets or scripts from another site. A font is self-hosted
  under `public/` with its licence.
- **Progressive enhancement:** server-rendered pages work without
  JavaScript for their core tasks (reading, forms, confirming); scripts add
  dialogs, live updates and shortcuts.
- **CSS conventions:** one stylesheet per concern (`tokens.css`, `site.css`,
  `admin.css`, …); class names for components and their variants
  (`.button.secondary`, `.table-frame`, `.empty`); no `!important`, no IDs
  for styling, no fixed pixel sizes for text; `rem` for sizes, logical
  properties where direction matters.
- **All text is translatable** where the application has more than one
  locale: no user-facing string hard-coded in a template.

**Zana templates (mj-zana/view, PHP):**

- Layouts in `templates/layouts/` (the website) or a module's
  `Resources/views/` (`make:crud`'s back office has `admin/layout.php`).
  Pages call `$this->layout(...)`; content goes in sections.
- **Components are partials:** `templates/components/<name>.php` or a
  module's `Resources/views/components/`, included with
  `<?= $this->insert('components/badge', ['status' => $status]) ?>`. Look
  there before writing markup a second time.
- Stylesheets with `<?= $this->asset('assets/tokens.css') ?>` (a versioned
  URL); scripts with `nonce="<?= $csp_nonce ?>"` or as files.
- Text through `<?= $this->t('key') ?>`; values escaped (the `AGENTS.md`
  "Web" rules: `$this->e()` for objects, `safe_url()` for URLs).
- With the `manifest` asset strategy (a bundler such as Vite), add
  `tokens.css`, `admin.css`, `theme.js` and `theme-switch.js` to the
  build's entries.

**Twig (mj-zana/view-twig):** the same structure, with `{% extends %}`,
`{% include 'components/badge.twig' %}` or macros for components, and the
same stylesheets.

**A separate frontend** (React, Vue, Svelte, a mobile application) that uses a
Zana API:

- Copy or import `tokens.css`, or map the same names and values into the
  framework's theme (for Tailwind, a theme that reads the CSS variables).
  The token names stay the same.
- A component library may be used if every visual value comes from the
  tokens and the decision is recorded; its defaults never become the design.
- The API's errors (problem JSON, 422 with field errors) are shown as
  section 9 and 13 say.

## 17. Workflow and checklist for agents

**Before writing a user interface:**

1. Read this standard (the version `AGENTS.md` links).
2. Look at what the application has: its layouts, partials, stylesheets and
   `tokens.css` (`templates/`, `modules/*/Resources/views/`, `public/assets/`).
   Note the components that already exist.
3. Choose the pattern from this page: the shell (4), a list (10), a form (9),
   a dashboard (11), a dialog or a page (12).
4. Build it from the existing components and tokens. Create a component only
   when none fits, with all its states.
5. Write every state of the view (13).
6. Check it with the list below, then report.

**Ask a person before:** introducing a colour palette, a font, a component
library, a CSS framework or an icon set; changing the application shell or the
navigation structure; changing a token's value.

**Checklist** (report each item in the summary of the change):

- [ ] Uses the application's tokens; no raw colour, size or spacing in a
      component.
- [ ] Reuses existing layouts and components; any new component has all its
      states.
- [ ] No decoration without meaning: no accent stripes, glows, gradient text,
      decorative eyebrows or icon tiles (section 8, Decoration).
- [ ] One primary action per view; destructive actions confirm or can be
      undone.
- [ ] Loading, empty, error and success states exist and read well.
- [ ] Forms: labels, hints, errors in words tied to their fields, values kept
      on 422, no double submission.
- [ ] Works at 320 px and on a desktop, without sideways scrolling of the
      page.
- [ ] Works with the keyboard alone, with a visible focus, in a logical
      order.
- [ ] Text contrast at least 4.5:1, controls and focus 3:1, in light and dark.
- [ ] A dark theme comes with the theme switch (System, Light, Dark), and the
      page never flashes the other theme (section 6).
- [ ] Headings in order, landmarks present, every control named.
- [ ] No inline styles or handlers, nothing loaded from another site; the
      Content-Security-Policy is unchanged.
- [ ] Text translatable; dates, numbers and amounts formatted for the locale.
