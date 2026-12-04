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

      <!-- Create New Business / Tenant Form -->
      <b-card class="mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
          <div>
            <h4 class="mb-1">
              <lucide-icon name="building" class="mr-1" />
              Setup New Business (cPanel Domain &amp; Database)
            </h4>
            <p class="text-muted small mb-0">
              First create the domain/subdomain and blank MySQL database + user in cPanel, then enter those details below to install a fresh blank POS system.
            </p>
          </div>
          <b-badge variant="info" class="px-3 py-2">
            Super Admin: {{ adminEmail }} @ {{ adminDomain }}
          </b-badge>
        </div>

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
                label="Domain or Subdomain *"
                label-for="tenant-domain"
                description="Full domain (e.g. shop2.techseba.com or clientdomain.com) or subdomain prefix (e.g. shop2). Point its cPanel Document Root to this app's public/ folder."
              >
                <b-form-input
                  id="tenant-domain"
                  v-model.trim="form.domain_or_subdomain"
                  required
                  placeholder="e.g. shop2.techseba.com"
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

          <div class="mt-3">
            <b-button type="submit" variant="primary" :disabled="submitting || !initialized">
              <lucide-icon name="plus" size="16" class="mr-1" />
              {{ submitting ? 'Setting up blank project (migrating & seeding)...' : 'Create & Setup Blank Business' }}
            </b-button>
          </div>
        </b-form>
      </b-card>

      <!-- Registered Businesses List -->
      <b-card>
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
          <h5 class="mb-0">
            <lucide-icon name="globe" class="mr-1" />
            Provisioned Businesses ({{ tenants.length }})
          </h5>
          <div class="d-flex flex-wrap">
            <b-button variant="outline-secondary" size="sm" class="mr-2" :disabled="refreshing" @click="fetchStatus">
              <lucide-icon name="refresh-cw" size="15" class="mr-1" />
              Refresh
            </b-button>
            <b-button
              v-if="tenants.length > 0"
              variant="outline-primary"
              size="sm"
              :disabled="migratingAll"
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
                <th>Domain / Subdomain</th>
                <th>Database</th>
                <th>DB User</th>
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
                <td><code>{{ tenant.database_name }}</code></td>
                <td><code>{{ tenant.database_username }}</code></td>
                <td>{{ tenant.admin_email || '—' }}</td>
                <td>
                  <b-badge :variant="tenant.status === 'active' ? 'success' : 'warning'">
                    {{ tenant.status }}
                  </b-badge>
                </td>
                <td class="text-right text-nowrap">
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
      tenants: [],
      initLoading: false,
      testingDb: false,
      dbTestStatus: null,
      submitting: false,
      refreshing: false,
      migratingAll: false,
      busyTenantId: null,
      showDbPass: false,
      showAdminPass: false,
      provisionedResult: null,
      form: {
        name: '',
        domain_or_subdomain: '',
        database_host: '127.0.0.1',
        database_port: '3306',
        database_name: '',
        database_username: '',
        database_password: '',
        admin_name: 'Admin',
        admin_email: '',
        admin_password: '',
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
    submitTenant() {
      this.submitting = true;
      this.provisionedResult = null;
      axios
        .post('landlord/tenants', this.form)
        .then((res) => {
          this.provisionedResult = res.data;
          this.makeToast('success', res.data.message || 'Tenant created successfully!', 'Success');
          this.resetForm();
          this.fetchStatus();
        })
        .catch((err) => {
          this.makeToast('danger', this.extractError(err), 'Provisioning Failed');
        })
        .finally(() => {
          this.submitting = false;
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
    migrateTenants(tenantId) {
      if (tenantId) {
        this.busyTenantId = tenantId;
      } else {
        this.migratingAll = true;
      }

      axios
        .post('landlord/tenants/migrate', tenantId ? { tenant_id: tenantId } : {})
        .then((res) => {
          this.makeToast('success', res.data.message || 'Migrations completed.', 'Success');
        })
        .catch((err) => {
          this.makeToast('danger', this.extractError(err), 'Migration Failed');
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
    resetForm() {
      this.dbTestStatus = null;
      this.form = {
        name: '',
        domain_or_subdomain: '',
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
