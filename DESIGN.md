# Design Arena ("Intelligence") Design System

Source: `https://www.designarena.ai/leaderboard`, extracted 2026-11-28 from the live stylesheets and computed styles at a 1260×890 viewport, light theme.

Stack signals: Tailwind CSS v4 (`@theme` layer), shadcn/ui token names, Sonner toasts, Next.js font variables.

---

## 1. Design language in one paragraph

Warm, paper-like neutrals with a single muted green accent. A serif display face (`concrette`) carries headings and model names, and Inter carries everything else. Surfaces are flat: white cards on an off-white page, separated by 1px warm-grey borders, with almost no drop shadows. Corners are small (8px). Data visuals use a desaturated teal / sage / olive / tan / gold palette, with grey for everything outside the top ranks.

---

## 2. Token architecture

Three layers, each mapped onto the next:

| Layer             | Prefix                                       | Role                                                      |
| ----------------- | -------------------------------------------- | --------------------------------------------------------- |
| Brand primitives  | `--da-*`                                     | Site-specific colours and layout values. Source of truth. |
| Semantic (shadcn) | `--background`, `--primary`, `--border`, ... | Remapped to `--da-*` inside the `.da-theme` scope.        |
| Tailwind theme    | `--color-*`, `--text-*`, `--spacing`, ...    | Utility scale. Used directly in the leaderboard table.    |

Theme scopes:

- `:root`: light defaults.
- `.da-theme`: points shadcn tokens at the `--da-*` set. The page runs inside this scope.
- `.theme-warm`: a slightly greyer variant of the neutrals.
- `.dark`: dark overrides for neutrals only. Brand colours stay the same.

---

## 3. Colour

### 3.1 Neutrals (light)

| Token                          | Value     | Use                                  |
| ------------------------------ | --------- | ------------------------------------ |
| `--da-page-bg`                 | `#f7f6f5` | Page, sidebar and top-nav background |
| `--da-surface`                 | `#ffffff` | Cards, inputs, active tab            |
| `--da-surface-secondary`       | `#f7f6f5` | Secondary panels                     |
| `--da-surface-elevated`        | `#ffffff` | Popovers, menus                      |
| `--da-surface-muted`           | `#f0eeec` | Inactive tab, muted fills            |
| `--da-soft-bg`                 | `#fafaf8` | Soft backgrounds                     |
| `--da-hover-bg`                | `#f7f6f5` | Row / item hover                     |
| `--da-warm-hover`              | `#e8e5e2` | Hover on warm surfaces               |
| `--da-warm-active`             | `#ddd9d5` | Pressed                              |
| `--da-input-bg`                | `#f7f6f5` | Filled inputs                        |
| `--da-skeleton-bg`             | `#edeae8` | Skeleton base                        |
| `--da-skeleton-shimmer`        | `#e8e5e2` | Skeleton highlight                   |
| `--background` (root fallback) | `#f3f1ef` | Outside `.da-theme`                  |

### 3.2 Borders

| Token                    | Value     | Use                                                                                |
| ------------------------ | --------- | ---------------------------------------------------------------------------------- |
| `--da-border`            | `#e4e0dd` | Default 1px border: cards, nav, tabs, inputs. Also the selected sidebar item fill. |
| `--da-border-light`      | `#e5e2df` | Light dividers. Also the selected sub-tab pill fill.                               |
| `--da-input-border`      | `#d9d9d9` | Form inputs                                                                        |
| `--da-warm-border`       | `#c7c0ba` | Strong border and focus ring (`--ring`)                                            |
| `--da-warm-border-hover` | `#b8b0aa` | Strong border hover                                                                |

### 3.3 Text

| Token                 | Value     | Use                      |
| --------------------- | --------- | ------------------------ |
| `--da-text-primary`   | `#292c33` | Body, headings           |
| `--da-text-secondary` | `#7e7872` | Inactive tabs, captions  |
| `--da-text-tertiary`  | `#928c86` | Placeholder, hints       |
| `--da-ink`            | `#3a3f4b` | Dark ink accents         |
| (untokenised)         | `#222222` | Top-nav labels           |
| (untokenised)         | `#6b7280` | Page subtitle            |
| (untokenised)         | `#eeedea` | Text on the green banner |

