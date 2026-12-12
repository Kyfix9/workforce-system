# Skrip Demo – Workforce Scheduler

Skrip ini untuk pembentangan IMS568. Masa anggaran: 12–15 minit.

## Sebelum mula

1. Pastikan Laragon (Apache dan MySQL) berjalan.
2. Jika mahu tarikh demo tetap (contoh pembentangan pertengahan Januari), tetapkan dalam `.env`:
   `DEMO_DATE=2027-01-13`
3. Sediakan data baharu:
   ```bash
   php artisan migrate:fresh --seed
   ```
4. Buka `http://workforce-system.test`. Semua kata laluan ialah `password`.

> Nota: tarikh dalam skrip ini ditulis secara relatif ("minggu ini", "minggu depan") kerana data demo
> dijana berdasarkan "hari ini" (atau `DEMO_DATE`).

---

## Bahagian 1: Halaman log masuk (1 minit)

- Tunjuk susun atur dua bahagian: panel gelap di kiri dengan jadual mini (nama tapak sebenar daripada data demo)
  dan slogan *"Every technician, every site, every day."*
- Tunjuk **Show password**, **Keep me signed in** dan **Forgot password**.
- Terangkan butang akaun demo: ia hanya muncul pada persekitaran `local` dan hanya mengisi borang.

## Bahagian 2: Technician / Employee – Ahmad Faiz (3 minit)

Tekan butang **Employee (Technician)** (mengisi `tech1@example.com`), kemudian **Sign in**.

1. **Dashboard**: ucapan, kad baki permohonan cuti (pending/approved/rejected), dan papan jadual peribadi.
   - Tukar **1 / 2 / 4 weeks**, tekan **Earlier / Today / Later**.
   - Tunjuk bahawa hujung minggu ialah ruang kosong kelabu: setiap tempoh hari bekerja ialah kotak berasingan.
   - Halakan tetikus pada kotak: tooltip menunjukkan nama tapak, tarikh, alamat dan minggu kerja.
   - Ahmad sudah ada **permohonan cuti (pending)** minggu depan (kotak garis putus-putus "Leave requested").
2. **Request Leave**: cuba mohon Sabtu–Ahad sahaja → ditolak: *hari cuti tidak perlu dimohon*.
3. Cuba tarikh akhir sebelum tarikh mula → ditolak.
4. **My Leave**: senarai dengan lencana status dan ulasan pengurus.
5. **My Schedule**: Ahmad hanya nampak jadual sendiri.
6. Cuba buka `/manager/leave` dalam bar alamat → halaman **403** yang mesra.

Log keluar.

## Bahagian 3: Operations Manager – Mahmud Manager (6 minit)

Log masuk dengan **Operations Manager**.

1. **Dashboard**: papan jadual semua 20 technician.
   - Baris "On leave today".
   - Warna berbeza bagi setiap tapak, cuti diluluskan (berjalur kelabu), cuti dimohon (garis putus-putus).
   - Beberapa technician bekerja di 2–3 tapak dalam sebulan (contoh **Chong Wei Liang**, **Hafiz Zulkifli**, **Imran Shah**).
   - Tapak **Ahad–Khamis** (Jabatan Imigresen Kelantan, Pejabat FELCRA Terengganu, MADA Kedah): kotak bermula hari Ahad
     dan Jumaat–Sabtu ialah hari cuti untuk tapak itu. **Hafiz Zulkifli** bekerja di ketiga-tiga tapak ini berturut-turut.
   - **Balakrishnan**: kotak bergaris **oren** = *Needs review* (cuti kecemasan diluluskan bertindih dengan tugasan).
   - Kaunter di sidebar: **Leave Requests** (biru) dan **Needs Review** (merah).
2. **Leave Requests**: permohonan Ahmad Faiz memaparkan amaran kuning:
   *"If approved, 1 assignment(s) will be marked Needs review"*.
   - Cuba **Reject** tanpa ulasan → ditolak (ulasan wajib).
   - Tekan **Approve**. Kaunter Needs Review naik, dan loceng notifikasi menerima *"Assignments need review"*.
