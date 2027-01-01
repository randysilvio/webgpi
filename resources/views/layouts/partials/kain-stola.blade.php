{{--
    Kain stola yang mengalir (WebGL2, tanpa pustaka luar). Pakai:
    <canvas data-kain="panggung|halaman|masuk|baca"></canvas> lalu sertakan berkas ini TEPAT di bawahnya, supaya kain
    sudah tergambar pada tampilan pertama halaman.
    Satu warna saja, seperti stola pelayan: warna liturgis masa gerejawi yang sedang berjalan (peraturan gereja,
    Pasal 12, lewat Tema::warnaLiturgis), dengan pelisir dan salib sulaman emas. Warna-warna liturgis SENGAJA tidak
    dijajarkan pada kain, karena deretan warna terbaca sebagai bendera pelangi.
    Kain terurai sekali saja per kunjungan. Saat pindah halaman geraknya diteruskan (jam yang sama, disimpan di
    sessionStorage) dan kain bergeser dari tempat lamanya ke bentuk halaman baru. Berhenti saat tidak terlihat; bila pengguna
    memilih "kurangi gerakan" hanya satu gambar diam; tanpa WebGL2 kanvas dibiarkan kosong.
--}}
<script>
(() => {
    const TITIK = `#version 300 es
    precision highp float;
    in vec2 a;                       // x: sepanjang kain, y: melintang (-1..1)
    uniform vec2 P[4]; uniform float asp, lebar, skala, w, buka, gulir, fase, angin; uniform vec2 kursor; uniform float tekan;
    out vec3 n; out float v; out float pj;
    vec2 jalur(float u) { float k = 1. - u; return k*k*k*P[0] + 3.*k*k*u*P[1] + 3.*k*u*u*P[2] + u*u*u*P[3]; }
    vec2 arah(float u) { float k = 1. - u; return normalize(3.*k*k*(P[1]-P[0]) + 6.*k*u*(P[2]-P[1]) + 3.*u*u*(P[3]-P[2]) + 1e-5); }
    vec3 kain(vec2 q) {
        float u = q.x, s = q.y;
        vec2 p = jalur(u), t = arah(u), nn = vec2(-t.y, t.x);
        p += nn * skala * (1. + abs(angin) * .9) * (.075 * sin(u*5.2 - w*.60 + fase) + .032 * sin(u*9.1 + w*.45));
        p += nn * skala * angin * .06 * sin(u*11. - w*2.6);   // guliran meniup kain
        float pilin = .35 + 1.05 * sin(u*5.4 - w*.38 + fase + gulir*1.6) + .34 * sin(u*9.7 + w*.52);
        float lb = lebar * (.86 + .14 * sin(u*3.1 + w*.2 + fase));
        vec3 r = vec3(p + nn * cos(pilin) * s * lb, sin(pilin) * s * lb);
        // Lipatan memanjang dan riak halus sepanjang kain.
        float lipat = .042 * sin(s*5.6 + u*7. - w*.72) + .022 * sin(s*10.5 - u*11. + w*.55) + (.026 + .03 * abs(angin)) * sin(u*17. - w*1.25 + s*1.4);
        r += vec3(nn * -sin(pilin), cos(pilin)) * lipat * (lebar / .34);
        float d = length(r.xy - kursor);
        r.z += tekan * .16 * exp(-d*d*7.);
        r.xy += tekan * .035 * normalize(r.xy - kursor + 1e-4) * exp(-d*d*9.);
        return r;
    }
    void main() {
        vec2 q = vec2(a.x * buka, a.y); float e = .004;
        vec3 o = kain(q), du = kain(q + vec2(e, 0.)) - kain(q - vec2(e, 0.)), dv = kain(q + vec2(0., .03)) - kain(q - vec2(0., .03));
        n = cross(du, dv); v = a.y * .5 + .5; pj = q.x;
        gl_Position = vec4(o.x / asp, o.y, -o.z * .5, 1.);
    }`;
    const WARNA = `#version 300 es
    precision highp float;
    in vec3 n; in float v; in float pj; uniform vec3 warna; uniform float panjang, ujung; out vec4 o;
    float isi(float d) { float f = max(fwidth(d), 1e-4); return 1. - smoothstep(-f, f, d); }   // d < 0: di dalam bentuk
    float kotak(vec2 p, vec2 b) { vec2 q = abs(p) - b; return max(q.x, q.y); }
    void main() {
        vec3 N = normalize(n); if (N.z < 0.) N = -N;
        float y = v * 2. - 1.;
        // Pelisir: satu garis tebal dan satu garis halus di kedua tepi.
        float emas = max(isi(abs(abs(y) - .87) - .035), isi(abs(abs(y) - .77) - .010));
        // Salib sulaman berjarak tetap; lengan pendek menghadap awal kain, ujungnya melebar sedikit.
        vec2 p = vec2((fract(pj * 5. + .5) - .5) / 5. * panjang, y) / .74;
        float lebarUjung = .055 + .05 * smoothstep(.12, .42, max(abs(p.x + .1), abs(p.y)));
        emas = max(emas, isi(min(kotak(p - vec2(.08, 0.), vec2(.50, lebarUjung)), kotak(p + vec2(.12, 0.), vec2(lebarUjung, .33)))));
        // Ujung stola yang terlihat (halaman baca) diberi pita emas.
        float dariUjung = (ujung - pj) * panjang;
        emas = max(emas, max(isi(abs(dariUjung - .20) - .07), isi(abs(dariUjung - .40) - .02)));
        vec3 c = mix(warna, vec3(.76, .58, .24), emas);
        vec3 L = normalize(vec3(-.45, .62, .75)), H = normalize(L + vec3(0., 0., 1.));
        float d = dot(N, L) * .5 + .5, k = pow(max(dot(N, H), 0.), 26.), tepi = pow(1. - N.z, 3.);
        float terang = dot(c, vec3(.3, .6, .1));
        vec3 t = c * mix(vec3(.26 + .46 * terang) + vec3(.05, 0., .02) * terang, vec3(1.), smoothstep(.2, 1., d));
        t += (c * .55 + .10) * k * .30 + c * tepi * .14;   // kilau satin
        o = vec4(t, 1.);
    }`;
    const WARNA_MASA = @json(\App\Support\Tema::LITURGIS[\App\Support\Tema::warnaLiturgis()][1]);
    // Titik kendali jalur kain (x dikali rasio layar), lebar kain; [layar lebar, ponsel].
    const BENTUK = {
        panggung: [[[-.02, 1.7], [-.26, .5], [.04, -.45], [-.16, -1.7], .15], [[.72, 1.5], [.5, .4], [1.05, .1], [.72, -1.5], .11]],   // jatuh di sambungan tulisan dan foto
        halaman: [[[.38, 1.5], [.66, -.7], [.76, 1.2], [1.3, -.9], .27], [[.5, 1.5], [.62, -.4], [.86, .7], [1.4, -.8], .17]],
        baca:    [[[.55, 1.35], [1.1, .3], [-.12, -.1], [.52, -.84], .22], [[-.35, 1.8], [.15, -1.1], [.5, 1.4], [1.4, -.9], .37]],
        masuk:   [[[1.0, 1.6], [.75, .85], [-.75, .2], [1.6, -.12], .18], [[.42, 1.9], [.6, -.6], [.75, 1.], [1.3, -1.3], .40]],
    };
    // Panjang jalur kain, supaya salib sulaman tidak gepeng pada kain yang panjang atau pendek.
    const panjangJalur = (P) => { let l = 0, a = P[0]; for (let i = 1; i <= 24; i++) { const u = i / 24, k = 1 - u, b = [0, 1].map((d) => k*k*k*P[0][d] + 3*k*k*u*P[1][d] + 3*k*u*u*P[2][d] + u*u*u*P[3][d]); l += Math.hypot(b[0] - a[0], b[1] - a[1]); a = b; } return l; };
    const diam = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const rgb = (h) => { const x = parseInt(h.slice(1), 16); return [(x >> 16) / 255, (x >> 8 & 255) / 255, (x & 255) / 255]; };

    // Catatan dari halaman sebelumnya: lahir = saat kain pertama kali terurai, kotak = letak kanvas di layar.
    const KUNCI = 'kain-stola', PUTARAN = 200 * Math.PI;   // semua laju di TITIK kelipatan .01, jadi gerak berulang mulus
    let lama = null; try { lama = JSON.parse(sessionStorage.getItem(KUNCI)); } catch {}
    const lahir = lama?.lahir || Date.now();
    const catat = (isi) => { try { sessionStorage.setItem(KUNCI, JSON.stringify({ lahir, ...isi })); } catch {} };

    const kv = document.currentScript.previousElementSibling?.closest('canvas[data-kain]') || document.querySelector('canvas[data-kain]');
    if (kv) (() => {
        const g = kv.getContext('webgl2', { antialias: true, alpha: true, premultipliedAlpha: true, powerPreference: 'low-power' });
        if (! g) return;
        const pr = g.createProgram();
        for (const [j, s] of [[g.VERTEX_SHADER, TITIK], [g.FRAGMENT_SHADER, WARNA]]) {
            const h = g.createShader(j); g.shaderSource(h, s); g.compileShader(h);
            if (! g.getShaderParameter(h, g.COMPILE_STATUS)) { console.warn(g.getShaderInfoLog(h)); return; }
            g.attachShader(pr, h);
        }
        g.linkProgram(pr); g.useProgram(pr);
        const U = (n) => g.getUniformLocation(pr, n), NU = 260, NV = 36, ti = [], ix = [];
        for (let i = 0; i <= NU; i++) for (let j = 0; j <= NV; j++) ti.push(i / NU, j / NV * 2 - 1);
        for (let i = 0; i < NU; i++) for (let j = 0; j < NV; j++) { const p = i * (NV + 1) + j; ix.push(p, p + 1, p + NV + 1, p + 1, p + NV + 2, p + NV + 1); }
        g.bindBuffer(g.ARRAY_BUFFER, g.createBuffer()); g.bufferData(g.ARRAY_BUFFER, new Float32Array(ti), g.STATIC_DRAW);
        g.bindBuffer(g.ELEMENT_ARRAY_BUFFER, g.createBuffer()); g.bufferData(g.ELEMENT_ARRAY_BUFFER, new Uint16Array(ix), g.STATIC_DRAW);
        const la = g.getAttribLocation(pr, 'a'); g.enableVertexAttribArray(la); g.vertexAttribPointer(la, 2, g.FLOAT, false, 0, 0);
        g.enable(g.DEPTH_TEST); g.clearColor(0, 0, 0, 0);
        g.uniform3fv(U('warna'), rgb(WARNA_MASA));
        const u = Object.fromEntries(['P', 'asp', 'lebar', 'skala', 'w', 'buka', 'gulir', 'fase', 'kursor', 'tekan', 'panjang', 'angin', 'ujung'].map((k) => [k, U(k)]));

        let asp = 1, terlihat = true, jalan = 0, mulai = 0, lalu = 0, pindah = 0, bentuk, asal = null;
        const halus = { x: 0, y: 0, t: 0, s: lama?.kotak ? lama.s : scrollY / innerHeight, a: 0, b: lama?.b ?? 1 }, tuju = { x: 0, y: 0, t: 0 };
        // Halaman baca: kain terurai dari sebagian sampai penuh, sejauh berita sudah digulir.
        const artikel = kv.dataset.kain === 'baca' ? kv.closest('.artikel') : null;
        const urai = () => {
            if (! artikel || innerWidth < 1024) return 1;
            const k = artikel.getBoundingClientRect(), sisa = k.height - innerHeight;
            return sisa < 80 ? 1 : .6 + .4 * Math.max(0, Math.min(1, -k.top / sisa));
        };
        let gulirLalu = scrollY;
        const ukur = () => {
            const k = kv.getBoundingClientRect(), r = Math.min(devicePixelRatio || 1, 2); if (! k.width) return;
            kv.width = Math.round(k.width * r); kv.height = Math.round(k.height * r); g.viewport(0, 0, kv.width, kv.height); asp = k.width / k.height;
            bentuk = BENTUK[kv.dataset.kain][innerWidth < 1024 ? 1 : 0]; g.uniform1f(u.asp, asp);
            // Bentuk di halaman sebelumnya, dinyatakan dalam ukuran kanvas ini.
            const q = lama?.kotak, bl = q && BENTUK[q.jenis]?.[innerWidth < 1024 ? 1 : 0], y0 = k.top + scrollY;
            asal = bl && pindah < 1 ? [...bl.slice(0, 4).map(([x, y]) => [(q.x + (x + 1) / 2 * q.w - k.left) / k.width * 2 - 1, 1 - (q.y + (1 - y) / 2 * q.h - y0) / k.height * 2]), bl[4] * q.h / k.height, q.h / k.height] : null;
            if (diam || ! jalan) lukis();
        };
        const lukis = () => {
            const umur = diam ? 1e4 : (Date.now() - lahir) / 1000, buka = 1 - Math.pow(1 - Math.min(1, umur / 3.2), 4), bk = buka * (diam ? urai() : halus.b);   // kain masuk perlahan, sekali per kunjungan
            const h = asal && ! diam ? pindah * pindah * pindah * (pindah * (pindah * 6 - 15) + 10) : 1, camp = (a, b) => h < 1 ? a + (b - a) * h : b;
            const P = bentuk.slice(0, 4).map(([x, y], i) => [camp(asal?.[i][0], x) * asp, camp(asal?.[i][1], y)]), lb = camp(asal?.[4], bentuk[4]);
            g.uniform2fv(u.P, P.flat()); g.uniform1f(u.lebar, lb); g.uniform1f(u.panjang, panjangJalur(P) / lb); g.uniform1f(u.skala, camp(asal?.[5], 1));
            g.uniform1f(u.w, diam ? 4 : (4 + umur) % PUTARAN); g.uniform1f(u.buka, bk); g.uniform1f(u.ujung, artikel && innerWidth >= 1024 ? bk : 9); g.uniform1f(u.angin, halus.a); g.uniform1f(u.gulir, halus.s); g.uniform1f(u.fase, 0);
            g.uniform2f(u.kursor, halus.x, halus.y); g.uniform1f(u.tekan, halus.t);
            g.clear(g.COLOR_BUFFER_BIT | g.DEPTH_BUFFER_BIT); g.drawElements(g.TRIANGLES, ix.length, g.UNSIGNED_SHORT, 0);
        };
        const putar = (t) => {
            const dt = Math.min(.05, (t - (lalu || t)) / 1000); lalu = t; mulai ||= t; pindah = Math.min(1, (t - mulai) / 2000);
            const l = 1 - Math.exp(-dt * 3.2); halus.x += (tuju.x - halus.x) * l; halus.y += (tuju.y - halus.y) * l; halus.t += (tuju.t - halus.t) * l;
            halus.s += (scrollY / innerHeight - halus.s) * l;
            halus.b += (urai() - halus.b) * (1 - Math.exp(-dt * 2.4));
            const laju = dt ? Math.max(-1, Math.min(1, (scrollY - gulirLalu) / dt / 2600)) : 0; gulirLalu = scrollY;
            halus.a += (laju - halus.a) * (1 - Math.exp(-dt * (Math.abs(laju) > Math.abs(halus.a) ? 5 : 1.3)));   // naik cepat, reda perlahan
            lukis();
            jalan = requestAnimationFrame(putar);
        };
        const atur = () => { const mau = terlihat && ! document.hidden && ! diam; if (mau && ! jalan) { lalu = 0; jalan = requestAnimationFrame(putar); } else if (! mau && jalan) { cancelAnimationFrame(jalan); jalan = 0; } };
        new ResizeObserver(ukur).observe(kv); ukur();
        document.documentElement.classList.toggle('kain-sejajar', !! lama?.kotak && Math.abs(lama.kotak.w - kv.getBoundingClientRect().width) < 2);
        catat();
        addEventListener('pagehide', () => {
            const k = kv.getBoundingClientRect();
            catat(k.bottom > 0 && k.top < innerHeight ? { s: halus.s, b: halus.b, kotak: { jenis: kv.dataset.kain, x: k.left, y: k.top, w: k.width, h: k.height } } : {});
        });
        new IntersectionObserver(([d]) => { terlihat = d.isIntersecting; atur(); }).observe(kv);
        document.addEventListener('visibilitychange', atur);
        addEventListener('pointermove', (e) => { if (e.pointerType !== 'mouse') return; const k = kv.getBoundingClientRect(); tuju.x = ((e.clientX - k.left) / k.width * 2 - 1) * asp; tuju.y = 1 - (e.clientY - k.top) / k.height * 2; tuju.t = Math.abs(tuju.y) < 1.1 ? 1 : 0; }, { passive: true });
        document.addEventListener('mouseleave', () => tuju.t = 0);
        kv.addEventListener('webglcontextlost', (e) => { e.preventDefault(); terlihat = false; atur(); });
        atur();
    })();
})();
</script>
