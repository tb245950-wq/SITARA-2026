<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppLayout from '../components/AppLayout.vue'
import { ApiError, api } from '../auth'
import { parseCsv } from '../utils/csv'

type Page<T> = { data: { data: T[]; current_page: number; last_page: number; total: number } }
type Patient = { id: number; demo_code: string; full_name: string }
type Service = { id: number; code: string; name: string }
type Package = { id: number; patient_id: number; service_id: number; package_code: string; demo_code: string; full_name: string; service_name: string; catalog_name: string | null; sessions_allocated: number; remaining_sessions: number; status: string; expires_on: string | null; ledger?: any[]; admin_events?: any[] }
type PackageCatalog = { id: number; code: string; name: string; service_id: number; service_name: string; sessions: number; validity_days: number | null; is_active: boolean }
type Invoice = { id: number; invoice_code: string; demo_code: string; full_name: string; total_amount_minor: number; verified_amount_minor: number; status: string; payments?: any[] }
type Reminder = { id: number; demo_code: string; recipient_label: string; recipient_phone: string; message_preview: string; status: string; starts_at: string; consent_state: string; created_at: string; created_by_name: string; simulated_at: string | null; simulated_by_name: string | null }
type ReminderTemplate = { id: number; code: string; name: string; body: string; is_active: boolean; created_by_name?: string; updated_by_name?: string }
type UatModule = 'overview'|'patients'|'practitioners'|'appointments'|'packages'|'payments'|'reminders'|'reports'|'imports'|'settings'|'help'|'notifications'
const active = ref<UatModule>('overview')
const route = useRoute(), router = useRouter()
const uatModules: UatModule[] = ['overview','patients','practitioners','appointments','packages','payments','reminders','reports','imports','settings','help','notifications']
const loading = ref(false), error = ref(''), notice = ref('')
const dashboard = ref<Record<string, unknown>>({})
const patients = ref<Patient[]>([]), services = ref<Service[]>([]), practitioners = ref<any[]>([]), qualifiedPractitioners=ref<any[]>([]), patientDetail=ref<any>(null), appointmentOptions=ref<any[]>([])
const eligiblePractitioners = computed(() => qualifiedPractitioners.value.filter((item:any) => String(item.service_id) === selectedService.value))
const packages = ref<Package[]>([]), invoices = ref<Invoice[]>([]), reminders = ref<Reminder[]>([]), reminderTemplates=ref<ReminderTemplate[]>([]), appointmentRows=ref<any[]>([])
const packagePage=ref(1), packageLastPage=ref(1), packageTotal=ref(0), invoicePage=ref(1), invoiceLastPage=ref(1), invoiceTotal=ref(0), reminderPage=ref(1), reminderLastPage=ref(1), reminderTotal=ref(0), practitionerPage=ref(1), practitionerLastPage=ref(1), practitionerTotal=ref(0)
const appointmentHistory=ref<Record<number,any[]>>({}), appointmentHistoryOpen=ref<Record<number,boolean>>({}), appointmentHistoryLoading=ref<Record<number,boolean>>({})
const reminderTemplateCode=ref(`UAT_REMINDER_${Date.now().toString().slice(-6)}`), reminderTemplateName=ref('Template pengingat UAT baru')
const reminderTemplateBody=ref('Halo {{guardian_name}}, pengingat untuk {{patient_name}} pada {{appointment_date}} pukul {{appointment_time}}. Layanan: {{service_name}}. Pesan sintetis ini tidak dikirim.')
const reminderTemplateReason=ref('Penyesuaian template untuk eksplorasi UAT')
const packageCatalogs = ref<PackageCatalog[]>([]), selectedPackageCatalog=ref(''), catalogCode=ref(''), catalogName=ref(''), catalogSessions=ref(8), catalogValidity=ref<number|null>(30)
const imports = ref<any[]>([]), csvFile = ref<File|null>(null), csvHeaders=ref<string[]>([]), csvRows=ref<Record<string,string>[]>([]), csvMapping=ref({name:'',date_of_birth:'',sex:'',phone:''}), report = ref<any>(null)
const importSearch = ref(''), importStatusFilter = ref(''), importPage = ref(1), importLastPage = ref(1), importTotal = ref(0)
const importBatchDetail = ref<any>(null)
const importRollbackReason = ref('')
const settings=ref<any>({start_time:'09:00',end_time:'17:00',duration_minutes:45,buffer_minutes:15,workdays:[1,2,3,4,5]}), notifications=ref<any[]>([]), helpItems=ref<any[]>([]), profile=ref<any>({name:'',email:''})
const notificationUnreadCount=ref(0), notificationPreferences=ref({in_app_enabled:true,categories:{appointments:true,clinical:true,patients:true,administration:true},external_channels_enabled:false})
const jakartaToday = () => new Intl.DateTimeFormat('sv-SE', { timeZone: 'Asia/Jakarta' }).format(new Date())
const selectedPatient = ref(''), selectedService = ref(''), selectedPractitioner=ref(''), selectedAppointment=ref(''), selectedReminderTemplate=ref(''), selectedAssignment=ref(''), amount = ref(''), paymentAmount=ref(''), sessions = ref('8'), from = ref(jakartaToday()), expires = ref('')
const attendanceStatus=ref('present'), attendanceReason=ref(''), scheduleReason=ref('')
const practitionerSearch=ref(''), qualificationService=ref(''), qualificationLabel=ref('Kualifikasi sintetis UAT'), assignmentReason=ref('Pemindahan penugasan sintetis UAT')
const qualificationEffectiveFrom=ref(jakartaToday()), qualificationEffectiveTo=ref('')
const packageReversalReason=ref('Koreksi konsumsi sesi sintetis UAT')
const packageAdminReason=ref('Koreksi administrasi paket sintetis UAT')
const paymentRefundAmount=ref(''), paymentRefundReason=ref('Koreksi pembayaran sintetis UAT'), paymentRefundKeys=ref<Record<number,string>>({})
const currentPassword=ref(''), newPassword=ref(''), newPasswordConfirmation=ref('')
const newPractitioner=ref({display_name:'',email:'',profession_code:'OT',password:'',password_confirmation:''})
const resetPractitionerPassword=ref(''), resetPractitionerPasswordConfirmation=ref('')
const credentialResetPractitionerId=ref<number|null>(null)
watch([selectedService, eligiblePractitioners], () => {
  if (!eligiblePractitioners.value.some((pr:any) => String(pr.id) === selectedPractitioner.value)) {
    selectedPractitioner.value=eligiblePractitioners.value[0] ? String(eligiblePractitioners.value[0].id) : ''
  }
})
const reconciliationFrom=ref(new Date(new Date().getFullYear(),new Date().getMonth(),1).toISOString().slice(0,10)), reconciliationTo=ref(new Date().toISOString().slice(0,10)), reconciliation=ref<any>(null)
const patientSearch=ref(''), patientPage=ref(1), patientLastPage=ref(1), patientTotal=ref(0)
const patientContactPhone=ref(''), guardianName=ref(''), guardianRelationship=ref(''), guardianPhone=ref('')
const enrollmentCloseDate=ref(jakartaToday()), enrollmentCloseReason=ref('Penutupan layanan sintetis untuk UAT')
function jakartaDateTimeInput(date: Date): string {
  const values = Object.fromEntries(new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' })
    .formatToParts(date).filter(part => part.type !== 'literal').map(part => [part.type, part.value]))
  return `${values.year}-${values.month}-${values.day}T${values.hour}:${values.minute}`
}
const appointmentStartsAt = ref(jakartaDateTimeInput(new Date(Date.now()+86400000)))
const appointmentView=ref<'calendar'|'list'>('calendar'), appointmentStatusFilter=ref(''), appointmentServiceFilter=ref(''), appointmentPractitionerFilter=ref(''), appointmentPatientFilter=ref('')
const weekMonday = (date:Date) => { const value=new Date(date); value.setHours(0,0,0,0); value.setDate(value.getDate()-((value.getDay()+6)%7)); return value }
const dateValue = (date:Date) => `${date.getFullYear()}-${String(date.getMonth()+1).padStart(2,'0')}-${String(date.getDate()).padStart(2,'0')}`
const appointmentFrom=ref(dateValue(weekMonday(new Date())))
const appointmentTo=ref(dateValue(new Date(weekMonday(new Date()).setDate(weekMonday(new Date()).getDate()+6))))
const calendarDays=computed(()=>Array.from({length:7},(_,index)=>{const day=new Date(`${appointmentFrom.value}T00:00:00`);day.setDate(day.getDate()+index);return {date:dateValue(day),label:day.toLocaleDateString('id-ID',{weekday:'short',day:'numeric',month:'short'})}}))
const appointmentDate = (row:any) => new Date(row.starts_at).toLocaleDateString('sv-SE',{timeZone:'Asia/Jakarta'})
const appointmentsForCalendar=computed(()=>calendarDays.value.map(day=>({...day,items:appointmentRows.value.filter((row:any)=>appointmentDate(row)===day.date)})))
async function load() {
  loading.value = true; error.value = ''
  try {
    const [d, p, o, pr, pk, iv, rm, im, ap, st, nt, hp, pf, ao, pc] = await Promise.all([
      api('/api/provisional-uat/dashboard'), api('/api/provisional-uat/patients?per_page=20'),
      api('/api/provisional-uat/patients/options'), api(`/api/provisional-uat/practitioners?per_page=20&page=${practitionerPage.value}`), api(`/api/provisional-uat/packages?page=${packagePage.value}`),
      api(`/api/provisional-uat/invoices?page=${invoicePage.value}`), api(`/api/provisional-uat/reminders?page=${reminderPage.value}`), api('/api/provisional-uat/imports?per_page=20'), api('/api/provisional-uat/operations/appointments'),
      api('/api/provisional-uat/settings/scheduling'), api('/api/provisional-uat/notifications'), api('/api/provisional-uat/help'), api('/api/provisional-uat/profile'),
      api('/api/provisional-uat/operations/appointments/options'),
      api('/api/provisional-uat/package-catalog'),
    ]) as [any, Page<Patient>, any, Page<any>, Page<Package>, Page<Invoice>, Page<Reminder>, Page<any>, any, any, any, any, any, any, any]
    dashboard.value = d.data.counts; patients.value = p.data.data; patientPage.value=p.data.current_page; patientLastPage.value=p.data.last_page; patientTotal.value=p.data.total; services.value = o.data.services; qualifiedPractitioners.value=o.data.practitioners; practitioners.value=pr.data.data
    practitionerPage.value=pr.data.current_page; practitionerLastPage.value=pr.data.last_page; practitionerTotal.value=pr.data.total
    packages.value = pk.data.data; packagePage.value=pk.data.current_page; packageLastPage.value=pk.data.last_page; packageTotal.value=pk.data.total
    invoices.value = iv.data.data; invoicePage.value=iv.data.current_page; invoiceLastPage.value=iv.data.last_page; invoiceTotal.value=iv.data.total
    reminders.value = rm.data.data; reminderPage.value=rm.data.current_page; reminderLastPage.value=rm.data.last_page; reminderTotal.value=rm.data.total; imports.value = im.data.data
    importPage.value=im.data.current_page; importLastPage.value=im.data.last_page; importTotal.value=im.data.total
    packageCatalogs.value = pc.data
    appointmentRows.value=ap.data
    appointmentOptions.value=ao.data
    settings.value=st.data; notifications.value=nt.data; notificationUnreadCount.value=nt.unread_count; notificationPreferences.value=nt.preferences; helpItems.value=hp.data; profile.value=pf.data
    if (!selectedPatient.value && patients.value[0]) selectedPatient.value = String(patients.value[0].id)
    if (!selectedService.value && services.value[0]) selectedService.value = String(services.value[0].id)
    if (!selectedPractitioner.value && practitioners.value[0]) selectedPractitioner.value=String(practitioners.value[0].id)
    if (!qualificationService.value && services.value[0]) qualificationService.value=String(services.value[0].id)
    if (!selectedAppointment.value && appointmentRows.value[0]) selectedAppointment.value=String(appointmentRows.value[0].id)
    if (!selectedPackageCatalog.value && packageCatalogs.value.find(item=>item.is_active)) selectedPackageCatalog.value=String(packageCatalogs.value.find(item=>item.is_active)?.id)
  } catch (cause) { error.value = cause instanceof ApiError && cause.status === 403 ? 'Akun ini tidak memiliki akses ke simulasi UAT.' : 'Data UAT gagal dimuat. Periksa koneksi lalu coba lagi.' }
  finally { loading.value = false }
}
async function refreshActive() {
  const d = await api('/api/provisional-uat/dashboard') as any
  dashboard.value = d.data.counts
  if (active.value === 'patients') {
    const [p, options] = await Promise.all([
      api(`/api/provisional-uat/patients?per_page=20&page=${patientPage.value}&q=${encodeURIComponent(patientSearch.value)}`),
      api(`/api/provisional-uat/patients/options?effective_on=${encodeURIComponent(from.value)}`),
    ]) as [Page<Patient>, any]
    patients.value = p.data.data
    patientPage.value=p.data.current_page; patientLastPage.value=p.data.last_page; patientTotal.value=p.data.total
    qualifiedPractitioners.value=options.data.practitioners
    if (patientDetail.value?.id) await loadPatientDetail(patientDetail.value.id)
  } else if (active.value === 'practitioners') {
    const result = await api(`/api/provisional-uat/practitioners?per_page=20&page=${practitionerPage.value}&q=${encodeURIComponent(practitionerSearch.value)}`) as Page<any>
    practitioners.value = result.data.data
    practitionerPage.value=result.data.current_page; practitionerLastPage.value=result.data.last_page; practitionerTotal.value=result.data.total
  } else if (active.value === 'appointments') {
    const [appointments, options] = await Promise.all([fetchAppointments(), api('/api/provisional-uat/operations/appointments/options')]) as [any, any]
    appointmentRows.value = appointments.data
    appointmentOptions.value = options.data
  } else if (active.value === 'packages') {
    const packageService = packageCatalogs.value.find(item=>String(item.id)===selectedPackageCatalog.value)?.service_id
      ?? Number(selectedService.value)
    const appointmentQuery = new URLSearchParams()
    if (selectedPatient.value) appointmentQuery.set('patient_id', selectedPatient.value)
    if (packageService) appointmentQuery.set('service_id', String(packageService))
    const [p, a, c] = await Promise.all([api(`/api/provisional-uat/packages?page=${packagePage.value}`), api(`/api/provisional-uat/operations/appointments?${appointmentQuery}`), api('/api/provisional-uat/package-catalog')]) as [Page<Package>, any, any]
    packages.value = p.data.data
    packagePage.value=p.data.current_page; packageLastPage.value=p.data.last_page; packageTotal.value=p.data.total
    appointmentRows.value = a.data
    packageCatalogs.value = c.data
    if (!appointmentRows.value.some((item:any)=>String(item.id)===selectedAppointment.value && ['present','late'].includes(item.attendance))) {
      selectedAppointment.value=String(appointmentRows.value.find((item:any)=>['present','late'].includes(item.attendance))?.id||'')
    }
  } else if (active.value === 'payments') {
    const result = await api(`/api/provisional-uat/invoices?page=${invoicePage.value}`) as Page<Invoice>
    invoices.value = result.data.data
    invoicePage.value=result.data.current_page; invoiceLastPage.value=result.data.last_page; invoiceTotal.value=result.data.total
    await loadPaymentReconciliation()
  } else if (active.value === 'reminders') {
    const [r, a, t] = await Promise.all([api(`/api/provisional-uat/reminders?page=${reminderPage.value}`), api('/api/provisional-uat/operations/appointments'), api('/api/provisional-uat/reminder-templates')]) as [Page<Reminder>, any, any]
    reminders.value = r.data.data
    reminderPage.value=r.data.current_page; reminderLastPage.value=r.data.last_page; reminderTotal.value=r.data.total
    appointmentRows.value = a.data
    reminderTemplates.value = t.data
    if (!reminderTemplates.value.some(template => template.is_active && String(template.id) === selectedReminderTemplate.value)) {
      selectedReminderTemplate.value = String(reminderTemplates.value.find(template => template.is_active)?.id ?? '')
    }
  } else if (active.value === 'imports') {
    await loadImportBatches()
  } else if (active.value === 'settings') {
    const [s, p] = await Promise.all([api('/api/provisional-uat/settings/scheduling'), api('/api/provisional-uat/profile')]) as [any, any]
    settings.value = s.data
    profile.value = p.data
  } else if (active.value === 'notifications') {
    const result = await api('/api/provisional-uat/notifications') as any
    notifications.value = result.data
    notificationUnreadCount.value = result.unread_count
    notificationPreferences.value = result.preferences
  }
}
async function fetchAppointments() {
  const query=new URLSearchParams({from:appointmentFrom.value,to:appointmentTo.value})
  if(appointmentStatusFilter.value)query.set('status',appointmentStatusFilter.value)
  if(appointmentServiceFilter.value)query.set('service_id',appointmentServiceFilter.value)
  if(appointmentPractitionerFilter.value)query.set('practitioner_profile_id',appointmentPractitionerFilter.value)
  if(appointmentPatientFilter.value.trim())query.set('q',appointmentPatientFilter.value.trim())
  return api(`/api/provisional-uat/operations/appointments?${query}`) as Promise<any>
}
async function refreshPackageAppointmentChoices() {
  if (active.value !== 'packages') return
  const packageService = packageCatalogs.value.find(item=>String(item.id)===selectedPackageCatalog.value)?.service_id
    ?? Number(selectedService.value)
  const query = new URLSearchParams()
  if (selectedPatient.value) query.set('patient_id', selectedPatient.value)
  if (packageService) query.set('service_id', String(packageService))
  const result = await api(`/api/provisional-uat/operations/appointments?${query}`) as any
  appointmentRows.value=result.data
  if (!appointmentRows.value.some((item:any)=>String(item.id)===selectedAppointment.value && ['present','late'].includes(item.attendance))) {
    selectedAppointment.value=String(appointmentRows.value.find((item:any)=>['present','late'].includes(item.attendance))?.id||'')
  }
}
watch([active, selectedPatient, selectedService, selectedPackageCatalog], () => {
  if (active.value === 'packages') void refreshPackageAppointmentChoices()
})
async function shiftAppointmentWeek(direction:number) {
  const start=new Date(`${appointmentFrom.value}T00:00:00`)
  start.setDate(start.getDate()+7*direction)
  appointmentFrom.value=dateValue(start)
  const end=new Date(start);end.setDate(end.getDate()+6);appointmentTo.value=dateValue(end)
  await refreshActive()
}
async function applyAppointmentFilters() { await refreshActive() }
async function toggleAppointmentHistory(id:number) {
  appointmentHistoryOpen.value[id]=!appointmentHistoryOpen.value[id]
  if (!appointmentHistoryOpen.value[id] || appointmentHistory.value[id]) return
  appointmentHistoryLoading.value[id]=true
  try { const result=await api(`/api/provisional-uat/operations/appointments/${id}/history`) as any; appointmentHistory.value[id]=result.data }
  catch { error.value='Riwayat janji gagal dimuat. Coba lagi.'; appointmentHistoryOpen.value[id]=false }
  finally { appointmentHistoryLoading.value[id]=false }
}
async function mutate(path: string, method: string, body: unknown) {
  error.value = ''; notice.value = ''
  try { await api(path, method, body); notice.value = 'Perubahan simulasi tersimpan di sandbox UAT.'; await refreshActive(); return true }
  catch (cause) { error.value = cause instanceof ApiError && cause.status === 422 ? 'Data tidak memenuhi validasi alur UAT.' : 'Aksi gagal. Periksa status data dan coba lagi.'; return false }
}
async function closePatientEnrollment(enrollmentId:number) {
  if (await mutate(`/api/provisional-uat/patients/${patientDetail.value.id}/enrollments/${enrollmentId}/close`, 'POST', {
    effective_to: enrollmentCloseDate.value, reason: enrollmentCloseReason.value,
  })) enrollmentCloseReason.value='Penutupan layanan sintetis untuk UAT'
}
async function saveProfile() {
  error.value = ''
  if (newPassword.value && newPassword.value !== newPasswordConfirmation.value) {
    error.value = 'Konfirmasi kata sandi baru belum cocok.'
    return
  }
  const payload: Record<string, string> = { name: profile.value.name }
  if (newPassword.value) {
    payload.current_password = currentPassword.value
    payload.new_password = newPassword.value
    payload.new_password_confirmation = newPasswordConfirmation.value
  }
  if (await mutate('/api/provisional-uat/profile', 'PUT', payload)) {
    currentPassword.value = ''
    newPassword.value = ''
    newPasswordConfirmation.value = ''
  }
}
async function updateNotificationPreferences() {
  await mutate('/api/provisional-uat/notifications/preferences', 'PUT', notificationPreferences.value)
}
async function markNotificationRead(eventId:number) {
  await mutate(`/api/provisional-uat/notifications/${eventId}/read`, 'POST', {})
}
async function markAllNotificationsRead() {
  await mutate('/api/provisional-uat/notifications/read-all', 'POST', {})
}
async function selectCsvFile(file:File|null) {
  csvFile.value=file; csvHeaders.value=[]; csvRows.value=[]; csvMapping.value={name:'',date_of_birth:'',sex:'',phone:''}; error.value=''
  if(!file)return
  try {
    const parsed=parseCsv(await file.text());csvHeaders.value=parsed.headers;csvRows.value=parsed.rows
    const choose=(aliases:string[])=>parsed.headers.find(header=>aliases.includes(header.trim().toLowerCase()))||''
    csvMapping.value={name:choose(['full_name','nama lengkap','nama pasien','nama']),date_of_birth:choose(['date_of_birth','tanggal lahir','tgl lahir']),sex:choose(['sex','jenis kelamin','gender']),phone:choose(['phone','telepon','no hp','kontak'])}
    if(!csvMapping.value.name)notice.value='Pilih kolom nama pasien sebelum menjalankan dry-run.'
  } catch(cause) { error.value=cause instanceof Error?cause.message:'CSV tidak dapat dibaca.' }
}
async function runImport() {
  if (!csvFile.value || !csvRows.value.length) { error.value = 'Pilih file CSV sintetis yang memiliki baris data.'; return }
  if (!csvMapping.value.name) { error.value = 'Pilih kolom nama pasien untuk dry-run.'; return }
  importPage.value=1
  await mutate('/api/provisional-uat/imports/dry-run','POST',{filename:csvFile.value.name,mapping:{...csvMapping.value,date_of_birth:csvMapping.value.date_of_birth||null,sex:csvMapping.value.sex||null,phone:csvMapping.value.phone||null},rows:csvRows.value})
}
async function loadImportBatches(page=1) {
  const params = new URLSearchParams({ page: String(page), per_page: '20' })
  if (importSearch.value.trim()) params.set('q', importSearch.value.trim())
  if (importStatusFilter.value) params.set('status', importStatusFilter.value)
  try {
    const result = await api(`/api/provisional-uat/imports?${params}`) as Page<any>
    imports.value=result.data.data; importPage.value=result.data.current_page; importLastPage.value=result.data.last_page; importTotal.value=result.data.total
  } catch { error.value='Daftar batch import gagal dimuat.' }
}
async function searchImportBatches() { await loadImportBatches(1) }
async function changeImportPage(direction:number) { await loadImportBatches(importPage.value+direction) }
async function changePagedList(kind:'practitioners'|'packages'|'invoices'|'reminders',direction:number){const pageState={practitioners:[practitionerPage,practitionerLastPage],packages:[packagePage,packageLastPage],invoices:[invoicePage,invoiceLastPage],reminders:[reminderPage,reminderLastPage]}[kind];pageState[0].value=Math.min(pageState[1].value,Math.max(1,pageState[0].value+direction));await refreshActive()}
async function searchPractitioners(){practitionerPage.value=1;await refreshActive()}
async function loadImportBatch(id:number) {
  try { importBatchDetail.value=(await api(`/api/provisional-uat/imports/${id}`) as any).data }
  catch { error.value='Rincian batch import tidak dapat dimuat.' }
}
async function rollbackImport(id:number) {
  if (importRollbackReason.value.trim().length < 5) {
    error.value = 'Alasan rollback wajib diisi minimal 5 karakter.'
    return
  }
  if (await mutate(`/api/provisional-uat/imports/${id}/rollback`, 'POST', { reason: importRollbackReason.value.trim() })) {
    importRollbackReason.value = ''
    await loadImportBatch(id)
  }
}
function downloadImportErrors() {
  if (!importBatchDetail.value) return
  const rows=importBatchDetail.value.rows.filter((row:any)=>row.status==='invalid')
  const quote=(value:unknown)=>`"${String(value??'').replaceAll('"','""')}"`
  const csv=['Nomor Baris,Status,Kesalahan,Payload sintetis',...rows.map((row:any)=>[row.row_number,row.status,parseImportJson(row.validation_errors).join(' | '),JSON.stringify(parseImportJson(row.synthetic_payload))].map(quote).join(','))].join('\r\n')
  const url=URL.createObjectURL(new Blob([csv],{type:'text/csv;charset=utf-8'}));const link=document.createElement('a');link.href=url;link.download=`${importBatchDetail.value.batch_code}-errors.csv`;link.click();URL.revokeObjectURL(url)
}
function parseImportJson(value:any):any { if(typeof value!=='string')return value??[];try{return JSON.parse(value)}catch{return []} }
async function prepareReport() {
  try { const result = await api(`/api/provisional-uat/reports/operations?from=${from.value}&to=${expires.value||from.value}`) as any; report.value=result.data }
  catch { error.value='Laporan gagal dimuat.' }
}
async function loadPaymentReconciliation() {
  try {
    const params = new URLSearchParams({ from: reconciliationFrom.value, to: reconciliationTo.value })
    reconciliation.value = (await api(`/api/provisional-uat/payments/reconciliation?${params}`) as any).data
  } catch { error.value = 'Rekonsiliasi simulasi gagal dimuat. Periksa rentang tanggal.' }
}
async function loadPatientDetail(id:number) { try { const result=await api(`/api/provisional-uat/patients/${id}`) as any; patientDetail.value=result.data; patientContactPhone.value=result.data.contact_phone||''; const primary=result.data.guardians?.find((item:any)=>item.is_primary)||result.data.guardians?.[0]; guardianName.value=primary?.full_name||''; guardianRelationship.value=primary?.relationship_code||''; guardianPhone.value=primary?.contact_phone||'' } catch { error.value='Detail pasien DEMO tidak dapat dimuat.' } }
async function updateReminderConsent(guardian:any) { const id=patientDetail.value?.id; if(!id)return; if(await mutate(`/api/provisional-uat/patients/${id}/reminder-consent`,'POST',{guardian_id:guardian.id,state:guardian.reminder_consent==='synthetic_opt_in'?'synthetic_opt_out':'synthetic_opt_in'})) await loadPatientDetail(id) }
async function savePatientContacts() { const id=patientDetail.value?.id; if(!id)return; if(await mutate(`/api/provisional-uat/patients/${id}/contacts`,'PUT',{contact_phone:patientContactPhone.value,guardian_name:guardianName.value,guardian_relationship:guardianRelationship.value,guardian_phone:guardianPhone.value})) await loadPatientDetail(id) }
async function searchPatients() { patientDetail.value=null; patientPage.value=1; await refreshActive() }
async function changePatientPage(direction:number) { patientPage.value=Math.min(patientLastPage.value,Math.max(1,patientPage.value+direction)); await refreshActive() }
async function updatePractitioner(practitioner:any, changes:Record<string,unknown>) { await mutate(`/api/provisional-uat/practitioners/${practitioner.id}`,'PATCH',changes) }
async function createPractitioner() {
  if (newPractitioner.value.password !== newPractitioner.value.password_confirmation) { error.value='Konfirmasi kata sandi praktisi belum cocok.'; return }
  if (await mutate('/api/provisional-uat/practitioners','POST',newPractitioner.value)) {
    newPractitioner.value={display_name:'',email:'',profession_code:'OT',password:'',password_confirmation:''}
  }
}
async function updatePractitionerAccount(practitioner:any, active:boolean) {
  await mutate(`/api/provisional-uat/practitioners/${practitioner.id}/account`,'PATCH',{active})
}
function openPractitionerCredentialReset(practitioner:any) {
  credentialResetPractitionerId.value=practitioner.id
  resetPractitionerPassword.value='';resetPractitionerPasswordConfirmation.value=''
}
async function resetPractitionerCredential(practitioner:any) {
  if (resetPractitionerPassword.value !== resetPractitionerPasswordConfirmation.value) { error.value='Konfirmasi kata sandi praktisi belum cocok.'; return }
  if (await mutate(`/api/provisional-uat/practitioners/${practitioner.id}/credential-reset`,'POST',{
    password:resetPractitionerPassword.value,password_confirmation:resetPractitionerPasswordConfirmation.value,
  })) {
    resetPractitionerPassword.value='';resetPractitionerPasswordConfirmation.value='';credentialResetPractitionerId.value=null
    notice.value='Kata sandi diganti; akun ditangguhkan sampai Admin mengaktifkannya kembali.'
  }
}
async function updateQualification(practitioner:any, qualification:any, status:'active'|'inactive') {
  await mutate(`/api/provisional-uat/practitioners/${practitioner.id}/qualification`,'PUT',{
    service_id:Number(qualification.service_id), qualification_label:qualification.qualification_label||'Kualifikasi sintetis UAT', status,
    effective_from:qualification.effective_from||qualificationEffectiveFrom.value,
    effective_to:Object.prototype.hasOwnProperty.call(qualification,'effective_to')?qualification.effective_to:(qualificationEffectiveTo.value||null),
  })
}
async function createAppointment() {
  const choice=appointmentOptions.value.find(item=>String(item.assignment_id)===selectedAssignment.value)
  if(!choice){error.value='Pilih pasien dengan layanan dan praktisi sintetis aktif.';return}
  await mutate('/api/provisional-uat/operations/appointments','POST',{...choice,starts_at:`${appointmentStartsAt.value}:00+07:00`,duration_minutes:Number(settings.value.duration_minutes)||45,buffer_minutes:Number(settings.value.buffer_minutes)||0})
}
async function recordAttendance(appointmentId:number) {
  await mutate(`/api/provisional-uat/operations/appointments/${appointmentId}/attendance`,'PUT',{status:attendanceStatus.value,correction_reason:attendanceReason.value||undefined})
}
function appointmentTime(row:any) { return new Date(row.starts_at).toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit',timeZone:'Asia/Jakarta'}) }
async function cancelAppointment(appointmentId:number) {
  await mutate(`/api/provisional-uat/operations/appointments/${appointmentId}/cancel`,'POST',{reason:scheduleReason.value||'Synthetic UAT cancellation'})
}
async function rescheduleAppointment(appointmentId:number) {
  await mutate(`/api/provisional-uat/operations/appointments/${appointmentId}/reschedule`,'POST',{starts_at:`${appointmentStartsAt.value}:00+07:00`,reason:scheduleReason.value||'Synthetic UAT reschedule'})
}
async function recordPayment(invoiceId:number) { const value=Number(paymentAmount.value); if(!value){error.value='Isi nominal pembayaran simulasi terlebih dahulu.';return} await mutate(`/api/provisional-uat/invoices/${invoiceId}/payments`,'POST',{amount_minor:value*100,method_code:'synthetic_transfer'});paymentAmount.value='' }
async function paymentDecision(paymentId:number,decision:'verify'|'reject'|'reverse') { await mutate(`/api/provisional-uat/payments/${paymentId}/decision`,'POST',{decision,reason:`Synthetic UAT ${decision} decision`}) }
async function refundPayment(paymentId:number) {
  const value=Number(paymentRefundAmount.value), reason=paymentRefundReason.value.trim()
  if(!Number.isInteger(value)||value<1){error.value='Isi nominal refund simulasi dalam rupiah.';return}
  if(reason.length<5){error.value='Alasan refund simulasi minimal 5 karakter.';return}
  paymentRefundKeys.value[paymentId] ||= crypto.randomUUID()
  const saved=await mutate(`/api/provisional-uat/payments/${paymentId}/refunds`,'POST',{
    amount_minor:value*100,reason,idempotency_key:paymentRefundKeys.value[paymentId],
  })
  if(saved){delete paymentRefundKeys.value[paymentId];paymentRefundAmount.value=''}
}
async function consumePackage(packageId:number) { const pkg=packages.value.find(row=>row.id===packageId); const appointment=appointmentRows.value.find(row=>row.id===Number(selectedAppointment.value)); if(!appointment){error.value='Pilih janji hadir untuk konsumsi paket.';return} if(pkg && (pkg.patient_id!==appointment.patient_id||pkg.service_id!==appointment.service_id)){error.value='Janji yang dipilih harus milik pasien dan layanan paket ini.';return} await mutate(`/api/provisional-uat/packages/${packageId}/consume`,'POST',{appointment_id:Number(selectedAppointment.value),reason:'Synthetic UAT attended session'}) }
async function reversePackageEvent(eventId:number) { if(packageReversalReason.value.trim().length<5){error.value='Isi alasan pembalikan minimal 5 karakter.';return} await mutate(`/api/provisional-uat/package-events/${eventId}/reverse`,'POST',{reason:packageReversalReason.value}) }
async function createPackageCatalog() { await mutate('/api/provisional-uat/package-catalog','POST',{code:catalogCode.value,name:catalogName.value,service_id:Number(selectedService.value),sessions:Number(catalogSessions.value),validity_days:catalogValidity.value}); catalogCode.value='';catalogName.value='' }
async function updatePackageCatalog(catalog:PackageCatalog) { await mutate(`/api/provisional-uat/package-catalog/${catalog.id}`,'PATCH',{name:catalog.name,sessions:Number(catalog.sessions),validity_days:catalog.validity_days,is_active:catalog.is_active,reason:packageAdminReason.value}) }
async function updatePackageExpiry(pkg:Package,event:Event) { const value=(event.target as HTMLInputElement).value; await mutate(`/api/provisional-uat/packages/${pkg.id}/expiry`,'PATCH',{expires_on:value||null,reason:packageAdminReason.value}) }
async function createPackage() { const catalog=packageCatalogs.value.find(item=>item.id===Number(selectedPackageCatalog.value)); await mutate('/api/provisional-uat/packages','POST',{patient_id:Number(selectedPatient.value),service_id:catalog?.service_id??Number(selectedService.value),...(catalog?{catalog_id:catalog.id}:{sessions:Number(sessions.value)}),effective_from:from.value,...(!catalog?.validity_days&&expires.value?{expires_on:expires.value}:{})}) }
async function createReminderTemplate() {
  const saved = await mutate('/api/provisional-uat/reminder-templates','POST',{
    code: reminderTemplateCode.value, name: reminderTemplateName.value, body: reminderTemplateBody.value,
  })
  if (saved) {
    reminderTemplateCode.value=`UAT_REMINDER_${Date.now().toString().slice(-6)}`
    reminderTemplateName.value=''
    reminderTemplateBody.value=''
  }
}
async function updateReminderTemplate(template:ReminderTemplate, isActive=template.is_active) {
  await mutate(`/api/provisional-uat/reminder-templates/${template.id}`,'PATCH',{
    name:template.name,body:template.body,is_active:isActive,reason:reminderTemplateReason.value,
  })
}
async function queueReminder() {
  if(!selectedAppointment.value){error.value='Pilih janji sintetis terlebih dahulu.';return}
  if(!selectedReminderTemplate.value){error.value='Pilih template pengingat yang aktif.';return}
  await mutate('/api/provisional-uat/reminders','POST',{
    appointment_id:Number(selectedAppointment.value),template_id:Number(selectedReminderTemplate.value),
  })
}
async function simulateReminder(id:number,result:'delivered'|'failed') { await mutate(`/api/provisional-uat/reminders/${id}/simulate`,'POST',{result}) }
function rupiah(value: number) { return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value) }
async function exportCsv() {
  try { const query=new URLSearchParams({from:from.value,to:expires.value||from.value}); const response = await fetch(`/api/provisional-uat/reports/operations.csv?${query}`, { credentials: 'same-origin', headers: { Accept: 'text/csv' } }); if (!response.ok) throw new Error(); const blob = await response.blob(); const url = URL.createObjectURL(blob); const link = document.createElement('a'); link.href = url; link.download = 'sitara-uat-synthetic-report.csv'; link.click(); URL.revokeObjectURL(url) }
  catch { error.value = 'Ekspor laporan gagal.' }
}
async function selectModule(module: UatModule) {
  active.value = module
  void router.replace({ path: route.path, query: { ...route.query, module } })
  loading.value = true
  error.value = ''
  try { await refreshActive() }
  catch { error.value = 'Data modul UAT tidak dapat dimuat. Coba lagi.' }
  finally { loading.value = false }
}
onMounted(() => {
  const requested = route.query.module
  if (typeof requested === 'string' && uatModules.includes(requested as UatModule)) active.value = requested as UatModule
  else if (route.path === '/admin/appointments') active.value = 'appointments'
  void load().then(async () => {
    const patientId = Number(route.query.patientId)
    if (active.value === 'patients' && Number.isSafeInteger(patientId) && patientId > 0) {
      await loadPatientDetail(patientId)
    }
  })
})
</script>

