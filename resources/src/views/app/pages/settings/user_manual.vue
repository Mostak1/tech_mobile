<template>
  <div class="main-content">
    <breadcumb page="User Manual Builder (PDF)" :folder="$t('Settings')" />

    <!-- Filter & Export Card -->
    <b-card class="mb-3">
      <div class="d-flex flex-wrap align-items-center justify-content-between border-bottom pb-3 mb-3">
        <div>
          <h5 class="mb-1 font-weight-bold text-dark">Customer User Manual Generator</h5>
          <div class="text-muted small">
            Select one or multiple Main Menus / Sub Menus, preview instructions &amp; examples, and export as PDF.
          </div>
        </div>
        <div class="d-flex align-items-center mt-2 mt-md-0">
          <b-button
            variant="outline-info"
            size="sm"
            class="mr-2"
            @click="printManual"
            :disabled="!filteredSubMenusCount"
          >
            <lucide-icon name="printer" class="mr-1" /> Print / Save PDF
          </b-button>
          <b-button
            variant="primary"
            size="sm"
            @click="exportPdf"
            :disabled="!filteredSubMenusCount"
          >
            <lucide-icon name="download" class="mr-1" /> Download PDF ({{ filteredSubMenusCount }})
          </b-button>
        </div>
      </div>

      <b-row>
        <b-col lg="3" md="6" sm="12">
          <b-form-group label="Customer / Business Name (PDF Header)">
            <b-form-input v-model.trim="customerName" placeholder="e.g. Ilhan Baby Shop" />
          </b-form-group>
        </b-col>

        <b-col lg="4" md="6" sm="12">
          <b-form-group label="Main Menus (Multiple Select)">
            <v-select
              v-model="selectedMainMenuIds"
              multiple
              :options="mainMenuOptions"
              :reduce="opt => opt.value"
              placeholder="All Main Menus (select one or more)"
              @input="onMainMenusChange"
            />
          </b-form-group>
        </b-col>

        <b-col lg="3" md="8" sm="12">
          <b-form-group label="Search Keyword">
            <b-form-input v-model.trim="searchQuery" placeholder="Search menu, direction, example..." />
          </b-form-group>
        </b-col>

        <b-col lg="2" md="4" sm="12" class="d-flex align-items-end">
          <b-form-group class="w-100">
            <b-button variant="outline-primary" size="sm" block @click="toggleSelectAllVisible">
              {{ allVisibleSelected ? 'Unselect All' : 'Select All Visible' }}
            </b-button>
          </b-form-group>
        </b-col>
      </b-row>

      <!-- Sub Menu Selector -->
      <div class="border rounded p-3 bg-white mt-1">
        <div class="d-flex align-items-center justify-content-between mb-2">
          <span class="small font-weight-bold text-uppercase text-dark">
            Sub Menus Included in PDF ({{ filteredSubMenusCount }} selected)
          </span>
        </div>
        <div class="d-flex flex-wrap" style="gap: 0.75rem 1.5rem;">
          <b-form-checkbox
            v-for="item in visibleSubMenuFlatList"
            :key="item.id"
            v-model="selectedSubMenuIds"
            :value="item.id"
          >
            <span class="text-dark">
              <strong>{{ item.mainTitle }}</strong> &rarr; {{ item.title }}
            </span>
          </b-form-checkbox>
        </div>
      </div>
    </b-card>

    <!-- Data Table View (matches existing tech_mobile table UI) -->
    <b-card>
      <div class="d-flex align-items-center justify-content-between mb-3">
        <h6 class="mb-0 font-weight-bold text-dark">Manual Sections Preview</h6>
        <b-badge variant="primary" pill>{{ filteredSubMenusCount }} Sub Menu(s)</b-badge>
      </div>

      <div v-if="!filteredFlatRows.length" class="alert alert-info mb-0">
        No manual sections selected. Please select at least one Main Menu or Sub Menu above.
      </div>

      <div v-else class="table-responsive">
        <table class="table table-hover table-bordered mb-0">
          <thead>
            <tr>
              <th width="160">Main Menu</th>
              <th width="220">Sub Menu</th>
              <th>Menu Direction &amp; Overview</th>
              <th width="110" class="text-center">Examples</th>
              <th width="130" class="text-right">Action</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in filteredFlatRows" :key="row.sub.id">
              <td>
                <b-badge variant="info">{{ row.mainTitle }}</b-badge>
              </td>
              <td class="font-weight-bold text-dark">{{ row.sub.title }}</td>
              <td>
                <div class="small font-weight-bold text-primary mb-1">{{ row.sub.menuDirection }}</div>
                <div class="small text-muted">{{ row.sub.overview }}</div>
              </td>
              <td class="text-center">
                <b-badge variant="success" pill>{{ row.sub.examples.length }} Examples</b-badge>
              </td>
              <td class="text-right">
                <b-button size="sm" variant="outline-primary" @click="openDetailSidebar(row.mainTitle, row.sub)">
                  <lucide-icon name="eye" class="mr-1" /> View
                </b-button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </b-card>

    <!-- Right Sidebar Details Drawer -->
    <b-sidebar
      id="manual-detail-sidebar"
      right
      shadow
      backdrop
      width="520px"
      bg-variant="white"
      text-variant="dark"
      header-class="border-bottom px-3 py-3"
    >
      <template #title>
        <div class="d-flex align-items-center">
          <lucide-icon name="book-open" class="mr-2 text-primary" />
          <span class="font-weight-bold text-dark">{{ activeDetail ? activeDetail.title : 'Manual Details' }}</span>
        </div>
      </template>

      <div v-if="activeDetail" class="p-3">
        <div class="mb-3">
          <b-badge variant="primary" class="mr-2">{{ activeDetail.mainTitle }}</b-badge>
          <b-badge variant="light" class="border text-dark">{{ activeDetail.route }}</b-badge>
        </div>

        <div class="border rounded p-2 mb-3" style="border-left: 3px solid var(--primary-color, #4f46e5) !important;">
          <div class="small text-uppercase font-weight-bold text-muted">Menu Direction</div>
          <div class="small font-weight-bold text-dark mt-1">{{ activeDetail.menuDirection }}</div>
        </div>

        <p class="text-dark small mb-3">{{ activeDetail.overview }}</p>

        <h6 class="text-uppercase small font-weight-bold text-primary border-bottom pb-1 mb-2">
          Step-by-Step Guide
        </h6>
        <ul class="list-group list-group-flush mb-4 border rounded">
          <li v-for="(step, i) in activeDetail.steps" :key="i" class="list-group-item py-2 px-3 small text-dark">
            <strong class="text-primary mr-1">Step {{ i + 1 }}:</strong> {{ step }}
          </li>
        </ul>

        <h6 class="text-uppercase small font-weight-bold text-success border-bottom pb-1 mb-2">
          Practical Examples ({{ activeDetail.examples.length }})
        </h6>
        <div
          v-for="(ex, i) in activeDetail.examples"
          :key="i"
          class="border rounded p-3 mb-2 bg-white"
          style="border-left: 3px solid #10b981 !important;"
        >
          <div class="font-weight-bold text-dark small mb-1">{{ ex.title }}</div>
          <div class="small text-muted mb-2">{{ ex.scenario }}</div>
          <div class="small text-dark mb-1">
            <b-badge variant="info" class="mr-1">Input</b-badge> {{ ex.input }}
          </div>
          <div class="small text-success">
            <b-badge variant="success" class="mr-1">Result</b-badge> {{ ex.result }}
          </div>
        </div>
      </div>
    </b-sidebar>
  </div>
