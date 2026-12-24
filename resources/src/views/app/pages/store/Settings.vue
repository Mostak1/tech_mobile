<template>
  <div class="main-content">
    <breadcumb :page="$t('Settings')" :folder="$t('Store')" />

    <div v-if="isLoading" class="loading_page spinner spinner-primary mr-3"></div>

    <div v-else class="wrapper">
      <!-- Top Action Header -->
      <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
        <div class="d-flex align-items-center">
          <b-badge :variant="form.enabled ? 'success' : 'secondary'" pill class="mr-2 px-3 py-2">
            {{ form.enabled ? $t('Enabled') : $t('Disabled') }}
          </b-badge>
          <b-badge variant="light" pill class="px-3 py-2 border">
            Theme: <strong>{{ form.active_theme || 'default' }}</strong>
            <span class="text-muted ml-1">(Super Admin)</span>
          </b-badge>
        </div>
        <div class="d-flex align-items-center mt-2 mt-sm-0">
          <b-button variant="outline-secondary" size="sm" class="mr-2" v-b-toggle.settings-summary-sidebar>
            <lucide-icon name="eye" class="mr-1" /> Summary
          </b-button>
          <b-button variant="primary" size="sm" :disabled="saving" @click="save">
            <span v-if="saving" class="spinner-border spinner-border-sm mr-1" />
            <lucide-icon v-else name="check" class="mr-1" /> {{ $t('Save') }}
          </b-button>
        </div>
      </div>

      <b-form @submit.prevent="save">
        <b-card no-body class="shadow-sm settings-tabs-card">
          <b-tabs card>
            <!-- ===== TAB 1: General & Branding ===== -->
            <b-tab title="General & Branding" active>
              <div class="row">
                <div class="col-md-4">
                  <b-form-group :label="$t('Store_Name')">
                    <b-form-input v-model="form.store_name" />
                  </b-form-group>
                </div>

                <div class="col-md-4">
                  <b-form-group :label="$t('Currency')">
                    <v-select
                      v-model="form.default_currency_id"
                      :reduce="label => label.value"
                      :options="currencies.map(c => ({
                        label: c.name + ' (' + c.symbol + ')',
                        value: c.id
                      }))"
                      :placeholder="$t('Choose_Currency')"
                      :clearable="false"
                    />
                    <small class="text-warning d-block mt-1">
                      Changing currency will affect both system and online store
                    </small>
                  </b-form-group>
                </div>

                <div class="col-md-4">
                  <b-form-group :label="$t('DefaultWarehouse')">
                    <v-select
                      v-model="form.default_warehouse_id"
                      :options="warehouseOptions"
                      :reduce="opt => opt.value"
                      :placeholder="$t('Choose_Warehouse')"
                      :clearable="false"
                    />
                  </b-form-group>
                </div>
              </div>

              <div class="alert alert-light border d-flex align-items-center mt-2 mb-0" style="border-radius: 12px;">
                <lucide-icon name="palette" class="mr-2 text-primary" />
                <span class="small text-muted">
                  Logo, Favicon, Font Family, and Theme Colors are managed in the <strong>Theme Config</strong> tab.
                </span>
              </div>

              <!-- Legacy / duplicate fields muted for SmartWebUI storefront setup -->
              <template v-if="false">
                <div class="row">
                  <div class="col-md-4">
                    <b-form-group label="Online Store URL">
                      <b-form-checkbox v-model="form.enabled" switch>
                        {{ form.enabled ? 'Enabled' : 'Disabled' }}
                      </b-form-checkbox>
                    </b-form-group>
                  </div>
                  <div class="col-md-4">
                    <b-form-group :label="$t('Primary_Color')">
                      <b-form-input type="color" v-model="form.primary_color" />
                    </b-form-group>
                  </div>
                  <div class="col-md-4">
                    <b-form-group :label="$t('Secondary_Color')">
                      <b-form-input type="color" v-model="form.secondary_color" />
                    </b-form-group>
                  </div>
                  <div class="col-md-4">
                    <b-form-group :label="$t('Font_Family')">
                      <b-form-input v-model="form.font_family" />
                    </b-form-group>
                  </div>
                  <div class="col-md-4">
                    <b-form-group :label="$t('Logo')">
                      <b-form-file accept="image/*" @change="pick('logo', $event)" />
                    </b-form-group>
                  </div>
                  <div class="col-md-4">
                    <b-form-group :label="$t('Favicon')">
                      <b-form-file accept="image/*" @change="pick('favicon', $event)" />
                    </b-form-group>
                  </div>
                </div>
              </template>
            </b-tab>

            <!-- ===== TAB 1B: Theme Config (Active Theme Palette, Preview & Page Layouts) ===== -->
            <b-tab title="Theme Config">
              <div class="d-flex flex-wrap align-items-center justify-content-between border-bottom pb-2 mb-3">
                <div>
                  <h6 class="mb-0 font-weight-bold text-dark">
                    {{ themeConfig.theme_name || 'Active Theme Configuration' }}
                    <b-badge variant="success" pill class="ml-2">Active</b-badge>
                  </h6>
                  <small class="text-muted">
                    Customize the 12-color palette, font, branding, and page sections for your Super Admin-assigned theme ({{ themeConfig.theme_key }}).
                  </small>
                </div>
                <b-button size="sm" variant="outline-secondary" class="mt-2 mt-sm-0" @click="resetThemePalette">
                  Reset Colors to Default
                </b-button>
              </div>

              <!-- Font, Logo, Favicon -->
              <div class="row">
                <div class="col-md-4">
                  <b-form-group label="Font family">
                    <b-form-select v-model="themeConfig.font_family" :options="fontOptions" />
                  </b-form-group>
                </div>
                <div class="col-md-4">
                  <b-form-group label="Theme Logo">
                    <b-form-file accept="image/*" @change="pick('theme_logo', $event)" />
                    <img v-if="themeConfig.logo_url" :src="themeConfig.logo_url" height="36" class="mt-2 rounded border p-1 bg-white" />
                  </b-form-group>
                </div>
                <div class="col-md-4">
                  <b-form-group label="Theme Favicon">
                    <b-form-file accept="image/*" @change="pick('theme_favicon', $event)" />
                    <img v-if="themeConfig.favicon_url" :src="themeConfig.favicon_url" height="24" class="mt-2 rounded border p-1 bg-white" />
                  </b-form-group>
                </div>
              </div>

              <!-- 12 Color Tokens -->
              <h6 class="text-muted text-uppercase small font-weight-bold border-bottom pb-2 mt-2 mb-3">
                Theme Color Palette (12 Tokens)
              </h6>
              <div class="row">
                <div v-for="tok in paletteTokens" :key="tok.key" class="col-lg-2 col-md-4 col-sm-6 mb-3">
                  <div class="border rounded p-2 bg-white h-100">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                      <span class="small font-weight-bold text-dark">{{ tok.label }}</span>
                      <code class="small">{{ themeConfig.palette[tok.key] }}</code>
                    </div>
                    <div class="d-flex align-items-center" style="gap: 6px;">
                      <b-form-input
                        type="color"
                        v-model="themeConfig.palette[tok.key]"
                        style="width: 42px; padding: 2px; height: 32px; cursor: pointer;"
                      />
                      <b-form-input
                        size="sm"
                        v-model.trim="themeConfig.palette[tok.key]"
                        placeholder="#ffffff"
                      />
                    </div>
                    <small class="text-muted d-block mt-1" style="font-size: 11px;">{{ tok.hint }}</small>
                  </div>
                </div>
              </div>

              <!-- Live Storefront Mini-Preview -->
              <div class="d-flex align-items-center justify-content-between border-bottom pb-2 mt-2 mb-2">
                <div>
                  <span class="font-weight-bold small text-dark">Storefront Live Preview</span>
                  <small class="text-muted ml-2">Changes reflect live as you adjust colors or font above</small>
                </div>
                <b-badge variant="light" class="border text-dark">Live Preview</b-badge>
              </div>

              <div
                class="theme-preview-browser rounded border overflow-hidden mb-4"
                :style="{
                  backgroundColor: themeConfig.palette.page,
                  color: themeConfig.palette.ink,
                  borderColor: themeConfig.palette.line,
                  fontFamily: themeConfig.font_family
                }"
              >
                <!-- Header -->
                <div
                  class="px-3 py-2 d-flex flex-wrap align-items-center justify-content-between border-bottom"
                  :style="{ backgroundColor: themeConfig.palette.surface, borderColor: themeConfig.palette.line }"
                >
                  <div class="d-flex align-items-center">
                    <img v-if="themeConfig.logo_url" :src="themeConfig.logo_url" height="24" class="mr-2" />
                    <strong :style="{ color: themeConfig.palette.ink }">{{ form.store_name || 'Your Store' }}</strong>
                  </div>
                  <div
                    class="px-3 py-1 rounded small d-none d-sm-flex align-items-center"
                    :style="{ backgroundColor: themeConfig.palette.surface_soft, color: themeConfig.palette.muted, minWidth: '200px' }"
                  >
                    Search products...
                  </div>
                  <div class="d-flex align-items-center" style="gap: 8px;">
                    <span class="small px-2 py-1 rounded" :style="{ backgroundColor: themeConfig.palette.primary, color: themeConfig.palette.primary_ink }">
                      Cart (2)
                    </span>
                  </div>
                </div>

                <!-- Navigation Bar -->
                <div
                  class="px-3 py-2 small d-flex flex-wrap"
                  :style="{ backgroundColor: themeConfig.palette.nav, color: themeConfig.palette.nav_ink, gap: '14px' }"
                >
                  <span>Home</span>
                  <span>Shop</span>
                  <span>Offers</span>
                  <span>About Us</span>
                  <span>Contact</span>
                </div>

                <!-- Body: Sidebar + Product Cards -->
                <div class="p-3">
                  <div class="row">
                    <div class="col-md-3 mb-2 mb-md-0">
                      <div
                        class="p-2 rounded border h-100"
                        :style="{ backgroundColor: themeConfig.palette.surface, borderColor: themeConfig.palette.line }"
                      >
                        <div class="small font-weight-bold mb-2">Categories</div>
                        <div
                          class="small px-2 py-1 rounded mb-1"
                          :style="{ backgroundColor: themeConfig.palette.primary, color: themeConfig.palette.primary_ink }"
                        >
                          All Products
                        </div>
                        <div class="small px-2 py-1" :style="{ color: themeConfig.palette.muted }">Best Sellers</div>
                        <div class="small px-2 py-1" :style="{ color: themeConfig.palette.muted }">New Arrivals</div>
                      </div>
                    </div>
                    <div class="col-md-9">
                      <div class="row">
                        <div v-for="n in 4" :key="'prev-card-'+n" class="col-lg-3 col-6 mb-2">
                          <div
                            class="p-2 rounded border h-100 d-flex flex-column justify-content-between"
                            :style="{ backgroundColor: themeConfig.palette.surface, borderColor: themeConfig.palette.line }"
                          >
                            <div>
                              <div
                                class="rounded mb-2 d-flex align-items-center justify-content-center small"
                                :style="{ height: '62px', backgroundColor: themeConfig.palette.surface_soft, color: themeConfig.palette.muted }"
                              >
                                Product {{ n }}
                              </div>
                              <div class="small font-weight-bold text-truncate">Sample Item {{ n }}</div>
                              <div class="small font-weight-bold mt-1" :style="{ color: themeConfig.palette.primary }">
                                850.00
                              </div>
                            </div>
                            <button
                              type="button"
                              class="btn btn-sm btn-block mt-2"
                              :style="{ backgroundColor: themeConfig.palette.primary, color: themeConfig.palette.primary_ink, border: 'none' }"
                            >
                              Add to Cart
                            </button>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Footer -->
                <div
                  class="px-3 py-2 small d-flex flex-wrap justify-content-between"
                  :style="{ backgroundColor: themeConfig.palette.secondary, color: themeConfig.palette.secondary_ink }"
                >
                  <span>{{ form.store_name || 'Your Store' }} - All rights reserved</span>
                  <span>Privacy | Terms | Contact</span>
                </div>
              </div>

              <!-- Page Layouts -->
              <h6 class="text-muted text-uppercase small font-weight-bold border-bottom pb-2 mb-2">
                Page Layouts ({{ Object.keys(pageLayoutsMap).length }} Pages)
              </h6>
              <small class="text-muted d-block mb-3">
                Review or customize the section order (comma-separated) for each storefront page.
              </small>

              <div v-for="(layoutObj, pageKey) in pageLayoutsMap" :key="'layout-'+pageKey" class="border rounded mb-2 bg-white">
                <div
                  class="px-3 py-2 d-flex align-items-center justify-content-between"
                  role="button"
                  v-b-toggle="'collapse-layout-' + pageKey"
                >
                  <div>
                    <strong class="text-capitalize text-dark">{{ pageKey }}</strong>
                    <code class="small ml-2">{{ layoutObj.template_id }}</code>
                  </div>
                  <b-badge variant="light" class="border text-dark">
                    {{ (layoutObj.sections || []).length }} section(s)
                  </b-badge>
                </div>
                <b-collapse :id="'collapse-layout-' + pageKey">
                  <div class="px-3 pb-3 pt-1 border-top">
                    <b-form-group label="Sections (comma-separated)" class="mb-0">
                      <b-form-input
                        size="sm"
                        :value="(layoutObj.sections || []).join(', ')"
                        @input="updateLayoutSections(pageKey, $event)"
                        placeholder="e.g. hero, featured-categories, featured-products"
                      />
                    </b-form-group>
                  </div>
                </b-collapse>
              </div>
            </b-tab>

            <!-- ===== TAB 2: Hero & Homepage ===== -->
            <b-tab title="Hero & Homepage">
              <!-- Hero Section Layout Style Selector -->
              <div class="mb-4 p-3 border rounded" style="border-radius: 14px !important; background: var(--app-surface-2, #f8f9fa); border-color: var(--app-border, #e5e7eb) !important;">
                <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                  <div>
                    <h6 class="mb-0 font-weight-bold">Hero Section Layout Style (Theme E)</h6>
                    <small class="text-muted">Choose how the hero banner area below the navbar is displayed on the storefront home page.</small>
                  </div>
                  <b-badge variant="primary" class="mt-1 mt-sm-0">
                    {{ heroStyle === 'slider_split' ? 'Option 2: Slider + Side Banner' : 'Option 1: 4-Tile Bento Grid' }}
                  </b-badge>
                </div>
                <div class="row mt-2">
                  <div class="col-md-6 mb-2 mb-md-0">
                    <div
                      role="button"
                      class="p-3 rounded border h-100"
                      :style="{
                        borderRadius: '12px',
                        cursor: 'pointer',
                        background: 'var(--app-surface, #ffffff)',
                        borderColor: heroStyle === 'bento' ? 'var(--primary-color, #4f46e5)' : 'var(--app-border, #e5e7eb)',
                        boxShadow: heroStyle === 'bento' ? '0 0 0 2px var(--primary-color-soft, rgba(79,70,229,0.18))' : 'none',
                      }"
                      @click="heroStyle = 'bento'"
                    >
                      <div class="d-flex align-items-center justify-content-between mb-1">
                        <strong class="text-dark">Option 1: 4-Tile Bento Grid</strong>
                        <input type="radio" name="hero_style" value="bento" :checked="heroStyle === 'bento'" @change="heroStyle = 'bento'" />
                      </div>
                      <small class="text-muted d-block">Asymmetric 4-image editorial grid (1 large left + 1 wide top-right + 2 small bottom-right).</small>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div
                      role="button"
                      class="p-3 rounded border h-100"
                      :style="{
                        borderRadius: '12px',
                        cursor: 'pointer',
                        background: 'var(--app-surface, #ffffff)',
                        borderColor: heroStyle === 'slider_split' ? 'var(--primary-color, #4f46e5)' : 'var(--app-border, #e5e7eb)',
                        boxShadow: heroStyle === 'slider_split' ? '0 0 0 2px var(--primary-color-soft, rgba(79,70,229,0.18))' : 'none',
                      }"
                      @click="heroStyle = 'slider_split'"
                    >
                      <div class="d-flex align-items-center justify-content-between mb-1">
                        <strong class="text-dark">Option 2: Slider + Side Banner</strong>
                        <input type="radio" name="hero_style" value="slider_split" :checked="heroStyle === 'slider_split'" @change="heroStyle = 'slider_split'" />
                      </div>
                      <small class="text-muted d-block">2-column layout with a wide left carousel slider (with dots) + 1 right promo banner.</small>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Product Card Style (Cross-theme) -->
              <div class="mb-4 p-3 border rounded" style="border-radius: 14px !important; background: var(--app-surface-2, #f8f9fa); border-color: var(--app-border, #e5e7eb) !important;">
                <h6 class="font-weight-bold mb-1">Product Card Style</h6>
                <small class="text-muted d-block mb-3">Choose any theme's product card design to use across your storefront, regardless of the active theme.</small>
                <div class="row">
                  <div v-for="opt in productCardStyleOptions" :key="opt.value" class="col-md-4 mb-3">
                    <div
                      role="button"
                      class="p-3 rounded border h-100"
                      :style="{
                        borderRadius: '12px',
                        cursor: 'pointer',
                        background: 'var(--app-surface, #ffffff)',
                        borderColor: productCardStyle === opt.value ? 'var(--primary-color, #4f46e5)' : 'var(--app-border, #e5e7eb)',
                        boxShadow: productCardStyle === opt.value ? '0 0 0 2px var(--primary-color-soft, rgba(79,70,229,0.18))' : 'none',
                      }"
                      @click="productCardStyle = opt.value"
                    >
                      <div class="d-flex align-items-center justify-content-between mb-2">
                        <strong class="text-dark">{{ opt.label }}</strong>
                        <input type="radio" name="product_card_style" :value="opt.value" :checked="productCardStyle === opt.value" @change="productCardStyle = opt.value" />
                      </div>

                      <!-- Visual Mini Preview -->
                      <div
                        class="mb-2 p-2 d-flex justify-content-center align-items-center"
                        style="background: var(--app-surface-2, #f8f9fa); border-radius: 10px; min-height: 148px;"
                      >
                        <div
                          class="w-100"
                          style="max-width: 132px; background: var(--app-surface, #ffffff);"
                          :style="opt.cardBoxStyle"
                        >
                          <!-- Image Box -->
                          <div
                            class="position-relative d-flex align-items-center justify-content-center overflow-hidden"
                            :style="opt.imageBoxStyle"
                          >
                            <span
                              v-if="opt.badgeText"
                              class="position-absolute font-weight-bold"
                              style="top: 6px; left: 6px; font-size: 9px; padding: 1px 6px; line-height: 1.4;"
                              :style="opt.badgeStyle"
                            >
                              {{ opt.badgeText }}
                            </span>
                            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" style="opacity: 0.35; color: var(--app-muted, #6b7280);">
                              <rect x="3" y="3" width="18" height="18" rx="2" ry="2" />
                              <circle cx="8.5" cy="8.5" r="1.5" />
                              <polyline points="21 15 16 10 5 21" />
                            </svg>

                            <!-- Theme D hover bar inside image -->
                            <div
                              v-if="opt.value === 'theme-d'"
                              class="position-absolute w-100 text-center font-weight-bold"
                              style="bottom: 4px; left: 4px; right: 4px; width: auto !important; background: rgba(17,17,17,0.88); color: #ffffff; font-size: 8px; padding: 3px 4px; letter-spacing: 0.06em;"
                            >
                              ADD TO CART
                            </div>

                            <!-- Theme E floating '+' button -->
                            <div
                              v-if="opt.value === 'theme-e'"
                              class="position-absolute d-flex align-items-center justify-content-center shadow-sm"
                              style="bottom: 6px; right: 6px; width: 20px; height: 20px; border-radius: 999px; background: var(--app-surface, #ffffff); color: var(--app-text, #111827); font-size: 12px; font-weight: 700; border: 1px solid var(--app-border, #e5e7eb);"
                            >
                              +
                            </div>
                          </div>

                          <!-- Card Body -->
                          <div :class="opt.bodyAlign === 'center' ? 'text-center pt-2' : 'pt-2'">
                            <div v-if="opt.bodyAlign === 'split'" class="d-flex align-items-center justify-content-between" style="gap: 6px;">
                              <div class="flex-grow-1">
                                <div style="height: 6px; width: 80%; border-radius: 3px; background: var(--app-text, #1f2937); opacity: 0.75;"></div>
                                <div class="mt-1" style="height: 5px; width: 50%; border-radius: 3px; background: var(--app-muted, #6b7280); opacity: 0.4;"></div>
                              </div>
                              <div style="font-size: 9px; font-weight: 700; color: var(--app-text, #1f2937);">৳450</div>
                            </div>

                            <template v-else>
                              <div
                                :class="opt.bodyAlign === 'center' ? 'mx-auto' : ''"
                                style="height: 6px; width: 82%; border-radius: 3px; background: var(--app-text, #1f2937); opacity: 0.75;"
                              ></div>
                              <div
                                class="mt-1 font-weight-bold"
                                style="font-size: 9px; color: var(--primary-color, #4f46e5);"
                              >
                                ৳450 <span style="text-decoration: line-through; opacity: 0.5; color: var(--app-muted, #6b7280); font-weight: 400;">৳520</span>
                              </div>
                              <div
                                v-if="opt.buttonLabel"
                                class="mt-1 text-center font-weight-bold"
                                style="font-size: 8px; padding: 3px 6px;"
                                :style="opt.buttonStyle"
                              >
                                {{ opt.buttonLabel }}
                              </div>
                            </template>
                          </div>
                        </div>
                      </div>

                      <small class="text-muted d-block">{{ opt.description }}</small>
                    </div>
                  </div>
                </div>
              </div>

              <div class="row">
                <div class="col-md-6">
                  <b-form-group :label="$t('Hero_Title')">
                    <b-form-input v-model="form.hero_title" />
                  </b-form-group>
                </div>
                <div class="col-md-6">
                  <b-form-group :label="$t('Hero_Image')">
                    <b-form-file accept="image/*" @change="pick('hero_image', $event)" />
                    <img v-if="settings.hero_image_path" :src="asset(settings.hero_image_path)" height="64" class="mt-2 rounded shadow-sm" />
                  </b-form-group>
                </div>
                <div class="col-md-12">
                  <b-form-group :label="$t('Hero_Subtitle')">
                    <b-form-textarea rows="2" v-model="form.hero_subtitle" />
                  </b-form-group>
                </div>
              </div>

              <!-- Home Sections & Brands Copy (Theme E) -->
              <div v-if="themeConfig.layout_config && themeConfig.layout_config.home" class="mb-4 p-3 border rounded" style="border-radius: 14px !important; background: var(--app-surface-2, #f8f9fa); border-color: var(--app-border, #e5e7eb) !important;">
                <h6 class="font-weight-bold mb-1">Home Page Sections &amp; Brands Copy</h6>
                <small class="text-muted d-block mb-3">Show or hide homepage sections and customize the Brands showcase heading.</small>

                <div class="row mb-2">
                  <div class="col-md-4 mb-2 mb-md-0">
                    <b-form-checkbox v-model="themeConfig.layout_config.home.show_hero" switch>
                      Show Hero Banner / Slider
                    </b-form-checkbox>
                  </div>
                  <div class="col-md-4 mb-2 mb-md-0">
                    <b-form-checkbox v-model="themeConfig.layout_config.home.show_categories" switch>
                      Show Category Carousels
                    </b-form-checkbox>
                  </div>
                  <div class="col-md-4">
                    <b-form-checkbox v-model="themeConfig.layout_config.home.show_brands" switch>
                      Show Our Brands Section
                    </b-form-checkbox>
                  </div>
                </div>

                <div v-if="themeConfig.layout_config.home.show_categories" class="row mt-3 pt-3 border-top">
                  <div class="col-md-12">
                    <b-form-group label="Homepage Category Carousels (leave empty for automatic first 5 categories)" class="mb-0">
                      <v-select
                        v-model="themeConfig.layout_config.home.category_ids"
                        multiple
                        :reduce="c => c.id"
                        label="name"
                        :options="categories"
                        placeholder="Select categories to show on homepage..."
                      />
                    </b-form-group>
                  </div>
                </div>

                <div v-if="themeConfig.layout_config.home.show_brands" class="row mt-3 pt-3 border-top">
                  <div class="col-md-2">
                    <b-form-group label="Brands Eyebrow" class="mb-md-0">
                      <b-form-input size="sm" v-model="themeConfig.layout_config.home.brands_eyebrow" placeholder="Curated Houses" />
                    </b-form-group>
                  </div>
                  <div class="col-md-3">
                    <b-form-group label="Brands Title" class="mb-md-0">
                      <b-form-input size="sm" v-model="themeConfig.layout_config.home.brands_title" placeholder="Our Brands" />
                    </b-form-group>
                  </div>
                  <div class="col-md-3">
                    <b-form-group label="Brand Card Tagline" class="mb-md-0">
                      <b-form-input size="sm" v-model="themeConfig.layout_config.home.brands_tagline" placeholder="Official Collection" />
                    </b-form-group>
                  </div>
                  <div class="col-md-2">
                    <b-form-group label="Brands CTA Label" class="mb-md-0">
                      <b-form-input size="sm" v-model="themeConfig.layout_config.home.brands_cta_label" placeholder="Explore All" />
                    </b-form-group>
                  </div>
                  <div class="col-md-2">
                    <b-form-group label="Brands CTA Link" class="mb-0">
                      <b-form-input size="sm" v-model="themeConfig.layout_config.home.brands_cta_url" placeholder="/shop" />
                    </b-form-group>
                  </div>
                </div>
              </div>

              <div class="d-flex align-items-center justify-content-between border-bottom pb-2 mt-3 mb-3">
                <h6 class="text-muted mb-0">{{ $t('Homepage_Blocks') }}</h6>
                <small class="text-muted">{{ $t('Toggle_to_show_on_home_and_use_arrows_to_reorder') }}</small>
              </div>

              <div v-if="!homeRows.length" class="empty-state my-2">
                <div class="title">{{ $t('No_items') }}</div>
              </div>

              <transition-group name="fade" tag="div">
                <div v-for="(row, idx) in homeRows" :key="row.key" class="simple-row">
                  <div class="left">
                    <div class="d-flex align-items-center" style="gap:.4rem;">
                      <strong class="text-dark text-truncate" :title="row.title">{{ row.title }}</strong>
                      <b-badge pill :variant="badgeVariant(row.kind)">{{ labelFor(row.kind) }}</b-badge>
                      <b-badge v-if="row.kind==='collection' && row.products_count!=null" variant="light" pill>
                        {{ $t('Products') }}: {{ row.products_count }}
                      </b-badge>
                      <b-badge v-if="row.kind!=='collection' && row.warning" variant="warning" pill>
                        {{ $t('Incomplete') }}
                      </b-badge>
                    </div>
                  </div>
                  <div class="right d-flex align-items-center">
                    <b-form-checkbox v-model="row.active" switch class="mr-2">
                      {{ row.active ? $t('Active') : $t('Inactive') }}
                    </b-form-checkbox>
                    <div class="btn-group">
                      <b-button size="sm" variant="light" @click="move(idx, -1)" :disabled="idx===0">↑</b-button>
                      <b-button size="sm" variant="light" @click="move(idx, 1)" :disabled="idx===homeRows.length-1">↓</b-button>
                    </div>
                  </div>
                </div>
              </transition-group>
            </b-tab>

            <!-- ===== TAB 3: Header, Footer & Social ===== -->
            <b-tab title="Header, Footer & Social">
              <div class="row">
                <div class="col-md-6">
                  <b-form-group :label="$t('Topbar_Text_Left')">
                    <b-form-input v-model="form.topbar_text_left" placeholder="e.g. Free shipping on orders over 2000 BDT" />
                  </b-form-group>
                </div>
                <div class="col-md-6">
                  <b-form-group :label="$t('Topbar_Text_Right')">
                    <b-form-input v-model="form.topbar_text_right" placeholder="e.g. Hotline: +880..." />
                  </b-form-group>
                </div>
                <div class="col-md-12">
                  <b-form-group :label="$t('Footer_Text')">
                    <b-form-textarea rows="3" v-model="form.footer_text" />
                  </b-form-group>
                </div>
              </div>

              <div class="d-flex align-items-center justify-content-between border-bottom pb-2 mt-3 mb-3">
                <h6 class="text-muted mb-0">{{ $t('Social_Links') }}</h6>
                <b-button size="sm" variant="outline-primary" @click="openSocialModal()">
                  + {{ $t('Add_Link') }}
                </b-button>
              </div>

              <div v-if="!form.social_links.length" class="text-muted small mb-2">
                {{ $t('No_items') }}
              </div>
              <div v-else class="table-responsive">
                <table class="table table-sm table-bordered">
                  <thead class="thead-light">
                    <tr>
                      <th>Platform</th>
                      <th>URL</th>
                      <th width="140" class="text-right">Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(link, i) in form.social_links" :key="'soc-'+i">
                      <td class="text-capitalize font-weight-bold">{{ link.platform }}</td>
                      <td>
                        <a :href="link.url" target="_blank" rel="noopener">{{ link.url }}</a>
                      </td>
                      <td class="text-right">
                        <b-button size="sm" variant="outline-info" class="mr-1" @click="openSocialModal(i)">Edit</b-button>
                        <b-button size="sm" variant="outline-danger" @click="form.social_links.splice(i, 1)">Delete</b-button>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>

              <!-- Navbar Menu Links Builder -->
              <div v-if="themeConfig.layout_config && themeConfig.layout_config.header" class="mt-4 pt-3 border-top">
                <div class="d-flex align-items-center justify-content-between mb-2">
                  <div>
                    <h6 class="text-muted mb-0">Navbar Menu Links</h6>
                    <small class="text-muted">Leave empty to auto-generate links from your active Categories.</small>
                  </div>
                  <b-button size="sm" variant="outline-primary" @click="addHeaderLink">
                    + Add Menu Link
                  </b-button>
                </div>

                <div v-if="!themeConfig.layout_config.header.links.length" class="text-muted small mb-3">
                  No custom menu links added. Storefront will auto-generate navigation from categories.
                </div>
                <div v-else class="table-responsive mb-3">
                  <table class="table table-sm table-bordered bg-white">
                    <thead class="thead-light">
                      <tr>
                        <th>Label</th>
                        <th>URL / Path</th>
                        <th width="90" class="text-center">External</th>
                        <th width="140" class="text-right">Actions</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="(navItem, idx) in themeConfig.layout_config.header.links" :key="'nav-'+idx">
                        <td><b-form-input size="sm" v-model="navItem.label" placeholder="e.g. New Arrivals" /></td>
                        <td><b-form-input size="sm" v-model="navItem.url" placeholder="/shop?sort=newest" /></td>
                        <td class="text-center align-middle">
                          <b-form-checkbox v-model="navItem.external" switch />
                        </td>
                        <td class="text-right align-middle">
                          <b-button size="sm" variant="light" @click="moveHeaderLink(idx, -1)" :disabled="idx===0">↑</b-button>
                          <b-button size="sm" variant="light" @click="moveHeaderLink(idx, 1)" :disabled="idx===themeConfig.layout_config.header.links.length-1">↓</b-button>
                          <b-button size="sm" variant="outline-danger" class="ml-1" @click="themeConfig.layout_config.header.links.splice(idx, 1)">×</b-button>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>

              <!-- Footer Columns, Payment Badges & Copyright -->
              <div v-if="themeConfig.layout_config && themeConfig.layout_config.footer" class="mt-4 pt-3 border-top">
                <div class="row mb-3">
                  <div class="col-md-6">
                    <b-form-group label="Payment Badges (comma-separated)">
                      <b-form-input v-model="paymentMethodsCsv" placeholder="Cash on Delivery, bKash, Nagad, VISA, Mastercard" />
                      <small class="text-muted">Displayed in the bottom-right footer bar. Leave empty to hide.</small>
                    </b-form-group>
                  </div>
                  <div class="col-md-6">
                    <b-form-group label="Custom Copyright Text">
                      <b-form-input v-model="themeConfig.layout_config.footer.copyright_text" placeholder="© {year} {site_name}. All rights reserved." />
                      <small class="text-muted">Supports <code>{year}</code> and <code>{site_name}</code>. Leave empty for default.</small>
                    </b-form-group>
                  </div>
                </div>

                <div class="d-flex align-items-center justify-content-between mb-2">
                  <div>
                    <h6 class="text-muted mb-0">Footer Link Columns</h6>
                    <small class="text-muted">Customize footer columns (up to 3 shown in Theme E). Leave empty to use default columns.</small>
                  </div>
                  <b-button size="sm" variant="outline-primary" @click="addFooterColumn">
                    + Add Column
                  </b-button>
                </div>

                <div v-if="!themeConfig.layout_config.footer.columns.length" class="text-muted small">
                  No custom footer columns added. Default Information / Shop By / Support columns will be used.
                </div>
                <div v-else class="row">
                  <div v-for="(col, cIdx) in themeConfig.layout_config.footer.columns" :key="'fcol-'+cIdx" class="col-md-4 mb-3">
                    <div class="p-3 border rounded bg-white h-100" style="border-radius: 12px !important;">
                      <div class="d-flex align-items-center justify-content-between mb-2">
                        <b-form-input size="sm" v-model="col.title" placeholder="Column Title" class="mr-2 font-weight-bold" />
                        <b-button size="sm" variant="outline-danger" @click="themeConfig.layout_config.footer.columns.splice(cIdx, 1)">×</b-button>
                      </div>
                      <div v-for="(it, iIdx) in col.items" :key="'fitem-'+cIdx+'-'+iIdx" class="d-flex align-items-center mb-1">
                        <b-form-input size="sm" v-model="it.label" placeholder="Label" class="mr-1" />
                        <b-form-input size="sm" v-model="it.url" placeholder="/pages/about-us" class="mr-1" />
                        <b-button size="sm" variant="light" @click="col.items.splice(iIdx, 1)">×</b-button>
                      </div>
                      <b-button size="sm" variant="outline-secondary" class="mt-2 btn-block" @click="addFooterColumnItem(cIdx)">
                        + Add Link
                      </b-button>
                    </div>
                  </div>
                </div>
              </div>
            </b-tab>

            <!-- ===== TAB 4: Checkout & Delivery ===== -->
            <b-tab title="Checkout & Delivery">
              <div class="row">
                <div class="col-md-4">
                  <b-form-group label="Default Delivery Charge">
                    <b-form-input type="number" step="0.01" min="0" v-model="form.shipping_default_charge" placeholder="e.g. 130" />
                    <small class="text-muted">Applied to all districts without a custom override below.</small>
                  </b-form-group>
                </div>
              </div>

              <div class="d-flex align-items-center justify-content-between border-bottom pb-2 mt-3 mb-3">
                <h6 class="text-muted mb-0">District-Specific Delivery Charges (Overrides)</h6>
                <b-button size="sm" variant="outline-primary" @click="openDistrictModal()">
                  + Add District Override
                </b-button>
              </div>

              <div v-if="!districtRows.length" class="text-muted small">
                No district overrides added. Default delivery charge will apply to all districts.
              </div>
              <div v-else class="table-responsive">
                <table class="table table-sm table-bordered">
                  <thead class="thead-light">
                    <tr>
                      <th>District</th>
                      <th>Delivery Charge</th>
                      <th width="140" class="text-right">Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(dRow, idx) in districtRows" :key="'dist-'+idx">
                      <td class="font-weight-bold">{{ dRow.district }}</td>
                      <td>{{ dRow.charge }}</td>
                      <td class="text-right">
                        <b-button size="sm" variant="outline-info" class="mr-1" @click="openDistrictModal(idx)">Edit</b-button>
                        <b-button size="sm" variant="outline-danger" @click="districtRows.splice(idx, 1)">Delete</b-button>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </b-tab>

            <!-- ===== TAB 5: Analytics & Tracking ===== -->
            <b-tab title="Analytics &amp; Tracking">
              <div class="row">
                <div class="col-md-3">
                  <b-form-group label="Meta Pixel ID">
                    <b-form-input v-model="form.meta_pixel_id" placeholder="e.g. 123456789012345" />
                    <b-form-checkbox v-model="form.meta_pixel_enabled" class="mt-2">
                      Enable Meta Pixel
                    </b-form-checkbox>
                  </b-form-group>
                </div>
                <div class="col-md-3">
                  <b-form-group label="Google Tag Manager ID">
                    <b-form-input v-model="form.gtm_id" placeholder="e.g. GTM-XXXXXXX" />
                    <b-form-checkbox v-model="form.gtm_enabled" class="mt-2">
                      Enable GTM
                    </b-form-checkbox>
                  </b-form-group>
                </div>
                <div class="col-md-3">
                  <b-form-group label="GA4 Measurement ID">
                    <b-form-input v-model="form.ga4_id" placeholder="e.g. G-XXXXXXXXXX" />
                    <b-form-checkbox v-model="form.ga4_enabled" class="mt-2">
                      Enable GA4
                    </b-form-checkbox>
                  </b-form-group>
                </div>
                <div class="col-md-3">
                  <b-form-group label="Google Site Verification">
                    <b-form-input v-model="form.google_site_verification" placeholder="Verification token" />
                    <small class="text-muted d-block mt-1">Google Search Console verification token</small>
                  </b-form-group>
                </div>
              </div>

              <div class="row mt-2">
                <div class="col-md-4">
                  <b-form-group label="Conversions API access token">
                    <b-form-input v-model="form.meta_capi_token" placeholder="Paste token" />
                    <b-form-input v-model="form.meta_capi_test_code" class="mt-2" placeholder="Test event code (optional, e.g. TEST12345)" />
                    <b-form-checkbox v-model="form.meta_capi_enabled" class="mt-2">
                      Send server-side Purchase events (CAPI)
                    </b-form-checkbox>
                  </b-form-group>
                </div>
              </div>

              <!-- Collapsible: E-commerce Events Dispatched by Storefront -->
              <b-card no-body class="mb-3 mt-2 border">
                <b-card-header header-tag="header" class="p-2 bg-light d-flex align-items-center justify-content-between" role="button" v-b-toggle.collapse-ecom-events>
                  <span class="font-weight-bold text-dark">
                    <lucide-icon name="zap" class="mr-1 text-warning" /> E-commerce Events Dispatched by Storefront
                  </span>
                  <lucide-icon name="chevron-down" />
                </b-card-header>
                <b-collapse id="collapse-ecom-events" visible>
                  <b-card-body>
                    <p class="text-muted small mb-3">
                      When enabled, the Storefront automatically triggers standard e-commerce events across your configured tracking tools. Use these event names in your Meta Events Manager or GTM Triggers:
                    </p>
                    <div class="table-responsive">
                      <table class="table table-sm table-bordered mb-0">
                        <thead class="thead-light">
                          <tr>
                            <th>User Action</th>
                            <th>Meta Pixel Event (<code>fbq</code>)</th>
                            <th>GTM DataLayer Event</th>
                            <th>Payload Data Included</th>
                          </tr>
                        </thead>
                        <tbody>
                          <tr>
                            <td>Page Navigation</td>
                            <td><code>fbq('track', 'PageView')</code></td>
                            <td><code>event: 'page_view'</code></td>
                            <td><code>page_location, page_title, page_path</code></td>
                          </tr>
                          <tr>
                            <td>View Product Detail</td>
                            <td><code>fbq('track', 'ViewContent')</code></td>
                            <td><code>event: 'view_item'</code></td>
                            <td><code>content_ids, content_name, value, currency, items</code></td>
                          </tr>
                          <tr>
                            <td>Add Item to Cart</td>
                            <td><code>fbq('track', 'AddToCart')</code></td>
                            <td><code>event: 'add_to_cart'</code></td>
                            <td><code>content_ids, content_name, value, quantity, items</code></td>
                          </tr>
                          <tr>
                            <td>Begin Checkout</td>
                            <td><code>fbq('track', 'InitiateCheckout')</code></td>
                            <td><code>event: 'begin_checkout'</code></td>
                            <td><code>content_ids, value, currency, num_items, items</code></td>
                          </tr>
                          <tr>
                            <td>Order Placed (Purchase)</td>
                            <td>
                              <code>fbq('track', 'Purchase', data, {eventID})</code>
                              <div class="text-muted small mt-1">
                                Plus a server event (Conversions API) with the same event ID when CAPI is enabled, so Meta counts each order once.
                              </div>
                            </td>
                            <td><code>event: 'purchase'</code></td>
                            <td><code>transaction_id, value, currency, shipping, discount, items</code></td>
                          </tr>
                          <tr>
                            <td>Payment Method Chosen</td>
                            <td><code>fbq('track', 'AddPaymentInfo')</code></td>
                            <td><code>event: 'add_payment_info'</code></td>
                            <td><code>content_ids, value, currency</code></td>
                          </tr>
                        </tbody>
                      </table>
                    </div>
                  </b-card-body>
                </b-collapse>
              </b-card>

              <!-- Collapsible: Injected Script Tags & GTM Custom Trigger Samples -->
              <b-card no-body class="mb-3 border">
                <b-card-header header-tag="header" class="p-2 bg-light d-flex align-items-center justify-content-between" role="button" v-b-toggle.collapse-script-samples>
                  <span class="font-weight-bold text-dark">
                    <lucide-icon name="code" class="mr-1 text-info" /> Injected Script Tags &amp; GTM Custom Trigger Samples
                  </span>
                  <lucide-icon name="chevron-down" />
                </b-card-header>
                <b-collapse id="collapse-script-samples">
                  <b-card-body>
                    <p class="text-muted small mb-2">
                      These tags are automatically injected into the SmartWebUI storefront head when enabled:
                    </p>
                    <pre class="bg-light p-3 rounded small mb-0"><code>&lt;!-- Meta Pixel --&gt;
fbq('init', '{{ form.meta_pixel_id || 'YOUR_PIXEL_ID' }}');
fbq('track', 'PageView');

&lt;!-- Google Tag Manager --&gt;
GTM Container: {{ form.gtm_id || 'GTM-XXXXXXX' }}

&lt;!-- Google Analytics 4 --&gt;
gtag('config', '{{ form.ga4_id || 'G-XXXXXXXXXX' }}');

&lt;!-- Google Site Verification --&gt;
&lt;meta name="google-site-verification" content="{{ form.google_site_verification || 'YOUR_TOKEN' }}" /&gt;</code></pre>
                  </b-card-body>
                </b-collapse>
              </b-card>

              <h6 class="text-muted border-bottom pb-2 mt-4 mb-3">SEO Meta</h6>
              <div class="row">
                <div class="col-md-12">
                  <b-form-group :label="$t('SEO_Title')">
                    <b-form-input v-model="form.seo_meta_title" />
                  </b-form-group>
                </div>
                <div class="col-md-12">
                  <b-form-group :label="$t('SEO_Description')">
                    <b-form-textarea rows="2" v-model="form.seo_meta_description" />
                  </b-form-group>
                </div>
              </div>
            </b-tab>

            <!-- ===== TAB 6: Contact & WhatsApp ===== -->
            <b-tab title="Contact & WhatsApp">
              <div class="row">
                <div class="col-md-4">
                  <b-form-group :label="$t('Contact_Email')">
                    <b-form-input v-model="form.contact_email" />
                  </b-form-group>
                </div>
                <div class="col-md-4">
                  <b-form-group :label="$t('Contact_Phone')">
                    <b-form-input v-model="form.contact_phone" />
                  </b-form-group>
                </div>
                <div class="col-md-4">
                  <b-form-group :label="$t('Contact_Address')">
                    <b-form-input v-model="form.contact_address" />
                  </b-form-group>
                </div>
                <div class="col-md-4">
                  <b-form-group label="Contact Hours">
                    <b-form-input v-model="form.contact_hours" placeholder="e.g. Sat-Thu 9am - 9pm" />
                  </b-form-group>
                </div>
                <div class="col-md-4">
                  <b-form-group label="WhatsApp Default Message">
                    <b-form-input v-model="form.whatsapp_message" placeholder="e.g. Hello, I want to order" />
                  </b-form-group>
                </div>
                <div class="col-md-4">
                  <b-form-group label="Contact Map / Google Maps URL">
                    <b-form-input v-model="form.contact_map_url" placeholder="https://maps.google.com/..." />
                  </b-form-group>
                </div>
              </div>
            </b-tab>
          </b-tabs>
        </b-card>

        <!-- Sticky Save Bar -->
        <div class="savebar shadow-sm mt-3">
          <div class="d-flex align-items-center justify-content-between">
            <small class="text-muted">{{ $t('Unsaved_changes_may_be_lost') }}</small>
            <b-button :disabled="saving" type="submit" variant="primary">
              <span v-if="saving" class="spinner-border spinner-border-sm mr-2" />
              <lucide-icon v-else name="check" /> {{ $t('Save') }}
            </b-button>
          </div>
        </div>
      </b-form>
    </div>

    <!-- ===== Create / Edit Modals ===== -->
    <b-modal id="social-link-modal" :title="socialEditIdx === null ? 'Add Social Link' : 'Edit Social Link'" @ok="saveSocialModal">
      <b-form-group label="Platform">
        <b-form-input v-model.trim="socialDraft.platform" placeholder="e.g. facebook, instagram, youtube" />
      </b-form-group>
      <b-form-group label="URL">
        <b-form-input v-model.trim="socialDraft.url" placeholder="https://..." />
      </b-form-group>
    </b-modal>

    <b-modal id="district-modal" :title="districtEditIdx === null ? 'Add District Override' : 'Edit District Override'" @ok="saveDistrictModal">
      <b-form-group label="District Name">
        <b-form-input v-model.trim="districtDraft.district" placeholder="e.g. Dhaka" />
      </b-form-group>
      <b-form-group label="Delivery Charge">
        <b-form-input type="number" step="0.01" min="0" v-model.number="districtDraft.charge" placeholder="e.g. 80" />
      </b-form-group>
    </b-modal>

    <!-- ===== View / Summary Right Sidebar ===== -->
    <b-sidebar id="settings-summary-sidebar" title="Store Settings Summary" right shadow backdrop width="420px">
      <div class="p-3">
        <h6 class="text-muted text-uppercase small mb-2">Storefront Status</h6>
        <ul class="list-group mb-3">
          <li class="list-group-item d-flex justify-content-between">
            <span>Store Name</span>
            <strong>{{ form.store_name || '-' }}</strong>
          </li>
          <li class="list-group-item d-flex justify-content-between">
            <span>Online Store</span>
            <b-badge :variant="form.enabled ? 'success' : 'secondary'">{{ form.enabled ? 'Enabled' : 'Disabled' }}</b-badge>
          </li>
          <li class="list-group-item d-flex justify-content-between">
            <span>Active Theme (Super Admin)</span>
            <b-badge variant="info">{{ form.active_theme || 'default' }}</b-badge>
          </li>
        </ul>

        <h6 class="text-muted text-uppercase small mb-2">Delivery & Tracking</h6>
        <ul class="list-group mb-3">
          <li class="list-group-item d-flex justify-content-between">
            <span>Default Delivery</span>
            <strong>{{ form.shipping_default_charge || 0 }}</strong>
          </li>
          <li class="list-group-item d-flex justify-content-between">
            <span>District Overrides</span>
            <strong>{{ districtRows.length }}</strong>
          </li>
          <li class="list-group-item d-flex justify-content-between">
            <span>Meta Pixel ID</span>
            <code>{{ form.meta_pixel_id || 'Not set' }}</code>
          </li>
          <li class="list-group-item d-flex justify-content-between">
            <span>Meta CAPI</span>
            <b-badge :variant="form.meta_capi_token ? 'success' : 'light'">
              {{ form.meta_capi_token ? 'Configured' : 'Not set' }}
            </b-badge>
          </li>
          <li class="list-group-item d-flex justify-content-between">
            <span>GTM / GA4</span>
            <span>{{ form.gtm_id || '-' }} / {{ form.ga4_id || '-' }}</span>
          </li>
        </ul>

        <h6 class="text-muted text-uppercase small mb-2">Contact</h6>
        <ul class="list-group">
          <li class="list-group-item">
            <small class="text-muted d-block">Phone</small>
            <strong>{{ form.contact_phone || '-' }}</strong>
          </li>
          <li class="list-group-item">
            <small class="text-muted d-block">Email</small>
            <strong>{{ form.contact_email || '-' }}</strong>
          </li>
          <li class="list-group-item">
            <small class="text-muted d-block">Hours</small>
            <strong>{{ form.contact_hours || '-' }}</strong>
          </li>
        </ul>
      </div>
    </b-sidebar>
  </div>
</template>

<script>
export default {
  metaInfo: {
    title: "Store Settings"
  },
  data() {
    return {
      isLoading: true,
      saving: false,
      settings: {},
      collections: [],
      homeRows: [],
      warehouses: [],
      currencies: [],
      categories: [],
      pendingCustomersCount: 0,

      socialEditIdx: null,
      socialDraft: { platform: '', url: '' },
      districtEditIdx: null,
      districtDraft: { district: '', charge: 0 },

      form: {
        enabled: true,
        registration_enabled: true,
        require_invite_code: false,
        require_admin_approval: false,
        store_name: '',
        primary_color: '#6c5ce7',
        secondary_color: '#00c2ff',
        font_family: 'Arial, sans-serif',
        language: 'en',
        default_warehouse_id: '',
        default_currency_id: '',
        contact_email: '',
        contact_phone: '',
        contact_address: '',
        hero_title: '',
        hero_subtitle: '',
        seo_meta_title: '',
        seo_meta_description: '',
        meta_pixel_id: '',
        meta_pixel_enabled: true,
        gtm_id: '',
        gtm_enabled: true,
        ga4_id: '',
        ga4_enabled: true,
        meta_capi_token: '',
        meta_capi_test_code: '',
        meta_capi_enabled: true,
        google_site_verification: '',
        shipping_default_charge: 0,
        shipping_district_charges: {},
        whatsapp_message: '',
        contact_hours: '',
        contact_map_url: '',
        topbar_text_left: '',
        topbar_text_right: '',
        footer_text: '',
        homepage_lineup: [],
        homepage_layout: 'default',
        active_theme: 'default',
        allow_overselling: true,
        hide_out_of_stock: false,
        hide_prices_for_guests: false,
        show_stock: true,
        menus: { header: [], footer_shop: [], footer_support: [] },
        social_links: [],
        custom_css: '',
        custom_js: '',
        store_slug: 'online_store',
      },
      districtRows: [],
      files: {},
      fontOptions: [
        { value: 'Hind Siliguri', text: 'Hind Siliguri' },
        { value: 'Noto Sans Bengali', text: 'Noto Sans Bengali' },
        { value: 'Inter', text: 'Inter' },
        { value: 'Montserrat', text: 'Montserrat' },
        { value: 'Poppins', text: 'Poppins' },
        { value: 'Roboto', text: 'Roboto' },
        { value: 'Arial, sans-serif', text: 'Arial' },
      ],
      paletteTokens: [
        { key: 'page', label: 'Page', hint: 'Main background' },
        { key: 'surface', label: 'Surface', hint: 'Cards & panels' },
        { key: 'surface_soft', label: 'Soft surface', hint: 'Subtle boxes' },
        { key: 'ink', label: 'Text', hint: 'Primary text' },
        { key: 'muted', label: 'Muted text', hint: 'Secondary labels' },
        { key: 'line', label: 'Border', hint: 'Dividers & borders' },
        { key: 'primary', label: 'Primary accent', hint: 'Buttons & links' },
        { key: 'primary_ink', label: 'Primary ink', hint: 'Text on primary' },
        { key: 'secondary', label: 'Secondary', hint: 'Footer / secondary' },
        { key: 'secondary_ink', label: 'Secondary ink', hint: 'Text on secondary' },
        { key: 'nav', label: 'Navigation', hint: 'Main menu bar' },
        { key: 'nav_ink', label: 'Navigation ink', hint: 'Menu bar text' },
      ],
      themeConfig: {
        theme_key: 'theme-a',
        theme_name: 'Organic & Natural (Theme A)',
        font_family: 'Inter, sans-serif',
        logo_url: '',
        favicon_url: '',
        palette: {
          page: '#f4f3ef',
          surface: '#ffffff',
          surface_soft: '#efeee9',
          ink: '#202722',
          muted: '#6d746f',
          line: '#e2e1dc',
          primary: '#b64d06',
          primary_ink: '#ffffff',
          secondary: '#153d32',
          secondary_ink: '#ffffff',
          nav: '#153d32',
          nav_ink: '#ffffff',
        },
        default_palette: {
          page: '#f4f3ef',
          surface: '#ffffff',
          surface_soft: '#efeee9',
          ink: '#202722',
          muted: '#6d746f',
          line: '#e2e1dc',
          primary: '#b64d06',
          primary_ink: '#ffffff',
          secondary: '#153d32',
          secondary_ink: '#ffffff',
          nav: '#153d32',
          nav_ink: '#ffffff',
        },
        layout_config: {},
      },
    }
  },
  computed: {
    warehouseOptions() {
      var arr = Array.isArray(this.warehouses) ? this.warehouses : []
      return arr.map(function (w) {
        return { label: w.name, value: Number(w.id) }
      })
    },
    heroStyle: {
      get() {
        const home = this.themeConfig && this.themeConfig.layout_config && this.themeConfig.layout_config.home
        const val = home && home.hero_style ? home.hero_style : 'bento'
        return val === 'slider_split' ? 'slider_split' : 'bento'
      },
      set(val) {
        const normalized = val === 'slider_split' ? 'slider_split' : 'bento'
        this.ensureCmsLayoutDefaults()
        this.$set(this.themeConfig.layout_config.home, 'hero_style', normalized)
      },
    },
    productCardStyleOptions() {
      return [
        {
          value: 'auto',
          label: 'Theme Default',
          description: 'Use the native product card design of the active theme.',
          cardBoxStyle: 'padding: 6px; border-radius: 10px; border: 1.5px dashed var(--primary-color, #4f46e5);',
          imageBoxStyle: 'height: 62px; border-radius: 6px; background: var(--app-surface-2, #f3f4f6);',
          badgeText: 'AUTO',
          badgeStyle: 'border-radius: 999px; background: var(--primary-color-soft, rgba(79,70,229,0.14)); color: var(--primary-color, #4f46e5);',
          bodyAlign: 'left',
          buttonLabel: 'Follows Active Theme',
          buttonStyle: 'border-radius: 6px; background: var(--app-surface-2, #f3f4f6); color: var(--app-muted, #6b7280); border: 1px solid var(--app-border, #e5e7eb);',
        },
        {
          value: 'theme-a',
          label: 'Theme A — Organic',
          description: 'Warm organic card with soft rounded corners and earthy badges.',
          cardBoxStyle: 'padding: 6px; border-radius: 10px; border: 1px solid var(--app-border, #e5e7eb);',
          imageBoxStyle: 'height: 62px; border-radius: 6px; background: var(--app-surface-2, #f5f3ee);',
          badgeText: '-15%',
          badgeStyle: 'border-radius: 6px; background: var(--primary-color, #b64d06); color: #ffffff;',
          bodyAlign: 'left',
          buttonLabel: 'Add to Cart',
          buttonStyle: 'border-radius: 6px; background: var(--primary-color, #b64d06); color: #ffffff;',
        },
        {
          value: 'theme-b',
          label: 'Theme B — Grocery',
          description: 'Fresh grocery card with quick-add button and discount pills.',
          cardBoxStyle: 'padding: 6px; border-radius: 12px; border: 1px solid var(--app-border, #dcebe0);',
          imageBoxStyle: 'height: 62px; border-radius: 8px; background: var(--app-surface-2, #eef8f1);',
          badgeText: '-15%',
          badgeStyle: 'border-radius: 999px; background: var(--secondary-color, #ffc20e); color: var(--app-text, #111827);',
          bodyAlign: 'left',
          buttonLabel: 'Add to Cart',
          buttonStyle: 'border-radius: 999px; background: var(--primary-color, #087744); color: #ffffff;',
        },
        {
          value: 'theme-c',
          label: 'Theme C — Tech',
          description: 'High-contrast electronics card with crisp borders and specs.',
          cardBoxStyle: 'padding: 6px; border-radius: 4px; border: 1px solid var(--app-border, #d1d5db);',
          imageBoxStyle: 'height: 62px; border-radius: 2px; background: var(--app-surface-2, #f3f4f6);',
          badgeText: '-15%',
          badgeStyle: 'border-radius: 2px; background: var(--primary-color, #ef4a23); color: #ffffff;',
          bodyAlign: 'left',
          buttonLabel: 'Add to Cart',
          buttonStyle: 'border-radius: 3px; background: var(--primary-color, #ef4a23); color: #ffffff;',
        },
        {
          value: 'theme-d',
          label: 'Theme D — Luxury',
          description: 'Minimalist gallery card with black & gold luxury accents.',
          cardBoxStyle: 'padding: 4px; border-radius: 0; border: 1px solid transparent;',
          imageBoxStyle: 'height: 76px; border-radius: 0; background: var(--app-surface-2, #f5f5f5);',
          badgeText: 'SAVE',
          badgeStyle: 'border-radius: 0; background: #dc2626; color: #ffffff;',
          bodyAlign: 'center',
          buttonLabel: '',
          buttonStyle: '',
        },
        {
          value: 'theme-e',
          label: 'Theme E — Editorial',
          description: 'Full-bleed editorial portrait card with subtle hover actions.',
          cardBoxStyle: 'padding: 4px; border-radius: 8px; border: 1px solid transparent;',
          imageBoxStyle: 'height: 82px; border-radius: 8px; background: var(--app-surface-2, #f5f5f5);',
          badgeText: '-15%',
          badgeStyle: 'border-radius: 999px; background: var(--primary-color, #1d1d1f); color: #ffffff;',
          bodyAlign: 'split',
          buttonLabel: '',
          buttonStyle: '',
        },
      ]
    },
    productCardStyle: {
      get() {
        const home = this.themeConfig && this.themeConfig.layout_config && this.themeConfig.layout_config.home
        const val = home && home.product_card_style ? home.product_card_style : 'auto'
        const valid = ['auto', 'theme-a', 'theme-b', 'theme-c', 'theme-d', 'theme-e']
        return valid.includes(val) ? val : 'auto'
      },
      set(val) {
        const valid = ['auto', 'theme-a', 'theme-b', 'theme-c', 'theme-d', 'theme-e']
        const normalized = valid.includes(val) ? val : 'auto'
        this.ensureCmsLayoutDefaults()
        this.$set(this.themeConfig.layout_config.home, 'product_card_style', normalized)
      },
    },
    pageLayoutsMap() {
      const cfg = (this.themeConfig && this.themeConfig.layout_config) || {}
      const out = {}
      Object.keys(cfg).forEach(k => {
        if (k !== 'header' && k !== 'footer' && cfg[k] && typeof cfg[k] === 'object' && Array.isArray(cfg[k].sections)) {
          out[k] = cfg[k]
        }
      })
      return out
    },
    paymentMethodsCsv: {
      get() {
        const f = this.themeConfig && this.themeConfig.layout_config && this.themeConfig.layout_config.footer
        const arr = f && Array.isArray(f.payment_methods) ? f.payment_methods : []
        return arr.join(', ')
      },
      set(val) {
        this.ensureCmsLayoutDefaults()
        const arr = String(val || '').split(',').map(s => s.trim()).filter(Boolean)
        this.$set(this.themeConfig.layout_config.footer, 'payment_methods', arr)
      },
    },
  },
  mounted() {
    this.fetch()
  },
  methods: {
    makeToast(variant, msg, title) {
      this.$root.$bvToast?.toast(msg, { title, variant, solid: true })
    },
    asset(p) {
      if (!p) return ''
      if (p.startsWith('images/')) return `/${p}`
      if (p.startsWith('/')) return p
      return `/storage/${p}`
    },
    pick(key, e) {
      const file = e && e.target && e.target.files ? e.target.files[0] : null
      this.files[key] = file
      if (file && typeof URL !== 'undefined') {
        if (key === 'theme_logo') {
          this.themeConfig.logo_url = URL.createObjectURL(file)
        } else if (key === 'theme_favicon') {
          this.themeConfig.favicon_url = URL.createObjectURL(file)
        }
      }
    },
    resetThemePalette() {
      if (this.themeConfig && this.themeConfig.default_palette) {
        this.themeConfig.palette = Object.assign({}, this.themeConfig.default_palette)
        this.makeToast('info', 'Theme colors reset to default. Click Save to apply.', 'Theme Config')
      }
    },
    updateLayoutSections(pageKey, csv) {
      if (!this.themeConfig.layout_config || !this.themeConfig.layout_config[pageKey]) return
      const sections = String(csv || '')
        .split(',')
        .map(s => s.trim())
        .filter(Boolean)
      this.$set(this.themeConfig.layout_config[pageKey], 'sections', sections)
    },
    ensureCmsLayoutDefaults() {
      if (!this.themeConfig.layout_config || typeof this.themeConfig.layout_config !== 'object') {
        this.$set(this.themeConfig, 'layout_config', {})
      }
      const lc = this.themeConfig.layout_config
      if (!lc.home || typeof lc.home !== 'object') {
        this.$set(lc, 'home', {
          template_id: `${this.themeConfig.theme_key || 'theme-e'}.home`,
          hero_style: 'bento',
          product_card_style: 'auto',
          sections: ['hero', 'featured-categories', 'featured-products', 'deals', 'category-shelves', 'brands'],
        })
      }
      if (lc.home.product_card_style === undefined) this.$set(lc.home, 'product_card_style', 'auto')
      if (lc.home.show_hero === undefined) this.$set(lc.home, 'show_hero', true)
      if (lc.home.show_categories === undefined) this.$set(lc.home, 'show_categories', true)
      if (!Array.isArray(lc.home.category_ids)) this.$set(lc.home, 'category_ids', [])
      if (lc.home.show_brands === undefined) this.$set(lc.home, 'show_brands', true)
      if (lc.home.brands_eyebrow === undefined) this.$set(lc.home, 'brands_eyebrow', 'Curated Houses')
      if (lc.home.brands_title === undefined) this.$set(lc.home, 'brands_title', 'Our Brands')
      if (lc.home.brands_cta_label === undefined) this.$set(lc.home, 'brands_cta_label', 'Explore All')
      if (lc.home.brands_cta_url === undefined) this.$set(lc.home, 'brands_cta_url', '/shop')
      if (lc.home.brands_tagline === undefined) this.$set(lc.home, 'brands_tagline', 'Official Collection')

      if (!lc.header || typeof lc.header !== 'object') {
        this.$set(lc, 'header', { links: [] })
      }
      if (!Array.isArray(lc.header.links)) {
        this.$set(lc.header, 'links', [])
      }

      if (!lc.footer || typeof lc.footer !== 'object') {
        this.$set(lc, 'footer', {
          columns: [],
          payment_methods: ['Cash on Delivery', 'bKash', 'Nagad', 'VISA', 'Mastercard'],
          copyright_text: '',
        })
      }
      if (!Array.isArray(lc.footer.columns)) {
        this.$set(lc.footer, 'columns', [])
      }
      if (!Array.isArray(lc.footer.payment_methods)) {
        this.$set(lc.footer, 'payment_methods', ['Cash on Delivery', 'bKash', 'Nagad', 'VISA', 'Mastercard'])
      }
      if (lc.footer.copyright_text === undefined) {
        this.$set(lc.footer, 'copyright_text', '')
      }
    },
    addHeaderLink() {
      this.ensureCmsLayoutDefaults()
      this.themeConfig.layout_config.header.links.push({ label: '', url: '/shop', external: false })
    },
    moveHeaderLink(idx, dir) {
      const arr = this.themeConfig.layout_config.header.links
      const target = idx + dir
      if (target < 0 || target >= arr.length) return
      const item = arr.splice(idx, 1)[0]
      arr.splice(target, 0, item)
    },
    addFooterColumn() {
      this.ensureCmsLayoutDefaults()
      this.themeConfig.layout_config.footer.columns.push({
        title: 'New Column',
        items: [{ label: 'Shop All', url: '/shop' }],
      })
    },
    addFooterColumnItem(colIdx) {
      const col = this.themeConfig.layout_config.footer.columns[colIdx]
      if (!col) return
      if (!Array.isArray(col.items)) this.$set(col, 'items', [])
      col.items.push({ label: '', url: '/' })
    },

    openSocialModal(idx = null) {
      this.socialEditIdx = idx
      if (idx !== null && this.form.social_links[idx]) {
        this.socialDraft = Object.assign({}, this.form.social_links[idx])
      } else {
        this.socialDraft = { platform: '', url: '' }
      }
      this.$bvModal.show('social-link-modal')
    },
    saveSocialModal(bvModalEvt) {
      if (!this.socialDraft.platform || !this.socialDraft.url) {
        bvModalEvt.preventDefault()
        this.makeToast('warning', 'Platform and URL are required.', 'Validation')
        return
      }
      const item = { platform: this.socialDraft.platform, url: this.socialDraft.url }
      if (this.socialEditIdx === null) {
        this.form.social_links.push(item)
      } else {
        this.$set(this.form.social_links, this.socialEditIdx, item)
      }
    },

    openDistrictModal(idx = null) {
      this.districtEditIdx = idx
      if (idx !== null && this.districtRows[idx]) {
        this.districtDraft = Object.assign({}, this.districtRows[idx])
      } else {
        this.districtDraft = { district: '', charge: 0 }
      }
      this.$bvModal.show('district-modal')
    },
    saveDistrictModal(bvModalEvt) {
      if (!this.districtDraft.district) {
        bvModalEvt.preventDefault()
        this.makeToast('warning', 'District name is required.', 'Validation')
        return
      }
      const item = { district: this.districtDraft.district, charge: Number(this.districtDraft.charge || 0) }
      if (this.districtEditIdx === null) {
        this.districtRows.push(item)
      } else {
        this.$set(this.districtRows, this.districtEditIdx, item)
      }
    },

    badgeVariant(kind) {
      if (kind === 'collection') return 'info'
      if (kind === 'hero') return 'primary'
      if (kind === 'newsletter') return 'success'
      return 'light'
    },
    labelFor(kind) {
      if (kind === 'collection') return this.$t('Collection')
      if (kind === 'hero') return this.$t('Hero')
      if (kind === 'newsletter') return this.$t('Newsletter')
      return kind
    },
    move(idx, dir) {
      const j = idx + dir
      if (j < 0 || j >= this.homeRows.length) return
      const a = this.homeRows
      const [item] = a.splice(idx, 1)
      a.splice(j, 0, item)
    },

    tryParseJson(v) {
      if (!v || typeof v !== 'string') return null
      try { return JSON.parse(v) } catch { return null }
    },
    normalizeBool(v) {
      if (typeof v === 'boolean') return v
      return v === 1 || v === '1' || v === 'true' || v === 'on'
    },
    normalizeMenus(v) {
      const x = (typeof v === 'string') ? this.tryParseJson(v) : v
      if (!x || typeof x !== 'object' || Array.isArray(x)) {
        return { header: [], footer_shop: [], footer_support: [] }
      }
      return {
        header: Array.isArray(x.header) ? x.header : [],
        footer_shop: Array.isArray(x.footer_shop) ? x.footer_shop : [],
        footer_support: Array.isArray(x.footer_support) ? x.footer_support : [],
      }
    },
    normalizeSocialLinks(v) {
      const x = (typeof v === 'string') ? this.tryParseJson(v) : v
      if (!x) return []
      if (Array.isArray(x)) return x.map(o => ({ platform: o.platform || '', url: o.url || '' }))
      if (typeof x === 'object') return Object.entries(x).map(([platform, url]) => ({ platform, url }))
      return []
    },
    normalizeCollectionsArray(cols) {
      return (cols || []).map(c => ({
        id: c.id ?? null,
        key: `collection:${String(c.slug || c.handle || '').trim()}`,
        kind: 'collection',
        slug: String(c.slug || c.handle || '').trim(),
        title: c.title || c.slug || this.$t('Untitled'),
        products_count: c.products_count ?? null,
        limit: Number(c.limit ?? 8),
        is_active: this.normalizeBool(c.is_active ?? false),
        sort_order: Number(c.sort_order ?? 9999),
      })).filter(c => !!c.slug)
    },

    buildHomeRows() {
      const rows = []
      const lineup = Array.isArray(this.form.homepage_lineup) ? this.form.homepage_lineup : []
      const heroConfigured = !!(this.form.hero_title || this.settings.hero_image_path)
      const heroRow = {
        key: 'hero',
        kind: 'hero',
        title: this.form.hero_title || this.$t('Hero'),
        active: false,
        warning: !heroConfigured
      }
      const newsletterRow = {
        key: 'newsletter',
        kind: 'newsletter',
        title: this.$t('Newsletter'),
        active: false,
        warning: false
      }
      const collectionBySlug = new Map(this.collections.map(c => [c.slug, c]))
      const used = new Set()

      if (lineup.length) {
        lineup.forEach(item => {
          if (!item || !item.type) return
          if (item.type === 'hero') { rows.push({ ...heroRow, active: true }); used.add('hero') }
          else if (item.type === 'newsletter') { rows.push({ ...newsletterRow, active: true }); used.add('newsletter') }
          else if (item.type === 'collection' && item.slug) {
            const c = collectionBySlug.get(String(item.slug))
            if (c) { rows.push({ ...c, key: `collection:${c.slug}`, kind: 'collection', active: true }); used.add(`collection:${c.slug}`) }
          }
        })
        if (!used.has('hero')) rows.push(heroRow)
        if (!used.has('newsletter')) rows.push(newsletterRow)
        this.collections
          .filter(c => !used.has(`collection:${c.slug}`))
          .sort((a, b) => (a.sort_order - b.sort_order) || a.title.localeCompare(b.title))
          .forEach(c => rows.push({ ...c, key: `collection:${c.slug}`, kind: 'collection', active: this.normalizeBool(c.is_active) }))
      } else {
        rows.push({ ...heroRow, active: false })
        this.collections
          .slice()
          .sort((a, b) => (a.sort_order - b.sort_order) || a.title.localeCompare(b.title))
          .forEach(c => rows.push({ ...c, key: `collection:${c.slug}`, kind: 'collection', active: this.normalizeBool(c.is_active) }))
        rows.push({ ...newsletterRow, active: false })
      }

      this.homeRows = rows
    },

    async fetch() {
      try {
        this.isLoading = true
        const resp = await axios.get('/admin/store/settings')
        const payload = (resp && resp.data) ? resp.data : {}
        const settings = (payload && payload.settings) ? payload.settings : payload
        const warehouses = Array.isArray(payload && payload.warehouses) ? payload.warehouses : []
        const currencies = Array.isArray(payload && payload.currencies) ? payload.currencies : []

        this.settings = settings || {}
        this.warehouses = warehouses
        this.currencies = currencies
        this.categories = Array.isArray(payload && payload.categories) ? payload.categories : []
        this.pendingCustomersCount = (payload && payload.pending_customers_count) || 0

        var merged = Object.assign({}, this.form, settings)
        merged.enabled = this.normalizeBool(settings && settings.enabled)
        merged.registration_enabled = this.normalizeBool(settings && (settings.registration_enabled ?? true))
        merged.require_invite_code = this.normalizeBool(settings && (settings.require_invite_code ?? false))
        merged.require_admin_approval = this.normalizeBool(settings && (settings.require_admin_approval ?? false))
        merged.menus = this.normalizeMenus(settings && settings.menus)
        merged.social_links = this.normalizeSocialLinks(settings && settings.social_links)
        merged.store_slug = (settings && settings.store_slug) ? settings.store_slug : this.form.store_slug

        var lineupRaw = settings && settings.homepage_lineup
        merged.homepage_lineup = Array.isArray(lineupRaw)
          ? lineupRaw
          : (this.tryParseJson(lineupRaw) || [])

        merged.homepage_layout = 'default'
        merged.active_theme = (settings && settings.active_theme) ? settings.active_theme : 'default'
        merged.allow_overselling = this.normalizeBool(settings && settings.allow_overselling)
        merged.hide_out_of_stock = this.normalizeBool(settings && settings.hide_out_of_stock)
        merged.hide_prices_for_guests = this.normalizeBool(settings && settings.hide_prices_for_guests)
        merged.show_stock = this.normalizeBool(settings && (settings.show_stock ?? true))
        merged.meta_pixel_enabled = this.normalizeBool(settings && (settings.meta_pixel_enabled ?? true))
        merged.gtm_enabled = this.normalizeBool(settings && (settings.gtm_enabled ?? true))
        merged.ga4_enabled = this.normalizeBool(settings && (settings.ga4_enabled ?? true))
        merged.meta_capi_enabled = this.normalizeBool(settings && (settings.meta_capi_enabled ?? true))

        if (merged.default_warehouse_id != null) {
          merged.default_warehouse_id = Number(merged.default_warehouse_id)
        } else if (this.warehouses.length) {
          merged.default_warehouse_id = Number(this.warehouses[0].id)
        } else {
          merged.default_warehouse_id = null
        }

        if (merged.default_currency_id != null) {
          merged.default_currency_id = Number(merged.default_currency_id)
        } else if (this.currencies.length) {
          merged.default_currency_id = Number(this.currencies[0].id)
        } else {
          merged.default_currency_id = null
        }

        this.form = merged

        if (payload && payload.theme_config) {
          var tc = payload.theme_config
          this.themeConfig = {
            theme_key: tc.theme_key || merged.active_theme || 'theme-a',
            theme_name: tc.theme_name || 'Active Theme Configuration',
            font_family: tc.font_family || 'Inter, sans-serif',
            logo_url: tc.logo_url || '',
            favicon_url: tc.favicon_url || '',
            palette: Object.assign({}, this.themeConfig.default_palette, tc.palette || {}),
            default_palette: Object.assign({}, this.themeConfig.default_palette, tc.default_palette || {}),
            layout_config: tc.layout_config || {},
          }
        }
        this.ensureCmsLayoutDefaults()

        var distRaw = settings && settings.shipping_district_charges
        if (typeof distRaw === 'string') {
          distRaw = this.tryParseJson(distRaw) || {}
        }
        var dRows = []
        if (distRaw && typeof distRaw === 'object' && !Array.isArray(distRaw)) {
          for (var dk in distRaw) {
            if (Object.prototype.hasOwnProperty.call(distRaw, dk)) {
              dRows.push({ district: dk, charge: Number(distRaw[dk] || 0) })
            }
          }
        }
        this.districtRows = dRows

        var cols = []
        var dataCollections = settings && settings.collections
        if (Array.isArray(dataCollections) && dataCollections.length) {
          cols = dataCollections
        } else {
          try {
            const res = await axios.get('/admin/store/collections?include_counts=1')
            cols = Array.isArray(res && res.data) ? res.data : []
          } catch (e) { cols = [] }
        }
        this.collections = this.normalizeCollectionsArray(cols)
        this.buildHomeRows()
      } catch (e) {
        this.makeToast('danger', this.$t('InvalidData'), this.$t('Failed'))
      } finally {
        this.isLoading = false
      }
    },

    async save() {
      this.saving = true
      try {
        var lineup = []
        for (var i = 0; i < this.homeRows.length; i++) {
          var r = this.homeRows[i]
          if (!r || !r.active) continue
          if (r.kind === 'hero') {
            lineup.push({ type: 'hero' })
          } else if (r.kind === 'newsletter') {
            lineup.push({ type: 'newsletter' })
          } else if (r.kind === 'collection') {
            lineup.push({
              type: 'collection',
              slug: r.slug,
              limit: r.limit ? Number(r.limit) : 8,
              layout: 'grid',
              title_override: ''
            })
          }
        }
        this.form.homepage_lineup = lineup

        if (this.form.default_warehouse_id != null && this.form.default_warehouse_id !== '') {
          this.form.default_warehouse_id = Number(this.form.default_warehouse_id)
        } else {
          this.form.default_warehouse_id = null
        }

        if (this.form.default_currency_id != null && this.form.default_currency_id !== '') {
          this.form.default_currency_id = Number(this.form.default_currency_id)
        } else {
          this.form.default_currency_id = null
        }

        var distObj = {}
        for (var di = 0; di < this.districtRows.length; di++) {
          var dr = this.districtRows[di]
          if (dr && dr.district && String(dr.district).trim() !== '') {
            distObj[String(dr.district).trim()] = Number(dr.charge || 0)
          }
        }
        this.form.shipping_district_charges = distObj

        var fd = new FormData()
        var jsonFields = ['menus', 'social_links', 'homepage_lineup', 'shipping_district_charges']

        for (var k in this.form) {
          if (!Object.prototype.hasOwnProperty.call(this.form, k)) continue
          var v = this.form[k]
          if (typeof v === 'boolean') {
            fd.append(k, v ? 1 : 0)
            continue
          }
          if (jsonFields.indexOf(k) !== -1) {
            try {
              fd.append(k, JSON.stringify(v || []))
            } catch (e) {
              fd.append(k, '[]')
            }
            continue
          }
          if (v === null || typeof v === 'undefined') {
            fd.append(k, '')
            continue
          }
          fd.append(k, v)
        }

        fd.append('theme_config', JSON.stringify({
          font_family: this.themeConfig.font_family,
          palette: this.themeConfig.palette,
          layout_config: this.themeConfig.layout_config,
        }))

        for (var fk in this.files) {
          if (!Object.prototype.hasOwnProperty.call(this.files, fk)) continue
          var f = this.files[fk]
          if (f) fd.append(fk, f)
        }

        await axios.post('/admin/store/settings', fd, {
          headers: { 'Content-Type': 'multipart/form-data' }
        })

        this.makeToast('success', this.$t('Successfully_Updated'), this.$t('Success'))
        await this.fetch()
        this.files = {}
      } catch (e) {
        this.makeToast('danger', this.$t('InvalidData'), this.$t('Failed'))
      } finally {
        this.saving = false
      }
    }
  }
}
</script>

<style scoped>
.empty-state {
  border: 2px dashed #e2e8f0;
  border-radius: 1rem;
  padding: 1.25rem;
  text-align: center;
  background: #fafafa;
  color: #6b7280;
}
.empty-state .title {
  font-weight: 700;
  margin-top: .2rem;
}
.simple-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: .75rem .8rem;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: .9rem;
  margin-bottom: .6rem;
}
.simple-row .left {
  min-width: 0;
}
.fade-enter-active, .fade-leave-active {
  transition: all .15s ease;
}
.fade-enter, .fade-leave-to {
  opacity: 0;
  transform: translateY(-4px);
}
.savebar {
  position: sticky;
  bottom: 0;
  background: linear-gradient(180deg, rgba(255,255,255,.0), rgba(255,255,255,.95) 20%);
  padding: .75rem 1rem;
  border-top: 1px solid #e5e7eb;
  border-radius: .75rem;
}
</style>
