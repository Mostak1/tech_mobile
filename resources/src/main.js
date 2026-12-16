import store from "./store";

import Vue from "vue";
import router, { setupRouterGuards } from "./router";

import App from "./App.vue";
import Auth from './auth/index.js';
window.auth = new Auth();
import { ValidationObserver, ValidationProvider, extend, localize } from 'vee-validate';
import * as rules from "vee-validate/dist/rules";

localize({
  en: {
    messages: {
      required: 'This field is required',
      required_if: 'This field is required',
      regex: 'This field must be a valid',
      mimes: `This field must have a valid file type.`,
      size: (_, { size }) => `This field size must be less than ${size}.`,
      min: 'This field must have no less than {length} characters',
      max: (_, { length }) => `This field must have no more than ${length} characters`
    }
  },
});
// Install VeeValidate rules and localization
Object.keys(rules).forEach(rule => {
  extend(rule, rules[rule]);
});

// Register it globally
Vue.component("ValidationObserver", ValidationObserver);
Vue.component('ValidationProvider', ValidationProvider);


Vue.component('qrcode-scanner', {
  props: {
    qrbox: {
      type: Number,
      default: 250
    },
    fps: {
      type: Number,
      default: 10
    },
  },
  data() {
    return {
      isFirstScan: true,
      html5QrcodeScanner: null,
    };
  },
  template: `<div id="reader"></div>`, // Use ref instead of id for dynamic rendering

  mounted () {
    this.initializeScanner();
  },
  methods: {
    initializeScanner() {
      const config = {
        fps: this.fps,
        qrbox: this.qrbox,
      };
      this.html5QrcodeScanner = new Html5QrcodeScanner('reader', config); // Use id for dynamic rendering
      this.html5QrcodeScanner.render(this.onScanSuccess);
    },
    onScanSuccess (decodedText, decodedResult) {
      if (this.isFirstScan) {
        this.isFirstScan = false;
        this.$emit('result', decodedText, decodedResult);
      } else {
        this.html5QrcodeScanner.stop();
      }
    },

  },

  beforeDestroy() {
    if (this.html5QrcodeScanner) {
      this.html5QrcodeScanner.clear();
    }
  }

});

import StockyKit from "./plugins/stocky.kit";
Vue.use(StockyKit);
import VueCookies from 'vue-cookies'
Vue.use(VueCookies);

var VueCookie = require('vue-cookie');
Vue.use(VueCookie);

// Register Excel Export Component globally
import ExcelExport from "./components/ExcelExport.vue";
Vue.component('vue-excel-xlsx', ExcelExport);

// Lucide icon wrapper (replaces Iconsmind i-* font icons)
import LucideIcon from "./components/LucideIcon.vue";
Vue.component('lucide-icon', LucideIcon);

// Dynamic Server-side Customer Search Select Component
import CustomerSelect from "./components/CustomerSelect.vue";
Vue.component('customer-select', CustomerSelect);
Vue.component('customer-search-select', CustomerSelect);

window.axios = require('axios');

window.axios.defaults.baseURL = '/api/';
window.axios.defaults.withCredentials = true;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// ==============================
// Initial load loader control
// ==============================
window.__axiosPendingCount = 0;
window.__initialLoaderActive = true;     // Only during first SPA boot
window.__appReadyToHideLoader = false;   // Set true by App.vue

window.__hideInitialLoaderIfDone = function () {
  if (!window.__initialLoaderActive) return;
  if (!window.__appReadyToHideLoader) return;
  if (window.__axiosPendingCount === 0) {
    const el = document.getElementById('loading_wrap');
    if (el) el.style.display = 'none';
    window.__initialLoaderActive = false;
  }
};

function incrementPending(config) {
  if (
    window.__initialLoaderActive &&
    !(config && config.meta && config.meta.skipInitialLoader)
  ) {
    window.__axiosPendingCount++;
  }
}

function decrementPending(config) {
  if (
    window.__initialLoaderActive &&
    !(config && config.meta && config.meta.skipInitialLoader)
  ) {
    window.__axiosPendingCount = Math.max(0, window.__axiosPendingCount - 1);
    window.__hideInitialLoaderIfDone();
  }
}

// ==============================
// Redirect guards (IMPORTANT)
// ==============================
let isRedirectingToLogin = false;

// Hard logout (web session) then go to /login.
// This prevents the classic infinite loop where:
// - API auth is gone (401) => we navigate to /login
// - but the web session is still alive => /login redirects back to /
async function hardLogoutToLogin() {
  if (isRedirectingToLogin) return;
  isRedirectingToLogin = true;

  try {
    // Use a non-API baseURL, and bypass the auth-redirect logic for this call.
    await axios.post(
      "/logout",
      {},
      {
        baseURL: "",
        meta: { skipAuthRedirect: true, skipInitialLoader: true },
      }
    );
  } catch (e) {
    // ignore: we still want to navigate to /login
  }

  window.location.replace("/login");
}

