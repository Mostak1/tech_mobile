<template>
  <div class="main-content">
    <breadcumb page="Coupons, Reviews & CAPI Logs" :folder="$t('Store')" />

    <b-card class="shadow-sm">
      <b-tabs content-class="mt-3">
        <!-- TAB 1: COUPONS -->
        <b-tab title="Coupons" active>
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Promo Coupons</h5>
            <b-button variant="primary" size="sm" @click="openCouponCreate">+ Add Coupon</b-button>
          </div>
          <div class="table-responsive">
            <table class="table table-hover table-bordered mb-0">
              <thead class="thead-light">
                <tr>
                  <th>Code</th>
                  <th>Type</th>
                  <th>Value</th>
                  <th>Min Order</th>
                  <th>Used</th>
                  <th>Status</th>
                  <th class="text-right">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="!coupons.length"><td colspan="7" class="text-center text-muted py-4">No coupons yet.</td></tr>
                <tr v-for="c in coupons" :key="c.id">
                  <td><strong>{{ c.code }}</strong></td>
                  <td class="text-capitalize">{{ c.type }}</td>
                  <td>{{ c.type === 'percent' ? c.value + '%' : c.value }}</td>
                  <td>{{ c.min_order }}</td>
                  <td>{{ c.used_count }}{{ c.usage_limit ? ' / ' + c.usage_limit : '' }}</td>
                  <td><b-badge :variant="c.is_active ? 'success' : 'secondary'">{{ c.is_active ? 'Active' : 'Inactive' }}</b-badge></td>
                  <td class="text-right text-nowrap">
                    <b-button size="sm" variant="outline-info" class="mr-1" @click="openDrawer('Coupon Details', c)">View</b-button>
                    <b-button size="sm" variant="outline-primary" class="mr-1" @click="openCouponEdit(c)">Edit</b-button>
                    <b-button size="sm" variant="outline-danger" @click="deleteCoupon(c)">Delete</b-button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </b-tab>

        <!-- TAB 2: REVIEWS -->
        <b-tab title="Product Reviews">
          <div class="table-responsive">
            <table class="table table-hover table-bordered mb-0">
              <thead class="thead-light">
                <tr>
                  <th>Product ID</th>
                  <th>Reviewer</th>
                  <th>Rating</th>
                  <th>Status</th>
                  <th class="text-right">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="!reviews.length"><td colspan="5" class="text-center text-muted py-4">No reviews yet.</td></tr>
                <tr v-for="r in reviews" :key="r.id">
                  <td>#{{ r.product_id }}</td>
                  <td>{{ r.reviewer_name }}</td>
                  <td>{{ r.rating }} / 5</td>
                  <td><b-badge :variant="r.is_approved ? 'success' : 'warning'">{{ r.is_approved ? 'Approved' : 'Hidden' }}</b-badge></td>
                  <td class="text-right text-nowrap">
                    <b-button size="sm" variant="outline-info" class="mr-1" @click="openDrawer('Review Details', r)">View</b-button>
                    <b-button size="sm" variant="outline-secondary" class="mr-1" @click="toggleReview(r)">
                      {{ r.is_approved ? 'Hide' : 'Approve' }}
                    </b-button>
                    <b-button size="sm" variant="outline-danger" @click="deleteReview(r)">Delete</b-button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </b-tab>

        <!-- TAB 3: META CAPI LOGS -->
        <b-tab title="Meta CAPI Logs">
          <div class="table-responsive">
            <table class="table table-hover table-bordered mb-0">
              <thead class="thead-light">
                <tr>
                  <th>Order ID</th>
                  <th>Event</th>
                  <th>Event ID</th>
                  <th>Status</th>
                  <th class="text-right">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="!metaLogs.length"><td colspan="5" class="text-center text-muted py-4">No Meta CAPI events logged yet.</td></tr>
                <tr v-for="m in metaLogs" :key="m.id">
                  <td>#{{ m.online_order_id || '—' }}</td>
                  <td>{{ m.event_name }}</td>
                  <td><code>{{ m.event_id }}</code></td>
                  <td><b-badge :variant="m.status === 'sent' ? 'success' : 'danger'">{{ m.status }}</b-badge></td>
                  <td class="text-right">
                    <b-button size="sm" variant="outline-info" @click="openDrawer('Meta CAPI Log', m)">View</b-button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </b-tab>
      </b-tabs>
    </b-card>

    <!-- Coupon Create / Edit Modal -->
    <b-modal id="coupon-modal" :title="couponForm.id ? 'Edit Coupon' : 'Add Coupon'" hide-footer>
      <b-form @submit.prevent="saveCoupon">
        <b-row>
          <b-col md="6">
            <b-form-group label="Coupon Code *">
              <b-form-input v-model.trim="couponForm.code" required placeholder="e.g. WELCOME10" />
            </b-form-group>
          </b-col>
          <b-col md="6">
            <b-form-group label="Discount Type">
              <b-form-select v-model="couponForm.type" :options="[{value:'percent',text:'Percentage (%)'},{value:'fixed',text:'Fixed Amount'}]" />
            </b-form-group>
          </b-col>
          <b-col md="4">
            <b-form-group label="Value *">
              <b-form-input type="number" step="0.01" min="0" v-model.number="couponForm.value" required />
            </b-form-group>
          </b-col>
          <b-col md="4">
            <b-form-group label="Min Order">
              <b-form-input type="number" step="0.01" min="0" v-model.number="couponForm.min_order" />
            </b-form-group>
          </b-col>
          <b-col md="4">
            <b-form-group label="Max Discount">
              <b-form-input type="number" step="0.01" min="0" v-model.number="couponForm.max_discount" />
            </b-form-group>
          </b-col>
          <b-col md="6">
            <b-form-group label="Usage Limit">
              <b-form-input type="number" min="1" v-model.number="couponForm.usage_limit" />
            </b-form-group>
          </b-col>
          <b-col md="6" class="d-flex align-items-center">
            <b-form-checkbox v-model="couponForm.is_active" switch>Active</b-form-checkbox>
          </b-col>
        </b-row>
        <div class="d-flex justify-content-end mt-3">
          <b-button variant="outline-secondary" class="mr-2" @click="$bvModal.hide('coupon-modal')">Cancel</b-button>
          <b-button type="submit" variant="primary" :disabled="saving">{{ saving ? 'Saving...' : 'Save Coupon' }}</b-button>
        </div>
      </b-form>
    </b-modal>

    <!-- View Right Sidebar -->
    <b-sidebar id="marketing-view-sidebar" :title="drawerTitle" right shadow width="420px">
      <div v-if="drawerItem" class="p-3">
        <pre class="bg-light p-3 rounded small mb-0" style="white-space: pre-wrap;">{{ JSON.stringify(drawerItem, null, 2) }}</pre>
      </div>
    </b-sidebar>
  </div>
