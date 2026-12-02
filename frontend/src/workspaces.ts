// Visual configuration only. No canonical role or permission mapping is approved.
export const workspaceKeys = ['admin', 'psychologist', 'tka'] as const
export type WorkspaceKey = typeof workspaceKeys[number]
// Terapis navigation follows the supplied JMC workspace map. These routes render
// a local preview shell until assignment, session, and clinical-document APIs exist.
const psychologistNavigation = ['Dashboard', 'Janji & Sesi', 'Kasus', 'Formulir', 'Pengaturan']
const therapistNavigation = ['Janji & Sesi', 'Layanan TKA', 'Catatan Sesi', 'Evaluasi', 'Panduan', 'Pengaturan']
export const workspaces = {
  admin: { label: 'Admin', title: 'Dashboard Admin', description: 'Ringkasan pendaftaran dan operasional SITARA.', action: '',
    navigation: ['Dashboard', 'Pendaftaran', 'Pasien', 'Janji & Antrean', 'Pembayaran', 'Paket TKA', 'Pengingat', 'Rekap', 'Impor Data'],
    stats: [ ['Pendaftaran', '—', 'Belum ada data', 'imgEllipse'], ['Janji & antrean', '—', 'Belum ada data', 'imgClock'], ['Pasien', '—', 'Belum ada data', 'imgBed'], ['Layanan', '—', 'Belum ada data', 'imgStethoscope'] ] },
  psychologist: { label: 'Psikolog', title: 'Dashboard Psikolog', description: 'Ringkasan asesmen, laporan, dan jadwal Anda.', action: '', navigation: psychologistNavigation,
    stats: [ ['Asesmen aktif', '—', 'Belum ada data', 'imgClipboardCheck'], ['Pasien ditugaskan', '—', 'Belum ada data', 'imgUserRoundSearch'], ['Laporan', '—', 'Belum ada data', 'imgFileChartColumn'], ['Jadwal hari ini', '—', 'Belum ada data', 'imgCalendarRange1'] ] },
  tka: { label: 'Terapis', title: 'Dashboard Terapis', description: 'Ringkasan jadwal, sesi, dan catatan terapi Anda.', action: '', navigation: therapistNavigation,
    stats: [ ['Sesi hari ini', '—', 'Belum ada data', 'imgCalendarClock'], ['Pasien ditugaskan', '—', 'Belum ada data', 'imgUsersRound'], ['Catatan draf', '—', 'Belum ada data', 'imgNotebookPen'], ['Evaluasi', '—', 'Belum ada data', 'imgListChecks'] ] },
}
const featureSlugs: Record<string, string> = {
  'Dashboard': '', 'Pendaftaran': 'pendaftaran', 'Pasien': 'pasien', 'Pasien & RM': 'pasien-rm', 'Formulir': 'formulir', 'Kasus': 'kasus',
  'Layanan': 'layanan', 'Janji & Antrean': 'janji-antrean', 'Kehadiran': 'kehadiran',
  'Pembayaran': 'pembayaran', 'Paket TKA': 'paket-tka', 'Pengingat': 'pengingat', 'Reminder': 'reminder',
  'Dokumen': 'dokumen', 'Rekap': 'rekap', 'Impor Data': 'impor-data', 'Settings': 'settings',
  'Jadwal Saya': 'jadwal-saya', 'Pasien Ditugaskan': 'pasien-ditugaskan',
  'Janji & Sesi': 'jadwal-saya', 'Layanan TKA': 'layanan-tka', 'Catatan Sesi': 'laporan-harian',
  'Panduan': 'panduan', 'Sesi TKA': 'sesi-tka', 'Assessment': 'assessment', 'Laporan Harian': 'laporan-harian',
  'Evaluasi': 'evaluasi', 'Dokumen Saya': 'dokumen-saya', 'Pengaturan': 'settings',
}
export function workspaceNavigation(workspace: WorkspaceKey) {
  return workspaces[workspace].navigation.map(label => {
    const uatModule: Record<string, string> = {
      'Dashboard': 'overview', 'Pasien': 'patients', 'Janji & Antrean': 'appointments',
      'Pembayaran': 'payments', 'Paket TKA': 'packages', 'Pengingat': 'reminders',
      'Rekap': 'reports', 'Impor Data': 'imports',
    }
    const localUatEnabled = import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true'
    const useLocalUat = workspace === 'admin' && localUatEnabled && Boolean(uatModule[label])
    const path = useLocalUat
      ? `/admin/exploratory-uat?module=${uatModule[label]}`
      : workspace === 'tka'
      ? label === 'Formulir' ? '/terapis/forms' : label === 'Dashboard' ? '/terapis' : label === 'Janji & Sesi' ? '/terapis/schedule' : label === 'Layanan TKA' ? '/terapis/services' : label === 'Catatan Sesi' ? '/terapis/session-notes' : label === 'Evaluasi' ? '/terapis/evaluations' : localUatEnabled && label === 'Panduan' ? '/terapis/account?tab=help' : localUatEnabled && label === 'Pengaturan' ? '/terapis/account?tab=profile' : `/preview/${workspace}/${featureSlugs[label]}`
      : workspace === 'psychologist'
        ? label === 'Formulir' ? '/psikolog/forms' : label === 'Dashboard' ? '/psikolog' : label === 'Janji & Sesi' ? '/psikolog/schedule' : label === 'Kasus' ? '/psikolog/cases' : localUatEnabled && label === 'Pengaturan' ? '/psikolog/account?tab=profile' : `/preview/${workspace}/${featureSlugs[label]}`
      : workspace === 'admin' && label === 'Dashboard'
          ? '/admin/clinic-dashboard'
          : workspace === 'admin' && label === 'Pendaftaran'
            ? '/admin/registrations'
            : workspace === 'admin' && label === 'Pasien'
              ? '/admin/patients'
              : workspace === 'admin' && label === 'Janji & Antrean'
                ? '/admin/appointments'
            : workspace === 'admin' && label === 'Layanan'
              ? '/preview/admin/layanan'
          : `/preview/${workspace}${featureSlugs[label] ? '/' + featureSlugs[label] : ''}`
    return { label, slug: featureSlugs[label]!, path }
  })
}
export const featureDescriptions: Record<string, string> = {
  'pasien': 'Daftar pasien dan informasi administratif yang tersedia.',
  'pendaftaran': 'Daftar pendaftaran pasien dan status proses pendaftarannya.',
  'pasien-rm': 'Daftar pasien dan referensi rekam medis.',
  'layanan': 'Daftar layanan yang tersedia di SITARA.',
  'janji-antrean': 'Daftar janji layanan dan antrean pasien.',
  'kehadiran': 'Daftar kehadiran untuk layanan terjadwal.',
  'pembayaran': 'Daftar pembayaran layanan.',
  'paket-tka': 'Daftar paket dan sesi TKA.',
  'reminder': 'Daftar pengingat jadwal dan tindak lanjut.',
  'dokumen': 'Daftar dokumen operasional.',
  'rekap': 'Ringkasan data operasional berdasarkan periode.',
  'settings': 'Pengaturan akun dan preferensi workspace.',
  'impor-data': 'Impor data belum tersedia pada sistem.',
  'pengingat': 'Pengingat belum tersedia pada sistem.',
  'jadwal-saya': 'Daftar jadwal layanan yang ditugaskan kepada Anda.',
  'pasien-ditugaskan': 'Daftar pasien yang ditugaskan kepada Anda.',
  'sesi-tka': 'Daftar sesi TKA yang ditugaskan kepada Anda.',
  'assessment': 'Daftar asesmen yang ditugaskan kepada Anda.',
  'laporan-harian': 'Daftar laporan aktivitas harian Anda.',
  'evaluasi': 'Daftar evaluasi layanan Anda.',
  'dokumen-saya': 'Daftar dokumen pada workspace Anda.',
  'layanan-tka': 'Informasi layanan terapi akan tersedia setelah katalog layanan praktisi terhubung.',
  'panduan': 'Panduan penggunaan workspace akan ditampilkan di sini.',
  'formulir': 'Katalog referensi formulir. Preview hanya untuk demo lokal dan tidak menyimpan jawaban.',
}
export function workspaceAsset(key: WorkspaceKey, name: string) {
  return `/assets/jmc/${key}-${name}.${name === 'imgLogoJmcTransparant1' ? 'png' : 'svg'}`
}
export function navigationIcon(index: number, last: boolean, workspace: WorkspaceKey) {
  if (workspace !== 'admin' && index === 7) return 'imgImg1'
  return last ? 'imgSettings' : index === 0 ? 'imgLayoutGrid' : index < 3 ? 'imgUsers' : index === 4 || index === 5 || index === 7 ? 'imgCalendarRange' : 'imgImg1'
}
