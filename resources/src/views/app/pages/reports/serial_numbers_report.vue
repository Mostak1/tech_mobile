<template>
  <div class="main-content">
    <breadcumb :page="$t('Serial_Numbers_Report') || 'Serial Numbers Report'" :folder="$t('Reports')" />

    <!-- Summary Cards -->
    <b-row class="mb-3">
      <b-col lg="3" md="6" sm="6" class="mb-3">
        <div
          class="sn-summary-card"
          :class="{ active: statusFilter === '' }"
          @click="setStatusFilter('')"
        >
          <div class="sn-summary-label">{{ $t('Total') || 'Total Serials' }}</div>
          <div class="sn-summary-value text-primary">{{ summary.total }}</div>
        </div>
      </b-col>
      <b-col lg="3" md="6" sm="6" class="mb-3">
        <div
          class="sn-summary-card"
          :class="{ active: statusFilter === 'available' }"
          @click="setStatusFilter('available')"
        >
          <div class="sn-summary-label">{{ $t('Available') || 'Available (In Stock)' }}</div>
          <div class="sn-summary-value text-success">{{ summary.available }}</div>
        </div>
      </b-col>
      <b-col lg="3" md="6" sm="6" class="mb-3">
        <div
          class="sn-summary-card"
          :class="{ active: statusFilter === 'sold' }"
          @click="setStatusFilter('sold')"
        >
          <div class="sn-summary-label">{{ $t('Sold') || 'Sold' }}</div>
          <div class="sn-summary-value text-info">{{ summary.sold }}</div>
        </div>
      </b-col>
      <b-col lg="3" md="6" sm="6" class="mb-3">
        <div
          class="sn-summary-card"
          :class="{ active: statusFilter === 'in_service' }"
          @click="setStatusFilter('in_service')"
        >
          <div class="sn-summary-label">{{ $t('In_Service') || 'In Service / Other' }}</div>
          <div class="sn-summary-value text-warning">
            {{ summary.in_service + summary.returned_to_supplier + summary.adjusted_out }}
          </div>
        </div>
      </b-col>
    </b-row>

    <!-- Main Report Card -->
    <b-card class="sn-report-card">
      <!-- Filters -->
      <b-row class="mb-3 align-items-end">
        <b-col lg="4" md="6" sm="12" class="mb-2">
          <label class="sn-filter-label">{{ $t('Search') || 'Search' }}</label>
          <b-form-input
            v-model="search"
            @input="debouncedLoad"
            :placeholder="$t('Search_serial_product_ref') || 'Serial No, Product Name/Code, Sale/Purchase Ref, Customer...'"
          />
        </b-col>
        <b-col lg="3" md="6" sm="12" class="mb-2">
          <label class="sn-filter-label">{{ $t('Status') || 'Serial Status' }}</label>
          <b-form-select v-model="statusFilter" @change="onFilterChange" :options="statusOptions" />
        </b-col>
        <b-col lg="3" md="6" sm="12" class="mb-2">
          <label class="sn-filter-label">{{ $t('Warehouse') || 'Warehouse' }}</label>
          <b-form-select v-model="warehouseId" @change="onFilterChange" :options="warehouseOptions" />
        </b-col>
        <b-col lg="2" md="6" sm="12" class="mb-2 d-flex justify-content-md-end">
          <b-button variant="outline-secondary" class="w-100" @click="resetFilters">
            <lucide-icon name="rotate-ccw" style="width: 14px; height: 14px;" class="mr-1" />
            {{ $t('Reset') || 'Reset' }}
          </b-button>
        </b-col>
      </b-row>

      <!-- Loading -->
      <div v-if="isLoading" class="text-center py-5">
        <div class="spinner spinner-primary mr-2 d-inline-block"></div>
        <span class="text-muted">{{ $t('Loading') || 'Loading...' }}</span>
      </div>

      <!-- Empty -->
      <div v-else-if="!serials.length" class="text-center py-5 text-muted">
        <lucide-icon name="scan-barcode" style="width: 36px; height: 36px; opacity: 0.4;" class="mb-2" />
        <div>{{ $t('No_serial_numbers_found') || 'No serial numbers found matching your filters.' }}</div>
      </div>

      <!-- Table -->
      <div v-else class="table-responsive">
        <table class="table table-hover sn-table mb-0">
          <thead>
            <tr>
              <th>{{ $t('Serial_Number') || 'Serial Number' }}</th>
              <th>{{ $t('Product') || 'Product' }}</th>
              <th>{{ $t('Status') || 'Status' }}</th>
              <th>{{ $t('Warehouse') || 'Warehouse' }}</th>
              <th>{{ $t('Purchase') || 'Purchase Status' }}</th>
              <th>{{ $t('Sale') || 'Sell Status' }}</th>
              <th>{{ $t('Warranty') || 'Warranty' }}</th>
              <th class="text-center">{{ $t('Action') || 'Action' }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in serials" :key="row.id">
              <td>
                <a
                  href="#"
                  class="font-weight-bold text-primary"
                  @click.prevent="openSerialSidebar(row)"
                >
                  {{ row.serial_no }}
                </a>
              </td>
              <td>
                <router-link
                  v-if="row.product_id"
                  :to="'/app/products/detail/' + row.product_id"
                  class="font-weight-bold text-body"
                >
                  {{ row.product_name || '—' }}
                </router-link>
                <span v-else>{{ row.product_name || '—' }}</span>
                <div class="small text-muted" v-if="row.product_code || row.variant">
                  <span v-if="row.product_code">{{ row.product_code }}</span>
                  <span v-if="row.variant"> · {{ row.variant }}</span>
                </div>
              </td>
              <td>
                <b-badge :variant="statusBadgeVariant(row.status)" pill>
                  {{ formatStatus(row.status) }}
                </b-badge>
              </td>
              <td>{{ row.warehouse || '—' }}</td>
              <td>
                <div v-if="row.purchase_ref">
                  <router-link
                    v-if="row.purchase_id"
                    :to="'/app/purchases/detail/' + row.purchase_id"
                    class="font-weight-bold text-body"
                  >
                    {{ row.purchase_ref }}
                  </router-link>
                  <span v-else class="font-weight-bold">{{ row.purchase_ref }}</span>
                  <div class="small text-muted">
                    <span v-if="row.supplier">{{ row.supplier }}</span>
                    <span v-if="row.purchase_date"> · {{ row.purchase_date }}</span>
                  </div>
                  <div class="mt-1 d-flex flex-wrap" style="gap: 4px;">
                    <b-badge v-if="row.purchase_status" variant="light" class="border">
                      {{ row.purchase_status }}
                    </b-badge>
                    <b-badge
                      v-if="row.purchase_payment_status"
                      :variant="paymentBadgeVariant(row.purchase_payment_status)"
                    >
                      {{ row.purchase_payment_status }}
                    </b-badge>
                  </div>
                </div>
                <span v-else class="text-muted">—</span>
              </td>
              <td>
                <div v-if="row.sale_ref">
                  <router-link
                    v-if="row.sale_id"
                    :to="'/app/sales/detail/' + row.sale_id"
                    class="font-weight-bold text-body"
                  >
                    {{ row.sale_ref }}
                  </router-link>
                  <span v-else class="font-weight-bold">{{ row.sale_ref }}</span>
                  <div class="small text-muted">
                    <span v-if="row.customer">{{ row.customer }}</span>
                    <span v-if="row.customer_phone"> ({{ row.customer_phone }})</span>
                    <span v-if="row.sale_date"> · {{ row.sale_date }}</span>
                  </div>
                  <div class="mt-1 d-flex flex-wrap" style="gap: 4px;">
                    <b-badge v-if="row.sale_status" variant="light" class="border">
                      {{ row.sale_status }}
                    </b-badge>
                    <b-badge
                      v-if="row.sale_payment_status"
                      :variant="paymentBadgeVariant(row.sale_payment_status)"
                    >
                      {{ row.sale_payment_status }}
                    </b-badge>
                  </div>
                </div>
                <span v-else class="text-muted small">{{ $t('Not_Sold') || 'Not Sold' }}</span>
              </td>
              <td>{{ row.warranty_expiry || '—' }}</td>
              <td class="text-center" style="white-space: nowrap;">
                <div class="d-inline-flex align-items-center" style="gap: 6px;">
                  <b-button
                    v-if="row.status === 'available'"
                    size="sm"
                    variant="primary"
                    @click="sellSerial(row)"
                    :title="$t('Sell') || 'Sell via POS'"
                  >
                    <lucide-icon name="shopping-cart" style="width: 13px; height: 13px;" class="mr-1" />
                    {{ $t('Sell') || 'Sell' }}
                  </b-button>
                  <b-button
                    size="sm"
                    variant="outline-secondary"
                    @click="openSerialSidebar(row)"
                    :title="$t('View_Timeline') || 'View Details & Timeline'"
                  >
                    <lucide-icon name="clock" style="width: 14px; height: 14px;" />
                  </b-button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div v-if="totalRows > perPage" class="d-flex justify-content-between align-items-center mt-3 flex-wrap" style="gap: 10px;">
        <div class="small text-muted">
          Showing {{ (currentPage - 1) * perPage + 1 }} to {{ Math.min(currentPage * perPage, totalRows) }} of {{ totalRows }}
        </div>
        <b-pagination
          v-model="currentPage"
          :total-rows="totalRows"
          :per-page="perPage"
          @change="handlePageChange"
          size="sm"
          class="my-0"
        />
      </div>
    </b-card>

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
export default {
  metaInfo: {
    title: "Serial Numbers Report"
  },
  data() {
    return {
      isLoading: false,
      serials: [],
      totalRows: 0,
      currentPage: 1,
      perPage: 15,
      search: "",
      statusFilter: "",
      warehouseId: "",
      warehouses: [],
      searchTimer: null,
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
    statusOptions() {
      return [
        { value: "", text: this.$t("All") || "All Statuses" },
        { value: "available", text: this.$t("available") || "Available" },
        { value: "sold", text: this.$t("sold") || "Sold" },
        { value: "in_service", text: this.$t("in_service") || "In Service" },
        { value: "returned_to_supplier", text: this.$t("returned_to_supplier") || "Returned to Supplier" },
        { value: "adjusted_out", text: this.$t("adjusted_out") || "Adjusted Out" },
      ];
    },
    warehouseOptions() {
      const opts = [{ value: "", text: this.$t("All_Warehouses") || "All Warehouses" }];
      (this.warehouses || []).forEach(w => {
        opts.push({ value: w.id, text: w.name });
      });
      return opts;
    },
  },
  methods: {
    loadSerials() {
      this.isLoading = true;
      axios
        .get("report/serial_numbers", {
          params: {
            search: this.search || undefined,
            status: this.statusFilter || undefined,
            warehouse_id: this.warehouseId || undefined,
            limit: this.perPage,
            page: this.currentPage,
          },
        })
        .then(res => {
          const data = res.data || {};
          this.serials = Array.isArray(data.serials) ? data.serials : [];
          this.totalRows = Number(data.total || 0);
          if (data.summary) this.summary = data.summary;
          if (Array.isArray(data.warehouses)) this.warehouses = data.warehouses;
        })
        .catch(() => {
          this.serials = [];
          this.totalRows = 0;
        })
        .then(() => {
          this.isLoading = false;
        });
    },
    debouncedLoad() {
      if (this.searchTimer) clearTimeout(this.searchTimer);
      this.searchTimer = setTimeout(() => {
        this.currentPage = 1;
        this.loadSerials();
      }, 300);
    },
    onFilterChange() {
      this.currentPage = 1;
      this.loadSerials();
    },
    setStatusFilter(status) {
      this.statusFilter = status;
      this.currentPage = 1;
      this.loadSerials();
    },
    resetFilters() {
      this.search = "";
      this.statusFilter = "";
      this.warehouseId = "";
      this.currentPage = 1;
      this.loadSerials();
    },
    handlePageChange(page) {
      this.currentPage = page;
      this.loadSerials();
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
    this.loadSerials();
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
.sn-filter-label {
  font-size: 12px;
  font-weight: 600;
  color: var(--app-muted);
  margin-bottom: 4px;
}
.sn-table th {
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: 0.4px;
  color: var(--app-muted);
  border-top: none;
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
