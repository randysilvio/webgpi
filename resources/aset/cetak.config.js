import path from 'path';

/* Lembar cetak yang memakai warna bawaan Tailwind, bukan warna situs. */
export default { content: ['admin/aset/cetak_label', 'admin/keuangan_jemaat/print'].map((v) => path.resolve('resources/views', v + '.blade.php')) };