### 3.4 Brand and accent

| Token              | Value     | Use                                                           |
| ------------------ | --------- | ------------------------------------------------------------- |
| `--da-sage`        | `#487265` | **Primary.** Buttons, banner, links, rank chip, focus outline |
| `--da-brand`       | `#8e9c77` | Progress-bar fill, soft brand accents                         |
| `--da-brand-hover` | `#7a8a66` | Hover for brand                                               |
| `--da-olive`       | `#677541` | Deep accent                                                   |
| `--da-lime-accent` | `#deecc7` | Pale highlight                                                |
| `--da-chart-sage`  | `#95ae8d` | Chart accent                                                  |
| `--da-winner`      | `#5e9281` | Winner state                                                  |
| `--da-code-bg`     | `#0d1117` | Code blocks (always dark)                                     |

### 3.5 Voting states

| State            | Foreground                  | Background                     |
| ---------------- | --------------------------- | ------------------------------ |
| Option A (teal)  | `--da-vote-teal` `#89b3b4`  | `--da-vote-teal-bg` `#e8f4f4`  |
| Option B (green) | `--da-vote-green` `#aab788` | `--da-vote-green-bg` `#f4f7ef` |
| Tie              | `--da-vote-tie` `#e6b800`   | `--da-vote-tie-bg` `#fdf8e8`   |

### 3.6 Data visualisation

Bar chart: the top five bars each get a colour and a matching 3px inset ring on the avatar. All other bars are grey.

| Rank | Bar                         | Avatar ring |
| ---- | --------------------------- | ----------- |
| 1    | `#a0c3c4` teal              | `#c2d5d7`   |
| 2    | `#93b5a7` sage              | `#bccec9`   |
| 3    | `#aab788` olive             | `#c8cfba`   |
| 4    | `#bc976a` tan               | `#d0bfaa`   |
| 5    | gold (bar hex not captured) | `#dcd6bb`   |
| 6+   | `#d0d6d6` grey              | none        |

Scatter plots use the same family for dots, with a sage-tinted quadrant highlight and dashed grey guides.

shadcn `--chart-1..5` are defined (`oklch(64.6% .222 41.116)`, `oklch(60% .118 184.704)`, `oklch(39.8% .07 227.392)`, `oklch(82.8% .189 84.429)`, `oklch(76.9% .188 70.08)`) but the page does not use them.

### 3.7 Semantic map (inside `.da-theme`)

| shadcn token                                                | Maps to                                       |
| ----------------------------------------------------------- | --------------------------------------------- |
| `--background`                                              | `--da-page-bg`                                |
| `--foreground`, `--card-foreground`, `--popover-foreground` | `--da-text-primary`                           |
| `--card`                                                    | `--da-surface`                                |
| `--popover`                                                 | `--da-surface-elevated`                       |
| `--primary` / `--primary-foreground`                        | `--da-sage` / `#fff`                          |
| `--secondary`, `--muted`, `--accent`                        | `--da-surface-muted`                          |
| `--muted-foreground`                                        | `--da-text-secondary`                         |
| `--border`, `--input`                                       | `--da-border`                                 |
| `--ring`                                                    | `--da-warm-border`                            |
| `--destructive`                                             | `oklch(57.7% .245 27.325)` (Tailwind red-600) |

### 3.8 Dark theme (`.dark`)

| Token                                                  | Value                 |
| ------------------------------------------------------ | --------------------- |
| `--da-page-bg`                                         | `#0a0a0a`             |
| `--da-surface`                                         | `#141414`             |
| `--da-surface-secondary`                               | `#1a1a1a`             |
| `--da-surface-elevated`                                | `#1e1e1e`             |
| `--da-surface-muted`, `--da-hover-bg`, `--da-input-bg` | `#252525`             |
| `--da-border`                                          | `#2a2a2a`             |
| `--da-border-light`                                    | `#333333`             |
| `--da-text-primary`                                    | `#e5e5e5`             |
| `--da-text-secondary`                                  | `#a3a3a3`             |
| `--da-text-tertiary`                                   | `#737373`             |
| `--da-skeleton-bg` / `--da-skeleton-shimmer`           | `#1e1e1e` / `#2a2a2a` |

