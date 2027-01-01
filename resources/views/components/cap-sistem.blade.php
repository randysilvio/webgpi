{{--
    Cap sistem untuk dokumen yang dicetak langsung dari data tanpa pejabat yang mengesahkannya.
    Bukan tanda tangan: tidak memuat nama orang, akun, atau jabatan. Gaya inline agar sama di DomPDF dan cetak peramban.
--}}
<table style="width:auto; border-collapse:collapse; margin:24px 0 0 auto; page-break-inside:avoid;">
    <tr>
        <td style="border:1.5px solid #1f3a5f; padding:6px 12px; text-align:center; color:#1f3a5f; font-size:8pt; line-height:1.4;">
            <strong style="font-size:9pt;">DICETAK DARI SISTEM INFORMASI GPI PAPUA</strong><br>
            {{ now()->translatedFormat('d F Y') }}, pukul {{ now()->format('H.i') }} WIT<br>
            Untuk informasi, tidak memerlukan tanda tangan
        </td>
    </tr>
</table>