</template>

<script>
import jsPDF from 'jspdf';
import autoTable from 'jspdf-autotable';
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
      selectedMainMenuIds: [],
      selectedSubMenuIds: allIds,
      searchQuery: '',
      activeDetail: null,
    };
  },
  computed: {
    mainMenuOptions() {
      return this.sections.map((sec) => ({ value: sec.id, label: sec.title }));
    },
    activeMainIds() {
      if (Array.isArray(this.selectedMainMenuIds) && this.selectedMainMenuIds.length > 0) {
        return this.selectedMainMenuIds;
      }
      return this.sections.map((sec) => sec.id);
    },
    visibleSubMenuFlatList() {
      const q = this.searchQuery.toLowerCase();
      const list = [];
      this.sections.forEach((sec) => {
        if (!this.activeMainIds.includes(sec.id)) return;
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
        .filter((sec) => this.activeMainIds.includes(sec.id))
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
    filteredFlatRows() {
      const rows = [];
      this.filteredSections.forEach((sec) => {
        sec.subMenus.forEach((sub) => {
          rows.push({ mainId: sec.id, mainTitle: sec.title, sub });
        });
      });
      return rows;
    },
    filteredSubMenusCount() {
      return this.filteredFlatRows.length;
    },
  },
  methods: {
    onMainMenusChange() {
      const visibleIds = this.visibleSubMenuFlatList.map((i) => i.id);
      this.selectedSubMenuIds = visibleIds;
    },
    toggleSelectAllVisible() {
      const visibleIds = this.visibleSubMenuFlatList.map((i) => i.id);
      if (this.allVisibleSelected) {
        this.selectedSubMenuIds = this.selectedSubMenuIds.filter((id) => !visibleIds.includes(id));
      } else {
        this.selectedSubMenuIds = Array.from(new Set([...this.selectedSubMenuIds, ...visibleIds]));
      }
    },
    openDetailSidebar(mainTitle, sub) {
      this.activeDetail = { ...sub, mainTitle };
      this.$root.$emit('bv::toggle::collapse', 'manual-detail-sidebar');
    },
    escapeHtml(str) {
      return String(str || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    },
    printManual() {
      const win = window.open('', '_blank', 'width=960,height=720');
      if (!win) {
        this.$root.$bvToast?.toast('Please allow popups to print the manual.', {
          title: 'Popup Blocked',
          variant: 'warning',
          solid: true,
        });
        return;
      }

      const subtitle = this.customerName
        ? `Prepared for: ${this.escapeHtml(this.customerName)} | Generated: ${new Date().toLocaleDateString()}`
        : `Generated: ${new Date().toLocaleDateString()}`;

      let bodyHtml = '';
      this.filteredSections.forEach((sec) => {
        bodyHtml += `<div class="section-header">Main Menu: ${this.escapeHtml(sec.title)}</div>`;
        sec.subMenus.forEach((sub, idx) => {
          const stepsHtml = sub.steps
            .map((s, i) => `<tr><td style="width:70px;font-weight:600;">Step ${i + 1}</td><td>${this.escapeHtml(s)}</td></tr>`)
            .join('');
          const exHtml = sub.examples
            .map(
              (ex) => `
              <tr>
                <td style="width:180px;font-weight:600;">${this.escapeHtml(ex.title)}</td>
                <td>
                  <div>${this.escapeHtml(ex.scenario)}</div>
                  <div><strong>Input:</strong> ${this.escapeHtml(ex.input)}</div>
                  <div style="color:#047857;"><strong>Result:</strong> ${this.escapeHtml(ex.result)}</div>
                </td>
              </tr>`
            )
            .join('');

          bodyHtml += `
            <div class="sub-block">
              <h3>${idx + 1}. ${this.escapeHtml(sub.title)}</h3>
              <div class="direction"><strong>Menu Direction:</strong> ${this.escapeHtml(sub.menuDirection)}</div>
              <p>${this.escapeHtml(sub.overview)}</p>
              <table><thead><tr><th colspan="2">Step-by-Step Instructions</th></tr></thead><tbody>${stepsHtml}</tbody></table>
              <table><thead><tr><th colspan="2">Practical Examples</th></tr></thead><tbody>${exHtml}</tbody></table>
            </div>`;
        });
      });

      win.document.write(`<!DOCTYPE html>
        <html>
          <head>
            <meta charset="utf-8" />
            <title>User Manual</title>
            <style>
              body { font-family: Arial, sans-serif; color: #111827; margin: 28px; line-height: 1.45; }
              h1 { margin: 0 0 4px 0; font-size: 22px; }
              .subtitle { color: #4b5563; font-size: 12px; margin-bottom: 20px; border-bottom: 2px solid #e5e7eb; padding-bottom: 10px; }
              .section-header { background: #eef2ff; color: #1e40af; font-weight: 700; padding: 8px 12px; border-radius: 4px; margin: 18px 0 12px; font-size: 15px; }
              .sub-block { margin-bottom: 20px; page-break-inside: avoid; }
              h3 { margin: 0 0 4px; font-size: 14px; }
              .direction { font-size: 12px; color: #374151; margin-bottom: 6px; }
              p { font-size: 12px; margin: 0 0 8px; }
              table { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 11.5px; }
              th, td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; vertical-align: top; }
              th { background: #f3f4f6; }
            </style>
          </head>
          <body>
            <h1>Software User Manual</h1>
            <div class="subtitle">${subtitle}</div>
            ${bodyHtml}
          </body>
        </html>`);
      win.document.close();
      win.focus();
      setTimeout(() => {
        win.print();
      }, 250);
    },
    sanitizePdfText(str) {
      return String(str || '')
        .replace(/→/g, '>')
        .replace(/—|–/g, '-')
        .replace(/[“”]/g, '"')
        .replace(/[‘’]/g, "'");
    },
    exportPdf() {
      try {
        const pdf = new jsPDF('p', 'pt', 'a4');
        const pageWidth = pdf.internal.pageSize.getWidth();
        const pageHeight = pdf.internal.pageSize.getHeight();
        const margin = 40;
        const contentWidth = pageWidth - margin * 2;
        let y = 48;

        pdf.setFontSize(18);
        pdf.setTextColor(17, 24, 39);
        pdf.text('Software User Manual', margin, y);
        y += 18;

        pdf.setFontSize(10);
        pdf.setTextColor(75, 85, 99);
        const subtitle = this.customerName
          ? `Prepared for: ${this.sanitizePdfText(this.customerName)}  |  Generated: ${new Date().toLocaleDateString()}`
          : `Generated: ${new Date().toLocaleDateString()}`;
        pdf.text(subtitle, margin, y);
        y += 22;

        const ensureSpace = (needed) => {
          if (y + needed > pageHeight - 45) {
            pdf.addPage();
            y = 45;
          }
        };

        this.filteredSections.forEach((sec) => {
          ensureSpace(50);
          pdf.setFillColor(238, 242, 255);
          pdf.rect(margin, y, contentWidth, 24, 'F');
          pdf.setFontSize(12);
          pdf.setTextColor(30, 64, 175);
          pdf.text(this.sanitizePdfText(`Main Menu: ${sec.title}`), margin + 8, y + 16);
          y += 34;

          sec.subMenus.forEach((sub, idx) => {
            ensureSpace(90);
            pdf.setFontSize(11);
            pdf.setTextColor(17, 24, 39);
            pdf.text(this.sanitizePdfText(`${idx + 1}. ${sub.title}`), margin, y);
            y += 14;

            pdf.setFontSize(9);
            pdf.setTextColor(55, 65, 81);
            const dirLines = pdf.splitTextToSize(
              this.sanitizePdfText(`Menu Direction: ${sub.menuDirection}`),
              contentWidth
            );
            pdf.text(dirLines, margin, y);
            y += dirLines.length * 12 + 4;

            const overLines = pdf.splitTextToSize(this.sanitizePdfText(sub.overview), contentWidth);
            pdf.text(overLines, margin, y);
            y += overLines.length * 12 + 6;

            const stepRows = sub.steps.map((s, i) => [`Step ${i + 1}`, this.sanitizePdfText(s)]);
            autoTable(pdf, {
              startY: y,
              margin: { left: margin, right: margin },
              head: [['Step', 'Instruction']],
              body: stepRows,
              theme: 'grid',
              styles: { fontSize: 8.5, cellPadding: 4, overflow: 'linebreak' },
              headStyles: { fillColor: [102, 51, 153] },
              columnStyles: {
                0: { cellWidth: 55 },
                1: { cellWidth: contentWidth - 55 },
              },
            });
            y = (pdf.lastAutoTable ? pdf.lastAutoTable.finalY : y + 40) + 8;

            const exRows = sub.examples.map((ex) => [
              this.sanitizePdfText(ex.title),
              this.sanitizePdfText(`${ex.scenario}\nInput: ${ex.input}\nResult: ${ex.result}`),
            ]);
            autoTable(pdf, {
              startY: y,
              margin: { left: margin, right: margin },
              head: [['Example', 'Scenario, Input & Result']],
              body: exRows,
              theme: 'striped',
              styles: { fontSize: 8.5, cellPadding: 4, overflow: 'linebreak' },
              headStyles: { fillColor: [16, 185, 129] },
              columnStyles: {
                0: { cellWidth: 145 },
                1: { cellWidth: contentWidth - 145 },
              },
            });
            y = (pdf.lastAutoTable ? pdf.lastAutoTable.finalY : y + 40) + 18;
          });
        });

        const slug = (this.customerName || 'customer')
          .toLowerCase()
          .replace(/[^a-z0-9]+/g, '-')
          .replace(/^-|-$/g, '');
        pdf.save(`user-manual-${slug || 'customer'}.pdf`);
      } catch (err) {
        this.$root.$bvToast?.toast(err?.message || 'PDF generation failed.', {
          title: 'Error',
          variant: 'danger',
          solid: true,
        });
      }
    },
  },
};
</script>
