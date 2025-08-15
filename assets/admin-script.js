function insertSampleAdCode() {
    const sample = `<!-- Container iklan -->
<div style="width: 300px; border: 2px solid #ff9800; border-radius: 10px; background-color: #fff8e1; font-family: Arial, sans-serif; padding: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">

    <!-- Judul iklan -->
    <div style="font-size: 20px; font-weight: bold; color: #e65100; margin-bottom: 10px; text-align: center;">
        🎉 PROMO SPESIAL 🎉
    </div>

    <!-- Isi iklan -->
    <div style="font-size: 14px; color: #5d4037; margin-bottom: 15px; text-align: center; line-height: 1.4;">
        Dapatkan <strong>Diskon 50%</strong> untuk semua produk hingga akhir bulan!  
        Stok terbatas, buruan sebelum kehabisan!
    </div>`;
    document.getElementById('cloaker_ads_code').value = sample;
}

function previewAdCode() {
    const code = document.getElementById('cloaker_ads_code').value;
    const iframe = document.createElement('iframe');
    iframe.style.width = '100%';
    iframe.style.height = '200px';
    iframe.style.border = '1px solid #ccc';

    const preview = document.getElementById('ads-preview');
    preview.innerHTML = '';
    preview.appendChild(iframe);

    const doc = iframe.contentWindow.document;
    doc.open();
    doc.write(code);
    doc.close();
}