</template>

<script>
export default {
  metaInfo: { title: 'Storefront Marketing & Logs' },
  data() {
    return {
      saving: false,
      coupons: [],
      reviews: [],
      metaLogs: [],
      couponForm: { id: null, code: '', type: 'percent', value: 10, min_order: 0, max_discount: null, usage_limit: null, is_active: true },
      drawerTitle: 'Details',
      drawerItem: null,
    };
  },
  created() {
    this.loadAll();
  },
  methods: {
    async loadAll() {
      const [c, r, m] = await Promise.all([
        axios.get('admin/store/cms/coupons'),
        axios.get('admin/store/cms/reviews'),
        axios.get('admin/store/cms/meta-logs'),
      ]);
      this.coupons = c.data.data || [];
      this.reviews = r.data.data || [];
      this.metaLogs = m.data.data || [];
    },
    openCouponCreate() {
      this.couponForm = { id: null, code: '', type: 'percent', value: 10, min_order: 0, max_discount: null, usage_limit: null, is_active: true };
      this.$bvModal.show('coupon-modal');
    },
    openCouponEdit(c) {
      this.couponForm = {
        id: c.id,
        code: c.code,
        type: c.type,
        value: Number(c.value),
        min_order: Number(c.min_order || 0),
        max_discount: c.max_discount != null ? Number(c.max_discount) : null,
        usage_limit: c.usage_limit != null ? Number(c.usage_limit) : null,
        is_active: Boolean(c.is_active),
      };
      this.$bvModal.show('coupon-modal');
    },
    async saveCoupon() {
      this.saving = true;
      try {
        if (this.couponForm.id) await axios.put(`admin/store/cms/coupons/${this.couponForm.id}`, this.couponForm);
        else await axios.post('admin/store/cms/coupons', this.couponForm);
        this.$bvModal.hide('coupon-modal');
        this.$root.$bvToast.toast('Coupon saved.', { title: 'Success', variant: 'success', solid: true });
        this.loadAll();
      } catch (e) {
        this.$root.$bvToast.toast((e.response && e.response.data && e.response.data.message) || 'Failed.', { title: 'Error', variant: 'danger', solid: true });
      } finally {
        this.saving = false;
      }
    },
    async deleteCoupon(c) {
      if (!confirm(`Delete coupon "${c.code}"?`)) return;
      await axios.delete(`admin/store/cms/coupons/${c.id}`);
      this.loadAll();
    },
    async toggleReview(r) {
      await axios.patch(`admin/store/cms/reviews/${r.id}/toggle`);
      this.loadAll();
    },
    async deleteReview(r) {
      if (!confirm('Delete this review?')) return;
      await axios.delete(`admin/store/cms/reviews/${r.id}`);
      this.loadAll();
    },
    openDrawer(title, item) {
      this.drawerTitle = title;
      this.drawerItem = item;
      this.$root.$emit('bv::toggle::collapse', 'marketing-view-sidebar');
    },
  },
};
</script>
