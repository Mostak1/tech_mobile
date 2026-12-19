<template>
  <div class="main-content">
    <breadcumb page="Tenant / Business Setup" :folder="$t('Settings')" />

    <div v-if="isLoading" class="loading_page spinner spinner-primary mr-3"></div>

    <!-- Unauthorized Fallback -->
    <b-card v-else-if="accessDenied" class="text-center py-5">
      <lucide-icon name="shield" size="48" class="text-danger mb-3" />
      <h4 class="text-danger">Access Denied</h4>
      <p class="text-muted mb-0">
        This panel is restricted strictly to the Super Admin account on the authorized main domain.
      </p>
    </b-card>

    <div v-else>
      <!-- Landlord DB Connection Error -->
      <b-alert v-if="dbError" show variant="danger" class="mb-4">
        <div class="d-flex align-items-center">
          <lucide-icon name="alert-triangle" class="mr-2" />
          <div>
            <strong>Landlord Database Error:</strong> {{ dbError }}
            <div class="small mt-1">
              Check your <code>DB_LANDLORD_DATABASE</code> configuration in <code>.env</code>.
            </div>
          </div>
        </div>
      </b-alert>

      <!-- Landlord Tables Not Initialized -->
      <b-card v-if="!initialized" class="mb-4 border-warning">
        <div class="d-flex flex-wrap justify-content-between align-items-center">
          <div class="mb-2 mb-md-0">
            <h5 class="mb-1 text-warning">
              <lucide-icon name="database" class="mr-1" />
              Landlord Database Not Initialized
            </h5>
            <p class="text-muted mb-0">
              Click the button to create the central <code>tenants</code> and <code>tenant_activity_logs</code> tables in
              <strong>{{ landlordDatabase }}</strong>.
            </p>
          </div>
          <b-button variant="warning" :disabled="initLoading" @click="initLandlordDb">
            <lucide-icon name="database-zap" class="mr-1" />
            {{ initLoading ? 'Initializing...' : 'Initialize Landlord Tables' }}
          </b-button>
        </div>
      </b-card>

      <!-- Provisioning Success Banner -->
      <b-alert v-if="provisionedResult" show dismissible variant="success" class="mb-4" @dismissed="provisionedResult = null">
        <h5 class="alert-heading mb-2">
          <lucide-icon name="check-circle" class="mr-1" />
          New Blank Business Provisioned Successfully!
        </h5>
        <p class="mb-1">
          <strong>URL:</strong>
          <a :href="provisionedResult.login_url" target="_blank" rel="noopener noreferrer" class="font-weight-bold">
            {{ provisionedResult.login_url }}
          </a>
        </p>
        <p class="mb-1"><strong>Database:</strong> {{ provisionedResult.tenant.database_name }}</p>
        <p class="mb-0"><strong>Admin Email:</strong> {{ provisionedResult.tenant.admin_email }}</p>
      </b-alert>

      <!-- Migration Result Banner -->
      <b-alert
        v-if="migrationReport"
        show
        dismissible
        :variant="migrationReport.variant"
        class="mb-4"
        @dismissed="migrationReport = null"
      >
        <h5 class="alert-heading mb-2">
          <lucide-icon
            :name="migrationReport.variant === 'danger' ? 'alert-triangle' : migrationReport.variant === 'info' ? 'info' : 'check-circle'"
            class="mr-1"
          />
          {{ migrationReport.title }}
        </h5>
        <p class="mb-2 font-weight-bold">{{ migrationReport.message }}</p>

        <div v-if="migrationReport.results && migrationReport.results.length > 0" class="mt-2">
          <div
            v-for="(item, idx) in migrationReport.results"
            :key="idx"
            class="border rounded p-2 mb-2 bg-white text-dark"
          >
            <div class="d-flex flex-wrap justify-content-between align-items-center">
              <div>
                <strong>{{ item.target }}</strong>
                <span v-if="item.database" class="text-muted small ml-1">
                  (<code>{{ item.database }}</code>)
                </span>
              </div>
              <b-badge
                :variant="item.status === 'migrated' ? 'success' : item.status === 'error' ? 'danger' : 'secondary'"
              >
                {{
                  item.status === 'migrated'
                    ? `Migrated (${item.migrated_count})`
                    : item.status === 'error'
                      ? 'Error'
                      : 'Nothing Migrated'
                }}
              </b-badge>
            </div>

            <ul v-if="item.status === 'migrated' && item.migrated && item.migrated.length" class="mb-0 mt-2 pl-3 small">
              <li v-for="(mig, mIdx) in item.migrated" :key="mIdx">
                <code>{{ mig }}</code>
              </li>
            </ul>
            <div v-else-if="item.status === 'nothing_migrated'" class="small text-muted mt-1">
              Nothing migrated (already up to date).
            </div>
            <div v-else-if="item.status === 'error'" class="small text-danger mt-1">
              {{ item.error }}
            </div>
          </div>
        </div>
      </b-alert>

      <!-- Registered Businesses List -->
      <b-card>
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
          <div>
            <h5 class="mb-1">
              <lucide-icon name="globe" class="mr-1" />
              Provisioned Businesses ({{ tenants.length }})
            </h5>
            <b-badge variant="info" class="px-2 py-1 mr-1">
              Super Admin: {{ adminEmail }} @ {{ adminDomain }}
            </b-badge>
            <b-badge v-if="mainDatabase" variant="light" class="px-2 py-1 border">
              Main DB: <code>{{ mainDatabase }}</code>
            </b-badge>
          </div>
          <div class="d-flex flex-wrap align-items-center mt-2 mt-md-0">
            <b-button
              variant="primary"
              size="sm"
              class="mr-2"
              :disabled="!initialized"
              @click="openCreateModal"
            >
              <lucide-icon name="plus" size="15" class="mr-1" />
              Setup New Business
            </b-button>
            <b-button variant="outline-secondary" size="sm" class="mr-2" :disabled="refreshing" @click="fetchStatus">
              <lucide-icon name="refresh-cw" size="15" class="mr-1" />
              Refresh
            </b-button>
            <b-button
              variant="outline-dark"
              size="sm"
              class="mr-2"
              :disabled="migratingSuperAdmin || migratingAll || busyTenantId !== null"
              @click="migrateSuperAdmin"
            >
              <lucide-icon name="database" size="15" class="mr-1" />
              {{ migratingSuperAdmin ? 'Migrating...' : 'Migrate Super Admin' }}
            </b-button>
            <b-button
              v-if="tenants.length > 0"
              variant="outline-primary"
              size="sm"
              :disabled="migratingAll || migratingSuperAdmin"
              @click="migrateTenants(null)"
            >
              <lucide-icon name="server" size="15" class="mr-1" />
              {{ migratingAll ? 'Migrating...' : 'Migrate All Active' }}
            </b-button>
          </div>
        </div>

        <div v-if="tenants.length === 0" class="text-center text-muted py-4">
          No tenant businesses provisioned yet.
        </div>

        <div v-else class="table-responsive">
          <table class="table table-hover table-bordered mb-0">
            <thead class="thead-light">
              <tr>
                <th>#</th>
                <th>Business Name</th>
                <th>POS Domain</th>
                <th>Public Store Domain</th>
                <th>Theme</th>
                <th>Mode</th>
                <th>Database</th>
                <th>Admin Email</th>
                <th>Status</th>
                <th class="text-right">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="tenant in tenants" :key="tenant.id">
                <td>{{ tenant.id }}</td>
                <td class="font-weight-bold">{{ tenant.name }}</td>
                <td>
                  <a :href="formatTenantUrl(tenant)" target="_blank" rel="noopener noreferrer">
                    {{ tenant.domain || tenant.subdomain }}
                  </a>
                </td>
                <td>
                  <a
                    v-if="tenant.store_domain || tenant.store_subdomain"
                    :href="formatStoreUrl(tenant)"
                    target="_blank"
                    rel="noopener noreferrer"
                  >
                    {{ tenant.store_domain || tenant.store_subdomain }}
                  </a>
                  <span v-else class="text-muted small">Not set</span>
                </td>
                <td>
                  <b-badge variant="light" class="text-uppercase">
                    {{ tenant.store_theme || 'default' }}
                  </b-badge>
                </td>
                <td>
                  <b-badge :variant="tenant.store_mode === 'preview' ? 'info' : 'success'" class="text-uppercase">
                    {{ tenant.store_mode === 'preview' ? 'Preview' : 'Live' }}
                  </b-badge>
                </td>
                <td><code>{{ tenant.database_name }}</code></td>
                <td>{{ tenant.admin_email || '—' }}</td>
                <td>
                  <b-badge :variant="tenant.status === 'active' ? 'success' : 'warning'">
                    {{ tenant.status }}
                  </b-badge>
                </td>
                <td class="text-right text-nowrap">
                  <a
                    v-if="tenant.store_domain || tenant.store_subdomain"
                    :href="formatPreviewUrl(tenant)"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="btn btn-sm btn-outline-secondary mr-1"
                  >
                    Preview
                  </a>
                  <b-button
                    size="sm"
                    :variant="tenant.store_mode === 'preview' ? 'outline-success' : 'outline-dark'"
                    class="mr-1"
                    :disabled="busyTenantId === tenant.id"
                    @click="toggleStoreMode(tenant)"
                  >
                    {{ tenant.store_mode === 'preview' ? 'Go Live' : 'Set Preview' }}
                  </b-button>
                  <b-button
                    size="sm"
                    variant="outline-info"
                    class="mr-1"
                    :disabled="busyTenantId === tenant.id"
                    @click="openEditModal(tenant)"
                  >
                    Edit
                  </b-button>
                  <b-button
                    size="sm"
                    :variant="tenant.status === 'active' ? 'outline-warning' : 'outline-success'"
                    class="mr-1"
                    :disabled="busyTenantId === tenant.id"
                    @click="toggleStatus(tenant)"
                  >
                    {{ tenant.status === 'active' ? 'Suspend' : 'Activate' }}
                  </b-button>
                  <b-button
                    size="sm"
                    variant="outline-primary"
                    :disabled="busyTenantId === tenant.id || tenant.status !== 'active'"
                    @click="migrateTenants(tenant.id)"
                  >
                    Migrate
                  </b-button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </b-card>

      <!-- Create New Business / Tenant Modal -->
      <b-modal
        id="create-tenant-modal"
        size="lg"
        title="Setup New Business (cPanel Domain & Database)"
        hide-footer
      >
        <p class="text-muted small mb-3">
          First create the domain/subdomain and blank MySQL database + user in cPanel, then enter those details below to install a fresh blank POS + Storefront system.
        </p>

        <b-form @submit.prevent="submitTenant">
          <b-row>
            <b-col md="6">
              <b-form-group label="Business Name *" label-for="tenant-name">
                <b-form-input
                  id="tenant-name"
                  v-model.trim="form.name"
                  required
                  placeholder="e.g. Dhaka Gadget Store"
                />
              </b-form-group>
            </b-col>

            <b-col md="6">
              <b-form-group
                label="POS / Admin Domain or Subdomain *"
                label-for="tenant-domain"
                description="e.g. pos-shop2.techseba.com or pos.client.com"
              >
                <b-form-input
                  id="tenant-domain"
                  v-model.trim="form.domain_or_subdomain"
                  required
                  placeholder="e.g. pos-shop2.techseba.com"
                />
              </b-form-group>
            </b-col>
          </b-row>

          <b-row>
            <b-col md="6">
              <b-form-group
                label="Public Storefront Domain or Subdomain (Optional)"
                label-for="tenant-store-domain"
                description="e.g. clientshop.com or shop2.techseba.com"
              >
                <b-form-input
                  id="tenant-store-domain"
                  v-model.trim="form.store_domain_or_subdomain"
                  placeholder="e.g. clientshop.com"
                />
              </b-form-group>
            </b-col>

            <b-col md="4">
              <b-form-group label="Storefront Theme / Template" label-for="tenant-store-theme">
                <b-form-select
                  id="tenant-store-theme"
                  v-model="form.store_theme"
                  :options="themeOptions"
                />
              </b-form-group>
            </b-col>
            <b-col md="2">
              <b-form-group label="Store Mode" label-for="tenant-store-mode">
                <b-form-select
                  id="tenant-store-mode"
                  v-model="form.store_mode"
                  :options="modeOptions"
                />
              </b-form-group>
            </b-col>
          </b-row>

          <hr class="my-3" />
          <h6 class="text-uppercase text-muted mb-3">cPanel Database Credentials (Pre-created Blank DB)</h6>

          <b-row>
            <b-col md="4">
              <b-form-group label="Database Host *" label-for="db-host">
                <b-form-input id="db-host" v-model.trim="form.database_host" required placeholder="127.0.0.1" />
              </b-form-group>
            </b-col>
            <b-col md="2">
              <b-form-group label="Port *" label-for="db-port">
                <b-form-input id="db-port" v-model.trim="form.database_port" required placeholder="3306" />
              </b-form-group>
            </b-col>
            <b-col md="6">
              <b-form-group label="Database Name *" label-for="db-name">
                <b-form-input
                  id="db-name"
                  v-model.trim="form.database_name"
                  required
                  placeholder="e.g. techseba_shop2db"
                />
              </b-form-group>
            </b-col>
          </b-row>

          <b-row>
            <b-col md="6">
              <b-form-group label="Database Username *" label-for="db-user">
                <b-form-input
                  id="db-user"
                  v-model.trim="form.database_username"
                  required
                  autocomplete="off"
                  placeholder="e.g. techseba_shop2user"
                />
              </b-form-group>
            </b-col>
            <b-col md="6">
              <b-form-group label="Database Password" label-for="db-pass">
                <b-input-group>
                  <b-form-input
                    id="db-pass"
                    v-model="form.database_password"
                    :type="showDbPass ? 'text' : 'password'"
                    autocomplete="new-password"
                    placeholder="cPanel DB user password"
                  />
                  <b-input-group-append>
                    <b-button variant="outline-secondary" type="button" @click="showDbPass = !showDbPass">
                      <lucide-icon :name="showDbPass ? 'eye-off' : 'eye'" size="16" />
                    </b-button>
                  </b-input-group-append>
                </b-input-group>
              </b-form-group>
            </b-col>
          </b-row>

          <div class="d-flex flex-wrap align-items-center mb-3">
            <b-button
              variant="outline-info"
              type="button"
              class="mr-3"
              :disabled="testingDb || !form.database_name || !form.database_username"
              @click="testDbConnection"
            >
              <lucide-icon name="database" size="16" class="mr-1" />
              {{ testingDb ? 'Testing Connection...' : 'Test DB Connection' }}
            </b-button>

            <span v-if="dbTestStatus" :class="dbTestStatus.ok ? 'text-success font-weight-bold' : 'text-danger font-weight-bold'">
              {{ dbTestStatus.message }}
            </span>
          </div>

          <hr class="my-3" />
          <h6 class="text-uppercase text-muted mb-3">New Business Panel Initial Owner Account</h6>

          <b-row>
            <b-col md="4">
              <b-form-group label="Admin Name" label-for="admin-name">
                <b-form-input id="admin-name" v-model.trim="form.admin_name" placeholder="Admin" />
              </b-form-group>
            </b-col>
            <b-col md="4">
              <b-form-group label="Admin Login Email *" label-for="admin-email">
                <b-form-input
                  id="admin-email"
                  v-model.trim="form.admin_email"
                  type="email"
                  required
                  placeholder="owner@newbusiness.com"
                />
              </b-form-group>
            </b-col>
            <b-col md="4">
              <b-form-group label="Admin Password * (min 6 chars)" label-for="admin-pass">
                <b-input-group>
                  <b-form-input
                    id="admin-pass"
                    v-model="form.admin_password"
                    :type="showAdminPass ? 'text' : 'password'"
                    required
                    minlength="6"
                    autocomplete="new-password"
                    placeholder="Initial login password"
                  />
                  <b-input-group-append>
                    <b-button variant="outline-secondary" type="button" @click="showAdminPass = !showAdminPass">
                      <lucide-icon :name="showAdminPass ? 'eye-off' : 'eye'" size="16" />
                    </b-button>
                  </b-input-group-append>
                </b-input-group>
              </b-form-group>
            </b-col>
          </b-row>

          <div class="d-flex justify-content-end mt-3">
            <b-button variant="outline-secondary" type="button" class="mr-2" @click="$bvModal.hide('create-tenant-modal')">
              Cancel
            </b-button>
            <b-button type="submit" variant="primary" :disabled="submitting || !initialized">
              <lucide-icon name="plus" size="16" class="mr-1" />
              {{ submitting ? 'Setting up blank project...' : 'Create & Setup Business' }}
            </b-button>
          </div>
        </b-form>
      </b-modal>

      <!-- Edit Storefront Domain & Theme Modal -->
      <b-modal
        id="edit-tenant-modal"
        title="Edit Public Storefront & Theme"
        hide-footer
      >
        <b-form @submit.prevent="submitEditTenant">
          <div class="mb-3 p-2 bg-light rounded small">
            <div><strong>Business:</strong> {{ editForm.name }}</div>
            <div><strong>POS Domain:</strong> {{ editForm.pos_host }}</div>
          </div>

          <b-form-group
            label="Public Store Custom Domain"
            label-for="edit-store-domain"
            description="Full custom domain (e.g. clientshop.com). Leave blank if using subdomain."
          >
            <b-form-input
              id="edit-store-domain"
              v-model.trim="editForm.store_domain"
              placeholder="e.g. clientshop.com"
            />
          </b-form-group>

          <b-form-group
            label="Public Store Subdomain"
            label-for="edit-store-subdomain"
            description="Subdomain prefix (e.g. shop-client). Leave blank if using custom domain."
          >
            <b-form-input
              id="edit-store-subdomain"
              v-model.trim="editForm.store_subdomain"
              placeholder="e.g. shop-client"
            />
          </b-form-group>

          <b-form-group label="Assigned Storefront Theme" label-for="edit-store-theme">
            <b-form-select
              id="edit-store-theme"
              v-model="editForm.store_theme"
              :options="themeOptions"
            />
          </b-form-group>

          <b-form-group
            label="Store Mode"
            label-for="edit-store-mode"
            description="Preview uses curated theme demo data; Live uses the tenant's own database products."
          >
            <b-form-select
              id="edit-store-mode"
              v-model="editForm.store_mode"
              :options="modeOptions"
            />
          </b-form-group>

          <div class="d-flex justify-content-end mt-3">
            <b-button variant="outline-secondary" type="button" class="mr-2" @click="$bvModal.hide('edit-tenant-modal')">
              Cancel
            </b-button>
            <b-button type="submit" variant="primary" :disabled="savingEdit">
              {{ savingEdit ? 'Saving...' : 'Save Changes' }}
            </b-button>
          </div>
        </b-form>
      </b-modal>
    </div>
  </div>
