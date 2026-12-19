<template>
  <div class="main-content">
    <breadcumb :page="isNew ? $t('Create') : $t('Edit')" :folder="$t('Banners')" />

    <div v-if="loading" class="loading_page spinner spinner-primary mr-3"></div>

    <b-card v-else class="wrapper">
      <b-form @submit.prevent="save">
        <div class="row">
          <!-- LEFT -->
          <div class="col-md-8">
            <b-form-group :label="$t('Title')">
              <b-form-input v-model="form.title" placeholder="e.g. AW26 New Arrivals" required />
            </b-form-group>

            <div class="row">
              <div class="col-md-8">
                <b-form-group label="Subtitle">
                  <b-form-input v-model="form.subtitle" placeholder="e.g. Refined silhouettes & artisanal craftsmanship" />
                </b-form-group>
              </div>
              <div class="col-md-4">
                <b-form-group label="Badge">
                  <b-form-input v-model="form.badge" placeholder="e.g. New Collection" />
                </b-form-group>
              </div>
            </div>

            <div class="row">
              <div class="col-md-8">
                <b-form-group label="Link URL">
                  <b-form-input v-model="form.link" placeholder="/shop or /offers or https://..." />
                  <small class="text-muted">Relative path (e.g. <code>/offers</code>, <code>/category/menswear</code>) or full URL.</small>
                </b-form-group>
              </div>
              <div class="col-md-4">
                <b-form-group label="Sort Order">
                  <b-form-input type="number" min="0" v-model.number="form.sort_order" />
                  <small class="text-muted">Lower numbers appear first.</small>
                </b-form-group>
              </div>
            </div>

            <b-form-group :label="$t('Position')">
              <b-form-select v-model="form.position" :options="positions" />
              <!-- Recommended size hint -->
              <div class="mt-2 p-2 border rounded d-flex align-items-center" style="background: var(--app-surface-2, #f8f9fa); border-color: var(--app-border, #e5e7eb) !important; color: var(--app-text, #1f2937);">
                <div class="mr-2">🖼️</div>
                <div class="small">
                  <div class="mb-1">
                    <strong>{{ posInfo.label }}</strong> —
                    {{ $t('Recommended') }}: {{ posInfo.w }} × {{ posInfo.h }} ({{ posInfo.ratioText }})
                  </div>
                  <div v-if="imgW && imgH"
                       class="small text-muted">
                    {{ $t('Uploaded') }}: {{ imgW }} × {{ imgH }} ({{ uploadedRatioText }})
                    <span v-if="aspectMismatch">• {{ $t('Aspect ratio differs from recommendation') }}</span>
                    <span v-else>• {{ $t('Looks good') }} ✅</span>
                  </div>
                </div>
              </div>
            </b-form-group>

            <b-form-group :label="$t('Image')">
              <b-form-file accept="image/*" @change="onFile" />
              <div v-if="preview" class="mt-2">
                <img :src="preview" class="img-thumbnail" style="max-height:140px">
              </div>
            </b-form-group>
          </div>

          <!-- RIGHT -->
          <div class="col-md-4">
            <b-form-group :label="$t('Active')">
              <b-form-checkbox switch v-model="form.active">
                {{ form.active ? $t('Active') : $t('Disabled') }}
              </b-form-checkbox>
            </b-form-group>

            <b-button type="submit" :disabled="saving" variant="btn btn-primary btn-icon m-1">
              <span v-if="saving" class="spinner-border spinner-border-sm mr-2"></span>
              <lucide-icon name="check" /> {{ $t('Save') }}
            </b-button>
            <b-button variant="btn btn-outline-secondary m-1" @click="$router.back()">
              {{ $t('Cancel') }}
            </b-button>

            <!-- Quick cheat sheet -->
            <div class="mt-3 p-3 border rounded small" style="background: var(--app-surface-2, #f8f9fa); border-color: var(--app-border, #e5e7eb) !important; color: var(--app-text, #1f2937);">
              <div class="mb-1"><strong>Theme E Usage Guide</strong></div>
              <ul class="mb-0 pl-3 text-muted">
                <li><strong style="color: var(--app-text, #1f2937);">Hero / Main Slider (Top — Left):</strong> Used as the main slider slides (Option 2) or primary bento tiles (Option 1). Recommended: 1200×600 (2:1).</li>
                <li class="mt-1"><strong style="color: var(--app-text, #1f2937);">Side Promo Banner (Top — Right):</strong> Used as the right promo card (Option 2) or side bento tile (Option 1). Recommended: 1000×800 (5:4).</li>
              </ul>
            </div>
          </div>
        </div>
      </b-form>
    </b-card>
  </div>