// ==============================
// Request interceptor
// ==============================
axios.interceptors.request.use(
  (config) => {
    incrementPending(config);
    window.__lastApiErrorMessage = null;
    window.__lastApiErrorData = null;
    window.__lastApiErrorTimestamp = 0;
    window.__lastApiSuccessMessage = null;
    window.__lastApiSuccessData = null;
    window.__lastApiSuccessTimestamp = 0;
    return config;
  },
  (error) => {
    decrementPending(error && error.config);
    return Promise.reject(error);
  }
);

// ==============================
// Response interceptor
// ==============================
axios.interceptors.response.use(
  (response) => {
    decrementPending(response && response.config);
    if (response && response.data && typeof response.data === 'object') {
      const method = (response.config && response.config.method ? response.config.method : '').toLowerCase();
      if (['post', 'put', 'patch', 'delete'].includes(method)) {
        const apiMsg = response.data.message || response.data.msg || response.data.success_message || null;
        window.__lastApiSuccessData = response.data;
        window.__lastApiSuccessMessage = apiMsg ? String(apiMsg).trim() : null;
        window.__lastApiSuccessTimestamp = Date.now();
      }
    }
    return response;
  },
  (error) => {
    decrementPending(error && error.config);

    if (!error.response) {
      const netMsg = (error && error.message) ? error.message : 'Network error. Please check your connection.';
      window.__lastApiErrorMessage = netMsg;
      window.__lastApiErrorTimestamp = Date.now();
      return Promise.reject(netMsg);
    }

    // Allow specific requests to opt out of the global auth redirect logic
    if (error.config && error.config.meta && error.config.meta.skipAuthRedirect) {
      return Promise.reject(error.response.data || error.message);
    }

    // 🔥 SESSION REVOKED (Security tab logout)
    if (
      error.response &&
      error.response.status === 409 &&
      error.response.headers["x-session-revoked"] === "1"
    ) {
      // Ensure the web session is also cleared to avoid /login <-> / loops
      hardLogoutToLogin();
      return Promise.reject(error);
    }

    const { status, statusText, data } = error.response;

    // ==========================
    // 401 – Unauthenticated
    // ==========================
    if (status === 401) {
      // Ensure the web session is also cleared to avoid /login <-> / loops
      hardLogoutToLogin();
      return Promise.reject(data || error.message);
    }


    // ==========================
    // 404 / 403
    // ==========================
    if (status === 403) {
      if (!data || (!data.message && !data.title && !data.error)) {
        router.push({ name: 'not_authorize' });
      }
    }

    if (data && typeof data === 'object') {
      window.__lastApiErrorData = data;
      const parsed = parseApiError({ response: error.response, data }, '');
      window.__lastApiErrorMessage = parsed.plainText || data.message || data.error || `Request failed (${status}${statusText ? ' ' + statusText : ''})`;
      window.__lastApiErrorTimestamp = Date.now();
      if (error && typeof error === 'object') {
        error.data = data;
        error.response = error.response || { status, data, headers: error.response?.headers };
        if (data.message) {
          error.message = data.message;
        }
      }
    } else {
      window.__lastApiErrorMessage = `Request failed (${status}${statusText ? ' ' + statusText : ''})`;
      window.__lastApiErrorTimestamp = Date.now();
    }

    return Promise.reject(error);
  }
);

import { parseApiError, showApiError } from './utils/errorNotifier';
window.$showApiError = showApiError;
window.$parseApiError = parseApiError;
Vue.prototype.$showApiError = showApiError;
Vue.prototype.$parseApiError = parseApiError;

const GENERIC_ERROR_MESSAGES = new Set([
  'invaliddata',
  'invalid data',
  'please fill the form correctly',
  'failed to load.',
  'something went wrong',
  'something went wrong.',
  'something went wrong. please try again.',
  'something went wrong while uploading. please try again.',
  'something_went_wrong',
  'there was something wronge',
  'there was something wrong',
  'delete_therewassomethingwronge',
  'delete.therewassomethingwronge',
  'the given data was invalid.',
  'server error',
  'failed',
  'operation failed',
  'error',
]);

const GENERIC_SUCCESS_MESSAGES = new Set([
  'success',
  'successfully',
  'done',
  'ok',
  'saved',
  'created',
  'updated',
  'deleted',
  'created_in_successfully',
  'updated_in_successfully',
  'deleted_in_successfully',
  'successfully_created',
  'successfully_updated',
  'successfully_deleted',
  'created in successfully',
  'updated in successfully',
  'deleted in successfully',
  'successfully created',
  'successfully updated',
  'successfully deleted',
  'your data has been deleted.',
]);

const isGenericErrorMessage = (msg) => {
  const s = typeof msg === 'string' ? msg.trim().toLowerCase() : '';
  return !s || GENERIC_ERROR_MESSAGES.has(s);
};