<template>
  <AppLayout workspace="admin">
    <header class="uat-head"><div><p class="eyebrow">LINGKUNGAN TERISOLASI</p><h1>Exploratory UAT</h1><p>Operasikan data DEMO sintetis untuk mengeksplorasi alur klinik dan administrasi.</p></div><span class="uat-badge">SIMULASI · TANPA RM RESMI / UANG / PESAN EKSTERNAL</span></header>
    <p v-if="error" class="alert error" role="alert">{{ error }} <button @click="load">Coba lagi</button></p><p v-if="notice" class="alert success" role="status">{{ notice }}</p>
    <nav class="uat-tabs" aria-label="Modul UAT" tabindex="0"><button v-for="tab in [['overview','Ringkasan'],['patients','Pasien & penugasan'],['practitioners','Praktisi'],['appointments','Janji & kehadiran'],['packages','Paket terapi'],['payments','Pembayaran'],['reminders','Pengingat'],['reports','Laporan'],['imports','Import sintetis'],['settings','Pengaturan'],['notifications','Notifikasi'],['help','Panduan']] as const" :key="tab[0]" :aria-current="active===tab[0]?'page':undefined" :disabled="loading" @click="selectModule(tab[0])">{{ tab[1] }}</button></nav>
    <p v-if="loading" role="status" class="empty">Memuat data sandbox…</p>
    <template v-else>
      <section v-if="active==='overview'" class="metric-grid" aria-label="Ringkasan UAT"><article v-for="(value,key) in dashboard" :key="key"><span>{{ String(key).replaceAll('_',' ') }}</span><strong>{{ value }}</strong></article></section>
      <section v-else-if="active==='patients'" class="panel"><h2>Pasien DEMO, layanan &amp; penugasan</h2><form class="inline-form" @submit.prevent="searchPatients"><label>Cari pasien DEMO<input v-model="patientSearch" placeholder="Nama atau kode DEMO"></label><button type="submit">Cari</button><button type="button" @click="patientSearch='';searchPatients()">Reset</button></form><div class="table-scroll" tabindex="0" role="region" aria-label="Tabel data UAT yang dapat digulir"><table><thead><tr><th>Kode DEMO</th><th>Nama</th><th>Aksi</th></tr></thead><tbody><tr v-for="p in patients" :key="p.id"><td>{{ p.demo_code }}</td><td>{{ p.full_name }}</td><td><button @click="loadPatientDetail(p.id)">Buka detail</button></td></tr><tr v-if="!patients.length"><td colspan="3">Tidak ada pasien DEMO yang cocok.</td></tr></tbody></table></div><div class="pagination"><span>{{ patientTotal }} pasien · halaman {{ patientPage }} dari {{ patientLastPage }}</span><div><button :disabled="patientPage<=1" @click="changePatientPage(-1)">Sebelumnya</button> <button :disabled="patientPage>=patientLastPage" @click="changePatientPage(1)">Berikutnya</button></div></div><div v-if="patientDetail" class="detail"><h3>{{ patientDetail.demo_code }} · {{ patientDetail.full_name }}</h3><form class="inline-form contact-editor" @submit.prevent="savePatientContacts"><h4>Kontak pasien dan wali</h4><label>Telepon kontak utama<input v-model="patientContactPhone" maxlength="32"></label><label>Nama wali utama<input v-model="guardianName" maxlength="160"></label><label>Hubungan<select v-model="guardianRelationship"><option value="">Pilih hubungan</option><option value="mother">Ibu</option><option value="father">Ayah</option><option value="guardian">Wali</option><option value="self">Pasien</option><option value="other">Lainnya</option></select></label><label>Telepon wali utama<input v-model="guardianPhone" maxlength="32"></label><button class="primary">Simpan kontak DEMO</button></form><p v-for="g in patientDetail.guardians" :key="g.id">Wali: {{ g.full_name }} ({{ g.relationship_code }}) · Persetujuan pengingat: <b>{{ g.reminder_consent||'unknown' }}</b> <button @click="updateReminderConsent(g)">{{ g.reminder_consent==='synthetic_opt_in'?'Opt-out sintetis':'Opt-in sintetis' }}</button></p><p v-if="!patientDetail.guardians?.length">Belum ada wali atau kontak primer.</p><section class="enrollment-history" aria-labelledby="enrollment-history-heading"><h4 id="enrollment-history-heading">Layanan pasien</h4><div v-if="patientDetail.service_enrollments?.some((e:any)=>e.status==='active')" class="inline-form"><label>Tanggal akhir layanan<input v-model="enrollmentCloseDate" type="date" required></label><label>Alasan penutupan layanan<input v-model="enrollmentCloseReason" minlength="5" maxlength="500" required></label></div><ul><li v-for="e in patientDetail.service_enrollments" :key="e.id">{{ e.service_name }} · {{ e.status }} · {{ e.effective_from }}{{ e.effective_to ? ` s.d. ${e.effective_to}` : '' }} <button v-if="e.status==='active'" type="button" @click="closePatientEnrollment(e.id)">Akhiri layanan</button></li></ul><p v-if="!patientDetail.service_enrollments?.length">Belum ada layanan pasien yang tercatat.</p></section><section class="administrative-history" aria-labelledby="administrative-history-heading"><h4 id="administrative-history-heading">Riwayat administrasi · {{ patientDetail.administrative_history?.length||0 }} peristiwa</h4><ol v-if="patientDetail.administrative_history?.length"><li v-for="event in patientDetail.administrative_history" :key="event.id"><strong>{{ event.event_type }}</strong> · {{ event.result }} · {{ event.service_code }}<small>{{ event.practitioner }} · {{ event.actor }} · {{ new Date(event.occurred_at).toLocaleString('id-ID') }}<template v-if="event.metadata?.status"> · Status: {{ event.metadata.status }}</template><template v-if="event.metadata?.reason_code"> · Kode alasan: {{ event.metadata.reason_code }}</template></small></li></ol><p v-else>Belum ada riwayat administrasi sintetis.</p></section><section class="assignment-history" aria-labelledby="assignment-history-heading"><h4 id="assignment-history-heading">Riwayat penugasan · {{ patientDetail.assignment_history?.length||0 }} peristiwa</h4><ol v-if="patientDetail.assignment_history?.length"><li v-for="event in patientDetail.assignment_history" :key="event.id"><strong>{{ event.event_type }}</strong> · {{ event.practitioner }} · {{ event.service_code }} · {{ event.previous_status||'—' }} → {{ event.new_status }}<small>{{ event.actor }} · {{ new Date(event.occurred_at).toLocaleString('id-ID') }}<template v-if="event.reason"> · Alasan: {{ event.reason }}</template></small></li></ol><p v-else>Belum ada peristiwa penugasan sintetis.</p></section><form class="inline-form" @submit.prevent="mutate(`/api/provisional-uat/patients/${patientDetail.id}/enrollments`,'POST',{service_id:Number(selectedService),effective_from:from})"><label>Layanan<select v-model="selectedService"><option v-for="s in services" :key="s.id" :value="String(s.id)">{{ s.name }}</option></select></label><button class="primary">Daftarkan layanan sintetis</button></form><form class="inline-form" @submit.prevent="mutate(`/api/provisional-uat/patients/${patientDetail.id}/assignments`,'POST',{service_id:Number(selectedService),practitioner_profile_id:Number(selectedPractitioner),effective_from:from})"><label>Praktisi ber-kualifikasi DEMO<select v-model="selectedPractitioner"><option v-for="pr in eligiblePractitioners" :key="pr.id" :value="String(pr.id)">{{ pr.display_name }} · {{ pr.profession_code }}</option></select></label><button class="primary">Tugaskan praktisi</button></form><ul><li v-for="a in patientDetail.practitioner_assignments" :key="a.id">{{ a.practitioner }} · {{ a.service_code }} · {{ a.status }} <button v-if="a.status==='active'" @click="mutate(`/api/provisional-uat/assignments/${a.id}/revoke`,'POST',{reason:assignmentReason})">Cabut penugasan</button></li></ul><label>Alasan pencabutan / transfer<input v-model="assignmentReason" minlength="5" maxlength="500"></label></div></section>
      <section v-else-if="active==='practitioners'" class="panel"><h2>Praktisi sintetis</h2><p>Profil dan bukti kualifikasi di sini hanya simulasi UAT; bukan verifikasi kredensial nyata.</p><form class="inline-form practitioner-create" @submit.prevent="createPractitioner"><label>Nama praktisi<input v-model="newPractitioner.display_name" minlength="2" maxlength="160" required></label><label>Email akun<input v-model="newPractitioner.email" type="email" maxlength="254" required></label><label>Profesi<select v-model="newPractitioner.profession_code"><option value="OT">Terapis okupasi</option><option value="ST">Terapis wicara</option><option value="BT">Terapis perilaku</option><option value="PT">Terapis pedagogi</option><option value="PSY">Psikolog</option></select></label><label>Kata sandi awal<input v-model="newPractitioner.password" type="password" minlength="12" autocomplete="new-password" required></label><label>Ulangi kata sandi<input v-model="newPractitioner.password_confirmation" type="password" minlength="12" autocomplete="new-password" required></label><button class="primary">Buat akun sintetis</button></form><div class="inline-form"><label>Cari praktisi<input v-model="practitionerSearch" placeholder="Nama atau email" @keyup.enter="searchPractitioners"></label><button @click="searchPractitioners">Cari</button></div><article v-for="pr in practitioners" :key="pr.id" class="practitioner-card"><div class="practitioner-title"><div><h3>{{ pr.display_name }}</h3><p>{{ pr.email }} · {{ pr.profession_code }} · {{ pr.verification_status==='verified'?'Label verifikasi sintetis':'Belum ditandai terverifikasi' }}</p></div><span :class="pr.operational_enabled?'enabled':'disabled'">{{ pr.operational_enabled?'Aktif operasional':'Nonaktif operasional' }}</span><span :class="pr.account_active?'enabled':'disabled'">Akun {{ pr.account_active?'aktif':'ditangguhkan' }}</span><button v-if="pr.verification_status!=='verified'" type="button" @click="updatePractitioner(pr,{verification_status:'verified'})">Tandai verifikasi sintetis</button></div><form class="inline-form" @submit.prevent="updatePractitioner(pr,{display_name:pr.display_name,profession_code:pr.profession_code})"><label>Nama tampilan<input v-model="pr.display_name" maxlength="160" required></label><label>Jenis praktisi<select v-model="pr.profession_code"><option value="OT">Terapis okupasi</option><option value="ST">Terapis wicara</option><option value="BT">Terapis perilaku</option><option value="PT">Terapis pedagogi</option><option value="PSY">Psikolog</option><option value="terapis">Terapis (umum)</option><option value="psikolog">Psikolog (umum)</option></select></label><button>Simpan profil</button><button type="button" @click="updatePractitioner(pr,{operational_enabled:!pr.operational_enabled})">{{ pr.operational_enabled?'Nonaktifkan operasional':'Aktifkan operasional' }}</button><button type="button" @click="updatePractitionerAccount(pr,!pr.account_active)">{{ pr.account_active?'Tangguhkan akun':'Aktifkan akun' }}</button><button type="button" @click="openPractitionerCredentialReset(pr)">Reset kredensial</button></form><form v-if="credentialResetPractitionerId===pr.id" class="inline-form" @submit.prevent="resetPractitionerCredential(pr)"><label>Kata sandi baru<input v-model="resetPractitionerPassword" type="password" minlength="12" autocomplete="new-password" required></label><label>Ulangi kata sandi baru<input v-model="resetPractitionerPasswordConfirmation" type="password" minlength="12" autocomplete="new-password" required></label><button>Ganti kata sandi</button></form><h4>Kualifikasi layanan</h4><ul><li v-for="q in pr.qualifications" :key="q.id">{{ q.service_name }} · {{ q.qualification_label }} · {{ q.status }} · berlaku {{ q.effective_from }}{{ q.effective_to ? ` s.d. ${q.effective_to}` : ' tanpa tanggal akhir' }} <button @click="updateQualification(pr,q,q.status==='active'?'inactive':'active')">{{ q.status==='active'?'Nonaktifkan':'Aktifkan' }}</button></li><li v-if="!pr.qualifications?.length">Belum ada kualifikasi sintetis.</li></ul><form class="inline-form" @submit.prevent="updateQualification(pr,{service_id:qualificationService,qualification_label:qualificationLabel},'active')"><label>Layanan UAT<select v-model="qualificationService" required><option v-for="s in services" :key="s.id" :value="String(s.id)">{{ s.name }}</option></select></label><label>Label kualifikasi sintetis<input v-model="qualificationLabel" maxlength="120" required></label><label>Berlaku mulai<input v-model="qualificationEffectiveFrom" type="date" required></label><label>Berlaku sampai (opsional)<input v-model="qualificationEffectiveTo" type="date" :min="qualificationEffectiveFrom"></label><button class="primary">Simpan kualifikasi</button></form></article><p v-if="!practitioners.length" class="empty">Tidak ada praktisi sintetis yang cocok dengan pencarian.</p><nav class="pagination" aria-label="Halaman praktisi"><span>Menampilkan {{ practitioners.length }} dari {{ practitionerTotal }} praktisi · Halaman {{ practitionerPage }} / {{ practitionerLastPage }}</span><div><button :disabled="practitionerPage<=1" @click="changePagedList('practitioners',-1)">Sebelumnya</button><button :disabled="practitionerPage>=practitionerLastPage" @click="changePagedList('practitioners',1)">Berikutnya</button></div></nav></section>
      <section v-else-if="active==='appointments'" class="panel">
        <h2>Janji &amp; kehadiran sintetis</h2><p>Perubahan dicatat sebagai aktivitas UAT sintetis dan tidak mengirim pengingat eksternal.</p>
        <form class="inline-form" @submit.prevent="createAppointment"><label>Pasien, layanan &amp; praktisi<select v-model="selectedAssignment" required><option value="">Pilih penugasan aktif</option><option v-for="choice in appointmentOptions" :key="choice.assignment_id" :value="String(choice.assignment_id)">{{ choice.patient_reference }} · {{ choice.service_code }} · {{ choice.practitioner }}</option></select></label><label>Waktu janji<input v-model="appointmentStartsAt" type="datetime-local" required></label><button class="primary">Buat janji DEMO</button></form>
        <div class="inline-form"><label>Status kehadiran<select v-model="attendanceStatus"><option value="present">Hadir</option><option value="absent">Tidak hadir</option><option value="late">Terlambat</option><option value="excused">Izin</option><option value="no_show">Tidak hadir tanpa kabar</option></select></label><label>Alasan koreksi kehadiran<input v-model="attendanceReason" placeholder="Isi untuk koreksi yang sudah dicatat"></label><label>Alasan jadwal<input v-model="scheduleReason" placeholder="Alasan ubah atau batalkan janji"></label></div>
        <div class="appointment-toolbar"><div class="view-switch" role="group" aria-label="Tampilan janji"><button :aria-pressed="appointmentView==='calendar'" @click="appointmentView='calendar'">Kalender minggu</button><button :aria-pressed="appointmentView==='list'" @click="appointmentView='list'">Daftar janji</button></div><div class="week-nav"><button aria-label="Minggu sebelumnya" @click="shiftAppointmentWeek(-1)">‹</button><b>{{ appointmentFrom }} – {{ appointmentTo }}</b><button aria-label="Minggu berikutnya" @click="shiftAppointmentWeek(1)">›</button></div></div>
        <form class="inline-form appointment-filters" @submit.prevent="applyAppointmentFilters"><label>Dari<input v-model="appointmentFrom" type="date" required></label><label>Sampai<input v-model="appointmentTo" type="date" required></label><label>Status<select v-model="appointmentStatusFilter"><option value="">Semua status</option><option value="scheduled">Terjadwal</option><option value="cancelled">Dibatalkan</option><option value="rescheduled">Dijadwalkan ulang</option></select></label><label>Layanan<select v-model="appointmentServiceFilter"><option value="">Semua layanan</option><option v-for="service in services" :key="service.id" :value="String(service.id)">{{ service.name }}</option></select></label><label>Praktisi<select v-model="appointmentPractitionerFilter"><option value="">Semua praktisi</option><option v-for="practitioner in practitioners" :key="practitioner.id" :value="String(practitioner.id)">{{ practitioner.display_name }}</option></select></label><label>Pasien DEMO<input v-model="appointmentPatientFilter" placeholder="Nama atau kode DEMO"></label><button class="primary">Terapkan filter</button><button type="button" @click="appointmentStatusFilter='';appointmentServiceFilter='';appointmentPractitionerFilter='';appointmentPatientFilter='';appointmentFrom=dateValue(weekMonday(new Date()));appointmentTo=dateValue(new Date(weekMonday(new Date()).setDate(weekMonday(new Date()).getDate()+6)));applyAppointmentFilters()">Reset</button></form>
        <div v-if="appointmentView==='calendar'" class="calendar-grid" role="region" aria-label="Kalender janji mingguan" tabindex="0"><section v-for="day in appointmentsForCalendar" :key="day.date" class="calendar-day"><header>{{ day.label }}</header><article v-for="row in day.items" :key="row.id" class="calendar-event"><b>{{ appointmentTime(row) }} · {{ row.patient_reference }}</b><span>{{ row.service_code }} · {{ row.practitioner }}</span><span>Status: {{ row.status }} · {{ row.attendance||'Belum hadir' }}</span><div><button @click="recordAttendance(row.id)">Simpan kehadiran</button><button v-if="row.status==='scheduled'" @click="rescheduleAppointment(row.id)">Ubah jadwal</button><button v-if="row.status==='scheduled'" @click="cancelAppointment(row.id)">Batalkan</button></div></article><p v-if="!day.items.length" class="calendar-empty">Tidak ada janji</p></section></div>
        <div v-else class="table-scroll"><table><thead><tr><th>Pasien sintetis</th><th>Layanan</th><th>Praktisi</th><th>Waktu</th><th>Status</th><th>Kehadiran</th><th>Aksi</th></tr></thead><tbody><tr v-for="row in appointmentRows" :key="row.id" :data-testid="`appointment-${row.id}`"><td>{{ row.patient_reference }}</td><td>{{ row.service_code }}</td><td>{{ row.practitioner }}</td><td>{{ new Date(row.starts_at).toLocaleString('id-ID',{timeZone:'Asia/Jakarta'}) }}</td><td>{{ row.status }}</td><td>{{ row.attendance||'Belum dicatat' }}</td><td><button @click="recordAttendance(row.id)">Simpan kehadiran</button> <button v-if="row.status==='scheduled'" @click="rescheduleAppointment(row.id)">Jadwalkan ulang</button> <button v-if="row.status==='scheduled'" @click="cancelAppointment(row.id)">Batalkan</button> <button @click="toggleAppointmentHistory(row.id)">{{ appointmentHistoryOpen[row.id] ? 'Tutup riwayat' : 'Riwayat' }}</button><ol v-if="appointmentHistoryOpen[row.id]" :aria-label="`Riwayat janji ${row.patient_reference}`"><li v-if="appointmentHistoryLoading[row.id]">Memuat riwayat…</li><li v-for="event in appointmentHistory[row.id]" :key="event.id">{{ event.type }} · {{ event.previous_status || '—' }} → {{ event.status }} · {{ new Date(event.occurred_at).toLocaleString('id-ID',{timeZone:'Asia/Jakarta'}) }} · {{ event.actor }}<span v-if="event.reason"> · {{ event.reason }}</span></li><li v-if="appointmentHistory[row.id]?.length===0">Belum ada perubahan tercatat.</li></ol></td></tr><tr v-if="!appointmentRows.length"><td colspan="7">Tidak ada janji DEMO pada tanggal dan filter ini.</td></tr></tbody></table></div>
      </section>
      <section v-else-if="active==='packages'" class="panel">
        <h2>Katalog &amp; paket terapi sintetis</h2>
        <p>Template dan saldo hanya berlaku untuk layanan sintetis UAT. Perubahan katalog dan masa berlaku dicatat bersama alasan.</p>
        <h3>Katalog paket</h3>
        <form class="inline-form" @submit.prevent="createPackageCatalog">
          <label>Kode template<input v-model="catalogCode" pattern="[A-Za-z0-9][A-Za-z0-9._-]*" maxlength="48" required></label>
          <label>Nama paket<input v-model="catalogName" minlength="2" maxlength="120" required></label>
          <label>Layanan sintetis<select v-model="selectedService"><option v-for="s in services" :key="s.id" :value="String(s.id)">{{ s.name }}</option></select></label>
          <label>Jumlah sesi<input v-model.number="catalogSessions" type="number" min="1" max="100" required></label>
          <label>Masa berlaku (hari)<input v-model.number="catalogValidity" type="number" min="1" max="3650"></label>
          <button class="primary">Buat template</button>
        </form>
        <label class="select-appointment">Alasan perubahan administrasi paket<input v-model="packageAdminReason" minlength="5" maxlength="500"></label>
        <div class="table-scroll" tabindex="0" role="region" aria-label="Tabel data UAT yang dapat digulir"><table><thead><tr><th>Kode / template</th><th>Layanan</th><th>Sesi</th><th>Masa berlaku</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
          <tr v-for="item in packageCatalogs" :key="item.id"><td><input v-model="item.name" :aria-label="`Nama template paket ${item.code}`" maxlength="120"> <small>{{ item.code }}</small></td><td>{{ item.service_name }}</td><td><input v-model.number="item.sessions" :aria-label="`Jumlah sesi template ${item.code}`" type="number" min="1" max="100"></td><td><input v-model.number="item.validity_days" :aria-label="`Masa berlaku template ${item.code}`" type="number" min="1" max="3650" placeholder="Tanpa batas"></td><td>{{ item.is_active?'Aktif':'Nonaktif' }}</td><td><button @click="item.is_active=!item.is_active;updatePackageCatalog(item)">Ubah status</button> <button @click="updatePackageCatalog(item)">Simpan template</button></td></tr>
          <tr v-if="!packageCatalogs.length"><td colspan="6">Belum ada template paket sintetis.</td></tr>
        </tbody></table></div>
        <h3>Alokasi dan mutasi paket</h3>
        <form class="inline-form" @submit.prevent="createPackage">
          <label>Pasien DEMO<select v-model="selectedPatient"><option v-for="p in patients" :key="p.id" :value="String(p.id)">{{ p.demo_code }} · {{ p.full_name }}</option></select></label>
          <label>Template<select v-model="selectedPackageCatalog"><option value="">Paket khusus</option><option v-for="item in packageCatalogs.filter(row=>row.is_active)" :key="item.id" :value="String(item.id)">{{ item.name }} · {{ item.sessions }} sesi</option></select></label>
          <label>Layanan paket<select v-model="selectedService" :disabled="!!selectedPackageCatalog"><option v-for="s in services" :key="s.id" :value="String(s.id)">{{ s.name }}</option></select></label>
          <label>Sesi khusus<input v-model="sessions" type="number" min="1" max="100" :required="!selectedPackageCatalog" :disabled="!!selectedPackageCatalog"></label>
          <label>Mulai<input v-model="from" type="date" required></label><label>Kedaluwarsa khusus<input v-model="expires" type="date" :disabled="Boolean(selectedPackageCatalog && packageCatalogs.find(row=>String(row.id)===selectedPackageCatalog)?.validity_days)"></label>
          <button class="primary">Alokasikan paket DEMO</button>
        </form>
        <label class="select-appointment">Janji hadir untuk konsumsi<select v-model="selectedAppointment"><option v-for="a in appointmentRows.filter((item:any)=>item.attendance==='present'||item.attendance==='late')" :key="a.id" :value="String(a.id)">{{ a.patient_reference }} · {{ a.starts_at }}</option></select></label>
        <label class="select-appointment">Alasan pembalikan konsumsi<input v-model="packageReversalReason" minlength="5" maxlength="500"></label>
        <div class="table-scroll" tabindex="0" role="region" aria-label="Tabel data UAT yang dapat digulir"><table><thead><tr><th>Kode</th><th>Pasien</th><th>Layanan</th><th>Sisa sesi</th><th>Status</th><th>Kedaluwarsa</th><th>Mutasi</th></tr></thead><tbody>
          <tr v-for="row in packages" :key="row.id"><td>{{ row.package_code }}<small>{{ row.catalog_name||'Paket khusus' }}</small></td><td>{{ row.demo_code }} · {{ row.full_name }}</td><td>{{ row.service_name }}</td><td>{{ row.remaining_sessions }} / {{ row.sessions_allocated }}</td><td>{{ row.status }}<small v-for="event in row.admin_events||[]" :key="event.id" class="ledger">{{ event.event_type }} · {{ event.reason }}</small></td><td><input type="date" :aria-label="`Tanggal kedaluwarsa ${row.package_code}`" :value="row.expires_on||''" :disabled="row.status!=='active'" @change="updatePackageExpiry(row,$event)"></td><td><button :disabled="row.status!=='active'" @click="consumePackage(row.id)">Konsumsi 1 sesi</button><small v-for="event in row.ledger||[]" :key="event.id" class="ledger">{{ event.event_type }} {{ event.session_delta>0?'+':'' }}{{ event.session_delta }} · {{ event.reason }} <button v-if="event.event_type==='consumption'" :disabled="event.reversed" @click="reversePackageEvent(event.id)">{{ event.reversed?'Sudah dibalik':'Balikkan konsumsi' }}</button></small></td></tr>
          <tr v-if="!packages.length"><td colspan="7">Belum ada paket UAT.</td></tr>
        </tbody></table></div><nav class="pagination" aria-label="Halaman paket terapi"><span>Menampilkan {{ packages.length }} dari {{ packageTotal }} paket · Halaman {{ packagePage }} / {{ packageLastPage }}</span><div><button :disabled="packagePage<=1" @click="changePagedList('packages',-1)">Sebelumnya</button><button :disabled="packagePage>=packageLastPage" @click="changePagedList('packages',1)">Berikutnya</button></div></nav>
      </section>
      <section v-else-if="active==='payments'" class="panel"><h2>Pembayaran simulasi</h2><p>Nominal tercatat sebagai simulasi IDR; tidak ada transaksi bank atau gateway.</p><div class="reconciliation-box"><h3>Rekonsiliasi pembayaran sintetis</h3><div class="inline-form"><label>Dari tanggal<input v-model="reconciliationFrom" type="date"></label><label>Sampai tanggal<input v-model="reconciliationTo" type="date"></label><button @click="loadPaymentReconciliation">Muat rekonsiliasi</button></div><p v-if="reconciliation" class="report-line">{{ reconciliation.summary.invoice_count }} invoice · Ditagihkan {{ rupiah(reconciliation.summary.billed_amount_minor/100) }} · Terverifikasi bersih {{ rupiah(reconciliation.summary.verified_amount_minor/100) }} · Refund simulasi {{ rupiah(reconciliation.summary.refunded_amount_minor/100) }} · Menunggu {{ rupiah(reconciliation.summary.pending_amount_minor/100) }} · Reversal {{ rupiah(reconciliation.summary.reversed_amount_minor/100) }} · Sisa belum terverifikasi {{ rupiah(reconciliation.summary.unpaid_amount_minor/100) }}</p><div v-if="reconciliation" class="table-scroll"><table><thead><tr><th>Invoice DEMO</th><th>Tagihan</th><th>Terverifikasi bersih</th><th>Refund</th><th>Menunggu</th><th>Reversal</th><th>Sisa</th><th>Status cocok</th></tr></thead><tbody><tr v-for="item in reconciliation.invoices" :key="item.id"><td>{{ item.invoice_code }} · {{ item.demo_code }}</td><td>{{ rupiah(item.total_amount_minor/100) }}</td><td>{{ rupiah(item.verified_amount_minor/100) }}</td><td>{{ rupiah(item.refunded_amount_minor/100) }}</td><td>{{ rupiah(item.pending_amount_minor/100) }}</td><td>{{ rupiah(item.reversed_amount_minor/100) }}</td><td>{{ rupiah(item.unpaid_amount_minor/100) }}</td><td>{{ item.reconciliation_status }}</td></tr><tr v-if="!reconciliation.invoices.length"><td colspan="8">Tidak ada invoice DEMO pada rentang ini.</td></tr></tbody></table></div></div><form class="inline-form" @submit.prevent="mutate('/api/provisional-uat/invoices','POST',{patient_id:Number(selectedPatient),service_id:Number(selectedService),amount_minor:Number(amount)*100})"><label>Pasien<select v-model="selectedPatient"><option v-for="p in patients" :key="p.id" :value="String(p.id)">{{ p.demo_code }} · {{ p.full_name }}</option></select></label><label>Layanan<select v-model="selectedService"><option v-for="s in services" :key="s.id" :value="String(s.id)">{{ s.name }}</option></select></label><label>Nominal (IDR)<input v-model="amount" type="number" min="1" required></label><button class="primary">Buat invoice simulasi</button></form><label class="select-appointment">Nominal catatan pembayaran simulasi (IDR)<input v-model="paymentAmount" type="number" min="1"></label><label class="select-appointment">Nominal refund simulasi (IDR)<input v-model="paymentRefundAmount" type="number" min="1"></label><label class="select-appointment">Alasan refund simulasi<input v-model="paymentRefundReason" minlength="5" maxlength="500"></label><div class="table-scroll" tabindex="0" role="region" aria-label="Tabel data UAT yang dapat digulir"><table><thead><tr><th>Invoice</th><th>Pasien</th><th>Total</th><th>Terverifikasi bersih</th><th>Status / pembayaran</th></tr></thead><tbody><tr v-for="row in invoices" :key="row.id"><td>{{ row.invoice_code }}</td><td>{{ row.demo_code }} · {{ row.full_name }}</td><td>{{ rupiah(row.total_amount_minor/100) }}</td><td>{{ rupiah(row.verified_amount_minor/100) }}</td><td>{{ row.status }} <button @click="recordPayment(row.id)">Catat pembayaran simulasi</button><div v-for="pay in row.payments||[]" :key="pay.id" class="payment-event">{{ pay.simulation_reference }} · {{ pay.status }} · {{ rupiah(pay.amount_minor/100) }}<button v-if="pay.status==='pending_verification'" @click="paymentDecision(pay.id,'verify')">Verifikasi simulasi</button><button v-if="pay.status==='pending_verification'" @click="paymentDecision(pay.id,'reject')">Tolak</button><button v-if="pay.status==='verified' && !pay.refunded_amount_minor" @click="paymentDecision(pay.id,'reverse')">Reversal simulasi</button><button v-if="pay.status==='verified' && pay.refundable_amount_minor>0" @click="refundPayment(pay.id)">Refund simulasi · sisa {{ rupiah(pay.refundable_amount_minor/100) }}</button><small v-for="refund in pay.refunds||[]" :key="refund.id" class="ledger">{{ refund.simulation_reference }} · {{ rupiah(refund.amount_minor/100) }} · {{ refund.status }} · {{ refund.reason }}</small></div></td></tr><tr v-if="!invoices.length"><td colspan="5">Belum ada invoice simulasi.</td></tr></tbody></table></div><nav class="pagination" aria-label="Halaman invoice"><span>Menampilkan {{ invoices.length }} dari {{ invoiceTotal }} invoice · Halaman {{ invoicePage }} / {{ invoiceLastPage }}</span><div><button :disabled="invoicePage<=1" @click="changePagedList('invoices',-1)">Sebelumnya</button><button :disabled="invoicePage>=invoiceLastPage" @click="changePagedList('invoices',1)">Berikutnya</button></div></nav></section>
      <section v-else-if="active==='reminders'" class="panel">
        <h2>Template dan antrean pengingat sintetis</h2>
        <p>Template hanya dirender untuk pratinjau di sandbox. Tidak ada WhatsApp atau pesan eksternal yang dikirim. Persetujuan wali diperiksa saat antrean dibuat dan kembali sebelum simulasi.</p>
        <form class="inline-form" @submit.prevent="createReminderTemplate">
          <label>Kode template UAT<input v-model="reminderTemplateCode" pattern="UAT_[A-Z0-9_]{3,40}" maxlength="48" required></label>
          <label>Nama template<input v-model="reminderTemplateName" minlength="3" maxlength="120" required></label>
          <label class="reminder-template-body">Isi template<textarea v-model="reminderTemplateBody" minlength="20" maxlength="1000" rows="3" required></textarea></label>
          <button class="primary">Buat template sintetis</button>
        </form>
        <p>Variabel yang tersedia: <code v-pre>{{guardian_name}}</code>, <code v-pre>{{patient_name}}</code>, <code v-pre>{{appointment_date}}</code>, <code v-pre>{{appointment_time}}</code>, <code v-pre>{{service_name}}</code>, <code v-pre>{{service_code}}</code>. Teks di luar variabel tetap berupa teks biasa.</p>
        <label>Alasan perubahan template<input v-model="reminderTemplateReason" minlength="5" maxlength="500" required></label>
        <article v-for="template in reminderTemplates" :key="template.id" class="reminder-template-card">
          <form class="inline-form" @submit.prevent="updateReminderTemplate(template)">
            <div><strong>{{ template.code }}</strong> · {{ template.is_active ? 'Aktif' : 'Nonaktif' }}</div>
            <label>Nama<input v-model="template.name" minlength="3" maxlength="120" required></label>
            <label class="reminder-template-body">Isi<textarea v-model="template.body" minlength="20" maxlength="1000" rows="3" required></textarea></label>
            <button>Simpan perubahan</button>
            <button type="button" @click="updateReminderTemplate(template,!template.is_active)">{{ template.is_active ? 'Nonaktifkan template' : 'Aktifkan template' }}</button>
          </form>
        </article>
        <div class="inline-form">
          <label>Janji sintetis<select v-model="selectedAppointment"><option v-for="a in appointmentRows" :key="a.id" :value="String(a.id)">{{ a.patient_reference }} · {{ a.starts_at }}</option></select></label>
          <label>Template aktif<select v-model="selectedReminderTemplate"><option v-for="template in reminderTemplates.filter(item=>item.is_active)" :key="template.id" :value="String(template.id)">{{ template.name }} · {{ template.code }}</option></select></label>
          <button class="primary" :disabled="!selectedReminderTemplate" @click="queueReminder">Buat pratinjau</button>
        </div>
        <div class="table-scroll" tabindex="0" role="region" aria-label="Tabel pengingat simulasi, dapat digulir"><table><thead><tr><th>Pasien DEMO</th><th>Penerima</th><th>Nomor sintetis</th><th>Persetujuan saat antrean</th><th>Pratinjau</th><th>Status</th><th>Dicatat oleh</th><th>Hasil simulasi</th></tr></thead><tbody><tr v-for="row in reminders" :key="row.id"><td>{{ row.demo_code }}</td><td>{{ row.recipient_label }}</td><td>{{ row.recipient_phone }}</td><td>{{ row.consent_state }}</td><td>{{ row.message_preview }}</td><td>{{ row.status }} <button v-if="row.status==='queued'" @click="simulateReminder(row.id,'delivered')">Simulasikan terkirim</button><button v-if="row.status==='queued'" @click="simulateReminder(row.id,'failed')">Simulasikan gagal</button></td><td>{{ row.created_by_name }}</td><td>{{ row.simulated_at ? `${row.simulated_by_name} · ${new Date(row.simulated_at).toLocaleString('id-ID')}` : 'Belum disimulasikan' }}</td></tr><tr v-if="!reminders.length"><td colspan="8">Belum ada pengingat simulasi. Buat dari janji sintetis yang sudah terjadwal.</td></tr></tbody></table></div><nav class="pagination" aria-label="Halaman pengingat"><span>Menampilkan {{ reminders.length }} dari {{ reminderTotal }} pengingat · Halaman {{ reminderPage }} / {{ reminderLastPage }}</span><div><button :disabled="reminderPage<=1" @click="changePagedList('reminders',-1)">Sebelumnya</button><button :disabled="reminderPage>=reminderLastPage" @click="changePagedList('reminders',1)">Berikutnya</button></div></nav>
      </section>
      <section v-else-if="active==='reports'" class="panel"><h2>Laporan operasional</h2><p>Ringkasan dibatasi pada tanggal dan pasien DEMO; CSV hanya memuat kode DEMO.</p><div class="inline-form"><label>Dari tanggal<input v-model="from" type="date"></label><label>Sampai tanggal<input v-model="expires" type="date"></label><button class="primary" @click="prepareReport">Muat laporan</button><button @click="exportCsv">Unduh CSV sintetis</button></div><p v-for="(value,key) in report||dashboard" :key="key" class="report-line"><b>{{ String(key).replaceAll('_',' ') }}:</b> {{ typeof value==='object'?JSON.stringify(value):value }}</p></section>
      <section v-else-if="active==='settings'" class="panel"><h2>Profil &amp; kebijakan jadwal UAT</h2><p>{{ profile.email }} · akun lokal sintetis</p><form class="inline-form" @submit.prevent="saveProfile"><label>Nama tampilan<input v-model="profile.name" maxlength="120" required></label><button>Simpan profil</button></form><form class="inline-form" @submit.prevent="saveProfile"><label>Kata sandi saat ini<input v-model="currentPassword" type="password" autocomplete="current-password" :required="Boolean(newPassword)"></label><label>Kata sandi baru<input v-model="newPassword" type="password" autocomplete="new-password" minlength="12" maxlength="128"></label><label>Konfirmasi kata sandi baru<input v-model="newPasswordConfirmation" type="password" autocomplete="new-password" minlength="12" maxlength="128" :required="Boolean(newPassword)"></label><button class="primary">Ubah kata sandi</button></form><p>Kata sandi baru minimal 12 karakter. Sandi saat ini diminta untuk memverifikasi perubahan.</p><form class="inline-form" @submit.prevent="mutate('/api/provisional-uat/settings/scheduling','PUT',settings)"><label>Jam buka<input v-model="settings.start_time" type="time" required></label><label>Jam tutup<input v-model="settings.end_time" type="time" required></label><label>Durasi janji<input v-model.number="settings.duration_minutes" type="number" min="15" max="240"></label><label>Buffer<input v-model.number="settings.buffer_minutes" type="number" min="0" max="60"></label><label>Hari kerja (ISO, pisahkan koma)<input :value="settings.workdays.join(',')" @change="settings.workdays=($event.target as HTMLInputElement).value.split(',').map(Number).filter((n:number)=>n>=1&&n<=7)"></label><button class="primary">Simpan kebijakan jadwal</button></form><p>Perubahan jam diterapkan sebagai availability baru untuk praktisi sintetis. Zona waktu Asia/Jakarta.</p></section>
      <section v-else-if="active==='notifications'" class="panel"><h2>Notifikasi &amp; riwayat aktivitas</h2><p>Aktivitas UAT hanya terlihat oleh akun yang mencatatnya. Tidak ada notifikasi email, WhatsApp, atau kanal eksternal.</p><div class="inline-form"><label><input v-model="notificationPreferences.in_app_enabled" type="checkbox" :disabled="loading" @change="updateNotificationPreferences"> Tampilkan notifikasi dalam aplikasi</label><button v-if="notificationUnreadCount>0" type="button" :disabled="loading" @click="markAllNotificationsRead">Tandai semua dibaca ({{ notificationUnreadCount }})</button></div><fieldset v-if="notificationPreferences.in_app_enabled" class="inline-form"><legend>Jenis aktivitas</legend><label v-for="category in [['appointments','Jadwal & kehadiran'],['clinical','Dokumen klinis'],['patients','Pasien & pendaftaran'],['administration','Administrasi']] as const" :key="category[0]"><input v-model="notificationPreferences.categories[category[0]]" type="checkbox" :disabled="loading" @change="updateNotificationPreferences"> {{ category[1] }}</label></fieldset><p v-if="!notificationPreferences.in_app_enabled">Notifikasi dalam aplikasi sedang dinonaktifkan. Aktifkan kembali untuk melihat aktivitas.</p><article v-for="event in notifications" :key="event.id" class="report-line"><b>{{ event.event_type }}</b> · {{ event.result }} · {{ event.occurred_at }} <span>{{ event.read_at?'Dibaca':'Belum dibaca' }}</span><button v-if="!event.read_at" type="button" :disabled="loading" @click="markNotificationRead(event.id)">Tandai dibaca</button></article><p v-if="notificationPreferences.in_app_enabled&&!notifications.length">Belum ada notifikasi aktivitas untuk akun ini.</p></section>
      <section v-else-if="active==='help'" class="panel"><h2>Panduan UAT</h2><article v-for="item in helpItems" :key="item.title" class="report-line"><b>{{ item.title }}</b><p>{{ item.body }}</p></article></section>
      <section v-else class="panel"><h2>Import CSV sintetis</h2><p>Pilih sendiri header untuk nama, tanggal lahir, jenis kelamin, dan nomor kontak. Tanggal lahir memakai YYYY-MM-DD; jenis kelamin male/female/unknown. Gunakan data sintetis saja.</p><div class="inline-form"><label>Pilih CSV sintetis<input type="file" accept=".csv,text/csv" @change="selectCsvFile(($event.target as HTMLInputElement).files?.[0]||null)"></label></div><p v-if="csvHeaders.length">{{ csvRows.length }} baris dibaca · {{ csvHeaders.length }} kolom terdeteksi.</p><div v-if="csvHeaders.length" class="inline-form"><label>Nama pasien<select v-model="csvMapping.name" aria-label="Kolom nama pasien"><option value="">Pilih kolom</option><option v-for="header in csvHeaders" :key="header" :value="header">{{ header }}</option></select></label><label>Tanggal lahir<select v-model="csvMapping.date_of_birth" aria-label="Kolom tanggal lahir"><option value="">Tidak dipetakan</option><option v-for="header in csvHeaders" :key="header" :value="header">{{ header }}</option></select></label><label>Jenis kelamin<select v-model="csvMapping.sex" aria-label="Kolom jenis kelamin"><option value="">Tidak dipetakan</option><option v-for="header in csvHeaders" :key="header" :value="header">{{ header }}</option></select></label><label>Nomor kontak<select v-model="csvMapping.phone" aria-label="Kolom nomor kontak"><option value="">Tidak dipetakan</option><option v-for="header in csvHeaders" :key="header" :value="header">{{ header }}</option></select></label><button class="primary" @click="runImport">Validasi dry-run</button></div><div class="inline-form import-batch-filters"><label for="import-batch-search">Cari kode batch atau nama file</label><input id="import-batch-search" v-model="importSearch" maxlength="120" @keydown.enter="searchImportBatches"><label for="import-batch-status">Status batch</label><select id="import-batch-status" v-model="importStatusFilter"><option value="">Semua status</option><option value="dry_run">Dry-run</option><option value="committed">Committed</option><option value="reverted">Rollback</option></select><button class="secondary" @click="searchImportBatches">Cari batch</button></div><div class="inline-form"><label for="import-rollback-reason">Alasan rollback (wajib)</label><input id="import-rollback-reason" v-model="importRollbackReason" minlength="5" maxlength="500" placeholder="Contoh: membatalkan batch sintetis duplikat"></div><div class="table-scroll" tabindex="0" role="region" aria-label="Tabel data UAT yang dapat digulir"><table><thead><tr><th>Batch</th><th>File</th><th>Baris</th><th>Valid</th><th>Error</th><th>Dibuat</th><th>Status / aksi</th></tr></thead><tbody><tr v-for="batch in imports" :key="batch.id"><td>{{ batch.batch_code }}</td><td>{{ batch.source_filename }}</td><td>{{ batch.row_count }}</td><td>{{ batch.valid_count }}</td><td>{{ batch.invalid_count }}</td><td>{{ batch.created_by_name||`User ${batch.created_by}` }}<small>{{ batch.created_at }}</small></td><td>{{ batch.status }} <button @click="loadImportBatch(batch.id)">Rincian</button> <button v-if="batch.status==='dry_run' && batch.invalid_count===0" @click="mutate(`/api/provisional-uat/imports/${batch.id}/commit`,'POST',{})">Commit DEMO</button><button v-if="batch.status==='committed'" :disabled="importRollbackReason.trim().length<5" @click="rollbackImport(batch.id)">Rollback</button></td></tr><tr v-if="!imports.length"><td colspan="7">Belum ada batch import.</td></tr></tbody></table></div><nav class="import-pagination" aria-label="Halaman batch import"><span>Menampilkan {{ imports.length }} dari {{ importTotal }} batch · Halaman {{ importPage }} / {{ importLastPage }}</span><button class="secondary" :disabled="importPage<=1" @click="changeImportPage(-1)">Sebelumnya</button><button class="secondary" :disabled="importPage>=importLastPage" @click="changeImportPage(1)">Berikutnya</button></nav><div v-if="importBatchDetail" class="import-detail"><h3>{{ importBatchDetail.batch_code }} · Audit batch ({{ importBatchDetail.rows.length }} baris)</h3><dl class="import-audit"><div><dt>Status</dt><dd>{{ importBatchDetail.status }}</dd></div><div><dt>Dibuat oleh</dt><dd>{{ importBatchDetail.created_by_name||`User ${importBatchDetail.created_by}` }} · {{ importBatchDetail.created_at }}</dd></div><div><dt>Pemetaan kolom</dt><dd>{{ JSON.stringify(parseImportJson(importBatchDetail.column_mapping)) }}</dd></div><div v-if="importBatchDetail.committed_at"><dt>Commit</dt><dd>{{ importBatchDetail.committed_by_name||`User ${importBatchDetail.committed_by}` }} · {{ importBatchDetail.committed_at }}</dd></div><div v-if="importBatchDetail.reverted_at"><dt>Rollback</dt><dd>{{ importBatchDetail.reverted_by_name||`User ${importBatchDetail.reverted_by}` }} · {{ importBatchDetail.reverted_at }}<small>Alasan: {{ importBatchDetail.rollback_reason }}</small></dd></div></dl><button v-if="importBatchDetail.invalid_count>0" @click="downloadImportErrors">Unduh CSV kesalahan</button><div class="table-scroll" tabindex="0" role="region" aria-label="Tabel data UAT yang dapat digulir"><table><thead><tr><th>Baris</th><th>Status</th><th>Data sintetis</th><th>Hasil pasien DEMO</th><th>Kesalahan validasi</th></tr></thead><tbody><tr v-for="row in importBatchDetail.rows" :key="row.id"><td>{{ row.row_number }}</td><td>{{ row.status }}</td><td>{{ parseImportJson(row.synthetic_payload).full_name }}</td><td>{{ row.patient_demo_code?`${row.patient_demo_code} · ${row.patient_full_name}`:'—' }}</td><td>{{ parseImportJson(row.validation_errors).join(' · ')||'Tidak ada' }}</td></tr></tbody></table></div></div></section>
    </template>
  </AppLayout>
