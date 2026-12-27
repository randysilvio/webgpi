using System;
using System.Diagnostics;
using System.IO;
using System.Linq;
using System.Net;
using System.Reflection;
using System.Runtime.CompilerServices;
using System.Threading;
using System.Windows.Forms;

namespace SimGpiPapua
{
    /// <summary>
    /// Titik masuk. Pustaka WebView2 ditanam di dalam .exe: dimuat dari resource sebelum dipakai,
    /// sehingga aplikasi cukup satu berkas tanpa instalasi.
    /// </summary>
    internal static class Program
    {
        public static readonly string Versi = typeof(Program).Assembly.GetName().Version.ToString(3);

        public static readonly string UrlWeb = (typeof(Program).Assembly
            .GetCustomAttributes<AssemblyMetadataAttribute>()
            .FirstOrDefault(a => a.Key == "AppUrl")?.Value ?? "https://gpipapua.org").TrimEnd('/');

        public static readonly string FolderData = Path.Combine(
            Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData), "SIM-GPI-Papua");

        [STAThread]
        private static void Main()
        {
            // Satu jendela saja: membuka .exe lagi memunculkan jendela yang sudah ada.
            using (var tanda = new EventWaitHandle(false, EventResetMode.AutoReset, @"Local\SIM-GPI-Papua", out var pertama))
            {
                if (!pertama) { tanda.Set(); return; }
                Mulai(tanda);
            }
        }

        private static void Mulai(EventWaitHandle tanda)
        {
            ServicePointManager.SecurityProtocol |= SecurityProtocolType.Tls12;
            AppDomain.CurrentDomain.AssemblyResolve += MuatDariResource;
            Application.EnableVisualStyles();
            Application.SetCompatibleTextRenderingDefault(false);
            SetProcessDPIAware(); // tulisan tajam di layar resolusi tinggi
            Jalankan(tanda);
        }

        [MethodImpl(MethodImplOptions.NoInlining)]
        private static void Jalankan(EventWaitHandle tanda)
        {
            // Pustaka bawaan (native) WebView2Loader.dll diekstrak sekali per versi aplikasi.
            var folderBin = Path.Combine(FolderData, "bin", Versi);
            Directory.CreateDirectory(folderBin);
            var loader = Path.Combine(folderBin, "WebView2Loader.dll");
            if (!File.Exists(loader))
            {
                using (var s = Assembly.GetExecutingAssembly().GetManifestResourceStream("WebView2Loader.dll"))
                using (var f = File.Create(loader))
                {
                    s.CopyTo(f);
                }
            }
            Jendela.AturLoader(folderBin);
            var jendela = new Jendela();
            var tunggu = ThreadPool.RegisterWaitForSingleObject(tanda, (s, habis) =>
            {
                if (jendela.IsHandleCreated && !jendela.IsDisposed) jendela.BeginInvoke(new Action(jendela.Tampilkan));
            }, null, Timeout.Infinite, false);
            Application.Run(jendela);
            tunggu.Unregister(null);
        }

        private static Assembly MuatDariResource(object sender, ResolveEventArgs args)
        {
            var nama = new AssemblyName(args.Name).Name + ".dll";
            using (var s = Assembly.GetExecutingAssembly().GetManifestResourceStream(nama))
            {
                if (s == null) return null;
                var data = new byte[s.Length];
                s.Read(data, 0, data.Length);
                return Assembly.Load(data);
            }
        }

        [System.Runtime.InteropServices.DllImport("user32.dll")]
        private static extern bool SetProcessDPIAware();

        public static void BukaDiPeramban(string url)
        {
            try { Process.Start(new ProcessStartInfo(url) { UseShellExecute = true }); }
            catch { /* tidak ada aplikasi untuk membuka link ini */ }
        }
    }
}