const isGenericSuccessMessage = (msg) => {
  const s = typeof msg === 'string' ? msg.trim().toLowerCase() : '';
  return !s || GENERIC_SUCCESS_MESSAGES.has(s);
};

const getFreshApiError = () => {
  if (window.__lastApiErrorMessage && (Date.now() - (window.__lastApiErrorTimestamp || 0)) < 5000) {
    return window.__lastApiErrorMessage;
  }
  return null;
};

const getFreshApiSuccess = () => {
  if (window.__lastApiSuccessMessage && (Date.now() - (window.__lastApiSuccessTimestamp || 0)) < 5000) {
    const s = window.__lastApiSuccessMessage.trim();
    if (!['success', 'ok', 'done', 'true'].includes(s.toLowerCase())) {
      return s;
    }
  }
  return null;
};

// Enhance BootstrapVue toast to replace generic error/success messages with actual API details
const enhanceBvToast = (bvToastInstance) => {
  if (!bvToastInstance || bvToastInstance.__isEnhanced) return;
  const originalToast = bvToastInstance.toast;
  bvToastInstance.toast = function (message, options = {}) {
    const variant = options && options.variant;
    if (variant === 'danger' || variant === 'warning') {
      const freshErr = getFreshApiError();
      if (freshErr && isGenericErrorMessage(message)) {
        message = freshErr;
      }
    } else if (variant === 'success') {
      const freshSuccess = getFreshApiSuccess();
      if (freshSuccess && isGenericSuccessMessage(message)) {
        message = freshSuccess;
      }
    }
    return originalToast.call(this, message, options);
  };
  bvToastInstance.__isEnhanced = true;
};

// Enhance SweetAlert2 so generic error/success popups show actual API details
const enhanceSwal = (target, key) => {
  const fn = target && target[key];
  if (typeof fn !== 'function' || fn.__isEnhanced) return;
  const wrapped = function (...args) {
    if (args.length >= 3 && typeof args[2] === 'string') {
      const icon = args[2].toLowerCase();
      if (icon === 'warning' || icon === 'error') {
        const freshErr = getFreshApiError();
        if (freshErr && isGenericErrorMessage(args[1])) {
          args[1] = freshErr;
        }
      } else if (icon === 'success') {
        const freshSuccess = getFreshApiSuccess();
        if (freshSuccess && isGenericSuccessMessage(args[1])) {
          args[1] = freshSuccess;
        }
      }
    } else if (args.length === 1 && args[0] && typeof args[0] === 'object') {
      const opts = { ...args[0] };
      const icon = (opts.icon || opts.type || '').toLowerCase();
      if ((icon === 'warning' || icon === 'error') && isGenericErrorMessage(opts.text)) {
        const freshErr = getFreshApiError();
        if (freshErr) opts.text = freshErr;
      } else if (icon === 'success' && isGenericSuccessMessage(opts.text)) {
        const freshSuccess = getFreshApiSuccess();
        if (freshSuccess) opts.text = freshSuccess;
      }
      args[0] = opts;
    }
    return fn.apply(this, args);
  };
  Object.keys(fn).forEach((k) => { wrapped[k] = fn[k]; });
  wrapped.__isEnhanced = true;
  target[key] = wrapped;
};

if (Vue.prototype.$bvToast) {
  enhanceBvToast(Vue.prototype.$bvToast);
}
if (Vue.prototype.$swal) {
  enhanceSwal(Vue.prototype, '$swal');
}
if (Vue.swal) {
  enhanceSwal(Vue, 'swal');
}

Vue.mixin({
  created() {
    if (this.$bvToast) {
      enhanceBvToast(this.$bvToast);
    }
  },
});


import vSelect from 'vue-select'
Vue.component('v-select', vSelect)
import 'vue-select/dist/vue-select.css';

import '@trevoreyre/autocomplete-vue/dist/style.css';

window.Fire = new Vue();

import Breadcumb from "./components/breadcumb";
import VueI18n from 'vue-i18n';
Vue.use(VueI18n);


Vue.component("breadcumb", Breadcumb);

Vue.config.productionTip = true;
Vue.config.silent = true;
Vue.config.devtools = false;

import { loadI18n } from './plugins/i18n.loader';
import { setupGlobalOfflineSync } from './utils/globalOfflineSync';

loadI18n().then(i18n => {
 store.commit('SetDefaultLanguage', { i18n, Language: i18n.locale });
  setupRouterGuards(i18n); // ✅ inject into router

  // Initialize global offline sales sync (works from any page)
  try {
    setupGlobalOfflineSync();
  } catch (e) {}

  const appInstance = new Vue({
    store,
    router,
    VueCookie,
    i18n, // vue-i18n will inject $i18n to all components
    render: h => h(App),
  }).$mount("#app");

  window.__appVueInstance = appInstance;
  if (appInstance.$bvToast) {
    enhanceBvToast(appInstance.$bvToast);
  }
});

  