Dark mode drops the warm tint and uses pure neutral greys. Sage, brand and vote colours carry over unchanged.

### 3.9 Tailwind greys in the table

The leaderboard table skips `--da-*` and uses the cool Tailwind `gray` scale, which is why its text looks slightly bluer than the rest of the page.

| Use                               | Token             | Value                            |
| --------------------------------- | ----------------- | -------------------------------- |
| Cell text, rank, model name       | `gray-900`        | `oklch(21% .034 264.665)`        |
| Header label, organisation        | `gray-600`        | `oklch(44.6% .03 256.802)`       |
| Sub-values (W/L, margin of error) | `gray-500`        | `oklch(55.1% .027 264.364)`      |
| Row divider, progress track       | `gray-200`        | `oklch(92.8% .006 264.531)`      |
| Zebra row                         | `gray-100` at 70% | `oklch(96.7% .003 264.542 / .7)` |

---

## 4. Typography

### 4.1 Families

| Variable           | Stack                                                                | Role                                           |
| ------------------ | -------------------------------------------------------------------- | ---------------------------------------------- |
| `--font-concrette` | `"concrette", system-ui, -apple-system, Segoe UI, Arial, sans-serif` | Display serif: headings, wordmark, model names |
| `--font-inter`     | `"Inter", system-ui, -apple-system, Segoe UI, Arial, sans-serif`     | Body and UI                                    |
| `--font-dm-sans`   | `"DM Sans"`                                                          | Loaded, not used on this page                  |
| `--font-tinos`     | `"Tinos"`                                                            | Loaded, not used on this page                  |
| `--font-mono`      | `ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace`   | Code                                           |

Body: Inter 16px / 400 / line-height 1.6, `-webkit-font-smoothing: antialiased`.

### 4.2 Type styles in use

| Style                 | Family    | Size    | Weight    | Line height | Tracking        |
| --------------------- | --------- | ------- | --------- | ----------- | --------------- |
| Page title (h1)       | concrette | 35px    | 500       | 42px        | -1.04px         |
| Section title (h2)    | concrette | 26px    | 500       | 36px        | -0.22px         |
| Card title (h3)       | concrette | 22px    | 500       | 26.4px      | -0.22px         |
| Model name            | concrette | 14px    | 400       | 20px        | 0               |
| Page subtitle         | Inter     | 15px    | 400       | 20.25px     | 0               |
| Body                  | Inter     | 16px    | 400       | 25.6px      | 0               |
| Table cell / header   | Inter     | 14px    | 400 / 500 | 20px        | 0               |
| Nav and tab label     | Inter     | 13.5px  | 500       | 1           | -0.14px         |
| Button, input, banner | Inter     | 13px    | 500 / 400 | 20.8px      | -0.1px (button) |
| Small label           | Inter     | 12px    | 400 / 500 | n/a         | 0               |
| Chip                  | Inter     | 11px    | 600       | 17.6px      | 0               |
| Badge ("NEW")         | Inter     | 11.05px | 600       | 1           | 0.442px         |
| Bar value             | Inter     | 10px    | 600       | 20px        | 0.48px          |

Rule of thumb: serif for anything that names a thing, sans for anything you read or click. Headings use negative tracking; tiny bold labels use positive tracking.

### 4.3 Tailwind type scale

`xs` 12 / `sm` 14 / `base` 16 / `lg` 18 / `xl` 20 / `2xl` 24 / `3xl` 30 / `4xl` 36 / `5xl` 48 (px).
Weights: 400, 500, 600, 700. Tracking: tight -0.025em, wide 0.025em, wider 0.05em, widest 0.1em. Leading: tight 1.25, snug 1.375, relaxed 1.625.

---

## 5. Spacing and layout