</template>

<script>

export default {
  metaInfo: {
    title: "Store Banner Form"
  },
  props: { id: { type: String, required: false, default: 'new' } },
  data () {
    return {
      loading: true,
      saving: false,
      form: {
        title: '',
        subtitle: '',
        badge: '',
        link: '/shop',
        position: 'top_left',
        sort_order: 0,
        active: true,
        image: null
      },
      preview: null,
      imgW: null,
      imgH: null,
      positions: [
        { value: 'top_left',  text: 'Hero / Main Slider (Top — Left)' },
        { value: 'top_right', text: 'Side Promo Banner (Top — Right)' }
      ],
      rec: {
        top_left:  { w: 1200, h: 600, label: 'Hero / Main Slider (Top — Left)' },
        top_right: { w: 1000, h: 800, label: 'Side Promo Banner (Top — Right)' }
      }
    }
  },
  computed: {
    isNew () { return this.id === 'new' || !this.id },
    posInfo () {
      const meta = this.rec[this.form.position] || { w: 1200, h: 600, label: '—' }
      return {
        ...meta,
        ratioText: this.toRatioText(meta.w, meta.h)
      }
    },
    uploadedRatioText () {
      return (this.imgW && this.imgH) ? this.toRatioText(this.imgW, this.imgH) : '—'
    },
    aspectMismatch () {
      if (!this.imgW || !this.imgH) return false
      const recRatio = this.posInfo.w / this.posInfo.h
      const upRatio  = this.imgW / this.imgH
      // consider mismatch if > 5% difference
      return Math.abs(upRatio - recRatio) / recRatio > 0.05
    }
  },
  mounted () { this.init() },
  methods: {
    async init () {
      if (!this.isNew) {
        const { data } = await axios.get(`/store/banners/${this.id}`)
        // Normalize: keep existing image_url if provided by API; otherwise try image path
        Object.assign(this.form, { ...data, image: null })
        this.preview = data.image_url || (data.image ? `/${data.image}` : null)
        // Try to compute dimensions from preview
        if (this.preview) this.readImageDims(this.preview)
      }
      this.loading = false
    },

    onFile (e) {
      this.form.image = e.target.files[0]
      this.imgW = this.imgH = null
      if (this.form.image) {
        const r = new FileReader()
        r.onload = () => {
          this.preview = r.result
          this.readImageDims(this.preview)
        }
        r.readAsDataURL(this.form.image)
      }
    },

    readImageDims (src) {
      const img = new Image()
      img.onload = () => { this.imgW = img.width; this.imgH = img.height }
      img.src = src
    },

    toRatioText (w, h) {
      // reduce to simplest integer ratio if possible
      const gcd = (a, b) => b ? gcd(b, a % b) : a
      const g = gcd(Math.round(w), Math.round(h)) || 1
      const rw = Math.round(w / g), rh = Math.round(h / g)
      return `${rw}:${rh}`
    },

    async save () {
      this.saving = true
      try {
        const fd = new FormData()
        Object.entries(this.form).forEach(([k, v]) => {
          if (k === 'image') {
            if (v) fd.append('image', v)
          } else if (k === 'active') {
            fd.append('active', this.form.active ? '1' : '0') // boolean -> 1/0 for Laravel
          } else {
            fd.append(k, v ?? '')
          }
        })

        if (this.isNew) {
          await axios.post('/store/banners', fd)
        } else {
          await axios.post(`/store/banners/${this.id}?_method=PUT`, fd)
        }

        this.$bvToast && this.$bvToast.toast(this.$t('Saved_successfully'), {
          title: this.$t('Banners'), variant: 'success'
        })
        this.$router.push({ name: 'StoreBanners' })
      } finally {
        this.saving = false
      }
    }
  }
}
</script>
