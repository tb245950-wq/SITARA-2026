<script setup lang="ts">
import { useAuth } from '../auth'

const auth = useAuth()
const contacts = [
  {
    name: 'Juansyah',
    initials: 'JU',
    role: 'Project Manager SITARA',
    description: 'Untuk koordinasi proyek, kebutuhan pengembangan, dan masukan terkait SITARA.',
    phone: '',
    tone: 'blue',
  },
  {
    name: 'Muhammad Mughni',
    initials: 'MM',
    role: 'Fullstack Developer SITARA',
    description: 'Untuk kendala teknis, bantuan penggunaan aplikasi, dan laporan masalah SITARA.',
    phone: '',
    tone: 'green',
  },
]

function whatsappUrl(phone: string, name: string) {
  const message = `Halo ${name}, saya membutuhkan bantuan terkait SITARA.`
  return `https://wa.me/${phone.replace(/\D/g, '')}?text=${encodeURIComponent(message)}`
}
</script>

<template>
  <div class="contact-page">
    <div class="contact-container">
      <header class="contact-navigation">
        <RouterLink class="contact-brand" :to="auth.user ? '/' : '/login'">
          <span class="brand-symbol" aria-hidden="true">S</span>
          <span>SITARA<span class="brand-caption">Developer Support</span></span>
        </RouterLink>
        <RouterLink class="back-link" :to="auth.user ? '/' : '/login'">
          <span aria-hidden="true">←</span> {{ auth.user ? 'Kembali ke SITARA' : 'Kembali ke login' }}
        </RouterLink>
      </header>

      <main id="contact-main">
        <section class="contact-intro" aria-labelledby="contact-title">
          <p class="contact-eyebrow">BUTUH BANTUAN?</p>
          <h1 id="contact-title">Kami siap membantu Anda.</h1>
          <p class="contact-description">Hubungi tim Sitara Developer untuk bantuan aplikasi, kendala teknis, atau koordinasi pengembangan SITARA.</p>
        </section>

        <section class="contact-team" aria-labelledby="team-title">
          <div class="section-heading">
            <div><h2 id="team-title">Kenali tim pengembang</h2><p>Pilih kontak sesuai kebutuhan Anda.</p></div>
            <span class="team-label">Sitara Developer</span>
          </div>
          <div class="contact-grid">
            <article v-for="contact in contacts" :key="contact.name" class="contact-card" :class="contact.tone">
              <div class="contact-avatar" aria-hidden="true">{{ contact.initials }}</div>
              <div class="contact-identity"><h3>{{ contact.name }}</h3><p>{{ contact.role }}</p></div>
              <p class="contact-purpose">{{ contact.description }}</p>
              <a v-if="contact.phone" class="whatsapp-button" :href="whatsappUrl(contact.phone, contact.name)" target="_blank" rel="noopener noreferrer" :aria-label="`Hubungi ${contact.name} melalui WhatsApp (tab baru)`">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20 11.5a8 8 0 0 1-11.9 7L4 20l1.5-4.1A8 8 0 1 1 20 11.5Z"/><path d="M9 8.5c.3 2.7 1.8 4.2 4.5 4.9l1-1.1 1.7.8c.2.1.3.4.2.6-.4 1-1.1 1.5-2.1 1.3-3.3-.7-5.8-3.2-6.4-6.3-.2-.9.3-1.6 1.2-2 .3-.1.5 0 .6.2l.8 1.6-1.1 1"/></svg>
                Hubungi via WhatsApp <span aria-hidden="true">↗</span>
              </a>
              <button v-else class="whatsapp-button" type="button" disabled :aria-describedby="`contact-note-${contact.tone}`">WhatsApp belum tersedia</button>
              <p v-if="!contact.phone" :id="`contact-note-${contact.tone}`" class="contact-unavailable">Nomor kontak akan ditambahkan segera.</p>
            </article>
          </div>
        </section>

        <aside class="contact-guide" aria-labelledby="guide-title">
          <span class="guide-symbol" aria-hidden="true">i</span>
          <div><h2 id="guide-title">Agar kami lebih mudah membantu</h2><p>Sampaikan nama Anda, halaman yang bermasalah, dan langkah saat kendala terjadi. Jangan sertakan kata sandi, kode OTP, atau data pasien dalam pesan maupun tangkapan layar.</p></div>
        </aside>
      </main>
      <footer class="contact-footer">SITARA <span aria-hidden="true">·</span> Terhubung dengan tim yang membangun aplikasi Anda.</footer>
    </div>
  </div>
</template>

