<template>
  <div class="vertical-top-nav">
    <div class="nav-left">
      <!-- Menu Toggle -->
      <button @click="toggleSidebar" class="menu-toggle" type="button" aria-label="Toggle menu">
        <div></div>
        <div></div>
        <div></div>
      </button>

      <!-- Top Module App Launcher -->
      <div class="module-launcher-wrap" @click.stop>
        <button
          type="button"
          class="module-launcher-btn"
          :class="{ 'is-open': showModuleLauncher }"
          @click.stop="toggleModuleLauncher"
          title="Switch Module"
        >
          <span class="launcher-icon-badge">
            <lucide-icon name="layout-grid" class="launcher-grid-icon" />
          </span>
          <span class="launcher-text-wrap">
            <span class="launcher-micro-label">Module</span>
            <span class="launcher-active-name">{{ activeModuleObj.name }}</span>
          </span>
          <lucide-icon name="chevron-down" class="launcher-chevron" />
        </button>

        <div v-if="showModuleLauncher" class="module-launcher-popup">
          <div class="module-launcher-header">
            <div>
              <div class="module-launcher-title">Modules</div>
              <div class="module-launcher-subtitle">Select a module to load its menus in the sidebar</div>
            </div>
            <button type="button" class="module-launcher-close" @click="showModuleLauncher = false">
              <lucide-icon name="x" size="15" />
            </button>
          </div>
          <div class="module-launcher-grid">
            <button
              v-for="mod in visibleModules"
              :key="mod.id"
              type="button"
              class="module-tile"
              :class="{ 'is-active': mod.id === activeModuleId }"
              @click="selectModule(mod)"
            >
              <span class="module-tile-icon">
                <lucide-icon :name="mod.icon" size="20" />
              </span>
              <span class="module-tile-name">{{ mod.name }}</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Global product / Serial / IMEI Search -->
      <div class="search-bar-global d-flex align-items-center ml-2" style="position: relative;">
        <b-form-input
          v-model="searchSerialQuery"
          placeholder="Search product, code or IMEI..."
          @input="queueGlobalSearch"
          @focus="showSearchSuggestions = searchSuggestions.length > 0"
          @blur="hideGlobalSearch"
          @keyup.enter.native="handleSerialSearch"
          style="width: 250px; border-radius: 20px; padding-right: 35px; border: 1px solid rgba(0,0,0,0.15); height: 36px; font-size: 13px;"
        ></b-form-input>
        <lucide-icon name="search" style="position: absolute; right: 10px; color: #666; cursor: pointer; width: 16px; height: 16px;" @click="handleSerialSearch" />
        <div v-if="showSearchSuggestions" class="global-search-suggestions">
          <button
            v-for="suggestion in searchSuggestions"
            :key="`${suggestion.type}-${suggestion.product_id}-${suggestion.serial_id || suggestion.code}`"
            type="button"
            class="global-search-suggestion"
            @mousedown.prevent="selectGlobalSuggestion(suggestion)"
          >
            <span class="global-search-main">{{ suggestion.name }}<span v-if="suggestion.variant"> — {{ suggestion.variant }}</span></span>
            <span class="global-search-meta">
              <strong>{{ suggestion.type === 'serial' ? 'IMEI' : 'Product' }}</strong>
              {{ suggestion.type === 'serial' ? suggestion.serial_no : suggestion.code }}
            </span>
          </button>
        </div>
      </div>
    </div>

    <div class="nav-right">
      <!-- POS Link -->
      <router-link 
        v-if="currentUserPermissions && currentUserPermissions.includes('Pos_view')"
        class="btn btn-primary btn-sm"
        to="/app/pos"
      >
        <lucide-icon name="calculator" />
        <span class="btn-text">POS</span>
      </router-link>

      <!-- Dark Mode Toggle -->
      <button 
        class="nav-icon-btn" 
        @click="toggleDarkMode" 
        :title="getThemeMode.dark ? 'Light Mode' : 'Dark Mode'"
      >
        <lucide-icon :name="getThemeMode.dark ? 'sun' : 'cloud-moon'" />
      </button>

      <!-- Fullscreen Toggle -->
      <button class="nav-icon-btn fullscreen-btn" @click="handleFullScreen" title="Fullscreen">
        <lucide-icon name="maximize" />
      </button>

      <!-- Language Dropdown -->
      <div class="dropdown" v-if="show_language">
        <b-dropdown
          id="lang-dd"
          right
          toggle-class="dropdown-toggle-no-caret"
          no-caret
        >
          <template slot="button-content">
            <lucide-icon name="globe" />
          </template>
          <vue-perfect-scrollbar
            :settings="{ suppressScrollX: true, wheelPropagation: false }"
            class="dropdown-scroll"
          >
            <div class="lang-menu">
              <a 
                v-for="lang in getAvailableLanguages" 
                :key="lang.locale" 
                @click="SetLocal(lang.locale)"
                class="lang-item"
              >
                <img
                  :src="`/flags/${lang.flag}`"
                  :alt="lang.name"
                  class="flag-icon"
                />
                <span>{{ lang.name }}</span>
              </a>
            </div>
          </vue-perfect-scrollbar>
        </b-dropdown>
      </div>

      <!-- Notifications -->
      <div class="dropdown">
        <b-dropdown
          id="notif-dd"
          right
          toggle-class="dropdown-toggle-no-caret"
          no-caret
        >
          <template slot="button-content">
            <span class="badge badge-primary" v-if="notifs_alert > 0">1</span>
            <lucide-icon name="bell" />
          </template>
          <vue-perfect-scrollbar
            :settings="{ suppressScrollX: true, wheelPropagation: false }"
            class="dropdown-scroll"
          >
            <div class="notification-item" v-if="notifs_alert > 0">
              <div class="notif-icon">
                <lucide-icon class="text-primary" name="bell" />
              </div>
              <div class="notif-content" v-if="currentUserPermissions && currentUserPermissions.includes('Reports_quantity_alerts')">
                <router-link tag="a" to="/app/reports/quantity_alerts">
                  <p>{{ notifs_alert }} {{ $t('ProductQuantityAlerts') }}</p>
                </router-link>
              </div>
            </div>
          </vue-perfect-scrollbar>
        </b-dropdown>
      </div>

      <!-- User Dropdown -->
      <div class="dropdown">
        <b-dropdown
          id="user-dd"
          right
          toggle-class="user-dropdown-toggle"
          no-caret
          variant="link"
        >
          <template slot="button-content">
            <div class="user-avatar">
              <img
                v-if="currentUser && currentUser.avatar"
                :src="'/images/avatar/' + currentUser.avatar"
                alt="user"
              />
              <img v-else src="/images/avatar/avatar-default.jpg" alt="user" />
            </div>
          </template>
          <div class="user-dropdown-menu">
            <div class="dropdown-header">
              <lucide-icon class="mr-1" name="lock" />
              <span v-if="currentUser">{{ currentUser.username }}</span>
            </div>
            <router-link to="/app/profile" class="dropdown-item">
              {{ $t('profil') }}
            </router-link>
            <router-link
              v-if="currentUserPermissions && currentUserPermissions.includes('setting_system')"
              to="/app/settings/System_settings"
              class="dropdown-item"
            >
              {{ $t('Settings') }}
            </router-link>
            <a class="dropdown-item" href="#" @click.prevent="logoutUser">
              {{ $t('logout') }}
            </a>
          </div>
        </b-dropdown>
      </div>
    </div>
  </div>
