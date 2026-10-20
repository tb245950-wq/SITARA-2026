<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import AppLayout from '../components/AppLayout.vue'
import AppHeader from '../components/AppHeader.vue'
import DashboardCard from '../components/DashboardCard.vue'
import DashboardStatistics from '../components/DashboardStatistics.vue'
import StateMessage from '../components/StateMessage.vue'
import { workspaceKeys, workspaceAsset, type WorkspaceKey } from '../workspaces'
const route = useRoute()
const workspace = computed<WorkspaceKey>(() => workspaceKeys.find(key => key === route.params.workspace) ?? 'admin')
const demoPeople = ['Contoh A', 'Contoh B', 'Contoh C', 'Contoh D']
</script>
<template>
  <AppLayout :workspace="workspace">
    <div class="preview-notice" role="note"><strong>PREVIEW DEVELOPMENT · DATA SINTETIS</strong><p>Belum terhubung ke layanan klinis. Seluruh menu dan tindakan klinis nonaktif.</p><nav aria-label="Pilih referensi visual"><RouterLink v-for="key in workspaceKeys" :key="key" :to="`/preview/${key}`">{{ key === 'psychologist' ? 'Psikolog' : key === 'tka' ? 'TKA / Terapis' : 'Admin' }}</RouterLink><RouterLink to="/">Kembali ke SITARA</RouterLink></nav></div>
    <AppHeader :workspace="workspace" />
    <DashboardStatistics :workspace="workspace" />
    <template v-if="workspace === 'admin'">
      <div class="dashboard-columns admin-charts">
        <DashboardCard title="Department Active Bed Load" description="Contoh visual — bukan informasi fasilitas JMC"><div v-for="(label, index) in ['Emergency Unit', 'Cardiology Dept', 'Pediatrics', 'Orthopedics Ward']" :key="label" class="load-row"><div>{{ label }}<span>{{ [92, 88, 42, 65][index] }}% Capacity</span></div><progress :value="[92, 88, 42, 65][index]" max="100">Contoh kapasitas</progress></div></DashboardCard>
        <DashboardCard title="Patient Admission Flow by Hour" description="Distribusi contoh sintetis"><div class="bar-chart" role="img" aria-label="Contoh enam batang: 30, 55, 42, 48, 25, 15"><div v-for="(value, index) in [30, 55, 42, 48, 25, 15]" :key="index"><span :style="{ height: `${value * 2}px` }"></span><small>{{ ['08:00','10:00','12:00','14:00','16:00','18:00'][index] }}</small></div></div></DashboardCard>
      </div>
      <DashboardCard v-for="title in ['Pendaftaran', 'Data Pasien', 'Jadwal']" :key="title" :title="title" description="Contoh data sintetis"><div class="table-scroll"><table><thead><tr><th>Pasien</th><th>Layanan</th><th>Waktu</th><th>Status</th><th>Action</th></tr></thead><tbody><tr v-for="(person, index) in demoPeople" :key="person"><td><span class="initials">{{ index + 1 }}</span>{{ person }}</td><td>Layanan contoh {{ index + 1 }}<small>Petugas demo</small></td><td>{{ ['09.30','09.45','10.00','10.15'][index] }}</td><td><span class="badge">Contoh</span></td><td><button class="badge" disabled>Belum tersedia</button></td></tr></tbody></table></div></DashboardCard>
    </template>
    <template v-else>
      <div class="dashboard-columns">
        <DashboardCard :title="workspace === 'psychologist' ? 'Alur asesmen' : 'Jadwal hari ini'" description="Contoh sintetis — tanpa data pasien">
          <div class="table-scroll"><table><thead><tr><th>{{ workspace === 'psychologist' ? 'Pasien' : 'Waktu' }}</th><th>{{ workspace === 'psychologist' ? 'Instrumen' : 'Klien' }}</th><th>Tahap</th><th>Status</th></tr></thead><tbody><tr v-for="(person, index) in demoPeople" :key="person"><td>{{ workspace === 'psychologist' ? person : ['09.00','10.30','13.00','15.00'][index] }}</td><td>{{ workspace === 'psychologist' ? 'Instrumen demo' : person }}<small>{{ workspace === 'tka' ? 'Sesi contoh · WIB' : 'Tanpa skor klinis' }}</small></td><td><span class="stage-dot"></span>Pratinjau</td><td><span class="badge">Sintetis</span></td></tr></tbody></table></div>
        </DashboardCard>
        <DashboardCard :title="workspace === 'psychologist' ? 'Laporan klinis' : 'Prioritas hari ini'" description="Contoh panel referensi">
          <div v-for="(value, index) in [82,64,40]" :key="value" class="report-item"><div><span class="report-icon"><img :src="workspaceAsset(workspace, workspace === 'psychologist' ? 'imgFileText' : ['imgFilePenLine','imgBookOpenText','imgSend'][index]!)" alt=""></span><div><strong>Dokumen contoh {{ index + 1 }}</strong><small>Draf sintetis · belum terintegrasi</small></div></div><progress v-if="workspace === 'psychologist'" :value="value" max="100" :aria-label="`Progres contoh ${index + 1}`">{{ value }}%</progress></div>
        </DashboardCard>
      </div>
      <DashboardCard :title="workspace === 'psychologist' ? 'Jadwal berikutnya' : 'Klien aktif'" description="Seluruh identitas di bawah adalah sintetis"><div class="schedule-cards"><article v-for="(person, index) in demoPeople.slice(0, workspace === 'psychologist' ? 3 : 4)" :key="person"><strong>{{ workspace === 'psychologist' ? ['10.00','13.30','15.30'][index] : person }}</strong><div>{{ workspace === 'psychologist' ? person : 'Sesi contoh' }}<small>{{ workspace === 'psychologist' ? 'Agenda demo · WIB' : 'Tanpa informasi klinis' }}</small></div><img v-if="workspace === 'psychologist'" :src="workspaceAsset(workspace, 'imgChevronRight')" alt=""></article></div></DashboardCard>
      <DashboardCard title="Status integrasi"><StateMessage>Belum ada data klinis. Pemetaan izin workspace menunggu persetujuan.</StateMessage></DashboardCard>
    </template>
  </AppLayout>
</template>