</template>

<script>
export default {
  metaInfo: {
    title: 'Tenant / Business Setup',
  },
  data() {
    return {
      isLoading: true,
      accessDenied: false,
      initialized: false,
      dbError: null,
      adminDomain: '',
      adminEmail: '',
      landlordDatabase: '',
      mainDatabase: '',
      tenants: [],
      initLoading: false,
      testingDb: false,
      dbTestStatus: null,
      submitting: false,
      refreshing: false,
      migratingAll: false,
      migratingSuperAdmin: false,
      busyTenantId: null,
      showDbPass: false,
      showAdminPass: false,
      savingEdit: false,
      provisionedResult: null,
      migrationReport: null,
      themeOptions: [
        { value: 'theme-a', text: 'Theme A — Organic / Ghorer Bazar (SmartWebUI)' },
        { value: 'theme-b', text: 'Theme B — Fresh Grocery (SmartWebUI)' },
        { value: 'theme-c', text: 'Theme C — Electronics / Tech (SmartWebUI)' },
        { value: 'theme-d', text: 'Theme D — Luxury / Fashion (SmartWebUI)' },
        { value: 'theme-e', text: 'Theme E — Editorial Luxury / ILLIYEEN (SmartWebUI)' },
        // Legacy Blade themes muted for SmartWebUI storefront setup:
        // { value: 'default', text: 'Default Storefront (Blade)' },
        // { value: 'modern', text: 'Modern Minimal (Blade)' },
        // { value: 'ghorerbazar', text: 'Ghorer Bazar (Blade)' },
      ],
      modeOptions: [
        { value: 'preview', text: 'Preview (Demo Data)' },
        { value: 'live', text: 'Live (Database Data)' },
      ],
      form: {
        name: '',
        domain_or_subdomain: '',
        store_domain_or_subdomain: '',
        store_theme: 'theme-a',
        store_mode: 'preview',
        database_host: '127.0.0.1',
        database_port: '3306',
        database_name: '',
        database_username: '',
        database_password: '',
        admin_name: 'Admin',
        admin_email: '',
        admin_password: '',
      },
      editForm: {
        id: null,
        name: '',
        pos_host: '',
        store_domain: '',
        store_subdomain: '',
        store_theme: 'theme-a',
        store_mode: 'live',
      },
    };
  },
  created() {
    this.fetchStatus();
  },
  methods: {
    fetchStatus() {
      this.refreshing = true;
      axios
        .get('landlord/status')
        .then((res) => {
          const data = res.data || {};
          this.initialized = Boolean(data.initialized);
          this.dbError = data.db_error || null;
          this.adminDomain = data.admin_domain || '';
          this.adminEmail = data.admin_email || '';
          this.landlordDatabase = data.landlord_database || '';
          this.mainDatabase = data.main_database || '';
          this.tenants = Array.isArray(data.tenants) ? data.tenants : [];
          this.accessDenied = false;
        })
        .catch((err) => {
          if (err.response && err.response.status === 403) {
            this.accessDenied = true;
          } else {
            this.makeToast('danger', this.extractError(err), 'Error');
          }
        })
        .finally(() => {
          this.isLoading = false;
          this.refreshing = false;
        });
    },
    initLandlordDb() {
      this.initLoading = true;
      axios
        .post('landlord/init-db')
        .then((res) => {
          this.makeToast('success', res.data.message || 'Landlord tables initialized.', 'Success');
          this.fetchStatus();
        })
        .catch((err) => {
          this.makeToast('danger', this.extractError(err), 'Failed');
        })
        .finally(() => {
          this.initLoading = false;
        });
    },
    testDbConnection() {
      this.testingDb = true;
      this.dbTestStatus = null;
      axios
        .post('landlord/test-db', {
          database_host: this.form.database_host,
          database_port: this.form.database_port,
          database_name: this.form.database_name,
          database_username: this.form.database_username,
          database_password: this.form.database_password,
        })
        .then((res) => {
          const data = res.data || {};
          this.dbTestStatus = {
            ok: Boolean(data.is_blank),
            message: data.message,
          };
        })
        .catch((err) => {
          this.dbTestStatus = {
            ok: false,
            message: this.extractError(err),
          };
        })
        .finally(() => {
          this.testingDb = false;
        });
    },
    openCreateModal() {
      this.resetForm();
      this.$bvModal.show('create-tenant-modal');
    },
    openEditModal(tenant) {
      const validThemes = ['theme-a', 'theme-b', 'theme-c', 'theme-d', 'theme-e'];
      const currentTheme = validThemes.includes(tenant.store_theme) ? tenant.store_theme : 'theme-a';
      this.editForm = {
        id: tenant.id,
        name: tenant.name,
        pos_host: tenant.domain || tenant.subdomain || '',
        store_domain: tenant.store_domain || '',
        store_subdomain: tenant.store_subdomain || '',
        store_theme: currentTheme,
        store_mode: tenant.store_mode || 'live',
      };
      this.$bvModal.show('edit-tenant-modal');
    },
    submitTenant() {
      this.submitting = true;
      this.provisionedResult = null;
      axios
        .post('landlord/tenants', this.form)
        .then((res) => {
          this.provisionedResult = res.data;
          this.makeToast('success', res.data.message || 'Tenant created successfully!', 'Success');
          this.resetForm();
          this.$bvModal.hide('create-tenant-modal');
          this.fetchStatus();
        })
        .catch((err) => {
          this.makeToast('danger', this.extractError(err), 'Provisioning Failed');
        })
        .finally(() => {
          this.submitting = false;
        });
    },
    submitEditTenant() {
      if (!this.editForm.id) return;
      this.savingEdit = true;
      axios
        .patch(`landlord/tenants/${this.editForm.id}/store-config`, {
          store_domain: this.editForm.store_domain || null,
          store_subdomain: this.editForm.store_subdomain || null,
          store_theme: this.editForm.store_theme || 'theme-a',
          store_mode: this.editForm.store_mode || 'live',
        })
        .then((res) => {
          this.makeToast('success', res.data.message || 'Storefront updated.', 'Success');
          this.$bvModal.hide('edit-tenant-modal');
          this.fetchStatus();
        })
        .catch((err) => {
          this.makeToast('danger', this.extractError(err), 'Update Failed');
        })
        .finally(() => {
          this.savingEdit = false;
        });
    },
    toggleStoreMode(tenant) {
      const nextMode = tenant.store_mode === 'preview' ? 'live' : 'preview';
      this.busyTenantId = tenant.id;
      axios
        .patch(`landlord/tenants/${tenant.id}/store-config`, {
          store_mode: nextMode,
        })
        .then((res) => {
          this.makeToast('success', `Store switched to ${nextMode.toUpperCase()} mode.`, 'Mode Updated');
          this.fetchStatus();
        })
        .catch((err) => {
          this.makeToast('danger', this.extractError(err), 'Failed');
        })
        .finally(() => {
          this.busyTenantId = null;
        });
    },
    toggleStatus(tenant) {
      this.busyTenantId = tenant.id;
      axios
        .patch(`landlord/tenants/${tenant.id}/status`)
        .then((res) => {
          this.makeToast('success', res.data.message || 'Status updated.', 'Success');
          this.fetchStatus();
        })
        .catch((err) => {
          this.makeToast('danger', this.extractError(err), 'Failed');
        })
        .finally(() => {
          this.busyTenantId = null;
        });
    },
    handleMigrationResponse(payload, fallbackError = null) {
      const data = payload || {};
      const results = Array.isArray(data.results) ? data.results : [];
      const hasErrors = Boolean(data.has_errors) || Boolean(fallbackError) || data.success === false;
      const nothingMigrated = Boolean(data.nothing_migrated);

      let variant = 'success';
      let title = 'Migration Completed';
      if (data.success === false || fallbackError) {
        variant = 'danger';
        title = 'Migration Failed';
      } else if (hasErrors) {
        variant = 'warning';
        title = 'Migration Completed with Errors';
      } else if (nothingMigrated) {
        variant = 'info';
        title = 'Nothing Migrated';
      }

      const message = fallbackError || data.message || 'Migration request completed.';

      this.migrationReport = {
        variant,
        title,
        message,
        results,
      };

      this.makeToast(variant, message, title);
    },
    migrateSuperAdmin() {
      this.migratingSuperAdmin = true;
      this.migrationReport = null;

      axios
        .post('landlord/migrate-super-admin')
        .then((res) => {
          this.handleMigrationResponse(res.data);
        })
        .catch((err) => {
          const data = err && err.response && err.response.data ? err.response.data : null;
          this.handleMigrationResponse(data, this.extractError(err));
        })
        .finally(() => {
          this.migratingSuperAdmin = false;
        });
    },
    migrateTenants(tenantId) {
      if (tenantId) {
        this.busyTenantId = tenantId;
      } else {
        this.migratingAll = true;
      }
      this.migrationReport = null;

      axios
        .post('landlord/tenants/migrate', tenantId ? { tenant_id: tenantId } : {})
        .then((res) => {
          this.handleMigrationResponse(res.data);
        })
        .catch((err) => {
          const data = err && err.response && err.response.data ? err.response.data : null;
          this.handleMigrationResponse(data, this.extractError(err));
        })
        .finally(() => {
          this.busyTenantId = null;
          this.migratingAll = false;
        });
    },
    formatTenantUrl(tenant) {
      if (tenant.domain) {
        return `https://${tenant.domain}`;
      }
      const parts = (this.adminDomain || 'pos.techseba.com').split('.');
      if (parts.length >= 3) {
        parts.shift();
      }
      return `https://${tenant.subdomain}.${parts.join('.')}`;
    },
    formatStoreUrl(tenant) {
      if (tenant.store_domain) {
        return `https://${tenant.store_domain}`;
      }
      const parts = (this.adminDomain || 'pos.techseba.com').split('.');
      if (parts.length >= 3) {
        parts.shift();
      }
      return `https://${tenant.store_subdomain}.${parts.join('.')}`;
    },
    formatPreviewUrl(tenant) {
      const base = this.formatStoreUrl(tenant);
      const theme = encodeURIComponent(tenant.store_theme || 'theme-e');
      return `${base}/?preview_theme=${theme}&preview_mode=1`;
    },
    resetForm() {
      this.dbTestStatus = null;
      this.form = {
        name: '',
        domain_or_subdomain: '',
        store_domain_or_subdomain: '',
        store_theme: 'theme-a',
        store_mode: 'preview',
        database_host: '127.0.0.1',
        database_port: '3306',
        database_name: '',
        database_username: '',
        database_password: '',
        admin_name: 'Admin',
        admin_email: '',
        admin_password: '',
      };
    },
    extractError(err) {
      if (err && err.response && err.response.data) {
        return err.response.data.message || err.response.data.error || 'Request failed.';
      }
      return (err && err.message) || 'Request failed.';
    },
    makeToast(variant, msg, title) {
      this.$root.$bvToast.toast(msg, {
        title,
        variant,
        solid: true,
      });
    },
  },
};
</script>