</template>

<script>
import Util from "./../../../utils";
import { mapGetters, mapActions } from "vuex";
import {
  NAVIGATION_MODULES,
  getVisibleModules,
  getStoredActiveModule,
  setStoredActiveModule,
  resolveModuleFromPath,
} from "../../../config/navigationModules";

export default {
  name: "VerticalTopNav",

  data() {
    return {
      searchSerialQuery: "",
      searchSuggestions: [],
      showSearchSuggestions: false,
      globalSearchTimer: null,
      navigationModules: NAVIGATION_MODULES,
      activeModuleId: getStoredActiveModule(),
      showModuleLauncher: false,
    };
  },

  computed: {
    ...mapGetters([
      "currentUser",
      "currentUserPermissions",
      "notifs_alert",
      "show_language",
      "getAvailableLanguages"
    ]),
    ...mapGetters("config", ["getThemeMode"]),
    visibleModules() {
      return getVisibleModules(this.currentUserPermissions, this.currentUser);
    },
    activeModuleObj() {
      return (
        this.visibleModules.find((m) => m.id === this.activeModuleId) ||
        this.visibleModules[0] ||
        this.navigationModules[0]
      );
    },
  },

  watch: {
    "$route.path"(newPath) {
      const resolved = resolveModuleFromPath(newPath);
      if (resolved && resolved !== this.activeModuleId) {
        this.activeModuleId = resolved;
        setStoredActiveModule(resolved);
      }
    },
    visibleModules(list) {
      if (list && list.length && !list.some((m) => m.id === this.activeModuleId)) {
        this.activeModuleId = list[0].id;
        setStoredActiveModule(this.activeModuleId);
        Fire.$emit("nav-module-changed", this.activeModuleId);
      }
    },
  },

  methods: {
    ...mapActions(["logout"]),
    ...mapActions("config", ["changeThemeMode"]),

    handleSerialSearch() {
      if (!this.searchSerialQuery || !this.searchSerialQuery.trim()) return;
      if (this.searchSuggestions.length) {
        this.selectGlobalSuggestion(this.searchSuggestions[0]);
        return;
      }
      axios.get(`/products/serials/search?search=${encodeURIComponent(this.searchSerialQuery.trim())}`)
        .then(response => {
          if (response.data.success) {
            const { product_id, serial_id } = response.data;
            this.searchSerialQuery = '';
            this.$router.push({
              path: `/app/products/detail/${product_id}`,
              query: { search_serial_id: serial_id }
            }).catch(() => {
              if (this.$route.params.id == product_id) {
                this.$router.replace({
                  query: { ...this.$route.query, search_serial_id: serial_id, _t: Date.now() }
                });
              }
            });
          } else {
            this.$root.$bvToast.toast('Serial/IMEI not found', { title: 'Warning', variant: 'warning', solid: true });
          }
        })
        .catch(error => {
          this.$root.$bvToast.toast('Serial/IMEI not found or error occurred', { title: 'Warning', variant: 'warning', solid: true });
        });
    },

    queueGlobalSearch() {
      if (this.globalSearchTimer) clearTimeout(this.globalSearchTimer);
      const search = this.searchSerialQuery.trim();
      if (search.length < 2) {
        this.searchSuggestions = [];
        this.showSearchSuggestions = false;
        return;
      }
      this.globalSearchTimer = setTimeout(() => {
        axios.get('global-product-search', { params: { search } })
          .then(({ data }) => {
            if (search !== this.searchSerialQuery.trim()) return;
            this.searchSuggestions = Array.isArray(data.suggestions) ? data.suggestions : [];
            this.showSearchSuggestions = this.searchSuggestions.length > 0;
          })
          .catch(() => {
            this.searchSuggestions = [];
            this.showSearchSuggestions = false;
          });
      }, 300);
    },

    hideGlobalSearch() {
      setTimeout(() => { this.showSearchSuggestions = false; }, 150);
    },

    selectGlobalSuggestion(suggestion) {
      this.searchSerialQuery = '';
      this.searchSuggestions = [];
      this.showSearchSuggestions = false;
      const query = suggestion.serial_id ? { search_serial_id: suggestion.serial_id } : {};
      this.$router.push({
        path: `/app/products/detail/${suggestion.product_id}`,
        query
      }).catch(() => {
        if (this.$route.params.id == suggestion.product_id && suggestion.serial_id) {
          this.$router.replace({
            query: { ...this.$route.query, search_serial_id: suggestion.serial_id, _t: Date.now() }
          });
        }
      });
    },

    SetLocal(locale) {
      this.$i18n.locale = locale;
      this.$store.dispatch("setLanguage", locale);
      Fire.$emit("ChangeLanguage");
      window.location.reload();
    },

    handleFullScreen() {
      Util.toggleFullScreen();
    },

    toggleDarkMode() {
      this.changeThemeMode();
      // Apply dark theme class to body element
      if (this.getThemeMode.dark) {
        document.body.classList.add('dark-theme');
      } else {
        document.body.classList.remove('dark-theme');
      }
    },

    logoutUser() {
      this.logout();
    },

    toggleSidebar() {
      Fire.$emit("toggleVerticalSidebar");
    },

    toggleModuleLauncher() {
      this.showModuleLauncher = !this.showModuleLauncher;
    },

    selectModule(mod) {
      this.activeModuleId = mod.id;
      setStoredActiveModule(mod.id);
      this.showModuleLauncher = false;
      Fire.$emit("nav-module-changed", mod.id);
      if (mod.id === "dashboard" && this.$route.path !== "/app/dashboard") {
        this.$router.push("/app/dashboard").catch(() => {});
      }
    },

    handleDocumentClick() {
      if (this.showModuleLauncher) {
        this.showModuleLauncher = false;
      }
    },
  },

  mounted() {
    // Apply dark theme class on mount if dark mode is enabled
    if (this.getThemeMode.dark) {
      document.body.classList.add('dark-theme');
    } else {
      document.body.classList.remove('dark-theme');
    }

    const resolved = resolveModuleFromPath(this.$route && this.$route.path);
    if (resolved) {
      this.activeModuleId = resolved;
      setStoredActiveModule(resolved);
    }

    document.addEventListener("click", this.handleDocumentClick);
    Fire.$on("openModuleLauncher", () => {
      this.showModuleLauncher = true;
    });
    Fire.$on("nav-module-changed", (modId) => {
      if (modId && modId !== this.activeModuleId) {
        this.activeModuleId = modId;
      }
    });
  },

  beforeDestroy() {
    if (this.globalSearchTimer) clearTimeout(this.globalSearchTimer);
    document.removeEventListener("click", this.handleDocumentClick);
    Fire.$off("openModuleLauncher");
    Fire.$off("nav-module-changed");
  }
};
</script>

