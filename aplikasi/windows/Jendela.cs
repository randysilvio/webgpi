using System;
using System.Drawing;
using System.Globalization;
using System.IO;
using System.Net;
using System.Reflection;
using System.Text.RegularExpressions;
using System.Threading.Tasks;
using System.Windows.Forms;
using Microsoft.Web.WebView2.Core;
using Microsoft.Web.WebView2.WinForms;

namespace SimGpiPapua
{
    /// <summary>
    /// Jendela utama: membuka SIM GPI Papua di WebView2.
    /// - login tersimpan (profil di %LOCALAPPDATA%\SIM-GPI-Papua),
    /// - unduh Excel/PDF dan cetak (Ctrl+P) memakai fitur bawaan Edge,
    /// - kamera diizinkan untuk situs SIM GPI Papua (pindai KK),
    /// - link ke situs lain / WhatsApp dibuka di peramban atau aplikasi bawaan Windows,
    /// - halaman "tidak ada internet" dengan tombol coba lagi,
    /// - ukuran jendela dan pembesaran diingat, menyambung sendiri saat internet kembali,
    /// - tombol cepat: F1 daftar tombol, F5 muat ulang, Alt+Kiri kembali, Ctrl +/- pembesaran, F11 layar penuh,
    /// - memberi tahu bila ada versi aplikasi yang lebih baru.
    /// </summary>
    internal sealed class Jendela : Form
    {
        private readonly WebView2 web = new WebView2 { Dock = DockStyle.Fill };
        private readonly string host = new Uri(Program.UrlWeb).Host;
        private string UrlAwal => $"{Program.UrlWeb}/login?aplikasi=windows-{Program.Versi}";

        private static readonly Color Biru = Color.FromArgb(0x14, 0x30, 0x6E);
        private readonly string berkasSetelan = Path.Combine(Program.FolderData, "jendela.txt");
        private readonly Timer sambung = new Timer { Interval = 8000 };
        private Label pembuka;
        private string alamatTerakhir;
        private bool luring, layarPenuh;
        private double besar = 1;

        public static void AturLoader(string folder) => CoreWebView2Environment.SetLoaderDllFolderPath(folder);

        public Jendela()
        {
            Text = $"SIM GPI Papua v{Program.Versi}";
            using (var s = Assembly.GetExecutingAssembly().GetManifestResourceStream("ikon.ico"))
            {
                if (s != null) Icon = new Icon(s);
            }
            StartPosition = FormStartPosition.CenterScreen;
            Size = new Size(1280, 820);
            MinimumSize = new Size(900, 600);
            WindowState = FormWindowState.Maximized;
            BackColor = Color.White;
            PulihkanUkuran();
            pembuka = new Label
            {
                Dock = DockStyle.Fill, BackColor = Biru, ForeColor = Color.White, TextAlign = ContentAlignment.MiddleCenter,
                Font = new Font("Segoe UI", 15f), Text = "SIM GPI Papua\n\nMembuka…",
            };
            Controls.Add(pembuka);
            Controls.Add(web);
            pembuka.BringToFront();
            KeyPreview = true;
            FormClosing += (s, e) => SimpanUkuran();
            sambung.Tick += async (s, e) => await CobaSambungAsync();
            Load += async (s, e) => await SiapkanAsync();
        }

