<template>
  <div class="main-content">
    <breadcumb page="Blogs & Categories" :folder="$t('Store')" />

    <b-card class="shadow-sm">
      <b-tabs content-class="mt-3">
        <!-- TAB 1: BLOG POSTS -->
        <b-tab title="Blog Posts" active>
          <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <div>
              <h5 class="mb-0">Blog Posts</h5>
              <small class="text-muted">Saved changes are available on the storefront immediately.</small>
            </div>
            <b-button variant="primary" size="sm" @click="openBlogCreate">+ Add Blog Post</b-button>
          </div>

          <div class="table-responsive">
            <table class="table table-hover table-bordered mb-0">
              <thead class="thead-light">
                <tr>
                  <th>Title</th>
                  <th>Slug</th>
                  <th>Category</th>
                  <th>Status</th>
                  <th class="text-right">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="!blogs.length">
                  <td colspan="5" class="text-center text-muted py-4">No blog posts yet.</td>
                </tr>
                <tr v-for="b in blogs" :key="b.id">
                  <td class="font-weight-bold">{{ b.title }}</td>
                  <td><code>{{ b.slug }}</code></td>
                  <td>{{ b.category ? b.category.name : '—' }}</td>
                  <td>
                    <b-badge :variant="b.is_published ? 'success' : 'secondary'">
                      {{ b.is_published ? 'Published' : 'Draft' }}
                    </b-badge>
                  </td>
                  <td class="text-right text-nowrap">
                    <b-button size="sm" variant="outline-info" class="mr-1" @click="viewBlog(b)">View</b-button>
                    <b-button size="sm" variant="outline-primary" class="mr-1" @click="openBlogEdit(b)">Edit</b-button>
                    <b-button size="sm" variant="outline-danger" @click="deleteBlog(b)">Delete</b-button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </b-tab>

        <!-- TAB 2: BLOG CATEGORIES -->
        <b-tab title="Blog Categories">
          <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <div>
              <h5 class="mb-0">Blog Categories</h5>
              <small class="text-muted">Categories are available through the storefront API immediately.</small>
            </div>
            <b-button variant="primary" size="sm" @click="openCatCreate">+ Add Category</b-button>
          </div>

          <div class="table-responsive">
            <table class="table table-hover table-bordered mb-0">
              <thead class="thead-light">
                <tr>
                  <th>Name</th>
                  <th>URL Slug</th>
                  <th>Status</th>
                  <th class="text-right">Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="!categories.length">
                  <td colspan="4" class="text-center text-muted py-4">No blog categories yet.</td>
                </tr>
                <tr v-for="c in categories" :key="c.id">
                  <td class="font-weight-bold">{{ c.name }}</td>
                  <td><code>{{ c.slug }}</code></td>
                  <td>
                    <b-badge :variant="c.is_active ? 'success' : 'secondary'">
                      {{ c.is_active ? 'Active' : 'Inactive' }}
                    </b-badge>
                  </td>
                  <td class="text-right text-nowrap">
                    <b-button size="sm" variant="outline-info" class="mr-1" @click="viewCategory(c)">View</b-button>
                    <b-button size="sm" variant="outline-primary" class="mr-1" @click="openCatEdit(c)">Edit</b-button>
                    <b-button size="sm" variant="outline-danger" @click="deleteCat(c)">Delete</b-button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </b-tab>
      </b-tabs>
    </b-card>

    <!-- Blog Create / Edit Modal -->
    <b-modal id="blog-modal" size="lg" :title="blogForm.id ? 'Edit Blog Post' : 'Create Blog Post'" hide-footer>
      <b-form @submit.prevent="saveBlog">
        <b-row>
          <b-col md="6">
            <b-form-group label="Title *">
              <b-form-input v-model.trim="blogForm.title" required />
            </b-form-group>
          </b-col>
          <b-col md="6">
            <b-form-group label="Slug (optional)">
              <b-form-input v-model.trim="blogForm.slug" />
            </b-form-group>
          </b-col>
          <b-col md="6">
            <b-form-group label="Category">
              <b-form-select v-model="blogForm.blog_category_id" :options="categoryOptions" />
            </b-form-group>
          </b-col>
          <b-col md="6">
            <b-form-group label="Author Name">
              <b-form-input v-model.trim="blogForm.author_name" placeholder="Store Team" />
            </b-form-group>
          </b-col>
        </b-row>

        <b-form-group label="Featured Image">
          <b-form-file v-model="blogImageFile" accept="image/*" placeholder="Choose image..." />
        </b-form-group>

        <b-form-group label="Excerpt / Short Summary">
          <b-form-textarea rows="2" v-model="blogForm.excerpt" />
        </b-form-group>

        <b-form-group label="Content (HTML supported)">
          <b-form-textarea rows="6" v-model="blogForm.content" />
        </b-form-group>

        <b-form-checkbox v-model="blogForm.is_published" switch>Published</b-form-checkbox>

        <div class="d-flex justify-content-end mt-3">
          <b-button variant="outline-secondary" class="mr-2" @click="$bvModal.hide('blog-modal')">Cancel</b-button>
          <b-button type="submit" variant="primary" :disabled="saving">{{ saving ? 'Saving...' : 'Save Blog' }}</b-button>
        </div>
      </b-form>
    </b-modal>

    <!-- Category Create / Edit Modal -->
    <b-modal id="blog-cat-modal" :title="catForm.id ? 'Edit Blog Category' : 'Add Blog Category'" hide-footer>
      <b-form @submit.prevent="saveCat">
        <b-form-group label="Category Name *">
          <b-form-input v-model.trim="catForm.name" required />
        </b-form-group>
        <b-form-group label="URL Slug (optional)">
          <b-form-input v-model.trim="catForm.slug" />
        </b-form-group>
        <b-form-group label="Description">
          <b-form-textarea rows="3" v-model="catForm.description" />
        </b-form-group>
        <b-form-checkbox v-model="catForm.is_active" switch>Active</b-form-checkbox>
        <div class="d-flex justify-content-end mt-3">
          <b-button variant="outline-secondary" class="mr-2" @click="$bvModal.hide('blog-cat-modal')">Cancel</b-button>
          <b-button type="submit" variant="primary" :disabled="saving">{{ saving ? 'Saving...' : 'Save Category' }}</b-button>
        </div>
      </b-form>
    </b-modal>

    <!-- View Right Sidebar -->
    <b-sidebar id="blog-view-sidebar" :title="sidebarTitle" right shadow width="440px">
      <div v-if="sidebarItem" class="p-3">
        <h5 class="font-weight-bold">{{ sidebarItem.title || sidebarItem.name }}</h5>
        <code class="d-block mb-2">{{ sidebarItem.slug }}</code>
        <img v-if="sidebarItem.image_path" :src="'/' + sidebarItem.image_path" class="img-fluid rounded mb-3" />
        <p v-if="sidebarItem.excerpt || sidebarItem.description" class="text-muted small">
          {{ sidebarItem.excerpt || sidebarItem.description }}
        </p>
        <div v-if="sidebarItem.content" class="border rounded p-3 bg-light" v-html="sidebarItem.content"></div>
      </div>
    </b-sidebar>
  </div>