<style>
/* Non-scoped styles for Bootstrap Vue dropdown buttons */
.vertical-top-nav .dropdown .dropdown-toggle-no-caret,
.vertical-top-nav .dropdown-toggle-no-caret,
.vertical-top-nav .dropdown-toggle-no-caret.btn,
.vertical-top-nav button.dropdown-toggle-no-caret {
  padding: 0 !important;
  background: white !important;
  border: 1px solid #e5e7eb !important;
  width: 36px !important;
  height: 36px !important;
  border-radius: 8px !important;
  color: #6b7280 !important;
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  line-height: 1 !important;
  font-size: 16px !important;
  transition: all 0.3s !important;
  position: relative !important;
}

.vertical-top-nav .dropdown .dropdown-toggle-no-caret:hover,
.vertical-top-nav .dropdown .dropdown-toggle-no-caret:focus,
.vertical-top-nav .dropdown .dropdown-toggle-no-caret:active,
.vertical-top-nav .dropdown-toggle-no-caret:hover,
.vertical-top-nav .dropdown-toggle-no-caret:focus,
.vertical-top-nav .dropdown-toggle-no-caret:active,
.vertical-top-nav .dropdown-toggle-no-caret.btn:hover,
.vertical-top-nav .dropdown-toggle-no-caret.btn:focus,
.vertical-top-nav .dropdown-toggle-no-caret.btn:active,
.vertical-top-nav button.dropdown-toggle-no-caret:hover,
.vertical-top-nav button.dropdown-toggle-no-caret:focus,
.vertical-top-nav button.dropdown-toggle-no-caret:active {
  background: #f9fafb !important;
  color: var(--primary-color, #4f46e5) !important;
  border-color: var(--primary-color, #4f46e5) !important;
  box-shadow: none !important;
  outline: none !important;
}

/* Dark mode for dropdown buttons */
body.dark-theme .vertical-top-nav .dropdown .dropdown-toggle-no-caret,
body.dark-theme .vertical-top-nav .dropdown-toggle-no-caret,
body.dark-theme .vertical-top-nav .dropdown-toggle-no-caret.btn,
body.dark-theme .vertical-top-nav button.dropdown-toggle-no-caret {
  background: #1a1a2e !important;
  border-color: #2d2d44 !important;
  color: #d0d0d0 !important;
}

body.dark-theme .vertical-top-nav .dropdown .dropdown-toggle-no-caret:hover,
body.dark-theme .vertical-top-nav .dropdown .dropdown-toggle-no-caret:focus,
body.dark-theme .vertical-top-nav .dropdown .dropdown-toggle-no-caret:active,
body.dark-theme .vertical-top-nav .dropdown-toggle-no-caret:hover,
body.dark-theme .vertical-top-nav .dropdown-toggle-no-caret:focus,
body.dark-theme .vertical-top-nav .dropdown-toggle-no-caret:active,
body.dark-theme .vertical-top-nav .dropdown-toggle-no-caret.btn:hover,
body.dark-theme .vertical-top-nav .dropdown-toggle-no-caret.btn:focus,
body.dark-theme .vertical-top-nav .dropdown-toggle-no-caret.btn:active,
body.dark-theme .vertical-top-nav button.dropdown-toggle-no-caret:hover,
body.dark-theme .vertical-top-nav button.dropdown-toggle-no-caret:focus,
body.dark-theme .vertical-top-nav button.dropdown-toggle-no-caret:active {
  background: #2d2d44 !important;
  border-color: #764ba2 !important;
  color: #fff !important;
}

/* Dropdown menu styling */
.vertical-top-nav .dropdown-menu {
  border-radius: 12px !important;
  border: 1px solid #e5e7eb !important;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1) !important;
  padding: 0 !important;
  min-width: 280px !important;
  margin-top: 8px !important;
}

.vertical-top-nav #notif-dd .dropdown-menu {
  min-width: 320px !important;
}

.vertical-top-nav #lang-dd .dropdown-menu {
  min-width: 220px !important;
}