- Base unit: `--spacing: 0.25rem` (4px).
- Common gaps: 2px (sidebar items), 6px (icon + label), 8px (controls), 12px (row content), 16px (card sections).
- Card padding: 24px (chart cards), 18px 28px 16px (chart header).
- Table cell padding: 16px 20px. Header row 53px, body row 72px.
- Page gutter: 64px each side at desktop.

| Token                | Value     | Notes                                                                                         |
| -------------------- | --------- | --------------------------------------------------------------------------------------------- |
| `--sidebar-width`    | `220px`   | Expanded. `60px` at 700-899px, `0px` at ≤699px. The icon rail on this page renders 60px wide. |
| `--da-topnav-offset` | `93px`    | Banner (36px) + nav bar (56px) + 1px border                                                   |
| Top-nav bar          | 56px tall | Padding `0 32px 0 16px`, bottom border `--da-border`                                          |

Containers: `xs` 20rem, `sm` 24rem, `md` 28rem, `lg` 32rem, `xl` 36rem, `2xl` 42rem, `3xl` 48rem, `4xl` 56rem, `5xl` 64rem, `7xl` 80rem.

Breakpoints: Tailwind defaults (640, 768, 1024, 1280, 1536px) plus custom ones at 600, 700, 900, 1100 and 1200px.

---

## 6. Shape, elevation, motion

### Radius

| Value   | Use                                                         |
| ------- | ----------------------------------------------------------- |
| 2px     | Small marks                                                 |
| 4px     | Badges, chart bars                                          |
| 6px     | Top-nav items                                               |
| **8px** | Default: buttons, inputs, cards, tabs, sidebar items, pills |
| 10px    | Rank chip. Also the shadcn base `--radius: 0.625rem`        |
| 16px    | `--radius-2xl`, large surfaces                              |
| Full    | Progress bars                                               |
| 50%     | Avatars                                                     |

### Elevation

The system is border-first. Shadows are rare:

- Popover / menu: `0 8px 24px rgba(0,0,0,0.12)`
- Focus or selected outline: `inset 0 0 0 2px #487265`
- Avatar ring: `inset 0 0 0 3px <rank colour>`
- Active tab seam cover: `0 2px 0 -1px #fff`
- Overlay scrim: `rgba(0,0,0,0.3)`

### Motion

- Default: `0.15s cubic-bezier(.4, 0, .2, 1)` on colour and background.
- Layout shifts (sidebar, nav): 0.2s to 0.25s.
- Chart bars: `transition: 0.2s`.
- Easing tokens: `ease-in (.4,0,1,1)`, `ease-out (0,0,.2,1)`, `ease-in-out (.4,0,.2,1)`.
- Keyframes: `fadeIn`, `shimmer`, `skeletonPulse`, `skeletonShimmer`, `spin`, `pulse`, `progress`, `da-models-ticker-scroll`, `da-compare-sheet-in`.
- Blur: `sm` 8px, `md` 12px.

---

## 7. Components

### Announcement banner

Full-width strip, 36px, sage `#487265`. Text Inter 13px `#eeedea`, underlined link, close icon on the right. Leading badge: white fill, sage text, 11px / 600 uppercase, radius 4px, padding 3px 6px.

### Sidebar (icon rail)

60px wide, page background. Items 35×36px, radius 8px, padding 4px, 19px outline icons, 2px gap. Selected: fill `#e4e0dd`. Hover: background transition 0.15s.

### Top navigation

56px bar on page background, 1px bottom border. Serif wordmark on the left. Items: icon + label + chevron, Inter 13.5px / 500 `#222`, padding 8px 12px, radius 6px, gap 6px. The current item gets a warm-grey fill.

### Buttons

| Variant        | Spec                                                                                               |
| -------------- | -------------------------------------------------------------------------------------------------- |
| Primary        | Fill `#487265`, text `#fff`, Inter 13px / 500, padding 6px 14px, radius 8px, ~33px tall, no border |
| Icon (outline) | 36×36px, white fill, 1px `#e4e0dd`, radius 8px, 16px icon                                          |
| Ghost          | Transparent, text primary, 8px radius, warm hover fill                                             |

### Tabs (folder style)