<style scoped>
.contact-page { min-height: 100svh; padding: 0 28px; background: linear-gradient(180deg, #edf7fc 0, #f7f8fa 360px); }
.contact-container { max-width: 1024px; margin: 0 auto; }
.contact-navigation { min-height: 106px; display: flex; justify-content: space-between; align-items: center; gap: 24px; border-bottom: 1px solid #dce7ed; }
.contact-brand { display: inline-flex; align-items: center; gap: 12px; text-decoration: none; color: #182e3c; font-size: 20px; font-weight: 700; letter-spacing: .5px; }
.brand-symbol { width: 42px; height: 42px; display: grid; place-items: center; border-radius: 13px; background: #087bad; color: white; font-size: 25px; }
.brand-caption { display: block; margin-top: 3px; color: #526b78; font-size: 11px; letter-spacing: .2px; font-weight: 500; }
.back-link { display: inline-flex; align-items: center; gap: 9px; color: #36596a; font-size: 13px; font-weight: 600; text-decoration: none; min-height: 44px; }
.back-link:hover { text-decoration: underline; }
.contact-intro { padding: 64px 0 42px; max-width: 660px; }
.contact-eyebrow { color: #086f9d; font-size: 12px; letter-spacing: 1.7px; font-weight: 700; margin-bottom: 15px; }
.contact-intro h1 { font-size: clamp(30px, 4.5vw, 44px); letter-spacing: -1.4px; line-height: 1.15; color: #183342; }
.contact-description { margin-top: 18px; color: #526672; font-size: 16px; line-height: 1.75; max-width: 580px; }
.section-heading { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 20px; }
.section-heading h2 { font-size: 18px; color: #233c49; }
.section-heading p { margin-top: 6px; color: #61717b; font-size: 14px; }
.team-label { padding: 7px 12px; border: 1px solid #dbe6eb; border-radius: 999px; color: #536b78; font-size: 12px; background: #ffffffa6; white-space: nowrap; }
.contact-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 22px; }
.contact-card { display: flex; flex-direction: column; align-items: start; padding: 30px; min-width: 0; border: 1px solid #e0e8ed; border-radius: 20px; background: white; box-shadow: 0 8px 26px #23425506; }
.contact-avatar { width: 62px; height: 62px; display: grid; place-items: center; border: 1px solid #d0e7f4; border-radius: 18px; background: #edf7fe; color: #076c9d; font-size: 21px; font-weight: 700; }
.green .contact-avatar { background: #eaf8f1; color: #12744d; border-color: #d4eddf; }
.contact-identity { margin-top: 24px; }
.contact-identity h3 { margin: 0; font-size: 23px; line-height: 1.3; letter-spacing: -.4px; overflow-wrap: anywhere; }
.contact-identity p { margin-top: 7px; font-size: 13px; color: #086f9d; font-weight: 600; }
.green .contact-identity p { color: #14724d; }
.contact-purpose { margin: 18px 0 28px; color: #61717b; font-size: 14px; line-height: 1.75; }
.whatsapp-button { display: flex; align-items: center; justify-content: center; gap: 10px; width: 100%; min-height: 48px; margin-top: auto; padding: 12px 16px; border: 1px solid #147e52; border-radius: 11px; background: #147e52; color: white; text-decoration: none; text-align: center; font-size: 14px; font-weight: 600; }
.whatsapp-button svg { width: 21px; height: 21px; flex: none; }
a.whatsapp-button:hover { background: #10663f; }
.whatsapp-button:disabled { background: #f0f4f5; border-color: #e1e8eb; color: #61717b; }
.contact-unavailable { margin-top: 10px; align-self: center; color: #61717b; font-size: 12px; text-align: center; }
.contact-guide { display: flex; align-items: start; gap: 15px; margin-top: 26px; padding: 22px 24px; background: #edf4f8; border: 1px solid #dce7ef; border-radius: 14px; }
.guide-symbol { display: grid; place-items: center; flex: none; width: 23px; height: 23px; border: 1.5px solid #4b728a; border-radius: 50%; color: #4b728a; font-weight: 600; font-size: 14px; }
.contact-guide h2 { color: #35576a; font-size: 14px; line-height: 1.6; }
.contact-guide p { margin-top: 5px; color: #526b79; line-height: 1.75; font-size: 13px; }
.contact-footer { padding: 30px 0; color: #61717b; text-align: center; font-size: 12px; line-height: 1.7; }
.contact-footer span { padding: 0 7px; }
@media (max-width: 640px) {
  .contact-page { padding: 0 18px; }
  .contact-navigation { min-height: 90px; gap: 12px; flex-wrap: wrap; padding: 18px 0; }
  .contact-brand { font-size: 18px; }
  .back-link { font-size: 12px; }
  .contact-intro { padding: 42px 0 30px; }
  .contact-intro h1 { letter-spacing: -.8px; }
  .contact-description { font-size: 14px; }
  .contact-grid { grid-template-columns: minmax(0, 1fr); gap: 16px; }
  .contact-card { padding: 24px; }
  .section-heading { align-items: start; flex-direction: column; gap: 12px; }
  .contact-guide { padding: 18px; gap: 12px; }
}
</style>