</template>

<script>
export default {
  metaInfo: { title: 'Storefront Blogs' },
  data() {
    return {
      saving: false,
      blogs: [],
      categories: [],
      blogImageFile: null,
      blogForm: { id: null, blog_category_id: null, title: '', slug: '', excerpt: '', content: '', author_name: '', is_published: true },
      catForm: { id: null, name: '', slug: '', description: '', is_active: true },
      sidebarTitle: 'Details',
      sidebarItem: null,
    };
  },
  computed: {
    categoryOptions() {
      return [{ value: null, text: '— Uncategorized —' }].concat(
        this.categories.map((c) => ({ value: c.id, text: c.name }))
      );
    },
  },
  created() {
    this.loadAll();
  },
  methods: {
    async loadAll() {
      const [b, c] = await Promise.all([
        axios.get('admin/store/cms/blogs'),
        axios.get('admin/store/cms/blog-categories'),
      ]);
      this.blogs = b.data.data || [];
      this.categories = c.data.data || [];
    },
    openBlogCreate() {
      this.blogImageFile = null;
      this.blogForm = { id: null, blog_category_id: null, title: '', slug: '', excerpt: '', content: '', author_name: 'Store Team', is_published: true };
      this.$bvModal.show('blog-modal');
    },
    openBlogEdit(b) {
      this.blogImageFile = null;
      this.blogForm = {
        id: b.id,
        blog_category_id: b.blog_category_id || null,
        title: b.title,
        slug: b.slug,
        excerpt: b.excerpt || '',
        content: b.content || '',
        author_name: b.author_name || '',
        is_published: Boolean(b.is_published),
      };
      this.$bvModal.show('blog-modal');
    },
    async saveBlog() {
      this.saving = true;
      try {
        const fd = new FormData();
        Object.keys(this.blogForm).forEach((k) => {
          if (k === 'id') return;
          const v = this.blogForm[k];
          if (typeof v === 'boolean') fd.append(k, v ? 1 : 0);
          else if (v !== null && v !== undefined) fd.append(k, v);
        });
        if (this.blogImageFile) fd.append('image', this.blogImageFile);

        const url = this.blogForm.id ? `admin/store/cms/blogs/${this.blogForm.id}` : 'admin/store/cms/blogs';
        await axios.post(url, fd, { headers: { 'Content-Type': 'multipart/form-data' } });
        this.$bvModal.hide('blog-modal');
        this.$root.$bvToast.toast('Blog post saved.', { title: 'Success', variant: 'success', solid: true });
        this.loadAll();
      } catch (e) {
        this.$root.$bvToast.toast((e.response && e.response.data && e.response.data.message) || 'Failed.', { title: 'Error', variant: 'danger', solid: true });
      } finally {
        this.saving = false;
      }
    },
    async deleteBlog(b) {
      if (!confirm(`Delete blog "${b.title}"?`)) return;
      await axios.delete(`admin/store/cms/blogs/${b.id}`);
      this.loadAll();
    },
    openCatCreate() {
      this.catForm = { id: null, name: '', slug: '', description: '', is_active: true };
      this.$bvModal.show('blog-cat-modal');
    },
    openCatEdit(c) {
      this.catForm = { id: c.id, name: c.name, slug: c.slug, description: c.description || '', is_active: Boolean(c.is_active) };
      this.$bvModal.show('blog-cat-modal');
    },
    async saveCat() {
      this.saving = true;
      try {
        if (this.catForm.id) await axios.put(`admin/store/cms/blog-categories/${this.catForm.id}`, this.catForm);
        else await axios.post('admin/store/cms/blog-categories', this.catForm);
        this.$bvModal.hide('blog-cat-modal');
        this.$root.$bvToast.toast('Category saved.', { title: 'Success', variant: 'success', solid: true });
        this.loadAll();
      } finally {
        this.saving = false;
      }
    },
    async deleteCat(c) {
      if (!confirm(`Delete category "${c.name}"?`)) return;
      await axios.delete(`admin/store/cms/blog-categories/${c.id}`);
      this.loadAll();
    },
    viewBlog(b) {
      this.sidebarTitle = 'Blog Preview';
      this.sidebarItem = b;
      this.$root.$emit('bv::toggle::collapse', 'blog-view-sidebar');
    },
    viewCategory(c) {
      this.sidebarTitle = 'Category Details';
      this.sidebarItem = c;
      this.$root.$emit('bv::toggle::collapse', 'blog-view-sidebar');
    },
  },
};
</script>
