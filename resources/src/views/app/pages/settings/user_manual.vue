<template>
  <div class="main-content">
    <breadcumb page="User Manual Builder (PDF)" folder="Settings" />

    <b-card class="shadow-sm mb-3">
      <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
        <div>
          <h5 class="mb-1">Customer User Manual Generator</h5>
          <small class="text-muted">
            Filter by Main Menu or Sub Menu, preview instructions &amp; examples, and export a tailored PDF for your customer.
          </small>
        </div>
        <div class="d-flex align-items-center mt-2 mt-md-0">
          <b-button variant="outline-secondary" size="sm" class="mr-2" @click="printManual" :disabled="!filteredSubMenusCount">
            <lucide-icon name="printer" class="mr-1" /> Print / Save PDF
          </b-button>
          <b-button variant="primary" size="sm" @click="exportPdf" :disabled="!filteredSubMenusCount">
            <lucide-icon name="download" class="mr-1" /> Download PDF ({{ filteredSubMenusCount }})
          </b-button>
        </div>
      </div>

      <!-- Filter Controls -->
      <b-row>
        <b-col md="3">
          <b-form-group label="Customer / Business Name (for PDF Header)">
            <b-form-input v-model.trim="customerName" placeholder="e.g. Ilhan Baby Shop" />
          </b-form-group>
        </b-col>

        <b-col md="3">
          <b-form-group label="Filter Main Menu">
            <b-form-select v-model="selectedMainMenuId" :options="mainMenuOptions" @change="onMainMenuChange" />
          </b-form-group>
        </b-col>

        <b-col md="4">
          <b-form-group label="Search Keyword">
            <b-form-input v-model.trim="searchQuery" placeholder="Search menu, direction, example..." />
          </b-form-group>
        </b-col>

        <b-col md="2" class="d-flex align-items-end">
          <b-form-group class="w-100">
            <b-button variant="outline-info" size="sm" block @click="selectAllVisible">
              {{ allVisibleSelected ? 'Unselect All' : 'Select All Visible' }}
            </b-button>
          </b-form-group>
        </b-col>
      </b-row>

      <!-- Sub Menu Checkboxes -->
      <div class="bg-light rounded p-3 border mt-1">
        <div class="small font-weight-bold text-uppercase text-muted mb-2">
          Select Sub Menus to Include in PDF:
        </div>
        <div class="d-flex flex-wrap" style="gap: 0.75rem 1.5rem;">
          <b-form-checkbox
            v-for="item in visibleSubMenuFlatList"
            :key="item.id"
            v-model="selectedSubMenuIds"
            :value="item.id"
          >
            <strong>{{ item.mainTitle }}</strong> → {{ item.title }}
          </b-form-checkbox>
        </div>
      </div>
    </b-card>

    <!-- Preview Cards -->
    <div v-if="!filteredSections.length" class="alert alert-info">
      No manual sections selected. Select at least one Main Menu or Sub Menu above.
    </div>

    <div v-for="section in filteredSections" :key="section.id" class="mb-4">
      <b-card class="shadow-sm border">
        <div class="d-flex align-items-center justify-content-between border-bottom pb-2 mb-3">
          <div>
            <h5 class="mb-0 text-primary">{{ section.title }}</h5>
            <small class="text-muted">{{ section.description }}</small>
          </div>
          <b-badge variant="info" pill>{{ section.subMenus.length }} Sub Menu(s)</b-badge>
        </div>

        <div v-for="(sub, idx) in section.subMenus" :key="sub.id" class="manual-sub-card p-3 mb-3 rounded border bg-white">
          <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
            <div>
              <h6 class="mb-1 font-weight-bold">{{ idx + 1 }}. {{ sub.title }}</h6>
              <div class="small text-muted">
                <strong>Menu Direction:</strong> <code>{{ sub.menuDirection }}</code>
              </div>
            </div>
            <b-button size="sm" variant="outline-primary" @click="openDetailSidebar(section, sub)">
              <lucide-icon name="eye" class="mr-1" /> View Details
            </b-button>
          </div>

          <p class="mb-2 text-dark small">{{ sub.overview }}</p>

          <div class="row">
            <div class="col-md-5">
              <div class="small font-weight-bold text-uppercase text-muted mb-1">How to Use (Steps):</div>
              <ol class="pl-3 small mb-0">
                <li v-for="(step, sIdx) in sub.steps" :key="sIdx" class="mb-1">{{ step }}</li>
              </ol>
            </div>
            <div class="col-md-7 mt-2 mt-md-0">
              <div class="small font-weight-bold text-uppercase text-muted mb-1">Examples ({{ sub.examples.length }}):</div>
              <div v-for="(ex, eIdx) in sub.examples" :key="eIdx" class="bg-light rounded p-2 mb-2 border-left border-primary">
                <div class="font-weight-bold small text-dark">{{ ex.title }}</div>
                <div class="small text-muted">{{ ex.scenario }}</div>
                <div class="small mt-1"><strong>Input:</strong> {{ ex.input }}</div>
                <div class="small text-success"><strong>Result:</strong> {{ ex.result }}</div>
              </div>
            </div>
          </div>
        </div>
      </b-card>
    </div>

    <!-- Right Sidebar Details Drawer -->
    <b-sidebar id="manual-detail-sidebar" :title="activeDetail ? activeDetail.title : 'Manual Details'" right shadow backdrop width="480px">
      <div v-if="activeDetail" class="p-3">
        <b-badge variant="primary" class="mb-2">{{ activeDetail.mainTitle }}</b-badge>
        <div class="small text-muted mb-3">
          <strong>Menu Direction:</strong><br />
          <code>{{ activeDetail.menuDirection }}</code>
        </div>
        <p class="small">{{ activeDetail.overview }}</p>

        <h6 class="text-muted text-uppercase small mt-3 mb-2">Step-by-Step Guide</h6>
        <ol class="pl-3 small">
          <li v-for="(step, i) in activeDetail.steps" :key="i" class="mb-1">{{ step }}</li>
        </ol>

        <h6 class="text-muted text-uppercase small mt-3 mb-2">Practical Examples</h6>
        <div v-for="(ex, i) in activeDetail.examples" :key="i" class="bg-light rounded p-2 mb-2 border">
          <div class="font-weight-bold small">{{ ex.title }}</div>
          <div class="small text-muted mb-1">{{ ex.scenario }}</div>
          <div class="small"><strong>Input:</strong> {{ ex.input }}</div>
          <div class="small text-success"><strong>Result:</strong> {{ ex.result }}</div>
        </div>
      </div>
    </b-sidebar>
  </div>