        private async Task SiapkanAsync()
        {
            try
            {
                var opsi = new CoreWebView2EnvironmentOptions { Language = "id-ID" };
                var env = await CoreWebView2Environment.CreateAsync(null, Path.Combine(Program.FolderData, "WebView2"), opsi);
                await web.EnsureCoreWebView2Async(env);
            }
            catch (WebView2RuntimeNotFoundException)
            {
                var jawab = MessageBox.Show(this,
                    "Komponen Microsoft Edge WebView2 belum terpasang di komputer ini.\n\nUnduh dan pasang sekarang (gratis dari Microsoft)? Setelah terpasang, buka lagi aplikasi ini.",
                    Text, MessageBoxButtons.YesNo, MessageBoxIcon.Information);
                if (jawab == DialogResult.Yes) Program.BukaDiPeramban("https://go.microsoft.com/fwlink/p/?LinkId=2124703");
                Close();
                return;
            }
            catch (Exception ex)
            {
                MessageBox.Show(this, "Aplikasi tidak dapat dibuka:\n" + ex.Message + "\n\nTutup semua jendela SIM GPI Papua, lalu buka lagi.", Text, MessageBoxButtons.OK, MessageBoxIcon.Warning);
                Close();
                return;
            }

            var core = web.CoreWebView2;
            core.Settings.IsStatusBarEnabled = false;
            core.Settings.AreDevToolsEnabled = false;
            core.Settings.IsPasswordAutosaveEnabled = true;
            core.Settings.IsGeneralAutofillEnabled = true;
            core.Settings.UserAgent = core.Settings.UserAgent + $" SIMGPIPapua/{Program.Versi} (Windows)";

            core.NavigationStarting += (s, e) =>
            {
                if (!Uri.TryCreate(e.Uri, UriKind.Absolute, out var u)) return;
                if (u.Scheme == "data" || u.Scheme == "about" || u.Scheme == "blob") return;
                if ((u.Scheme == "http" || u.Scheme == "https") && MilikSendiri(u)) return;
                // Situs lain, wa.me, mailto:, tel:, whatsapp: dibuka di luar aplikasi.
                e.Cancel = true;
                Program.BukaDiPeramban(e.Uri);
            };

            core.NewWindowRequested += (s, e) =>
            {
                if (Uri.TryCreate(e.Uri, UriKind.Absolute, out var u) && !MilikSendiri(u) && u.Scheme != "blob")
                {
                    e.Handled = true;
                    Program.BukaDiPeramban(e.Uri);
                }
                // Halaman SIM sendiri (cetak, PDF) dibuka di jendela baru bawaan WebView2.
            };

            core.PermissionRequested += (s, e) =>
            {
                if (Uri.TryCreate(e.Uri, UriKind.Absolute, out var u) && MilikSendiri(u)
                    && (e.PermissionKind == CoreWebView2PermissionKind.Camera
                        || e.PermissionKind == CoreWebView2PermissionKind.Notifications
                        || e.PermissionKind == CoreWebView2PermissionKind.ClipboardRead))
                {
                    e.State = CoreWebView2PermissionState.Allow;
                }
            };

            core.DocumentTitleChanged += (s, e) =>
            {
                var judul = core.DocumentTitle;
                Text = string.IsNullOrWhiteSpace(judul) ? $"SIM GPI Papua v{Program.Versi}" : $"{judul} — SIM GPI Papua v{Program.Versi}";
            };

            core.NavigationCompleted += (s, e) =>
            {
                pembuka.Visible = false;
                if (!e.IsSuccess && e.WebErrorStatus != CoreWebView2WebErrorStatus.OperationCanceled
                    && e.WebErrorStatus != CoreWebView2WebErrorStatus.Unknown)
                {
                    luring = true;
                    core.NavigateToString(HalamanLuring());
                    sambung.Start();
                }
                else if (e.IsSuccess && core.Source.StartsWith("http", StringComparison.OrdinalIgnoreCase))
                {
                    luring = false;
                    alamatTerakhir = core.Source; // halaman terakhir yang berhasil dibuka, tujuan setelah sinyal kembali
                    sambung.Stop();
                }
            };

            core.WebMessageReceived += (s, e) =>
            {
                if (e.TryGetWebMessageAsString() == "coba-lagi") core.Navigate(alamatTerakhir ?? UrlAwal);
            };

            web.ZoomFactor = besar;
            web.ZoomFactorChanged += (s, e) => besar = web.ZoomFactor;

            core.Navigate(UrlAwal);
            _ = CekVersiBaruAsync();
        }

        private bool MilikSendiri(Uri u) =>
            u.Host.Equals(host, StringComparison.OrdinalIgnoreCase)
            || u.Host.Equals("www." + host, StringComparison.OrdinalIgnoreCase)
            || ("www." + u.Host).Equals(host, StringComparison.OrdinalIgnoreCase);

        protected override bool ProcessCmdKey(ref Message msg, Keys keyData)
        {
            var core = web.CoreWebView2;
            if (keyData == Keys.F1)
            {
                MessageBox.Show(this, "F5\t\tMuat ulang halaman\nAlt + Kiri\t\tKembali ke halaman sebelumnya\nCtrl + H\t\tKe halaman awal\nCtrl + F\t\tCari kata di halaman\nCtrl + P\t\tCetak\nCtrl + / Ctrl -\tPerbesar / perkecil tampilan\nCtrl + 0\t\tUkuran semula\nF11\t\tLayar penuh",
                    "Tombol cepat SIM GPI Papua", MessageBoxButtons.OK, MessageBoxIcon.None);
                return true;
            }
            if (core != null && luring && keyData == Keys.F5)
            {
                core.Navigate(alamatTerakhir ?? UrlAwal);
                return true;
            }
            if (keyData == Keys.F11)
            {
                layarPenuh = !layarPenuh;
                FormBorderStyle = layarPenuh ? FormBorderStyle.None : FormBorderStyle.Sizable;
                WindowState = FormWindowState.Normal;
                WindowState = FormWindowState.Maximized;
                return true;
            }
            if (keyData == (Keys.Control | Keys.H) && web.CoreWebView2 != null)
            {
                web.CoreWebView2.Navigate(UrlAwal);
                return true;
            }
            return base.ProcessCmdKey(ref msg, keyData);
        }

