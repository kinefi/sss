# SSS & Merak Edilenler (WordPress Eklentisi)

[English](README.md) | **Türkçe**

Kategorilere ayrılmış Sıkça Sorulan Soruları ("Merak Edilenler") yönetmek için WordPress eklentisi.

## Gereksinimler

- **WordPress:** 7.0+
- **PHP:** 8.4+

## Özellikler

- **Bölüm bazlı renk ve görsel:** Her bölüm için vurgu rengi, başlık arka planı, açıklama ve ayrım görseli; yönetim panelinde canlı önizleme.
- **Soru-cevap yönetimi:** Zengin metin editörüyle ekleme, düzenleme, sıralama ve silme; JSON ile içe/dışa aktarma.
- **Sayfa içi canlı arama:** Türkçe karakterlere duyarlı arama, sonuç sayacı ve "Tümünü Aç/Kapat".
- **Gutenberg bloğu (`kinefi-sss/liste`):** Bölüm filtresi, arama kutusu ve toplu açma ayarları. Bir blokta değiştirilmeyen ayarlar genel ayarları izler.
- **`FAQPage` JSON-LD:** Tekil yazı veya sayfada gösterilen sorular için yapılandırılmış veri. Google, Mayıs 2026'dan beri SSS zengin sonucu göstermiyor; veri yalnızca içeriğin anlaşılmasına yardımcı olur.
- **Güncelleme bildirimi:** yeni GitHub sürümleri Eklentiler ekranında sunulur ([Güncellemeler](#güncellemeler)).
- **İletişim kutusu:** listenin altında iletişim sayfasına bağlantı veren isteğe bağlı "Başka sorunuz mu var?" kutusu.
- **Diller:** Türkçe (kaynak) ve İngilizce.

## Güncellemeler

Eklenti günde bir kez GitHub'dan `kinefi/sss` deposunun son sürümünü sorar. Kurulu sürümden yeniyse WordPress **Eklentiler** ekranında olağan güncelleme bildirimini gösterir ve tek tıkla güncellersiniz; hiçbir şey kendiliğinden kurulmaz. Yalnızca bu depodaki sürümün `kinefi-sss-X.Y.Z.zip` dosyası kabul edilir. İstek, User-Agent başlığında eklenti sürümünü ve site adresini gönderir, başka bir şey göndermez. **Ayarlar → Güncellemeyi şimdi denetle** hemen denetler. Güncelleme yayımlamak için: sürümü yükseltin, CHANGELOG'a satır ekleyin, sonra `git tag vX.Y.Z && git push origin vX.Y.Z` (sürüm iş akışı zip'i üretir).

## Geliştirme ve testler

```sh
sh tests/run.sh
```

Çevrilebilir bir metni değiştirdiğinizde İngilizcesini `tools/en_US.py` dosyasına ekleyin ve şunu çalıştırın:

```sh
php tools/extract-strings.php && python3 tools/build-catalog.py
```