.vertical-top-nav #user-dd .dropdown-menu {
  min-width: 200px !important;
}

/* Dark mode dropdown menu */
body.dark-theme .vertical-top-nav .dropdown-menu {
  background: #1a1a2e !important;
  border-color: #2d2d44 !important;
}
</style>

<style scoped>
.vertical-top-nav {
  position: fixed;
  top: 0;
  left: 260px;
  right: 0;
  height: 70px;
  background: #fff;
  box-shadow: 0 1px 15px rgba(0, 0, 0, 0.04), 0 1px 6px rgba(0, 0, 0, 0.04);
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 25px;
  z-index: 100;
  transition: left 0.3s ease;
}

/* When sidebar is collapsed */
.vertical-collapsed .vertical-top-nav {
  left: 0;
}

.nav-left {
  display: flex;
  align-items: center;
}

.menu-toggle {
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  align-items: center;
  width: 36px;
  height: 36px;
  cursor: pointer;
  transition: all 0.3s;
  background: none;
  border: none;
  padding: 9px;
  outline: none;
  margin-right: 10px;
  position: relative;
  z-index: 1003;
  pointer-events: auto;
  border-radius: 6px;
}

.menu-toggle:hover {
  background: rgba(102, 51, 153, 0.05);
}

.menu-toggle div {
  width: 18px;
  height: 2px;
  background: #47404f;
  border-radius: 2px;
  transition: all 0.3s;
  pointer-events: none;
}

