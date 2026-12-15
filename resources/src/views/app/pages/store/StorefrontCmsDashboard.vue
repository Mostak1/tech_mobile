<template>
  <div class="main-content">
    <breadcumb page="Storefront CMS" :folder="$t('Store')" />

    <div v-if="loading" class="loading_page spinner spinner-primary mr-3"></div>

    <div v-else>
      <!-- 4 Summary Cards -->
      <b-row class="mb-4">
        <b-col lg="3" md="6" sm="6" class="mb-3">
          <b-card class="card-icon-bg card-icon-bg-primary o-hidden h-100 shadow-sm">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <p class="text-muted mt-1 mb-0 small text-uppercase font-weight-bold">Custom Pages</p>
                <p class="text-primary text-24 line-height-1 mb-1 font-weight-bold">{{ counts.pages }}</p>
                <router-link to="/app/Store/CmsPages" class="small text-primary">Manage pages &rarr;</router-link>
              </div>
              <lucide-icon name="file-text" size="34" class="text-primary" />
            </div>
          </b-card>
        </b-col>

        <b-col lg="3" md="6" sm="6" class="mb-3">
          <b-card class="card-icon-bg card-icon-bg-primary o-hidden h-100 shadow-sm">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <p class="text-muted mt-1 mb-0 small text-uppercase font-weight-bold">Blog Posts</p>
                <p class="text-info text-24 line-height-1 mb-1 font-weight-bold">{{ counts.blogs }}</p>
                <router-link to="/app/Store/CmsBlogs" class="small text-info">Manage articles &rarr;</router-link>
              </div>
              <lucide-icon name="book-open" size="34" class="text-info" />
            </div>
          </b-card>
        </b-col>

        <b-col lg="3" md="6" sm="6" class="mb-3">
          <b-card class="card-icon-bg card-icon-bg-primary o-hidden h-100 shadow-sm">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <p class="text-muted mt-1 mb-0 small text-uppercase font-weight-bold">Coupons</p>
                <p class="text-success text-24 line-height-1 mb-1 font-weight-bold">{{ counts.coupons }}</p>
                <router-link to="/app/Store/CmsMarketing" class="small text-success">Manage coupons &rarr;</router-link>
              </div>
              <lucide-icon name="tag" size="34" class="text-success" />
            </div>
          </b-card>
        </b-col>

        <b-col lg="3" md="6" sm="6" class="mb-3">
          <b-card class="card-icon-bg card-icon-bg-primary o-hidden h-100 shadow-sm">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <p class="text-muted mt-1 mb-0 small text-uppercase font-weight-bold">Reviews</p>
                <p class="text-warning text-24 line-height-1 mb-1 font-weight-bold">{{ counts.reviews }}</p>
                <router-link to="/app/Store/CmsMarketing" class="small text-warning">Moderate reviews &rarr;</router-link>
              </div>
              <lucide-icon name="star" size="34" class="text-warning" />
            </div>
          </b-card>
        </b-col>
      </b-row>

      <!-- Quick Actions -->
      <b-card class="shadow-sm mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
          <h5 class="mb-0">Quick Actions</h5>
          <b-button variant="outline-primary" size="sm" :disabled="seeding" @click="seedDemo">
            <lucide-icon name="database-zap" size="15" class="mr-1" />
            {{ seeding ? 'Seeding Demo Data...' : 'Seed Default CMS Demo' }}
          </b-button>
        </div>

        <b-row>
          <b-col md="3" sm="6" class="mb-2">
            <b-button block variant="outline-primary" class="text-left py-3" @click="$router.push('/app/Store/CmsPages')">
              <div class="font-weight-bold">Custom Pages</div>
              <div class="small text-muted">About Us, Terms, Privacy, FAQ</div>
            </b-button>
          </b-col>
          <b-col md="3" sm="6" class="mb-2">
            <b-button block variant="outline-info" class="text-left py-3" @click="$router.push('/app/Store/CmsBlogs')">
              <div class="font-weight-bold">Blogs &amp; Categories</div>
              <div class="small text-muted">Publish articles &amp; guides</div>
            </b-button>
          </b-col>
          <b-col md="3" sm="6" class="mb-2">
            <b-button block variant="outline-success" class="text-left py-3" @click="$router.push('/app/Store/CmsMarketing')">
              <div class="font-weight-bold">Coupons, Reviews &amp; CAPI</div>
              <div class="small text-muted">Promo codes &amp; Meta logs</div>
            </b-button>
          </b-col>
          <b-col md="3" sm="6" class="mb-2">
            <b-button block variant="outline-secondary" class="text-left py-3" @click="$router.push('/app/Store/Settings')">
              <div class="font-weight-bold">Theme &amp; Site Settings</div>
              <div class="small text-muted">Shipping, Pixel, GTM, WhatsApp</div>
            </b-button>
          </b-col>
        </b-row>
      </b-card>

      <b-alert show variant="info" class="mb-0">
        <strong>Live Storefront Synchronization:</strong> Every page, blog post, coupon, shipping rule, and tracking ID saved here is served immediately through the Storefront API.
      </b-alert>
    </div>
  </div>
</template>

<script>
export default {
  metaInfo: { title: 'Storefront CMS Dashboard' },
  data() {
    return {
      loading: true,
      seeding: false,
      counts: { pages: 0, blogs: 0, coupons: 0, reviews: 0 },
    };
  },
  created() {
    this.loadCounts();
  },
  methods: {
    async loadCounts() {
      this.loading = true;
      try {
        const [p, b, c, r] = await Promise.all([
          axios.get('admin/store/cms/pages'),
          axios.get('admin/store/cms/blogs'),
          axios.get('admin/store/cms/coupons'),
          axios.get('admin/store/cms/reviews'),
        ]);
        this.counts = {
          pages: (p.data.data || []).length,
          blogs: (b.data.data || []).length,
          coupons: (c.data.data || []).length,
          reviews: (r.data.data || []).length,
        };
      } catch (e) {
        this.$root.$bvToast.toast('Failed to load CMS summary.', { title: 'Error', variant: 'danger', solid: true });
      } finally {
        this.loading = false;
      }
    },
    async seedDemo() {
      this.seeding = true;
      try {
        const res = await axios.post('admin/store/cms/seed-demo');
        this.$root.$bvToast.toast(res.data.message || 'Demo CMS data seeded.', { title: 'Success', variant: 'success', solid: true });
        this.loadCounts();
      } catch (e) {
        this.$root.$bvToast.toast('Could not seed demo data.', { title: 'Error', variant: 'danger', solid: true });
      } finally {
        this.seeding = false;
      }
    },
  },
};
</script>
