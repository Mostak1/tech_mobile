<template>
  <div class="main-content">
    <breadcumb :page="$t('Serial_Numbers_Report') || 'Serial Numbers Report'" :folder="$t('Reports')" />

    <!-- Summary Cards -->
    <b-row class="mb-3">
      <b-col lg="3" md="6" sm="6" class="mb-3">
        <div
          class="sn-summary-card"
          :class="{ active: Filter_status === '' }"
          @click="setStatusFilter('')"
        >
          <div class="sn-summary-label">{{ $t('Total') || 'Total Serials' }}</div>
          <div class="sn-summary-value text-primary">{{ summary.total }}</div>
        </div>
      </b-col>
      <b-col lg="3" md="6" sm="6" class="mb-3">
        <div
          class="sn-summary-card"
          :class="{ active: Filter_status === 'available' }"
          @click="setStatusFilter('available')"
        >
          <div class="sn-summary-label">{{ $t('Available') || 'Available (In Stock)' }}</div>
          <div class="sn-summary-value text-success">{{ summary.available }}</div>
        </div>
      </b-col>
      <b-col lg="3" md="6" sm="6" class="mb-3">
        <div
          class="sn-summary-card"
          :class="{ active: Filter_status === 'sold' }"
          @click="setStatusFilter('sold')"
        >
          <div class="sn-summary-label">{{ $t('Sold') || 'Sold' }}</div>
          <div class="sn-summary-value text-info">{{ summary.sold }}</div>
        </div>
      </b-col>
      <b-col lg="3" md="6" sm="6" class="mb-3">
        <div
          class="sn-summary-card"
          :class="{ active: Filter_status === 'in_service' }"
          @click="setStatusFilter('in_service')"
        >
          <div class="sn-summary-label">{{ $t('In_Service') || 'In Service / Other' }}</div>
          <div class="sn-summary-value text-warning">
            {{ summary.in_service + summary.returned_to_supplier + summary.adjusted_out }}
          </div>
        </div>
      </b-col>
    </b-row>

    <div v-if="isLoading" class="loading_page spinner spinner-primary mr-3"></div>
    <b-card class="wrapper sn-report-card" v-if="!isLoading">
      <vue-good-table
        mode="remote"
        :columns="columns"
        :totalRows="totalRows"
        :rows="serials"
        @on-page-change="onPageChange"
        @on-per-page-change="onPerPageChange"
        @on-search="onSearch"
        :search-options="{
          placeholder: $t('Search_this_table') || 'Search serial, product, ref, customer...',
          enabled: true,
        }"
        :pagination-options="{
          enabled: true,
          mode: 'records',
          perPage: serverParams.perPage,
          nextLabel: 'next',
          prevLabel: 'prev',
        }"
        styleClass="tableOne table-hover vgt-table mt-3"
      >
        <div slot="table-actions" class="mt-2 mb-3">
          <b-button variant="outline-info ripple m-1" size="sm" v-b-toggle.sidebar-filter>
            <lucide-icon name="filter" />
            {{ $t('Filter') }}
          </b-button>
        </div>

        <template slot="table-row" slot-scope="props">
          <span v-if="props.column.field === 'serial_no'">
            <a
              href="#"
              class="font-weight-bold text-primary"
              @click.prevent="openSerialSidebar(props.row)"
            >
              {{ props.row.serial_no }}
            </a>
          </span>

          <span v-else-if="props.column.field === 'product_name'">
            <router-link
              v-if="props.row.product_id"
              :to="'/app/products/detail/' + props.row.product_id"
              class="font-weight-bold text-body"
            >
              {{ props.row.product_name || '—' }}
            </router-link>
            <span v-else>{{ props.row.product_name || '—' }}</span>
            <div class="small text-muted" v-if="props.row.product_code || props.row.variant">
              <span v-if="props.row.product_code">{{ props.row.product_code }}</span>
              <span v-if="props.row.variant"> · {{ props.row.variant }}</span>
            </div>
          </span>

          <span v-else-if="props.column.field === 'status'">
            <b-badge :variant="statusBadgeVariant(props.row.status)" pill>
              {{ formatStatus(props.row.status) }}
            </b-badge>
          </span>

          <span v-else-if="props.column.field === 'warehouse'">
            {{ props.row.warehouse || '—' }}
          </span>

          <span v-else-if="props.column.field === 'purchase_ref'">
            <div v-if="props.row.purchase_ref">
              <router-link
                v-if="props.row.purchase_id"
                :to="'/app/purchases/detail/' + props.row.purchase_id"
                class="font-weight-bold text-body"
              >
                {{ props.row.purchase_ref }}
              </router-link>
              <span v-else class="font-weight-bold">{{ props.row.purchase_ref }}</span>
              <div class="small text-muted">
                <span v-if="props.row.supplier">{{ props.row.supplier }}</span>
                <span v-if="props.row.purchase_date"> · {{ props.row.purchase_date }}</span>
              </div>
              <div class="mt-1 d-flex flex-wrap" style="gap: 4px;">
                <b-badge v-if="props.row.purchase_status" variant="light" class="border">
                  {{ props.row.purchase_status }}
                </b-badge>
                <b-badge
                  v-if="props.row.purchase_payment_status"
                  :variant="paymentBadgeVariant(props.row.purchase_payment_status)"
                >
                  {{ props.row.purchase_payment_status }}
                </b-badge>
              </div>
            </div>
            <span v-else class="text-muted">—</span>
          </span>

          <span v-else-if="props.column.field === 'sale_ref'">
            <div v-if="props.row.sale_ref">
              <router-link
                v-if="props.row.sale_id"
                :to="'/app/sales/detail/' + props.row.sale_id"
                class="font-weight-bold text-body"
              >
                {{ props.row.sale_ref }}
              </router-link>
              <span v-else class="font-weight-bold">{{ props.row.sale_ref }}</span>
              <div class="small text-muted">
                <span v-if="props.row.customer">{{ props.row.customer }}</span>
                <span v-if="props.row.customer_phone"> ({{ props.row.customer_phone }})</span>
                <span v-if="props.row.sale_date"> · {{ props.row.sale_date }}</span>
              </div>
              <div class="mt-1 d-flex flex-wrap" style="gap: 4px;">
                <b-badge v-if="props.row.sale_status" variant="light" class="border">
                  {{ props.row.sale_status }}
                </b-badge>
                <b-badge
                  v-if="props.row.sale_payment_status"
                  :variant="paymentBadgeVariant(props.row.sale_payment_status)"
                >
                  {{ props.row.sale_payment_status }}
                </b-badge>
              </div>
            </div>
            <span v-else class="text-muted small">{{ $t('Not_Sold') || 'Not Sold' }}</span>
          </span>

          <span v-else-if="props.column.field === 'warranty_expiry'">
            {{ props.row.warranty_expiry || '—' }}
          </span>

          <span v-else-if="props.column.field === 'actions'">
            <div class="d-inline-flex align-items-center" style="gap: 6px; white-space: nowrap;">
              <b-button
                v-if="props.row.status === 'available'"
                size="sm"
                variant="primary"
                @click="sellSerial(props.row)"
                :title="$t('Sell') || 'Sell via POS'"
              >
                <lucide-icon name="shopping-cart" style="width: 13px; height: 13px;" class="mr-1" />
                {{ $t('Sell') || 'Sell' }}
              </b-button>
              <b-button
                size="sm"
                variant="outline-secondary"
                @click="openSerialSidebar(props.row)"
                :title="$t('View_Timeline') || 'View Details & Timeline'"
              >
                <lucide-icon name="clock" style="width: 14px; height: 14px;" />
              </b-button>
            </div>
          </span>
        </template>
      </vue-good-table>
    </b-card>

    <!-- Standard Filter Sidebar -->
    <b-sidebar id="sidebar-filter" :title="$t('Filter')" bg-variant="white" right shadow>
      <div class="px-3 py-2">
        <b-row>
          <!-- Serial Status -->
          <b-col md="12">
            <b-form-group :label="$t('Status') || 'Serial Status'">
              <v-select
                v-model="Filter_status"
                :reduce="label => label.value"
                :placeholder="$t('Choose_Status') || 'Choose Status'"
                :options="statusOptions"
              />
            </b-form-group>
          </b-col>

          <!-- Warehouse -->
          <b-col md="12">
            <b-form-group :label="$t('warehouse')">
              <v-select
                v-model="Filter_warehouse"
                :reduce="label => label.value"
                :placeholder="$t('Choose_Warehouse')"
                :options="warehouses.map(w => ({ label: w.name, value: w.id }))"
              />
            </b-form-group>
          </b-col>

          <!-- Purchase Payment Status -->
          <b-col md="12">
            <b-form-group :label="$t('Purchase_Status') || 'Purchase Payment Status'">
              <v-select
                v-model="Filter_purchase_status"
                :reduce="label => label.value"
                :placeholder="$t('Choose_Status') || 'Choose Status'"
                :options="paymentStatusOptions"
              />
            </b-form-group>
          </b-col>

          <!-- Sale Payment Status -->
          <b-col md="12">
            <b-form-group :label="$t('Sale_Status') || 'Sale Payment Status'">
              <v-select
                v-model="Filter_sale_status"
                :reduce="label => label.value"
                :placeholder="$t('Choose_Status') || 'Choose Status'"
                :options="paymentStatusOptions"
              />
            </b-form-group>
          </b-col>

          <b-col md="6" sm="12">
            <b-button @click="applyFilters" variant="primary ripple m-1" size="sm" block>
              <lucide-icon name="filter" />
              {{ $t('Filter') }}
            </b-button>
          </b-col>
          <b-col md="6" sm="12">
            <b-button @click="resetFilters" variant="danger ripple m-1" size="sm" block>
              <lucide-icon name="rotate-ccw" />
              {{ $t('Reset') }}
            </b-button>
          </b-col>
        </b-row>
      </div>
    </b-sidebar>

    <!-- Right Slide-Over Sidebar for Serial Details & Timeline -->
    <b-sidebar
      v-model="sidebarOpen"
      right
      shadow
      backdrop
      width="440px"
      :title="selectedSerial ? ('Serial: ' + selectedSerial.serial_no) : 'Serial Details'"
    >
      <div v-if="selectedSerial" class="p-3">
        <div class="sn-detail-box mb-3">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="font-weight-bold">{{ selectedSerial.product_name }}</span>
            <b-badge :variant="statusBadgeVariant(selectedSerial.status)" pill>
              {{ formatStatus(selectedSerial.status) }}
            </b-badge>
          </div>
          <div class="small text-muted" v-if="selectedSerial.product_code || selectedSerial.variant">
            {{ selectedSerial.product_code }}
            <span v-if="selectedSerial.variant"> · {{ selectedSerial.variant }}</span>
          </div>
          <div class="small mt-2">
            <strong>{{ $t('Warehouse') || 'Warehouse' }}:</strong> {{ selectedSerial.warehouse || '—' }}
          </div>
          <div class="small mt-1" v-if="selectedSerial.purchase_ref">
            <strong>{{ $t('Purchase') || 'Purchase' }}:</strong>
            {{ selectedSerial.purchase_ref }} ({{ selectedSerial.purchase_status || '—' }} / {{ selectedSerial.purchase_payment_status || '—' }})
            <span v-if="selectedSerial.supplier"> · {{ selectedSerial.supplier }}</span>
          </div>
          <div class="small mt-1" v-if="selectedSerial.sale_ref">
            <strong>{{ $t('Sale') || 'Sale' }}:</strong>
            {{ selectedSerial.sale_ref }} ({{ selectedSerial.sale_status || '—' }} / {{ selectedSerial.sale_payment_status || '—' }})
            <span v-if="selectedSerial.customer"> · {{ selectedSerial.customer }}</span>
          </div>
          <div class="mt-3" v-if="selectedSerial.status === 'available'">
            <b-button variant="primary" size="sm" block @click="sellSerial(selectedSerial)">
              <lucide-icon name="shopping-cart" style="width: 14px; height: 14px;" class="mr-1" />
              {{ $t('Sell_via_POS') || 'Sell via POS' }}
            </b-button>
          </div>
        </div>

        <h6 class="font-weight-bold mb-3">{{ $t('Timeline') || 'Activity Timeline' }}</h6>

        <div v-if="historyLoading" class="text-center py-4">
          <div class="spinner spinner-primary mr-2 d-inline-block"></div>
        </div>
        <div v-else-if="!history.length" class="text-muted small py-3 text-center">
          {{ $t('No_history_found') || 'No history records found.' }}
        </div>
        <div v-else class="sn-timeline">
          <div v-for="item in history" :key="item.id" class="sn-timeline-item">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <b-badge variant="secondary">{{ item.type }}</b-badge>
              <span class="small text-muted">{{ item.created_at }}</span>
            </div>
            <div class="small">{{ item.notes }}</div>
          </div>
        </div>
      </div>
    </b-sidebar>
  </div>