</template>

<style scoped>
.uat-head{display:flex;justify-content:space-between;align-items:center;gap:20px;margin:8px 0 22px}.eyebrow{font-size:.7rem;letter-spacing:.1em;font-weight:800;color:#0d7565;margin:0 0 6px}.uat-head h1{font-size:clamp(1.6rem,3vw,2.2rem);margin:0;color:#203748}.uat-head p:last-child{color:#536872;margin:.45rem 0 0}.uat-badge{padding:9px 12px;border-radius:9px;background:#fff4dd;color:#8b5700;font-size:.7rem;font-weight:800}.uat-tabs{display:flex;gap:6px;overflow:auto;background:#fff;border:1px solid #e2e9eb;border-radius:12px;padding:7px;margin-bottom:16px}.uat-tabs button,.inline-form button{border:1px solid #dce5e8;border-radius:8px;background:#fff;padding:9px 13px;color:#344e5b;font:inherit;font-size:.8rem;font-weight:700;cursor:pointer}.uat-tabs button[aria-current=page],.primary{background:#007aa8!important;border-color:#007aa8!important;color:#fff!important}.panel,.metric-grid article{background:#fff;border:1px solid #e1e9eb;border-radius:13px;padding:18px}.panel h2{margin:0 0 8px;color:#203748}.panel>p{color:#667984;font-size:.84rem}.metric-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px}.metric-grid article{display:grid;gap:10px;text-transform:capitalize;color:#52646d;font-size:.78rem}.metric-grid strong{font-size:1.5rem;color:#203748}.inline-form{display:flex;align-items:end;flex-wrap:wrap;gap:12px;padding:14px 0 18px}.inline-form label{display:grid;gap:5px;color:#596f7a;font-size:.74rem;font-weight:700}.inline-form input,.inline-form select{min-height:38px;min-width:150px;border:1px solid #d6e0e4;border-radius:7px;padding:7px 9px;font:inherit;color:#203748}.table-scroll{overflow:auto}table{width:100%;border-collapse:collapse;text-align:left}th,td{padding:11px;border-bottom:1px solid #e8eef0;font-size:.78rem;color:#314b58;vertical-align:top}th{color:#596c75;text-transform:uppercase;font-size:.65rem;white-space:nowrap}.alert{padding:12px 14px;border-radius:9px;margin:8px 0}.error{background:#fff0f0;color:#963838}.success{background:#eaf8f1;color:#176a4e}.empty{padding:24px;background:#fff;border-radius:10px}.report-line{padding:8px;border-bottom:1px solid #e8eef0}.pagination{display:flex;justify-content:space-between;align-items:center;padding-top:12px;color:#657984;font-size:.78rem}.pagination button{border:1px solid #dce5e8;border-radius:7px;background:#fff;padding:7px 10px;cursor:pointer}.pagination button:disabled{opacity:.5;cursor:not-allowed}.practitioner-card{border:1px solid #e4ebed;border-radius:10px;padding:14px;margin:12px 0}.practitioner-title{display:flex;justify-content:space-between;align-items:center}.practitioner-title h3{margin:0;color:#203748}.practitioner-title p{margin:5px 0;color:#687d87;font-size:.8rem}.enabled,.disabled{padding:5px 8px;border-radius:99px;background:#eaf8f1;color:#176a4e;font-size:.72rem;font-weight:700}.disabled{background:#f1f3f4;color:#536872}.practitioner-card h4{margin:8px 0}@media(max-width:680px){.uat-head{align-items:flex-start;flex-direction:column}.uat-badge{line-height:1.4}.panel{padding:12px}td,th{padding:9px}}
.appointment-toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:4px 0}.view-switch,.week-nav{display:flex;align-items:center;gap:7px}.view-switch button,.week-nav button,.calendar-event button{border:1px solid #dce5e8;border-radius:7px;background:#fff;padding:7px 10px;color:#344e5b;font:inherit;font-size:.74rem;font-weight:700;cursor:pointer}.view-switch button[aria-pressed=true]{background:#e4f5fc;border-color:#36b7ee;color:#075a78}.week-nav b{font-size:.8rem;color:#344e5b}.appointment-filters label{min-width:130px}.calendar-grid{display:grid;grid-template-columns:repeat(7,minmax(165px,1fr));gap:8px;overflow:auto;padding-bottom:7px}.calendar-day{min-height:180px;border:1px solid #e0e9ec;border-radius:9px;background:#fbfdfd;padding:9px}.calendar-day header{font-size:.78rem;font-weight:800;color:#385460;border-bottom:1px solid #e4ecee;padding-bottom:8px;margin-bottom:8px}.calendar-event{display:grid;gap:5px;margin:7px 0;padding:9px;border:1px solid #cbeaf4;border-left:3px solid #36b7ee;border-radius:7px;background:#f1faff;color:#385460;font-size:.7rem}.calendar-event b{color:#164d68}.calendar-event div{display:flex;flex-wrap:wrap;gap:4px}.calendar-event button{padding:5px 7px;font-size:.65rem}.calendar-empty{color:#526873;font-size:.68rem;text-align:center;padding-top:22px}.import-audit{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px;margin:12px 0 16px;padding:12px;border:1px solid #e2eaed;border-radius:8px;background:#f7fafb}.import-audit dt{color:#687d87;font-size:.68rem;font-weight:700}.import-audit dd{margin:4px 0 0;color:#263f4d;font-size:.76rem;overflow-wrap:anywhere}.import-detail small{display:block;margin-top:3px;color:#758893;font-size:.68rem}.reconciliation-box{margin:18px 0;padding:16px;border:1px solid #dce8eb;border-radius:10px;background:#f8fbfb}.reconciliation-box h3{margin:0 0 10px;color:#234655;font-size:1rem}.reconciliation-box .report-line{color:#405e69;font-size:.82rem;font-weight:600}.view-switch[aria-pressed=true]{font-weight:800}@media(max-width:680px){.appointment-toolbar{align-items:flex-start;flex-direction:column}.appointment-filters label{flex:1 1 42%}.calendar-grid{grid-template-columns:repeat(7,minmax(150px,1fr))}}
</style>
