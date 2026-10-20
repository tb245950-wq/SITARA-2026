// Visual configuration only. No canonical role or permission mapping is approved.
export const workspaceKeys = ['admin', 'psychologist', 'tka'] as const
export type WorkspaceKey = typeof workspaceKeys[number]
const clinicalNavigation = ['Dashboard', 'Jadwal Saya', 'Pasien Ditugaskan', 'Sesi TKA', 'Assessment', 'Laporan Harian', 'Evaluasi', 'Dokumen Saya', 'Settings']
export const workspaces = {
  admin: { label: 'Admin', title: 'Clinical Operations command', description: 'Pratinjau operasional dengan data sintetis.', action: '',
    navigation: ['Dashboard', 'Pendaftaran', 'Pasien & RM', 'Layanan', 'Janji & Antrean', 'Kehadiran', 'Pembayaran', 'Paket TKA', 'Reminder', 'Dokumen', 'Rekap', 'Settings'],
    stats: [ ['Notification', '100', '↑ Increased', 'imgEllipse'], ['Avg. Wait Time', '14 mins', '↓ 4m reduction', 'imgClock'], ['Beds & Room Load', '89%', '↑ Near limit', 'imgBed'], ['On-duty Clinicians', '16 / 20', '• Stable', 'imgStethoscope'] ] },
  psychologist: { label: 'Psikolog', title: 'Ikhtisar Klinis', description: 'Prioritas asesmen, laporan, dan jadwal Anda hari ini.', action: 'Mulai asesmen', navigation: clinicalNavigation,
    stats: [ ['Asesmen aktif', '7', '2 siap ditinjau', 'imgClipboardCheck'], ['Pasien aktif', '31', '5 kasus prioritas', 'imgUserRoundSearch'], ['Laporan berjalan', '4', '1 jatuh tempo hari ini', 'imgFileChartColumn'], ['Jadwal hari ini', '5', 'Sesi berikutnya 10.00', 'imgCalendarRange1'] ] },
  tka: { label: 'Terapis', title: 'Hari Saya', description: '6 sesi · Senin, 5 Oktober 2026 — contoh sintetis', action: 'Buat catatan sesi', navigation: clinicalNavigation,
    stats: [ ['Sesi hari ini', '6', '1 selesai · 5 tersisa', 'imgCalendarClock'], ['Klien aktif', '24', '3 perlu tindak lanjut', 'imgUsersRound'], ['Catatan draf', '3', '1 jatuh tempo hari ini', 'imgNotebookPen'], ['Tugas terkirim', '18', '76% selesai minggu ini', 'imgListChecks'] ] },
}
export function workspaceAsset(key: WorkspaceKey, name: string) {
  return `/assets/jmc/${key}-${name}.${name === 'imgLogoJmcTransparant1' ? 'png' : 'svg'}`
}
export function navigationIcon(index: number, last: boolean, workspace: WorkspaceKey) {
  if (workspace !== 'admin' && index === 7) return 'imgImg1'
  return last ? 'imgSettings' : index === 0 ? 'imgLayoutGrid' : index < 3 ? 'imgUsers' : index === 4 || index === 5 || index === 7 ? 'imgCalendarRange' : 'imgImg1'
}
