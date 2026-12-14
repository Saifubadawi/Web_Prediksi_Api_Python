document.addEventListener('DOMContentLoaded', function () {
    const shell = document.getElementById('appShell');
    const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
    const sidebarBackdrop = document.querySelector('[data-sidebar-close]');

    if (sidebarToggle && shell) {
        sidebarToggle.addEventListener('click', function () {
            shell.classList.toggle('sidebar-open');
        });
    }

    if (sidebarBackdrop && shell) {
        sidebarBackdrop.addEventListener('click', function () {
            shell.classList.remove('sidebar-open');
        });
    }

    const refreshButton = document.querySelector('[data-refresh]');
    if (refreshButton) {
        refreshButton.addEventListener('click', function () {
            window.location.reload();
        });
    }

    const allowedExtensions = ['csv', 'xlsx'];
    const maximumSize = 50 * 1024 * 1024;
    const uploadZone = document.getElementById('uploadZone');
    const datasetInput = document.getElementById('datasetFile');
    const fileInfo = document.getElementById('fileInfo');

    function formatUkuran(bytes) {
        if (bytes < 1024) {
            return bytes + ' B';
        }
        if (bytes < 1024 * 1024) {
            return (bytes / 1024).toFixed(1) + ' KB';
        }
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    }

    function tampilkanFile(file) {
        if (!file || !uploadZone || !fileInfo) {
            return;
        }

        const ekstensi = file.name.split('.').pop().toLowerCase();

        if (!allowedExtensions.includes(ekstensi)) {
            uploadZone.classList.add('is-invalid');
            fileInfo.classList.add('is-error');
            fileInfo.textContent = 'Format tidak didukung. Pilih file CSV atau XLSX.';
            if (datasetInput) {
                datasetInput.value = '';
            }
            return;
        }

        if (file.size > maximumSize) {
            uploadZone.classList.add('is-invalid');
            fileInfo.classList.add('is-error');
            fileInfo.textContent = 'Ukuran file melebihi batas 50 MB.';
            if (datasetInput) {
                datasetInput.value = '';
            }
            return;
        }

        uploadZone.classList.remove('is-invalid');
        fileInfo.classList.remove('is-error');
        fileInfo.textContent = file.name + ' (' + formatUkuran(file.size) + ') siap diproses.';
    }

    if (uploadZone && datasetInput) {
        uploadZone.addEventListener('click', function () {
            datasetInput.click();
        });

        uploadZone.addEventListener('dragover', function (event) {
            event.preventDefault();
            uploadZone.classList.add('is-dragging');
        });

        uploadZone.addEventListener('dragleave', function () {
            uploadZone.classList.remove('is-dragging');
        });

        uploadZone.addEventListener('drop', function (event) {
            event.preventDefault();
            uploadZone.classList.remove('is-dragging');

            const file = event.dataTransfer.files[0];
            if (!file) {
                return;
            }

            if (typeof DataTransfer !== 'undefined') {
                const transfer = new DataTransfer();
                transfer.items.add(file);
                datasetInput.files = transfer.files;
            }

            tampilkanFile(file);
        });

        datasetInput.addEventListener('change', function () {
            tampilkanFile(datasetInput.files[0]);
        });
    }

    const tanggalSandar = document.getElementById('tgl_sandar');
    const tanggalPib = document.getElementById('tgl_pib');
    const daftarBulan = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];

    function formatTanggalIndonesia(nilai) {
        if (!nilai) {
            return '—';
        }
        const bagian = nilai.split('-');
        return bagian[2] + '-' + bagian[1] + '-' + bagian[0];
    }

    function hitungTurunanTanggal() {
        if (!tanggalSandar || !tanggalPib) {
            return;
        }

        const sandarDisplay = document.getElementById('tglSandarDisplay');
        const pibDisplay = document.getElementById('tglPibDisplay');

        if (sandarDisplay) {
            sandarDisplay.textContent = formatTanggalIndonesia(tanggalSandar.value);
        }
        if (pibDisplay) {
            pibDisplay.textContent = formatTanggalIndonesia(tanggalPib.value);
        }

        const tanggalSandarObjek = new Date(tanggalSandar.value + 'T00:00:00');
        const tanggalPibObjek = new Date(tanggalPib.value + 'T00:00:00');

        if (isNaN(tanggalSandarObjek.getTime()) || isNaN(tanggalPibObjek.getTime())) {
            return;
        }

        const jedaHari = Math.round((tanggalPibObjek - tanggalSandarObjek) / 86400000);
        const hariPib = tanggalPibObjek.getDate();
        const bulanPib = tanggalPibObjek.getMonth() + 1;

        const jedaDisplay = document.getElementById('jedaDisplay');
        const hariDisplay = document.getElementById('hariDisplay');
        const bulanDisplay = document.getElementById('bulanDisplay');

        if (jedaDisplay) {
            jedaDisplay.textContent = jedaHari + ' hari';
        }
        if (hariDisplay) {
            hariDisplay.textContent = String(hariPib).padStart(2, '0');
        }
        if (bulanDisplay) {
            bulanDisplay.textContent = daftarBulan[bulanPib - 1];
        }

        const jedaInput = document.getElementById('jeda_sandar_pib');
        const hariInput = document.getElementById('hari_pib');
        const bulanInput = document.getElementById('bulan_pib');

        if (jedaInput) {
            jedaInput.value = jedaHari;
        }
        if (hariInput) {
            hariInput.value = hariPib;
        }
        if (bulanInput) {
            bulanInput.value = bulanPib;
        }
    }

    if (tanggalSandar && tanggalPib) {
        tanggalSandar.addEventListener('change', hitungTurunanTanggal);
        tanggalPib.addEventListener('change', hitungTurunanTanggal);
        hitungTurunanTanggal();
    }

    const formulirManual = document.getElementById('formInputJob');
    if (formulirManual) {
        formulirManual.addEventListener('reset', function () {
            window.setTimeout(function () {
                if (fileInfo) {
                    fileInfo.textContent = '';
                    fileInfo.classList.remove('is-error');
                }
                if (uploadZone) {
                    uploadZone.classList.remove('is-invalid', 'is-dragging');
                }
                hitungTurunanTanggal();
            }, 0);
        });
    }
});