</template>

<script>
import NProgress from "nprogress";

export default {
  metaInfo: {
    title: "Serial Numbers Report"
  },
  data() {
    return {
      isLoading: true,
      serverParams: {
        page: 1,
        perPage: 10,
      },
      search: "",
      totalRows: 0,
      serials: [],
      warehouses: [],
      Filter_status: "",
      Filter_warehouse: "",
      Filter_purchase_status: "",
      Filter_sale_status: "",
      summary: {
        total: 0,
        available: 0,
        sold: 0,
        in_service: 0,
        returned_to_supplier: 0,
        adjusted_out: 0,
      },
      sidebarOpen: false,
      selectedSerial: null,
      historyLoading: false,
      history: [],
    };
  },
  computed: {
    columns() {
      return [
        { label: this.$t("Serial_Number") || "Serial Number", field: "serial_no", sortable: false, tdClass: "text-left", thClass: "text-left" },
        { label: this.$t("Name_product") || "Product", field: "product_name", sortable: false, tdClass: "text-left", thClass: "text-left" },
        { label: this.$t("Status") || "Status", field: "status", sortable: false, tdClass: "text-left", thClass: "text-left" },
        { label: this.$t("warehouse") || "Warehouse", field: "warehouse", sortable: false, tdClass: "text-left", thClass: "text-left" },
        { label: this.$t("Purchase") || "Purchase Status", field: "purchase_ref", sortable: false, tdClass: "text-left", thClass: "text-left" },
        { label: this.$t("Sale") || "Sell Status", field: "sale_ref", sortable: false, tdClass: "text-left", thClass: "text-left" },
        { label: this.$t("Warranty") || "Warranty", field: "warranty_expiry", sortable: false, tdClass: "text-left", thClass: "text-left" },
        { label: this.$t("Action") || "Action", field: "actions", sortable: false, tdClass: "text-right", thClass: "text-right" },
      ];
    },
    statusOptions() {
      return [
        { label: this.$t("available") || "Available", value: "available" },
        { label: this.$t("sold") || "Sold", value: "sold" },
        { label: this.$t("in_service") || "In Service", value: "in_service" },
        { label: this.$t("returned_to_supplier") || "Returned to Supplier", value: "returned_to_supplier" },
        { label: this.$t("adjusted_out") || "Adjusted Out", value: "adjusted_out" },
      ];
    },
    paymentStatusOptions() {
      return [
        { label: this.$t("Paid") || "Paid", value: "paid" },
        { label: this.$t("Partial") || "Partial", value: "partial" },
        { label: this.$t("Unpaid") || "Unpaid", value: "unpaid" },
      ];
    },
  },
  methods: {
    updateParams(newProps) {
      this.serverParams = Object.assign({}, this.serverParams, newProps);
    },
    onPageChange({ currentPage }) {
      if (this.serverParams.page !== currentPage) {
        this.updateParams({ page: currentPage });
        this.loadSerials(currentPage);
      }
    },
    onPerPageChange({ currentPerPage }) {
      if (this.serverParams.perPage !== currentPerPage) {
        this.updateParams({ perPage: currentPerPage, page: 1 });
        this.loadSerials(1);
      }
    },
    onSearch(value) {
      this.search = value.searchTerm || "";
      this.updateParams({ page: 1 });
      this.loadSerials(1);
    },
    setStatusFilter(status) {
      this.Filter_status = status;
      this.updateParams({ page: 1 });
      this.loadSerials(1);
    },
    applyFilters() {
      this.updateParams({ page: 1 });
      this.loadSerials(1);
    },
    resetFilters() {
      this.search = "";
      this.Filter_status = "";
      this.Filter_warehouse = "";
      this.Filter_purchase_status = "";
      this.Filter_sale_status = "";
      this.updateParams({ page: 1 });
      this.loadSerials(1);
    },
    loadSerials(page = 1) {
      NProgress.start();
      NProgress.set(0.1);
      axios
        .get("report/serial_numbers", {
          params: {
            search: this.search || undefined,
            status: this.Filter_status || undefined,
            warehouse_id: this.Filter_warehouse || undefined,
            purchase_status: this.Filter_purchase_status || undefined,
            sale_status: this.Filter_sale_status || undefined,
            limit: this.serverParams.perPage,
            page: page,
          },
        })
        .then(res => {
          const data = res.data || {};
          this.serials = Array.isArray(data.serials) ? data.serials : [];
          this.totalRows = Number(data.total || 0);
          if (data.summary) this.summary = data.summary;
          if (Array.isArray(data.warehouses)) this.warehouses = data.warehouses;
          this.isLoading = false;
          NProgress.done();
        })
        .catch(() => {
          this.serials = [];
          this.totalRows = 0;
          this.isLoading = false;
          NProgress.done();
        });
    },
    sellSerial(row) {
      if (!row || !row.serial_no) return;
      const query = { serial: row.serial_no };
      if (row.warehouse_id) query.warehouse_id = row.warehouse_id;
      this.$router.push({ path: "/app/pos", query });
    },
    openSerialSidebar(row) {
      this.selectedSerial = row;
      this.sidebarOpen = true;
      this.historyLoading = true;
      this.history = [];
      axios
        .get(`products/serials/${row.id}/history`)
        .then(res => {
          this.history = (res.data && res.data.histories) || [];
        })
        .catch(() => {
          this.history = [];
        })
        .then(() => {
          this.historyLoading = false;
        });
    },
    formatStatus(status) {
      return String(status || "available").replace(/_/g, " ");
    },
    statusBadgeVariant(status) {
      switch (status) {
        case "available": return "success";
        case "sold": return "info";
        case "in_service": return "warning";
        case "returned_to_supplier":
        case "adjusted_out": return "danger";
        default: return "secondary";
      }
    },
    paymentBadgeVariant(status) {
      if (status === "paid") return "success";
      if (status === "partial") return "warning";
      return "danger";
    },
  },
  created() {
    this.loadSerials(1);
  },
};
</script>

<style scoped>
.sn-report-card {
  border-radius: 14px;
  border: 1px solid var(--app-border);
  background: var(--app-surface);
}
.sn-summary-card {
  background: var(--app-surface);
  border: 1px solid var(--app-border);
  border-radius: 14px;
  padding: 16px 18px;
  cursor: pointer;
  transition: border-color 0.2s ease, background-color 0.2s ease;
}
.sn-summary-card.active {
  border-color: var(--primary-color);
  background: var(--primary-color-soft);
}
.sn-summary-label {
  font-size: 12px;
  font-weight: 600;
  color: var(--app-muted);
  text-transform: uppercase;
  letter-spacing: 0.4px;
}
.sn-summary-value {
  font-size: 24px;
  font-weight: 700;
  margin-top: 4px;
}
.sn-detail-box {
  background: var(--app-surface-2);
  border: 1px solid var(--app-border);
  border-radius: 12px;
  padding: 14px;
}
.sn-timeline-item {
  border-left: 2px solid var(--app-border);
  padding-left: 12px;
  margin-bottom: 12px;
}
</style>
