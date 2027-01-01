{{--
    Stola gantung kecil di belakang logo sidebar: kain 3D (WebGL2, tanpa pustaka luar) dengan cahaya dan kilau yang sama
    seperti kain di halaman publik (layouts.partials.kain-stola). Warnanya warna liturgis yang sedang berlaku.
    Geraknya sengaja sangat kecil karena ini layar kerja; berhenti saat tidak terlihat, dan diam bila pengguna memilih
    "kurangi gerakan". Tanpa WebGL2 yang tampil adalah stola datar (.sb-stola).
--}}
@php $warnaStola = \App\Support\Tema::LITURGIS[\App\Support\Tema::warnaLiturgis()][1]; @endphp
<style>
    .sb-stola { position: absolute; z-index: 1; top: 0; left: -.125rem; width: 6.25rem; height: 7.75rem; pointer-events: none; }
    html[data-menu='ciut'] .sb-stola { left: calc(50% - 3.125rem); }
    @media (max-width: 1023px) { html[data-menu='ciut'] .sb-stola { left: -.125rem; } }
    .sb-stola canvas { width: 100%; height: 100%; display: none; filter: drop-shadow(1px 3px 3px rgba(10, 25, 59, .35)); }
    .sb-stola.kain canvas { display: block; }
    .sb-stola:not(.kain)::before, .sb-stola:not(.kain)::after { content: ''; position: absolute; top: 0; left: 21%; right: 21%; bottom: 14%; background: #d9b24a; clip-path: polygon(0 0, 100% 0, 100% 86%, 50% 100%, 0 86%); }
    .sb-stola:not(.kain)::after { left: 23%; right: 23%; bottom: 16%; background: {{ $warnaStola }}; }
</style>
<div class="sb-stola" aria-hidden="true"><canvas></canvas></div>
<script>
(() => {
    const wadah = document.querySelector('.sb-stola'), kv = wadah.firstElementChild;
    const g = kv.getContext('webgl2', { antialias: true, alpha: true, premultipliedAlpha: true, powerPreference: 'low-power' });
    if (! g) return;
    // k: letak pada kain (x dari tengah, y dari atas) dalam ukuran rancangan 100 x 124.
    const TITIK = `#version 300 es
precision highp float;in vec2 a;uniform float w;out vec3 n;out vec2 k;
const float L=29.,P=94.,R=15.;
vec3 kain(vec2 q){float s=q.x,u=q.y,y=u*(P+R*(1.-abs(s))),h=smoothstep(0.,1.,u);
 float pilin=(.08+.28*h)*sin(u*2.6-w*.62+.6)+.12*h*sin(u*5.-w*.9);
 float z=(1.5+2.6*h)*sin(s*4.6+u*2.4-w*.55+.5)+(.5+1.1*h)*sin(s*9.-u*4.+w*.4)+2.6*h*sin(u*7.5-w*1.05);
 float x=s*L*(1.-.05*h)*cos(pilin)+2.2*h*sin(w*.5-1.)-.25*sin(pilin)*z;
 return vec3(x,y-5.,s*L*sin(pilin)+z);}
void main(){float e=.01;vec3 o=kain(a),ds=kain(a+vec2(e,0.))-kain(a-vec2(e,0.)),du=kain(a+vec2(0.,e))-kain(a-vec2(0.,e));
 if(abs(a.x)<e*1.5)ds.y=0.;
 n=cross(ds,du);n.y=-n.y;k=vec2(a.x*L,a.y*(P+R*(1.-abs(a.x))));
 float p=1.+o.z/700.;gl_Position=vec4(o.x*p/50.,1.-o.y/62.,-o.z/200.,1.);}`;
    const WARNA = `#version 300 es
precision highp float;in vec3 n;in vec2 k;uniform vec3 warna;out vec4 o;
float garis(float d,float t,float l){float f=max(fwidth(d),.01);return 1.-smoothstep(l-f,l+f,abs(d-t));}
void main(){vec3 N=normalize(n);if(N.z<0.)N=-N;
 float tepi=29.-abs(k.x),bawah=(94.+15.*(1.-abs(k.x)/29.)-k.y)*.888,d=min(tepi,bawah);
 float emas=max(garis(d,1.5,1.5),garis(d,5.2,.45));
 vec2 c=k-vec2(0.,82.);float f=max(fwidth(c.y),.01);
 float salib=min(max(abs(c.x)-1.25,abs(c.y)-8.),max(abs(c.x)-5.,abs(c.y+2.6)-1.25));
 emas=max(emas,1.-smoothstep(-f,f,salib));
 vec3 w=mix(warna,vec3(.80,.61,.25),emas);
 vec3 L=normalize(vec3(-.55,.5,.7)),H=normalize(L+vec3(0.,0.,1.));
 float dd=dot(N,L)*.5+.5,kl=pow(max(dot(N,H),0.),26.),pg=pow(1.-N.z,3.),terang=dot(w,vec3(.3,.6,.1));
 vec3 t=w*mix(vec3(.26+.40*terang)+vec3(.05,0.,.02)*terang,vec3(1.),smoothstep(.42,.97,dd));
 t+=(w*.55+.10)*kl*.30+w*pg*.14;o=vec4(t,1.);}`;
    const pr = g.createProgram();
    for (const [j, s] of [[g.VERTEX_SHADER, TITIK], [g.FRAGMENT_SHADER, WARNA]]) {
        const h = g.createShader(j); g.shaderSource(h, s); g.compileShader(h);
        if (! g.getShaderParameter(h, g.COMPILE_STATUS)) { console.warn(g.getShaderInfoLog(h)); return; }
        g.attachShader(pr, h);
    }
    g.linkProgram(pr); if (! g.getProgramParameter(pr, g.LINK_STATUS)) return; g.useProgram(pr);
    const NS = 40, NU = 64, ti = [], ix = [];
    for (let i = 0; i <= NU; i++) for (let j = 0; j <= NS; j++) ti.push(j / NS * 2 - 1, i / NU);
    for (let i = 0; i < NU; i++) for (let j = 0; j < NS; j++) { const p = i * (NS + 1) + j; ix.push(p, p + 1, p + NS + 1, p + 1, p + NS + 2, p + NS + 1); }
    g.bindBuffer(g.ARRAY_BUFFER, g.createBuffer()); g.bufferData(g.ARRAY_BUFFER, new Float32Array(ti), g.STATIC_DRAW);
    g.bindBuffer(g.ELEMENT_ARRAY_BUFFER, g.createBuffer()); g.bufferData(g.ELEMENT_ARRAY_BUFFER, new Uint16Array(ix), g.STATIC_DRAW);
    const la = g.getAttribLocation(pr, 'a'); g.enableVertexAttribArray(la); g.vertexAttribPointer(la, 2, g.FLOAT, false, 0, 0);
    g.enable(g.DEPTH_TEST); g.clearColor(0, 0, 0, 0);
    const c = parseInt(@json($warnaStola).slice(1), 16), uw = g.getUniformLocation(pr, 'w');
    g.uniform3f(g.getUniformLocation(pr, 'warna'), (c >> 16) / 255, (c >> 8 & 255) / 255, (c & 255) / 255);

    wadah.classList.add('kain');
    const r = Math.max(2, Math.min(devicePixelRatio || 1, 3)); kv.width = 100 * r; kv.height = 124 * r; g.viewport(0, 0, kv.width, kv.height);
    const diam = matchMedia('(prefers-reduced-motion: reduce)').matches;
    // Ayunan kecil bolak-balik di sekitar satu bentuk lipatan; memakai jam dinding agar tidak melompat saat pindah halaman.
    const lukis = () => { g.uniform1f(uw, diam ? 2 : 2 + .6 * Math.sin(Date.now() / 1000 % (20 * Math.PI) * .7)); g.clear(g.COLOR_BUFFER_BIT | g.DEPTH_BUFFER_BIT); g.drawElements(g.TRIANGLES, ix.length, g.UNSIGNED_SHORT, 0); };
    let jalan = 0, lalu = 0, terlihat = true;
    const putar = (t) => { if (t - lalu > 48) { lalu = t; lukis(); } jalan = requestAnimationFrame(putar); };
    const atur = () => { const mau = terlihat && ! document.hidden && ! diam; if (mau && ! jalan) jalan = requestAnimationFrame(putar); else if (! mau && jalan) { cancelAnimationFrame(jalan); jalan = 0; } };
    lukis();
    new IntersectionObserver(([d]) => { terlihat = d.isIntersecting; if (terlihat) lukis(); atur(); }).observe(kv);
    document.addEventListener('visibilitychange', atur);
    kv.addEventListener('webglcontextlost', () => { terlihat = false; atur(); wadah.classList.remove('kain'); });
    atur();
})();
</script>