Tablist joined to the card below it. Each tab 44px tall, padding 0 20px, Inter 13.5px / 500, icon + label with 6px gap, 1px `#e4e0dd` border, 8px radius on the outer top corners only.

- Active: white fill, primary text, bottom border white so it merges with the card.
- Inactive: `#f0eeec` fill, secondary text `#7e7872`.

### Sub-tab pills

36px tall, padding 0 10px, radius 8px, gap 6px, thumbnail + label, 1px transparent border.

- Selected: fill `#e5e2df`.
- Unselected: transparent.

### Search input

36px tall, white fill, 1px `#e4e0dd`, radius 8px, padding 0 10px, leading search icon with 8px gap. Text Inter 13px, placeholder in tertiary grey.

### Card

White, 1px `#e4e0dd`, radius 8px, no shadow. Header holds a serif title on the left and an action or watermark on the right. Padding 24px.

### Rank chip

Text `#487265` on `rgba(72,114,101,0.1)`, Inter 11px / 600, padding 3px 8px, radius 10px.

### Bar chart

Bars 36px wide, radius 4px. Value label inside the top of the bar (10px / 600, tracking 0.48px). A 36px circular avatar sits above each bar: white fill, 7px padding, 22px logo. Faint horizontal gridlines, no axes. Colour rules in section 3.6.

### Leaderboard table

Built from divs with a bordered wrapper. Header row 53px, Inter 14px / 500 in `gray-600`, with sort icons. Body rows 72px, zebra striped with `gray-100` at 70%, dividers in `gray-200`. Model names in serif. Two-line cells put the value in `gray-900` over a `gray-500` sub-value.

### Progress bar (win rate)

6px tall, full radius. Track `gray-200`, fill `--da-brand` `#8e9c77`. Percentage label above.

### Skeleton

Base `#edeae8`, shimmer `#e8e5e2`, animated with `skeletonShimmer` / `skeletonPulse`.

### Toasts

Sonner with its default light theme tokens.

---

## 8. Starter CSS

```css
:root {
    /* surfaces */
    --da-page-bg: #f7f6f5;
    --da-surface: #fff;
    --da-surface-muted: #f0eeec;
    --da-soft-bg: #fafaf8;
    --da-warm-hover: #e8e5e2;
    --da-warm-active: #ddd9d5;

    /* borders */
    --da-border: #e4e0dd;
    --da-border-light: #e5e2df;
    --da-input-border: #d9d9d9;
    --da-warm-border: #c7c0ba;

    /* text */
    --da-text-primary: #292c33;
    --da-text-secondary: #7e7872;
    --da-text-tertiary: #928c86;
    --da-ink: #3a3f4b;

    /* brand */
    --da-sage: #487265;
    --da-brand: #8e9c77;
    --da-brand-hover: #7a8a66;
    --da-olive: #677541;
    --da-lime-accent: #deecc7;
    --da-winner: #5e9281;

    /* voting */
    --da-vote-teal: #89b3b4;
    --da-vote-teal-bg: #e8f4f4;
    --da-vote-green: #aab788;
    --da-vote-green-bg: #f4f7ef;
    --da-vote-tie: #e6b800;
    --da-vote-tie-bg: #fdf8e8;

    /* shape, layout, motion */
    --radius: 0.625rem;
    --radius-control: 8px;
    --spacing: 0.25rem;
    --sidebar-width: 220px;
    --da-topnav-offset: 93px;
    --ease: cubic-bezier(0.4, 0, 0.2, 1);
    --duration: 0.15s;

    /* type */
    --font-display: "concrette", system-ui, -apple-system, "Segoe UI", Arial, sans-serif;
    --font-body: "Inter", system-ui, -apple-system, "Segoe UI", Arial, sans-serif;
}

.dark {
    --da-page-bg: #0a0a0a;
    --da-surface: #141414;
    --da-surface-muted: #252525;
    --da-border: #2a2a2a;
    --da-border-light: #333;
    --da-text-primary: #e5e5e5;
    --da-text-secondary: #a3a3a3;
    --da-text-tertiary: #737373;
}
```

