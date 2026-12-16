---
description: Project-wide rules and command restrictions for AI agents working in tech_mobile.
---

# Project Agent Rules (`tech_mobile`)

Follow these rules at all times when working in this project:

## Build & Compile Rules
- Whenever any `.vue` file or frontend asset is modified, or a frontend build is needed, you may automatically run `npm run prod` or `npm run build` without asking for user permission.

## UI/UX Conventions (Vue Admin Panel)
- **Existing System UI:** All new admin/CMS pages must match the existing `tech_mobile` BootstrapVue + Vue 2 layout and theme.
- **Create & Edit in Popup Modals:** Every Create and Edit workflow must open inside a popup modal (`<b-modal>`), never as a separate full-page form.
- **View / Details in Right Sidebar:** Every View / Preview / Detail action must open in a right-hand slide-over sidebar drawer (`<b-sidebar right>`).
- **Theme Control:** Storefront theme selection (`theme-a`, `theme-b`, `theme-c`, `theme-d`, etc.) remains strictly under Super Admin (Landlord) control; tenant UI must not allow changing the active theme.

## Modern UI & Global Theme Color Protocol (Mandatory for All Pages)
- **Navigation Architecture:** The admin panel uses a **10-Module Top App-Launcher Popup** in [VerticalTopNav.vue](file:///var/www/html/tech_mobile/resources/src/containers/layouts/largeSidebar/VerticalTopNav.vue) paired with a **Persistent Module Sidebar** in [VerticalSidebar.vue](file:///var/www/html/tech_mobile/resources/src/containers/layouts/largeSidebar/VerticalSidebar.vue), backed by [navigationModules.js](file:///var/www/html/tech_mobile/resources/src/config/navigationModules.js). Any new route/page added to the admin panel MUST be mapped to one of the 10 modules in `navigationModules.js` and placed under that module's `v-show="activeModuleId === '...'"` section in `VerticalSidebar.vue`.
- **3-Color Global Theme System:** All UI colors are driven by the 3-color palette (`primary`, `secondary`, `surface`) managed in [config.js](file:///var/www/html/tech_mobile/resources/src/store/modules/config.js) (`setThemePalette` / `applyThemePalette`) and configurable in **Settings → Dynamic Appearance** ([appearance_settings.vue](file:///var/www/html/tech_mobile/resources/src/views/app/pages/settings/appearance_settings.vue)).
- **CSS Variables (Never Hardcode Brand/Chrome Colors):** When building or updating any page, card, modal, table, badge, or button, NEVER hardcode brand hex colors (e.g., `#663399`, `#4f46e5`). Always use Bootstrap semantic classes (`btn-primary`, `btn-secondary`, `badge-primary`, `text-primary`) or the injected CSS custom properties:
  - Brand & Actions: `var(--primary-color)`, `var(--primary-color-darker)`, `var(--primary-color-lighter)`, `var(--primary-color-soft)`
  - Accents & Secondary: `var(--secondary-color)`, `var(--secondary-color-darker)`, `var(--secondary-color-soft)`
  - Surfaces & Text: `var(--app-bg)`, `var(--app-surface)`, `var(--app-surface-2)`, `var(--app-border)`, `var(--app-text)`, `var(--app-muted)`
  - Chrome (Topbar/Sidebar): `var(--topbar-bg)`, `var(--topbar-border)`, `var(--sidebar-bg)`, `var(--sidebar-border)`, `var(--sidebar-text)`, `var(--sidebar-active-bg)`, `var(--sidebar-active-text)`
- **Modern Surface Styling:** Cards and modals should use clean rounded corners (`14px`), subtle `1px solid var(--app-border)` borders, and generous spacing so the entire application maintains a unified, modern SaaS look regardless of which 3 colors the user selects.

