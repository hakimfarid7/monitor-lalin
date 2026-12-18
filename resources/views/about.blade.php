@extends('layouts.app')
@section('title', 'Tentang & Metode')
@section('content')
<div class="max-w-3xl space-y-6">
  <section class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200">
    <h2 class="font-semibold text-lg mb-2">Tujuan</h2>
    <p class="text-slate-600 leading-relaxed">Aplikasi ini menaksir tingkat kepadatan lalu lintas kota dari citra CCTV memakai computer vision, lalu menyimpan, menampilkan, dan memetakan hasilnya.</p>
  </section>
  <section class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200">
    <h2 class="font-semibold text-lg mb-3">Cara kerja</h2>
    <ol class="list-decimal pl-5 space-y-2 text-slate-600">
      <li>Video CCTV masuk (unggah file, bagikan tab browser, atau demo simulasi).</li>
      <li><b>Mode AI:</b> model COCO-SSD (TensorFlow.js) mengenali motor, mobil, bus, truk, dan sepeda, lalu menghitung yang berada di area pantau.</li>
      <li><b>Mode cepat:</b> tanpa model, kepadatan ditaksir dari gerakan.</li>
      <li>Setiap frame diubah ke abu-abu dan dibandingkan dengan model latar jalan yang terus diperbarui (<i>background subtraction</i>).</li>
      <li>Piksel yang berbeda jauh dari latar dianggap kendaraan bergerak. Hanya area pantau (ROI) yang dihitung.</li>
      <li>Okupansi = piksel kendaraan dibagi luas area pantau. Jumlah kendaraan ditaksir dari kelompok piksel yang terhubung.</li>
      <li>Okupansi dipetakan ke empat status: Lancar (&lt;12%), Ramai lancar (12–30%), Padat (30–50%), Macet (&gt;50%).</li>
      <li>Hasil dikirim ke server Laravel dan disimpan, sehingga muncul di Dashboard, Peta, dan Riwayat.</li>
    </ol>
  </section>
  <section class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200">
    <h2 class="font-semibold text-lg mb-3">Batasan</h2>
    <ul class="list-disc pl-5 space-y-2 text-slate-600">
      <li>Mode cepat tidak membedakan jenis kendaraan. Mode AI membedakan, tetapi kendaraan yang sangat kecil, tertutup, atau berada di gambar malam hari bisa terlewat; motor yang berdempetan kadang terhitung satu.</li>
      <li>Kamera harus statis. Malam hari, hujan, dan bayangan dapat menurunkan akurasi.</li>
      <li>Kendaraan yang berhenti lama bisa terserap ke latar. Atur parameter adaptasi latar.</li>
      <li>Untuk akurasi lebih tinggi, ganti dengan YOLO pada layanan Python terpisah yang mengirim hasil ke endpoint <code>/readings</code>.</li>
    </ul>
  </section>
  <section class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200">
    <h2 class="font-semibold text-lg mb-2">Data dan privasi</h2>
    <p class="text-slate-600 leading-relaxed">Yang dianalisis hanya gerakan dan kepadatan kendaraan. Aplikasi tidak mengenali wajah atau pelat nomor, dan video tidak disimpan di server, hanya angka hasil pengukuran. Pastikan sumber CCTV yang dipakai memiliki izin dari pengelolanya.</p>
  </section>
</div>
@endsection
