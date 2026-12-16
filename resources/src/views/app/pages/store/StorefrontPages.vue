<template>
  <div class="main-content">
    <breadcumb page="Custom Pages" :folder="$t('Store')" />

    <b-card class="shadow-sm">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
          <h5 class="mb-0">Storefront Custom Pages</h5>
          <small class="text-muted">Saved changes are available on the storefront immediately.</small>
        </div>
        <div>
          <b-button variant="outline-secondary" size="sm" class="mr-2" @click="$router.push('/app/Store/Settings')">
            Contact Us Settings
          </b-button>
          <b-button variant="outline-info" size="sm" class="mr-2" :disabled="seeding" @click="seedDefaults">
            {{ seeding ? 'Loading...' : 'Load Default Pages' }}
          </b-button>
          <b-button variant="primary" size="sm" @click="openCreateModal">
            + Add Page
          </b-button>
        </div>
      </div>

      <div v-if="loading" class="text-center py-4">
        <b-spinner variant="primary" />
      </div>

      <div v-else class="table-responsive">
        <table class="table table-hover table-bordered mb-0">
          <thead class="thead-light">
            <tr>
              <th>Title</th>
              <th>URL Slug</th>
              <th>Status</th>
              <th>Last Updated</th>
              <th class="text-right">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!pages.length">
              <td colspan="5" class="text-center text-muted py-4">No custom pages created yet.</td>
            </tr>
            <tr v-for="p in pages" :key="p.id">
              <td class="font-weight-bold">{{ p.title }}</td>
              <td><code>{{ p.slug }}</code></td>
              <td>
                <b-badge :variant="p.is_published ? 'success' : 'secondary'">
                  {{ p.is_published ? 'Published' : 'Draft' }}
                </b-badge>
              </td>
              <td>{{ formatDate(p.updated_at) }}</td>
              <td class="text-right text-nowrap">
                <b-button size="sm" variant="outline-info" class="mr-1" @click="openViewSidebar(p)">View</b-button>
                <b-button size="sm" variant="outline-primary" class="mr-1" @click="openEditModal(p)">Edit</b-button>
                <b-button size="sm" variant="outline-danger" @click="deletePage(p)">Delete</b-button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </b-card>

    <!-- Create / Edit Popup Modal -->
    <b-modal id="page-modal" size="lg" :title="form.id ? 'Edit Custom Page' : 'Create Custom Page'" hide-footer>
      <b-form @submit.prevent="savePage">
        <b-row>
          <b-col md="6">
            <b-form-group label="Page Title *">
              <b-form-input v-model.trim="form.title" required placeholder="e.g. About Us" />
            </b-form-group>
          </b-col>
          <b-col md="6">
            <b-form-group label="URL Slug" description="Leave blank to auto-generate from title (e.g. about-us)">
              <b-form-input v-model.trim="form.slug" placeholder="e.g. about-us" />
            </b-form-group>
          </b-col>
        </b-row>

        <b-form-group label="Page Content">
          <rich-text-editor v-model="form.content" editor-id="cms-page-editor" />
        </b-form-group>

        <b-row class="align-items-center">
          <b-col md="6">
            <b-form-checkbox v-model="form.is_published" switch>Published on Storefront</b-form-checkbox>
          </b-col>
          <b-col md="6">
            <b-form-group label="Sort Order" class="mb-0">
              <b-form-input type="number" v-model.number="form.sort_order" />
            </b-form-group>
          </b-col>
        </b-row>

        <div class="d-flex justify-content-end mt-4">
          <b-button variant="outline-secondary" class="mr-2" @click="$bvModal.hide('page-modal')">Cancel</b-button>
          <b-button type="submit" variant="primary" :disabled="saving">
            {{ saving ? 'Saving...' : 'Save Page' }}
          </b-button>
        </div>
      </b-form>
    </b-modal>

    <!-- View Right Sidebar -->
    <b-sidebar id="page-view-sidebar" title="Page Preview" right shadow width="440px">
      <div v-if="viewing" class="p-3">
        <h5 class="font-weight-bold mb-1">{{ viewing.title }}</h5>
        <div class="mb-3">
          <code class="mr-2">/pages/{{ viewing.slug }}</code>
          <b-badge :variant="viewing.is_published ? 'success' : 'secondary'">
            {{ viewing.is_published ? 'Published' : 'Draft' }}
          </b-badge>
        </div>
        <hr />
        <div class="border rounded p-3 bg-light" v-html="viewing.content || '<em>No content</em>'"></div>
      </div>
    </b-sidebar>
  </div>
</template>

<script>
import RichTextEditor from '../../../../components/RichTextEditor.vue';

export default {
  metaInfo: { title: 'Storefront Custom Pages' },
  components: { RichTextEditor },
  data() {
    return {
      loading: true,
      saving: false,
      seeding: false,
      pages: [],
      viewing: null,
      form: { id: null, title: '', slug: '', content: '', is_published: true, sort_order: 0 },
    };
  },
  created() {
    this.fetchPages();
  },
  methods: {
    async seedDefaults() {
      this.seeding = true;
      try {
        const res = await axios.post('admin/store/cms/pages/seed-defaults');
        this.$root.$bvToast.toast((res.data && res.data.message) || 'Default pages loaded.', { title: 'Success', variant: 'success', solid: true });
        await this.fetchPages();
      } catch (e) {
        this.$root.$bvToast.toast((e.response && e.response.data && e.response.data.message) || 'Failed to load defaults.', { title: 'Error', variant: 'danger', solid: true });
      } finally {
        this.seeding = false;
      }
    },
    async fetchPages() {
      this.loading = true;
      try {
        const res = await axios.get('admin/store/cms/pages');
        this.pages = res.data.data || [];
      } finally {
        this.loading = false;
      }
    },
    openCreateModal() {
      this.form = { id: null, title: '', slug: '', content: '', is_published: true, sort_order: 0 };
      this.$bvModal.show('page-modal');
    },
    openEditModal(p) {
      this.form = {
        id: p.id,
        title: p.title,
        slug: p.slug,
        content: p.content || '',
        is_published: Boolean(p.is_published),
        sort_order: Number(p.sort_order || 0),
      };
      this.$bvModal.show('page-modal');
    },
    openViewSidebar(p) {
      this.viewing = p;
      this.$root.$emit('bv::toggle::collapse', 'page-view-sidebar');
    },
    async savePage() {
      this.saving = true;
      try {
        if (this.form.id) {
          await axios.put(`admin/store/cms/pages/${this.form.id}`, this.form);
        } else {
          await axios.post('admin/store/cms/pages', this.form);
        }
        this.$bvModal.hide('page-modal');
        this.$root.$bvToast.toast('Page saved successfully.', { title: 'Success', variant: 'success', solid: true });
        this.fetchPages();
      } catch (e) {
        this.$root.$bvToast.toast((e.response && e.response.data && e.response.data.message) || 'Save failed.', { title: 'Error', variant: 'danger', solid: true });
      } finally {
        this.saving = false;
      }
    },
    async deletePage(p) {
      if (!confirm(`Delete page "${p.title}"?`)) return;
      await axios.delete(`admin/store/cms/pages/${p.id}`);
      this.$root.$bvToast.toast('Page deleted.', { title: 'Success', variant: 'success', solid: true });
      this.fetchPages();
    },
    formatDate(val) {
      return val ? String(val).slice(0, 16).replace('T', ' ') : '—';
    },
  },
};
</script>
