# Firma Sektorel Dagilim Alani

Bu proje, sektorleri ustte yatay ikonlu bir bantta gosterir ve secilen sektore ait firmalari altta otomatik listeler.

## Veri dosyasini dogrudan guncelleme (en hizli yol)

Tum veriler `data/firms.json` dosyasindan okunur.

Alanlar:

- `sectors`: Sektor listesi
  - `id`: benzersiz anahtar
  - `name`: ekranda gosterilen ad
  - `icon`: ikon anahtari (`gears`, `shield`, `satellite`, `ship`, `desktop`, `heartbeat`, `chip`, `wind`, `flask`, `grid`)
- `companies`: Firma listesi
  - `name`: firma adi
  - `sectorId`: firmanin bagli oldugu sektor id'si
  - `description` (opsiyonel)
  - `city` (opsiyonel)
  - `website` (opsiyonel)

Sadece `data/firms.json` dosyasini guncelleyip sayfayi yenilemen yeterli.

## CSV dosyasindan otomatik aktarma

Elinde Excel/CSV varsa:

1. Dosyani CSV olarak kaydet (UTF-8)
2. Basliklari su alanlarla eslestir:
   - `firma_adi`
   - `sektor`
   - `aciklama` (opsiyonel)
   - `sehir` (opsiyonel)
   - `website` (opsiyonel)
3. Komutu calistir:

```bash
python3 scripts/import_firmalar.py "data/firms-template.csv" --output "data/firms.json"
```

Bu komut CSV'yi otomatik olarak web sitesinin kullandigi JSON formatina cevirir.

## Lokal calistirma

Tarayicida `fetch` ile JSON okundugu icin dosyayi direkt acmak yerine bir lokal sunucu ile calistir:

```bash
python3 -m http.server 5500
```

Sonra tarayicidan:

`http://localhost:5500`
