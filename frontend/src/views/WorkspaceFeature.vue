<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRoute } from 'vue-router'
import AdminPageHeading from '../components/AdminPageHeading.vue'
import AppLayout from '../components/AppLayout.vue'
import { useAuth } from '../auth'
import { catalogForRole } from '../clinicalForms/catalog'
import {
  workspaceKeys,
  workspaceNavigation,
  workspaces,
  featureDescriptions,
  type WorkspaceKey,
} from '../workspaces'

const route = useRoute(),
  auth = useAuth()
const workspace = computed<WorkspaceKey>(
  () => workspaceKeys.find((key) => key === route.params.workspace) ?? 'admin',
)
const feature = computed(() =>
  workspaceNavigation(workspace.value).find((item) => item.slug === route.params.feature),
)
const settings = computed(() => feature.value?.slug === 'settings')
const activeTab = ref('Jadwal')
const adminFeature = computed(
  () =>
    workspace.value === 'admin' &&
    ['janji-antrean', 'pembayaran', 'paket-tka', 'pengingat', 'reminder', 'rekap'].includes(
      feature.value?.slug ?? '',
    ),
)
const psychologistFeature = computed(
  () =>
    workspace.value === 'psychologist' &&
    ['jadwal-saya', 'kasus', 'dokumen', 'instrumen-rujukan', 'panduan'].includes(
      feature.value?.slug ?? '',
    ),
)
const therapistEvaluation = computed(
  () => workspace.value === 'tka' && feature.value?.slug === 'evaluasi',
)
const therapistSchedule = computed(
  () => workspace.value === 'tka' && feature.value?.slug === 'jadwal-saya',
)
const therapistSession = computed(
  () =>
    workspace.value === 'tka' &&
    ['sesi-tka', 'laporan-harian', 'assessment', 'dokumen-saya'].includes(
      feature.value?.slug ?? '',
    ),
)
const psychologyReferences = computed(() =>
  catalogForRole('psikolog').filter((item) => item.category === 'restricted'),
)
const psychologyDocuments = computed(() =>
  catalogForRole('psikolog').filter((entry) => entry.availability === 'preview'),
)
const caseTab = ref('Ringkasan')
const sectionMeta = computed(() => {
  const data: Record<
    string,
    { eyebrow: string; title: string; description: string; tabs?: string[] }
  > = {
    'janji-antrean': {
      eyebrow: 'JADWAL LAYANAN',
      title: 'Janji & kehadiran',
      description: 'Kelola penawaran waktu dan pencatatan kehadiran. Data jadwal belum terhubung.',
      tabs: ['Jadwal', 'Daftar tunggu', 'Kehadiran'],
    },
    pembayaran: {
      eyebrow: 'ADMINISTRASI',
      title: 'Pembayaran',
      description: 'Pembayaran belum terhubung ke layanan transaksi SITARA.',
      tabs: ['Perlu diperiksa', 'Terverifikasi', 'Ditolak', 'Semua'],
    },
    'paket-tka': {
      eyebrow: 'PAKET DAN ALOKASI',
      title: 'Paket terapi',
      description: 'Pantau alokasi dan mutasi sesi. Modul paket belum terhubung.',
      tabs: ['Paket aktif', 'Saldo rendah', 'Habis', 'Semua'],
    },
    pengingat: {
      eyebrow: 'KOMUNIKASI ADMINISTRATIF',
      title: 'Pengingat janji',
      description:
        'Pengiriman WhatsApp belum dikonfigurasi. Tidak ada pesan yang akan dikirim dari halaman ini.',
      tabs: ['Belum dikirim', 'Terkirim', 'Perlu tindak lanjut', 'Semua'],
    },
    reminder: {
      eyebrow: 'KOMUNIKASI ADMINISTRATIF',
      title: 'Pengingat janji',
      description:
        'Pengiriman WhatsApp belum dikonfigurasi. Tidak ada pesan yang akan dikirim dari halaman ini.',
      tabs: ['Belum dikirim', 'Terkirim', 'Perlu tindak lanjut', 'Semua'],
    },
    rekap: {
      eyebrow: 'PELAPORAN OPERASIONAL',
      title: 'Rekap',
      description: 'Ringkasan akan ditampilkan setelah sumber data operasional tersedia.',
    },
    'jadwal-saya': {
      eyebrow: 'JADWAL KLINIS',
      title: 'Jadwal Psikolog',
      description:
        'Jadwal dan kasus belum dapat dimuat karena appointment serta assignment belum tersedia.',
    },
    kasus: {
      eyebrow: 'WORKSPACE KLINIS',
      title: 'Kasus',
      description:
        'Daftar kasus hanya dapat ditampilkan setelah akses pasien dan penugasan disetujui.',
    },
    dokumen: {
      eyebrow: 'DOKUMEN KLINIS',
      title: 'Dokumen',
      description:
        'Dokumen pasien belum terhubung. Template yang tersedia hanya untuk pratinjau lokal.',
    },
    'instrumen-rujukan': {
      eyebrow: 'REFERENSI PROFESIONAL',
      title: 'Instrumen & Rujukan',
      description: 'Metadata rujukan ditampilkan tanpa konten instrumen, lampiran, atau scoring.',
    },
    panduan: {
      eyebrow: 'BANTUAN & REGULASI',
      title: 'Panduan',
      description: 'Panduan workspace dan kebijakan klinis JMC belum tersedia pada aplikasi.',
    },
  }
  return data[feature.value?.slug ?? '']
})
const sessionTitle = computed(
  () =>
    ({
      'sesi-tka': 'Workspace Sesi',
      'laporan-harian': 'Laporan Harian',
      assessment: 'Assessment',
      evaluasi: 'Evaluasi',
      'dokumen-saya': 'Preview Dokumen Sesi',
    })[feature.value?.slug ?? ''] ?? 'Workspace Sesi',
)
</script>