3. **Needs Review**: tugasan Ahmad kini disenaraikan. Tekan **Reschedule**.
   - Halaman menyatakan versi semasa akan disimpan sebagai *superseded*.
   - Cuba simpan tarikh yang sama → **panel konflik**: bar masa (merah = bertembung, hijau = "N d free"),
     senarai pertembungan dengan tarikh tepat, dan butang hari kosong.
   - Tekan butang hari kosong (ia hanya mengisi tarikh), kemudian **Save new version**.
   - Buka **Schedule → History (superseded)**: versi lama masih ada.
4. **Tugasan bertindih (dua tapak serentak)** – **New Assignment**:
   - Pilih technician yang sudah ada tugasan minggu ini, pilih tapak lain dan tarikh yang bertindih, tekan **Save**.
   - Sistem **menolak dahulu** dan memaparkan kotak kuning *"Please confirm: one technician at two sites"*.
   - Tandakan kotak *"I confirm that this technician will work at two sites on the same days"*; butang bertukar ke **Save anyway**.
   - Selepas simpan, semua pengurus menerima notifikasi **"Technician at two sites"**.
   - Tunjuk juga: jika tarikh bertindih dengan **cuti yang diluluskan**, pengesahan **tidak** boleh melangkaunya.
5. **Reports**:
   - Leave report: kad ringkasan dan lajur **Working days** (Isnin–Jumaat sahaja).
   - Schedule report: hari bekerja mengikut minggu kerja tapak. Tekan **CSV** untuk muat turun.

Log keluar.

## Bahagian 4: System Administrator – Aisyah Admin (3 minit)

Log masuk dengan **Administrator**.

1. **Dashboard**: papan jadual yang sama, tetapi baca sahaja (tiada butang New assignment).
2. **Employees & Accounts**: carian dan penapis. **New employee** mencipta akaun log masuk dan profil pekerja serentak,
   dengan pengesahan (e-mel unik, kod unik, kata laluan disahkan).
3. **Working Locations**: senarai tapak dengan minggu kerja dan bilangan tugasan aktif.
   - **New site**: taip alamat yang menyebut *Kelantan*, *Terengganu* atau *Kedah* → *Working week* automatik
     menjadi **Sunday to Thursday** (admin masih boleh ubah).
   - Tunjuk tiga tapak yang sudah ditetapkan **Sunday to Thursday** (Kelantan, Terengganu, Kedah). Pada papan jadual,
     kotak tapak ini bermula hari Ahad dan memaparkan tag **Sun–Thu** jika ruang cukup.
4. Cuba buka `/manager/leave` → 403: pentadbir tidak boleh membuat keputusan cuti.

## Bahagian 5: Penutup (1 minit)

- Tunjuk `php artisan test` (semua ujian lulus).
- Sebut had sistem: penjadualan manual, tiada e-mel, kelulusan satu peringkat, hanya cuti tahunan dan kecemasan,
  tiada baki cuti atau cuti umum, prototaip dengan data sintetik.

## Soalan lazim semasa viva

| Soalan | Jawapan ringkas |
|---|---|
| Di mana peraturan penjadualan? | `app/Services/ScheduleConflictService.php` (satu tempat untuk semua semakan). |
| Bagaimana elak dua pengurus tempah serentak? | Transaksi pangkalan data dengan *row lock* (`lockForUpdate`) dalam `AssignmentService`. |
| Kenapa tidak padam tugasan apabila cuti diluluskan? | Sejarah dikekalkan; tugasan ditanda *Needs review* dan pengurus memutuskan. |
| Kenapa reschedule cipta baris baharu? | Jejak audit: versi lama menjadi *superseded*, boleh dilihat dalam History. |
| Bagaimana hari bekerja dikira? | `App\Support\WorkWeek`: tapak guna minggu kerja sendiri, cuti dikira Isnin–Jumaat. |