---

## 9. Gaps and caveats

- Only the `/leaderboard` page was inspected, in light mode at one desktop width. Arena, voting and auth screens may use tokens not listed here.
- Hover, focus and disabled states were read from tokens, not triggered and measured.
- `concrette` is a custom font served by the site. Substitute a similar transitional serif if you do not have a licence.
- `--radius-sm/md/lg/xl` did not resolve at `:root`. The radius scale above comes from measured elements.
- The table's cool greys and the nav's `#222` are inconsistencies in the live site. If you rebuild, map them to `--da-text-*` and `--da-border`.

---

## 10. WeIntegral adaptation

How this reference is applied to the WeIntegral site. The Eterna/Bootstrap template was removed in the November 2026 redesign; the site is now Laravel Blade + Tailwind CSS v4, with React + shadcn/ui islands for interactive parts.

### Where things live

| Concern                                                                                        | File                           |
| ---------------------------------------------------------------------------------------------- | ------------------------------ |
| Tokens (`--da-*`), shadcn semantic map, Tailwind `@theme`, base styles, type utilities         | `resources/css/app.css`        |
| shadcn primitives (Button, Input, Textarea, Label, Badge, Accordion, Sheet, Table)             | `resources/js/components/ui/`  |
| React islands, mounted by `resources/js/app.tsx` on `[data-island]`                            | `resources/js/islands/`        |
| Blade components (header, footer, page header, buttons, icons, section blocks)                 | `resources/views/components/`  |
| Icons: Lucide SVG bodies, rendered by `<x-icon name="…"/>` in Blade, `lucide-react` in islands | `resources/icons/`             |
| Copy shared across pages                                                                       | `app/Services/SiteContent.php` |

### Mapping

| Reference                                       | WeIntegral                                                                                                                                              |
| ----------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `concrette` display serif                       | **Newsreader** (Google Fonts, optical sizes), weight 500, negative tracking. Utilities: `text-display`, `text-title`, `text-section`, `text-card-title` |
| Inter body                                      | Inter 400/500/600/700, 16px / 1.6. `text-lede` for intro paragraphs                                                                                     |
| Announcement banner (sage, 36px)                | Site-wide "New: AI agents" strip above the header                                                                                                       |
| Top nav (56px, border, warm-grey active pill)   | 64px sticky header on frosted page-bg; active link uses `bg-border` pill                                                                                |
| Card (white, 1px `--da-border`, 8px, no shadow) | Ruled grids (`gap-px` over `bg-border`), service rows, tables. Large surfaces use 16px (`rounded-2xl`)                                                  |
| Rank chip tint `rgba(72,114,101,.1)`            | `bg-sage-tint` icon tiles, step numbers, badges                                                                                                         |
| Sub-tab pills (selected `#e5e2df`)              | Use-case explorer tabs, contact topic chips                                                                                                             |
| Leaderboard table                               | `DataTable` island (TanStack Table + shadcn Table): search, sort, pagination                                                                            |
| Code block bg `#0d1117`                         | Execution log strip in the agent pipeline                                                                                                               |
| Sage banner                                     | Closing CTA band (`<x-cta-band/>`)                                                                                                                      |

### Signature moment

The hero's **agent pipeline** (`islands/pipeline.tsx`): trigger → AI agent → three outcomes, stepping every 2.4s with a live log line. It is labelled "Illustrative example", pauses on hover, and shows its final state under `prefers-reduced-motion`. Keep one such moment per page; other sections stay still.

### Rules kept from the reference

- Border-first depth. The only shadows are `shadow-lift` (pipeline card) and `shadow-popover` (sheet).
- Accessibility adjustments: readable secondary copy uses `--da-text-muted: #67615b` and placeholders `--da-text-placeholder: #77716b`, because the reference `--da-text-secondary` / `--da-text-tertiary` fall below 4.5:1 on the page colour. Focus ring is a 2px sage outline.
- Selection, caret and scrollbars are themed from the palette.

Not adopted: voting states, chart palette, sidebar icon rail, folder tabs. The `.dark` scope is defined but not switched on; the site ships light.