<template>
  <AppLayout :workspace="workspace">
    <template v-if="adminFeature && sectionMeta">
      <AdminPageHeading
        class="admin-feature-heading"
        :eyebrow="sectionMeta.eyebrow"
        :title="sectionMeta.title"
        :description="sectionMeta.description"
      >
        <template v-if="feature?.slug === 'pembayaran' || feature?.slug === 'rekap'" #status>
          <span class="locked-tag"><span aria-hidden="true">◉</span> Belum terhubung</span>
        </template>
        <template #action>
          <button
            v-if="feature?.slug === 'janji-antrean'"
            class="page-primary-action"
            type="button"
            disabled
            title="API janji belum tersedia"
          ><span aria-hidden="true">＋</span> Buat janji</button>
          <button
            v-else-if="feature?.slug === 'pembayaran'"
            class="page-primary-action"
            type="button"
            disabled
            title="API pembayaran belum tersedia"
          ><span aria-hidden="true">＋</span> Catat pembayaran</button>
          <button
            v-else-if="feature?.slug === 'paket-tka'"
            class="page-primary-action"
            type="button"
            disabled
            title="API paket belum tersedia"
          ><span aria-hidden="true">＋</span> Tambah paket</button>
          <button
            v-else-if="feature?.slug === 'pengingat' || feature?.slug === 'reminder'"
            class="page-primary-action"
            type="button"
            disabled
            title="Integrasi WhatsApp belum tersedia"
          ><span aria-hidden="true">▣</span> Salin batch</button>
          <button
            v-else
            class="page-primary-action"
            type="button"
            disabled
            title="Data rekap belum tersedia"
          ><span aria-hidden="true">⇩</span> Ekspor</button>
        </template>
      </AdminPageHeading>

      <section v-if="feature?.slug === 'janji-antrean'" class="operations-card">
        <div class="toolbar-row">
          <div class="tab-list" role="tablist" aria-label="Tampilan janji">
            <button
              v-for="tab in sectionMeta.tabs"
              :key="tab"
              type="button"
              role="tab"
              :aria-selected="activeTab === tab"
              :class="{ selected: activeTab === tab }"
              @click="activeTab = tab"
            >
              {{ tab }}
              <span class="count">—</span>
            </button>
          </div>
          <div class="toolbar-actions">
            <button class="secondary-action" type="button" disabled>▦ Hari ini</button>
            <button class="secondary-action" type="button" disabled>☷ Filter</button>
            <button
              class="secondary-action view-toggle"
              type="button"
              disabled
              aria-label="Ganti tampilan"
            >▤</button>
          </div>
        </div>
        <div class="schedule-grid" aria-label="Kalender janji belum tersedia">
          <div class="schedule-cell time-cell">WAKTU</div>
          <div
            v-for="day in ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat']"
            :key="day"
            class="schedule-cell day-cell"
          >
            {{ day }}<small>Belum ada jadwal</small>
          </div>
          <template v-for="hour in ['08.00', '09.00', '10.00', '11.00']" :key="hour">
            <div class="schedule-cell time-cell">{{ hour }}</div>
            <div v-for="day in 5" :key="`${hour}-${day}`" class="schedule-cell empty-slot"></div>
          </template>
        </div>
        <p class="inline-state">Jadwal dan kehadiran belum tersedia karena API penjadwalan belum terhubung.</p>
      </section>

      <template v-else-if="feature?.slug === 'pembayaran'">
        <section class="metric-grid payment-metrics">
          <article
            v-for="label in [
              'Perlu diperiksa',
              'Terverifikasi hari ini',
              'Ditolak / perbaikan',
              'Kedaluwarsa',
            ]"
            :key="label"
          >
            <span>{{ label }}</span>
            <b>—</b>
            <small>Belum ada sumber data pembayaran</small>
          </article>
        </section>
        <section class="operations-card">
          <div class="toolbar-row">
            <div class="tab-list" role="tablist" aria-label="Status pembayaran">
              <button
                v-for="tab in sectionMeta.tabs"
                :key="tab"
                role="tab"
                type="button"
                :aria-selected="activeTab === tab"
                :class="{ selected: activeTab === tab }"
                @click="activeTab = tab"
              >
                {{ tab }}
                <span class="count">—</span>
              </button>
            </div>
            <div class="toolbar-actions">
              <input
                aria-label="Cari pembayaran"
                placeholder="Cari pasien atau referensi"
                disabled
              />
              <button class="secondary-action" type="button" disabled>☷ Filter</button>
            </div>
          </div>
          <div class="table-scroll">
            <table>
              <thead>
                <tr>
                  <th>REFERENSI</th>
                  <th>PASIEN</th>
                  <th>LAYANAN</th>
                  <th>NOMINAL</th>
                  <th>BUKTI</th>
                  <th>STATUS</th>
                  <th>AKSI</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td colspan="7" class="empty-row">Belum ada data pembayaran untuk ditampilkan.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>
        <p class="security-note">Pembayaran dan verifikasi pembayaran tetap nonaktif sampai alur backend dan otorisasi disediakan.</p>
      </template>

      <template v-else-if="feature?.slug === 'paket-tka'">
        <section class="operations-card">
          <div class="toolbar-row">
            <div class="tab-list" role="tablist" aria-label="Status paket">
              <button
                v-for="tab in sectionMeta.tabs"
                :key="tab"
                type="button"
                role="tab"
                :aria-selected="activeTab === tab"
                :class="{ selected: activeTab === tab }"
                @click="activeTab = tab"
              >
                {{ tab }}
                <span class="count">—</span>
              </button>
            </div>
            <div class="toolbar-actions">
              <input
                aria-label="Cari pasien atau kode paket"
                placeholder="Cari pasien atau kode paket"
                disabled
              />
              <button class="secondary-action" type="button" disabled>☷ Filter</button>
            </div>
          </div>
          <div class="table-scroll">
            <table>
              <thead>
                <tr>
                  <th>KODE PAKET</th>
                  <th>PASIEN</th>
                  <th>JENIS LAYANAN</th>
                  <th>ALOKASI</th>
                  <th>TERPAKAI</th>
                  <th>SISA</th>
                  <th>STATUS</th>
                  <th>AKSI</th>
                </tr>
              </thead>
              <tbody>
                <tr><td colspan="8" class="empty-row">Data paket terapi belum tersedia.</td></tr>
              </tbody>
            </table>
          </div>
        </section>
        <p class="security-note">Paket, saldo, dan mutasi sesi tidak dibuat otomatis. Tidak ada saldo pasien yang ditampilkan atau diubah.</p>
      </template>

      <template v-else-if="feature?.slug === 'pengingat' || feature?.slug === 'reminder'">
        <div class="notice-card">
          <span aria-hidden="true">◷</span>
          <div>
            <b>Pengiriman pengingat belum aktif</b>
            <p>Jadwal dan kontak pasien belum terhubung. Integrasi WhatsApp tidak dikirim dari halaman pratinjau ini.</p>
          </div>
        </div>
        <section class="operations-card">
          <div class="toolbar-row">
            <div class="tab-list" role="tablist" aria-label="Status pengingat">
              <button
                v-for="tab in sectionMeta.tabs"
                :key="tab"
                type="button"
                role="tab"
                :aria-selected="activeTab === tab"
                :class="{ selected: activeTab === tab }"
                @click="activeTab = tab"
              >
                {{ tab }}
                <span class="count">—</span>
              </button>
            </div>
            <div class="toolbar-actions">
              <button class="secondary-action" type="button" disabled>Janji: besok</button>
              <button class="secondary-action" type="button" disabled>☷ Filter</button>
            </div>
          </div>
          <div class="table-scroll">
            <table>
              <thead>
                <tr>
                  <th>WAKTU JANJI</th>
                  <th>PASIEN</th>
                  <th>KONTAK UTAMA</th>
                  <th>LAYANAN</th>
                  <th>PRAKTISI</th>
                  <th>STATUS</th>
                  <th>AKSI</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td colspan="7" class="empty-row">Tidak ada data pengingat. Integrasi jadwal dan WhatsApp belum tersedia.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>
      </template>

      <template v-else>
        <section class="metric-grid report-metrics">
          <article>
            <span>Total janji</span>
            <b>—</b>
            <small>Data jadwal belum tersedia</small>
          </article>
          <article>
            <span>Hadir</span>
            <b>—</b>
            <small>Data kehadiran belum tersedia</small>
          </article>
          <article>
            <span>Tidak hadir</span>
            <b>—</b>
            <small>Data kehadiran belum tersedia</small>
          </article>
          <article>
            <span>Pembayaran terverifikasi</span>
            <b>—</b>
            <small>Modul pembayaran belum aktif</small>
          </article>
        </section>
        <section class="report-grid">
          <article class="operations-card">
            <header>
              <div>
                <h2>Distribusi janji per layanan</h2>
                <p>Belum ada data penjadwalan</p>
              </div>
              <span class="locked-tag">Belum terhubung</span>
            </header>
            <div class="report-empty">Rekap akan tersedia setelah sumber data jadwal dan kehadiran aktif.</div>
          </article>
          <article class="operations-card">
            <header>
              <div>
                <h2>Tabel laporan</h2>
                <p>Buka data yang dapat ditelusuri</p>
              </div>
            </header>
            <ul class="report-links">
              <li
                v-for="label in ['Rekap janji', 'Rekap kehadiran', 'Pembayaran terverifikasi']"
                :key="label"
              >
                <span>{{ label }}</span>
                <button type="button" disabled title="Laporan belum tersedia">Buka</button>
              </li>
            </ul>
          </article>
        </section>
      </template>
    </template>

    <template v-else-if="psychologistFeature && sectionMeta">
      <header class="feature-heading">
        <div>
          <p class="eyebrow">{{ sectionMeta.eyebrow }}</p>
          <h1>{{ sectionMeta.title }}</h1>
          <p class="muted">{{ sectionMeta.description }}</p>
        </div>
        <span class="locked-tag">Workspace Psikolog · Preview</span>
      </header>
      <template v-if="feature?.slug === 'jadwal-saya'">
        <section class="metric-grid psych-metrics">
          <article
            v-for="label in ['Janji hari ini', 'Hadir', 'Berikutnya', 'Dokumen aktif']"
            :key="label"
          >
            <span>{{ label }}</span>
            <b>—</b>
            <small>Data belum tersedia</small>
          </article>
        </section>
        <section class="operations-card">
          <div class="toolbar-row">
            <div class="toolbar-actions">
              <input
                aria-label="Cari nama, RM, atau kasus"
                placeholder="Cari nama, RM, atau kasus"
                disabled
              />
              <button class="secondary-action" type="button" disabled>Semua layanan</button>
              <button class="secondary-action" type="button" disabled>Semua status</button>
            </div>
            <span class="locked-tag">Janji belum terhubung</span>
          </div>
          <div class="table-scroll">
            <table>
              <thead>
                <tr>
                  <th>WAKTU</th>
                  <th>PASIEN</th>
                  <th>LAYANAN</th>
                  <th>JENIS KUNJUNGAN</th>
                  <th>KEHADIRAN</th>
                  <th>DOKUMEN</th>
                  <th>AKSI</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td colspan="7" class="empty-row">Belum ada jadwal Psikolog yang dapat ditampilkan.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>
      </template>
      <template v-else-if="feature?.slug === 'kasus'">
        <section class="case-summary operations-card">
          <div class="case-avatar">—</div>
          <div>
            <h2>Tidak ada kasus yang ditugaskan</h2>
            <p>Data pasien, kontak, layanan, dan jadwal baru muncul setelah sistem penugasan serta izin akses pasien disetujui.</p>
          </div>
          <span class="locked-tag">Assignment belum tersedia</span>
        </section>
        <section class="operations-card case-tabs">
          <div class="tab-list" role="tablist" aria-label="Bagian kasus">
            <button
              v-for="tab in [
                'Ringkasan',
                'Janji & Sesi',
                'Dokumen Kasus',
                'Instrumen & Rujukan',
                'Riwayat',
              ]"
              :key="tab"
              type="button"
              role="tab"
              :aria-selected="caseTab === tab"
              :class="{ selected: caseTab === tab }"
              @click="caseTab = tab"
            >
              {{ tab }}
            </button>
          </div>
          <div class="case-empty">
            <span class="empty-symbol">▤</span>
            <h2>{{ caseTab }}</h2>
            <p>Belum ada konteks pasien. Halaman tidak mencari atau memuat rekam pasien tanpa assignment server-side.</p>
          </div>
        </section>
      </template>
      <template v-else-if="feature?.slug === 'dokumen'">
        <div class="clinical-boundary">
          <b>Pratinjau template</b>
          <span>Daftar berikut adalah registry referensi. Isi formulir yang dapat dipreview memakai nilai sementara di browser dan tidak membuat dokumen pasien.</span>
        </div>
        <section class="operations-card document-reference">
          <header>
            <div>
              <h2>Template Psikolog</h2>
              <p>Revisi sumber dan persetujuan klinis masih perlu diverifikasi.</p>
            </div>
            <RouterLink to="/psikolog/forms">Buka katalog →</RouterLink>
          </header>
          <ul>
            <li v-for="item in psychologyDocuments" :key="item.code">
              <span class="reference-icon">▤</span>
              <div>
                <b>{{ item.name }}</b>
                <small>{{ item.code }} · {{ item.sourceRevisionStatus }}</small>
              </div>
              <RouterLink :to="`/psikolog/forms/${item.code}/preview`">Preview lokal</RouterLink>
            </li>
          </ul>
        </section>
      </template>
      <template v-else-if="feature?.slug === 'instrumen-rujukan'">
        <div class="clinical-boundary">
          <b>Konten instrumen tidak ditampilkan.</b>
          <span>Perizinan reproduksi, instruksi administrasi, norma, scoring, serta rujukan eksternal belum dikonfirmasi.</span>
        </div>
        <section class="psych-reference-list">
          <article v-for="item in psychologyReferences" :key="item.code" class="operations-card">
            <span class="reference-icon restricted-icon">▤</span>
            <div>
              <h2>{{ item.name }}</h2>
              <p>{{ item.code }} · {{ item.description }}</p>
              <small>Sumber: {{ item.sourceReference }} · {{ item.sourceRevisionStatus }}</small>
            </div>
            <button type="button" disabled title="Instrumen eksternal memerlukan otorisasi JMC">Tinjau rujukan</button>
          </article>
        </section>
      </template>
      <section v-else class="operations-card guide-empty">
        <span class="empty-symbol">?</span>
        <h2>Panduan belum tersedia</h2>
        <p>Panduan penggunaan dan kebijakan klinis JMC belum terhubung ke aplikasi.</p>
      </section>
    </template>

    <template v-else-if="therapistEvaluation">
      <header class="feature-heading">
        <div>
          <p class="eyebrow">WORKSPACE TERAPIS</p>
          <h1>Evaluasi Terapis</h1>
          <p class="muted">Evaluasi merupakan dokumen terpisah dari assessment dan laporan harian.</p>
        </div>
        <span class="locked-tag">Assignment belum tersedia</span>
      </header>
      <div class="clinical-boundary">
        <b>Mode aman</b>
        <span>Belum ada daftar pasien atau sesi yang ditugaskan. Evaluasi tidak bisa dibuat, disimpan, atau ditandatangani dari halaman ini.</span>
      </div>
      <section class="evaluation-layout">
        <article class="operations-card">
          <header class="evaluation-header">
            <div>
              <h2>Perlu evaluasi</h2>
              <p>Daftar ditampilkan jika appointment, assignment, dan eligibilitas dokumen tersedia.</p>
            </div>
            <span class="locked-tag">—</span>
          </header>
          <div class="table-scroll">
            <table>
              <thead>
                <tr>
                  <th>PASIEN & LAYANAN</th>
                  <th>PERIODE</th>
                  <th>JATUH TEMPO</th>
                  <th>STATUS</th>
                  <th>AKSI</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td colspan="5" class="empty-row">Belum ada evaluasi untuk ditampilkan.</td>
                </tr>
              </tbody>
            </table>
          </div>
          <footer>
            <RouterLink to="/terapis/forms/FORM-014/preview">Preview template evaluasi sumber</RouterLink>
            <span>Nilai preview hanya tersimpan sementara di halaman.</span>
          </footer>
        </article>
        <aside class="operations-card evaluation-rules">
          <h2>Alur evaluasi</h2>
          <ol>
            <li
              v-for="step in [
                'Tinjau riwayat layanan',
                'Isi hasil dan rekomendasi',
                'Simpan draft atau sign',
                'Admin mencatat tindak lanjut',
              ]"
              :key="step"
            >
              <b>{{ step }}</b>
              <span>Belum aktif · menunggu kebijakan dan API</span>
            </li>
          </ol>
        </aside>
      </section>
    </template>

    <template v-else-if="therapistSchedule && sectionMeta">
      <header class="feature-heading">
        <div>
          <p class="eyebrow">JADWAL TERAPIS</p>
          <h1>Janji & Sesi</h1>
          <p class="muted">Jadwal dan assignment Terapis belum tersedia.</p>
        </div>
        <span class="locked-tag">Belum terhubung</span>
      </header>
      <section class="metric-grid psych-metrics">
        <article
          v-for="label in ['Sesi hari ini', 'Hadir', 'Berikutnya', 'Dokumen aktif']"
          :key="label"
        >
          <span>{{ label }}</span>
          <b>—</b>
          <small>Data belum tersedia</small>
        </article>
      </section>
      <section class="operations-card">
        <div class="toolbar-row">
          <div class="toolbar-actions">
            <input
              aria-label="Cari jadwal"
              placeholder="Cari pasien, layanan, atau sesi"
              disabled
            />
            <button class="secondary-action" type="button" disabled>Semua status</button>
          </div>
          <span class="locked-tag">Appointment belum tersedia</span>
        </div>
        <div class="table-scroll">
          <table>
            <thead>
              <tr>
                <th>WAKTU</th>
                <th>PASIEN</th>
                <th>LAYANAN</th>
                <th>SESI</th>
                <th>KEHADIRAN</th>
                <th>DOKUMEN</th>
                <th>AKSI</th>
              </tr>
            </thead>
            <tbody>
              <tr><td colspan="7" class="empty-row">Belum ada sesi yang ditugaskan.</td></tr>
            </tbody>
          </table>
        </div>
      </section>
    </template>

    <template v-else-if="therapistSession">
      <div class="clinical-toolbar">
        <div>
          <span>Terapis</span>
          <b>›</b>
          <strong>Workspace Sesi</strong>
        </div>
        <label>
          <span class="sr-only">Cari pasien, nomor RM, atau terapis</span>
          <input placeholder="Cari pasien, no. RM, atau terapis" disabled />
        </label>
        <time>
          {{
            new Intl.DateTimeFormat('id-ID', {
              weekday: 'long',
              day: 'numeric',
              month: 'short',
            }).format(new Date())
          }}
        </time>
        <button type="button" disabled aria-label="Notifikasi">♧</button>
      </div>
      <header class="session-context">
        <div class="session-badge">Pratinjau</div>
        <div>
          <p class="eyebrow">WORKSPACE KLINIS · {{ workspaces[workspace].label.toUpperCase() }}</p>
          <h1>{{ sessionTitle }}</h1>
          <p class="muted">Contoh tata letak JMC. Data pasien dan sesi tidak dimuat pada pratinjau ini.</p>
        </div>
        <span class="draft-label">Tidak tersimpan</span>
      </header>
      <div class="clinical-boundary">
        <b>Mode pratinjau</b>
        <span>Assessment, laporan sesi, dan evaluasi merupakan dokumen terpisah. Tidak ada rekam klinis, pasien tugas, penyimpanan draf, atau tanda tangan elektronik yang diaktifkan.</span>
      </div>
      <section class="session-preview-grid">
        <article class="operations-card session-document">
          <header>
            <div>
              <p class="eyebrow">DOKUMEN AKTIF</p>
              <h2>{{ sessionTitle }}</h2>
            </div>
            <span class="draft-label">PREVIEW</span>
          </header>
          <div class="session-fields">
            <label>No. RM<input value="Belum ada konteks pasien" disabled />
            </label>
            <label>Nama / inisial pasien<input value="Belum ada konteks pasien" disabled />
            </label>
            <label>Nomor sesi<input value="—" disabled />
            </label>
            <label>Tanggal<input value="—" disabled />
            </label>
            <label>Kode layanan<input value="—" disabled />
            </label>
            <label>Praktisi<input :value="auth.user?.email ?? '—'" disabled />
            </label>
          </div>
          <label class="session-note-label">CATATAN SESI<textarea
              disabled
              placeholder="Kolom catatan hanya tersedia pada alur klinis yang telah disetujui."
            ></textarea>
          </label>
          <p class="muted">Form ini hanya gambaran tata letak. Isi klinis tidak dimuat atau disimpan.</p>
        </article>
        <aside class="operations-card session-steps">
          <h2>Alur dokumen</h2>
          <ol>
            <li class="current">
              <b>Tinjau konteks</b>
              <span>Belum tersedia</span>
            </li>
            <li>
              <b>Assessment</b>
              <span>Dokumen terpisah</span>
            </li>
            <li>
              <b>Laporan sesi</b>
              <span>Belum tersedia</span>
            </li>
            <li>
              <b>Preview & tanda tangan</b>
              <span>Dinonaktifkan</span>
            </li>
          </ol>
        </aside>
      </section>
      <footer class="session-actions">
        <span>Pratinjau saja · Tidak ada perubahan tersimpan</span>
        <button class="secondary-action" type="button" disabled>◉ Preview</button>
        <button class="secondary-action" type="button" disabled>Simpan draft</button>
        <button class="sign-action" type="button" disabled>Sign dokumen</button>
      </footer>
    </template>

    <AdminPageHeading
      v-else-if="workspace === 'admin' && feature?.slug === 'impor-data'"
      class="admin-feature-heading"
      :eyebrow="`Workspace ${workspaces[workspace].label}`"
      :title="feature.label"
      :description="featureDescriptions['impor-data'] ?? ''"
    >
      <template #action>
        <RouterLink class="page-primary-action" to="/admin/clinic-dashboard">
          Kembali ke dashboard
        </RouterLink>
      </template>
    </AdminPageHeading>
    <header v-else class="page-header">
      <div>
        <p class="eyebrow">WORKSPACE {{ workspaces[workspace].label.toUpperCase() }}</p>
        <h1>{{ feature?.label }}</h1>
        <p class="muted">{{ featureDescriptions[feature?.slug ?? ''] }}</p>
      </div>
      <RouterLink
        :to="
          workspace === 'admin'
            ? '/admin/clinic-dashboard'
            : workspace === 'tka'
              ? '/terapis'
              : '/psikolog'
        "
      >Kembali ke dashboard</RouterLink>
    </header>
    <section v-if="settings" class="workspace-account" aria-labelledby="account-title">
      <h2 id="account-title">Akun Anda</h2>
      <dl>
        <div>
          <dt>Email</dt>
          <dd>{{ auth.user?.email }}</dd>
        </div>
        <div>
          <dt>Workspace</dt>
          <dd>{{ workspaces[workspace].label }}</dd>
        </div>
      </dl>
      <p>Untuk bantuan akun atau perubahan akses, <RouterLink to="/support">hubungi Sitara Developer</RouterLink>.</p>
    </section>
    <section
      v-else-if="
        !adminFeature &&
        !psychologistFeature &&
        !therapistSession &&
        !therapistEvaluation &&
        !therapistSchedule
      "
      class="workspace-empty"
      aria-labelledby="feature-empty-title"
    >
      <span class="empty-symbol" aria-hidden="true">▤</span>
      <h2 id="feature-empty-title">Belum ada data {{ feature?.label.toLocaleLowerCase('id-ID') }}
      </h2>
      <p>Halaman ini sudah disiapkan. Pengisian dan pengelolaan data belum tersedia karena fitur belum terhubung ke layanan data.</p>
      <RouterLink
        :to="
          workspace === 'admin'
            ? '/admin/clinic-dashboard'
            : workspace === 'tka'
              ? '/terapis'
              : '/psikolog'
        "
      >Kembali ke dashboard</RouterLink>
    </section>
  </AppLayout>
