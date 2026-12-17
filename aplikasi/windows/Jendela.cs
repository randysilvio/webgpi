using System;
using System.Drawing;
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
    /// - memberi tahu bila ada versi aplikasi yang lebih baru.
    /// </summary>
    internal sealed class Jendela : Form
    {
        private readonly WebView2 web = new WebView2 { Dock = DockStyle.Fill };
        private readonly string host = new Uri(Program.UrlWeb).Host;
        private string UrlAwal => $"{Program.UrlWeb}/login?aplikasi=windows-{Program.Versi}";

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
            Controls.Add(web);
            KeyPreview = true;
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
                if (!e.IsSuccess && e.WebErrorStatus != CoreWebView2WebErrorStatus.OperationCanceled
                    && e.WebErrorStatus != CoreWebView2WebErrorStatus.Unknown)
                {
                    core.NavigateToString(HalamanLuring());
                }
            };

            core.WebMessageReceived += (s, e) =>
            {
                if (e.TryGetWebMessageAsString() == "coba-lagi") core.Navigate(UrlAwal);
            };

            core.Navigate(UrlAwal);
            _ = CekVersiBaruAsync();
        }

        private bool MilikSendiri(Uri u) =>
            u.Host.Equals(host, StringComparison.OrdinalIgnoreCase)
            || u.Host.Equals("www." + host, StringComparison.OrdinalIgnoreCase)
            || ("www." + u.Host).Equals(host, StringComparison.OrdinalIgnoreCase);

        protected override bool ProcessCmdKey(ref Message msg, Keys keyData)
        {
            if (keyData == Keys.F11)
            {
                FormBorderStyle = FormBorderStyle == FormBorderStyle.None ? FormBorderStyle.Sizable : FormBorderStyle.None;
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
<style>body{font-family:'Segoe UI',sans-serif;background:#f8fafc;color:#1e293b;display:flex;align-items:center;justify-content:center;height:100vh;margin:0}
.k{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:32px 40px;text-align:center;max-width:460px}
h1{font-size:20px;margin:0 0 8px}p{color:#475569;font-size:14px;line-height:1.5}
button{background:#1b2f51;color:#fff;border:0;border-radius:10px;padding:10px 22px;font-size:14px;cursor:pointer}</style></head>
<body><div class='k'><h1>Tidak dapat terhubung ke SIM GPI Papua</h1>
<p>Periksa koneksi internet komputer ini, lalu coba lagi. Data yang sudah tersimpan di server tetap aman.</p>
<button onclick=""chrome.webview.postMessage('coba-lagi')"">Coba lagi</button></div></body></html>";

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