.menu-toggle:hover div {
  background: var(--primary-color, #4f46e5);
}

.menu-toggle:focus,
.menu-toggle:active {
  outline: none !important;
  box-shadow: none !important;
}

.nav-right {
  display: flex;
  align-items: center;
  gap: 10px;
}

.btn-primary {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 8px 16px;
  border-radius: 8px;
  background: #fff;
  color: var(--primary-color, #4f46e5);
  border: 1px solid #e5e7eb;
  transition: all 0.3s;
  box-shadow: none;
}

.btn-primary:hover,
.btn-primary:focus,
.btn-primary:active,
.btn-primary:not(:disabled):not(.disabled):active,
.btn-primary:not(:disabled):not(.disabled).active {
  background: #f9fafb !important;
  color: var(--primary-color, #4f46e5) !important;
  border-color: var(--primary-color, #4f46e5) !important;
  box-shadow: none !important;
  outline: none !important;
}

.btn-text {
  font-weight: 600;
}

.nav-icon-btn {
  width: 36px;
  height: 36px;
  padding: 0;
  border: 1px solid #e5e7eb;
  background: white;
  color: #6b7280;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  line-height: 1;
  cursor: pointer;
  font-size: 16px;
  transition: all 0.3s;
  position: relative;
}

.nav-icon-btn:hover {
  background: #f9fafb;
  color: var(--primary-color, #4f46e5);
  border-color: var(--primary-color, #4f46e5);
}

.nav-icon-btn:focus,
.nav-icon-btn:active {
  outline: none !important;
  box-shadow: none !important;
}

.nav-icon-btn:focus-visible {
  outline: none !important;
}

.badge-container {
  position: relative;
}

.badge {
  position: absolute;
  top: -8px;
  right: -8px;
  min-width: 18px;
  height: 18px;
  padding: 2px 6px;
  border-radius: 10px;
  font-size: 11px;
  font-weight: 600;
  line-height: 1.2;
  display: flex;
  align-items: center;
  justify-content: center;
}

/* Badge inside dropdown button */
.vertical-top-nav .dropdown .dropdown-toggle-no-caret .badge {
  position: absolute;
  top: -5px;
  right: -5px;
}

.user-dropdown-toggle {
  padding: 0;
  background: transparent;
  border: none;
}

.user-avatar {
  width: 36px;
  height: 36px;
  overflow: hidden;
  cursor: pointer;
  transition: all 0.3s;
}

.user-avatar:hover {
  opacity: 0.8;
}

.user-avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.dropdown-scroll {
  max-height: 300px;
  overflow-y: auto;
}

.lang-menu {
  padding: 10px;
}

.lang-item {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 15px;
  border-radius: 6px;
  cursor: pointer;
  color: #333;
  text-decoration: none;
  transition: background 0.3s;
}

.lang-item:hover {
  background: #f5f5f5;
}

.flag-icon {
  width: 24px;
  height: 24px;
  border-radius: 50%;
  object-fit: cover;
}

.notification-item {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 15px 20px;
  border-bottom: 1px solid #f0f0f0;
  transition: background 0.3s;
  cursor: pointer;
}

.notification-item:hover {
  background: #f9fafb;
}

.notification-item:last-child {
  border-bottom: none;
}

.notif-icon {
  font-size: 24px;
  line-height: 1;
  flex-shrink: 0;
}

.notif-content {
  flex: 1;
}

.notif-content p {
  margin: 0;
  font-size: 14px;
  color: #666;
  line-height: 1.5;
}

.notif-content a {
  color: var(--primary-color, #4f46e5);
  text-decoration: none;
  display: block;
}

.notif-content a:hover {
  color: #5a2a80;
}

.user-dropdown-menu {
  min-width: 200px;
}

.dropdown-header {
  padding: 15px;
  border-bottom: 1px solid #e0e0e0;
  font-weight: 600;
  color: #333;
}

.dropdown-item {
  padding: 12px 20px;
  color: #666;
  text-decoration: none;
  display: block;
  transition: all 0.3s;
}

.dropdown-item:hover {
  background: #f5f5f5;
  color: var(--primary-color, #4f46e5);
}

/* RTL Support */
html[dir="rtl"] .vertical-top-nav {
  left: auto;
  right: 260px;
}

html[dir="rtl"] .vertical-collapsed .vertical-top-nav {
  right: 70px;
  left: auto;
}

/* Dark Mode */
body.dark-theme .vertical-top-nav {
  background: #1a1a2e;
  box-shadow: 0 1px 15px rgba(0, 0, 0, 0.2), 0 1px 6px rgba(0, 0, 0, 0.2);
}

body.dark-theme .menu-toggle div {
  background: #e0e0e0;
}

body.dark-theme .menu-toggle:hover {
  background: rgba(118, 75, 162, 0.1);
}

body.dark-theme .menu-toggle:hover div {
  background: #fff;
}

body.dark-theme .nav-icon-btn,
body.dark-theme .btn-primary {
  background: #1a1a2e;
  border-color: #2d2d44;
  color: #d0d0d0;
}

body.dark-theme .nav-icon-btn:hover,
body.dark-theme .btn-primary:hover,
body.dark-theme .btn-primary:focus,
body.dark-theme .btn-primary:active {
  background: #2d2d44 !important;
  border-color: #764ba2 !important;
  color: #fff !important;
  box-shadow: none !important;
}

body.dark-theme .lang-item {
  color: #e0e0e0;
}

body.dark-theme .lang-item:hover {
  background: #2d2d44;
}

body.dark-theme .notification-item {
  border-bottom-color: #2d2d44;
}

body.dark-theme .notification-item:hover {
  background: #2d2d44;
}

body.dark-theme .notif-content p {
  color: #d0d0d0;
}

body.dark-theme .notif-content a {
  color: #a78bfa;
}

body.dark-theme .notif-content a:hover {
  color: #c4b5fd;
}

body.dark-theme .dropdown-header {
  border-bottom-color: #2d2d44;
  color: #e0e0e0;
}

body.dark-theme .dropdown-item {
  color: #d0d0d0;
}

body.dark-theme .dropdown-item:hover {
  background: #2d2d44;
  color: #fff;
}

/* Mobile & Tablet adjustments */
@media (max-width: 1024px) {
  .vertical-top-nav {
    left: 0 !important;
    padding: 0 15px;
    z-index: 100 !important;
    position: fixed !important;
  }

  /* Hide fullscreen button on mobile/tablet */
  .fullscreen-btn {
    display: none !important;
  }

  .nav-left {
    display: flex !important;
    align-items: center;
    z-index: 1201 !important;
    position: relative;
  }

  .menu-toggle {
    display: flex !important;
    flex-direction: column !important;
    justify-content: space-between !important;
    width: 36px !important;
    height: 36px !important;
    cursor: pointer !important;
    margin-right: 10px !important;
    background: none !important;
    border: none !important;
    padding: 9px !important;
    outline: none !important;
    z-index: 1202 !important;
    pointer-events: auto !important;
    position: relative !important;
  }

  .menu-toggle:focus,
  .menu-toggle:active {
    outline: none !important;
    box-shadow: none !important;
  }

  .menu-toggle div {
    display: block !important;
    width: 18px !important;
    height: 2px !important;
    background: #47404f !important;
    border-radius: 2px !important;
    pointer-events: none !important;
  }

  .btn-text {
    display: none;
  }

  .btn-primary {
    padding: 8px 12px;
    font-size: 13px;
  }

  /* Make POS button look like icon buttons on mobile/tablet */
  .nav-right .btn.btn-primary {
    width: 36px;
    height: 36px;
    padding: 0;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0;
    background: #fff;
    color: var(--primary-color, #4f46e5);
    border: 1px solid #e5e7eb;
  }

  .nav-right .btn.btn-primary:hover,
  .nav-right .btn.btn-primary:focus,
  .nav-right .btn.btn-primary:active {
    background: #f9fafb;
    color: var(--primary-color, #4f46e5);
    border-color: var(--primary-color, #4f46e5);
    box-shadow: none;
  }

  .nav-right .btn.btn-primary i {
    font-size: 16px;
    color: inherit;
    line-height: 1;
  }

  html[dir="rtl"] .vertical-top-nav {
    right: 0;
    left: auto;
  }
}

/* Additional mobile breakpoints */
@media (max-width: 480px) {
  .menu-toggle {
    display: flex !important;
    width: 36px !important;
    height: 36px !important;
  }

  .menu-toggle:focus,
  .menu-toggle:active {
    outline: none !important;
    box-shadow: none !important;
  }

  .menu-toggle div {
    width: 18px !important;
  }
}

@media (max-width: 320px) {
  .menu-toggle {
    display: flex !important;
    width: 36px !important;
    height: 36px !important;
  }

  .menu-toggle:focus,
  .menu-toggle:active {
    outline: none !important;
    box-shadow: none !important;
  }

  .menu-toggle div {
    width: 18px !important;
  }
}

/* Modern Topbar + Module Launcher Styles */
.vertical-top-nav {
  background: var(--topbar-bg, rgba(255, 255, 255, 0.94)) !important;
  border-bottom: 1px solid var(--topbar-border, #e2e8f0) !important;
  backdrop-filter: blur(10px);
}

.module-launcher-wrap {
  position: relative;
  display: inline-flex;
  align-items: center;
}

.module-launcher-btn {
  display: inline-flex;
  align-items: center;
  gap: 9px;
  padding: 4px 12px 4px 5px;
  border-radius: 12px;
  border: 1px solid var(--app-border, #e2e8f0);
  background: var(--app-surface, #ffffff);
  color: var(--app-text, #0f172a);
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.18s ease;
  white-space: nowrap;
  box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
}

.module-launcher-btn:hover,
.module-launcher-btn.is-open {
  border-color: var(--primary-color, #4f46e5);
  background: var(--primary-color-soft, rgba(79, 70, 229, 0.08));
  box-shadow: 0 4px 14px var(--primary-color-soft, rgba(79, 70, 229, 0.18));
  transform: translateY(-1px);
}

.launcher-icon-badge {
  width: 28px;
  height: 28px;
  border-radius: 8px;
  background: var(--primary-color, #4f46e5);
  color: #ffffff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.launcher-grid-icon {
  width: 15px;
  height: 15px;
}

.launcher-text-wrap {
  display: inline-flex;
  flex-direction: column;
  align-items: flex-start;
  line-height: 1.1;
}

.launcher-micro-label {
  font-size: 9.5px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  color: var(--app-muted, #64748b);
}

.launcher-active-name {
  font-size: 12.5px;
  font-weight: 700;
  color: var(--app-text, #0f172a);
}

.launcher-chevron {
  width: 14px;
  height: 14px;
  color: var(--app-muted, #64748b);
  transition: transform 0.18s ease;
}

.module-launcher-btn.is-open .launcher-chevron {
  transform: rotate(180deg);
  color: var(--primary-color, #4f46e5);
}

.module-launcher-popup {
  position: absolute;
  top: calc(100% + 10px);
  left: 0;
  width: min(92vw, 660px);
  background: var(--app-surface, #ffffff);
  border: 1px solid var(--app-border, #e2e8f0);
  border-radius: 16px;
  box-shadow: 0 20px 45px rgba(15, 23, 42, 0.16);
  padding: 16px;
  z-index: 1200;
}

.module-launcher-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding-bottom: 10px;
  margin-bottom: 12px;
  border-bottom: 1px solid var(--app-border, #e2e8f0);
}

.module-launcher-title {
  font-size: 12px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: var(--primary-color, #4f46e5);
}

.module-launcher-subtitle {
  font-size: 11px;
  color: var(--app-muted, #64748b);
}

.module-launcher-close {
  border: none;
  background: transparent;
  color: var(--app-muted, #64748b);
  padding: 4px 6px;
  border-radius: 8px;
  cursor: pointer;
}

.module-launcher-close:hover {
  background: var(--app-surface-2, #f1f5f9);
}

.module-launcher-grid {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 10px;
}

@media (max-width: 767px) {
  .module-launcher-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .launcher-active-name {
    max-width: 95px;
    overflow: hidden;
    text-overflow: ellipsis;
  }
}

.module-tile {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 12px 8px;
  border-radius: 12px;
  border: 1px solid var(--app-border, #e2e8f0);
  background: var(--app-surface-2, #f8fafc);
  color: var(--app-text, #0f172a);
  cursor: pointer;
  transition: all 0.18s ease;
  text-align: center;
}

.module-tile:hover {
  border-color: var(--primary-color, #4f46e5);
  background: var(--primary-color-soft, rgba(79, 70, 229, 0.08));
  transform: translateY(-1px);
}

.module-tile.is-active {
  background: var(--primary-color-soft, rgba(79, 70, 229, 0.12));
  border-color: var(--primary-color, #4f46e5);
  color: var(--primary-color, #4f46e5);
}

.module-tile-icon {
  width: 38px;
  height: 38px;
  border-radius: 10px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: var(--app-surface, #ffffff);
  border: 1px solid var(--app-border, #e2e8f0);
}

.module-tile.is-active .module-tile-icon {
  background: var(--primary-color, #4f46e5);
  border-color: var(--primary-color, #4f46e5);
  color: #ffffff;
}

.module-tile-name {
  font-size: 11.5px;
  font-weight: 600;
  line-height: 1.25;
}
</style>