</template>

<style scoped>
.admin-feature-heading {
  margin-bottom: 24px;
}
.feature-heading {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 22px;
}
.feature-heading h1 {
  color: #173b50;
  font-size: 25px;
}
.feature-heading .muted {
  margin-top: 5px;
  color: #6f838b;
  font-size: 12px;
}
.locked-tag,
.draft-label {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 5px 9px;
  border-radius: 16px;
  background: #e8f3f6;
  color: #52717c;
  font-size: 10px;
  font-weight: 600;
  vertical-align: middle;
}
.primary-action,
.secondary-action,
.sign-action {
  min-height: 36px;
  padding: 0 12px;
  border: 1px solid #dce7e8;
  border-radius: 8px;
  background: white;
  color: #38535e;
  font-size: 11px;
  font-weight: 650;
}
.primary-action {
  border-color: #31b5f7;
  background: #31b5f7;
  color: white;
}
.primary-action:disabled,
.secondary-action:disabled,
.sign-action:disabled {
  opacity: 0.56;
}
.operations-card {
  min-width: 0;
  border: 1px solid #e2ebea;
  border-radius: 11px;
  background: white;
  overflow: hidden;
}
.toolbar-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 12px 14px;
  border-bottom: 1px solid #e7eeee;
}
.tab-list,
.toolbar-actions {
  display: flex;
  align-items: center;
  gap: 6px;
  min-width: 0;
}
.tab-list {
  padding: 4px;
  border-radius: 8px;
  background: #f4f7f7;
  overflow: auto;
}
.tab-list button {
  flex: none;
  min-height: 30px;
  padding: 0 11px;
  border: 0;
  border-radius: 6px;
  background: transparent;
  color: #62767a;
  font-size: 10px;
  font-weight: 600;
  white-space: nowrap;
}
.tab-list button.selected {
  background: #32b5f4;
  color: white;
}
.count {
  margin-left: 5px;
  opacity: 0.7;
}
.toolbar-actions input {
  width: 180px;
  height: 34px;
  padding: 0 10px;
  border: 1px solid #e1e9e8;
  border-radius: 7px;
  background: #f8fafa;
  font-size: 10px;
}
.toolbar-actions input:disabled {
  opacity: 0.7;
}
.table-scroll {
  width: 100%;
  overflow: auto;
}
.operations-card table {
  width: 100%;
  border-collapse: collapse;
  min-width: 720px;
}
.operations-card th {
  height: 36px;
  padding: 0 12px;
  background: #f8fbfa;
  color: #6d8284;
  text-align: left;
  font-size: 9px;
  letter-spacing: 0.04em;
  font-weight: 700;
}
.operations-card td {
  height: 60px;
  padding: 10px 12px;
  border-top: 1px solid #e8eeee;
  color: #314c56;
  font-size: 11px;
}
.empty-row {
  text-align: center;
  color: #849397 !important;
}
.inline-state,
.security-note {
  padding: 12px 15px;
  color: #718489;
  font-size: 10px;
}
.security-note {
  padding: 2px 3px;
}
.schedule-grid {
  display: grid;
  grid-template-columns: 75px repeat(5, minmax(100px, 1fr));
  overflow: auto;
}
.schedule-cell {
  min-height: 52px;
  padding: 9px 8px;
  border-right: 1px solid #e6eeee;
  border-bottom: 1px solid #e6eeee;
}
.day-cell {
  background: #f8fbfb;
  color: #49636a;
  text-align: center;
  font-size: 10px;
  font-weight: 700;
}
.day-cell small {
  display: block;
  margin-top: 4px;
  color: #91a0a2;
  font-size: 8px;
  font-weight: 400;
}
.time-cell {
  color: #65797e;
  text-align: center;
  font-size: 9px;
  font-weight: 600;
}
.empty-slot {
  background: #fff;
}
.metric-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
}
.metric-grid article {
  display: grid;
  gap: 6px;
  min-height: 96px;
  padding: 14px;
  border: 1px solid #e2ebea;
  border-radius: 10px;
  background: white;
}
.metric-grid article span {
  color: #61767b;
  font-size: 10px;
}
.metric-grid article b {
  color: #1e465b;
  font-size: 23px;
}
.metric-grid article small {
  color: #89989a;
  font-size: 9px;
}
.notice-card {
  display: flex;
  gap: 12px;
  padding: 15px;
  border: 1px solid #cde9e2;
  border-radius: 10px;
  background: #f0faf7;
  color: #23635a;
}
.notice-card > span {
  font-size: 20px;
}
.notice-card b {
  font-size: 12px;
}
.notice-card p {
  margin-top: 4px;
  color: #527c75;
  font-size: 10px;
  line-height: 1.6;
}
.report-grid {
  display: grid;
  grid-template-columns: 1.35fr 1fr;
  gap: 14px;
}
.report-grid .operations-card {
  padding: 17px;
}
.report-grid header {
  display: flex;
  align-items: start;
  justify-content: space-between;
  gap: 12px;
}
.report-grid h2 {
  color: #254559;
  font-size: 13px;
}
.report-grid header p {
  margin-top: 5px;
  color: #809195;
  font-size: 10px;
}
.report-empty {
  display: grid;
  place-items: center;
  min-height: 240px;
  color: #829194;
  font-size: 11px;
  text-align: center;
}
.report-links {
  display: grid;
  gap: 8px;
  margin: 18px 0 0;
  padding: 0;
  list-style: none;
}
.report-links li {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 13px;
  border: 1px solid #edf1f0;
  border-radius: 8px;
  color: #3e5a66;
  font-size: 11px;
}
.report-links button {
  padding: 6px 9px;
  border: 0;
  border-radius: 6px;
  background: #f2f5f5;
  color: #879596;
  font-size: 10px;
}
.clinical-toolbar {
  display: flex;
  align-items: center;
  gap: 16px;
  min-height: 44px;
  margin: -24px -28px 0;
  padding: 0 22px;
  border-bottom: 1px solid #e7eeee;
  background: white;
}
.clinical-toolbar > div {
  display: flex;
  gap: 8px;
  align-items: center;
  color: #71858b;
  font-size: 10px;
  white-space: nowrap;
}
.clinical-toolbar > div strong {
  color: #284b5d;
}
.clinical-toolbar label {
  flex: 1;
  max-width: 310px;
}
.clinical-toolbar input {
  width: 100%;
  height: 31px;
  padding: 0 11px;
  border: 1px solid #dfe8e8;
  border-radius: 6px;
  font-size: 10px;
}
.clinical-toolbar time {
  margin-left: auto;
  color: #5d747c;
  font-size: 10px;
}
.clinical-toolbar > button {
  width: 30px;
  height: 30px;
  border: 1px solid #e0e9e8;
  border-radius: 7px;
  background: white;
}
.session-context {
  display: flex;
  align-items: center;
  gap: 13px;
  padding: 2px 0;
}
.session-badge {
  display: grid;
  place-items: center;
  width: 42px;
  height: 42px;
  border-radius: 10px;
  background: #eaf5f8;
  color: #197096;
  font-size: 10px;
  font-weight: 700;
}
.session-context > div:nth-child(2) {
  flex: 1;
}
.session-context h1 {
  color: #1c4054;
  font-size: 20px;
}
.session-context .eyebrow {
  margin-bottom: 2px;
}
.session-context .muted {
  margin-top: 4px;
  font-size: 10px;
}
.clinical-boundary {
  display: flex;
  gap: 10px;
  padding: 12px 14px;
  border-radius: 8px;
  background: #edf7fc;
  color: #245c78;
  font-size: 10px;
  line-height: 1.6;
}
.clinical-boundary b {
  flex: none;
}
.session-preview-grid {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 230px;
  gap: 14px;
}
.session-document {
  padding: 18px;
}
.session-document > header {
  display: flex;
  justify-content: space-between;
  align-items: start;
  margin-bottom: 18px;
}
.session-document h2 {
  color: #1d4054;
  font-size: 15px;
}
.session-fields {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 13px;
}
.session-fields label,
.session-note-label {
  display: grid;
  gap: 5px;
  color: #405563;
  font-size: 9px;
  font-weight: 700;
  letter-spacing: 0.03em;
}
.session-fields input {
  height: 34px;
  padding: 0 9px;
  border: 1px solid #d9e2e6;
  border-radius: 5px;
  background: #f7f9fa;
  color: #6d7e83;
  font-size: 10px;
}
.session-note-label {
  margin-top: 15px;
}
.session-note-label textarea {
  height: 130px;
  padding: 10px;
  border: 1px solid #d9e2e6;
  border-radius: 5px;
  background: #fafbfc;
  resize: none;
  font-size: 10px;
  line-height: 1.5;
}
.session-document > .muted {
  margin-top: 9px;
  font-size: 9px;
}
.session-steps {
  padding: 17px;
}
.session-steps h2 {
  color: #284b5c;
  font-size: 13px;
}
.session-steps ol {
  display: grid;
  gap: 0;
  margin: 18px 0 0;
  padding: 0;
  list-style: none;
}
.session-steps li {
  display: grid;
  gap: 4px;
  padding: 13px 10px;
  border-left: 2px solid #e4ebed;
  color: #536b73;
}
.session-steps li.current {
  border-color: #29aef0;
  background: #eef8fc;
}
.session-steps b {
  font-size: 10px;
}
.session-steps span {
  font-size: 9px;
  color: #839397;
}
.session-actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 8px;
  padding: 12px;
  border-top: 1px solid #e3eaea;
  background: white;
}
.session-actions > span {
  margin-right: auto;
  color: #8a7a43;
  font-size: 9px;
}
.sign-action {
  border-color: #97c846;
  background: #97c846;
  color: #234410;
}
@media (max-width: 850px) {
  .metric-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .report-grid {
    grid-template-columns: 1fr;
  }
  .session-preview-grid {
    grid-template-columns: 1fr;
  }
  .session-steps ol {
    grid-template-columns: repeat(2, 1fr);
  }
  .toolbar-row {
    align-items: flex-start;
    flex-direction: column;
  }
  .toolbar-actions {
    width: 100%;
    justify-content: flex-end;
  }
  .clinical-toolbar {
    margin: -16px -16px 0;
    padding: 0 16px;
  }
  .clinical-toolbar time {
    display: none;
  }
}
.psych-metrics {
  margin: 0;
}
.case-summary {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 16px;
}
.case-avatar {
  display: grid;
  place-items: center;
  width: 42px;
  height: 42px;
  flex: none;
  border-radius: 9px;
  background: #eaf5f8;
  color: #26799a;
  font-weight: 700;
}
.case-summary h2 {
  color: #26495b;
  font-size: 13px;
}
.case-summary p {
  max-width: 650px;
  margin-top: 5px;
  color: #71848a;
  font-size: 10px;
  line-height: 1.55;
}
.case-summary .locked-tag {
  margin-left: auto;
  flex: none;
}
.case-tabs {
  padding: 10px 14px 0;
}
.case-tabs > .tab-list {
  display: flex;
  width: max-content;
  max-width: 100%;
  border-bottom: 1px solid #e5ecec;
  border-radius: 0;
  background: white;
}
.case-tabs .tab-list button {
  border-radius: 0;
}
.case-empty,
.guide-empty {
  display: grid;
  justify-items: center;
  align-content: center;
  min-height: 230px;
  padding: 24px;
  text-align: center;
}
.case-empty h2,
.guide-empty h2 {
  color: #34515e;
  font-size: 13px;
}
.case-empty p,
.guide-empty p {
  max-width: 440px;
  margin-top: 6px;
  color: #819095;
  font-size: 10px;
  line-height: 1.6;
}
.document-reference {
  padding: 17px;
}
.document-reference > header {
  display: flex;
  align-items: start;
  justify-content: space-between;
  gap: 12px;
}
.document-reference > header h2 {
  color: #26485b;
  font-size: 13px;
}
.document-reference > header p {
  margin-top: 5px;
  color: #7b8c91;
  font-size: 10px;
}
.document-reference > header a {
  font-size: 10px;
  text-decoration: none;
}
.document-reference ul {
  display: grid;
  gap: 8px;
  margin: 14px 0 0;
  padding: 0;
  list-style: none;
}
.document-reference li {
  display: flex;
  align-items: center;
  gap: 11px;
  padding: 11px;
  border: 1px solid #eaf0f0;
  border-radius: 8px;
}
.document-reference li > div {
  display: grid;
  flex: 1;
  gap: 4px;
  min-width: 0;
}
.document-reference li b {
  color: #34505d;
  font-size: 10px;
}
.document-reference li small {
  color: #859397;
  font-size: 9px;
  line-height: 1.5;
}
.document-reference li > a {
  font-size: 9px;
  white-space: nowrap;
}
.psych-reference-list {
  display: grid;
  gap: 10px;
}
.psych-reference-list article {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 15px;
}
.psych-reference-list article > div {
  flex: 1;
  min-width: 0;
}
.psych-reference-list h2 {
  color: #2d4b5a;
  font-size: 11px;
}
.psych-reference-list p,
.psych-reference-list small {
  display: block;
  margin-top: 4px;
  color: #75868b;
  font-size: 9px;
  line-height: 1.5;
}
.psych-reference-list button {
  padding: 8px 10px;
  border: 1px solid #dbe4e5;
  border-radius: 7px;
  background: #f6f8f8;
  color: #738387;
  font-size: 9px;
}
.restricted-icon {
  background: #f1edff;
  color: #7654b8;
}
.evaluation-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.5fr) minmax(210px, 0.7fr);
  gap: 13px;
}
.evaluation-layout .operations-card {
  min-width: 0;
}
.evaluation-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 15px;
  border-bottom: 1px solid #e7eeee;
}
.evaluation-header h2 {
  color: #2b4a5b;
  font-size: 13px;
}
.evaluation-header p {
  margin-top: 4px;
  color: #829094;
  font-size: 9px;
  line-height: 1.5;
}
.evaluation-layout table {
  width: 100%;
  min-width: 510px;
  border-collapse: collapse;
}
.evaluation-layout th {
  padding: 10px 11px;
  background: #f8fbfb;
  color: #73868a;
  text-align: left;
  font-size: 8px;
}
.evaluation-layout td {
  padding: 15px 11px;
  border-top: 1px solid #ebefef;
  font-size: 9px;
}
.evaluation-layout footer {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  padding: 13px;
  border-top: 1px solid #e8eeee;
  font-size: 9px;
}
.evaluation-layout footer a {
  text-decoration: none;
}
.evaluation-layout footer span {
  color: #829195;
  text-align: right;
}
.evaluation-rules {
  padding: 15px;
}
.evaluation-rules h2 {
  color: #2b4b5b;
  font-size: 12px;
}
.evaluation-rules ol {
  display: grid;
  gap: 0;
  margin: 12px 0 0;
  padding: 0;
  list-style: none;
}
.evaluation-rules li {
  display: grid;
  gap: 4px;
  padding: 11px 8px;
  border-left: 2px solid #e5ecec;
}
.evaluation-rules li b {
  color: #435d68;
  font-size: 9px;
}
.evaluation-rules li span {
  color: #879598;
  font-size: 8px;
}
@media (max-width: 850px) {
  .evaluation-layout {
    grid-template-columns: 1fr;
  }
}
@media (max-width: 560px) {
  .feature-heading {
    flex-direction: column;
  }
  .feature-heading h1 {
    font-size: 22px;
  }
  .feature-heading > .primary-action,
  .feature-heading > .secondary-action {
    align-self: stretch;
  }
  .metric-grid {
    gap: 8px;
  }
  .metric-grid article {
    min-height: 85px;
    padding: 11px;
  }
  .metric-grid article b {
    font-size: 19px;
  }
  .toolbar-actions {
    justify-content: space-between;
  }
  .toolbar-actions input {
    flex: 1;
    width: 100px;
  }
  .schedule-grid {
    grid-template-columns: 58px repeat(5, 95px);
  }
  .session-context {
    align-items: flex-start;
    flex-wrap: wrap;
  }
  .session-fields {
    grid-template-columns: 1fr;
  }
  .session-actions {
    justify-content: stretch;
    flex-wrap: wrap;
  }
  .session-actions > span {
    width: 100%;
  }
  .session-actions button {
    flex: 1;
  }
  .clinical-toolbar > div {
    display: none;
  }
  .clinical-toolbar label {
    max-width: none;
  }
  .case-summary {
    align-items: flex-start;
    flex-wrap: wrap;
  }
  .case-summary .locked-tag {
    margin-left: 0;
  }
  .document-reference li {
    align-items: flex-start;
    flex-wrap: wrap;
  }
  .document-reference li > div {
    flex-basis: calc(100% - 45px);
  }
  .document-reference li > a {
    margin-left: 42px;
  }
  .psych-reference-list article {
    align-items: flex-start;
    flex-wrap: wrap;
  }
  .psych-reference-list button {
    margin-left: 44px;
  }
  .evaluation-layout footer {
    align-items: flex-start;
    flex-direction: column;
  }
  .evaluation-layout footer span {
    text-align: left;
  }
}
</style>
