from schemas import JobFeatures

FITUR = [
    "jeda_sandar_pib",
    "hari_pib",
    "bulan_pib",
    "jenis_barang",
    "kode_importir",
    "pelayaran",
    "pelabuhan",
    "jumlah_kontainer",
    "jenis_kontainer",
]


def buat_fitur(job: JobFeatures) -> dict[str, object]:
    return {
        "id_job": job.id_job,
        "tgl_sandar": job.tgl_sandar.isoformat(),
        "tgl_pib": job.tgl_pib.isoformat(),
        "jeda_sandar_pib": (job.tgl_pib - job.tgl_sandar).days,
        "hari_pib": job.tgl_pib.day,
        "bulan_pib": job.tgl_pib.month,
        "jenis_barang": job.jenis_barang,
        "kode_importir": job.kode_importir,
        "pelayaran": job.pelayaran,
        "pelabuhan": job.pelabuhan,
        "jumlah_kontainer": job.jumlah_kontainer,
        "jenis_kontainer": job.jenis_kontainer,
    }
