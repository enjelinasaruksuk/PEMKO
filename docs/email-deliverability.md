# Pemeriksaan keterkiriman email ASAP

Pengaturan kode aplikasi dan SMTP tidak dapat menjamin email masuk ke inbox. Pengelola domain atau hosting perlu menerbitkan dan memelihara autentikasi DNS untuk domain pengirim.

## Rekaman DNS yang diminta dari pengelola

Minta penyedia email/hosting memberikan nama host, jenis rekaman, dan nilai yang tepat untuk domain pengirim:

- **SPF (TXT)** pada domain pengirim (umumnya `@`): izinkan hanya server atau layanan yang benar-benar mengirim email atas nama domain tersebut. Jangan membuat rekaman SPF kedua; gabungkan sumber pengiriman ke satu rekaman SPF.
- **DKIM (TXT atau CNAME)** pada selector yang ditentukan penyedia, biasanya berbentuk `<selector>._domainkey`. Aktifkan penandatanganan DKIM pada layanan SMTP.
- **DMARC (TXT)** pada `_dmarc.<domain>`, dengan alamat laporan agregat yang dipantau. Mulai dengan kebijakan pemantauan (`p=none`), tinjau laporan dan alignment SPF/DKIM, lalu sepakati kebijakan karantina/penolakan dengan pengelola domain.

Jangan menyalin nilai contoh SPF/DKIM dari dokumentasi umum; gunakan nilai yang diberikan penyedia email yang dipakai Pemko Batam. Pastikan domain pada header From selaras dengan domain yang diautentikasi SPF atau DKIM.

## Checklist konfigurasi produksi

- [ ] `MAIL_MAILER` menunjuk transport yang benar-benar dipakai; jangan biarkan `log` di produksi.
- [ ] `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, dan `MAIL_PASSWORD` cocok dengan petunjuk penyedia SMTP.
- [ ] Gunakan koneksi aman yang diwajibkan penyedia (`MAIL_SCHEME`/TLS) dan jangan menaruh kredensial SMTP di repositori.
- [ ] `MAIL_FROM_ADDRESS` adalah alamat pengirim yang diizinkan dan domainnya cocok/selaras dengan domain SMTP serta SPF/DKIM.
- [ ] `MAIL_FROM_NAME` menampilkan `ASAP Pemko Batam`.
- [ ] Setelah mengubah `.env`, bersihkan atau bangun ulang cache konfigurasi Laravel agar nilai produksi terbaru dibaca.

## Cara mengecek DNS

Setelah pengelola menerbitkan rekaman, periksa dari PowerShell:

```powershell
Resolve-DnsName -Type TXT batam.go.id
Resolve-DnsName -Type TXT _dmarc.batam.go.id
Resolve-DnsName -Type TXT <selector>._domainkey.batam.go.id
```

Ganti domain dan selector sesuai alamat pengirim serta informasi penyedia. Untuk DKIM yang diberikan sebagai CNAME, periksa dengan `Resolve-DnsName -Type CNAME <selector>._domainkey.<domain>`. Bandingkan hasil DNS publik dengan nilai resmi penyedia. Pemeriksaan tambahan dapat dilakukan melalui alat DNS/MX/SPF/DKIM/DMARC dari penyedia email, Google Admin Toolbox Dig, atau MXToolbox.

## Uji pengiriman manual

1. Setelah SMTP dan DNS aktif, setujui satu pengajuan uji dan kirim satu reset password untuk memastikan kedua jenis email sampai ke penerima.
2. Kirim ke kotak uji Gmail, Outlook, dan alamat email `.go.id` yang disetujui untuk pengujian.
3. Periksa Inbox, Spam/Junk, tab promosi bila ada, alamat From, subjek, tampilan HTML, dan versi teks biasa.
4. Pada Gmail gunakan **Tampilkan yang asli**; pada Outlook buka detail/header pesan. Pastikan hasil autentikasi SPF, DKIM, dan DMARC menunjukkan `PASS` serta domainnya selaras.
5. Untuk analisis tambahan, kirim email uji dari akun khusus pengujian ke alamat yang disediakan [mail-tester.com](https://www.mail-tester.com/) dan ikuti hasil pemeriksaannya. Jangan gunakan akun produksi atau data pribadi saat mengirim ke layanan uji pihak ketiga.
6. Catat penerima, waktu, folder tujuan, dan hasil autentikasi. Periksa log SMTP bila email gagal dikirim.