        private string HalamanLuring() => @"<!DOCTYPE html><html lang='id'><head><meta charset='utf-8'><title>Tidak ada koneksi</title>
<style>body{font-family:'Segoe UI',sans-serif;background:#fff;color:#22262f;display:flex;align-items:center;justify-content:center;height:100vh;margin:0}
.k{border-top:3px solid #14306e;padding:28px 0;max-width:460px}
h1{font-size:22px;color:#14306e;margin:0 0 8px}p{color:#434956;font-size:15px;line-height:1.55}
button{background:#14306e;color:#fff;border:0;border-radius:3px;padding:12px 24px;font-size:15px;font-weight:600;cursor:pointer}</style></head>
<body><div class='k'><h1>Tidak dapat terhubung ke SIM GPI Papua</h1>
<p>Periksa koneksi internet komputer ini, lalu coba lagi. Aplikasi mencoba menyambung sendiri tiap beberapa detik dan kembali ke halaman terakhir. Data yang sudah tersimpan di server tetap aman.</p>
<button onclick=""chrome.webview.postMessage('coba-lagi')"">Coba lagi</button></div></body></html>";

        /// <summary>Dipanggil saat .exe dibuka lagi: munculkan jendela yang sudah berjalan.</summary>
        public void Tampilkan()
        {
            if (WindowState == FormWindowState.Minimized) WindowState = FormWindowState.Maximized;
            Activate();
        }

        private async Task CobaSambungAsync()
        {
            sambung.Stop();
            try
            {
                using (var wc = new WebClient())
                {
                    wc.Headers[HttpRequestHeader.UserAgent] = "SIMGPIPapua/" + Program.Versi;
                    await wc.DownloadStringTaskAsync(Program.UrlWeb + "/aplikasi/versi.json");
                }
                if (luring && !IsDisposed) web.CoreWebView2.Navigate(alamatTerakhir ?? UrlAwal);
            }
            catch
            {
                if (luring && !IsDisposed) sambung.Start();
            }
        }

        // jendela.txt: x,y,lebar,tinggi,maksimal(1/0),pembesaran
        private void PulihkanUkuran()
        {
            try
            {
                var b = File.ReadAllText(berkasSetelan).Split(',');
                var kotak = new Rectangle(int.Parse(b[0]), int.Parse(b[1]), int.Parse(b[2]), int.Parse(b[3]));
                var skala = double.Parse(b[5], CultureInfo.InvariantCulture);
                if (skala >= 0.5 && skala <= 3) besar = skala;
                foreach (var layar in Screen.AllScreens)
                {
                    var tampak = Rectangle.Intersect(layar.WorkingArea, kotak);
                    if (tampak.Width < 300 || tampak.Height < 200) continue;
                    StartPosition = FormStartPosition.Manual;
                    WindowState = FormWindowState.Normal;
                    Bounds = kotak;
                    if (b[4] == "1") WindowState = FormWindowState.Maximized;
                    break;
                }
            }
            catch { /* pertama kali dibuka atau berkas rusak: pakai ukuran bawaan */ }
        }

        private void SimpanUkuran()
        {
            try
            {
                var k = WindowState == FormWindowState.Normal ? Bounds : RestoreBounds;
                var maksimal = layarPenuh || WindowState != FormWindowState.Normal ? 1 : 0;
                Directory.CreateDirectory(Program.FolderData);
                File.WriteAllText(berkasSetelan, string.Format(CultureInfo.InvariantCulture, "{0},{1},{2},{3},{4},{5:0.##}", k.X, k.Y, k.Width, k.Height, maksimal, besar));
            }
            catch { /* folder tidak bisa ditulis: tidak mengganggu */ }
        }

        /// <summary>Bandingkan dengan {web}/aplikasi/versi.json; tawarkan unduh bila ada versi lebih baru.</summary>
        private async Task CekVersiBaruAsync()
        {
            try
            {
                await Task.Delay(4000);
                string json;
                using (var wc = new WebClient())
                {
                    wc.Headers[HttpRequestHeader.UserAgent] = "SIMGPIPapua/" + Program.Versi;
                    json = await wc.DownloadStringTaskAsync(Program.UrlWeb + "/aplikasi/versi.json");
                }
                var versi = Regex.Match(json, "\"versi\"\\s*:\\s*\"([0-9.]+)\"").Groups[1].Value;
                var unduh = Regex.Match(json, "\"windows\"\\s*:\\s*\"([^\"]+)\"").Groups[1].Value.Replace("\\/", "/");
                if (versi.Length > 0 && new Version(versi) > new Version(Program.Versi) && unduh.Length > 0)
                {
                    var jawab = MessageBox.Show(this, $"Versi baru SIM GPI Papua v{versi} sudah tersedia (Anda memakai v{Program.Versi}).\n\nUnduh sekarang?",
                        Text, MessageBoxButtons.YesNo, MessageBoxIcon.Information);
                    if (jawab == DialogResult.Yes) Program.BukaDiPeramban(unduh);
                }
            }
            catch
            {
                // Tidak ada internet / server sibuk: lewati, coba lagi saat aplikasi dibuka berikutnya.
            }
        }
    }
}
