<script setup lang="ts">
const services = ['Tumbuh Kembang Anak', 'Psikologi Anak', 'Psikologi Dewasa']
</script>

<template>
  <main class="jmc-home">
    <header class="topbar">
      <RouterLink to="/" aria-label="Jogja Medical Center"><img src="/assets/jmc/admin-imgLogoJmcTransparant1.png" alt="Jogja Medical Center"></RouterLink>
      <RouterLink to="/login" class="login-link">Masuk</RouterLink>
    </header>

    <section class="hero">
      <div class="hero-copy">
        <p class="eyebrow">JOGJA MEDICAL CENTER</p>
        <h1>Temukan layanan dan ajukan pendaftaran dengan lebih mudah</h1>
        <div class="hero-actions"><a class="primary" href="#pendaftaran">Ajukan pendaftaran</a><a class="secondary" href="#layanan">Lihat layanan</a></div>
      </div>
      <aside class="hero-panel" aria-label="Pendaftaran pasien"><strong>Pendaftaran Pasien</strong><p>Pilih jenis pendaftaran untuk melanjutkan.</p><RouterLink to="/pendaftaran/anak">Pendaftaran Pasien Anak <span>→</span></RouterLink><RouterLink to="/pendaftaran/dewasa">Pendaftaran pasien dewasa <span>→</span></RouterLink></aside>
    </section>

    <section id="layanan" class="section services">
      <p class="eyebrow">LAYANAN JMC</p><h2>Layanan yang tersedia</h2>
      <div class="service-grid"><article v-for="service in services" :key="service"><span class="service-icon" aria-hidden="true">✦</span><h3>{{ service }}</h3><a href="#pendaftaran">Ajukan pendaftaran <span>→</span></a></article></div>
    </section>

    <section id="alur" class="section process"><p class="eyebrow">PENDAFTARAN</p><h2>Cara mengajukan pendaftaran</h2><div class="process-line"><span>01 <b>Isi formulir pendaftaran</b></span><span>02 <b>Periksa data</b></span><span>03 <b>Kirim pengajuan</b></span></div></section>

    <section id="pendaftaran" class="section choose"><p class="eyebrow">PENDAFTARAN</p><h2>Siapa yang akan didaftarkan?</h2><div class="choice-grid"><RouterLink to="/pendaftaran/anak"><span>01</span><b>Pendaftaran anak</b><i>→</i></RouterLink><RouterLink to="/pendaftaran/dewasa"><span>02</span><b>Pendaftaran dewasa</b><i>→</i></RouterLink></div></section>

    <footer class="footer"><img src="/assets/jmc/admin-imgLogoJmcTransparant1.png" alt="Jogja Medical Center"><span>Jogja Medical Center</span><RouterLink to="/login">Masuk</RouterLink></footer>
  </main>
</template>

<style scoped>
.jmc-home{--navy:#243247;--blue:#075b7e;--sky:#38b7f2;--ink:#26364b;--muted:#526577;min-height:100vh;background:#f2f5fa;color:var(--ink)}.topbar{height:70px;padding:0 clamp(18px,5vw,70px);display:flex;align-items:center;justify-content:space-between;background:var(--navy)}.topbar>a:first-child{width:150px;height:55px;display:flex}.topbar img,.footer img{width:100%;height:100%;object-fit:contain;object-position:left center}.login-link{padding:8px 16px;border-radius:5px;background:var(--blue);color:#fff;text-decoration:none;font-size:12px;font-weight:700}.hero{display:grid;grid-template-columns:1.2fr .8fr;gap:34px;align-items:center;padding:70px clamp(20px,10vw,140px);background:#e5f2ff}.hero-copy{max-width:610px}.eyebrow{margin:0;color:#496b91;font-size:10px;font-weight:800;letter-spacing:.1em}.hero h1{max-width:580px;margin:15px 0 25px;font-size:clamp(30px,4.5vw,48px);line-height:1.1;letter-spacing:-.035em}.hero-actions{display:flex;gap:10px}.primary,.secondary{padding:12px 16px;border-radius:5px;font-size:12px;font-weight:700;text-decoration:none}.primary{background:var(--blue);color:white}.secondary{border:1px solid #cfdae5;background:#fff;color:#425b70}.hero-panel{display:grid;gap:10px;padding:22px;border:1px solid #e1e7ef;border-radius:7px;background:white;box-shadow:0 8px 25px #15395810}.hero-panel strong{font-size:17px}.hero-panel p{margin:0 0 6px;color:var(--muted);font-size:12px}.hero-panel>a,.choice-grid>a{display:flex;align-items:center;justify-content:space-between;padding:12px;border:1px solid #e3e9ef;border-radius:5px;color:var(--blue);font-size:12px;font-weight:700;text-decoration:none}.section{padding:52px clamp(20px,10vw,140px)}.section h2{margin:8px 0 24px;font-size:25px;letter-spacing:-.025em}.services{background:white}.service-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px}.service-grid article{min-height:130px;padding:18px;border:1px solid #e1e7ef;border-radius:7px;background:#fff}.service-icon{display:grid;place-items:center;width:30px;height:30px;border-radius:6px;background:#eff5fa;color:var(--blue)}.service-grid h3{margin:12px 0;font-size:15px}.service-grid a{color:var(--blue);font-size:11px;font-weight:700;text-decoration:none}.process{background:#f7f9fc}.process-line{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}.process-line span{padding:17px;border:1px solid #e1e7ef;border-radius:6px;background:#fff;color:#526577;font-size:12px}.process-line b{display:block;margin-top:12px;color:#384e62}.choose{background:#fff}.choice-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:14px}.choice-grid>a{padding:20px;color:#344b60}.choice-grid span{color:#526577}.choice-grid i{font-style:normal;color:var(--blue)}.footer{display:flex;align-items:center;gap:20px;padding:22px clamp(20px,10vw,140px);background:var(--navy);color:#d5deeb;font-size:11px}.footer img{width:130px;height:48px}.footer a{margin-left:auto;color:#fff;text-decoration:none}@media(max-width:700px){.hero{grid-template-columns:1fr;padding:44px 20px}.hero h1{font-size:34px}.section{padding:40px 20px}.service-grid{grid-template-columns:1fr}.process-line{grid-template-columns:1fr}.choice-grid{grid-template-columns:1fr}.footer{gap:10px;flex-wrap:wrap}.footer img{width:100px}}
</style>
