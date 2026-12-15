---
description: Project-wide rules and command restrictions for AI agents working in tech_mobile.
---

# Project Agent Rules (`tech_mobile`)

Follow these rules at all times when working in this project:

## Build & Command Restrictions
- **Do NOT run `npm run build`** in this project under any circumstances.
- Do not run frontend bundle/compile commands (`npm run dev`, `npm run development`, `npm run prod`, `npm run production`, or `npx mix`) automatically unless the user explicitly asks you to build the frontend assets.

## UI/UX Conventions (Vue Admin Panel)
- **Existing System UI:** All new admin/CMS pages must match the existing `tech_mobile` BootstrapVue + Vue 2 layout and theme.
- **Create & Edit in Popup Modals:** Every Create and Edit workflow must open inside a popup modal (`<b-modal>`), never as a separate full-page form.
- **View / Details in Right Sidebar:** Every View / Preview / Detail action must open in a right-hand slide-over sidebar drawer (`<b-sidebar right>`).
- **Theme Control:** Storefront theme selection (`theme-a`, `theme-b`, `theme-c`, `theme-d`, etc.) remains strictly under Super Admin (Landlord) control; tenant UI must not allow changing the active theme.