</template>

<script>
import jsPDF from 'jspdf';
import 'jspdf-autotable';
import { USER_MANUAL_SECTIONS } from '@/data/userManualData';

export default {
  metaInfo: {
    title: 'User Manual Builder',
  },
  data() {
    const allIds = USER_MANUAL_SECTIONS.flatMap((sec) => sec.subMenus.map((sub) => sub.id));
    return {
      sections: USER_MANUAL_SECTIONS,
      customerName: '',
      selectedMainMenuId: 'all',
      selectedSubMenuIds: allIds,
      searchQuery: '',
      activeDetail: null,
    };
  },
  computed: {
    mainMenuOptions() {
      return [
        { value: 'all', text: 'All Main Menus' },
        ...this.sections.map((sec) => ({ value: sec.id, text: sec.title })),
      ];
    },
    visibleSubMenuFlatList() {
      const q = this.searchQuery.toLowerCase();
      const list = [];
      this.sections.forEach((sec) => {
        if (this.selectedMainMenuId !== 'all' && sec.id !== this.selectedMainMenuId) return;
        sec.subMenus.forEach((sub) => {
          if (q) {
            const hay = `${sec.title} ${sub.title} ${sub.menuDirection} ${sub.overview}`.toLowerCase();
            if (!hay.includes(q)) return;
          }
          list.push({ ...sub, mainId: sec.id, mainTitle: sec.title });
        });
      });
      return list;
    },
    allVisibleSelected() {
      const visibleIds = this.visibleSubMenuFlatList.map((i) => i.id);
      return visibleIds.length > 0 && visibleIds.every((id) => this.selectedSubMenuIds.includes(id));
    },
    filteredSections() {
      const q = this.searchQuery.toLowerCase();
      return this.sections
        .filter((sec) => this.selectedMainMenuId === 'all' || sec.id === this.selectedMainMenuId)
        .map((sec) => {
          const subMenus = sec.subMenus.filter((sub) => {
            if (!this.selectedSubMenuIds.includes(sub.id)) return false;
            if (!q) return true;
            const hay = `${sec.title} ${sub.title} ${sub.menuDirection} ${sub.overview}`.toLowerCase();
            return hay.includes(q);
          });
          return { ...sec, subMenus };
        })
        .filter((sec) => sec.subMenus.length > 0);
    },
    filteredSubMenusCount() {
      return this.filteredSections.reduce((sum, sec) => sum + sec.subMenus.length, 0);
    },
  },
  methods: {
    onMainMenuChange() {
      const visibleIds = this.visibleSubMenuFlatList.map((i) => i.id);
      this.selectedSubMenuIds = visibleIds;
    },
    selectAllVisible() {
      const visibleIds = this.visibleSubMenuFlatList.map((i) => i.id);
      if (this.allVisibleSelected) {
        this.selectedSubMenuIds = this.selectedSubMenuIds.filter((id) => !visibleIds.includes(id));
      } else {
        this.selectedSubMenuIds = Array.from(new Set([...this.selectedSubMenuIds, ...visibleIds]));
      }
    },
    openDetailSidebar(section, sub) {
      this.activeDetail = { ...sub, mainTitle: section.title };
      this.$root.$emit('bv::toggle::collapse', 'manual-detail-sidebar');
    },
    printManual() {
      window.print();
    },
    exportPdf() {
      const pdf = new jsPDF('p', 'pt', 'a4');
      const pageWidth = pdf.internal.pageSize.getWidth();
      const margin = 40;
      let y = 48;

      pdf.setFontSize(18);
      pdf.setTextColor(33, 37, 41);
      pdf.text('Software User Manual', margin, y);
      y += 18;

      pdf.setFontSize(10);
      pdf.setTextColor(100, 116, 139);
      const subtitle = this.customerName
        ? `Prepared for: ${this.customerName}  |  Generated: ${new Date().toLocaleDateString()}`
        : `Generated: ${new Date().toLocaleDateString()}`;
      pdf.text(subtitle, margin, y);
      y += 20;

      const ensureSpace = (needed) => {
        if (y + needed > pdf.internal.pageSize.getHeight() - 40) {
          pdf.addPage();
          y = 45;
        }
      };

      this.filteredSections.forEach((sec) => {
        ensureSpace(50);
        pdf.setFillColor(241, 245, 249);
        pdf.rect(margin, y, pageWidth - margin * 2, 24, 'F');
        pdf.setFontSize(13);
        pdf.setTextColor(30, 64, 175);
        pdf.text(`Main Menu: ${sec.title}`, margin + 8, y + 16);
        y += 34;

        sec.subMenus.forEach((sub, idx) => {
          ensureSpace(90);
          pdf.setFontSize(11);
          pdf.setTextColor(15, 23, 42);
          pdf.text(`${idx + 1}. ${sub.title}`, margin, y);
          y += 14;

          pdf.setFontSize(9);
          pdf.setTextColor(71, 85, 105);
          const dirLines = pdf.splitTextToSize(`Menu Direction: ${sub.menuDirection}`, pageWidth - margin * 2);
          pdf.text(dirLines, margin, y);
          y += dirLines.length * 12 + 4;

          const overLines = pdf.splitTextToSize(sub.overview, pageWidth - margin * 2);
          pdf.text(overLines, margin, y);
          y += overLines.length * 12 + 6;

          const stepRows = sub.steps.map((s, i) => [`Step ${i + 1}`, s]);
          pdf.autoTable({
            startY: y,
            margin: { left: margin, right: margin },
            head: [['Step', 'Instruction']],
            body: stepRows,
            theme: 'grid',
            styles: { fontSize: 8.5, cellPadding: 4 },
            headStyles: { fillColor: [59, 130, 246] },
            columnStyles: { 0: { cellWidth: 55 } },
          });
          y = pdf.lastAutoTable.finalY + 8;

          const exRows = sub.examples.map((ex) => [
            ex.title,
            `${ex.scenario}\nInput: ${ex.input}\nResult: ${ex.result}`,
          ]);
          pdf.autoTable({
            startY: y,
            margin: { left: margin, right: margin },
            head: [['Example', 'Scenario, Input & Result']],
            body: exRows,
            theme: 'striped',
            styles: { fontSize: 8.5, cellPadding: 4 },
            headStyles: { fillColor: [16, 185, 129] },
            columnStyles: { 0: { cellWidth: 145 } },
          });
          y = pdf.lastAutoTable.finalY + 18;
        });
      });

      const slug = (this.customerName || 'customer')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-|-$/g, '');
      pdf.save(`user-manual-${slug || 'customer'}.pdf`);
    },
  },
};
</script>

<style scoped>
.border-left.border-primary {
  border-left-width: 3px !important;
}
</style>
