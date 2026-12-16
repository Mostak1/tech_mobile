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

